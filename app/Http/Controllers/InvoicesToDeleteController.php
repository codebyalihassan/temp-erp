<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\InvoiceDetail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoicesToDeleteController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        if ($user->hasRole("supervisor")) {
            $status = [1];
        } elseif ($user->hasRole("accountant")) {
            $status = [2];
        } else {
            $status = [1, 2];
        }
        $invoices = Invoice::whereIn("delete_status", $status)->get();
        return view('vendor.voyager.invoices-to-delete.browse', compact('invoices'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        if ($user->hasRole("admin") || $user->hasRole("sales") || $user->hasRole("supervisor")) {
            $userId = $user->id;
            $invoice = Invoice::find($request->id);
            if ($invoice) {
                if ($user->hasRole("sales")) {
                    if ($invoice->sale_rep !== $userId) {
                        return ["status" => false, "message" => "Invoice is not related to Sale Rep"];
                    }
                    $invoice->delete_status = 1;
                } else {
                    $invoice->delete_status = 2;
                }
                $invoice->save();
                return ["status" => true, "message" => "Request Has been generated"];
            }
            return ["status" => false, "message" => "Invoice Not Found"];
        }
        return ["status" => false, "message" => "You are not a Sale person"];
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

