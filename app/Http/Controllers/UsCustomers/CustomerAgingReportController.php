<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\Invoice;
use App\PaymentTerm;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerAgingReportController extends Controller
{
    /**
     * Customer aging / statement report.
     * Invoices whose related order(s) are in production (new_status = 3).
     */
    public function index(Request $request)
    {
        $customerId = (int) $request->query('customer_id', 0);
        $asOfInput = $request->query('as_of');
        $asOf = $this->resolveAsOfDate($asOfInput);

        $customer = $customerId > 0
            ? Customer::with(['paymentTerm', 'company', 'country', 'contact_first', 'currency'])->find($customerId)
            : null;

        $report = $customer
            ? $this->buildReport($customer, $asOf)
            : $this->emptyReport($asOf);

        $customers = Customer::query()
            ->select('id', 'company_name', 'name')
            ->whereNotNull('company_name')
            ->where('company_name', '!=', '')
            ->orderBy('company_name')
            ->get();

        return view('voyager::us-customers.customer-aging-report.index', [
            'customerId' => $customerId,
            'customer' => $customer,
            'customers' => $customers,
            'asOf' => $asOf,
            'report' => $report,
        ]);
    }

    public function printPdf(Request $request)
    {
        $customerId = (int) $request->query('customer_id', 0);
        if ($customerId < 1) {
            abort(422, 'customer_id is required');
        }

        $asOf = $this->resolveAsOfDate($request->query('as_of'));
        $customer = Customer::with(['paymentTerm', 'company', 'country', 'contact_first', 'currency'])->findOrFail($customerId);
        $report = $this->buildReport($customer, $asOf);

        $fileName = 'Customer_Aging_Statement_' . $customerId . '_' . $asOf->format('Y-m-d') . '.pdf';
        $pdf = Pdf::loadView('voyager::us-customers.customer-aging-report.statement-pdf', [
            'customer' => $customer,
            'asOf' => $asOf,
            'report' => $report,
        ])->setPaper('letter', 'portrait');

        if (function_exists('commercialInvoicePdfOptions')) {
            $pdf->setOptions(commercialInvoicePdfOptions());
        }

        return $pdf->download($fileName);
    }

    /**
     * Same overdue rule as the aging statement: a production invoice with a
     * balance whose due date (ship / delivery / no-shipment tag, from the
     * payment term clock) is before today.
     */
    public function customerHasOverdueBalance($customer, ?Carbon $asOf = null): bool
    {
        $customerId = is_object($customer) ? (int) $customer->id : (int) $customer;
        if ($customerId < 1) {
            return false;
        }

        $asOf = $asOf ? $asOf->copy()->startOfDay() : Carbon::today();
        $cacheKey = $customerId . ':' . $asOf->toDateString();
        static $cache = [];
        if (array_key_exists($cacheKey, $cache)) {
            return $cache[$cacheKey];
        }

        if (!$customer instanceof Customer) {
            $customer = Customer::with('paymentTerm')->find($customerId);
        }
        if (!$customer) {
            return $cache[$cacheKey] = false;
        }

        $report = $this->buildReport($customer, $asOf);
        foreach ($report['rows'] as $row) {
            if ((int) ($row['days_late'] ?? 0) > 0 && (float) ($row['amount_due'] ?? 0) > 0.009) {
                return $cache[$cacheKey] = true;
            }
        }

        return $cache[$cacheKey] = false;
    }

    protected function resolveAsOfDate($asOfInput): Carbon
    {
        try {
            if ($asOfInput) {
                return Carbon::parse($asOfInput)->startOfDay();
            }
        } catch (\Throwable $e) {
            // fall through
        }

        return Carbon::today();
    }

    protected function emptyReport(Carbon $asOf): array
    {
        return [
            'as_of' => $asOf,
            'rows' => collect(),
            'aging' => [
                'current' => 0.0,
                'under_15' => 0.0,
                'under_30' => 0.0,
                'under_45' => 0.0,
                'under_60' => 0.0,
                'over_60' => 0.0,
            ],
            'totals' => [
                'invoice_amt' => 0.0,
                'amt_paid' => 0.0,
                'credits' => 0.0,
                'late_fees' => 0.0,
                'amount_due' => 0.0,
                'invoice_count' => 0,
            ],
            'unapplied_payment' => 0.0,
            'balance_due' => 0.0,
            'due_days' => null,
            'payment_term' => null,
            'clock_note' => null,
        ];
    }

    protected function buildReport(Customer $customer, Carbon $asOf): array
    {
        $clock = $this->resolvePaymentClock($customer);

        $orderSelect = ['id', 'invoice_detail_id', 'inv_no', 'new_status', 'job_date', 'production_not_ship', 'updated_at'];
        if (Schema::hasColumn('us_customer_order', 'production_not_ship_at')) {
            $orderSelect[] = 'production_not_ship_at';
        }

        $invoices = Invoice::query()
            ->with([
                'customer_payment_status_detail',
                'invoiceDiscounts',
                'invoiceDetail.order' => function ($q) use ($orderSelect) {
                    $q->select($orderSelect);
                },
            ])
            ->where('customer_id', $customer->id)
            ->where('status', 2)
            ->where(function ($q) {
                $q->whereNull('manual_cancel_tag')
                    ->orWhere('manual_cancel_tag', '!=', 1);
            })
            ->where(function ($q) {
                $q->whereNull('po_num')->orWhere('po_num', '!=', 'merge');
            })
            ->whereHas('invoiceDetail.order', function ($q) {
                $q->where('new_status', 3);
            })
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $eventDates = $this->resolveEventDatesForInvoices($invoices);

        $rows = $invoices->map(function (Invoice $invoice) use ($asOf, $clock, $eventDates) {
            return $this->mapInvoiceRow($invoice, $asOf, $clock, $eventDates[$invoice->id] ?? ['ship' => null, 'delivery' => null, 'tag' => null]);
        })->filter(function (array $row) {
            // Clock starts only when the payment-term date exists (ship and/or delivery).
            return $row['basis_date'] !== null && $row['amount_due'] > 0.009;
        })->values();

        $aging = [
            'current' => 0.0,
            'under_15' => 0.0,
            'under_30' => 0.0,
            'under_45' => 0.0,
            'under_60' => 0.0,
            'over_60' => 0.0,
        ];

        foreach ($rows as $row) {
            $bucket = $row['aging_bucket'];
            if (isset($aging[$bucket])) {
                $aging[$bucket] += $row['amount_due'];
            }
        }

        $totals = [
            'invoice_amt' => round($rows->sum('invoice_amt'), 2),
            'amt_paid' => round($rows->sum('amt_paid'), 2),
            'credits' => round($rows->sum('credit'), 2),
            'late_fees' => round($rows->sum('late_fee'), 2),
            'amount_due' => round($rows->sum('amount_due'), 2),
            'invoice_count' => $rows->count(),
        ];

        $unapplied = $this->unappliedPaymentForCustomer((int) $customer->id);
        $balanceDue = $totals['amount_due'];

        return [
            'as_of' => $asOf,
            'rows' => $rows,
            'aging' => array_map(fn ($v) => round($v, 2), $aging),
            'totals' => $totals,
            'unapplied_payment' => $unapplied,
            'balance_due' => $balanceDue,
            'due_days' => $clock['ship_days'] ?? $clock['deliver_days'],
            'payment_term' => $clock['label'],
            'clock_note' => $clock['note'],
        ];
    }

    /**
     * Clock from the customer's payment term (all types, including legacy Net 15/30/45/60).
     * After-ship / due_days → ship date. After-delivered → delivery date.
     * Both real credit periods → earlier due date.
     * A 0-day ship clock does not override after-delivery.
     * No credit days → due on ship date (same day).
     */
    protected function resolvePaymentClock(Customer $customer): array
    {
        $term = resolveCustomerPaymentTerm($customer);
        $shipDays = 0;
        $deliverDays = null;
        $label = null;

        if ($term instanceof PaymentTerm) {
            $label = $term->customer_display_name ?: $term->name;
            $clock = $term->agingClock();
            $shipDays = $clock['ship_days'];
            $deliverDays = $clock['deliver_days'];
        }

        $parts = [];
        if ($shipDays !== null) {
            $parts[] = ((int) $shipDays === 0)
                ? 'ship date (same day)'
                : 'ship date + ' . $shipDays . ' days';
        }
        if ($deliverDays !== null) {
            $parts[] = ((int) $deliverDays === 0)
                ? 'delivery date (same day)'
                : 'delivery date + ' . $deliverDays . ' days';
        }

        $note = count($parts) > 1
            ? 'Due date = earlier of ' . implode(' and ', $parts)
            : 'Due date = ' . ($parts[0] ?? 'ship date (same day)');

        return [
            'ship_days' => $shipDays,
            'deliver_days' => $deliverDays,
            'label' => $label,
            'note' => $note,
        ];
    }

    protected function mapInvoiceRow(Invoice $invoice, Carbon $asOf, array $clock, array $dates): array
    {
        $invDate = $invoice->date ? Carbon::parse($invoice->date)->startOfDay() : Carbon::parse($invoice->created_at)->startOfDay();
        $shipDate = $dates['ship'] ?? null;
        $deliveryDate = $dates['delivery'] ?? null;
        $tagDate = $dates['tag'] ?? null;

        $candidates = [];
        if ($clock['ship_days'] !== null && $shipDate) {
            $candidates[] = [
                'basis' => 'ship',
                'date' => $shipDate,
                'days' => (int) $clock['ship_days'],
                'due' => $shipDate->copy()->addDays((int) $clock['ship_days']),
            ];
        }
        if ($clock['deliver_days'] !== null && $deliveryDate) {
            $candidates[] = [
                'basis' => 'delivery',
                'date' => $deliveryDate,
                'days' => (int) $clock['deliver_days'],
                'due' => $deliveryDate->copy()->addDays((int) $clock['deliver_days']),
            ];
        }
        if ($tagDate && $candidates === []) {
            $days = $clock['ship_days'] !== null ? (int) $clock['ship_days'] : (int) ($clock['deliver_days'] ?? 0);
            $candidates[] = [
                'basis' => 'tag',
                'date' => $tagDate,
                'days' => $days,
                'due' => $tagDate->copy()->addDays($days),
            ];
        }

        $chosen = null;
        foreach ($candidates as $candidate) {
            if ($chosen === null || $candidate['due']->lt($chosen['due'])) {
                $chosen = $candidate;
            }
        }

        $dueDate = $chosen['due'] ?? null;
        $daysLate = 0;
        if ($dueDate && $asOf->greaterThan($dueDate)) {
            $daysLate = (int) $asOf->diffInDays($dueDate);
        }

        $basisLabel = null;
        if ($chosen) {
            $prefix = $chosen['basis'] === 'delivery'
                ? 'Delivered'
                : ($chosen['basis'] === 'tag' ? 'No Shipment tag' : 'Ship');
            $basisLabel = (int) $chosen['days'] === 0
                ? $prefix . ' (same day)'
                : $prefix . ' + ' . $chosen['days'];
        }

        $invoiceAmt = (float) ($invoice->total ?? 0);
        $amtPaid = (float) $invoice->customer_payment_status_detail->sum('amount');
        $credit = (float) ($invoice->discount_amount ?? 0);
        if ($invoice->relationLoaded('invoiceDiscounts') && $invoice->invoiceDiscounts->isNotEmpty()) {
            $credit = max($credit, (float) $invoice->invoiceDiscounts->sum('discount_amount'));
        }
        $lateFee = 0.0;
        $amountDue = round(max(0, $invoiceAmt - $amtPaid - $credit), 2);

        return [
            'invoice_id' => $invoice->id,
            'inv_no' => (string) $invoice->id,
            'inv_ref' => $invoice->inv_ref,
            'invoice_amt' => round($invoiceAmt, 2),
            'amt_paid' => round($amtPaid, 2),
            'credit' => round($credit, 2),
            'late_fee' => $lateFee,
            'amount_due' => $amountDue,
            'days_late' => $daysLate,
            'due_date' => $dueDate,
            'inv_date' => $invDate,
            'ship_date' => $shipDate,
            'delivery_date' => $deliveryDate,
            'basis' => $chosen['basis'] ?? null,
            'basis_date' => $chosen['date'] ?? null,
            'basis_label' => $basisLabel,
            'aging_bucket' => $this->agingBucket($daysLate),
            'type' => 'Invoice',
        ];
    }

    /**
     * Earliest ship / delivery date per invoice (production orders only).
     * Ship: tracking ship_date, else packing list manual_ship_date / date.
     * Delivery: shipment tracking delivery_date.
     *
     * @return array<int, array{ship: ?Carbon, delivery: ?Carbon}>
     */
    protected function resolveEventDatesForInvoices($invoices): array
    {
        $empty = ['ship' => null, 'delivery' => null, 'tag' => null];
        $invoiceOrderIds = [];
        $allOrderIds = [];
        $tagByOrder = [];

        foreach ($invoices as $invoice) {
            $orderIds = [];
            foreach ($invoice->invoiceDetail as $detail) {
                $order = $detail->order;
                if ($order && (int) $order->new_status === 3) {
                    $oid = (int) $order->id;
                    $orderIds[] = $oid;
                    if ((int) ($order->production_not_ship ?? 0) === 1) {
                        $tag = $this->parseReportDate($order->production_not_ship_at ?? null)
                            ?: $this->parseReportDate($order->updated_at ?? null);
                        if ($tag && (!isset($tagByOrder[$oid]) || $tag->lt($tagByOrder[$oid]))) {
                            $tagByOrder[$oid] = $tag;
                        }
                    }
                }
            }
            $orderIds = array_values(array_unique(array_filter($orderIds)));
            $invoiceOrderIds[$invoice->id] = $orderIds;
            foreach ($orderIds as $oid) {
                $allOrderIds[] = $oid;
            }
        }

        $allOrderIds = array_values(array_unique($allOrderIds));
        $byOrder = [];
        foreach ($allOrderIds as $oid) {
            $byOrder[$oid] = $empty;
        }

        if ($allOrderIds !== []) {
            $trackingRows = DB::table('us_order_packing_list_orders as plo')
                ->tap(fn ($q) => applyShipmentTrackingPackingJoin($q, 'plo.packing_list_id', 'st', 'inner'))
                ->whereIn('plo.order_id', $allOrderIds)
                ->select('plo.order_id', 'st.ship_date', 'st.delivery_date')
                ->get();

            $ordersWithShip = [];
            foreach ($trackingRows as $row) {
                $oid = (int) $row->order_id;
                $ship = $this->parseReportDate($row->ship_date ?? null);
                $delivery = $this->parseReportDate($row->delivery_date ?? null);
                if ($ship && ($byOrder[$oid]['ship'] === null || $ship->lt($byOrder[$oid]['ship']))) {
                    $byOrder[$oid]['ship'] = $ship;
                    $ordersWithShip[$oid] = true;
                }
                if ($delivery && ($byOrder[$oid]['delivery'] === null || $delivery->lt($byOrder[$oid]['delivery']))) {
                    $byOrder[$oid]['delivery'] = $delivery;
                }
            }

            $missingShip = array_values(array_diff($allOrderIds, array_keys($ordersWithShip)));
            if ($missingShip !== []) {
                $packingRows = DB::table('us_order_packing_list_orders as plo')
                    ->join('us_order_packing_lists as pl', 'pl.id', '=', 'plo.packing_list_id')
                    ->whereIn('plo.order_id', $missingShip)
                    ->select('plo.order_id', 'pl.manual_ship_date', 'pl.date')
                    ->get();

                foreach ($packingRows as $pl) {
                    $oid = (int) $pl->order_id;
                    $manual = $this->parseReportDate($pl->manual_ship_date ?? null);
                    $packed = $this->parseReportDate($pl->date ?? null);
                    $ship = $manual ?: $packed;
                    if ($ship && ($byOrder[$oid]['ship'] === null || $ship->lt($byOrder[$oid]['ship']))) {
                        $byOrder[$oid]['ship'] = $ship;
                    }
                }
            }
        }

        $out = [];
        foreach ($invoiceOrderIds as $invoiceId => $orderIds) {
            $shipDates = collect();
            $deliveryDates = collect();
            $tagDates = collect();
            foreach ($orderIds as $oid) {
                if (!empty($byOrder[$oid]['ship'])) {
                    $shipDates->push($byOrder[$oid]['ship']);
                }
                if (!empty($byOrder[$oid]['delivery'])) {
                    $deliveryDates->push($byOrder[$oid]['delivery']);
                }
                if (!empty($tagByOrder[$oid])) {
                    $tagDates->push($tagByOrder[$oid]);
                }
            }
            $out[$invoiceId] = [
                'ship' => $shipDates->sortBy(fn (Carbon $d) => $d->timestamp)->first(),
                'delivery' => $deliveryDates->sortBy(fn (Carbon $d) => $d->timestamp)->first(),
                'tag' => $tagDates->sortBy(fn (Carbon $d) => $d->timestamp)->first(),
            ];
        }

        return $out;
    }

    protected function parseReportDate($value): ?Carbon
    {
        if ($value === null || $value === '' || $value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        try {
            return Carbon::parse($value)->startOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Days-late buckets:
     * Current = not overdue; then &lt;15 / &lt;30 / &lt;45 / &lt;60 / &gt;60.
     */
    protected function agingBucket(int $daysLate): string
    {
        if ($daysLate <= 0) {
            return 'current';
        }
        if ($daysLate <= 15) {
            return 'under_15';
        }
        if ($daysLate <= 30) {
            return 'under_30';
        }
        if ($daysLate <= 45) {
            return 'under_45';
        }
        if ($daysLate <= 60) {
            return 'under_60';
        }

        return 'over_60';
    }

    /**
     * Payment heads where received amount exceeds applied invoice allocations.
     */
    protected function unappliedPaymentForCustomer(int $customerId): float
    {
        $heads = InvoicePaymentHead::query()
            ->with('paymentDetails')
            ->where('customer_id', $customerId)
            ->get();

        $unapplied = 0.0;
        foreach ($heads as $head) {
            $received = (float) ($head->total_amount ?? 0);
            $applied = (float) $head->paymentDetails->sum('amount');
            $diff = $received - $applied;
            if ($diff > 0.009) {
                $unapplied += $diff;
            }
        }

        return round($unapplied, 2);
    }
}
