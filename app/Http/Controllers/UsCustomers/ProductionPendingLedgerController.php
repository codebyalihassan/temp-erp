<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProductionPendingLedgerController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(checkUserRoles('admin', 'accountant'), 403, 'Only admin and accountant can open this ledger.');
        $search = trim((string) $request->query('q', ''));
        $customerId = (int) $request->query('customer_id', 0);
        $dateFrom = $this->parseFilterDate($request->query('from'));
        $dateTo = $this->parseFilterDate($request->query('to'));
        $paymentFilter = $this->parsePaymentFilter($request->query('payment'));
        // Default: production only (manual invoices excluded).
        $typeFilter = $this->parseTypeFilter($request->query('type', 'production'));

        $rows = $this->companyRows($search, $dateFrom, $dateTo, $paymentFilter, $typeFilter);
        $grandPending = round((float) $rows->sum('pending'), 2);
        $grandPendingInvoices = (int) $rows->sum('pending_invoices');
        $monthSummary = $this->monthWiseSummary($search, $dateFrom, $dateTo, $typeFilter);

        $invoices = collect();
        $selected = null;
        if ($customerId > 0) {
            $selected = $rows->firstWhere('customer_id', $customerId);
            $invoices = $this->invoiceRows($customerId, $dateFrom, $dateTo, $paymentFilter, $typeFilter);
        }

        return view('voyager::production-pending-ledger.index', [
            'search' => $search,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'paymentFilter' => $paymentFilter,
            'typeFilter' => $typeFilter,
            'rows' => $rows,
            'grandPending' => $grandPending,
            'grandPendingInvoices' => $grandPendingInvoices,
            'monthSummary' => $monthSummary,
            'customerId' => $customerId,
            'selected' => $selected,
            'invoices' => $invoices,
        ]);
    }

    protected function productionInvoiceBase()
    {
        $paidSub = DB::table('us_customer_account_payment_status_detail')
            ->select('invoice_id', DB::raw('SUM(amount) as paid'))
            ->whereNull('deleted_at')
            ->groupBy('invoice_id');

        $query = DB::table('invoices as i')
            ->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->leftJoinSub($paidSub, 'p', function ($join) {
                $join->on('p.invoice_id', '=', 'i.id');
            })
            ->whereNull('i.deleted_at')
            ->where('i.status', 2)
            // Any invoice with this tag is excluded, manual or production.
            ->whereRaw('NOT (COALESCE(i.manual_cancel_tag, 0) <=> 1)')
            ->where(function ($q) {
                $q->whereNull('i.po_num')->orWhere('i.po_num', '!=', 'merge');
            })
            // Manual invoices only when an Odoo id is set. Other invoices need a production order.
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
            });

        return $query;
    }

    protected function parseFilterDate($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $dt = \DateTime::createFromFormat('Y-m-d', $value);

        return ($dt && $dt->format('Y-m-d') === $value) ? $value : null;
    }

    protected function parsePaymentFilter($value): string
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, ['unpaid', 'partial'], true) ? $value : '';
    }

    protected function parseTypeFilter($value): string
    {
        $value = strtolower(trim((string) $value));

        return in_array($value, ['production', 'manual', 'all'], true) ? $value : 'production';
    }

    protected function applyDateFilter($query, ?string $dateFrom, ?string $dateTo)
    {
        return $query
            ->when($dateFrom, function ($q) use ($dateFrom) {
                $q->whereDate('i.date', '>=', $dateFrom);
            })
            ->when($dateTo, function ($q) use ($dateTo) {
                $q->whereDate('i.date', '<=', $dateTo);
            });
    }

    protected function applyPaymentFilter($query, string $paymentFilter)
    {
        if ($paymentFilter === 'unpaid') {
            // No payment recorded (or paid amount is effectively zero).
            return $query->whereRaw('COALESCE(p.paid, 0) <= 0.009');
        }
        if ($paymentFilter === 'partial') {
            // Some amount paid, but still open balance.
            return $query->whereRaw('COALESCE(p.paid, 0) > 0.009');
        }

        return $query;
    }

    protected function applyTypeFilter($query, string $typeFilter)
    {
        if ($typeFilter === 'production') {
            return $query->where(function ($q) {
                $q->whereNull('i.po_num')->orWhere('i.po_num', '!=', 'manual');
            });
        }
        if ($typeFilter === 'manual') {
            return $query->where('i.po_num', 'manual');
        }

        return $query;
    }

    /**
     * Month-wise unpaid / partial / total pending (ignores payment dropdown so breakdown stays visible).
     */
    protected function monthWiseSummary(string $search, ?string $dateFrom = null, ?string $dateTo = null, string $typeFilter = 'production')
    {
        $rows = $this->applyTypeFilter(
            $this->applyDateFilter($this->productionInvoiceBase(), $dateFrom, $dateTo),
            $typeFilter
        )
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('c.company_name', 'like', '%' . $search . '%')
                        ->orWhere('c.name', 'like', '%' . $search . '%');
                });
            })
            ->whereRaw('GREATEST(i.total - COALESCE(p.paid, 0), 0) > 0.009')
            ->groupBy(DB::raw("DATE_FORMAT(i.date, '%Y-%m')"))
            ->orderBy(DB::raw("DATE_FORMAT(i.date, '%Y-%m')"))
            ->select([
                DB::raw("DATE_FORMAT(i.date, '%Y-%m') as month_key"),
                DB::raw("COUNT(DISTINCT CASE WHEN COALESCE(p.paid, 0) <= 0.009 THEN i.id END) as unpaid_count"),
                DB::raw("ROUND(SUM(CASE WHEN COALESCE(p.paid, 0) <= 0.009 THEN GREATEST(i.total - COALESCE(p.paid, 0), 0) ELSE 0 END), 2) as unpaid"),
                DB::raw("COUNT(DISTINCT CASE WHEN COALESCE(p.paid, 0) > 0.009 THEN i.id END) as partial_count"),
                DB::raw("ROUND(SUM(CASE WHEN COALESCE(p.paid, 0) > 0.009 THEN GREATEST(i.total - COALESCE(p.paid, 0), 0) ELSE 0 END), 2) as partial"),
                DB::raw('COUNT(DISTINCT i.id) as total_count'),
                DB::raw('ROUND(SUM(GREATEST(i.total - COALESCE(p.paid, 0), 0)), 2) as total'),
            ])
            ->get();

        return $rows->map(function ($row) {
            $dt = \DateTime::createFromFormat('Y-m', (string) $row->month_key);
            $row->label = $dt ? $dt->format('M Y') : (string) $row->month_key;

            return $row;
        });
    }

    protected function companyRows(string $search, ?string $dateFrom = null, ?string $dateTo = null, string $paymentFilter = '', string $typeFilter = 'production')
    {
        $query = $this->applyTypeFilter(
            $this->applyPaymentFilter(
                $this->applyDateFilter($this->productionInvoiceBase(), $dateFrom, $dateTo),
                $paymentFilter
            ),
            $typeFilter
        )
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('c.company_name', 'like', '%' . $search . '%')
                        ->orWhere('c.name', 'like', '%' . $search . '%');
                });
            })
            ->groupBy('c.id', 'c.company_name', 'c.name')
            ->select([
                'c.id as customer_id',
                'c.company_name',
                'c.name',
                DB::raw('COUNT(DISTINCT CASE WHEN GREATEST(i.total - COALESCE(p.paid, 0), 0) > 0.009 THEN i.id END) as pending_invoices'),
                DB::raw('ROUND(SUM(GREATEST(i.total - COALESCE(p.paid, 0), 0)), 2) as pending'),
            ])
            ->havingRaw('pending > 0.009')
            ->orderByDesc('pending');

        return $query->get();
    }

    protected function invoiceRows(int $customerId, ?string $dateFrom = null, ?string $dateTo = null, string $paymentFilter = '', string $typeFilter = 'production')
    {
        return $this->applyTypeFilter(
            $this->applyPaymentFilter(
                $this->applyDateFilter($this->productionInvoiceBase(), $dateFrom, $dateTo),
                $paymentFilter
            ),
            $typeFilter
        )
            ->where('i.customer_id', $customerId)
            ->select([
                'i.id',
                'i.date',
                'i.total',
                'i.po_num',
                DB::raw('COALESCE(p.paid, 0) as paid'),
                DB::raw('GREATEST(i.total - COALESCE(p.paid, 0), 0) as pending'),
            ])
            ->whereRaw('GREATEST(i.total - COALESCE(p.paid, 0), 0) > 0.009')
            ->orderByDesc('i.date')
            ->orderByDesc('i.id')
            ->get();
    }
}
