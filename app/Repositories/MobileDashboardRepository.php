<?php

namespace App\Repositories;

use App\DashboardToken;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Number;
use Log;
use PhpParser\Node\Expr\Clone_;

class MobileDashboardRepository
{
    protected static $AdminManagersRoles = ['admin', 'supervisor', 'assistant-sales-manager'];

    protected function userFromDashboardToken($token)
    {
        if ($token) {
            $row = DashboardToken::where('token', $token)->first();
            if ($row) {
                return User::find($row->user_id);
            }
            if (!app()->environment('local')) {
                return null;
            }
        } elseif (!app()->environment('local')) {
            return null;
        }

        return User::find(1);
    }

    public function getNoOfQuries($request)
    {

        if (!array_key_exists('month', $request)) {
            $month = (int)date('m');
            $year = date('Y');
        } else {

            $year = date('Y');
            $month = (int)$request['month'];
        }

        $user = $this->userFromDashboardToken(@$request['token']);

        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $us_customer_order_latest = UsCustomerOrderLastest::query();
            //            dd('if',$user,$user->hasRole('admin'),$us_customer_order_latest->get());
        } else {

            $user_id = @$user->id ?? 0;
            $us_customer_order_latest = UsCustomerOrderLastest::where('sale_representative_id', @$user_id);
            //            dd('else',$user,$user->hasRole('admin'),$us_customer_order_latest->get());

        }


        $modal1 = clone $us_customer_order_latest;
        $this_month_count = $modal1->whereYear('created_at', $year)->whereMonth('created_at', $month)->count();

        $modal2 = clone $us_customer_order_latest;

        $isSelectedCurrentMonth = ((int) $month === (int) date('n')) && ((int) $year === (int) date('Y'));
        $compareDay = (int) date('d');

        $currentYear = Carbon::now()->year;
        $currentMonth = Carbon::create($currentYear, $month, 1);

        $lastSixMonths = [];
        $lastSixMonthsSameDay = [];

        for ($i = 0; $i <= 5; $i++) {
            $monthCursor = $currentMonth->copy()->subMonths($i);
            $startOfMonth = $monthCursor->copy()->startOfMonth()->startOfDay();
            $endOfMonth = $monthCursor->copy()->endOfMonth()->endOfDay();
            $day = min($compareDay, $monthCursor->daysInMonth);
            $endSameDay = $monthCursor->copy()->day($day)->endOfDay();

            $fullQuery = clone $modal2;
            $lastSixMonths[(int) $startOfMonth->format('m')] = $fullQuery
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->count();

            if ($isSelectedCurrentMonth) {
                $sameDayQuery = clone $modal2;
                $lastSixMonthsSameDay[(int) $startOfMonth->format('m')] = $sameDayQuery
                    ->whereBetween('created_at', [$startOfMonth, $endSameDay])
                    ->count();
            }
        }

        $last6months = array_reverse($lastSixMonths, true);

        if ($month == 1) {
            $last_month = 12;
        } else {
            $last_month = $month - 1;
        }

        if ($isSelectedCurrentMonth && $lastSixMonthsSameDay) {
            $highestValue = max($lastSixMonthsSameDay);
            $last_month_value = $lastSixMonthsSameDay[$last_month] ?? 0;
        } else {
            $highestValue = max($last6months);
            $last_month_value = $last6months[$last_month] ?? 0;
        }

        $sixmonthpercentageChange = self::getPersontage($this_month_count, $highestValue);
        $lastmonthpercentageChange = self::getPersontage($this_month_count, $last_month_value);


        $result = [
            'month' => (int)$month,
            'month_name' => date('F', strtotime("2000-$month-01")),
            'count' => $this_month_count,
            'last6month' => $last6months,
            'last6highestpersontage' => $sixmonthpercentageChange,
            'lastmonthpersontage' => $lastmonthpercentageChange,
        ];

