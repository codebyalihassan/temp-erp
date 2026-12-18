<?php

namespace App\Http\Controllers;

use App\ExhibitionDetail;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Invoice;

class WebsiteInvoiceController extends Controller
{
    public function index()
    {






        if(@$_REQUEST['new']==1){

                $customerIDs =Contact::query()->pluck('customer_id')->toArray();
//            dd($customerIDs);

        }else{
            $customerIDs = ExhibitionDetail::where("p_id", 37)->whereNotNull("customer_id")->pluck("customer_id")->toArray();

        }
//        dd($customerIDs);
        $invoices = Invoice::with("customer_payment_status_detail","customer.currency")
//            ->withSum("customer_payment_status_detail","amount")
//            ->whereHas('customer_payment_status_detail')
            ->whereIn('customer_id', $customerIDs)
            ->orderBy('id', 'DESC')
            ->get();
        return view("vendor.voyager.website-invoices.index", compact("invoices"));
    }
}
