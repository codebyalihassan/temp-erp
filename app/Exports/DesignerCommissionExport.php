<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class DesignerCommissionExport implements FromArray, WithStyles, WithColumnWidths, WithEvents
{
    /** @var array */
    protected $designerRows;

    /** @var array */
    protected $teamLeadRows;

    /** @var string */
    protected $title;

    /** @var array */
    protected $orderTypes = ['Re Order', 'Scratch', 'Date Change', 'Design Proof'];

    /** @var int */
    protected $designerTotalCommission;

    /** @var int */
    protected $teamLeadTotalCommission;

    /** @var int */
    protected $colCount = 13;

    /** @var string */
    protected $lastCol = 'M';

    /** @var int */
    protected $headerRow = 2;

    /** @var int */
    protected $firstDesignerRow = 3;

    /** @var int */
    protected $designerTotalRow;

    /** @var int */
    protected $teamLeadTitleRow;

    /** @var int */
    protected $teamLeadHeaderRow;

    /** @var int */
    protected $firstTeamLeadRow;

    /** @var int */
    protected $teamLeadTotalRow;

    public function __construct(array $designerRows, array $teamLeadRows, string $title)
    {
        $this->designerRows = $designerRows;
        $this->teamLeadRows = $teamLeadRows;
        $this->title = $title;
        $this->designerTotalCommission = (int) array_sum(array_column($designerRows, 'commission'));
        $this->teamLeadTotalCommission = (int) array_sum(array_column($teamLeadRows, 'commission'));

        $designerCount = count($designerRows);
        $this->designerTotalRow = $this->firstDesignerRow + $designerCount;
        $this->teamLeadTitleRow = $this->designerTotalRow + 2;
        $this->teamLeadHeaderRow = $this->teamLeadTitleRow + 1;
        $this->firstTeamLeadRow = $this->teamLeadHeaderRow + 1;
        $this->teamLeadTotalRow = $this->firstTeamLeadRow + count($teamLeadRows);
    }

    private function blankRow()
    {
        return array_fill(0, $this->colCount, '');
    }

    private function padRow(array $row)
    {
        return array_pad($row, $this->colCount, '');
    }

    public function array(): array
    {
        $rows = [];
        $rows[] = $this->padRow([$this->title]);
        $rows[] = $this->padRow(array_merge(
            ['Name'],
            $this->orderTypes,
            [
                'Project',
                'Creative(1=3)',
                'Total',
                'Deduction(1=3)',
                'Balance',
                'To be Done',
                'extra done',
                'Commission',
            ]
        ));

        $typeTotals = array_fill_keys($this->orderTypes, 0);
        $sumProject = 0;
        $sumCreative = 0;
        $sumTotal = 0;
        $sumDeduction = 0;
        $sumBalance = 0;
        $sumTarget = 0;
        $sumExtra = 0;

        foreach ($this->designerRows as $row) {
            $counts = $row['counts'] ?? [];
            foreach ($this->orderTypes as $type) {
                $typeTotals[$type] += (int) ($counts[$type] ?? 0);
            }
            $sumProject += (int) ($row['project'] ?? 0);
            $sumCreative += (int) ($row['creative'] ?? 0);
            $sumTotal += (int) ($row['total'] ?? 0);
            $sumDeduction += (int) ($row['deduction'] ?? 0);
            $sumBalance += (int) ($row['balance'] ?? 0);
            $sumTarget += (int) ($row['target'] ?? 0);
            $sumExtra += (int) ($row['extra_done'] ?? 0);

            $rows[] = $this->padRow(array_merge(
                [$row['name']],
                array_map(function ($type) use ($counts) {
                    return (int) ($counts[$type] ?? 0);
                }, $this->orderTypes),
                [
                    $row['project'],
                    $row['creative'],
                    $row['total'],
                    $row['deduction'],
                    $row['balance'],
                    $row['target'],
                    $row['extra_done'],
                    $row['commission'],
                ]
            ));
        }

        $rows[] = $this->padRow(array_merge(
            ['Total'],
            array_values($typeTotals),
            [
                $sumProject,
                $sumCreative,
                $sumTotal,
                $sumDeduction,
                $sumBalance,
                $sumTarget,
                $sumExtra,
                $this->designerTotalCommission,
            ]
        ));
        $rows[] = $this->blankRow();
        $rows[] = $this->padRow(['Team Leads Commission']);
        $rows[] = $this->padRow(['Names', 'Project', 'Commission']);

        foreach ($this->teamLeadRows as $row) {
            $rows[] = $this->padRow([
                $row['name'],
                $row['project'],
                $row['commission'],
            ]);
        }

        $rows[] = $this->padRow(['', 'Total', $this->teamLeadTotalCommission]);

        return $rows;
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = $this->lastCol;
        $lastRow = max(1, $sheet->getHighestRow());

        $sheet->getStyle('A1:' . $lastCol . $lastRow)->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 11,
            ],
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->mergeCells('A1:' . $lastCol . '1');
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 18,
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFE699'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $headerFill = [
            'font' => ['bold' => true, 'name' => 'Calibri', 'size' => 11],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D6DCE4'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ];
        $sheet->getStyle('A' . $this->headerRow . ':' . $lastCol . $this->headerRow)->applyFromArray($headerFill);

        $dataEnd = max($this->firstDesignerRow, $this->designerTotalRow - 1);
        if ($dataEnd >= $this->firstDesignerRow) {
            $sheet->getStyle('A' . $this->firstDesignerRow . ':' . $lastCol . $dataEnd)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'D3D3D3'],
                    ],
                ],
            ]);
            $sheet->getStyle('M' . $this->firstDesignerRow . ':M' . $dataEnd)
                ->getNumberFormat()
                ->setFormatCode('#,##0');
        }

        $sheet->getStyle('A' . $this->designerTotalRow . ':' . $lastCol . $this->designerTotalRow)->applyFromArray([
            'font' => ['bold' => true],
        ]);
        $sheet->getStyle('M' . $this->designerTotalRow)->getNumberFormat()->setFormatCode('#,##0');

        $sheet->mergeCells('A' . $this->teamLeadTitleRow . ':C' . $this->teamLeadTitleRow);
        $sheet->getStyle('A' . $this->teamLeadTitleRow)->applyFromArray([
            'font' => [
                'name' => 'Calibri',
                'size' => 18,
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'FFE699'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getStyle('A' . $this->teamLeadHeaderRow . ':C' . $this->teamLeadHeaderRow)->applyFromArray($headerFill);

        $teamEnd = max($this->firstTeamLeadRow, $this->teamLeadTotalRow - 1);
        if ($teamEnd >= $this->firstTeamLeadRow && count($this->teamLeadRows)) {
            $sheet->getStyle('A' . $this->firstTeamLeadRow . ':C' . $teamEnd)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'D3D3D3'],
                    ],
                ],
            ]);
            $sheet->getStyle('C' . $this->firstTeamLeadRow . ':C' . $teamEnd)
                ->getNumberFormat()
                ->setFormatCode('#,##0');
        }

        $sheet->getStyle('A' . $this->teamLeadTotalRow . ':C' . $this->teamLeadTotalRow)->applyFromArray([
            'font' => ['bold' => true],
        ]);
        $sheet->getStyle('C' . $this->teamLeadTotalRow)->getNumberFormat()->setFormatCode('#,##0');

        return [];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18,
            'B' => 11,
            'C' => 10,
            'D' => 12,
            'E' => 12,
            'F' => 10,
            'G' => 14,
            'H' => 10,
            'I' => 14,
            'J' => 10,
            'K' => 12,
            'L' => 11,
            'M' => 14,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getRowDimension(1)->setRowHeight(30);
                $sheet->getRowDimension($this->headerRow)->setRowHeight(24);
                $sheet->getRowDimension($this->teamLeadTitleRow)->setRowHeight(28);
            },
        ];
    }
}
