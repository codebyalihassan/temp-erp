<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EcommLeadConversionReportExport implements FromArray, WithStyles, WithColumnWidths
{
    private array $report;

    public function __construct(array $report)
    {
        $this->report = $report;
    }

    public function array(): array
    {
        $s = $this->report['summary'];
        $data = [];

        $data[] = ['Ecom Leads September — Conversion Report'];
        $data[] = ['Generated At', date('Y-m-d H:i:s')];
        $data[] = ['Lead File', $s['lead_file'] ?? ''];
        $data[] = [];
        $data[] = ['September Overview — Everything Defined'];
        $data[] = ['Period', $s['period'] ?? 'September 2026'];
        $data[] = ['1. Total September Leads', $s['total_leads']];
        $data[] = ['2. Matched from Leads', $s['matched_from_leads'] ?? 0];
        $data[] = ['2a. Match Rate %', $s['match_rate'] ?? 0];
        $data[] = ['3. New Customers from Leads (Converted)', $s['converted_customers']];
        $data[] = ['3a. Conversion Rate %', $s['conversion_rate'] ?? 0];
        $data[] = ['4. Repeat Customers (before September)', $s['repeat_customers'] ?? 0];
        $data[] = ['5. Unsuccessful Leads', $s['unsuccessful_leads'] ?? 0];
        $data[] = ['6. Converted — Customers with Invoice', $s['customers_with_invoice']];
        $data[] = ['6a. Converted — Lifetime Invoice Total (Sale)', $s['total_invoice_amount']];
        $data[] = ['6b. Converted — Month Invoice Total (Sale)', $s['total_month_invoice_amount'] ?? 0];
        $data[] = ['7. Converted — Customers with Payment', $s['customers_with_payment']];
        $data[] = ['7a. Converted — Lifetime Payment Received', $s['total_payment_received']];
        $data[] = ['7b. Converted — Month Payment Received', $s['total_month_payment_received'] ?? 0];
        $data[] = ['8. Converted — Customers with Production', $s['customers_with_production']];
        $data[] = ['8a. Converted — Production Amount', $s['total_production_amount']];
        $data[] = ['9. E-comm Sale Reps — New Customers', $s['ecom_new_customers'] ?? 0];
        $data[] = ['9a. E-comm — In Lead File', $s['ecom_new_customers_in_leads'] ?? 0];
        $data[] = ['10. E-comm — Invoice Total', $s['ecom_totals']['invoice_total'] ?? 0];
        $data[] = ['10a. E-comm — Payment Received', $s['ecom_totals']['payment_received'] ?? 0];
        $data[] = ['10b. E-comm — Production Amount', $s['ecom_totals']['production_amount'] ?? 0];
        $data[] = ['11. Other Sale Reps — New Customers', $s['other_rep_new_customers'] ?? 0];
        $data[] = ['11a. Other Reps — In Lead File', $s['other_rep_new_customers_in_leads'] ?? 0];
        $data[] = ['12. Other Reps — Invoice Total', $s['other_rep_totals']['invoice_total'] ?? 0];
        $data[] = ['12a. Other Reps — Payment Received', $s['other_rep_totals']['payment_received'] ?? 0];
        $data[] = ['12b. Other Reps — Production Amount', $s['other_rep_totals']['production_amount'] ?? 0];
        $data[] = [];

        $data[] = [
            'Lead Name',
            'Lead Owner',
            'Lead Phone',
            'Lead Email',
            'Lead Source',
            'Match By',
            'Customer ID',
            'Customer Name',
            'Company Name',
            'Customer Email',
            'Customer Phone',
            'Customer Created Date',
            'Sale Rep',
            'Month Sale $',
            'Month Paid $',
            'Lifetime Sale $',
            'Lifetime Paid $',
            'Invoice Count',
            'Invoice Nos',
            'Payment Count',
            'Has Payment',
            'Production Order Count',
            'Production Amount',
            'Production Order Nos',
        ];

        foreach ($this->report['rows'] as $row) {
            $data[] = [
                $row['lead_name'] ?? '',
                $row['lead_owner'] ?? '',
                $row['lead_phone'] ?? '',
                $row['lead_email'] ?? '',
                $row['lead_source'] ?? '',
                $row['match_by'] ?? '',
                $row['customer_id'] ?? '',
                $row['customer_name'] ?? '',
                $row['company_name'] ?? '',
                $row['customer_email'] ?? '',
                $row['customer_phone'] ?? '',
                $row['customer_created_at'] ?? '',
                $row['sale_rep_name'] ?? '',
                $row['month_invoice_total'] ?? 0,
                $row['month_payment_received'] ?? 0,
                $row['invoice_total'] ?? 0,
                $row['payment_received'] ?? 0,
                $row['invoice_count'] ?? 0,
                $row['invoice_nos'] ?? '',
                $row['payment_count'] ?? 0,
                $row['has_payment'] ?? 'No',
                $row['production_order_count'] ?? 0,
                $row['production_amount'] ?? 0,
                $row['production_order_nos'] ?? '',
            ];
        }

        return $data;
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14]],
            5 => ['font' => ['bold' => true]],
            32 => ['font' => ['bold' => true]],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 28,
            'B' => 20,
            'C' => 16,
            'D' => 32,
            'E' => 22,
            'F' => 20,
            'G' => 12,
            'H' => 12,
            'I' => 22,
            'J' => 24,
            'K' => 28,
            'L' => 16,
            'M' => 20,
            'N' => 18,
            'O' => 12,
            'P' => 14,
            'Q' => 24,
            'R' => 12,
            'S' => 16,
            'T' => 12,
            'U' => 16,
            'V' => 16,
            'W' => 24,
        ];
    }
}
