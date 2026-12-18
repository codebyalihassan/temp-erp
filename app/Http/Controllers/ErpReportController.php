<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ErpReportController extends Controller
{
    private const REGION_CHINA = 2;
    private const REGION_USA = 3;
    private const STATUS_PRODUCTION = 3;
    private const STATUS_CANCELLED = 50;

    public function index()
    {
        $products = UsCustomerOrderImg::query()
            ->where('status', 1)
            ->orderBy('id')
            ->get(['id', 'img_name', 'type']);

        $categories = FileType::query()->orderBy('id')->get(['id', 'name']);

        return view('vendor.voyager.erp-reports.index', compact('products', 'categories'));
    }

    public function summary(Request $request)
    {
        $current = $this->snapshot($request);
        $previousRange = $this->previousRange($this->dateRange($request));
        $previous = null;
        if ($previousRange) {
            $prevRequest = clone $request;
            $prevRequest->merge([
                'date_filter' => 'custom',
                'from_date' => Carbon::parse($previousRange[0])->toDateString(),
                'to_date' => Carbon::parse($previousRange[1])->toDateString(),
            ]);
            $previous = $this->snapshot($prevRequest, false);
        }

        return response()->json([
            'success' => true,
            'current' => $current,
            'previous' => $previous,
            'invoices' => [
                'count' => $current['invoices'],
                'payment_sum' => $current['paid'],
            ],
            'orders' => ['count' => $current['orders']],
            'pcs' => ['sum' => $current['pcs']],
        ]);
    }

    public function invoices(Request $request)
    {
        $pageInfo = $this->tablePage($request);
        $page = $pageInfo['page'];
        $perPage = $pageInfo['per_page'];
        $search = $pageInfo['search'];

        $invoiceIds = $this->filteredOrders($request)
            ->whereNotNull('inv_no')
            ->distinct()
            ->pluck('inv_no');

        $query = Invoice::query()->with('customer:id,company_name,name')->whereIn('id', $invoiceIds->all());
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('id', $search)
                    ->orWhereHas('customer', function ($c) use ($search) {
                        $c->where('company_name', 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $total = (clone $query)->count();
        $rows = $query->orderByDesc('id')->skip(($page - 1) * $perPage)->take($perPage)->get();
        $pageIds = $rows->pluck('id');

        $payments = collect();
        $ordersByInvoice = collect();
        if ($pageIds->isNotEmpty()) {
            $payments = DB::table('us_customer_account_payment_status_detail')
                ->select('invoice_id', DB::raw('SUM(amount) as paid'))
                ->whereIn('invoice_id', $pageIds->all())
                ->whereNull('deleted_at')
                ->groupBy('invoice_id')
                ->pluck('paid', 'invoice_id');

            $ordersByInvoice = UsCustomerOrder::query()
                ->whereIn('inv_no', $pageIds->all())
                ->where(function ($q) {
                    $q->where('new_status', '!=', self::STATUS_CANCELLED)->orWhereNull('new_status');
                })
                ->get(['id', 'inv_no', 'new_status', 'pdf_id'])
                ->groupBy(function ($order) {
                    return (int) $order->inv_no;
                });
        }

        $data = $rows->map(function ($invoice) use ($payments, $ordersByInvoice) {
            $paid = round((float) ($payments[$invoice->id] ?? 0), 2);
            $totalAmt = round((float) ($invoice->total ?? 0), 2);
            $balance = round(max(0, $totalAmt - $paid), 2);
            $linked = $ordersByInvoice->get($invoice->id, collect());
            $dots = $linked->map(function ($order) {
                return $this->orderDot($order);
            })->values();
            $inProduction = $linked->filter(function ($order) {
                return (int) $order->new_status === self::STATUS_PRODUCTION;
            })->count();

            if ($totalAmt <= 0 || $balance <= 0.009) {
                $paidLabel = 'Paid';
            } elseif ($paid > 0) {
                $paidLabel = 'Part paid';
            } else {
                $paidLabel = 'Not paid';
            }

            $firstOrder = $linked->first();
            $reportUrl = $firstOrder
                ? url('/admin/rfq-reports?type=id&record_id=' . $firstOrder->id . '&module=5')
                : url('/admin/rfq-reports?type=ref&record_id=' . $invoice->id . '&module=3');

            return [
                'id' => $invoice->id,
                'ref' => $invoice->inv_ref ?? ('#' . $invoice->id),
                'url' => $reportUrl,
                'date' => $invoice->date ? date('Y-m-d', strtotime($invoice->date)) : '',
                'customer' => optional($invoice->customer)->company_name ?: optional($invoice->customer)->name,
                'total' => $totalAmt,
                'paid' => $paid,
                'balance' => $balance,
                'paid_label' => $paidLabel,
                'order_count' => $linked->count(),
                'production_count' => $inProduction,
                'dots' => $dots,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'draw' => (int) $request->get('draw', 1),
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $data,
        ]);
    }

    public function orders(Request $request)
    {
        $pageInfo = $this->tablePage($request);
        $page = $pageInfo['page'];
        $perPage = $pageInfo['per_page'];
        $search = $pageInfo['search'];

        $query = $this->filteredOrders($request)->with(['usOrderImg:id,img_name', 'customer:id,company_name,name']);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_no', 'like', '%' . $search . '%')
                    ->orWhere('ref_order_id', 'like', '%' . $search . '%')
                    ->orWhereHas('customer', function ($c) use ($search) {
                        $c->where('company_name', 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%');
                    });
            });
        }

        $total = (clone $query)->count();
        $rows = $query->orderByDesc('id')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'ref' => $order->order_ref,
                    'url' => url('/admin/rfq-reports?type=id&record_id=' . $order->id . '&module=5'),
                    'date' => $order->job_date ? date('Y-m-d', strtotime($order->job_date)) : '',
                    'customer' => optional($order->customer)->company_name ?: optional($order->customer)->name,
                    'product' => optional($order->usOrderImg)->img_name,
                    'qty' => $this->orderQty($order->sku_qty),
                    'weight' => round((float) $order->weight, 2),
                    'dot' => $this->orderDot($order),
                    'state' => $this->orderStateLabel($order),
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'draw' => (int) $request->get('draw', 1),
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $rows,
        ]);
    }

    public function topProducts(Request $request)
    {
        $limit = $this->limit($request);
        $by = $request->get('by', 'count') === 'weight' ? 'weight' : 'count';
        $orders = $this->filteredOrders($request)->get(['id', 'image', 'sku_qty', 'weight']);
        $productNames = UsCustomerOrderImg::query()
            ->whereIn('id', $orders->pluck('image')->filter()->unique())
            ->pluck('img_name', 'id');

        $grouped = [];
        foreach ($orders as $order) {
            $pid = (int) $order->image;
            if ($pid < 1) {
                continue;
            }
            if (!isset($grouped[$pid])) {
                $grouped[$pid] = [
                    'product_id' => $pid,
                    'name' => $productNames[$pid] ?? ('Product #' . $pid),
                    'orders' => 0,
                    'pcs' => 0,
                    'weight' => 0,
                ];
            }
            $grouped[$pid]['orders']++;
            $grouped[$pid]['pcs'] += $this->orderQty($order->sku_qty);
            $grouped[$pid]['weight'] += (float) $order->weight;
        }

        $rows = collect($grouped)->values()->sortByDesc($by === 'weight' ? 'weight' : 'pcs')->take($limit)->values();

        return response()->json(['success' => true, 'by' => $by, 'limit' => $limit, 'data' => $rows]);
    }

    public function topCustomers(Request $request)
    {
        $limit = $this->limit($request);
        $orders = $this->filteredOrders($request)->get(['id', 'customer_id', 'inv_no', 'sku_qty', 'weight']);
        $names = Customer::query()
            ->whereIn('id', $orders->pluck('customer_id')->filter()->unique())
            ->get(['id', 'company_name', 'name'])
            ->mapWithKeys(function ($c) {
                return [$c->id => $c->company_name ?: $c->name];
            });

        $invoiceIds = $orders->pluck('inv_no')->filter()->unique();
        $paidByInvoice = collect();
        if ($invoiceIds->isNotEmpty()) {
            $paidByInvoice = DB::table('us_customer_account_payment_status_detail')
                ->select('invoice_id', DB::raw('SUM(amount) as paid'))
                ->whereIn('invoice_id', $invoiceIds->all())
                ->whereNull('deleted_at')
                ->groupBy('invoice_id')
                ->pluck('paid', 'invoice_id');
        }

        $grouped = [];
        $seenInvoices = [];
        foreach ($orders as $order) {
            $cid = (int) $order->customer_id;
            if ($cid < 1) {
                continue;
            }
            if (!isset($grouped[$cid])) {
                $grouped[$cid] = [
                    'customer_id' => $cid,
                    'name' => $names[$cid] ?? ('Customer #' . $cid),
                    'orders' => 0,
                    'pcs' => 0,
                    'weight' => 0,
                    'paid' => 0,
                ];
            }
            $grouped[$cid]['orders']++;
            $grouped[$cid]['pcs'] += $this->orderQty($order->sku_qty);
            $grouped[$cid]['weight'] += (float) $order->weight;
            $inv = $order->inv_no;
            if ($inv && empty($seenInvoices[$cid][$inv])) {
                $seenInvoices[$cid][$inv] = true;
                $grouped[$cid]['paid'] += (float) ($paidByInvoice[$inv] ?? 0);
            }
        }

        $rows = collect($grouped)->values()->sortByDesc('paid')->take($limit)->values()
            ->map(function ($row) {
                $row['paid'] = round($row['paid'], 2);
                $row['weight'] = round($row['weight'], 2);

                return $row;
            });

        return response()->json(['success' => true, 'data' => $rows]);
    }

    public function export(Request $request)
    {
        $orders = $this->filteredOrders($request)
            ->with(['usOrderImg:id,img_name', 'customer:id,company_name,name'])
            ->orderByDesc('id')
            ->limit(5000)
            ->get();

        $filename = 'erp-reports-' . date('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Order', 'Date', 'Customer', 'Product', 'PCS', 'Weight', 'Status', 'Invoice']);
            foreach ($orders as $order) {
                fputcsv($out, [
                    $order->order_ref,
                    $order->job_date ? date('Y-m-d', strtotime($order->job_date)) : '',
                    optional($order->customer)->company_name ?: optional($order->customer)->name,
                    optional($order->usOrderImg)->img_name,
                    $this->orderQty($order->sku_qty),
                    round((float) $order->weight, 2),
                    (int) $order->new_status === self::STATUS_PRODUCTION ? 'Production' : $order->new_status,
                    $order->inv_no,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    protected function snapshot(Request $request, bool $extras = true): array
    {
        $orders = $this->filteredOrders($request)->get([
            'id', 'inv_no', 'sku_qty', 'weight', 'country', 'customer_id', 'new_status', 'job_date', 'created_at',
        ]);

        $invoiceIds = $orders->pluck('inv_no')->filter()->unique()->values();
        $paid = 0;
        $invoiceTotal = 0;
        if ($invoiceIds->isNotEmpty()) {
            $paid = (float) DB::table('us_customer_account_payment_status_detail')
                ->whereIn('invoice_id', $invoiceIds->all())
                ->whereNull('deleted_at')
                ->sum('amount');
            $invoiceTotal = (float) Invoice::query()->whereIn('id', $invoiceIds->all())->sum('total');
        }

        $pcs = 0;
        $weight = 0;
        $approved = 0;
        $range = $this->dateRange($request);
        $grain = $extras ? $this->trendGrain($request, $range) : 'week';
        $trend = $extras ? $this->emptyTrendBuckets($range, $grain) : [];
        $regions = [
            'china' => ['orders' => 0, 'pcs' => 0, 'weight' => 0],
            'usa' => ['orders' => 0, 'pcs' => 0, 'weight' => 0],
        ];

        foreach ($orders as $order) {
            $qty = $this->orderQty($order->sku_qty);
            $w = (float) $order->weight;
            $pcs += $qty;
            $weight += $w;
            if ((int) $order->new_status === self::STATUS_PRODUCTION) {
                $approved++;
            }
            if ((int) $order->country === self::REGION_CHINA) {
                $regions['china']['orders']++;
                $regions['china']['pcs'] += $qty;
                $regions['china']['weight'] += $w;
            } elseif ((int) $order->country === self::REGION_USA) {
                $regions['usa']['orders']++;
                $regions['usa']['pcs'] += $qty;
                $regions['usa']['weight'] += $w;
            }
            if ($extras) {
                $when = Carbon::parse($order->job_date ?: $order->created_at);
                $key = $this->trendKey($when, $grain);
                if (!isset($trend[$key])) {
                    $trend[$key] = [
                        'key' => $key,
                        'label' => $this->trendLabel($key, $grain),
                        'orders' => 0,
                        'pcs' => 0,
                        'weight' => 0,
                    ];
                }
                $trend[$key]['orders']++;
                $trend[$key]['pcs'] += $qty;
                $trend[$key]['weight'] += $w;
            }
        }

        $count = $orders->count();
        $data = [
            'orders' => $count,
            'pcs' => $pcs,
            'weight' => round($weight, 2),
            'invoices' => $invoiceIds->count(),
            'paid' => round($paid, 2),
            'invoice_total' => round($invoiceTotal, 2),
            'unpaid' => round(max(0, $invoiceTotal - $paid), 2),
            'aov' => $count > 0 ? round($invoiceTotal / $count, 2) : 0,
            'approved' => $approved,
            'not_approved' => max(0, $count - $approved),
        ];

        if ($extras) {
            $data['regions'] = $regions;
            ksort($trend);
            $data['trend_group'] = $grain;
            $data['trend_title'] = [
                'week' => 'By week',
                'month' => 'By month',
                'year' => 'By year',
            ][$grain] ?? 'By week';
            $data['trend'] = array_values(array_map(function ($row) {
                $row['weight'] = round((float) $row['weight'], 2);

                return $row;
            }, $trend));
        }

        return $data;
    }

    protected function filteredOrders(Request $request)
    {
        $query = UsCustomerOrder::where('new_status',3);

        $this->applyDateFilter($query, $request);

        $region = $request->get('region', 'all');
        if ($region === 'china') {
            $query->where('country', self::REGION_CHINA);
        } elseif ($region === 'usa') {
            $query->where('country', self::REGION_USA);
        }

        if ($request->filled('product_id')) {
            $query->where('image', (int) $request->product_id);
        }

        if ($request->filled('category_id')) {
            $productIds = UsCustomerOrderImg::query()
                ->where('type', (int) $request->category_id)
                ->pluck('id');
            $query->whereIn('image', $productIds);
        }

        $approved = $request->get('approved');
        if ($approved === 'yes' || $approved === 'no') {
            $query->where(function ($q) use ($approved) {
                if ($approved === 'yes') {
                    $q->where('new_status', self::STATUS_PRODUCTION)
                        ->orWhereExists($this->verifiedPaymentExists());
                } else {
                    $q->where('new_status', '!=', self::STATUS_PRODUCTION)
                        ->whereNotExists($this->verifiedPaymentExists());
                }
            });
        }

        return $query;
    }

    protected function trendGrain(Request $request, ?array $range): string
    {
        $requested = $request->get('trend_group');
        if (in_array($requested, ['week', 'month', 'year'], true)) {
            return $requested;
        }
        if (!$range) {
            return 'year';
        }
        $from = Carbon::parse($range[0]);
        $to = Carbon::parse($range[1]);
        $days = max(1, $from->diffInDays($to));
        if ($days <= 45) {
            return 'week';
        }
        if ($days <= 400) {
            return 'month';
        }

        return 'year';
    }

    protected function trendKey(Carbon $date, string $grain): string
    {
        if ($grain === 'year') {
            return $date->format('Y');
        }
        if ($grain === 'month') {
            return $date->format('Y-m');
        }

        return $date->copy()->startOfWeek()->format('Y-m-d');
    }

    protected function trendLabel(string $key, string $grain): string
    {
        if ($grain === 'year') {
            return $key;
        }
        if ($grain === 'month') {
            return Carbon::createFromFormat('Y-m', $key)->format('M Y');
        }

        return Carbon::parse($key)->format('M j');
    }

    protected function emptyTrendBuckets(?array $range, string $grain): array
    {
        if (!$range) {
            return [];
        }
        $from = Carbon::parse($range[0]);
        $to = Carbon::parse($range[1]);
        if ($from->year < 2019) {
            $from = Carbon::create(2019, 1, 1)->startOfDay();
        }
        $buckets = [];
        if ($grain === 'year') {
            for ($year = $from->year; $year <= $to->year; $year++) {
                $key = (string) $year;
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $key,
                    'orders' => 0,
                    'pcs' => 0,
                    'weight' => 0,
                ];
            }
        } elseif ($grain === 'month') {
            $cursor = $from->copy()->startOfMonth();
            $end = $to->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $key = $cursor->format('Y-m');
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $cursor->format('M Y'),
                    'orders' => 0,
                    'pcs' => 0,
                    'weight' => 0,
                ];
                $cursor->addMonth();
            }
        } else {
            $cursor = $from->copy()->startOfWeek();
            $end = $to->copy()->startOfWeek();
            while ($cursor->lte($end)) {
                $key = $cursor->format('Y-m-d');
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $cursor->format('M j'),
                    'orders' => 0,
                    'pcs' => 0,
                    'weight' => 0,
                ];
                $cursor->addWeek();
            }
        }

        return $buckets;
    }

    protected function verifiedPaymentExists()
    {
        return function ($pay) {
            $pay->select(DB::raw(1))
                ->from('us_customer_account_payment_status_detail as pd')
                ->join('invoice_payment_heads as ph', 'ph.id', '=', 'pd.payment_head_id')
                ->whereColumn('pd.invoice_id', 'us_customer_order.inv_no')
                ->where('ph.is_verified', 1)
                ->whereNull('pd.deleted_at')
                ->whereNull('ph.deleted_at');
        };
    }

    protected function applyDateFilter($query, Request $request)
    {
        $dateRange = $this->dateRange($request);
        if ($dateRange) {
            $query->whereBetween(DB::raw('COALESCE(job_date, created_at)'), $dateRange);
        }

        return $query;
    }

    protected function dateRange(Request $request): ?array
    {
        $ranges = array_diff_key(dateFilters(), array_flip(['last_5_days', 'last_10_days', 'last_15_days']));
        if ($request->get('date_mode') !== 'other' && $request->filled('year')) {
            $year = (int) $request->year;
            $month = $request->filled('month') ? (int) $request->month : 0;
            if ($month >= 1 && $month <= 12) {
                $from = Carbon::create($year, $month, 1)->startOfMonth();
                $to = $from->copy()->endOfMonth();

                return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
            }
            $from = Carbon::create($year, 1, 1)->startOfYear();
            $to = $from->copy()->endOfYear();

            return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
        }

        $date = $request->get('date_filter', 'this_month');

        if ($date === 'custom') {
            $fromDate = $request->get('from_date');
            $toDate = $request->get('to_date');
            if ($fromDate && $toDate) {
                $from = Carbon::parse($fromDate)->startOfDay();
                $to = Carbon::parse($toDate)->endOfDay();
                if ($to->lt($from)) {
                    $to = $from->copy()->endOfDay();
                }
                if ($from->diffInDays($to) < 29) {
                    $from = $to->copy()->subDays(29)->startOfDay();
                }

                return [$from->format('Y-m-d H:i:s'), $to->format('Y-m-d H:i:s')];
            }

            return $ranges['this_month'] ?? null;
        }

        if (array_key_exists($date, $ranges)) {
            return $ranges[$date];
        }

        return $ranges['this_month'] ?? $ranges['last_30_days'] ?? null;
    }

    protected function previousRange(?array $range): ?array
    {
        if (!$range) {
            return null;
        }
        $from = Carbon::parse($range[0]);
        $to = Carbon::parse($range[1]);
        if ((int) $from->year <= 1971) {
            return null;
        }
        $days = max(1, $from->diffInDays($to) + 1);
        $prevTo = $from->copy()->subSecond();
        $prevFrom = $prevTo->copy()->subDays($days - 1)->startOfDay();

        return [$prevFrom->format('Y-m-d H:i:s'), $prevTo->format('Y-m-d H:i:s')];
    }

    protected function tablePage(Request $request): array
    {
        $length = (int) $request->get('length', $request->get('per_page', 10));
        $perPage = $length > 0 ? min(100, $length) : 10;
        $page = max(1, (int) $request->get('page', 1));
        if ($request->filled('start')) {
            $page = (int) floor(max(0, (int) $request->get('start')) / $perPage) + 1;
        }
        $search = trim((string) ($request->get('q', $request->input('search.value', ''))));

        return [
            'page' => $page,
            'per_page' => $perPage,
            'search' => $search,
        ];
    }

    protected function orderDot($order): string
    {
        if ((int) $order->new_status === self::STATUS_PRODUCTION) {
            return 'green';
        }
        if (!empty($order->pdf_id)) {
            return 'yellow';
        }

        return 'red';
    }

    protected function orderStateLabel($order): string
    {
        if ((int) $order->new_status === self::STATUS_CANCELLED) {
            return 'Cancelled';
        }
        if ((int) $order->new_status === self::STATUS_PRODUCTION) {
            return 'Sent to production';
        }
        if (!empty($order->pdf_id)) {
            return 'Work order created';
        }

        return 'Work order not created yet';
    }

    protected function isApproved($order): bool
    {
        return (int) $order->new_status === self::STATUS_PRODUCTION;
    }

    protected function limit(Request $request): int
    {
        $limit = (int) $request->get('limit', 3);

        return in_array($limit, [3, 5, 10], true) ? $limit : 3;
    }

    protected function orderQty($skuQty): int
    {
        if (is_array($skuQty)) {
            return (int) array_sum($skuQty);
        }
        if (is_numeric($skuQty)) {
            return (int) $skuQty;
        }
        $decoded = json_decode((string) $skuQty, true);
        if (is_array($decoded)) {
            return (int) array_sum($decoded);
        }

        return (int) $skuQty;
    }
}
