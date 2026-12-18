<?php

namespace App\Http\Controllers;

use App\CategoryName;
use App\Customer;
use App\Http\Controllers\Controller;
use App\Models\Customer as ModelsCustomer;
//use App\Models\VendorManagement\Vendor;
use App\Models\FileType;
use App\Models\Invoice;
use App\Models\State;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\User;
use App\Supplier;
use App\Vendor;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class InvoicePaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $customers = ModelsCustomer::all();
        $sales = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents')->where('name', '!=', 'e_com_user');
        })->pluck('name', 'id')->toArray();
        $e_commerce = User::whereHas('roles', function ($q) {
            $q->where('name', 'e_com_user');
        })->pluck('name', 'id')->toArray();

        $usa = User::whereHas('roles', function ($q) {
            $q->where('name', 'usa-sale-agent');
        })->pluck('name', 'id')->toArray();


        $sales = array_diff_key($sales, $e_commerce);
        $sales = array_diff_key($sales, $usa);

        $sales_and_usa = array_replace($sales, $usa);

        $all = array_replace($sales, $e_commerce, $usa);

        $departments = [

            [
                "name" => "All",
                "users" => $all,
                "value" => "all",
            ],
            [
                'name' => 'Sales',
                'users' => $sales,
                'value' => 'sales',
            ],
            [
                'name' => 'E-commerce',
                'users' => $e_commerce,
                'value' => 'e_commerce',
            ],
            [
                "name" => "USA",
                "users" => $usa,
                "value" => "usa",
            ],
            [
                'name' => 'Sales & USA',
                'users' => $sales_and_usa,
                'value' => 'sales_and_usa',
            ],
        ];
        return view('vendor.voyager.invoice-payments.index', compact("departments", "customers"));
    }

    public function store(Request $request)
    {
        try {
            $customer = $request->customer;
            $department = $request->department;
            $user = $request->user;
            $year = $request->year;
            $month = $request->month;
            $dateFilterType = $request->date_filter_type ?? 'created_at'; // Default to created_at
            $userIds = [];
            $userIds = [];
            $ecommerce = User::whereHas('roles', function ($q) {
                $q->where('name', 'e_com_user');
            })->pluck('id')->toArray();
            $usa = User::whereHas('roles', function ($q) {
                $q->where('name', 'usa-sale-agent');
            })->pluck('id')->toArray();
            $usersQuery = User::whereHas('role', function ($q) {
                $q->where('name', 'sales');
            });
            if ($user) {
                $userIds[] = $user;
            } else {
                if ($department == 'sales') {
                    $userIds = (clone $usersQuery)->whereNotIn('id', array_merge($ecommerce, $usa))->pluck('id')->toArray();
                } elseif ($department == 'e_commerce') {
                    $userIds = (clone $usersQuery)->whereIn('id', $ecommerce)->pluck('id')->toArray();
                } elseif ($department == 'usa') {
                    $userIds = (clone $usersQuery)->whereIn('id', $usa)->pluck('id')->toArray();
                } elseif ($department == 'sales_and_usa') {
                    $userIds = (clone $usersQuery)->whereNotIn('id', $ecommerce)->pluck('id')->toArray();
                } else {
                    $userIds = (clone $usersQuery)->pluck('id')->toArray();
                }
            }
            $dateColumnKey = [
                'created_at' => 'psd.created_at',
                'payment_date' => 'psd.payment_date',
                'commision_month' => 'psd.commision_month'
            ];

            // Determine which date column to use for filtering
            $dateColumn = $dateColumnKey[$dateFilterType] ?? 'psd.created_at';

            $payments = DB::table('us_customer_account_payment_status_detail as psd')
                ->join('invoices as inv', 'psd.invoice_id', '=', 'inv.id')
                ->leftJoin('us_customer_order_latests as ucol', 'inv.po_num', '=', 'ucol.id')
                ->leftJoin('customers as cus', 'ucol.customer_id', '=', 'cus.id')
                ->select(
                    'psd.id',
                    'psd.amount',
                    'psd.image',
                    'inv.id as invoice',
                    'inv.po_num',
                    'inv.sale_person',
                    'inv.status',
                    'ucol.ref_order_id',
                    DB::raw("DATE_FORMAT(ucol.job_date, '-%Y-%m') as job_date"),
                    DB::raw("DATE_FORMAT(inv.date, '-%Y-%m') as invoice_date"),
                    'cus.company_name',
                    'psd.created_at',
                    'psd.payment_date'
                )
                ->whereIn('inv.sale_rep', $userIds)
                ->whereNull('psd.deleted_at');
            if ($dateColumn == "psd.commision_month") {
                $tempDate = date("Y-m", strtotime($year . '-' . $month . '-01'));
                // dd($tempDate);
                $payments = $payments->where($dateColumn, $tempDate);
            } else {
                $payments = $payments->whereYear($dateColumn, $year);
                if ($month) {
                    $payments = $payments->whereMonth($dateColumn, $month);
                };
            }
            if ($customer != 'all') {
                $payments = $payments->where('inv.customer_id', $customer);
            }
            $payments = $payments->where('inv.status', 2)
                ->orderBy('psd.id', 'desc')
                ->get();
            if (Auth::user()->id == 43) {
                // $payments = $payments->groupBy("sale_person");
                // $final = [];
                // foreach ($payments as $salePerson => $_payments) { 
                //     $final[$salePerson] = $_payments->sum('amount');
                // }
                // dd($final);
            }
            $html = view('vendor.voyager.invoice-payments.table', compact("payments"))->render();
            $total = number_format($payments->sum('amount'));
            return ["status" => "success", "message" => "Invoice Payments Fetched Successfully", "html" => $html, "total" => $total];
        } catch (\Exception $th) {
            return ["status" => "error", "message" => $th->getMessage()];
        }
    }

    public function updateMonth(Request $request)
    {
        try {
            if (!checkUserRoles("admin")) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'You are not authorized to update payment month'
                ], 403);
            }
            $paymentId = $request->payment_id;
            $month = $request->month; // Format: YYYY-MM

            // Validate inputs
            if (!$paymentId || !$month) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Payment ID and month are required'
                ], 400);
            }


            // Get the payment record
            $payment = UsCustomerAccountPaymentStatusDetail::find($paymentId);



            if (!$payment) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Payment not found'
                ], 404);
            }
            //get day of payment date
            $day = Carbon::parse($payment->payment_date)->format('d');
            $paymentDate = $request->month . "-" . $day . " 00:00:00";
            DB::table('us_customer_account_payment_status_detail')->where('id', $paymentId)->update(['payment_date' => $paymentDate, 'zoho_sync' => 0]);

            // Format the date for display
            $formattedDate = Carbon::parse($paymentDate)->format('F Y');

            return response()->json([
                'status' => 'success',
                'message' => 'Payment month updated successfully',
                'formatted_date' => $formattedDate
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
