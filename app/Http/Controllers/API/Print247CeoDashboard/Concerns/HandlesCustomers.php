<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait HandlesCustomers
{
    public function customers(Request $request): JsonResponse
    {
        $query = Customer::query()
            ->whereNotIn('id', $this->excludedCustomerIds());

        $filtered = $this->applyListFilters(
            $query,
            $request,
            'created_at',
            false,
            'sale_representative',
            'updated_at',
            null,
            '-created_at'
        );

        if ($filtered instanceof JsonResponse) {
            return $filtered;
        }

        $result = $this->paginateCollection($filtered, $request);
        $ids = $result['items']->pluck('id')->all();

        $orderStats = [];
        $paidStats = [];
        if ($ids) {
            // Align with CEO "orders" = commercial invoices (not only production jobs)
            $orderStats = DB::table('invoices')
                ->whereIn('customer_id', $ids)
                ->whereNull('deleted_at')
                ->whereNull('delete_status')
                ->where('status', 2)
                ->select(
                    'customer_id',
                    DB::raw('MIN(created_at) as first_order_at'),
                    DB::raw('MAX(created_at) as last_order_at')
                )
                ->groupBy('customer_id')
                ->get()
                ->keyBy('customer_id');

            $paidStats = DB::table('invoice_payment_heads')
                ->whereIn('customer_id', $ids)
                ->whereNull('deleted_at')
                ->select('customer_id', DB::raw('SUM(total_amount) as lifetime_paid'))
                ->groupBy('customer_id')
                ->pluck('lifetime_paid', 'customer_id');
        }

        $bdEditService = app(\App\Services\CustomerBdEditAccessService::class);

        $data = $result['items']->map(function (Customer $c) use ($orderStats, $paidStats, $bdEditService) {
            $orders = $orderStats[$c->id] ?? null;
            $bdEditService->refreshCustomer($c);

            return [
                'id' => (int) $c->id,
                'zoho_id' => $c->zoho_ref_id ? (string) $c->zoho_ref_id : null,
                'company' => (string) ($c->company_name ?? ''),
                'name' => (string) ($c->name ?? ''),
                'owner_rep_id' => $c->sale_representative ? (int) $c->sale_representative : null,
                'bd_id' => $c->bd_id ? (int) $c->bd_id : null,
                'bd_edit' => customerBdEditEnabled($c),
                'bd_edit_until' => $c->bd_edit_until ? $this->toUtcIso($c->bd_edit_until) : null,
                'created_at' => $this->toUtcIso($c->created_at),
                'first_order_at' => $orders ? $this->toUtcIso($orders->first_order_at) : null,
                'last_order_at' => $orders ? $this->toUtcIso($orders->last_order_at) : null,
                'lifetime_paid' => $this->money($paidStats[$c->id] ?? 0),
                'currency' => $this->currency(),
                'country' => null,
                'state' => $c->state ? (string) $c->state : null,
            ];
        })->values()->all();

        return $this->listResponse($data, $result['meta']);
    }
}
