<?php

namespace App\Http\Controllers;

use App\InvoiceDiscount;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\Request;
use App\Verify;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoiceDiscountController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $discounts = InvoiceDiscount::with("createdBy", "approvedBy")->get()->groupBy("status");
        $statuses = [
            "0" => "Pending",
            "1" => "Rejected",
            "2" => "Approved"
        ];
        return view("vendor.voyager.discount-approvals.browse", compact('discounts', 'statuses'));
    }

    public function create()
    {

        return redirect(url("admin/invoice-discounts"));
    }

    public function store(Request $request)
    {
        return redirect(url("admin/invoice-discounts"));
    }

    public function show($id)
    {
        try {
            $invoiceDiscount = InvoiceDiscount::with([
                'invoice', 
                'invoice.customer', 
                'invoice.sale_person_name', 
                'invoice.customer_payment_status_detail',
                'createdBy'
            ])->find($id);

            if (!$invoiceDiscount) {
                return response()->json([
                    "status" => "error",
                    "message" => "Invoice Discount Not Found"
                ]);
            }

            // Get invoice details
            $invoice = $invoiceDiscount->invoice;
            if (!$invoice) {
                return response()->json([
                    "status" => "error",
                    "message" => "Associated Invoice Not Found"
                ]);
            }

            // Calculate totals
            $invoiceTotal = $invoiceDiscount->total ?? 0;
            $discountAmount = $invoiceDiscount->discount_amount ?? 0;
            $totalAfterDiscount = $invoiceDiscount->remaining ?? 0;

            // Calculate payment information
            $amountPaid = $invoice->customer_payment_status_detail->sum('amount') ?? 0;
            $paymentStatus = $invoice->payment_status ?? 0;
            
            // Payment status mapping
            $paymentStatusMap = [
                0 => 'Not Paid',
                1 => 'Partially Paid',
                2 => 'Fully Paid'
            ];
            
            $paymentStatusText = $paymentStatusMap[$paymentStatus] ?? 'Unknown';
            $paymentStatusColors = [
                0 => '#e74c3c',  // Red for Not Paid
                1 => '#f39c12',  // Orange for Partially Paid
                2 => '#27ae60'   // Green for Fully Paid
            ];
            $paymentStatusColor = $paymentStatusColors[$paymentStatus] ?? '#95a5a6';
            
            // Calculate remaining amount based on current invoice total (which may already include discount if approved)
            // If discount is approved, invoice total is already updated, so use invoice total
            // If discount is pending, use total after discount
            $invoiceCurrentTotal = $invoice->total ?? 0;
            if ($invoiceDiscount->status == 2) {
                // Discount is approved, invoice total is already updated
                $remainingAmount = max(0, $invoiceCurrentTotal - $amountPaid);
            } else {
                // Discount is pending, use calculated total after discount
                $remainingAmount = max(0, $totalAfterDiscount - $amountPaid);
            }

            // Build HTML response
            $html = view('vendor.voyager.discount-approvals.discount-details-modal', [
                'invoiceDiscount' => $invoiceDiscount,
                'invoice' => $invoice,
                'invoiceTotal' => $invoiceTotal,
                'discountAmount' => $discountAmount,
                'totalAfterDiscount' => $totalAfterDiscount,
                'amountPaid' => $amountPaid,
                'paymentStatus' => $paymentStatus,
                'paymentStatusText' => $paymentStatusText,
                'paymentStatusColor' => $paymentStatusColor,
                'remainingAmount' => $remainingAmount
            ])->render();

            return response()->json([
                "status" => "success",
                "html" => $html,
                "data" => [
                    "invoice_total" => $invoiceTotal,
                    "discount_amount" => $discountAmount,
                    "total_after_discount" => $totalAfterDiscount,
                    "amount_paid" => $amountPaid,
                    "payment_status" => $paymentStatus,
                    "payment_status_text" => $paymentStatusText,
                    "remaining_amount" => $remainingAmount
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                "status" => "error",
                "message" => "Error: " . $e->getMessage()
            ]);
        }
    }

    public function edit($id)
    {
        //
    }

    public function update(Request $request, $id)
    {
        DB::beginTransaction();
        try {
            $invoiceDiscount = InvoiceDiscount::find($id);
            if (!$invoiceDiscount) {
                return response()->json(["status" => "error", "message" => "Invoice Discount Not Found"]);
            }
            if ($invoiceDiscount->status != 0) {
                return response()->json(["status" => "error", "message" => "This request has already been processed."]);
            }
            $invoiceDiscount->status = $request->input("status");
            $invoiceDiscount->approved_by = Auth::user()->id;

            // Update discount amount if provided (when approving from modal)
            if ($request->has("discount_amount")) {
                $discountAmount = $request->input("discount_amount");
                if ($discountAmount !== null && is_numeric($discountAmount) && $discountAmount >= 0) {
                    $invoiceDiscount->discount_amount = (float) $discountAmount;
                } else {
                    return response()->json(["status" => "error", "message" => "Invalid discount amount provided"]);
                }
            }

            $invoiceDiscount->save();

            $user = User::find($invoiceDiscount->created_by);
            $email = $user->email;
            $message = null;

            $invoice = Invoice::find($invoiceDiscount->invoice_id);
                if (!$invoice) {
                    DB::rollBack();
                    return response()->json(["status" => "error", "message" => "Associated Invoice Not Found"]);
                }
            // If approved, update the invoice total
            if ($invoiceDiscount->status == 2) {
                $subTotal = (float) ($invoice->sub_total ?? 0);
                $tax = (float) ($invoice->tax ?? 0);
                $shipping = (float) ($invoice->shipping ?? 0);
                $discount = (float) ($invoiceDiscount->discount_amount ?? 0);
                $total = ($subTotal + $tax + $shipping) - $discount;

                $invoice->total = $total;
                $invoice->discount_amount = $invoiceDiscount->discount_amount;
                $invoice->save();

                // Update parent invoice if this is a child invoice
                if ($invoice->p_id) {
                    $parentInv = Invoice::find($invoice->p_id);
                    if ($parentInv) {
                        $children = $parentInv->children;
                        if ($children->isNotEmpty()) {
                            $parentInv->sub_total = $children->sum('sub_total');
                            $parentInv->tax = $children->sum('tax');
                            $parentInv->shipping = $children->sum('shipping');
                            $parentInv->discount_amount = $children->sum('discount_amount');
                            $parentInv->total = $children->sum('total');
                            $parentInv->save();
                        }
                    }
                }
                $paymentReceived = $invoice->customer_payment_status_detail->sum('amount');
                if($paymentReceived >= $total){
                    $paymentStatus = 2;
                }else if($paymentReceived > 0){
                    $paymentStatus = 1;
                }else{
                    $paymentStatus = 0;
                }
                $invoice->payment_status = $paymentStatus;
                $invoice->save();
                if ((int) $paymentStatus === 2) {
                    try {
                        app(\App\Services\PaymentChaseService::class)->closeIfPaid($invoice->id);
                    } catch (\Throwable $e) {
                        \Log::error('Payment chase closeIfPaid failed: ' . $e->getMessage());
                    }
                }
                $message = "✅ Discount Approved\nInvoice: *" . $invoice->inv_ref . "*\nApproved By: *" . Auth::user()->name . "*";
            }else{
                $message = "❌ Discount Rejected\nInvoice: *" . $invoice->inv_ref . "*\nRejected By: *" . Auth::user()->name . "*";
            }
            DB::commit();
            if(!empty($message)){
                zohoCliqSendTextMessage($email, $message);
            }
            return response()->json(["status" => "success", "message" => "Invoice Discount Updated Successfully"]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(["status" => "error", "message" => "Error: " . $e->getMessage()]);
        }
    }

    public function getTableData(Request $request)
    {
        try {
            $status = $request->input('status', '0');
            
            // Get discounts filtered by status
            $approvals = InvoiceDiscount::with(['createdBy', 'invoice.sale_person_name', 'invoice.customer'])
                ->where('status', $status)
                ->orderBy('created_at', 'desc')
                ->get();
            
            // Render table view
            $html = view('vendor.voyager.discount-approvals.table', [
                'approvals' => $approvals
            ])->render();
            
            return response()->json([
                'status' => 'success',
                'html' => $html
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Error: ' . $e->getMessage()
            ]);
        }
    }

    public function destroy($id)
    {
        //
    }
}
