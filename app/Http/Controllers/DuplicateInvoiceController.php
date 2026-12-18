<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class DuplicateInvoiceController extends Controller
{
    public function index(Request $request)
    {
        $duplicateInvoices = $this->getArrayOfDuplicateInvoices();
        $invoiceList = [];
        foreach ($duplicateInvoices as $invoiceArr) {
            $invoices = Invoice::whereIn('id', $invoiceArr)->get();
            $invoiceList[] = $invoices;
        }
        return view('vendor.voyager.duplicate-invoice.browse', compact('invoiceList'));
    }
    protected function getArrayOfDuplicateInvoices(): array
    {
        $invoiceDetails = InvoiceDetail::where('id', '>', 0)
            ->whereHas('invoice_main', function ($query) {
                $query->where('status', '!=', 1);
            })
            ->get()->groupBy('heading');
        $invoice_ids = [];
        foreach ($invoiceDetails as $key => $detail) {
            if (count($detail) > 1) {
                $inv_id = $detail->pluck('invoice_id')->toArray();
                $uniqueValues = array_unique($inv_id);
                sort($uniqueValues);
                $count = 0;
                if (count($uniqueValues) > 1) {
                    foreach ($invoice_ids as $single_invoice_id_array) {
                        if ($single_invoice_id_array == $uniqueValues) {
                            $count++;
                        }
                    }
                    if ($count == 0) {
                        $invoice_ids[] = $uniqueValues;

                    }
                }
            }
        }
        return $invoice_ids;
    }
}

