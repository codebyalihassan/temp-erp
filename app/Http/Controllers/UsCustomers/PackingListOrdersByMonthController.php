<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsEstimateInvoiceDetails;
use App\Models\UsOrderPackingList;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PackingListOrdersByMonthController extends Controller
{
    /** Same as UsOrderPackingList browse tabs: 1 = Pakistan, 2 = China, 3 = USA */
    private const REGION_TO_COUNTRY_TYPE = [
        'pak' => 1,
        'china' => 2,
        'usa' => 3,
    ];

    /**
     * Orders that appear on US order packing lists whose created_at falls in the selected calendar month,
     * with weight and line price from invoice_details.
     */
    public function index(Request $request)
    {
        $year = (int) $request->query('year', 2026);
        $month = (int) $request->query('month', 3);
        $region = strtolower(trim((string) $request->query('region', 'all')));

        if ($year < 2000 || $year > 2100) {
            $year = 2026;
        }
        if ($month < 1 || $month > 12) {
            $month = 3;
        }
        if ($region !== 'all' && !isset(self::REGION_TO_COUNTRY_TYPE[$region])) {
            $region = 'all';
        }

        $start = Carbon::createFromDate($year, $month, 1)->startOfMonth();
        $end = (clone $start)->endOfMonth();

        // created_at is datetime: use full-day bounds so the whole last day of the month is included.
        $createdFrom = Carbon::createFromDate($year, $month, 1)->startOfDay();
        $createdTo = Carbon::createFromDate($year, $month, 1)->endOfMonth()->endOfDay();

        $packingListsQuery = UsOrderPackingList::query()
            ->whereBetween('created_at', [$createdFrom, $createdTo]);

        if ($region !== 'all') {
            $packingListsQuery->where('country_type', self::REGION_TO_COUNTRY_TYPE[$region]);
        }

        $packingLists = $packingListsQuery
            ->orderBy('date')
            ->orderBy('ref_no')
            ->get(['id', 'ref_no', 'date', 'order_id', 'customer_id', 'country_type']);

        $orderIds = [];
        foreach ($packingLists as $pl) {
            $decoded = json_decode($pl->order_id, true);
            if (!is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $oid) {
                $oid = (int) $oid;
                if ($oid > 0) {
                    $orderIds[] = $oid;
                }
            }
        }
        $orderIds = array_values(array_unique($orderIds));

        $ordersById = $orderIds === []
            ? collect()
            : UsCustomerOrder::query()->where('new_status',3)
                ->with([
                    'customer',
                    'queryDetail',
                    'inv_detail' => function ($q) {
                        $q->withoutGlobalScopes();
                    },
                    'inv_detail.invoice_main',
                ])
                ->whereIn('id', $orderIds)
                ->get()
                ->keyBy('id');

        $rows = $this->buildRows($packingLists, $ordersById);
        $summary = $this->summarizeRows($rows, $packingLists->count());

        $labelMonth = $start->translatedFormat('F Y');

        return view('vendor.voyager.us-order-packing-lists.orders-by-packing-month', compact(
            'rows',
            'summary',
            'year',
            'month',
            'region',
            'labelMonth',
            'start',
            'end'
        ));
    }

    /**
     * @param \Illuminate\Support\Collection<int, UsOrderPackingList> $packingLists
     * @param Collection<int, UsCustomerOrder> $ordersById
     * @return array<int, array<string, mixed>>
     */
    private function buildRows(Collection $packingLists, Collection $ordersById): array
    {
        $rows = [];
        $seenOrderIds = [];

        foreach ($packingLists as $pl) {
            $decoded = json_decode($pl->order_id, true);
            if (!is_array($decoded)) {
                continue;
            }
            foreach ($decoded as $oid) {
                $oid = (int) $oid;
                if ($oid <= 0) {
                    continue;
                }
                if (isset($seenOrderIds[$oid])) {
                    continue;
                }
                $seenOrderIds[$oid] = true;

                /** @var UsCustomerOrder|null $order */
                $order = $ordersById->get($oid);
                $inv = $order ? $order->inv_detail : null;
                $weights = $this->shipmentWeightsFromInvoiceDetail($inv);

                $rows[] = [
                    'packing_list_id' => $pl->id,
                    'packing_ref' => $pl->packing_ref,
                    'packing_list_date' => $pl->date,
                    'order_id' => $oid,
                    'order_ref' => $order ? $order->order_ref : null,
                    'company' => $order && $order->customer ? $order->customer->company_name : null,
                    'query_calculate_id' => $this->resolveQueryCalculateId($order),
                    'shipment_actual_kg' => $weights['actual_kg'],
                    'unit_price' => $inv ? $inv->unit_price : null,
                    'line_total' => $inv ? $inv->line_total : null,
                ];
            }
        }

        return $rows;
    }

    /**
     * Target for admin/us-customer-order-latests/calculate_price/web/{id}/edit — commercial query (po_num) when available.
     */
    private function resolveQueryCalculateId(?UsCustomerOrder $order): ?int
    {
        if (!$order) {
            return null;
        }
        $inv = $order->inv_detail;
        if ($inv && $inv->invoice_main && $inv->invoice_main->po_num) {
            return (int) $inv->invoice_main->po_num;
        }
        if ($order->queryDetail && $order->queryDetail->us_customer_order_id) {
            return (int) $order->queryDetail->us_customer_order_id;
        }

        return null;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array{
     *   order_count: int,
     *   packing_lists_in_range: int,
     *   sum_actual_kg: float,
     *   sum_line_total: float
     * }
     */
    private function summarizeRows(array $rows, int $packingListsInRange): array
    {
        $sumActual = 0.0;
        $sumLine = 0.0;
        foreach ($rows as $r) {
            if (isset($r['shipment_actual_kg']) && $r['shipment_actual_kg'] !== null) {
                $sumActual += (float) $r['shipment_actual_kg'];
            }
            if (isset($r['line_total']) && $r['line_total'] !== null) {
                $sumLine += (float) $r['line_total'];
            }
        }

        $n = count($rows);

        return [
            'order_count' => $n,
            'packing_lists_in_range' => $packingListsInRange,
            'sum_actual_kg' => round($sumActual, 3),
            'sum_line_total' => round($sumLine, 2),
        ];
    }

    /**
     * Total line shipment weight (kg) from invoicing math: wps[tier] = (weight × qty) / 1000 for the invoiced tier.
     *
     * @return array{actual_kg: float|null}
     */
    private function shipmentWeightsFromInvoiceDetail(?InvoiceDetail $inv): array
    {
        $empty = ['actual_kg' => null];
        if (!$inv) {
            return $empty;
        }

        $payload = $this->queryDetailPayloadForWeight($inv);
        if (!$payload) {
            return $empty;
        }

        weight_calculate_single_detail($payload);

        $tier = $this->resolveInvoicedTier($inv);
        $wps = $payload->wps ?? null;
        $tierWeights = [];
        if (is_array($wps)) {
            $tierWeights = array_values($wps);
        } elseif (is_object($wps)) {
            $tierWeights = array_values((array) $wps);
        }

        $actualKg = isset($tierWeights[$tier - 1]) ? (float) $tierWeights[$tier - 1] : null;

        return [
            'actual_kg' => $actualKg !== null ? round($actualKg, 3) : null,
        ];
    }

    private function queryDetailPayloadForWeight(?InvoiceDetail $inv): ?object
    {
        if (!$inv) {
            return null;
        }
        if (!empty($inv->json)) {
            return json_decode($inv->json);
        }
        $qd = $inv->query_detail;
        if (!$qd) {
            return null;
        }

        return json_decode(json_encode($qd));
    }

    private function resolveInvoicedTier(?InvoiceDetail $inv): int
    {
        if (!$inv) {
            return 1;
        }
        $t = (int) ($inv->selectedtier ?? 0);
        if ($t >= 1 && $t <= 3) {
            return $t;
        }
        $invoice = $inv->invoice_main;
        if ($invoice && $invoice->estimate_id && $inv->query_detail_id) {
            $estLine = UsEstimateInvoiceDetails::query()
                ->where('invoice_id', $invoice->estimate_id)
                ->where('query_detail_id', $inv->query_detail_id)
                ->first();
            $t = (int) ($estLine->selectedtier ?? 0);
            if ($t >= 1 && $t <= 3) {
                return $t;
            }
        }

        return 1;
    }
}