        return json_encode($result);
    }

    public function getPersontage($a, $b)
    {
        if ($b == 0) {
            return 0;
        }
        return round((($a - $b) / $b) * 100, 2);
    }

    public function getDueInvoices($request)
    {

        if (!array_key_exists('start_date', $request)) {
            $currentMonth = date('m');
            $currentYear = date('Y');
            $startDate = date('Y-m-01', strtotime("$currentYear-$currentMonth-01"));
            $endDate = date('Y-m-t', strtotime("$currentYear-$currentMonth-01"));
        } else {
            $startDate = @$request['start_date'];
            $endDate = @$request['end_date'];
        }

        $user = $this->userFromDashboardToken(@$request['token']);
        $selectedSaleRep = $request['userId'] ?? $request['user_id'] ?? null;
        $isAdmin = isset($user) && $user->hasRole(static::$AdminManagersRoles);

        $baseInvoices = Invoice::whereDate('created_at', '>=', $startDate)->whereDate('created_at', '<=', $endDate);
        if ($selectedSaleRep) {
            $baseInvoices = $baseInvoices->where('sale_rep', $selectedSaleRep);
        } elseif (!$isAdmin) {
            $baseInvoices = $baseInvoices->where('sale_rep', @$user->id ?? 0);
        }

        $invoices = (clone $baseInvoices)->whereNull('delete_status');

        $modal1 = clone $invoices;
        $total_invoices = $modal1->count();
        $modal2 = clone $invoices;
        $total_unpaid = $modal2->doesntHave('customer_payment_status_detail')->count();
        $modal3 = clone $invoices;
        $total_paid = $modal3->whereRaw('total = (SELECT SUM(amount) FROM us_customer_account_payment_status_detail WHERE invoice_id = invoices.id)')->count();
        $modalProd = clone $invoices;
        $production = $modalProd->where(function ($q) {
            $q->whereNotNull('last_production_time')
                ->orWhereHas('estimate_detail.order', function ($qq) {
                    $qq->where('new_status', 3);
                });
        })->count();

        $cancled = (clone $baseInvoices)->whereNotNull('delete_status')->count();
        $over_due = $total_invoices - ($total_unpaid + $total_paid);

        $result = [
            'total' => $total_invoices,
            'paid' => $total_paid,
            'unpaid' => $total_unpaid,
            'over_due' => $over_due,
            'cancled' => $cancled,
            'production' => $production,
        ];

        return json_encode($result);
    }

    public function getQueryInfo($request)
    {


        if (!array_key_exists('month', $request)) {
            $month = date('m');
            $year = date('Y');
        } else {

            $year = date('Y');
            $month = $request['month'];
        }


        //        if (!isset($request->date)) {
        //            $year = date('Y');
        //            $month = date('m');
        //
        //
        //        } else {
        //            $date = \DateTime::createFromFormat('m-d-Y', $request->date);
        //
        //            $year = $date->format('Y');
        //            $month = $date->format('m');
        //
        //        }
        $user = $this->userFromDashboardToken(@$request['token']);
        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $quries = UsCustomerOrderLastest::whereYear('created_at', $year)->whereMonth('created_at', $month);
            //
        } else {
            $user_id = @$user->id ?? 0;
            $quries = UsCustomerOrderLastest::whereYear('created_at', $year)->whereMonth('created_at', $month)->where('sale_representative_id', $user_id);
        }


        $modal1 = clone $quries;
        $this_month_count = $modal1->count();
        $modal2 = clone $quries;
        $pending_price = $modal2->where('status_order', 1)->count();
        $modal7 = clone $quries;
        $pending_manager = $modal7->where('status_order', 2)->count();
        $modal8 = clone $quries;
        $pending_ceo = $modal8->where('status_order', 3)->count();
        $inprocess = $pending_price + $pending_manager + $pending_ceo;
        $modal3 = clone $quries;
        $quote_created = $modal3->where('status_order', 4)->count();
        $modal6 = clone $quries;
        $estimate_created = $modal6->where('status_order', 5)->count();
        $modal4 = clone $quries;
        $cancled = $modal4->where('status_order', 6)->count();
        $modal5 = clone $quries;
        $created = $modal5->where('status_order', 0)->count();
        $result = [
            'all' => $this_month_count,
            'process' => $inprocess,
            'pending_price' => $pending_price,
            'pending_manager' => $pending_manager,
            'pending_ceo' => $pending_ceo,
            'cancel' => $cancled,
            'created' => $created,
            'pending' => $created,
            'quote_created' => $quote_created,
            'estimate_created' => $estimate_created,
        ];

        return json_encode($result);
    }

    public function getInvoiceAnalysis($request)
    {

        if (!array_key_exists('year', $request)) {
            $currentYear = date('Y');
        } else {
            $currentYear = @$request['year'];
        }


        //        if (!isset($request->year)) {
        //            $currentYear = date('Y');
        //        } else {
        //            $currentYear = @$request->year;
        //
        //        }


        $results = [];

        $token = $request['token'] ?? null;
        $user_id = DashboardToken::where('token', $token)->first();
        if(!$user_id){
            $user_id=1;
        }else{
            $user_id=$user_id->user_id;
        }
        $user=User::find($user_id);
        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $apply_check = false;
        } else {
            $apply_check = true;
        }
        $eligibleInvoices = DB::table('invoices as i')
            ->select('i.id', 'i.total', 'i.created_at', 'i.sale_rep')
            ->whereYear('i.created_at', $currentYear)
            ->whereNull('i.delete_status')
            ->where(function ($q) {
                $q->where('i.po_num', 'manual')
                    ->orWhereExists(function ($sub) {
                        $sub->select(DB::raw(1))
                            ->from('invoice_details as d')
                            ->join('us_customer_order as o', 'o.invoice_detail_id', '=', 'd.id')
                            ->whereColumn('d.invoice_id', 'i.id')
                            ->where('o.new_status', 3);
                    });
            });

        if ($apply_check && $user) {
            $eligibleInvoices->where('i.sale_rep', $user->id);
        }

        $results = DB::query()
            ->fromSub($eligibleInvoices, 'inv')
            ->select(
                DB::raw('MONTH(created_at) AS month'),
                DB::raw('SUM(total) AS total')
            )
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->get()
            ->map(fn ($item) => (array) $item)
            ->toArray();

        $results2 = DB::query()
            ->fromSub(clone $eligibleInvoices, 'inv')
            ->join('users', 'inv.sale_rep', '=', 'users.id')
            ->select(
                DB::raw('MONTH(inv.created_at) AS month'),
                DB::raw('SUM(inv.total) AS total'),
                'users.name as sale_person'
            )
            ->groupBy(DB::raw('MONTH(inv.created_at)'), 'users.name')
            ->get()
            ->map(fn ($item) => (array) $item)
            ->toArray();
