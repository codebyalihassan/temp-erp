<?php

namespace App\Exports;

use App\DynamicQrCode;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;

class QrCodeReportExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths
{
    public function collection()
    {
        return DynamicQrCode::query()
            ->select('customer_id', 'qr_link', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($row) {
                return [
                    $row->customer_id,
                    $row->qr_link ?? '',
                    $row->created_at ? $row->created_at->format('Y-m-d H:i:s') : '',
                ];
            });
    }

    public function headings(): array
    {
        return ['Customer ID', 'QR Link', 'Created At'];
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastCol = 'C';
        $range = 'A1:' . $lastCol . max(1, $lastRow);

        // Light gray border for all cells
        $thinGray = [
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D3D3D3'],
                ],
            ],
        ];
        $sheet->getStyle($range)->applyFromArray($thinGray);

        // Header row: bold, light gray fill, white text not needed - keep dark text
        $sheet->getStyle('A1:C1')->applyFromArray([
            'font' => [
                'bold' => true,
                'name' => 'Calibri',
                'size' => 11,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F2F2F2'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => false,
            ],
        ]);

        // Data rows: white background, left align
        if ($lastRow > 1) {
            $dataRange = 'A2:' . $lastCol . $lastRow;
            $sheet->getStyle($dataRange)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
                'font' => [
                    'name' => 'Calibri',
                    'size' => 10,
                ],
            ]);
        }

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 14,  // Customer ID
            'B' => 55,  // QR Link
            'C' => 20,  // Created At
        ];
    }
}
