<?php

namespace App\Http\Controllers\UsCustomers;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\UsCustomerOrder;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Bak8dProductionOrdersReportController extends Controller
{
    private const DEFAULT_COMPANY_SEARCH = 'Bak8d';

    /**
     * Bak8d (or given customer) orders sent to production in the last N months.
     * Columns: SR, Order No, Specification, Invoice No, Order Amount, Total Invoice.
     * Invoice No + Total Invoice are rowspan-merged when multiple orders share inv_no.
     */
    public function index(Request $request)
    {
        $data = $this->loadReportData($request);

        return view('vendor.voyager.us-customers.bak8d-production-orders-report', $data);
    }

    /**
     * CSV download — same filters as index.
     * Invoice No / Total Invoice blank on follow-up rows of a shared invoice (matches UI merge).
     */
    public function exportCsv(Request $request)
    {
        $data = $this->loadReportData($request);
        $customer = $data['customer'];
        $rows = $data['rows'];
        $summary = $data['summary'];
        $months = $data['months'];
        $fromDate = $data['fromDate'];
        $toDate = $data['toDate'];

        $customerName = $customer
            ? ($customer->company_name ?? $customer->name ?? 'customer_' . $data['customerId'])
            : 'customer_' . ($data['customerId'] ?: 'unknown');

        $filename = 'bak8d_production_orders_' . preg_replace('/[^a-z0-9_\-]/i', '_', $customerName) . '_' . $months . 'm.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($rows, $summary, $customerName, $months, $fromDate, $toDate) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Customer: ' . $customerName]);
            fputcsv($handle, ['Period: last ' . $months . ' months (' . $fromDate . ' to ' . $toDate . ')']);
            fputcsv($handle, ['Orders in production (new_status = 3)']);
            fputcsv($handle, []);
            fputcsv($handle, [
                'SR',
                'Order No',
                'Job Date',
                'Product',
                'Job Name',
                'Material',
                'Size',
                'Finishes',
                'Specification',
                'Invoice No',
                'Order Amount',
                'Total Invoice',
            ]);

            foreach ($rows as $r) {
                $showInv = !empty($r['show_invoice_cells']);
                fputcsv($handle, [
                    $r['sr_name'] === '—' ? '' : $r['sr_name'],
                    $r['order_ref'],
                    $r['job_date'] ? Carbon::parse($r['job_date'])->toDateString() : '',
                    $r['product'] ?? '',
                    $r['job_name'] ?? '',
                    $r['material'] ?? '',
                    $r['dimension'] ?? '',
                    $r['finishes'] ?? '',
                    $r['specification'] ?? '',
                    $showInv ? ($r['invoice_ref'] ?? '') : '',
                    $r['order_amount'] !== null ? number_format($r['order_amount'], 2, '.', '') : '',
                    $showInv && $r['invoice_total'] !== null
                        ? number_format($r['invoice_total'], 2, '.', '')
                        : '',
                ]);
            }

            fputcsv($handle, []);
            fputcsv($handle, [
                'Totals',
                $summary['order_count'] . ' orders',
                $summary['invoice_count'] . ' invoices',
                '',
                '',
                '',
                '',
                '',
                '',
                '',
                number_format($summary['sum_order_amount'], 2, '.', ''),
                number_format($summary['sum_invoice_total'], 2, '.', ''),
            ]);

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Excel (.xlsx) download with Invoice No + Total Invoice cells merged for shared invoices.
     */
    public function exportExcel(Request $request)
    {
        $data = $this->loadReportData($request);
        $customer = $data['customer'];
        $rows = $data['rows'];
        $summary = $data['summary'];
        $months = $data['months'];
        $fromDate = $data['fromDate'];
        $toDate = $data['toDate'];

        $customerName = $customer
            ? ($customer->company_name ?? $customer->name ?? 'customer_' . $data['customerId'])
            : 'customer_' . ($data['customerId'] ?: 'unknown');

        $filename = 'bak8d_production_orders_' . preg_replace('/[^a-z0-9_\-]/i', '_', $customerName) . '_' . $months . 'm.xlsx';

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Production Orders');

        $sheet->setCellValue('A1', 'Customer: ' . $customerName);
        $sheet->setCellValue('A2', 'Period: last ' . $months . ' months (' . $fromDate . ' to ' . $toDate . ')');
        $sheet->setCellValue('A3', 'Orders in production (new_status = 3). Shared invoice cells are merged.');
        $sheet->mergeCells('A1:G1');
        $sheet->mergeCells('A2:G2');
        $sheet->mergeCells('A3:G3');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(12);

        $headerRow = 5;
        $headers = ['SR', 'Order No', 'Job Date', 'Specification', 'Invoice No', 'Order Amount', 'Total Invoice'];
        foreach ($headers as $i => $header) {
            $col = chr(ord('A') + $i);
            $sheet->setCellValue($col . $headerRow, $header);
        }
        $sheet->getStyle('A' . $headerRow . ':G' . $headerRow)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E79']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(22);

        $excelRow = $headerRow + 1;
        $mergeRanges = []; // [['start' => n, 'end' => n], ...]

        foreach ($rows as $r) {
            $showInv = !empty($r['show_invoice_cells']);
            $span = (int) ($r['invoice_rowspan'] ?? 1);

            $sheet->setCellValue('A' . $excelRow, $r['sr_name'] === '—' ? '' : $r['sr_name']);
            $sheet->setCellValue('B' . $excelRow, $r['order_ref']);
            $sheet->setCellValue(
                'C' . $excelRow,
                $r['job_date'] ? Carbon::parse($r['job_date'])->toDateString() : ''
            );
            $sheet->setCellValue('D' . $excelRow, $r['specification'] ?? '');

            if ($showInv) {
                $sheet->setCellValue('E' . $excelRow, $r['invoice_ref'] ?? '');
                if ($r['invoice_total'] !== null) {
                    $sheet->setCellValue('G' . $excelRow, round((float) $r['invoice_total'], 2));
                }
                if ($span > 1) {
                    $mergeRanges[] = [
                        'start' => $excelRow,
                        'end' => $excelRow + $span - 1,
                    ];
                }
            }

            if ($r['order_amount'] !== null) {
                $sheet->setCellValue('F' . $excelRow, round((float) $r['order_amount'], 2));
            }

            $sheet->getStyle('A' . $excelRow . ':G' . $excelRow)->applyFromArray([
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            ]);
            $sheet->getStyle('F' . $excelRow . ':G' . $excelRow)
                ->getNumberFormat()
                ->setFormatCode('#,##0.00');
            $sheet->getStyle('F' . $excelRow . ':G' . $excelRow)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

            $excelRow++;
        }

        foreach ($mergeRanges as $range) {
            $sheet->mergeCells('E' . $range['start'] . ':E' . $range['end']);
            $sheet->mergeCells('G' . $range['start'] . ':G' . $range['end']);
            $sheet->getStyle('E' . $range['start'] . ':E' . $range['end'])->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F7FB']],
            ]);
            $sheet->getStyle('G' . $range['start'] . ':G' . $range['end'])->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F0F7FB']],
                'font' => ['bold' => true],
            ]);
        }

        if ($rows->isNotEmpty()) {
            $sheet->setCellValue('A' . $excelRow, 'Totals');
            $sheet->mergeCells('A' . $excelRow . ':E' . $excelRow);
            $sheet->setCellValue('F' . $excelRow, round((float) $summary['sum_order_amount'], 2));
            $sheet->setCellValue('G' . $excelRow, round((float) $summary['sum_invoice_total'], 2));
            $sheet->getStyle('A' . $excelRow . ':G' . $excelRow)->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F8FAFC']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->getStyle('F' . $excelRow . ':G' . $excelRow)
                ->getNumberFormat()
                ->setFormatCode('#,##0.00');
            $sheet->getStyle('A' . $excelRow)
                ->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('D')->setAutoSize(false)->setWidth(55);

        $tmp = tempnam(sys_get_temp_dir(), 'bak8d_xlsx_');
        (new Xlsx($spreadsheet))->save($tmp);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return response()->download($tmp, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    /**
     * @return array<string, mixed>
     */
    private function loadReportData(Request $request): array
    {
        $months = (int) $request->query('months', 5);
        if ($months < 1 || $months > 60) {
            $months = 5;
        }

        $fromDate = Carbon::now()->subMonths($months)->startOfDay();

        $customer = $this->resolveCustomer($request);
        $customerId = $customer ? (int) $customer->id : 0;

        $orders = collect();
        if ($customerId > 0) {
            $orders = UsCustomerOrder::query()
                ->where('customer_id', $customerId)
                ->where('new_status', 3)
                ->whereNotNull('job_date')
                ->whereDate('job_date', '>=', $fromDate->toDateString())
                ->with([
                    'sale_represent',
                    'invoice',
                    'usOrderImg:id,img_name,dimension_name',
                    'detail.material:id,product_name',
                    'order_takingDetail.material:id,product_name',
                    'inv_detail' => function ($q) {
                        $q->withoutGlobalScopes();
                    },
                ])
                ->orderBy('inv_no')
                ->orderByDesc('job_date')
                ->orderByDesc('id')
                ->get();
        }

        $finishesByOrder = $this->loadFinishesByOrder($orders->pluck('id')->all());
        $rows = $this->buildRows($orders, $finishesByOrder);
        $groupedRows = $this->applyInvoiceRowspans($rows);

        $summary = [
            'order_count' => $rows->count(),
            'invoice_count' => $rows->pluck('invoice_id')->filter()->unique()->count(),
            'sum_order_amount' => round((float) $rows->sum(function ($r) {
                return $r['order_amount'] ?? 0;
            }), 2),
            'sum_invoice_total' => round((float) $rows
                ->groupBy('invoice_id')
                ->map(function (Collection $group) {
                    return (float) ($group->first()['invoice_total'] ?? 0);
                })
                ->sum(), 2),
        ];

        return [
            'customer' => $customer,
            'customerId' => $customerId,
            'companySearch' => (string) $request->query('company', self::DEFAULT_COMPANY_SEARCH),
            'months' => $months,
            'fromDate' => $fromDate->toDateString(),
            'toDate' => Carbon::now()->toDateString(),
            'rows' => $groupedRows,
            'summary' => $summary,
        ];
    }

    private function resolveCustomer(Request $request): ?Customer
    {
        $customerId = (int) $request->query('customer_id', 0);
        if ($customerId > 0) {
            return Customer::query()->find($customerId);
        }

        $search = trim((string) $request->query('company', self::DEFAULT_COMPANY_SEARCH));
        if ($search === '') {
            $search = self::DEFAULT_COMPANY_SEARCH;
        }

        return Customer::query()
            ->where('company_name', 'like', '%' . $search . '%')
            ->orderBy('id')
            ->first();
    }

    /**
     * @param array<int, int|string> $orderIds
     * @return array<int, list<string>>
     */
    private function loadFinishesByOrder(array $orderIds): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $finishRows = DB::table('us_customer_order_finishs as of')
            ->leftJoin('finishing_options as fo', 'fo.id', '=', 'of.finish_id')
            ->whereIn('of.order_id', $orderIds)
            ->get(['of.order_id', 'fo.name']);

        $byOrder = [];
        foreach ($finishRows as $row) {
            $oid = (int) $row->order_id;
            if (!isset($byOrder[$oid])) {
                $byOrder[$oid] = [];
            }
            $name = trim((string) ($row->name ?? ''));
            if ($name !== '' && !in_array($name, $byOrder[$oid], true)) {
                $byOrder[$oid][] = $name;
            }
        }

        return $byOrder;
    }

    /**
     * @param Collection<int, UsCustomerOrder> $orders
     * @param array<int, list<string>> $finishesByOrder
     * @return Collection<int, array<string, mixed>>
     */
    private function buildRows(Collection $orders, array $finishesByOrder): Collection
    {
        return $orders->map(function (UsCustomerOrder $order) use ($finishesByOrder) {
            $invDetail = $order->inv_detail;
            $invoice = $order->invoice;
            $detail = $order->detail;
            $takingDetail = $order->order_takingDetail->first();

            $orderAmount = null;
            if ($invDetail && $invDetail->line_total !== null && $invDetail->line_total !== '') {
                $orderAmount = (float) $invDetail->line_total;
            }

            $invoiceId = $order->inv_no ?: ($invDetail->invoice_id ?? null);
            $invoiceRef = $invoice ? $invoice->inv_ref : ($invoiceId ? sprintf('%04d', $invoiceId) : null);
            $invoiceTotal = $invoice && $invoice->total !== null && $invoice->total !== ''
                ? (float) $invoice->total
                : null;

            $srName = optional($order->sale_represent)->name;

            $product = optional($order->usOrderImg)->img_name ?: '';
            $jobName = optional($detail)->job_name ?: optional($takingDetail)->job_name ?: '';
            $material = optional(optional($detail)->material)->product_name
                ?: optional(optional($takingDetail)->material)->product_name
                ?: '';

            $dimensionNames = $this->decodeList(optional($order->usOrderImg)->dimension_name);
            $dimensionValues = $this->decodeList($order->dimension);
            $dimensionParts = [];
            foreach ($dimensionNames as $i => $name) {
                $dimensionParts[] = strtoupper((string) $name) . ': ' . ($dimensionValues[$i] ?? '-');
            }
            $dimension = implode(' | ', $dimensionParts);
            if ($dimension === '') {
                $dimension = (string) ($order->dimension_view ?: '');
            }

            $finishes = implode(', ', $finishesByOrder[(int) $order->id] ?? []);

            $specParts = array_values(array_filter([
                $product !== '' ? $product : null,
                $jobName !== '' ? $jobName : null,
                $material !== '' ? $material : null,
                $dimension !== '' ? $dimension : null,
                $finishes !== '' ? $finishes : null,
            ]));
            $specification = implode(' · ', $specParts);

            return [
                'order_id' => $order->id,
                'order_ref' => $order->order_ref,
                'job_date' => $order->job_date,
                'sr_name' => $srName ?: '—',
                'product' => $product,
                'job_name' => $jobName,
                'material' => $material,
                'dimension' => $dimension,
                'finishes' => $finishes,
                'specification' => $specification,
                'invoice_id' => $invoiceId,
                'invoice_ref' => $invoiceRef,
                'order_amount' => $orderAmount,
                'invoice_total' => $invoiceTotal,
            ];
        })->values();
    }

    /**
     * @param mixed $value
     * @return list<string>
     */
    private function decodeList($value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (is_array($value)) {
            return array_values(array_map('strval', $value));
        }
        $decoded = json_decode((string) $value, true);
        if (!is_array($decoded)) {
            return [];
        }

        return array_values(array_map('strval', $decoded));
    }

    /**
     * Attach rowspan metadata so the view can merge Invoice No + Total Invoice cells.
     *
     * @param Collection<int, array<string, mixed>> $rows
     * @return Collection<int, array<string, mixed>>
     */
    private function applyInvoiceRowspans(Collection $rows): Collection
    {
        $counts = $rows
            ->filter(function ($r) {
                return !empty($r['invoice_id']);
            })
            ->groupBy('invoice_id')
            ->map->count();

        $seen = [];

        return $rows->map(function (array $row) use ($counts, &$seen) {
            $invId = $row['invoice_id'] ?? null;

            if (!$invId) {
                $row['show_invoice_cells'] = true;
                $row['invoice_rowspan'] = 1;
                return $row;
            }

            $span = (int) ($counts[$invId] ?? 1);
            if (!isset($seen[$invId])) {
                $seen[$invId] = true;
                $row['show_invoice_cells'] = true;
                $row['invoice_rowspan'] = $span;
            } else {
                $row['show_invoice_cells'] = false;
                $row['invoice_rowspan'] = 0;
            }

            return $row;
        })->values();
    }
}
