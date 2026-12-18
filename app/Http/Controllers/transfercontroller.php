<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerInvoice;
use App\Models\UsCustomerInvoiceDetail;
use App\Models\UsCustomerQuotation;
use Illuminate\Http\Request;

class transfercontroller extends Controller
{

    public function index()
    {
        $a = array(83,81,79,84,75,77,88,73,72,70,64,63,68,62,69,61,59,56,54,53,60,52,48,47,50,74,90,46,51,85,39,49,34,71,
            28,25,22,32,40,43,20,41,12,27,18,55,8,5,7,14,15,16,35,36,67,9);

        foreach ($a as $as) {

            $quotation = UsCustomerQuotation::find($as);
            $us_customer_inv = new UsCustomerInvoice();
            $us_customer_inv->inv_type = "invoice";
            $us_customer_inv->customer_id = $quotation->customer_id;
            $us_customer_inv->ship_to = $quotation->ship_to;

            $us_customer_inv->date = $quotation->created_at;
            $us_customer_inv->sale_person = $quotation->sale_person;
            $us_customer_inv->po_num = $quotation->po_num;
            $us_customer_inv->ship_via = $quotation->ship_via;
            $us_customer_inv->expected_delivery_date = $quotation->expected_delivery_date;
            $us_customer_inv->sub_total = $quotation->sub_total;
            $us_customer_inv->tax_per = $quotation->tax_per;
            $us_customer_inv->tax = $quotation->tax;
            $us_customer_inv->discount_amount = $quotation->discount_amount;
            $us_customer_inv->total = $quotation->total;
//            $us_customer_inv->terms = ($quotation->terms);
//    dd($us_customer_inv,$quotation->customer_id);

            $us_customer_inv->save();

            foreach ($quotation->quotation_detail as $detail) {
                $us_customer_inv_detail = new UsCustomerInvoiceDetail();

                $us_customer_inv_detail->invoice_id = $us_customer_inv->id;
                $us_customer_inv_detail->heading = $detail->heading;
                $us_customer_inv_detail->detail = $detail->detail;

                $us_customer_inv_detail->unit_quantity = $detail->unit_quantity;
                $us_customer_inv_detail->unit_price = $detail->unit_price;
                $us_customer_inv_detail->line_total = $detail->line_total;

                $us_customer_inv_detail->save();

            }


        }


    }
    //
}
