<?php

namespace App\Http\Controllers\API\Print247CeoDashboard\Concerns;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait HandlesInvoices
{
    public function invoices(Request $request): JsonResponse
    {
        /*
         * React (no code change):
         * - Short from/to (≤45 days) → Invoiced · this month = getInvoiceAnalysis EXACT
         * - No dates OR wide range → Outstanding · all = production pending ledger
         */
        $forInvoicedPeriod = $this->isInvoicedPeriodRequest($request);
        $includeLines = filter_var($request->input('include_lines', false), FILTER_VALIDATE_BOOLEAN);

        // Match MobileDashboardRepository::getInvoiceAnalysis — DB::table has no SoftDeletes scope.
        // Paid amounts via ONE leftJoinSub (not per-row correlated subquery / eager payment rows).
        $query = Invoice::withoutGlobalScope(SoftDeletingScope::class)
            ->select('invoices.*')
            ->selectRaw('COALESCE(ceo_paid.paid, 0) as ceo_amount_paid')
            ->selectRaw('ceo_paid.last_paid_at as ceo_last_paid_at');

        $this->joinInvoicePaidSubquery($query);

        if ($includeLines) {
            // Only when requested — default list skips line items entirely (major speed win).
            $query->with('invoiceDetail');
        }

        if ($forInvoicedPeriod) {
            $this->applyEligibleInvoiceScope($query);
            // No excluded customers/reps — getInvoiceAnalysis does not exclude them
        } else {
            $this->applyProductionLedgerInvoiceScope($query);
            // Pending filter uses joined ceo_paid (fast) instead of correlated SUM subquery
            $query->whereRaw('(invoices.total - COALESCE(ceo_paid.paid, 0)) > 0.009');
        }

        $filtered = $this->applyListFilters(
            $query,
            $request,
            'invoices.created_at',
            false,
            'invoices.sale_rep',
            'invoices.updated_at',
            'invoices.deleted_at',
            '-created_at',
            'datetime',
            false // date applied below for invoiced; outstanding ignores from/to
        );

        if ($filtered instanceof JsonResponse) {
            return $filtered;
        }

        if ($forInvoicedPeriod) {
            $this->applyInvoiceAnalysisDateFilter(
                $filtered,
                (string) $request->input('from'),
                (string) $request->input('to')
            );
        }

        if ($request->filled('customer_id')) {
            $filtered->where('invoices.customer_id', (int) $request->input('customer_id'));
        }

        if ($request->filled('order_id')) {
            $filtered->where(function ($q) use ($request) {
                $orderId = (int) $request->input('order_id');
                $q->where('invoices.id', $orderId)->orWhere('invoices.p_id', $orderId);
            });
        }

        if ($forInvoicedPeriod && $request->filled('status')) {
            $this->applyInvoiceStatusFilter($filtered, strtolower((string) $request->input('status')));
        }

        // Stable order with joined table (avoid ambiguous created_at)
        $filtered->getQuery()->orders = null;
        $sort = (string) $request->input('sort', '-created_at');
        $desc = strpos($sort, '-') === 0;
        $filtered->orderBy('invoices.created_at', $desc ? 'desc' : 'asc')
            ->orderBy('invoices.id', 'desc');

        $result = $this->paginateCollection($filtered, $request);

        $data = $result['items']->map(function (Invoice $inv) use ($includeLines) {
            return $this->transformInvoice($inv, $includeLines);
        })->values()->all();

        // Exact repository month total (for React / sanity — same SQL as getInvoiceAnalysis)
        if ($forInvoicedPeriod) {
            $from = (string) $request->input('from');
            $to = (string) $request->input('to');
            $result['meta']['invoice_analysis_total'] = $this->invoiceAnalysisPeriodTotal($from, $to);
            $cancelled = $this->invoiceCancelledPeriodStats($from, $to);
            $result['meta']['cancelled_total'] = $cancelled['amount'];
            $result['meta']['cancelled_count'] = $cancelled['invoice_count'];
            $result['meta']['source'] = 'mobile_dashboard_getInvoiceAnalysis';
        } else {
            $result['meta']['outstanding_total'] = $this->productionLedgerOutstandingTotal();
            $result['meta']['source'] = 'production_pending_ledger';
        }

        return $this->listResponse($data, $result['meta']);
    }

    public function invoiceShow(Request $request, $id): JsonResponse
    {
        $invoice = Invoice::withoutGlobalScope(SoftDeletingScope::class)
            ->select('invoices.*')
            ->selectRaw('COALESCE(ceo_paid.paid, 0) as ceo_amount_paid')
            ->selectRaw('ceo_paid.last_paid_at as ceo_last_paid_at');

        $this->joinInvoicePaidSubquery($invoice);

        $invoice->with('invoiceDetail');

        $invoice = $invoice->where('invoices.id', (int) $id)->first();

        if (!$invoice) {
            return $this->error('not_found', 'Invoice not found', 404);
        }

        return $this->itemResponse($this->transformInvoice($invoice, true));
    }

