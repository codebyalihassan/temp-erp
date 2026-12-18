<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReferralCommissionLogsExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    /** @var array */
    protected $rows;

    public function __construct(array $rows)
    {
        $this->rows = $rows;
    }

    public function headings(): array
    {
        return [
            'Date',
            'Type',
            'Referral',
            'Customer',
            'Invoice',
            'Net Invoice',
            'Invoice Commission',
            'Invoice Total',
            'Payment Received',
            'Percentage %',
            'Payment Commission',
            'Debit',
            'Credit',
            'Balance',
        ];
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastRow = $sheet->getHighestRow();
        $lastCol = 'N';
        $range = 'A1:' . $lastCol . max(1, $lastRow);

        $sheet->getStyle($range)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D3D3D3'],
                ],
            ],
        ]);

        $sheet->getStyle('A1:' . $lastCol . '1')->applyFromArray([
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
            ],
        ]);

        if ($lastRow > 1) {
            $sheet->getStyle('A2:' . $lastCol . $lastRow)->applyFromArray([
                'font' => [
                    'name' => 'Calibri',
                    'size' => 10,
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getStyle('F2:' . $lastCol . $lastRow)->getNumberFormat()->setFormatCode('#,##0.00');
        }

        // Bold totals row at the bottom
        if ($lastRow > 1) {
            $sheet->getStyle('A' . $lastRow . ':' . $lastCol . $lastRow)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'name' => 'Calibri',
                    'size' => 11,
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'FFF2CC'],
                ],
            ]);
        }

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 22,
            'B' => 14,
            'C' => 22,
            'D' => 22,
            'E' => 16,
            'F' => 14,
            'G' => 14,
            'H' => 16,
            'I' => 12,
            'J' => 16,
            'K' => 18,
            'L' => 12,
            'M' => 12,
            'N' => 14,
        ];
    }
}
