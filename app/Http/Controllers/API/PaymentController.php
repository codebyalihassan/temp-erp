<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\InvoicePaymentHead;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function getPayments(Request $request)
    {
        $customerId = $request->customer_id ?? null;
        $repId = $request->rep_id ?? null;
        $date_from = $request->date_from ?? null;
        $date_to = $request->date_to ?? null;

        $testRepIds = [43, 54, 10];
        $testCustomerIds = [1283];

        $customerIds = [];
        if ($customerId) {
            $customerIds = explode(",", $customerId);
            foreach ($testCustomerIds as $testCustomer) {
                if (in_array($testCustomer, $customerIds)) {
                    unset($customerIds[array_search($testCustomer, $customerIds)]);
                }
            }
        }
        $repIds = [];
        if ($repId) {
            $repIds = explode(",", $repId);
            foreach ($testRepIds as $testRep) {
                if (in_array($testRep, $repIds)) {
                    unset($repIds[array_search($testRep, $repIds)]);
                }
            }
        }
        // Same as Ecom Leads Month Paid: invoice_payment_heads only
        // (payment date + payment.sale_rep + total_amount). Not customer.sale_representative.
        $payments = InvoicePaymentHead::with([
            "customer:id,company_name,zoho_ref_id as zoho_id,email,phone_no",
            "users:id,name,zoho_client_id as zoho_id,email",
            "paymentDetails:id,payment_head_id,invoice_id,amount",
            "paymentDetails.invoice:id,date,status",
        ]);
        $payments = $payments->whereNotIn('customer_id', $testCustomerIds);
        if ($customerIds) {
            $payments = $payments->whereIn('customer_id', $customerIds);
        }
        if ($repIds) {
            $payments = $payments->whereIn('sale_rep', $repIds);
        } else {
            $payments = $payments->whereNotIn('sale_rep', $testRepIds);
        }

        // Payment date only (not created_at)
        if ($date_from && $date_to && strtotime($date_to) >= strtotime($date_from)) {
            $payments->whereDate('date', '>=', Carbon::parse($date_from)->toDateString())
                ->whereDate('date', '<=', Carbon::parse($date_to)->toDateString());
        }

        $payments->select("id", "total_amount as amount", "attachment as image", "date as payment_date", "customer_id", "sale_rep");

        $total = (clone $payments)->count();
        if ($request->filled('limit')) {
            $limit = min(500, max(1, (int) $request->input('limit')));
            $skip = max(0, (int) $request->input('skip', 0));
            $payments->orderBy('id')->skip($skip)->limit($limit);
        }

        $payments = $payments->get()->map(function ($payment) {
            // No receipt clock time is stored; use payment_date (same day the funnel uses).
            $payment->received_at = $payment->payment_date
                ? Carbon::parse($payment->payment_date, 'America/Chicago')->startOfDay()->toIso8601String()
                : null;

            return $payment;
        });

        return response()->json(["status" => "success", "count" => $payments->count(), "total" => $total, "sum" => $payments->sum("amount"), "data" => $payments]);
    }



    public function getPaymentsOld(Request $request)
    {
        $customerId = $request->customer_id ?? null;
        $repId = $request->rep_id ?? null;
        $date_from = $request->date_from ?? null;
        $date_to = $request->date_to ?? null;

        $testRepIds = [43, 54, 10];
        $testCustomerIds = [1283];

        $customerIds = [];
        if ($customerId) {
            $customerIds = explode(",", $customerId);
            foreach ($testCustomerIds as $testCustomer) {
                if (in_array($testCustomer, $customerIds)) {
                    unset($customerIds[array_search($testCustomer, $customerIds)]);
                }
            }
        }
        $repIds = [];
        if ($repId) {
            $repIds = explode(",", $repId);
            foreach ($testRepIds as $testRep) {
                if (in_array($testRep, $repIds)) {
                    unset($repIds[array_search($testRep, $repIds)]);
                }
            }
        }
        $payments = UsCustomerAccountPaymentStatusDetail::with([
            "invoice:id,date,customer_id,sale_rep,status",
            "invoice.customer:id,company_name,zoho_ref_id as zoho_id,email,phone_no",
            "invoice.sale_person_name:id,name,zoho_client_id as zoho_id,email"
        ]);
        // ->whereHas("invoice", function ($q) use ($customerIds, $repIds, $testCustomerIds, $testRepIds) {
        //     $q->where("status", 2);
        //     if ($customerIds) {
        //         $q->whereIn("customer_id", $customerIds);
        //     }else{
        //         // $q->whereNotIn("customer_id", $testCustomerIds);
        //     }
        //     if ($repIds) {
        //         $q->whereIn("sale_rep", $repIds);
        //     }else{
        //         // $q->whereNotIn("sale_rep", $testRepIds);
        //     }
        // });
        if ($date_from) {
            // dump("date form");
            $date_from = date("Y-m-d h:i:s", strtotime($date_from));
            $payments->where("payment_date", ">=", $date_from);
        }
        if ($date_to) {
            // dd("date to");
            $date_to = date("Y-m-d h:i:s", strtotime($date_to));
            $payments->where("payment_date", "<=", $date_to);
        }
        $payments = $payments->select("id", "invoice_id", "amount", "image", "payment_date")
            // ->limit(1)
            ->get();

        return response()->json(["status" => "success", "count" => $payments->count(), "sum" => $payments->sum("amount"), "data" => $payments]);
    }
    public function getUsers(Request $request)
    {
        $users = User::withoutGlobalScopes()
            ->whereHas("role", function ($q) {
                $q->where("name", "sales");
            })
            // ->whereNotNull("zoho_client_id")
            ->select("id", "name", "zoho_client_id as zoho_id", "is_active","company_id")
            ->withCount([
                'roles as e_com_user' => function ($q) {
                    $q->where("name", "e_com_user");
                }
            ])
            ->get()->map(function($user){
                if($user->company_id == 2){
                    $user->name = $user->name." (Colorwing)";
                }
                return $user;
            });
        return response()->json(["status" => "success", "count" => $users->count(), "data" => $users]);
    }
}
