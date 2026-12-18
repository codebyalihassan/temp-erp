<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\OrderSkuName;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CustomerProductionProductsReportController extends Controller
{
    /**
     * Orders in production (new_status = 3) for a customer.
     * Unique product = same image_id AND same dimension (SKU row → order → order detail fallback).
     */
    public function index(Request $request)
    {
        $customerId = (int) $request->query('customer_id', 944);
        if ($customerId < 1) {
            $customerId = 944;
        }

        $reportYear = (int) $request->query('year', 2025);
        if ($reportYear < 2000 || $reportYear > 2100) {
            $reportYear = 2025;
        }

        // include_zero=1 → include orders with line_total = 0 in price calculations
        $includeZero = $request->query('include_zero', '0') === '1';

        $customer = Customer::query()->find($customerId);

        $orders = UsCustomerOrder::query()
            ->where('customer_id', $customerId)
            ->where('new_status', 3)
            ->whereYear('job_date', $reportYear)
            ->with([
                'detail',
                'inv_detail' => function ($q) {
                    $q->withoutGlobalScopes()->with('invoice_main');
                },
                'sku_name_all' => function ($q) {
                    $q->orderBy('id');
                },
            ])
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->get();

        $rows = $orders->map(function (UsCustomerOrder $order) {
            $skus = $order->sku_name_all ?? collect();

            $inv = $order->inv_detail;
            $lineTotal = $inv && $inv->line_total !== null && $inv->line_total !== ''
                ? (float) $inv->line_total
                : null;
            $unitPrice = $inv && isset($inv->unit_price) && $inv->unit_price !== null && $inv->unit_price !== ''
                ? (float) $inv->unit_price
                : null;
            $unitQty = $inv && isset($inv->unit_quantity) && $inv->unit_quantity !== null && $inv->unit_quantity !== ''
                ? (int) $inv->unit_quantity
                : null;

            // Invoice reference
            $invoiceId  = $inv ? $inv->invoice_id : null;
            $invoiceRef = ($inv && $inv->invoice_main)
                ? $inv->invoice_main->inv_ref
                : ($invoiceId ? sprintf('%04d', $invoiceId) : null);

            $productGroups = [];
            foreach ($skus as $sku) {
                $imageId = $this->resolveImageId($sku, $order);
                $dimNorm = $this->normalizeDimension($this->resolveDimension($sku, $order));
                $fingerprint = $imageId . "\x1e" . $dimNorm;
                $frequencyLabel = $this->formatProductLabel($imageId, $dimNorm);

                if (!isset($productGroups[$fingerprint])) {
                    $productGroups[$fingerprint] = [
                        'fingerprint' => $fingerprint,
                        'frequency_label' => $frequencyLabel,
                        'image_id' => $imageId,
                        'dimension' => $dimNorm,
                        'lines' => [],
                    ];
                }
                $productGroups[$fingerprint]['lines'][] = [
                    'id' => $sku->id,
                    'name' => $sku->name,
                    'qty' => $sku->qty,
                    'component' => $sku->ComponentName ?? null,
                ];
            }

            return [
                'order_id'             => $order->id,
                'order_ref'            => $order->order_ref,
                'job_date'             => $order->job_date,
                'job_name'             => $order->detail->job_name ?? '',
                'unit_price'           => $unitPrice,
                'unit_qty'             => $unitQty,
                'line_total'           => $lineTotal,
                'invoice_id'           => $invoiceId,
                'invoice_ref'          => $invoiceRef,
                'sku_line_count'       => $skus->count(),
                'unique_product_count' => count($productGroups),
                'product_groups'       => array_values($productGroups),
            ];
        });

        // Collect all unique image IDs across all rows and preload their image paths
        $allImageIds = collect();
        foreach ($rows as $row) {
            foreach ($row['product_groups'] as $g) {
                if ($g['image_id'] !== '') {
                    $allImageIds->push($g['image_id']);
                }
            }
        }
        $imageMap = UsCustomerOrderImg::query()
            ->whereIn('id', $allImageIds->unique()->values()->all())
            ->get(['id', 'name', 'img_name'])
            ->keyBy('id');

        // Attach image_url to each product group
        $rows = $rows->map(function (array $row) use ($imageMap) {
            $row['product_groups'] = array_map(function (array $g) use ($imageMap) {
                $imgRecord = $imageMap->get($g['image_id']);
                $g['image_url'] = ($imgRecord && $imgRecord->name)
                    ? url('storage') . '/' . $imgRecord->name
                    : null;
                $g['img_name'] = $imgRecord->img_name ?? null;
                return $g;
            }, $row['product_groups']);
            return $row;
        });

        $productFrequency = $this->aggregateProductFrequency($rows, $includeZero);

        $sumLine  = 0.0;
        $totalQty = 0;
        foreach ($rows as $r) {
            $hasValue = $r['line_total'] !== null && (float) $r['line_total'] > 0;
            if ($includeZero ? $r['line_total'] !== null : $hasValue) {
                $sumLine  += $r['line_total'];
                if ($r['unit_qty'] !== null) {
                    $totalQty += $r['unit_qty'];
                }
            }
        }

        $summary = [
            'order_count'                      => $rows->count(),
            'total_sku_lines'                  => (int) $rows->sum('sku_line_count'),
            'total_unique_names_across_orders' => $productFrequency->count(),
            'sum_line_total'                   => round($sumLine, 2),
            'total_qty'                        => $totalQty,
        ];

        return view('vendor.voyager.us-customers.customer-production-products-report', compact(
            'customer',
            'customerId',
            'reportYear',
            'includeZero',
            'rows',
            'summary',
            'productFrequency'
        ));
    }

    /**
     * @param Collection|array<int, array<string, mixed>> $rows
     * @param bool $includeZero  include orders with line_total = 0 in price stats
     * @return Collection
     */
    private function aggregateProductFrequency(Collection $rows, bool $includeZero = false): Collection
    {
        $freq       = [];
        $labels     = [];
        $imageUrls  = [];
        $imgNames   = [];
        $sumLineTotals = [];
        $sumQtys       = [];
        $maxPrices     = [];
        $minPrices     = [];

        foreach ($rows as $row) {
            $seenInOrder = [];
            // Should this order's price data count?
            $priceEligible = $includeZero
                ? $row['line_total'] !== null
                : ($row['line_total'] !== null && (float) $row['line_total'] > 0);

            foreach ($row['product_groups'] as $g) {
                $fp = $g['fingerprint'];
                if (isset($seenInOrder[$fp])) {
                    continue;
                }
                $seenInOrder[$fp] = true;
                $freq[$fp] = ($freq[$fp] ?? 0) + 1;

                if (!isset($labels[$fp])) {
                    $labels[$fp] = $g['frequency_label'];
                }
                if (!isset($imageUrls[$fp]) && !empty($g['image_url'])) {
                    $imageUrls[$fp] = $g['image_url'];
                }
                if (!isset($imgNames[$fp]) && !empty($g['img_name'])) {
                    $imgNames[$fp] = $g['img_name'];
                }

                if ($priceEligible) {
                    $sumLineTotals[$fp] = ($sumLineTotals[$fp] ?? 0.0) + (float) $row['line_total'];
                    if ($row['unit_qty'] !== null) {
                        $sumQtys[$fp] = ($sumQtys[$fp] ?? 0) + (int) $row['unit_qty'];
                    }
                    if ($row['unit_price'] !== null) {
                        $p = (float) $row['unit_price'];
                        if (!isset($maxPrices[$fp]) || $p > $maxPrices[$fp]) {
                            $maxPrices[$fp] = $p;
                        }
                        if (!isset($minPrices[$fp]) || $p < $minPrices[$fp]) {
                            $minPrices[$fp] = $p;
                        }
                    }
                }
            }
        }

        arsort($freq);

        $out = collect();
        foreach ($freq as $fp => $cnt) {
            $sumLine  = $sumLineTotals[$fp] ?? null;
            $sumQty   = $sumQtys[$fp] ?? null;
            $avgPrice = ($sumLine !== null && $sumQty > 0)
                ? $sumLine / $sumQty
                : null;

            $out->push([
                'label'     => $labels[$fp] ?? $fp,
                'orders'    => $cnt,
                'sum_line'  => $sumLine,
                'sum_qty'   => $sumQty,
                'avg_price' => $avgPrice,
                'max_price' => $maxPrices[$fp] ?? null,
                'min_price' => $minPrices[$fp] ?? null,
                'image_url' => $imageUrls[$fp] ?? null,
                'img_name'  => $imgNames[$fp] ?? null,
            ]);
        }

        return $out;
    }

    /**
     * Print PDF — Unique products summary only.
     */
    public function printPdf(Request $request)
    {
        $customerId = (int) $request->query('customer_id', 944);
        if ($customerId < 1) $customerId = 944;

        $reportYear = (int) $request->query('year', 2025);
        if ($reportYear < 2000 || $reportYear > 2100) $reportYear = 2025;

        $includeZero = $request->query('include_zero', '0') === '1';

        $customer = \App\Models\Customer::query()->find($customerId);

        $orders = \App\Models\UsCustomerOrder::query()
            ->where('customer_id', $customerId)
            ->where('new_status', 3)
            ->whereYear('job_date', $reportYear)
            ->with([
                'detail',
                'inv_detail' => function ($q) { $q->withoutGlobalScopes()->with('invoice_main'); },
                'sku_name_all' => function ($q) { $q->orderBy('id'); },
            ])
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->get();

        $rows = $orders->map(function (\App\Models\UsCustomerOrder $order) {
            $skus      = $order->sku_name_all ?? collect();
            $inv       = $order->inv_detail;
            $lineTotal = $inv && $inv->line_total !== null && $inv->line_total !== '' ? (float) $inv->line_total : null;
            $unitPrice = $inv && isset($inv->unit_price) && $inv->unit_price !== null && $inv->unit_price !== '' ? (float) $inv->unit_price : null;
            $unitQty   = $inv && isset($inv->unit_quantity) && $inv->unit_quantity !== null && $inv->unit_quantity !== '' ? (int) $inv->unit_quantity : null;
            $invoiceId = $inv ? $inv->invoice_id : null;
            $invoiceRef = ($inv && $inv->invoice_main) ? $inv->invoice_main->inv_ref : ($invoiceId ? sprintf('%04d', $invoiceId) : null);

            $productGroups = [];
            foreach ($skus as $sku) {
                $imageId     = $this->resolveImageId($sku, $order);
                $dimNorm     = $this->normalizeDimension($this->resolveDimension($sku, $order));
                $fingerprint = $imageId . "\x1e" . $dimNorm;
                if (!isset($productGroups[$fingerprint])) {
                    $productGroups[$fingerprint] = [
                        'fingerprint'     => $fingerprint,
                        'frequency_label' => $this->formatProductLabel($imageId, $dimNorm),
                        'image_id'        => $imageId,
                        'dimension'       => $dimNorm,
                        'lines'           => [],
                    ];
                }
                $productGroups[$fingerprint]['lines'][] = ['id' => $sku->id, 'name' => $sku->name, 'qty' => $sku->qty, 'component' => $sku->ComponentName ?? null];
            }

            return [
                'order_id' => $order->id, 'order_ref' => $order->order_ref,
                'job_date' => $order->job_date, 'job_name' => $order->detail->job_name ?? '',
                'unit_price' => $unitPrice, 'unit_qty' => $unitQty, 'line_total' => $lineTotal,
                'invoice_id' => $invoiceId, 'invoice_ref' => $invoiceRef,
                'sku_line_count' => $skus->count(), 'unique_product_count' => count($productGroups),
                'product_groups' => array_values($productGroups),
            ];
        });

        // Preload images
        $allImageIds = collect();
        foreach ($rows as $row) {
            foreach ($row['product_groups'] as $g) {
                if ($g['image_id'] !== '') $allImageIds->push($g['image_id']);
            }
        }
        $imageMap = \App\Models\UsCustomerOrderImg::query()
            ->whereIn('id', $allImageIds->unique()->values()->all())
            ->get(['id', 'name', 'img_name'])->keyBy('id');

        $rows = $rows->map(function (array $row) use ($imageMap) {
            $row['product_groups'] = array_map(function (array $g) use ($imageMap) {
                $imgRecord      = $imageMap->get($g['image_id']);
                $g['image_url'] = ($imgRecord && $imgRecord->name) ? url('storage') . '/' . $imgRecord->name : null;
                $g['img_name']  = $imgRecord->img_name ?? null;
                return $g;
            }, $row['product_groups']);
            return $row;
        });

        $productFrequency = $this->aggregateProductFrequency($rows, $includeZero);

        $sumLine  = 0.0;
        $totalQty = 0;
        foreach ($rows as $r) {
            $eligible = $includeZero ? $r['line_total'] !== null : ($r['line_total'] !== null && (float) $r['line_total'] > 0);
            if ($eligible) {
                $sumLine  += $r['line_total'];
                if ($r['unit_qty'] !== null) $totalQty += $r['unit_qty'];
            }
        }
        $avgUnitPrice = $totalQty > 0 ? round($sumLine / $totalQty, 4) : null;

        $customerName = $customer ? ($customer->company_name ?? $customer->name) : 'Customer ' . $customerId;

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView(
            'vendor.voyager.us-customers.customer-production-products-report-pdf',
            compact('productFrequency', 'customerName', 'customerId', 'reportYear', 'includeZero', 'avgUnitPrice', 'sumLine', 'totalQty')
        );
        $pdf->setPaper('a4', 'landscape');
        $pdf->getDomPDF()->set_option('isHtml5ParserEnabled', true);
        $pdf->getDomPDF()->set_option('isRemoteEnabled', true);

        $filename = 'products_' . preg_replace('/[^a-z0-9_\-]/i', '_', $customerName) . '_' . $reportYear . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Export the unique-products summary as a CSV download.
     */
    public function exportCsv(Request $request)
    {
        $customerId = (int) $request->query('customer_id', 944);
        if ($customerId < 1) {
            $customerId = 944;
        }
        $reportYear = (int) $request->query('year', 2025);
        if ($reportYear < 2000 || $reportYear > 2100) {
            $reportYear = 2025;
        }
        $includeZero = $request->query('include_zero', '0') === '1';

        $customer = Customer::query()->find($customerId);
        $customerName = $customer
            ? ($customer->company_name ?? $customer->name ?? 'customer_' . $customerId)
            : 'customer_' . $customerId;

        $orders = UsCustomerOrder::query()
            ->where('customer_id', $customerId)
            ->where('new_status', 3)
            ->whereYear('job_date', $reportYear)
            ->with([
                'detail',
                'inv_detail' => function ($q) { $q->withoutGlobalScopes()->with('invoice_main'); },
                'sku_name_all' => function ($q) { $q->orderBy('id'); },
            ])
            ->orderByDesc('job_date')
            ->orderByDesc('id')
            ->get();

        $rows = $orders->map(function (UsCustomerOrder $order) {
            $skus      = $order->sku_name_all ?? collect();
            $inv       = $order->inv_detail;
            $lineTotal = $inv && $inv->line_total !== null && $inv->line_total !== '' ? (float) $inv->line_total : null;
            $unitPrice = $inv && isset($inv->unit_price) && $inv->unit_price !== null && $inv->unit_price !== '' ? (float) $inv->unit_price : null;
            $invoiceId  = $inv ? $inv->invoice_id : null;
            $invoiceRef = ($inv && $inv->invoice_main) ? $inv->invoice_main->inv_ref : ($invoiceId ? sprintf('%04d', $invoiceId) : null);

            $productGroups = [];
            foreach ($skus as $sku) {
                $imageId     = $this->resolveImageId($sku, $order);
                $dimNorm     = $this->normalizeDimension($this->resolveDimension($sku, $order));
                $fingerprint = $imageId . "\x1e" . $dimNorm;
                if (!isset($productGroups[$fingerprint])) {
                    $productGroups[$fingerprint] = [
                        'fingerprint'     => $fingerprint,
                        'frequency_label' => $this->formatProductLabel($imageId, $dimNorm),
                        'image_id'        => $imageId,
                        'dimension'       => $dimNorm,
                        'lines'           => [],
                    ];
                }
                $productGroups[$fingerprint]['lines'][] = [
                    'id'        => $sku->id,
                    'name'      => $sku->name,
                    'qty'       => $sku->qty,
                    'component' => $sku->ComponentName ?? null,
                ];
            }

            return [
                'order_id'             => $order->id,
                'order_ref'            => $order->order_ref,
                'job_date'             => $order->job_date,
                'job_name'             => $order->detail->job_name ?? '',
                'unit_price'           => $unitPrice,
                'line_total'           => $lineTotal,
                'invoice_id'           => $invoiceId,
                'invoice_ref'          => $invoiceRef,
                'sku_line_count'       => $skus->count(),
                'unique_product_count' => count($productGroups),
                'product_groups'       => array_values($productGroups),
            ];
        });

        // Preload images
        $allImageIds = collect();
        foreach ($rows as $row) {
            foreach ($row['product_groups'] as $g) {
                if ($g['image_id'] !== '') {
                    $allImageIds->push($g['image_id']);
                }
            }
        }
        $imageMap = UsCustomerOrderImg::query()
            ->whereIn('id', $allImageIds->unique()->values()->all())
            ->get(['id', 'name', 'img_name'])
            ->keyBy('id');

        $rows = $rows->map(function (array $row) use ($imageMap) {
            $row['product_groups'] = array_map(function (array $g) use ($imageMap) {
                $imgRecord      = $imageMap->get($g['image_id']);
                $g['image_url'] = ($imgRecord && $imgRecord->name) ? url('storage') . '/' . $imgRecord->name : null;
                $g['img_name']  = $imgRecord->img_name ?? null;
                return $g;
            }, $row['product_groups']);
            return $row;
        });

        $productFrequency = $this->aggregateProductFrequency($rows, $includeZero);

        // Build CSV
        $filename = 'products_report_' . preg_replace('/[^a-z0-9_\-]/i', '_', $customerName) . '_' . $reportYear . '.csv';

        $headers = [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        $callback = function () use ($productFrequency, $rows, $customerName, $reportYear) {
            $handle = fopen('php://output', 'w');

            // ── Section 1: Unique Products Summary ──
            fputcsv($handle, ['Customer: ' . $customerName . '  |  Year: ' . $reportYear]);
            fputcsv($handle, []);
            fputcsv($handle, ['=== Unique Products Summary ===']);
            fputcsv($handle, ['#', 'Product Name', 'Dimension', 'Orders (H)', 'Total Qty', 'Total Line', 'Min Unit Price', 'Max Unit Price', 'Avg Unit Price (Line÷Qty)']);

            foreach ($productFrequency as $i => $row) {
                fputcsv($handle, [
                    $i + 1,
                    $row['img_name'] ?? '',
                    $row['label'],
                    $row['orders'],
                    $row['sum_qty'] !== null ? $row['sum_qty'] : '',
                    $row['sum_line'] !== null ? number_format($row['sum_line'], 2) : '',
                    $row['min_price'] !== null ? number_format($row['min_price'], 4) : '',
                    $row['max_price'] !== null ? number_format($row['max_price'], 4) : '',
                    $row['avg_price'] !== null ? number_format($row['avg_price'], 4) : '',
                ]);
            }

            fputcsv($handle, []);

            // ── Section 2: By Order ──
            fputcsv($handle, ['=== Orders Detail ===']);
            fputcsv($handle, ['Order Ref', 'Order ID', 'Invoice', 'Job Date', 'Job Name', 'Unit Price', 'Line Total', 'SKU Lines', 'Unique Products', 'Product Name', 'Dimension', 'SKU Name', 'Qty']);

            foreach ($rows as $r) {
                if (empty($r['product_groups'])) {
                    fputcsv($handle, [
                        $r['order_ref'], $r['order_id'],
                        $r['invoice_ref'] ?? '',
                        $r['job_date'] ? \Carbon\Carbon::parse($r['job_date'])->toDateString() : '',
                        $r['job_name'],
                        $r['unit_price'] !== null ? number_format($r['unit_price'], 2) : '',
                        $r['line_total'] !== null ? number_format($r['line_total'], 2) : '',
                        $r['sku_line_count'], $r['unique_product_count'],
                        '', '', '', '',
                    ]);
                    continue;
                }

                $firstGroup = true;
                foreach ($r['product_groups'] as $g) {
                    $firstLine = true;
                    foreach ($g['lines'] as $p) {
                        fputcsv($handle, [
                            $firstGroup && $firstLine ? $r['order_ref']  : '',
                            $firstGroup && $firstLine ? $r['order_id']   : '',
                            $firstGroup && $firstLine ? ($r['invoice_ref'] ?? '') : '',
                            $firstGroup && $firstLine ? ($r['job_date'] ? \Carbon\Carbon::parse($r['job_date'])->toDateString() : '') : '',
                            $firstGroup && $firstLine ? $r['job_name']   : '',
                            $firstGroup && $firstLine ? ($r['unit_price'] !== null ? number_format($r['unit_price'], 2) : '') : '',
                            $firstGroup && $firstLine ? ($r['line_total'] !== null ? number_format($r['line_total'], 2) : '') : '',
                            $firstGroup && $firstLine ? $r['sku_line_count']       : '',
                            $firstGroup && $firstLine ? $r['unique_product_count'] : '',
                            $firstLine ? ($g['img_name'] ?? '') : '',
                            $firstLine ? $g['frequency_label']  : '',
                            $p['name'],
                            $p['qty'] ?? '',
                        ]);
                        $firstLine  = false;
                        $firstGroup = false;
                    }
                }
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function resolveImageId(OrderSkuName $sku, UsCustomerOrder $order): string
    {
        foreach (['image_id', 'image'] as $attr) {
            $v = $sku->getAttribute($attr);
            if ($v !== null && $v !== '') {
                return (string) $v;
            }
        }

        foreach (['image_id', 'image'] as $attr) {
            $v = $order->getAttribute($attr);
            if ($v !== null && $v !== '') {
                return (string) $v;
            }
            $detail = $order->detail;
            if ($detail && ($dv = $detail->getAttribute($attr)) !== null && $dv !== '') {
                return (string) $dv;
            }
        }

        return '';
    }

    /**
     * @return mixed
     */
    private function resolveDimension(OrderSkuName $sku, UsCustomerOrder $order)
    {
        $v = $sku->getAttribute('dimension');
        if ($v !== null && $v !== '') {
            return $v;
        }

        $v = $order->getAttribute('dimension');
        if ($v !== null && $v !== '') {
            return $v;
        }

        $detail = $order->detail;
        if ($detail && ($dv = $detail->getAttribute('dimension')) !== null && $dv !== '') {
            return $dv;
        }

        return '';
    }

    private function normalizeDimension($value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_numeric($value)) {
            return (string) $value;
        }
        if (is_string($value)) {
            $trim = trim($value);
            $decoded = json_decode($trim, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $this->normalizeDimensionArray($decoded);
            }

            return $trim;
        }
        if (is_array($value)) {
            return $this->normalizeDimensionArray($value);
        }

        return trim((string) $value);
    }

    private function normalizeDimensionArray(array $arr): string
    {
        $flat = array_values($arr);
        $parts = [];
        foreach ($flat as $v) {
            $parts[] = is_numeric($v) ? (string) $v : trim((string) $v);
        }

        return implode('×', $parts);
    }

    private function formatProductLabel(string $imageId, string $dimNorm): string
    {
        // Show dimension only — image ID shown via thumbnail, not as text
        if ($dimNorm !== '') {
            return $dimNorm;
        }
        if ($imageId !== '') {
            return 'Img ' . $imageId;
        }
        return '(no dimension)';
    }
}
