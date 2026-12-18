<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Font;

class BlisterDoubleTapExport implements FromArray, WithStyles, WithColumnWidths
{
    protected $reportData;
    protected $styles = [];
    protected $currentRow = 1;
    protected $monthMerges = [];

    public function __construct($reportData)
    {
        $this->reportData = $reportData;
    }

    public function array(): array
    {
        $data = [];
        
        // Row 1: Title
        $data[] = ['Blister Double Tap Report'];
        
        // Row 2: Generated date
        $data[] = ['Generated on: ' . date('Y-m-d H:i:s')];
        
        // Row 3: Empty row
        $data[] = [];
        
        // Sort months
        // ksort($this->reportData);
        
        // Process each month
        foreach ($this->reportData as $month => $sizes) {
            // dd()
            $monthFormatted = date('F Y', strtotime($month . '-01'));
            
            // Month heading (spans 3 columns)
            $data[] = [$monthFormatted, '', ''];
            // Store merge range for this month heading
            $this->monthMerges[$this->currentRow] = 'A' . $this->currentRow . ':C' . $this->currentRow;
            $this->currentRow++;
            
            // Header row
            $data[] = ['Size', 'No. of Orders', 'Qty'];
            $this->currentRow++;
            
            // Sort sizes
            $sortedSizes = collect($sizes)->sortKeys();
            
            // Data rows
            $monthTotalQty = 0;
            $monthTotalOrders = 0;
            
            foreach ($sortedSizes as $size => $dataItem) {
                $qty = is_array($dataItem) ? ($dataItem['total'] ?? 0) : (is_array($dataItem) ? array_sum($dataItem) : 0);
                $orderCount = is_array($dataItem) ? ($dataItem['count'] ?? 0) : (is_array($dataItem) ? count($dataItem) : 0);
                
                $data[] = [$size, $orderCount, $qty];
                $this->currentRow++;
                
                $monthTotalQty += $qty;
                $monthTotalOrders += $orderCount;
            }
            
            // Total row for the month
            $data[] = ['Total', $monthTotalOrders, $monthTotalQty];
            $this->currentRow++;
            
            // Empty row between months
            $data[] = [];
            $this->currentRow++;
        }
        
        return $data;
    }

    public function styles(Worksheet $sheet)
    {
        // Row 1: Title - Left aligned, bold, large font
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 16,
                'name' => 'Arial'
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]);
        
        // Row 2: Generated date - Left aligned, regular font
        $sheet->getStyle('A2')->applyFromArray([
            'font' => [
                'size' => 10,
                'name' => 'Arial'
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ]
        ]);
        
        $row = 3; // Start from row 4 (after title, date, and empty row)
        
        // Sort months to process in order
        ksort($this->reportData);
        
        // Process each month
        foreach ($this->reportData as $month => $sizes) {
            if($row != 3){
            dd($row);}


            // Month heading row - Merge and style
            $monthRow = $row;
            $sheet->mergeCells('A' . $monthRow . ':C' . $monthRow);
            $sheet->getStyle('A' . $monthRow)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 14,
                    'color' => ['rgb' => 'FFFFFF'],
                    'name' => 'Arial'
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '007CBA']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            $row++;
            
            // Header row
            $headerRow = $row;
            $sheet->getStyle('A' . $headerRow . ':C' . $headerRow)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'name' => 'Arial'
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'F0F0F0']
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            $row++;
            
            // Sort sizes
            $sortedSizes = collect($sizes)->sortKeys();
            
            // Data rows
            foreach ($sortedSizes as $size => $dataItem) {
                // Style entire row with borders
                $sheet->getStyle('A' . $row . ':C' . $row)->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => '000000']
                        ]
                    ]
                ]);
                
                // Size column - Left aligned
                $sheet->getStyle('A' . $row)->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ],
                    'font' => [
                        'name' => 'Arial',
                        'size' => 11
                    ]
                ]);
                
                // No. of Orders column - Right aligned
                $sheet->getStyle('B' . $row)->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ],
                    'font' => [
                        'name' => 'Arial',
                        'size' => 11
                    ]
                ]);
                
                // Qty column - Right aligned, Bold
                $sheet->getStyle('C' . $row)->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_RIGHT,
                        'vertical' => Alignment::VERTICAL_CENTER
                    ],
                    'font' => [
                        'bold' => true,
                        'name' => 'Arial',
                        'size' => 11
                    ]
                ]);
                
                $row++;
            }
            
            // Total row
            $sheet->getStyle('A' . $row . ':C' . $row)->applyFromArray([
                'font' => [
                    'bold' => true,
                    'name' => 'Arial',
                    'size' => 11
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'E8F4F8']
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => '000000']
                    ]
                ]
            ]);
            
            // Total - Size column (left aligned)
            $sheet->getStyle('A' . $row)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_LEFT,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            
            // Total - No. of Orders and Qty columns (right aligned)
            $sheet->getStyle('B' . $row . ':C' . $row)->applyFromArray([
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_RIGHT,
                    'vertical' => Alignment::VERTICAL_CENTER
                ]
            ]);
            
            $row++;
            
            // Skip empty row between months
            $row++;
        }
        
        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 30, // Size column
            'B' => 18, // No. of Orders column
            'C' => 15, // Qty column
        ];
    }
}
