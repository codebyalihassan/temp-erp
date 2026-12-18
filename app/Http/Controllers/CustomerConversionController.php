<?php

namespace App\Http\Controllers;

use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\CustomerConversionRoundRobin;
use App\Models\User;
use App\Services\Zoho\ZohoCustomerService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerConversionController extends Controller
{
    private const DEFAULT_FROM_DATE = '2026-10-01';

    /**
     * Invoice total above this can be assigned on a partial payment.
     * At or below this, assign stays hidden until the invoice is paid in full.
     */
    private const PARTIAL_ASSIGN_MIN_TOTAL = 5000;

    public function index(Request $request)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $this->ensureRoundRobinTable();

        $fromDate = $this->resolveFromDate($request);
        $includeSample = $this->resolveIncludeSample($request);
        $rows = $this->getConvertibleCustomers($fromDate, $includeSample);
        $saleAgents = $this->assignableSaleAgents();
        $rrState = $this->roundRobinState();
        $nextAgent = $this->peekNextSaleAgent();
        $agentStats = $this->agentConversionStats($saleAgents);

        return view('vendor.voyager.customer-conversion.browse', [
            'rows' => $rows,
            'fromDate' => $fromDate,
            'includeSample' => $includeSample,
            'total' => $rows->count(),
            'sumPayments' => round((float) $rows->sum('total_payment'), 2),
            'saleAgents' => $saleAgents,
            'nextAgent' => $nextAgent,
            'lastAssignedUserId' => (int) optional($rrState)->last_assigned_user_id,
            'lastAssignedAgent' => optional($rrState)->last_assigned_user_id
                ? User::find((int) $rrState->last_assigned_user_id)
                : null,
            'rrAssignmentCount' => (int) optional($rrState)->assignment_count,
            'agentStats' => $agentStats,
        ]);
    }

    public function assignSaleRep(Request $request, $customerId)
    {
        if (!$this->canManage()) {
            return redirect()->back()->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }

        $this->ensureRoundRobinTable();

        $validated = $request->validate([
            'sale_representative_id' => 'required|integer|min:1|exists:users,id',
            'from_date' => 'nullable|date',
            'include_sample' => 'nullable|in:0,1',
            'suggested_sale_representative_id' => 'nullable|integer|min:1',
        ]);

        $fromDate = $this->resolveFromDate($request);
        $includeSample = $this->resolveIncludeSample($request);
        $newSaleRepId = (int) $validated['sale_representative_id'];
        $suggestedId = (int) ($validated['suggested_sale_representative_id'] ?? 0);

        try {
            $result = DB::transaction(function () use ($customerId, $newSaleRepId, $suggestedId, $includeSample) {
                /** @var Customer|null $customer */
                $customer = Customer::query()
                    ->whereKey((int) $customerId)
                    ->lockForUpdate()
                    ->first();

                if (!$customer) {
                    throw new \RuntimeException('Customer not found.');
                }

                $ecommerceUserIds = $this->ecommerceSaleRepIds();
                $currentSaleRepId = (int) ($customer->sale_representative ?? 0);

                if ($currentSaleRepId < 1 || !in_array($currentSaleRepId, $ecommerceUserIds, true)) {
                    throw new \RuntimeException('This customer is not eligible for conversion (sale rep is not e_com_user).');
                }

                $expectedEligible = $includeSample ? 2 : 1;
                if ((int) ($customer->eligible_for_conversion ?? 0) !== $expectedEligible) {
                    $kind = $includeSample ? 'sample' : 'non-sample';
                    throw new \RuntimeException("This customer is not eligible for {$kind} conversion.");
                }

                $assignState = $this->conversionAssignState((int) $customer->id, $includeSample);
                if (empty($assignState['can_assign'])) {
                    throw new \RuntimeException($assignState['message']);
                }

                if (!Schema::hasColumn('customers', 'bd_id')) {
                    throw new \RuntimeException('bd_id column is missing on customers table.');
                }

                if ($newSaleRepId === $currentSaleRepId) {
                    throw new \RuntimeException('Select a different sale agent than the current e-com sale rep.');
                }

                if (!$this->isAssignableSaleAgent($newSaleRepId)) {
                    throw new \RuntimeException('Selected user is not an assignable sale agent.');
                }

                $newSaleRep = User::query()->whereKey($newSaleRepId)->first();
                if (!$newSaleRep) {
                    throw new \RuntimeException('Selected sale agent not found.');
                }

                // Lock RR pointer so concurrent assigns advance suggestion order safely.
                $this->lockRoundRobinState();

                $customer->bd_id = $currentSaleRepId;
                $customer->sale_representative = $newSaleRepId;
                $customer->save();

                // Advance suggestion pointer from the agent actually assigned
                // (keeps rotation fair even if manager overrides the suggestion).
                $this->advanceRoundRobinPointerLocked($newSaleRepId, (int) $customer->id);

                return [
                    'customer' => $customer,
                    'currentSaleRepId' => $currentSaleRepId,
                    'newSaleRep' => $newSaleRep,
                    'usedSuggestion' => $suggestedId > 0 && $suggestedId === $newSaleRepId,
                ];
            });
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('admin.customer-conversion.index', $this->indexQueryParams($fromDate, $includeSample))
                ->with(['message' => $e->getMessage(), 'alert-type' => 'error']);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->route('admin.customer-conversion.index', $this->indexQueryParams($fromDate, $includeSample))
                ->with(['message' => 'Assignment failed. Please try again.', 'alert-type' => 'error']);
        }

        $currentSaleRep = User::find($result['currentSaleRepId']);
        $mode = !empty($result['usedSuggestion']) ? 'suggested' : 'manual override';

        $zohoNote = $this->syncConvertedSaleRepToZoho($result['customer'], $result['newSaleRep']);

        return redirect()
            ->route('admin.customer-conversion.index', $this->indexQueryParams($fromDate, $includeSample))
            ->with([
                'message' => sprintf(
                    'Converted %s (%s): %s → BD, sale rep → %s.%s',
                    $result['customer']->company_name ?: ('Customer #' . $result['customer']->id),
                    $mode,
                    optional($currentSaleRep)->name ?: ('#' . $result['currentSaleRepId']),
                    $result['newSaleRep']->name ?: ('#' . $result['newSaleRep']->id),
                    $zohoNote
                ),
                'alert-type' => 'success',
            ]);
    }

    /**
     * Push new sale rep as Zoho Account/Lead owner after conversion assign.
     */
    private function syncConvertedSaleRepToZoho(Customer $customer, User $newSaleRep): string
    {
        try {
            $zohoResult = (new ZohoCustomerService())->syncSaleRepOwner($customer, $newSaleRep);
            $status = (string) ($zohoResult['status'] ?? 'error');

            if ($status === 'success') {
                return ' Zoho owner updated.';
            }

            if ($status === 'skipped') {
                return ' Zoho owner not updated (' . ($zohoResult['message'] ?? 'missing Zoho ids') . ').';
            }

            Log::warning('Customer conversion Zoho owner sync failed', [
                'customer_id' => $customer->id,
                'sale_rep_id' => $newSaleRep->id,
                'zoho' => $zohoResult,
            ]);

            return ' Zoho owner sync failed.';
        } catch (\Throwable $e) {
            report($e);

            return ' Zoho owner sync failed.';
        }
    }

    /**
     * Converted customers (have bd_id). Loaded on Previous Assignee tab click.
     */
    public function previousAssignees(Request $request)
    {
        if (!$this->canManage()) {
            return response()->json(['message' => 'Access Denied'], 403);
        }

        if (!Schema::hasColumn('customers', 'bd_id')) {
            return response()->json([
                'total' => 0,
                'rows' => [],
            ]);
        }

        $rows = $this->getPreviousAssigneeCustomers();

        return response()->json([
            'total' => $rows->count(),
            'rows' => $rows->values(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        if (!$this->canManage()) {
            abort(403, 'Access Denied');
        }

        $fromDate = $this->resolveFromDate($request);
        $includeSample = $this->resolveIncludeSample($request);
        $rows = $this->getConvertibleCustomers($fromDate, $includeSample);
        $sampleLabel = $includeSample ? 'with sample invoices' : 'without sample invoices';
        $filename = 'customer-conversion-ecommerce-' . $fromDate . '-' . date('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($rows, $fromDate, $sampleLabel) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['Ecommerce customer conversion']);
            fputcsv($out, ['Sale rep role: e_com_user']);
            fputcsv($out, ['Suggestion: Round Robin (sales + active_agents)']);
            fputcsv($out, ['First paid ' . $sampleLabel . ' on/after: ' . $fromDate]);
            fputcsv($out, []);
            fputcsv($out, [
                '#',
                'Customer ID',
                'Company Name',
                'Client Name',
                'Current Sale Rep (e_com)',
                'Created At',
                'First Payment Received Date',
                'First Invoice Paid Amount',
                'Total Payment',
                'Payment Count',
                'Phone',
                'Email',
            ]);

            foreach ($rows as $i => $row) {
                fputcsv($out, [
                    $i + 1,
                    $row['id'],
                    $row['company_name'],
                    $row['client_name'],
                    $row['sale_rep'],
                    $row['created_at'],
                    $row['first_payment_date'],
                    $row['first_payment_amount'] !== null
                        ? number_format($row['first_payment_amount'], 2, '.', '')
                        : '',
                    number_format($row['total_payment'], 2, '.', ''),
                    $row['payment_count'],
                    $row['phone'],
                    $row['email'],
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function canManage(): bool
    {
        return checkUserRoles('manager', 'admin', 'supervisor');
    }

    private function resolveFromDate(Request $request): string
    {
        $raw = trim((string) $request->input('from_date', self::DEFAULT_FROM_DATE));
        try {
            return Carbon::parse($raw)->toDateString();
        } catch (\Throwable $e) {
            return self::DEFAULT_FROM_DATE;
        }
    }

    /**
     * With sample invoices (1) vs without sample invoices (0).
     */
    private function resolveIncludeSample(Request $request): bool
    {
        $raw = $request->input('include_sample', $request->input('sample', 0));

        return $raw === true || $raw === 1 || $raw === '1' || $raw === 'on';
    }

    private function indexQueryParams(string $fromDate, bool $includeSample): array
    {
        return [
            'from_date' => $fromDate,
            'include_sample' => $includeSample ? 1 : 0,
        ];
    }

    private function ensureRoundRobinTable(): void
    {
        if (Schema::hasTable('customer_conversion_round_robin')) {
            return;
        }

        Schema::create('customer_conversion_round_robin', function ($table) {
            $table->increments('id');
            $table->unsignedInteger('last_assigned_user_id')->nullable()->index();
            $table->unsignedInteger('last_customer_id')->nullable()->index();
            $table->unsignedInteger('assignment_count')->default(0);
            $table->timestamps();
        });
    }

    private function roundRobinState(): ?CustomerConversionRoundRobin
    {
        return CustomerConversionRoundRobin::query()->orderBy('id')->first();
    }

    /**
     * Stable ordered pool: primary role sales + secondary role active_agents, excluding e_com_user.
     * Ordered by id so round-robin rotation never reshuffles when names change.
     */
    private function assignableSaleAgents(): Collection
    {
        $ecommerceIds = $this->ecommerceSaleRepIds();

        return User::query()
            ->where(function ($q) {
                $q->whereHas('role', function ($r) {
                    $r->where('name', 'sales');
                })->whereHas('roles', function ($r) {
                    $r->where('name', 'active_agents');
                });
            })
            ->when(!empty($ecommerceIds), function ($q) use ($ecommerceIds) {
                $q->whereNotIn('id', $ecommerceIds);
            })
            ->orderBy('id')
            ->get(['id', 'name']);
    }

    /**
     * @return list<int>
     */
    private function assignableSaleAgentIds(): array
    {
        return $this->assignableSaleAgents()
            ->pluck('id')
            ->map(function ($id) {
                return (int) $id;
            })
            ->values()
            ->all();
    }

    /**
     * Preview next agent without advancing the pointer.
     */
    private function peekNextSaleAgent(): ?User
    {
        $ids = $this->assignableSaleAgentIds();
        if (empty($ids)) {
            return null;
        }

        $lastId = (int) optional($this->roundRobinState())->last_assigned_user_id;
        $nextId = $this->resolveNextAgentId($ids, $lastId);

        return $this->assignableSaleAgents()->firstWhere('id', $nextId) ?: User::find($nextId);
    }

    private function isAssignableSaleAgent(int $userId): bool
    {
        if ($userId < 1) {
            return false;
        }

        return in_array($userId, $this->assignableSaleAgentIds(), true);
    }

    /**
     * Lock RR pointer row inside an open transaction (for safe concurrent suggestion advances).
     */
    private function lockRoundRobinState(): CustomerConversionRoundRobin
    {
        $state = CustomerConversionRoundRobin::query()->orderBy('id')->lockForUpdate()->first();
        if ($state) {
            return $state;
        }

        $created = CustomerConversionRoundRobin::create([
            'last_assigned_user_id' => null,
            'last_customer_id' => null,
            'assignment_count' => 0,
        ]);

        return CustomerConversionRoundRobin::query()->whereKey($created->id)->lockForUpdate()->first();
    }

    private function advanceRoundRobinPointerLocked(int $assignedUserId, int $customerId): void
    {
        $state = $this->lockRoundRobinState();
        $state->last_assigned_user_id = $assignedUserId;
        $state->last_customer_id = $customerId;
        $state->assignment_count = ((int) $state->assignment_count) + 1;
        $state->save();
    }

    /**
     * Classic round-robin: after last assigned id, take the next id in the sorted pool (wrap around).
     * If last agent left the pool, pick the first agent with id greater than last, else the first agent.
     *
     * @param list<int> $orderedIds
     */
    private function resolveNextAgentId(array $orderedIds, int $lastAssignedId): int
    {
        $orderedIds = array_values(array_map('intval', $orderedIds));
        if (empty($orderedIds)) {
            throw new \RuntimeException('Empty round-robin pool.');
        }

        if ($lastAssignedId < 1) {
            return $orderedIds[0];
        }

        $pos = array_search($lastAssignedId, $orderedIds, true);
        if ($pos !== false) {
            return $orderedIds[($pos + 1) % count($orderedIds)];
        }

        foreach ($orderedIds as $id) {
            if ($id > $lastAssignedId) {
                return $id;
            }
        }

        return $orderedIds[0];
    }

    /**
     * Fairness snapshot: how many converted customers each agent currently owns
     * (sale_representative = agent AND bd_id is an e_com_user).
     */
    private function agentConversionStats(Collection $saleAgents): Collection
    {
        if ($saleAgents->isEmpty()) {
            return collect();
        }

        $ecommerceIds = $this->ecommerceSaleRepIds();
        $agentIds = $saleAgents->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        $counts = [];
        if (!empty($ecommerceIds) && Schema::hasColumn('customers', 'bd_id')) {
            $counts = Customer::query()
                ->select('sale_representative', DB::raw('COUNT(*) as total'))
                ->whereIn('sale_representative', $agentIds)
                ->whereIn('bd_id', $ecommerceIds)
                ->groupBy('sale_representative')
                ->pluck('total', 'sale_representative')
                ->all();
        }

        $nextId = optional($this->peekNextSaleAgent())->id;

        return $saleAgents->map(function (User $agent) use ($counts, $nextId) {
            return [
                'id' => (int) $agent->id,
                'name' => $agent->name,
                'converted_count' => (int) ($counts[$agent->id] ?? 0),
                'is_next' => (int) $nextId === (int) $agent->id,
            ];
        })->values();
    }

    /**
     * @return list<int>
     */
    private function ecommerceSaleRepIds(): array
    {
        return \ecommerceSaleRepIds();
    }

    /**
     * Customers already converted: bd_id set, ordered by last update (assign) desc.
     */
    private function getPreviousAssigneeCustomers(): Collection
    {
        $customers = Customer::query()
            ->with([
                'representative_name:id,name',
                'bd_user:id,name',
            ])
            ->whereNotNull('bd_id')
            ->where('bd_id', '>', 0)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        return $customers->map(function (Customer $customer) {
            return [
                'id' => (int) $customer->id,
                'company_name' => $customer->company_name ?: 'N/A',
                'phone' => $customer->phone_no ?: '',
                'email' => $customer->email ?: '',
                'bd_id' => (int) $customer->bd_id,
                'bd_name' => optional($customer->bd_user)->name ?: ('#' . $customer->bd_id),
                'assignee_id' => (int) ($customer->sale_representative ?? 0),
                'assignee_name' => optional($customer->representative_name)->name
                    ?: (($customer->sale_representative ?? 0) ? ('#' . $customer->sale_representative) : '—'),
                'assigned_at' => $customer->updated_at
                    ? Carbon::parse($customer->updated_at)->toDateTimeString()
                    : '',
                'assigned_at_display' => $customer->updated_at
                    ? Carbon::parse($customer->updated_at)->format('M j, Y g:i A')
                    : '—',
            ];
        })->values();
    }

    /**
     * Convertible pool from customers.eligible_for_conversion:
     * 1 = non-sample payments, 2 = sample-only payments.
     */
    private function getConvertibleCustomers(string $fromDate, bool $includeSample = false): Collection
    {
        $ecommerceUserIds = $this->ecommerceSaleRepIds();
        if (empty($ecommerceUserIds) || !Schema::hasColumn('customers', 'eligible_for_conversion')) {
            return collect();
        }

        $eligible = $includeSample ? 2 : 1;

        $customers = Customer::query()
            ->with(['representative_name:id,name'])
            ->whereIn('sale_representative', $ecommerceUserIds)
            ->where(function ($q) {
                $q->whereNull('bd_id')->orWhere('bd_id', 0);
            })
            ->where('eligible_for_conversion', $eligible)
            // ->whereDate('created_at', '>=', $fromDate)
            ->orderByDesc('created_at')
            ->get();

        if ($customers->isEmpty()) {
            return collect();
        }

        $customerIds = $customers->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        $paymentStats = InvoicePaymentHead::query()
            ->whereIn('customer_id', $customerIds)
            ->whereNull('deleted_at')
            ->select(
                'customer_id',
                DB::raw('COUNT(*) as payment_count'),
                DB::raw('SUM(total_amount) as total_payment')
            )
            ->groupBy('customer_id')
            ->get()
            ->keyBy('customer_id');

        $assignStates = $this->conversionAssignStates($customerIds, $includeSample);

        return $customers->map(function (Customer $customer) use ($paymentStats, $assignStates) {
            $stats = $paymentStats->get($customer->id);
            $assignState = $assignStates[(int) $customer->id] ?? $this->emptyAssignState();

            return [
                'id' => $customer->id,
                'company_name' => $customer->company_name ?: 'N/A',
                'client_name' => trim(($customer->name ?? '') . ' ' . ($customer->last_name ?? '')) ?: 'N/A',
                'sale_rep' => optional($customer->representative_name)->name ?: 'N/A',
                'sale_rep_id' => (int) ($customer->sale_representative ?? 0),
                'created_at' => $customer->created_at
                    ? Carbon::parse($customer->created_at)->toDateString()
                    : '',
                'first_payment_date' => $customer->first_payment_date
                    ? Carbon::parse($customer->first_payment_date)->toDateString()
                    : '',
                'first_payment_amount' => $customer->first_payment !== null
                    ? round((float) $customer->first_payment, 2)
                    : null,
                'total_payment' => round((float) (optional($stats)->total_payment ?? 0), 2),
                'payment_count' => (int) (optional($stats)->payment_count ?? 0),
                'phone' => $customer->phone_no ?: '',
                'email' => $customer->email ?: '',
                'can_assign' => !empty($assignState['can_assign']),
                'assign_hold_message' => $assignState['message'],
                'invoices' => $assignState['invoices'] ?? [],
            ];
        })->values();
    }

    /**
     * Above $5,000: any payment unlocks assign.
     * $5,000 or less: assign only after that invoice is paid in full.
     *
     * @return array{can_assign: bool, message: string, invoices: list<array{total: float, paid: float}>}
     */
    private function conversionAssignState(int $customerId, bool $includeSample): array
    {
        $states = $this->conversionAssignStates([$customerId], $includeSample);

        return $states[$customerId] ?? $this->emptyAssignState();
    }

    /**
     * @param list<int> $customerIds
     * @return array<int, array{can_assign: bool, message: string, invoices: list<array{total: float, paid: float}>}>
     */
    private function conversionAssignStates(array $customerIds, bool $includeSample): array
    {
        $customerIds = array_values(array_unique(array_filter(array_map('intval', $customerIds))));
        $states = [];
        foreach ($customerIds as $customerId) {
            $states[$customerId] = $this->emptyAssignState();
        }
        if (empty($customerIds)) {
            return $states;
        }

        $invoiceQuery = DB::table('invoices as inv')
            ->join('us_customer_account_payment_status_detail as pd', function ($join) {
                $join->on('pd.invoice_id', '=', 'inv.id')
                    ->where('pd.amount', '>', 0)
                    ->whereNull('pd.deleted_at');
            })
            ->whereIn('inv.customer_id', $customerIds)
            ->whereNull('inv.deleted_at')
            ->where('inv.status', 2)
            ->groupBy('inv.id', 'inv.customer_id', 'inv.total', 'inv.payment_status')
            ->select(
                'inv.id',
                'inv.customer_id',
                'inv.total',
                'inv.payment_status',
                DB::raw('SUM(pd.amount) as paid_amount')
            );

        if ($includeSample) {
            $invoiceQuery->where('inv.sample', 1);
        } else {
            $invoiceQuery->where(function ($q) {
                $q->whereNull('inv.sample')->orWhere('inv.sample', '!=', 1);
            });
        }

        $holdTotals = [];
        foreach ($invoiceQuery->get() as $invoice) {
            $customerId = (int) $invoice->customer_id;
            $total = round((float) ($invoice->total ?? 0), 2);
            $paid = round((float) ($invoice->paid_amount ?? 0), 2);
            $states[$customerId]['invoices'][] = [
                'id' => (int) ($invoice->id ?? 0),
                'total' => $total,
                'paid' => $paid,
            ];
            if ($this->invoiceAllowsConversionAssign($total, $paid, $invoice->payment_status)) {
                $states[$customerId]['can_assign'] = true;
                $states[$customerId]['message'] = '';
                continue;
            }
            if ($total <= self::PARTIAL_ASSIGN_MIN_TOTAL) {
                $holdTotals[$customerId][] = $total;
            }
        }

        $this->fillMissingInvoicePrices($states, $includeSample);

        foreach ($states as $customerId => $state) {
            $states[$customerId]['invoices'] = $this->uniqueInvoicePrices($state['invoices'] ?? []);
        }

        foreach ($holdTotals as $customerId => $totals) {
            if (!empty($states[$customerId]['can_assign'])) {
                continue;
            }
            $states[$customerId]['can_assign'] = false;
            $states[$customerId]['message'] = $this->assignHoldMessage($totals);
        }

        return $states;
    }

    /**
     * Price still shows when the assign query did not match a paid invoice row.
     *
     * @param array<int, array{can_assign: bool, message: string, invoices: list<array{total: float, paid: float}>}> $states
     */
    private function fillMissingInvoicePrices(array &$states, bool $includeSample): void
    {
        $missingIds = [];
        foreach ($states as $customerId => $state) {
            if (empty($state['invoices'])) {
                $missingIds[] = (int) $customerId;
            }
        }
        if (empty($missingIds) || !Schema::hasTable('invoices')) {
            return;
        }

        $fallback = DB::table('invoices as inv')
            ->whereIn('inv.customer_id', $missingIds)
            ->whereNull('inv.deleted_at')
            ->where('inv.total', '>', 0)
            ->where(function ($q) {
                $q->whereIn('inv.payment_status', [1, 2])
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('us_customer_account_payment_status_detail as pd')
                            ->whereColumn('pd.invoice_id', 'inv.id')
                            ->where('pd.amount', '>', 0)
                            ->whereNull('pd.deleted_at');
                    });
            });

        if (Schema::hasColumn('invoices', 'sample')) {
            if ($includeSample) {
                $fallback->where('inv.sample', 1);
            } else {
                $fallback->where(function ($q) {
                    $q->whereNull('inv.sample')->orWhere('inv.sample', '!=', 1);
                });
            }
        }

        foreach ($fallback->get(['inv.id', 'inv.customer_id', 'inv.total', 'inv.payment_status']) as $invoice) {
            $customerId = (int) $invoice->customer_id;
            $states[$customerId]['invoices'][] = [
                'id' => (int) $invoice->id,
                'total' => round((float) ($invoice->total ?? 0), 2),
                'paid' => 0.0,
            ];
        }
    }

    /**
     * @param list<array{total: float, paid: float}> $invoices
     * @return list<array{total: float, paid: float}>
     */
    private function uniqueInvoicePrices(array $invoices): array
    {
        $seen = [];
        $unique = [];
        foreach ($invoices as $invoice) {
            $id = (int) ($invoice['id'] ?? 0);
            $key = $id > 0
                ? 'id:' . $id
                : number_format((float) $invoice['total'], 2, '.', '') . '|' . number_format((float) $invoice['paid'], 2, '.', '');
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = [
                'id' => (int) ($invoice['id'] ?? 0),
                'total' => round((float) $invoice['total'], 2),
                'paid' => round((float) $invoice['paid'], 2),
            ];
        }

        usort($unique, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        return $unique;
    }

    /**
     * @return array{can_assign: bool, message: string, invoices: list<array{total: float, paid: float}>}
     */
    private function emptyAssignState(): array
    {
        return [
            'can_assign' => false,
            'message' => 'Invoices of $' . number_format(self::PARTIAL_ASSIGN_MIN_TOTAL, 0) . ' or less must be paid in full before assign.',
            'invoices' => [],
        ];
    }

    private function invoiceAllowsConversionAssign(float $total, float $paid, $paymentStatus): bool
    {
        $fullyPaid = ((int) $paymentStatus === 2) || ($paid > 0 && ($paid + 0.009) >= $total);
        if ($total > self::PARTIAL_ASSIGN_MIN_TOTAL) {
            return $paid > 0 || $fullyPaid;
        }

        return $fullyPaid;
    }

    /**
     * @param list<float> $holdTotals
     */
    private function assignHoldMessage(array $holdTotals): string
    {
        $holdTotals = array_values(array_unique(array_map(function ($total) {
            return round((float) $total, 2);
        }, $holdTotals)));

        if (count($holdTotals) === 1) {
            return 'Invoice $' . number_format($holdTotals[0], 2) . ' must be paid in full before assign.';
        }

        if (count($holdTotals) > 1 && count($holdTotals) <= 3) {
            $formatted = array_map(function ($total) {
                return '$' . number_format($total, 2);
            }, $holdTotals);

            return 'Invoices ' . implode(', ', $formatted) . ' must be paid in full before assign.';
        }

        return $this->emptyAssignState()['message'];
    }
}
