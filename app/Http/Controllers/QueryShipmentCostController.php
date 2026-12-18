<?php

namespace App\Http\Controllers;

use App\QueryShipment;
use App\QueryShipmentCost;
use App\UpsShipmentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class QueryShipmentCostController extends Controller
{
    public function index()
    {
        $query_shipments = UpsShipmentService::with("shipmentCosts")->where("status","active")->get();
        $countries = ["Pak","China","USA"];
        return view('vendor.voyager.query-shipment-costs.browse', compact('query_shipments',"countries"));
    }

    /**
     * Export the currently selected country + service tab to Excel.
     */
    public function exportExcel(Request $request)
    {
        $countries = ['Pak', 'China', 'USA'];
        $country = $request->input('country', 'Pak');
        if (!in_array($country, $countries, true)) {
            $country = 'Pak';
        }

        $serviceId = (int) $request->input('service_id');
        $service = UpsShipmentService::with('shipmentCosts')
            ->where('status', 'active')
            ->when($serviceId > 0, fn ($q) => $q->where('id', $serviceId))
            ->orderBy('id')
            ->first();

        if (!$service) {
            return redirect()
                ->route('voyager.query-shipment-costs.index')
                ->with(['message' => 'Shipment service not found.', 'alert-type' => 'error']);
        }

        $rateColumn = strtolower($country) . '_total';
        $costs = $service->shipmentCosts->sortBy('from')->values();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $safeTitle = substr(preg_replace('/[\\\\\\/\\?\\*\\[\\]:]/', '', $service->service ?: 'Service'), 0, 28);
        $sheet->setTitle($safeTitle !== '' ? $safeTitle : 'Rates');

        $rmbConversion = 6.67;

        $sheet->mergeCells('A1:E1');
        $sheet->setCellValue('A1', "Query Shipment Cost · {$country} · {$service->service}");
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F3D68'], 'name' => 'Calibri'],
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $headers = ['#', 'From', 'To', 'Rate', 'RMB Rate'];
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri', 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0F3D68']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '0A2A48']],
            ],
        ];

        foreach ($headers as $colIdx => $header) {
            $cell = $sheet->getCellByColumnAndRow($colIdx + 1, 3);
            $cell->setValue($header);
            $cell->getStyle()->applyFromArray($headerStyle);
        }
        $sheet->getRowDimension(3)->setRowHeight(22);

        $row = 4;
        foreach ($costs as $index => $cost) {
            $from = trim(($cost->from ?? '') . ' ' . strtoupper((string) ($cost->unit_type ?? '')));
            $to = trim(($cost->to ?? '') . ' ' . strtoupper((string) ($cost->unit_type ?? '')));
            $rate = round((float) ($cost->{$rateColumn} ?? 0), 3);
            $rmbRate = round($rate * $rmbConversion, 3);
            $altFill = ($index % 2 === 0) ? 'F4F8FC' : 'FFFFFF';

            $values = [$index + 1, $from, $to, $rate, $rmbRate];
            foreach ($values as $colIdx => $value) {
                $cell = $sheet->getCellByColumnAndRow($colIdx + 1, $row);
                $cell->setValue($value);
                $cell->getStyle()->applyFromArray([
                    'font' => ['name' => 'Calibri', 'size' => 10, 'color' => ['rgb' => '1C2B36']],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => $altFill],
                    ],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'D5DEE8'],
                        ],
                    ],
                ]);
            }
            $sheet->getCellByColumnAndRow(4, $row)
                ->getStyle()
                ->getNumberFormat()
                ->setFormatCode('#,##0.000');
            $sheet->getCellByColumnAndRow(5, $row)
                ->getStyle()
                ->getNumberFormat()
                ->setFormatCode('#,##0.000');
            $sheet->getRowDimension($row)->setRowHeight(20);
            $row++;
        }

        if ($costs->isEmpty()) {
            $sheet->mergeCells('A4:E4');
            $sheet->setCellValue('A4', 'No rates found for this service');
            $sheet->getStyle('A4')->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '8A97A6'], 'name' => 'Calibri'],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $row = 5;
        }

        $summaryRow = $row + 1;
        $sheet->mergeCells("A{$summaryRow}:D{$summaryRow}");
        $sheet->setCellValue("A{$summaryRow}", 'Total rows: ' . $costs->count() . ' · RMB = Rate × 6.67');
        $sheet->getStyle("A{$summaryRow}:E{$summaryRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Calibri'],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F6AA5']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($summaryRow)->setRowHeight(22);

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(18);
        $sheet->getColumnDimension('C')->setWidth(18);
        $sheet->getColumnDimension('D')->setWidth(16);
        $sheet->getColumnDimension('E')->setWidth(14);
        $sheet->freezePane('A4');
        if ($costs->isNotEmpty()) {
            $sheet->setAutoFilter('A3:E' . ($row - 1));
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'query-shipment-cost-' . strtolower($country) . '-' . \Illuminate\Support\Str::slug($service->service) . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function create()
    {
        $query_shipments = UpsShipmentService::where("status","active")->get();
        return view('vendor.voyager.query-shipment-costs.create-edit',compact("query_shipments"));
    }

    public function store(Request $request)
    {
        $response = $this->storeAndUpdate($request);
        if ($response["alert-type"] == "success") {
            return redirect()->route('voyager.query-shipment-costs.index')->with($response);
        } else {
            return redirect()->back()->with($response);
        }
    }

    public function edit($id)
    {
        $query_shipment_cost = QueryShipmentCost::find($id);
        $query_shipments = UpsShipmentService::where("status","active")->get();
        return view('vendor.voyager.query-shipment-costs.create-edit', compact('query_shipment_cost','query_shipments'));
    }

    public function update(Request $request, $id)
    {
        $response = $this->storeAndUpdate($request,$id);
        if ($response["alert-type"] == "success") {
            return redirect()->route('voyager.query-shipment-costs.index')->with($response);
        } else {
            return redirect()->back()->with($response);
        }
    }

    public function destroy($id)
    {
        $category = QueryShipmentCost::find($id);
        if ($category) {
            $category->delete();
            return ["status" => true, "message" => "Shipment Cost deleted successfully."];
        }
        return ["status" => false, "message" => "Shipment Cost not found."];
    }

    protected function storeAndUpdate($request, $id = null)
    {
        try {
            $category = QueryShipmentCost::find($id) ?? new QueryShipmentCost();
            $category->query_shipment_id = $request->query_shipment_id;
            $category->unit_type = $request->unit_type;
            $category->from = $request->from;
            $category->to = $request->to;
            $category->pak_total = $request->pak_total;
            $category->china_total = $request->china_total;
            $category->usa_total = $request->usa_total;
            $category->save();
            $action = $id ? "Updated" : "Created";
            return ["alert-type" => 'success', "message" => "Shipment Cost {$action} Successfully"];
        } catch (\Exception $e) {
            return ["alert-type" => 'error', "message" => $e->getMessage()];
        }

    }

    public function updateRate(Request $request,$id)
    {
        $shipmentCost = QueryShipmentCost::find($id);
        if($shipmentCost){
            $shipmentCost->update($request->except("_token"));
            return ["status"=>true,"message"=>"Shipment Rate updated"];
        }
        return ["status"=>false,"message"=>"Shipment cost Not Found"];
    }

}