// Access example:
// echo $results[0]['month'];
// echo $results[0]['total'];

// --- 2. Monthly total per sales person ---


// Access example:
// echo $results2[0]['month'];
// echo $results2[0]['sale_person'];
// echo $results2[0]['total'];


        //dd($results2);
        for ($i = 1; $i <= 12; $i++) {
            $monthName = date('M', mktime(0, 0, 0, $i, 1));
            $months[$monthName] = 0;
        }

        foreach ($results as $result) {
            $month = date('M', mktime(0, 0, 0, $result['month'], 1));
            $months[$month] = $result['total'];
        }

        // Initialize $months2 as an array of arrays
        $months2 = array();
        for ($i = 1; $i <= 12; $i++) {
            $monthName = date('M', mktime(0, 0, 0, $i, 1));
            $months2[$monthName] = array(); // Initialize as an array
        }

        foreach ($results2 as $result) {
            $month = date('M', mktime(0, 0, 0, $result['month'], 1));
            // Ensure the array for the month exists
            if (!isset($months2[$month])) {
                $months2[$month] = array();
            }
            // Assign the sales data
            $months2[$month][$result['sale_person']] = $result['total'];
        }

        $salerep_name = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->pluck('color', 'name')->toArray();
        $parameter = [];
        $parameter['rep_name'] = $salerep_name;
        $parameter['old'] = $months;
        $parameter['new'] = $months2;


        return json_encode($parameter);
    }


    public function getSaleAnalysis($request)
    {

        if (!array_key_exists('year', $request)) {
            $currentYear = date('Y');
        } else {
            $currentYear = @$request['year'];
        }


        //        if (!isset($request->year)) {
        //            $currentYear = date('Y');
        //        } else {
        //            $currentYear = @$request->year;
        //
        //        }


        $results = [];
        $users = DB::table('users')->pluck('name', 'id')->toArray();
        $user = $this->userFromDashboardToken(@$request['token']);
        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $apply_check = false;
        } else {
            $apply_check = true;
        }
        $allMonths = array('', 'Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec');


        $payments = DB::table('invoice_payment_heads')
        ->select(
            'total_amount',
            DB::raw('MONTH(STR_TO_DATE(CONCAT(commision_month, "-01"), "%Y-%m-%d")) AS month'),
            'invoice_payment_heads.sale_rep AS user_id'
        )
        ->whereNull('invoice_payment_heads.deleted_at')
        ->whereYear(
            DB::raw('STR_TO_DATE(CONCAT(commision_month, "-01"), "%Y-%m-%d")'),
            $currentYear
        );

            
        // $payments = DB::table('invoice_payment_heads')
        // ->select(
        //     'total_amount',
        //     DB::raw('MONTH(date) AS month'),
        //     'invoice_payment_heads.sale_rep AS user_id'
        // )
        // ->whereNull('invoice_payment_heads.deleted_at')
        // ->whereYear('date', $currentYear);


        if ($apply_check) {
            $user_id = @$user->id ?? 0;
            $payments = $payments->where('invoice_payment_heads.sale_rep', $user_id);
        }
        $paymentsByMonth = $payments->get()->groupBy('month');

        $new = [];
        foreach ($allMonths as $key => $monthName) {
            if ($monthName != '') {
                $payments = @$paymentsByMonth[$key];
                if ($payments) {
                    $paymentsByUser = $payments->groupBy("user_id");
                    foreach ($paymentsByUser as $user_id => $payments) {
                        $userName = $users[$user_id];
                        $new[$monthName][$userName] = $payments->sum('total_amount');
                    }
                } else {
                    $new[$monthName] = [];
                }
            }
        }


        // Forecast: last 3 months unpaid/partial production invoices (remaining), shown on current month
        $forecast = [];
        foreach ($allMonths as $key => $monthName) {
            if ($monthName != '') {
                $forecast[$monthName] = 0;
            }
        }

        if ((int) $currentYear === (int) date('Y')) {
            $currentMonthNum = (int) date('m');
            $currentMonthName = $allMonths[$currentMonthNum];
            $testing = [528, 814, 527, 531, 465, 466, 1283, 1509, 519, 523, 1229, 287];
            $forecastStartDate = date('Y-m-01', strtotime('-2 months'));

            $forecastQuery = Invoice::query()
                ->whereDate('created_at', '>=', $forecastStartDate)
                ->where('status', 2)
                ->where('total', '>', 0)
                ->whereNotIn('customer_id', $testing)
                ->where(function ($q) {
                    $q->whereNull('po_num')->orWhere('po_num', '!=', 'merge');
                })
                ->where(function ($q) {
                    $q->whereNull('payment_status')->orWhere('payment_status', '!=', 2);
                })
                ->where(function ($q) {
                    $q->whereNull('delete_status')->orWhere('delete_status', 0);
                })
                ->whereHas('invoiceDetail.order', function ($order) {
                    $order->where('new_status', 3);
                });

            if ($apply_check) {
                $forecastQuery->where('sale_rep', @$user->id ?? 0);
            }

            $forecast[$currentMonthName] = (float) $forecastQuery
                ->withSum('customer_payment_status_detail', 'amount')
                ->get()
                ->sum(function ($invoice) {
                    $paid = (float) ($invoice->customer_payment_status_detail_sum_amount ?? 0);
                    $remain = (float) $invoice->total - $paid - (float) ($invoice->discount_amount ?? 0);

                    return $remain > 0.009 ? $remain : 0;
                });
        }

        $salerep_name = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->pluck('color', 'name')->toArray();
        $parameter = [];
        $parameter['rep_name'] = $salerep_name;
        $parameter['new'] = $new;
        $parameter['forecast'] = $forecast;

        return json_encode($parameter);
    }

    public function getOverDueClient($request)
    {
        $user = $this->userFromDashboardToken(@$request['token']);
        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $apply_check = false;
        } else {
            $apply_check = true;
        }

        $testing = [528, 814, 527, 531, 465, 466, 1283, 1509, 519, 523, 1229, 287];

        $invoices = Invoice::query()
            ->where('status', 2)
            ->where('total', '>', 0)
            ->whereNotIn('customer_id', $testing)
            ->where(function ($q) {
                $q->whereNull('po_num')->orWhere('po_num', '!=', 'merge');
            })
            ->where(function ($q) {
                $q->whereNull('payment_status')->orWhere('payment_status', '!=', 2);
            })
            ->where(function ($q) {
                $q->whereNull('delete_status')->orWhere('delete_status', 0);
            })
            ->whereHas('invoiceDetail.order', function ($order) {
                $order->where('new_status', 3);
            });

        if ($apply_check) {
            $invoices->where('sale_rep', @$user->id ?? 0);
        }

        $invoices = $invoices
            ->with('customer:id,company_name')
            ->withSum('customer_payment_status_detail', 'amount')
            ->withMax('customer_payment_status_detail', 'created_at')
            ->get()
            ->map(function ($invoice) {
                $paid = (float) ($invoice->customer_payment_status_detail_sum_amount ?? 0);
                $remain = (float) $invoice->total - $paid - (float) ($invoice->discount_amount ?? 0);
                $invoice->paid_amount = $paid;
                $invoice->remain_amount = $remain;
                $invoice->last_payment_date = $invoice->customer_payment_status_detail_max_created_at ?? null;

                return $invoice;
            })
            ->filter(function ($invoice) {
                return $invoice->remain_amount > 0.009;
            });

        $sortedObjects = $invoices
            ->groupBy('customer_id')
            ->map(function ($rows, $customerId) {
                $total = (int) round($rows->sum('total'));
                $paid = (int) round($rows->sum('paid_amount'));
                $remain = (int) round($rows->sum('remain_amount'));
                $lastPayment = $rows->max('last_payment_date');

                return (object) [
                    'customer_id' => (int) $customerId,
                    'total_amount' => $total,
                    'total_amount_paid' => $paid,
                    'total_amount_remain' => $remain,
                    'date' => $lastPayment ? date('Y-m-d', strtotime($lastPayment)) : null,
                    'customer_name' => $rows->first()->customer->company_name ?? null,
                ];
            })
            ->sortByDesc('total_amount_remain')
            ->values()
            ->all();

        return json_encode($sortedObjects);
    }

    public function getOrderForm($request)
    {
        if (!array_key_exists('status_order', $request)) {
            $status_order = [2, 3];
        } else {
            $status_order = @$request['status_order'];
        }

        $order_forms = DB::table('us_customer_order_latests')
            ->select(
                'us_customer_order_latests.id as id',
                'us_customer_order_latests.id as id',
                'customers.company_name as company_name',
                'users.name as managed_by',
                'us_customer_order_latests.status_order as status_old',
                DB::raw("CASE
                        WHEN us_customer_order_latests.status_order = 0 THEN 'Created'
                        WHEN us_customer_order_latests.status_order = 1 THEN 'Pending Die-line'
                        WHEN us_customer_order_latests.status_order = 2 THEN 'Pending Supervisor'
                        WHEN us_customer_order_latests.status_order = 3 THEN 'Pending Supervisor'
                        WHEN us_customer_order_latests.status_order = 4 THEN 'Quote Created'
                        WHEN us_customer_order_latests.status_order = 5 THEN 'Estimate Created'
                        WHEN us_customer_order_latests.status_order = 6 THEN 'Cancled'

                        ELSE 'unknown'
                    END AS status"),
                DB::raw("DATE_FORMAT(us_customer_order_latests.created_at, '%Y-%m-%d') as created_at_formatted"),
                DB::raw("CONCAT(LPAD(us_customer_order_latests.ref_order_id, 4, '0'), '-', DATE_FORMAT(us_customer_order_latests.job_date, '%Y-%m')) as formatted_job_date"),
                DB::raw("COUNT(us_customer_order_latest_details.id) as details_count")
            )
            ->selectRaw("GROUP_CONCAT(us_customer_order_latest_details.job_name SEPARATOR ', ') as job_names")
            ->join('us_customer_order_latest_details', 'us_customer_order_latest_details.us_customer_order_id', 'us_customer_order_latests.id')
            ->join('users', 'users.id', 'us_customer_order_latests.sale_representative_id')
            ->join('customers', 'customers.id', 'us_customer_order_latests.customer_id')
            ->groupBy(
                'us_customer_order_latests.id',
                'customers.company_name',
                'users.name',
                'us_customer_order_latests.created_at',
                'us_customer_order_latests.status_order',
                'us_customer_order_latests.ref_order_id',
                'us_customer_order_latests.job_date'

            )
            ->orderBy('created_at_formatted', 'desc');

        if (is_array($status_order)) {
            $order_forms->whereIn('status_order', $status_order);
        } else {
            $order_forms->where('status_order', $status_order);
        }
        $order_forms = $order_forms->limit(20)->get();
        return json_encode($order_forms);
    }

    public function getAllOrderForm($request)
    {

        $status_order = $request['status_order'] ?? 2;
        $start_date = $request['start_date'];
        $end_date = $request['end_date'];

        $user = $this->userFromDashboardToken(@$request['token']);

        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $user_filter = false;
        } else {
            $user_filter = true;
        }
        $user_id = @$user->id ?? 0;


        $res = [];


        $order_forms = DB::table('us_customer_order_latests')
            ->whereBetween('us_customer_order_latests.created_at', [$start_date, $end_date])
            ->select(
                'us_customer_order_latests.id as id',
                'customers.company_name as company_name',
                'users.name as managed_by',
                'us_customer_order_latests.status_order as status_old',
                DB::raw("CASE
                WHEN us_customer_order_latests.status_order = 0 THEN 'Created'
                WHEN us_customer_order_latests.status_order = 1 THEN 'Pending Die-line'
                WHEN us_customer_order_latests.status_order = 2 THEN 'Pending Supervisor'
                WHEN us_customer_order_latests.status_order = 3 THEN 'Pending Supervisor'
                WHEN us_customer_order_latests.status_order = 4 THEN 'Quote Created'
                WHEN us_customer_order_latests.status_order = 5 THEN 'Estimate Created'
                WHEN us_customer_order_latests.status_order = 6 THEN 'Cancelled'
                ELSE 'unknown'
            END AS status"),
                DB::raw("DATE_FORMAT(us_customer_order_latests.created_at, '%Y-%m-%d') as created_at_formatted"),
                DB::raw("CONCAT(LPAD(us_customer_order_latests.ref_order_id, 4, '0'), '-', DATE_FORMAT(us_customer_order_latests.job_date, '%Y-%m')) as formatted_job_date"),
                DB::raw("COUNT(us_customer_order_latest_details.id) as details_count")
            )
            ->selectRaw("GROUP_CONCAT(us_customer_order_latest_details.job_name SEPARATOR ', ') as job_names")
            ->join('us_customer_order_latest_details', 'us_customer_order_latest_details.us_customer_order_id', 'us_customer_order_latests.id')
            ->join('users', 'users.id', 'us_customer_order_latests.sale_representative_id')
            ->join('customers', 'customers.id', 'us_customer_order_latests.customer_id')
            ->groupBy(
                'us_customer_order_latests.id',
                'customers.company_name',
                'users.name',
                'us_customer_order_latests.created_at',
                'us_customer_order_latests.status_order',
                'us_customer_order_latests.ref_order_id',
                'us_customer_order_latests.job_date'
            )

            //            ->where('us_customer_order_latests.status_order', $status_order)
            ->orderBy('created_at_formatted', 'desc');
        if ($user_filter) {
            $order_forms = $order_forms->where('us_customer_order_latests.sale_representative_id', $user_id);
        }
        if ($status_order == 2 || $status_order == 3) {
            $order_forms = $order_forms->whereIn('us_customer_order_latests.status_order', [2, 3])->get();
        } elseif ($status_order == 'all') {
            //        dd($order_forms->get());

            $order_forms = $order_forms->get();
        } else {
            $order_forms = $order_forms->where('us_customer_order_latests.status_order', $status_order)->get();
        }


        //        dd($order_forms);

        $us_order_cus_count = UsCustomerOrderLastest::whereBetween('created_at', [$start_date, $end_date]);
        $all = clone $us_order_cus_count;
        $all_count = $all->count();

        $status_count = clone $us_order_cus_count;
        $status_count_seprate = $status_count->select('status_order', \DB::raw('count(*) as count'))
            ->groupBy('status_order')
            ->get();


        $res['order_forms'] = $order_forms;
        $res['total_count'] = $all_count;
        $res['each_status_count'] = $status_count_seprate;

        return json_encode($res);
    }

    public function searchOrderForm($request)
    {
        //        $search = $request['search'];
        if (isset($request['month'])) {
            $month = $request['month'];
        } else {
            $month = date('m');
        }
        $user = $this->userFromDashboardToken(@$request['token']);

        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $user_filter = false;
        } else {
            $user_filter = true;
        }
        $user_id = @$user->id ?? 0;


        $year = date('Y');

        $order_forms = DB::table('us_customer_order_latests')
            ->select(
                'us_customer_order_latests.id as id',
                'customers.company_name as company_name',
                'users.name as managed_by',
                'us_customer_order_latests.status_order as status_old',
                DB::raw("CASE
                WHEN us_customer_order_latests.status_order = 0 THEN 'Created'
                WHEN us_customer_order_latests.status_order = 1 THEN 'Pending Die-line'
                WHEN us_customer_order_latests.status_order = 2 THEN 'Pending Supervisor'
                WHEN us_customer_order_latests.status_order = 3 THEN 'Pending Supervisor'
                WHEN us_customer_order_latests.status_order = 4 THEN 'Quote Created'
                WHEN us_customer_order_latests.status_order = 5 THEN 'Estimate Created'
                WHEN us_customer_order_latests.status_order = 6 THEN 'Cancelled'
                ELSE 'unknown'
            END AS status"),
                DB::raw("DATE_FORMAT(us_customer_order_latests.created_at, '%Y-%m-%d') as created_at_formatted"),
                DB::raw("DATE_FORMAT(us_customer_order_latests.job_date, '%Y-%m-%d') as formatted_job_date"),
                //                DB::raw("CONCAT(LPAD(us_customer_order_latests.ref_order_id, 4, '0'), '-', DATE_FORMAT(us_customer_order_latests.job_date, '%Y-%m')) as formatted_job_date"),
                DB::raw("COUNT(us_customer_order_latest_details.id) as details_count")
            )
            ->selectRaw("GROUP_CONCAT(us_customer_order_latest_details.job_name SEPARATOR ', ') as job_names")
            ->join('us_customer_order_latest_details', 'us_customer_order_latest_details.us_customer_order_id', 'us_customer_order_latests.id')
            ->join('users', 'users.id', 'us_customer_order_latests.sale_representative_id')
            ->join('customers', 'customers.id', 'us_customer_order_latests.customer_id')
            ->whereIn('us_customer_order_latests.status_order', [2, 3])
            ->whereMonth('us_customer_order_latests.created_at', $month)
            ->whereYear('us_customer_order_latests.created_at', $year);
        if ($user_filter) {
            $order_forms = $order_forms->where('us_customer_order_latests.sale_representative_id', $user_id);
        }

        //            ->where(function ($query) use ($search) {
        //                $query->where('us_customer_order_latests.id', 'LIKE', '%' . $search . '%')
        //                    ->orWhere('company_name', 'LIKE', '%' . $search . '%')
        //                    ->orWhere('users.name', 'LIKE', '%' . $search . '%')
        //                    ->orWhere('job_date', 'LIKE', '%' . $search . '%');
        //            })
        $order_forms = $order_forms->groupBy(
                'us_customer_order_latests.id',
                'customers.company_name',
                'users.name',
                'us_customer_order_latests.created_at',
                'us_customer_order_latests.status_order',
                'us_customer_order_latests.ref_order_id',
                'us_customer_order_latests.job_date'
            )
            ->orderBy('created_at_formatted', 'desc')
            ->get();

        return json_encode($order_forms);
    }


    public function createUpdateRecord($type, $data, $request = null)
    {
        $ran_userid = 0; // admin/shared cache by default (cron + missing token)

        $token = is_array($request) ? ($request['token'] ?? null) : null;
        if ($token) {
            $tokenRow = DashboardToken::where('token', $token)->first();
            $user_id = $tokenRow ? $tokenRow->user_id : 1;
            $user = User::find($user_id);
            if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
                $ran_userid = 0;
            } elseif (isset($user)) {
                $ran_userid = (int) $user->id;
            }
        }

        $dashboardData = DB::table('dashboard_data')
            ->where('report_type', $type)
            ->where('user_id', $ran_userid)
            ->first();

        if ($dashboardData) {
            DB::table('dashboard_data')
                ->where('id', $dashboardData->id)
                ->update([
                    'data' => $data,
                    'user_id' => $ran_userid,
                    'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
                ]);
        } else {
            DB::table('dashboard_data')->insert([
                'data' => $data,
                'user_id' => $ran_userid,
                'report_type' => $type,
                'created_at' => DB::raw('CURRENT_TIMESTAMP'),
                'updated_at' => DB::raw('CURRENT_TIMESTAMP'),
            ]);
        }
    }


    public function getBestAgents($request)
    {

        $user = $this->userFromDashboardToken(@$request['token']);
        if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
            $user_filter = false;
        } else {
            $user_filter = true;
        }


        $currentDate = date('Y-m-d H:i:s');
        $timestamp = strtotime($currentDate);


        if (!array_key_exists('month', $request)) {
            $month = date('m');
            $year = date('Y');
        } else {

            $year = date('Y');
            $month = $request['month'];
        }


        $lastmonth = date('m', strtotime('-1 month', $timestamp));
        $lastYear = date('Y', strtotime('-1 month', $timestamp));


        $percentageByAgent = [];


        //        $currentmonthinvoices = DB::table('invoices')
        //            ->select(
        //                'users.name as sale_person',
        //                'users.id as sale_person_id',
        //                'users.email as sale_person_email',
        //                DB::raw('SUM(us_customer_account_payment_status_detail.amount) as total_amount')
        //            )
        //            ->join('us_customer_account_payment_status_detail', 'invoices.id', '=', 'us_customer_account_payment_status_detail.invoice_id')
        //            ->join('us_customer_order_latests', 'invoices.po_num', '=', 'us_customer_order_latests.id')
        //            ->join('users', 'us_customer_order_latests.sale_representative_id', '=', 'users.id')
        //            ->whereMonth('invoices.created_at', $month)
        //            ->distinct()
        //            ->whereYear('invoices.created_at', $year)
        //            ->where('invoices.status', 2)
        //            ->groupBy('users.name', 'users.email','users.id')
        //            ->get();
        $currentmonthinvoicesdetail = DB::table('us_customer_account_payment_status_detail')
            ->select(
                'users.name as sale_person',
                'users.id as  sale_person_id',
                'users.email as sale_person_email',
                DB::raw('SUM(us_customer_account_payment_status_detail.amount) as total_amount')
            )
            ->join('invoices', 'invoices.id', '=', 'us_customer_account_payment_status_detail.invoice_id')
            ->join('customers', 'customers.id', 'invoices.customer_id')
            ->join('users', 'users.id', 'invoices.sale_rep')
            ->where('customers.sale_representative', '!=', '19') //except sir haroon
            ->whereMonth('us_customer_account_payment_status_detail.created_at', $month)
            ->whereYear('us_customer_account_payment_status_detail.created_at', $year)
            ->groupBy('users.name', 'users.email', 'users.id')
            ->orderBy('total_amount', 'desc');
        if ($user_filter) {
            $user_id = @$user->id ?? 0;
            $currentmonthinvoicesdetail = $currentmonthinvoicesdetail->where('invoices.sale_rep', $user_id);
        }
        $currentmonthinvoicesdetail = $currentmonthinvoicesdetail->get();

        //
        //        $lastmonthinvoices = DB::table('invoices')
        //            ->select(
        //                'users.name as sale_person',
        //                'users.id as sale_person_id',
        //                'users.email as sale_person_email',
        //                DB::raw('SUM(us_customer_account_payment_status_detail.amount) as total_amount')
        //            )
        //            ->join('us_customer_account_payment_status_detail', 'invoices.id', '=', 'us_customer_account_payment_status_detail.invoice_id')
        //            ->join('us_customer_order_latests', 'invoices.po_num', '=', 'us_customer_order_latests.id')
        //            ->join('users', 'us_customer_order_latests.sale_representative_id', '=', 'users.id')
        //            ->distinct()
        //            ->whereMonth('invoices.created_at', $lastmonth)
        //            ->whereYear('invoices.created_at', $lastYear)
        //            ->where('invoices.status', 2)
        //            ->groupBy('users.name', 'users.email','users.id')
        //            ->get();
        $lastmonthinvoicesdetail = DB::table('us_customer_account_payment_status_detail')
            ->select(
                'users.name as sale_person',
                'users.id as  sale_person_id',
                'users.email as sale_person_email',
                DB::raw('SUM(us_customer_account_payment_status_detail.amount) as total_amount')
            )
            ->join('invoices', 'invoices.id', '=', 'us_customer_account_payment_status_detail.invoice_id')
            ->join('customers', 'customers.id', 'invoices.customer_id')
            ->join('users', 'users.id', 'invoices.sale_rep')
            ->where('customers.sale_representative', '!=', '19') //except sir haroon
            ->whereMonth('us_customer_account_payment_status_detail.created_at', $lastmonth)
            ->whereYear('us_customer_account_payment_status_detail.created_at', $lastYear)
            ->groupBy('users.name', 'users.email', 'users.id')
            ->orderBy('total_amount', 'desc');
        if ($user_filter) {

            $user_id = @$user->id ?? 0;
            $lastmonthinvoicesdetail = $lastmonthinvoicesdetail->where('invoices.sale_rep', $user_id);
        }
        $lastmonthinvoicesdetail = $lastmonthinvoicesdetail->get();


        foreach ($currentmonthinvoicesdetail as $currentMonthOrder) {


            $agentId = $currentMonthOrder->sale_person_id;
            $currentCount = $currentMonthOrder->total_amount;


            $previousCount = $lastmonthinvoicesdetail
                ->where('sale_person_id', $agentId)
                ->pluck('total_amount')
                ->first() ?? 0;


            $percentage = ($previousCount != 0) ? (($currentCount - $previousCount) / $previousCount) * 100 : 100;

            $agentUser = User::select('id', 'name', 'email', 'avatar')
                ->where('id', $currentMonthOrder->sale_person_id)
                ->first();

            if (!$agentUser) {
                continue;
            }

            $percentageByAgent[] = [
                'id' => $agentUser->id,
                'name' => $agentUser->name,
                'email' => $agentUser->email,
                'avatar' => 'https://erp.print247.us/storage/' . $agentUser->avatar,
                'count' => $currentMonthOrder->total_amount,
                'persontage' => round($percentage, 2),
            ];
        }
        //dd($percentageByAgent);
        //        $percentageByAgent = collect($percentageByAgent)->sortByDesc('count')->values()->all();
        //dd($percentageByAgent);
        return json_encode($percentageByAgent);


        $currentMonthOrders = DB::table('us_customer_order_latests')
            ->select('sale_representative_id', DB::raw('COUNT(*) as order_count'))
            ->whereMonth('created_at', $month)
            ->groupBy('sale_representative_id')
            ->get();

        $previousMonthOrders = DB::table('us_customer_order_latests')
            ->select('sale_representative_id', DB::raw('COUNT(*) as order_count'))
            ->whereMonth('created_at', $lastmonth)
            ->groupBy('sale_representative_id')
            ->orderBy('order_count')
            ->get();

        foreach ($currentMonthOrders as $currentMonthOrder) {

            $agentId = $currentMonthOrder->sale_representative_id;
            $currentCount = $currentMonthOrder->order_count;


            $previousCount = $previousMonthOrders
                ->where('sale_representative_id', $agentId)
                ->pluck('order_count')
                ->first() ?? 0;


            $percentage = ($previousCount != 0) ? (($currentCount - $previousCount) / $previousCount) * 100 : 100;
            $user = User::select('id', 'name', 'email', 'avatar')->where('id', $currentMonthOrder->sale_representative_id)->first();

            $percentageByAgent[] = ['id' => $user->id, 'name' => @$user->name, 'email' => @$user->email, 'avatar' => 'https://erp.print247.us/storage/' . @$user->avatar, 'count' => $currentMonthOrder->order_count, 'persontage' => round($percentage, 2)];
        }

        return json_encode($percentageByAgent);
    }

    public function getActiveAgents($request)
    {
        $date = date('Y-m-d', strtotime('-5 hours'));

        $url = 'https://erp.biotecherp.work/api/get_attendance?date=' . $date;
        $response = Http::get($url);
        //        dd($response);


        if ($response->failed()) {
            echo "Error: Failed to retrieve the response.";
        } else {

            $user = $this->userFromDashboardToken(@$request['token']);
            if (isset($user) && $user->hasRole(static::$AdminManagersRoles)) {
                $user_filter = false;
            } else {
                $user_filter = true;
            }

            //            dd($user);

            $responseData = json_decode($response->body())->biotime_employee;
            $users = User::whereHas('roles', function ($q) {})->select('id', 'name', 'avatar', 'biotech_employee_id');
            if ($user_filter) {
                $user_id = @$user->id ?? 0;
                $users = $users->where('id', $user_id);
            }
            $users = $users->get();


            foreach ($responseData as $key => $value) {
                //dd($value);
                $user_clone = clone $users;
                $user = $user_clone->where('biotech_employee_id', @$value->id)->first();
                $user['time_in'] = @$value->attendance[0]->punch_time ?? null;
                $user['active'] = @$value->active;
            }
        }


        return json_encode($users);
    }
}