    /** One aggregated payment join — replaces N payment-detail rows + correlated pending SUM. */
    protected function joinInvoicePaidSubquery(Builder $query): void
    {
        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select(
                'invoice_id',
                DB::raw('SUM(amount) as paid'),
                DB::raw('MAX(created_at) as last_paid_at')
            )
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $query->leftJoinSub($paidSub, 'ceo_paid', function ($join) {
            $join->on('ceo_paid.invoice_id', '=', 'invoices.id');
        });
    }

    /** Distinct invoice ids that have a production order (new_status = 3). */
    protected function joinProductionInvoiceIds(Builder $query): void
    {
        $prodSub = DB::table('invoice_details as idet')
            ->join('us_customer_order as uco', 'uco.invoice_detail_id', '=', 'idet.id')
            ->where('uco.new_status', 3)
            ->whereNull('uco.deleted_at')
            ->select('idet.invoice_id')
            ->distinct();

        $query->leftJoinSub($prodSub, 'ceo_prod', function ($join) {
            $join->on('ceo_prod.invoice_id', '=', 'invoices.id');
        });
    }

    /**
     * True when from/to looks like a single-month "Invoiced · this month" window.
     */
    protected function isInvoicedPeriodRequest(Request $request): bool
    {
        $from = $request->input('from');
        $to = $request->input('to');

        if (!$from || !$to) {
            return false;
        }

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $from) ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $to)) {
            return false;
        }

        try {
            $start = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
            $end = Carbon::createFromFormat('Y-m-d', $to)->startOfDay();
        } catch (\Exception $e) {
            return false;
        }

        return $start->diffInDays($end) <= 45;
    }

    /**
     * Same eligible set as MobileDashboardRepository::getInvoiceAnalysis.
     * Uses production-id join (one scan) instead of per-row EXISTS.
     */
    protected function applyEligibleInvoiceScope(Builder $query): void
    {
        $this->joinProductionInvoiceIds($query);

        $query->whereNull('invoices.delete_status')
            ->where(function ($w) {
                $w->where('invoices.po_num', 'manual')
                    ->orWhereNotNull('ceo_prod.invoice_id');
            });
    }

    /**
     * Same month bucketing as getInvoiceAnalysis (YEAR/MONTH of created_at).
     */
    protected function applyInvoiceAnalysisDateFilter(Builder $query, string $from, string $to): void
    {
        try {
            $start = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
            $end = Carbon::createFromFormat('Y-m-d', $to)->startOfDay();
        } catch (\Exception $e) {
            return;
        }

        // Full calendar month → exact YEAR + MONTH (repository chart bucket)
        if ($start->day === 1
            && $end->isSameMonth($start)
            && (int) $end->day === (int) $start->daysInMonth
        ) {
            $query->whereYear('invoices.created_at', (int) $start->year)
                ->whereMonth('invoices.created_at', (int) $start->month);

            return;
        }

        // Partial month window — still DATE(created_at), same calendar as MONTH()
        $query->whereRaw('DATE(invoices.created_at) >= ?', [$from])
            ->whereRaw('DATE(invoices.created_at) <= ?', [$to]);
    }

    /** Exact SUM(total) as getInvoiceAnalysis for the from/to window. */
    protected function invoiceAnalysisPeriodTotal(string $from, string $to): float
    {
        $q = DB::table('invoices as i')
            ->whereNull('i.delete_status')
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', 3);
                    });
            });

        try {
            $start = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
            $end = Carbon::createFromFormat('Y-m-d', $to)->startOfDay();
            if ($start->day === 1
                && $end->isSameMonth($start)
                && (int) $end->day === (int) $start->daysInMonth
            ) {
                $q->whereYear('i.created_at', (int) $start->year)
                    ->whereMonth('i.created_at', (int) $start->month);
            } else {
                $q->whereRaw('DATE(i.created_at) >= ?', [$from])
                    ->whereRaw('DATE(i.created_at) <= ?', [$to]);
            }
        } catch (\Exception $e) {
            return 0.0;
        }

        return $this->money($q->sum('i.total'));
    }

    /**
     * Cancelled · this month — same date window + eligible set as invoiced,
     * but cancelled (delete_status / status=1 / manual_cancel_tag / soft-deleted).
     *
     * @return array{amount: float, invoice_count: int}
     */
    protected function invoiceCancelledPeriodStats(string $from, string $to): array
    {
        $q = DB::table('invoices as i')
            ->where(function ($w) {
                $w->whereNotNull('i.delete_status')
                    ->orWhere('i.status', 1)
                    ->orWhereRaw('COALESCE(i.manual_cancel_tag, 0) = 1')
                    ->orWhereNotNull('i.deleted_at');
            })
            ->where(function ($w) {
                $w->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', 3);
                    });
            });

        try {
            $start = Carbon::createFromFormat('Y-m-d', $from)->startOfDay();
            $end = Carbon::createFromFormat('Y-m-d', $to)->startOfDay();
            if ($start->day === 1
                && $end->isSameMonth($start)
                && (int) $end->day === (int) $start->daysInMonth
            ) {
                $q->whereYear('i.created_at', (int) $start->year)
                    ->whereMonth('i.created_at', (int) $start->month);
            } else {
                $q->whereRaw('DATE(i.created_at) >= ?', [$from])
                    ->whereRaw('DATE(i.created_at) <= ?', [$to]);
            }
        } catch (\Exception $e) {
            return ['amount' => 0.0, 'invoice_count' => 0];
        }

        $row = $q->selectRaw('COALESCE(SUM(i.total), 0) as amount, COUNT(*) as invoice_count')->first();

        return [
            'amount' => $this->money($row->amount ?? 0),
            'invoice_count' => (int) ($row->invoice_count ?? 0),
        ];
    }

    protected function productionLedgerOutstandingTotal(): float
    {
        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select('invoice_id', DB::raw('SUM(amount) as paid'))
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $row = DB::table('invoices as i')
            ->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->leftJoinSub($paidSub, 'p', function ($join) {
                $join->on('p.invoice_id', '=', 'i.id');
            })
            ->whereNull('i.deleted_at')
            ->where('i.status', 2)
            ->whereRaw('NOT (COALESCE(i.manual_cancel_tag, 0) <=> 1)')
            ->where(function ($q) {
                $q->whereNull('i.po_num')->orWhere('i.po_num', '!=', 'merge');
            })
            ->where(function ($q) {
                $q->where(function ($manual) {
                    $manual->where('i.po_num', 'manual')
                        ->whereNotNull('i.odoo_id')
                        ->where('i.odoo_id', '!=', '');
                })->orWhere(function ($production) {
                    $production->where(function ($notManual) {
                        $notManual->whereNull('i.po_num')->orWhere('i.po_num', '!=', 'manual');
                    })->whereExists(function ($exists) {
                        $exists->select(DB::raw(1))
                            ->from('invoice_details as idet')
                            ->join('us_customer_order as uco', 'uco.invoice_detail_id', '=', 'idet.id')
                            ->whereColumn('idet.invoice_id', 'i.id')
                            ->where('uco.new_status', 3)
                            ->whereNull('uco.deleted_at');
                    });
                });
            })
            ->selectRaw('ROUND(SUM(GREATEST(i.total - COALESCE(p.paid, 0), 0)), 2) as pending')
            ->first();

        return $this->money($row->pending ?? 0);
    }

    /**
     * Same eligibility as ProductionPendingLedgerController::productionInvoiceBase().
     * Production eligibility via join (not correlated EXISTS).
     */
    protected function applyProductionLedgerInvoiceScope(Builder $query): void
    {
        $this->joinProductionInvoiceIds($query);

        $query->whereNotNull('invoices.customer_id')
            ->whereNull('invoices.deleted_at')
            ->where('invoices.status', 2)
            ->whereRaw('NOT (COALESCE(invoices.manual_cancel_tag, 0) <=> 1)')
            ->where(function ($q) {
                $q->whereNull('invoices.po_num')->orWhere('invoices.po_num', '!=', 'merge');
            })
            ->where(function ($q) {
                $q->where(function ($manual) {
                    $manual->where('invoices.po_num', 'manual')
                        ->whereNotNull('invoices.odoo_id')
                        ->where('invoices.odoo_id', '!=', '');
                })->orWhere(function ($production) {
                    $production->where(function ($notManual) {
                        $notManual->whereNull('invoices.po_num')->orWhere('invoices.po_num', '!=', 'manual');
                    })->whereNotNull('ceo_prod.invoice_id');
                });
            });
    }

    /** @deprecated Prefer joinInvoicePaidSubquery + WHERE on ceo_paid */
    protected function applyProductionLedgerPendingOnly(Builder $query): void
    {
        $query->whereRaw(
            '(invoices.total - COALESCE((
                SELECT SUM(d.amount)
                FROM us_customer_account_payment_status_detail d
                WHERE d.invoice_id = invoices.id
                  AND d.deleted_at IS NULL
            ), 0)) > 0.009'
        );
    }

    protected function transformInvoice(Invoice $invoice, $includeLines = false): array
    {
        // Prefer joined aggregate (list/show). Fallback to relation sum for any other caller.
        if (isset($invoice->ceo_amount_paid)) {
            $amountPaid = $this->money($invoice->ceo_amount_paid);
            $lastPaidAt = $invoice->ceo_last_paid_at ?? null;
        } else {
            $payments = $invoice->customer_payment_status_detail_count ?? collect();
            $amountPaid = $this->money($payments->sum('amount'));
            $lastPaidAt = $payments->isNotEmpty()
                ? $payments->sortByDesc('created_at')->first()->created_at
                : null;
        }

        $discount = $this->money($invoice->discount_amount ?? 0);
        $total = $this->money($invoice->total);
        $balance = $this->money(max(0, $total - $amountPaid));
        $status = $this->mapInvoiceStatus($invoice, $amountPaid, $balance);

        $paidAt = null;
        if ($status === 'paid' && $lastPaidAt) {
            $paidAt = $this->toUtcIso($lastPaidAt);
        }

        $quoteId = is_numeric($invoice->po_num) ? (int) $invoice->po_num : null;
        // Same money as before when RFQ exists; avoid loading rfq relation on every list row.
        $quotedTotal = $quoteId ? $this->money($invoice->total) : null;

        $row = [
            'id' => (int) $invoice->id,
            'number' => 'INV-' . $invoice->id,
            'zoho_id' => null,
            'order_id' => (int) ($invoice->p_id ?: $invoice->id),
            'quote_id' => $quoteId,
            'customer_id' => $invoice->customer_id ? (int) $invoice->customer_id : null,
            'rep_id' => $invoice->sale_rep ? (int) $invoice->sale_rep : null,
            'invoice_date' => $this->toDateOnly($invoice->created_at),
            'due_date' => $this->toDateOnly($invoice->due_date ?? null),
            'created_at' => $this->toUtcIso($invoice->created_at),
            'status' => $status,
            'approved_at' => (int) ($invoice->status ?? 0) === 2 ? $this->toUtcIso($invoice->updated_at) : null,
            'approved_by' => null,
            'paid_at' => $paidAt,
            'cancelled_at' => (!empty($invoice->delete_status) || (int) ($invoice->status ?? 0) === 1)
                ? $this->toUtcIso($invoice->updated_at)
                : null,
            'cancel_reason' => null,
            'replaces_invoice_id' => $invoice->p_id ? (int) $invoice->p_id : null,
            'subtotal' => $total,
            'discount' => $discount,
            'tax' => 0.00,
            'shipping' => 0.00,
            'total' => $total,
            'currency' => $this->currency(),
            'amount_paid' => $amountPaid,
            'balance' => $balance,
            'quoted_total' => $quotedTotal,
            'shared_at' => null,
            'shared_channel' => null,
            'deleted_at' => $this->toUtcIso($invoice->deleted_at ?? null),
        ];

        if ($includeLines) {
            $row['lines'] = ($invoice->invoiceDetail ?? collect())->map(function ($line) {
                $line->setAppends([]);
                $qty = (float) ($line->unit_quantity ?? $line->quantity ?? 0);
                $unit = (float) ($line->unit_cost ?? 0);
                $lineTotal = (float) ($line->total ?? ($qty * $unit));

                return [
                    'product_id' => $line->product_id ? (int) $line->product_id : null,
                    'description' => (string) ($line->job_name ?? $line->description ?? ''),
                    'quantity' => $qty,
                    'unit_price' => $this->money($unit),
                    'line_total' => $this->money($lineTotal),
                ];
            })->values()->all();
        }

        return $row;
    }

    protected function applyInvoiceStatusFilter($query, $status)
    {
        if ($status === 'draft') {
            $query->where('invoices.status', '!=', 2)->whereNull('invoices.delete_status')->where(function ($q) {
                $q->whereNull('invoices.payment_status')->orWhere('invoices.payment_status', 0);
            });
        } elseif ($status === 'issued' || $status === 'approved') {
            $query->where('invoices.status', 2)->whereNull('invoices.delete_status')->where(function ($q) {
                $q->whereNull('invoices.payment_status')->orWhere('invoices.payment_status', 0);
            });
        } elseif ($status === 'partially_paid') {
            $query->where('invoices.payment_status', 1)->whereNull('invoices.delete_status');
        } elseif ($status === 'paid') {
            $query->where('invoices.payment_status', 2)->whereNull('invoices.delete_status');
        } elseif ($status === 'cancelled' || $status === 'void') {
            $query->where(function ($q) {
                $q->where('invoices.status', 1)->orWhereNotNull('invoices.delete_status');
            });
        }
    }
}
