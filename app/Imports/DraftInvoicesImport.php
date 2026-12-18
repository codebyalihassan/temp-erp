<?php

namespace App\Imports;

use App\Models\UsCustomerOrder;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Collection;

class DraftInvoicesImport implements ToCollection, FromArray, WithHeadings
{
    protected $data = [];
    protected $headings = [];
    protected $processed = false;

    public function collection(Collection $rows)
    {
        if ($this->processed) {
            return;
        }
        
        $orderRefs = [];
        $rowData = [];
        
        // Get header row
        $headerRow = $rows->first();
        if ($headerRow) {
            $this->headings = $headerRow->toArray();
            // Add new columns
            $this->headings[] = 'Customer Name';
            $this->headings[] = 'Rep Name';
        }
        
        // Process all rows to collect order refs
        foreach ($rows->skip(1) as $row) {
            $rowArray = $row->toArray();
            $explode = explode("-", $rowArray[1] ?? '');
            $ref_order_id = $explode[0] ?? null;
            if ($ref_order_id) {
                $orderRefs[] = $ref_order_id;
            }
            $rowData[] = $rowArray;
        }

        // Get all orders with customer and rep info in one query
        $orders = [];
        if (!empty($orderRefs)) {
            $orders = UsCustomerOrder::with([
                "sale_represent:id,representative_name",
                "customer:id,company_name"
            ])->select("id", "ref_order_id", "customer_id", "sale_representative_id")
              ->whereIn("ref_order_id", array_unique($orderRefs))
              ->get()
              ->keyBy('ref_order_id');
        }
        // dd($orderRefs,$orders);

        // Build data array with new columns
        foreach ($rowData as $row) {
            $row[0] = "########";
            $explode = explode("-", $row[1] ?? '');
            $ref_order_id = $explode[0] ?? null;
            
            $customerName = '';
            $repName = '';
            
            if ($ref_order_id && isset($orders[$ref_order_id])) {
                $order = $orders[$ref_order_id];
                $customerName = $order->customer->company_name ?? '';
                $repName = $order->sale_represent->representative_name ?? '';
            }
            
            // Add original row data plus new columns
            $newRow = $row;
            $newRow[] = $customerName;
            $newRow[] = $repName;
            $this->data[] = $newRow;
        }
        // dd($rowData,$this->data);
        
        $this->processed = true;
    }

    public function array(): array
    {
        // If not processed yet, return empty array (shouldn't happen)
        if (empty($this->data) && !$this->processed) {
            return [];
        }
        return $this->data;
    }

    public function headings(): array
    {
        return $this->headings;
    }
}
