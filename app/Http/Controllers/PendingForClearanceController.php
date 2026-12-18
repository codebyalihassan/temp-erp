<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PendingForClearanceController extends Controller
{
    public function index()
    {
        $invoices = Invoice::with('customer_payment_status_detail', 'estimate_detail', 'customer', 'customer_ship_to', 'querymain')
            ->where('inv_type', 'estimate')
            ->where('status', 2)
            ->where('is_clear', 0)
            ->orderByDesc('id')
            ->get();

        $allPdfIds = $invoices->flatMap(function ($invoice) {
            return $invoice->estimate_detail->pluck('pdf_id');
        })->unique()->values();

        $pendingPdfIds = UsCustomerOrder::select('pdf_id')->whereIn('pdf_id', $allPdfIds)
            ->where('new_status', 3)
            ->pluck('pdf_id')
            ->toArray();

        $invoices = $invoices->filter(function ($invoice) use ($pendingPdfIds) {
            $pdfs = count(array_intersect(
                $invoice->estimate_detail->pluck('pdf_id')->toArray(),
                $pendingPdfIds
            ));
            return $pdfs > 0;
        });

        return view('vendor.voyager.pending-for-clearance.browse', compact('invoices'));
    }
}
