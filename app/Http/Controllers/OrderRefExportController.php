<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Services\UsaOrderPricingService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderRefExportController extends Controller
{
    protected UsaOrderPricingService $usaOrderPricingService;

    private const EXPORT_MACHINES = ['Cw - Digital', 'MylorMachine'];

    private const MACHINE_FIELD_LABELS = [
        'product_cost_unit_price' => 'product_cost_unit_price',
    ];

    public function __construct(UsaOrderPricingService $usaOrderPricingService)
    {
        $this->usaOrderPricingService = $usaOrderPricingService;
    }

    private const DEFAULT_REFS = [
        10833, 10904, 11224, 11273, 11499, 11595, 11608, 11622, 11635, 11650, 11654, 11670,
        11677, 11680, 11681, 11682, 11683, 11687, 11688, 11690, 11705, 11706, 11711, 11725,
        11726, 11727, 11728, 11741, 11749, 11761, 11771, 11772, 11776, 11779, 11786, 11818,
        11819, 11823, 11833, 11834, 11837, 11840, 11861, 11875, 11881, 11883, 11892, 11893,
        11897, 11898, 11899, 11901, 11908, 11920, 11942, 11945, 11962, 11965, 11966, 11971,
        11979, 11983, 11986, 11993, 11994, 11995, 12000, 12004, 12005, 12006, 12007, 12013,
        12036, 12038, 12041, 12048, 12056, 12066, 12074, 12088, 12099, 12100, 12102, 12109,
        12115,
    ];

    public function exportCsv(Request $request): StreamedResponse
    {
        $refs = $this->resolveRefs($request);
        $filename = 'order-refs-export-' . date('Y-m-d-His') . '.csv';

        $orders = UsCustomerOrder::whereIn('ref_order_id', $refs)
            ->with([
                'queryDetail.material',
                'queryDetail.usOrderdelImg',
                'queryDetail.all_finishing.finish_name',
                'usOrderImg',
                'inv_detail.invoice_main',
            ])
            ->orderBy('ref_order_id')
            ->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, array_merge(
                ['Order Ref', 'Ref Order ID', 'Job Date', 'Product Name', 'Material', 'Qty', 'Dimension', 'Finishes'],
                $this->machineRateHeaders()
            ));

            foreach ($orders as $order) {
                $detail = $order->queryDetail;
                $img = $detail->usOrderdelImg ?? $order->usOrderImg;
                $machineRates = $this->resolveMachineRates($order);

                fputcsv($out, array_merge(
                    [
                        $order->order_ref,
                        $order->ref_order_id,
                        $order->job_date,
                        $img->img_name ?? '',
                        $detail->material->product_name ?? '',
                        $order->inv_detail->unit_quantity ?? '',
                        $this->formatDimension($detail->dimension ?? $order->dimension, $img->dimension_name ?? null),
                        $this->formatFinishes($detail),
                    ],
                    $this->machineRateValues($machineRates)
                ));
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function machineRateHeaders(): array
    {
        $headers = [];

        foreach (self::EXPORT_MACHINES as $machine) {
            foreach (self::MACHINE_FIELD_LABELS as $label) {
                $headers[] = $machine . ' ' . $label;
            }
        }

        return $headers;
    }

    private function machineRateValues(array $machineRates): array
    {
        $values = [];

        foreach (self::EXPORT_MACHINES as $machine) {
            $row = $machineRates[$machine] ?? [];

            foreach (array_keys(self::MACHINE_FIELD_LABELS) as $field) {
                $values[] = $this->formatExportValue($field, $row[$field] ?? null);
            }
        }

        return $values;
    }

    private function formatFinishes($detail): string
    {
        if (!$detail) {
            return '';
        }

        if ($detail->all_finishing && $detail->all_finishing->isNotEmpty()) {
            return $detail->all_finishing
                ->map(function ($finish) {
                    $name = $finish->finish_name->name ?? '';
                    if ($name === '') {
                        return null;
                    }

                    return $finish->value ? $name . ' (' . $finish->value . ')' : $name;
                })
                ->filter()
                ->implode(' + ');
        }

        $main = trim((string) getFinishesFromQueryDetail($detail));
        $extra = trim((string) getExtraFinishesFromQueryDetail($detail));

        return trim(implode(' + ', array_filter([$main, $extra])));
    }

    private function formatDimension($dimensions, $dimensionNames): string
    {
        $dimensions = is_array($dimensions) ? $dimensions : json_decode($dimensions, true);
        $dimensionNames = is_array($dimensionNames) ? $dimensionNames : json_decode($dimensionNames, true);

        if (!is_array($dimensions)) {
            return '';
        }

        $parts = [];
        foreach ($dimensions as $k => $v) {
            $name = is_array($dimensionNames) && isset($dimensionNames[$k]) ? $dimensionNames[$k] : 'D' . ($k + 1);
            $parts[] = $name . ':' . $v;
        }

        return implode(' x ', $parts);
    }

    private function resolveRefs(Request $request): array
    {
        $refsParam = trim((string) $request->input('refs', ''));

        if ($refsParam === '') {
            return self::DEFAULT_REFS;
        }

        $refs = array_values(array_filter(array_map('intval', preg_split('/[\s,]+/', $refsParam))));

        return $refs ?: self::DEFAULT_REFS;
    }

    private function resolveMachineRates(UsCustomerOrder $order): array
    {
        $defaults = [];
        foreach (self::EXPORT_MACHINES as $machineName) {
            $defaults[$machineName] = array_fill_keys(array_keys(self::MACHINE_FIELD_LABELS), null);
        }

        $query = $this->resolveQueryFromCustomerOrder($order);
        if (!$query || $query->order_Detail->isEmpty()) {
            return $defaults;
        }

        if ((int) $query->order_Detail->first()->type !== 2) {
            return $defaults;
        }

        return $this->usaOrderPricingService->extractMachineRatesForExport(
            $query->id,
            $this->resolveInvoicedTiersByDetail($order)
        );
    }

    private function resolveQueryFromCustomerOrder(UsCustomerOrder $customerOrder): ?UsCustomerOrderLastest
    {
        $customerOrder->loadMissing([
            'inv_detail.invoice_main',
            'queryDetail',
        ]);

        $queryId = null;
        $invDetail = $customerOrder->inv_detail;
        $invoiceMain = $invDetail ? $invDetail->invoice_main : null;

        if ($invoiceMain && !empty($invoiceMain->po_num)) {
            $queryId = (int) $invoiceMain->po_num;
        } elseif ($customerOrder->queryDetail && !empty($customerOrder->queryDetail->us_customer_order_id)) {
            $queryId = (int) $customerOrder->queryDetail->us_customer_order_id;
        }

        if (!$queryId) {
            return null;
        }

        return UsCustomerOrderLastest::with('order_Detail')->find($queryId);
    }

    /**
     * @return array<int, int> query_detail_id => tier (1|2|3)
     */
    private function resolveInvoicedTiersByDetail(UsCustomerOrder $customerOrder): array
    {
        $customerOrder->loadMissing(['inv_detail', 'queryDetail']);

        $map = [];
        $inv = $customerOrder->inv_detail;

        if ($inv && !empty($inv->query_detail_id) && !empty($inv->selectedtier)) {
            $tier = (int) $inv->selectedtier;
            if ($tier >= 1 && $tier <= 3) {
                $map[(int) $inv->query_detail_id] = $tier;
            }

            return $map;
        }

        if ($customerOrder->queryDetail) {
            $tier = ($inv && !empty($inv->selectedtier)) ? (int) $inv->selectedtier : 1;
            if ($tier >= 1 && $tier <= 3) {
                $map[(int) $customerOrder->queryDetail->id] = $tier;
            }
        }

        return $map;
    }

    private function formatExportValue(string $field, $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }

        if (in_array($field, ['plan_id', 'running_meter', 'percentage'], true)) {
            return (string) $value;
        }

        return number_format((float) $value, 4, '.', '');
    }
}
