<?php

namespace App\Exports;

use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Events\AfterSheet;
use Illuminate\Support\Collection;

class WidthsExport implements FromCollection, WithEvents
{
    protected $products;
    public function __construct($products) {
        $this->products = $products;
    }

    public function collection(): Collection
    {
        return collect([]);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                // Header
                $sheet->fromArray([['#', 'Product Name', 'Width', 'Count']], null, 'A1');
                $sheet->getStyle('A1:D1')->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'name' => 'Arial', 'size' => 11],
                    'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2F5496']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(20);
                $sheet->freezePane('A2');

                $row = 2;
                $thinBorder = [
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'BFBFBF']],
                    ],
                ];

                foreach ($this->products as $idx => $product) {
                    if (!property_exists($product, 'widths_count')) continue;

                    $widths    = collect($product->widths_count)->sortDesc()->all();
                    $span      = count($widths);
                    $startRow  = $row;

                    foreach ($widths as $width => $count) {
                        $sheet->setCellValue("C{$row}", $width);
                        $sheet->setCellValue("D{$row}", $count);
                        $sheet->getStyle("C{$row}:D{$row}")->applyFromArray($thinBorder);
                        $sheet->getStyle("C{$row}:D{$row}")->getAlignment()
                              ->setHorizontal(Alignment::HORIZONTAL_CENTER)
                              ->setVertical(Alignment::VERTICAL_CENTER);
                        $fillColor = ($row % 2 === 0) ? 'F2F2F2' : 'FFFFFF';
                        $sheet->getStyle("C{$row}:D{$row}")->getFill()
                              ->setFillType(Fill::FILL_SOLID)
                              ->getStartColor()->setRGB($fillColor);
                        $row++;
                    }

                    // Merge product name/id cells (rowspan)
                    if ($span > 1) {
                        $sheet->mergeCells("A{$startRow}:A" . ($row - 1));
                        $sheet->mergeCells("B{$startRow}:B" . ($row - 1));
                    }

                    $sheet->setCellValue("A{$startRow}", $product->id);
                    $sheet->setCellValue("B{$startRow}", $product->img_name);
                    $sheet->getStyle("A{$startRow}:B{$startRow}")->applyFromArray([
                        'font' => ['bold' => true, 'name' => 'Arial'],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'D9E1F2']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    ]);
                    $sheet->getStyle("A{$startRow}:B{$startRow}")->applyFromArray($thinBorder);

                    // Total row per product
                    $total = array_sum($product->widths_count);
                    $sheet->setCellValue("A{$row}", '');
                    $sheet->setCellValue("B{$row}", 'Total');
                    $sheet->setCellValue("C{$row}", '');
                    $sheet->setCellValue("D{$row}", $total);
                    $sheet->getStyle("A{$row}:D{$row}")->applyFromArray([
                        'font' => ['bold' => true],
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EFDA']],
                        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                    ]);
                    $sheet->getStyle("A{$row}:D{$row}")->applyFromArray($thinBorder);
                    $row++;
                }

                // Column widths
                $sheet->getColumnDimension('A')->setWidth(8);
                $sheet->getColumnDimension('B')->setWidth(28);
                $sheet->getColumnDimension('C')->setWidth(14);
                $sheet->getColumnDimension('D')->setWidth(10);
            },
        ];
    }
}