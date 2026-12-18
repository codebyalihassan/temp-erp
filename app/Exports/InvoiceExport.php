<?php

namespace App\Exports;

use App\Models\Invoice;
use App\Models\User;
use App\Traits\order;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\FromCollection;

class InvoiceExport implements FromArray
{
    use order;
    public function array(): array
    {
//       return User::all();
        $invoices = Invoice::with("estimate_detail")->where("id",">",20100)->get();
        $data = [];
        $headings = ['Invoice', 'Odoo ID', 'Weight'];
        $data[] = $headings;

        foreach ($invoices as $invoice) {

            $weight = 0;
            if($invoice->invoice_type == 0){
                $details = $invoice->estimate_detail;
                if(!empty($details)){
                    foreach ($details as $detail){
                        $quantity = $detail->unit_quantity;
                        $json = json_decode($detail->json);
                        if($json){
                            weight_calculate_single_detail($json);
                            $single_unit_weight = $json->weight;
                            $weight += (int)$quantity * $single_unit_weight;
                        }


                    }
                    $weight = round($weight / 1000,2);
                }
            }
            if(!$weight){
                $weight=0;
            }
            $odoo_id=$invoice->odoo_id;
            if(!$odoo_id){
                $odoo_id=0;
            }

            $data[] = [
                $invoice->id,
                $odoo_id,
                $weight
            ];
        }

        return $data;
    }
}
