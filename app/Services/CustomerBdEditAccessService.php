<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerBdEditGrant;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CustomerBdEditAccessService
{
    public function columnsReady(): bool
    {
        return Schema::hasTable('customers')
            && Schema::hasColumn('customers', 'bd_edit')
            && Schema::hasColumn('customers', 'bd_edit_until');
    }

    public function refreshCustomer(Customer $customer): Customer
    {
        if (!$this->columnsReady()) {
            return $customer;
        }

        if (!(int) ($customer->bd_edit ?? 0)) {
            return $customer;
        }

        $until = $customer->bd_edit_until;
        if (!$until) {
            return $customer;
        }

        if (Carbon::parse($until)->isFuture()) {
            return $customer;
        }

        $this->revokeCustomer($customer, null, CustomerBdEditGrant::STATUS_EXPIRED);

        return $customer->fresh();
    }

    public function isEditEnabled(?Customer $customer): bool
    {
        if (!$customer || !(int) ($customer->bd_id ?? 0)) {
            return false;
        }

        $customer = $this->refreshCustomer($customer);

        return (int) ($customer->bd_edit ?? 0) === 1;
    }

    /**
     * Unique BDs + customer counts for a sale rep.
     */
    public function bdsForSaleRep(int $saleRepId): Collection
    {
        if (!(int) $saleRepId || !Schema::hasColumn('customers', 'bd_id')) {
            return collect();
        }

        $rows = Customer::query()
            ->where('sale_representative', $saleRepId)
            ->whereNotNull('bd_id')
            ->where('bd_id', '>', 0)
            ->select('bd_id', DB::raw('COUNT(*) as customer_count'))
            ->groupBy('bd_id')
            ->get();

        if ($rows->isEmpty()) {
            return collect();
        }

        $bdUsers = User::whereIn('id', $rows->pluck('bd_id')->all())
            ->get(['id', 'name'])
            ->keyBy('id');

        return $rows->map(function ($row) use ($bdUsers) {
            $bd = $bdUsers->get($row->bd_id);

            return (object) [
                'bd_id' => (int) $row->bd_id,
                'bd_name' => $bd->name ?? ('User #' . $row->bd_id),
                'customer_count' => (int) $row->customer_count,
            ];
        })->values();
    }

    /**
     * Grant edit access to customers of this sale rep for selected BD id(s).
     * Pass null $bdId / empty $bdIds = all BDs for that sale rep.
     *
     * @param  int|array|null  $bdId
     */
    public function grantForSaleRep(
        int $saleRepId,
        Carbon $expiresAt,
        int $grantedByUserId,
        ?string $note = null,
        $bdId = null
    ): array {
        if ($expiresAt->lte(now())) {
            throw new \InvalidArgumentException('Expiry must be in the future.');
        }

        $bdIds = $this->normalizeBdIds($bdId);

        $query = Customer::query()
            ->where('sale_representative', $saleRepId)
            ->whereNotNull('bd_id')
            ->where('bd_id', '>', 0);

        if (!empty($bdIds)) {
            $query->whereIn('bd_id', $bdIds);
        }

        $customers = $query->get();

        if ($customers->isEmpty()) {
            throw new \InvalidArgumentException(
                !empty($bdIds)
                    ? 'No customers found for this sale rep and selected BD(s).'
                    : 'No BD assigned customers found for this sale rep.'
            );
        }

        $batchKey = (string) Str::uuid();
        $now = now();
        $granted = 0;
        $touchedBdIds = [];

        foreach ($customers as $customer) {
            $this->applyGrantOnCustomer($customer, $expiresAt, $grantedByUserId, $note, $saleRepId, $batchKey, $now);
            $granted++;
            $touchedBdIds[(int) $customer->bd_id] = true;
        }

        return [
            'customer_count' => $granted,
            'bd_count' => count($touchedBdIds),
            'batch_key' => $batchKey,
            'expires_at' => $expiresAt,
        ];
    }

    public function revokeForSaleRep(int $saleRepId, ?int $revokedByUserId = null, $bdId = null): int
    {
        $bdIds = $this->normalizeBdIds($bdId);

        $query = Customer::query()
            ->where('sale_representative', $saleRepId)
            ->where('bd_edit', 1);

        if (!empty($bdIds)) {
            $query->whereIn('bd_id', $bdIds);
        }

        $customers = $query->get();

        foreach ($customers as $customer) {
            $this->revokeCustomer($customer, $revokedByUserId, CustomerBdEditGrant::STATUS_REVOKED);
        }

        return $customers->count();
    }

    /**
     * @param  int|array|null  $bdId
     * @return int[]
     */
    protected function normalizeBdIds($bdId): array
    {
        if ($bdId === null || $bdId === '' || $bdId === 0 || $bdId === '0') {
            return [];
        }

        $ids = is_array($bdId) ? $bdId : [$bdId];

        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    public function grant(
        Customer $customer,
        Carbon $expiresAt,
        int $grantedByUserId,
        ?string $note = null
    ): Customer {
        if (!(int) ($customer->bd_id ?? 0)) {
            throw new \InvalidArgumentException('Assign a BD on this customer before granting edit access.');
        }

        if ($expiresAt->lte(now())) {
            throw new \InvalidArgumentException('Expiry must be in the future.');
        }

        return $this->applyGrantOnCustomer(
            $customer,
            $expiresAt,
            $grantedByUserId,
            $note,
            (int) ($customer->sale_representative ?? 0) ?: null,
            (string) Str::uuid(),
            now()
        );
    }

    protected function applyGrantOnCustomer(
        Customer $customer,
        Carbon $expiresAt,
        int $grantedByUserId,
        ?string $note,
        ?int $saleRepId,
        string $batchKey,
        Carbon $now
    ): Customer {
        $customer->bd_edit = 1;
        if ($this->columnsReady()) {
            $customer->bd_edit_until = $expiresAt;
            $customer->bd_edit_granted_at = $now;
            $customer->bd_edit_granted_by = $grantedByUserId;
        }
        $customer->save();

        if (!Schema::hasTable('customer_bd_edit_grants')) {
            return $customer->fresh();
        }

        CustomerBdEditGrant::query()
            ->where('customer_id', $customer->id)
            ->where('status', CustomerBdEditGrant::STATUS_ACTIVE)
            ->update([
                'status' => CustomerBdEditGrant::STATUS_REVOKED,
                'revoked_at' => $now,
            ]);

        $payload = [
            'customer_id' => $customer->id,
            'bd_id' => $customer->bd_id,
            'granted_by' => $grantedByUserId,
            'granted_at' => $now,
            'expires_at' => $expiresAt,
            'status' => CustomerBdEditGrant::STATUS_ACTIVE,
            'note' => $note,
        ];

        if (Schema::hasColumn('customer_bd_edit_grants', 'sale_representative_id')) {
            $payload['sale_representative_id'] = $saleRepId;
        }
        if (Schema::hasColumn('customer_bd_edit_grants', 'batch_key')) {
            $payload['batch_key'] = $batchKey;
        }

        CustomerBdEditGrant::create($payload);

        return $customer->fresh();
    }

    public function revokeCustomer(
        Customer $customer,
        ?int $revokedByUserId = null,
        string $grantStatus = CustomerBdEditGrant::STATUS_REVOKED
    ): void {
        $now = now();

        $customer->bd_edit = 0;
        if ($this->columnsReady()) {
            $customer->bd_edit_until = null;
            $customer->bd_edit_granted_at = null;
            $customer->bd_edit_granted_by = null;
        }
        $customer->save();

        if (!Schema::hasTable('customer_bd_edit_grants')) {
            return;
        }

        CustomerBdEditGrant::query()
            ->where('customer_id', $customer->id)
            ->where('status', CustomerBdEditGrant::STATUS_ACTIVE)
            ->update([
                'status' => $grantStatus,
                'revoked_at' => $now,
            ]);
    }

    public function revokeAllExpired(): int
    {
        if (!$this->columnsReady()) {
            return 0;
        }

        $expired = Customer::query()
            ->where('bd_edit', 1)
            ->whereNotNull('bd_edit_until')
            ->where('bd_edit_until', '<=', now())
            ->get();

        foreach ($expired as $customer) {
            $this->revokeCustomer($customer, null, CustomerBdEditGrant::STATUS_EXPIRED);
        }

        return $expired->count();
    }

    /**
     * Timeline grouped by batch (one row per grant action for a sale rep / BD).
     */
    public function timelineForSaleRep(?int $saleRepId = null, int $limit = 40, ?int $bdId = null): Collection
    {
        if (!Schema::hasTable('customer_bd_edit_grants')) {
            return collect();
        }

        $query = CustomerBdEditGrant::query()
            ->with(['grantedByUser:id,name', 'bdUser:id,name'])
            ->orderByDesc('id');

        if ($saleRepId && Schema::hasColumn('customer_bd_edit_grants', 'sale_representative_id')) {
            $query->where('sale_representative_id', $saleRepId);
        }

        if ($bdId) {
            $query->where('bd_id', $bdId);
        }

        $grants = $query->limit(500)->get();

        if (!Schema::hasColumn('customer_bd_edit_grants', 'batch_key')) {
            return $grants->take($limit)->values();
        }

        return $grants
            ->groupBy(function ($g) {
                return $g->batch_key ?: ('single-' . $g->id);
            })
            ->map(function ($group) {
                $first = $group->first();

                return (object) [
                    'batch_key' => $first->batch_key,
                    'sale_representative_id' => $first->sale_representative_id,
                    'granted_at' => $first->granted_at,
                    'expires_at' => $first->expires_at,
                    'status' => $first->status,
                    'note' => $first->note,
                    'granted_by_name' => optional($first->grantedByUser)->name,
                    'customer_count' => $group->pluck('customer_id')->unique()->count(),
                    'bd_count' => $group->pluck('bd_id')->unique()->filter()->count(),
                    'bd_names' => $group->map(function ($g) {
                        return optional($g->bdUser)->name;
                    })->filter()->unique()->values()->implode(', '),
                ];
            })
            ->sortByDesc(function ($row) {
                return optional($row->granted_at)->timestamp ?? 0;
            })
            ->take($limit)
            ->values();
    }
}
