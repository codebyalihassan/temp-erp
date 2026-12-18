<?php

namespace App\Http\Controllers;

use App\DynamicQrCode;
use App\Exports\BlisterDoubleTapExport;
use App\Models\InvoiceDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLatestDetails;
use Barryvdh\DomPDF\Facade\Pdf as FacadePdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AllReportController extends Controller
{
    /**
     * Display Blister Double Tap Report
     */
    public function blisterDoubleTapReport()
    {
        $reportData = $this->getBlisterDoubleTapData();
        $salesRepCustomerData = $this->getBlisterDoubleTapSalesRepCustomerData();

        return view('vendor.voyager.all-reports.blister-double-tap-report.browse', compact('reportData', 'salesRepCustomerData'));
    }

    /**
     * Get Blister Double Tap Report Data
     */
    protected function getBlisterDoubleTapData()
    {
        $orders = UsCustomerOrder::where('image', 47)
            ->with('inv_detail')
            ->whereYear('job_date', Carbon::now()->year)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($orders as $order) {
            if (!$order->inv_detail) {
                continue;
            }

            $inv_detail = $order->inv_detail;
            $json = json_decode($inv_detail->json);
            if (!$json) {
                continue;
            }

            $allFinishing = is_array(@$json->all_finishing) ? $json->all_finishing : [];
            $hasDoubleTape = collect($allFinishing)->contains(function ($item) {
                return isset($item->finishing_id) && (int) $item->finishing_id === 46;
            });
            if (!$hasDoubleTape) {
                continue;
            }

            $month = date("Y-m", strtotime($order->job_date));
            $dimension = json_decode($order->dimension);
            $size = $dimension ? implode(" x ", $dimension) : 'N/A';
            $sku_qty = json_decode($order->sku_qty);
            $qty = $sku_qty ? array_sum($sku_qty) : 0;

            if (!isset($data[$month])) {
                $data[$month] = [];
            }
            if (!isset($data[$month][$size])) {
                $data[$month][$size] = [];
            }
            $data[$month][$size][] = $qty;
        }

        ksort($data);

        $processedData = [];
        foreach ($data as $month => $sizes) {
            $processedData[$month] = [];
            foreach ($sizes as $size => $quantities) {
                $processedData[$month][$size] = [
                    'quantities' => $quantities,
                    'total' => array_sum($quantities),
                    'count' => count($quantities)
                ];
            }
        }

        return $processedData;
    }

    /**
     * Get blister production data grouped by sales rep and customer.
     */
    protected function getBlisterDoubleTapSalesRepCustomerData()
    {
        $orders = UsCustomerOrder::query()
            ->where('image', 47)
            ->where('new_status', 3)
            ->whereYear('job_date', Carbon::now()->year)
            ->with(['inv_detail', 'sale_represent:id,name', 'customer:id,company_name,name'])
            ->orderBy('id', 'desc')
            ->get();

        $groupedData = [];

        foreach ($orders as $order) {
            if (!$order->inv_detail) {
                continue;
            }

            $saleRepName = trim((string) optional($order->sale_represent)->name);
            $saleRepName = $saleRepName !== '' ? $saleRepName : 'N/A';

            $customer = $order->customer;
            $customerName = trim((string) optional($customer)->company_name);
            if ($customerName === '') {
                $customerName = trim((string) optional($customer)->name);
            }
            $customerName = $customerName !== '' ? $customerName : 'N/A';

            $skuQty = json_decode($order->sku_qty, true);
            $qty = is_array($skuQty) ? array_sum($skuQty) : 0;

            $dimension = json_decode($order->dimension);
            $size = $dimension ? implode(" x ", $dimension) : '—';

            $jobName = $order->job_name ?? ($order->inv_detail->heading ?? '—');
            $ctValue = '—';
            if (preg_match('/(\d+)\s*ct/i', $jobName, $matches)) {
                $ctValue = $matches[1];
            }

            $groupKey = $saleRepName . '||' . $customerName;

            if (!isset($groupedData[$groupKey])) {
                $groupedData[$groupKey] = [
                    'sale_rep' => $saleRepName,
                    'customer' => $customerName,
                    'orders_count' => 0,
                    'total_qty' => 0,
                    'orders' => [],
                ];
            }

            $groupedData[$groupKey]['orders_count']++;
            $groupedData[$groupKey]['total_qty'] += $qty;
            $groupedData[$groupKey]['orders'][] = [
                'id'       => $order->id,
                'order_ref'=> $order->order_ref ?? $order->id,
                'job_name' => $jobName,
                'ct'       => $ctValue,
                'size'     => $size,
                'job_date' => $order->job_date,
                'qty'      => $qty,
            ];
        }

        $groupedData = array_values($groupedData);
        usort($groupedData, function ($a, $b) {
            $saleRepCompare = strcasecmp($a['sale_rep'], $b['sale_rep']);
            if ($saleRepCompare !== 0) {
                return $saleRepCompare;
            }

            return strcasecmp($a['customer'], $b['customer']);
        });

        return $groupedData;
    }

    /**
     * Export Blister Double Tap Report to Excel
     */
    public function exportBlisterDoubleTapReport()
    {
        $export = new BlisterDoubleTapExport($this->getBlisterDoubleTapData());
        $fileName = 'Blister_Double_Tap_Report_' . date('Y-m-d_His') . '.xlsx';
        return Excel::download($export, $fileName);
    }

    /**
     * Export Blister Double Tap Report to PDF
     */
    public function exportBlisterDoubleTapReportPdf()
    {
        $reportData = $this->getBlisterDoubleTapData();
        $fileName = 'Blister_Double_Tap_Report_' . date('Y-m-d_His') . '.pdf';
        $pdf = FacadePdf::loadView('vendor.voyager.all-reports.blister-double-tap-report.pdf', compact('reportData'));
        $pdf->setPaper('a4', 'portrait');
        return $pdf->stream($fileName);
    }

    /**
     * Export blister production report grouped by sales rep and customer as CSV.
     */
    public function exportBlisterSalesRepCustomerCsv(): StreamedResponse
    {
        $rows = $this->getBlisterDoubleTapSalesRepCustomerData();
        $fileName = 'Blister_Production_SalesRep_Customer_Report_' . date('Y-m-d_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Sales Rep', 'Customer', 'Orders in Production', 'Total Qty', 'Order Ref', 'Job Name', 'CT', 'Size', 'Date', 'Order Qty']);

            foreach ($rows as $row) {
                $orders = $row['orders'] ?? [];
                if (empty($orders)) {
                    fputcsv($handle, [
                        $row['sale_rep'],
                        $row['customer'],
                        $row['orders_count'],
                        $row['total_qty'],
                        '', '', '', '', '', '',
                    ]);
                } else {
                    foreach ($orders as $i => $ord) {
                        fputcsv($handle, [
                            $i === 0 ? $row['sale_rep']     : '',
                            $i === 0 ? $row['customer']     : '',
                            $i === 0 ? $row['orders_count'] : '',
                            $i === 0 ? $row['total_qty']    : '',
                            $ord['order_ref'],
                            $ord['job_name'],
                            $ord['ct'],
                            $ord['size'],
                            $ord['job_date'],
                            $ord['qty'],
                        ]);
                    }
                }
            }

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * QR Code Report – printable view, grouped by company (each company in its own card)
     */
    public function qrCodeReport()
    {
        $grouped = DynamicQrCode::query()
            ->select('id', 'customer_id', 'qr_link', 'created_at')
            ->with(['customer'])
            ->orderBy('created_at', 'desc')
            ->get()->groupBy('customer_id');

        return view('vendor.voyager.all-reports.qr-code-report.print', compact('grouped'));
    }

    /**
     * Unique sizes per product report – group by product (image/usOrderdelImg), then by dimension (exact or rounded to 2 decimals).
     * Filters: year (job_date), product (image id).
     */
    public function uniqueSizesReport(Request $request)
    {
        $productIds = UsCustomerOrderImg::where("type", 1)->pluck("id")->toArray();

        $years = UsCustomerOrder::query()
            ->whereNotNull('job_date')
            ->selectRaw('DISTINCT YEAR(job_date) as year')
            ->orderBy('year', 'desc')
            ->pluck('year', 'year')
            ->toArray();

        $products = UsCustomerOrderImg::where('type', 1)
            ->where('status', 1)
            ->orderBy('img_name')
            ->get()
            ->mapWithKeys(function ($p) {
                $label = $p->img_name ?? $p->name ?? 'Product #' . $p->id;
                return [$p->id => $label];
            })
            ->toArray();

        $selectedYear = $request->filled('year') ? (int) $request->year : null;
        $selectedProduct = $request->filled('product') ? (int) $request->product : null;

        $query = UsCustomerOrder::query()
            ->with(['usOrderImg' => function ($q) {
                $q->select('id', 'name', 'img_name', 'type');
            }])
            ->whereIn("image", $productIds)
            ->whereNotNull('dimension')
            ->where('new_status', 3)
            ->whereNotNull('invoice_detail_id');

        if ($selectedYear !== null) {
            $query->whereYear('job_date', $selectedYear);
        }
        if ($selectedProduct !== null) {
            $query->where('image', $selectedProduct);
        }

        $details = $query->get();

        $byProduct = [];
        foreach ($details as $detail) {
            // if($detail->id == 995){
            //     dd($detail);
            // }
            // dump($detail->dimension." ------>",$detail);
            $dim = $detail->dimension;
            $decoded = is_string($dim) ? json_decode($dim, true) : $dim;
            if (!is_array($decoded) || empty($decoded)) {
                continue;
            }
            ksort($decoded);
            $exactKey = implode(' × ', array_map(function ($v) {
                return is_numeric($v) ? (float) $v : $v;
            }, array_values($decoded)));
            $roundedKey = implode(' × ', array_map(function ($v) {
                return is_numeric($v) ? round((float) $v, 2) : $v;
            }, array_values($decoded)));

            $productId = $detail->image;
            if (!isset($byProduct[$productId])) {
                $byProduct[$productId] = [
                    'product'   => $detail->usOrderImg,
                    'exact'     => [],
                    'rounded'   => [],
                ];
            }
            $byProduct[$productId]['exact'][$exactKey] = ($byProduct[$productId]['exact'][$exactKey] ?? 0) + 1;
            $byProduct[$productId]['rounded'][$roundedKey] = ($byProduct[$productId]['rounded'][$roundedKey] ?? 0) + 1;
        }

        foreach ($byProduct as &$row) {
            $exact = $row['exact'];
            arsort($exact, SORT_NUMERIC);
            $row['exact'] = $exact;
            $rounded = $row['rounded'];
            arsort($rounded, SORT_NUMERIC);
            $row['rounded'] = $rounded;
        }
        unset($row);

        $report = array_values($byProduct);

        return view('vendor.voyager.all-reports.unique-sizes-report.print', compact('report', 'years', 'products', 'selectedYear', 'selectedProduct'));
    }
}
