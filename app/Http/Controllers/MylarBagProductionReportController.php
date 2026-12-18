<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MylarBagProductionReportController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('year', date('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }

        $months = $this->parseMonths($request->input('months', '6,7'));
        $rows = getMylarBagsSentToProduction($year, $months);

        $summary = [
            'total_orders' => $rows->count(),
            'total_qty' => (int) $rows->sum('qty'),
            'total_sale' => round((float) $rows->sum('sale_total'), 2),
            'total_product_cost' => round((float) $rows->sum('product_cost_total'), 4),
            'total_shipment' => round((float) $rows->sum('shipment_total'), 2),
            'total_cost_price' => round((float) $rows->sum('total_cost_amount'), 4),
        ];

        return view('vendor.voyager.mylar-bag-production-report.browse', compact(
            'rows',
            'summary',
            'year',
            'months'
        ));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $year = (int) $request->input('year', date('Y'));
        if ($year < 2000 || $year > 2100) {
            $year = (int) date('Y');
        }

        $months = $this->parseMonths($request->input('months', '6,7'));
        $rows = getMylarBagsSentToProduction($year, $months);
        $filename = 'mylar-bag-production-' . $year . '-m' . implode('-', $months) . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Order No',
                'Date',
                'Customer',
                'Shape',
                'Size',
                'Zipper',
                'SKU',
                'Qty',
                'Corner',
                'Spot UV / 3D Raised UV',
                'NFC',
                'Finish',
                'Custom Shape',
                'Sale Price',
                'Product Cost Price',
                'Shipment / Unit',
                'Total Cost Price',
            ]);

            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['order_no'] ?? $row['order_ref'],
                    $row['job_date'],
                    $row['customer'],
                    $row['shape'],
                    $row['size'],
                    $row['zipper'],
                    $row['sku'],
                    $row['qty'],
                    $row['corner'],
                    $row['spot_or_raised_uv'] ?? 'No',
                    $row['nfc'] ?? 'No',
                    $row['finish_type'],
                    $row['custom_shape'] ?? 'No',
                    $row['sale_price'],
                    $row['product_cost_price'] ?? $row['cost_price'],
                    $row['shipment'],
                    $row['total_cost_price'],
                ]);
            }

            fputcsv($out, [
                'TOTAL',
                '',
                '',
                '',
                '',
                '',
                '',
                (int) $rows->sum('qty'),
                '',
                '',
                '',
                '',
                '',
                round((float) $rows->sum('sale_total'), 4),
                round((float) $rows->sum('product_cost_total'), 4),
                '',
                round((float) $rows->sum('total_cost_amount'), 4),
            ]);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function parseMonths($input): array
    {
        if (is_array($input)) {
            $months = array_map('intval', $input);
        } else {
            $months = array_map('intval', explode(',', (string) $input));
        }

        $months = array_values(array_filter($months, function ($m) {
            return $m >= 1 && $m <= 12;
        }));

        return $months ?: [6, 7];
    }
}
