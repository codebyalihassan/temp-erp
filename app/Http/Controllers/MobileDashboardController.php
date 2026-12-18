<?php

namespace App\Http\Controllers;

use App\DashboardToken;
use App\Models\Customer;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrderImg;
use App\Models\UsCustomerOrderLastest;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Repositories\MobileDashboardRepository;
use App\Traits\CalculateTimeDuration;
use App\Traits\order;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MobileDashboardController extends Controller
{
    use order;
    use Whatsapp;
    use CalculateTimeDuration;

    public function __construct(MobileDashboardRepository $mobileDashboardRepository)
    {
        $this->mobile_repo = $mobileDashboardRepository;
    }

    public function getNoOfQuery(Request $request)
    {
        $current_record = @$request->current_record;

        if ($current_record == 1) {
            $data = $this->mobile_repo->getNoOfQuries($request->all());
            $this->mobile_repo->createUpdateRecord('noofqury', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'noofqury')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getNoOfQuries($request->all());
            $this->mobile_repo->createUpdateRecord('noofqury', $data, $request->all());
        }
        $object = json_decode($result->data, true);
        $object['updated_at'] = $result->updated_at;
        $newData = json_encode($object);
        return $newData;

    }

    public function dueInvoice(Request $request)
    {
        $current_record = @$request->current_record;

        if ($current_record == 1) {
            $data = $this->mobile_repo->getDueInvoices($request->all());
            $this->mobile_repo->createUpdateRecord('dueinvoice', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $data = DB::table('dashboard_data')->where('report_type', 'dueinvoice')->where('user_id', $user_id)->first();
        if (isset($data)) {

            $result = DB::table('dashboard_data')->where('report_type', 'dueinvoice')->where('user_id', $user_id)->first();
            $object = json_decode($result->data, true);
            $object['updated_at'] = $result->updated_at;
            $newData = json_encode($object);
            return $newData;


        } else {
            $data = $this->mobile_repo->getDueInvoices($request->all());
            $this->mobile_repo->createUpdateRecord('dueinvoice', $data, $request->all());
        }

    }

    public function queryInfo(Request $request)
    {
        $current_record = @$request->current_record;
        if ($current_record == 1) {
            $data = $this->mobile_repo->getQueryInfo($request->all());
            $this->mobile_repo->createUpdateRecord('queryinfo', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'queryinfo')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getQueryInfo($request->all());
            $this->mobile_repo->createUpdateRecord('queryinfo', $data, $request->all());
        }
        $object = json_decode($result->data, true);
        $object['updated_at'] = $result->updated_at;
        $newData = json_encode($object);
        return $newData;

    }


    public function InvoiceAnalysis(Request $request)
    {
        $current_record = @$request->current_record;
        if ($current_record == 1) {
            $data = $this->mobile_repo->getInvoiceAnalysis($request->all());
            $this->mobile_repo->createUpdateRecord('saleanalysis', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'saleanalysis')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getInvoiceAnalysis($request->all());
            $this->mobile_repo->createUpdateRecord('saleanalysis', $data, $request->all());
            $result = DB::table('dashboard_data')->where('report_type', 'saleanalysis')->where('user_id', $user_id)->first();
        }
        if (!$result) {
            return json_encode(['old' => new \stdClass(), 'new' => new \stdClass(), 'updated_at' => null]);
        }
        $object = json_decode($result->data, true);
        $object['updated_at'] = $result->updated_at;
        $newData = json_encode($object);
        return $newData;

    }

    public function saleAnalysis(Request $request)
    {
        $current_record = @$request->current_record;
        if ($current_record == 1) {
            $data = $this->mobile_repo->getSaleAnalysis($request->all());
            $this->mobile_repo->createUpdateRecord('receivedpayment', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'receivedpayment')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getSaleAnalysis($request->all());
            $this->mobile_repo->createUpdateRecord('receivedpayment', $data, $request->all());
            $result = DB::table('dashboard_data')->where('report_type', 'receivedpayment')->where('user_id', $user_id)->first();
        }
        if (!$result) {
            return json_encode(['new' => new \stdClass(), 'updated_at' => null]);
        }
        $object = json_decode($result->data, true);
        $object['updated_at'] = $result->updated_at;
        $newData = json_encode($object);
        return $newData;

    }


    public function bestAgents(Request $request)
    {
        $current_record = @$request->current_record;
        if ($current_record == 1) {
            $data = $this->mobile_repo->getBestAgents($request->all());
            $this->mobile_repo->createUpdateRecord('bestagents', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'bestagents')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getBestAgents($request->all());
            $this->mobile_repo->createUpdateRecord('bestagents', $data, $request->all());
        }
        $object = json_decode($result->data, true);
        $newData['data'] = $object;
        $newData['updated_at'] = $result->updated_at;
        return $newData;


    }

    public function orderForm(Request $request)
    {
        $current_record = @$request->current_record;
        if ($current_record == 1) {
            $data = $this->mobile_repo->getOrderForm($request->all());
            $this->mobile_repo->createUpdateRecord('orderform', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'orderform')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getOrderForm($request->all());
            $this->mobile_repo->createUpdateRecord('orderform', $data, $request->all());

        }
        $object = json_decode($result->data, true);
        $newData['data'] = $object;
        $newData['updated_at'] = $result->updated_at;
        return $newData;


    }

    public function allOrderForm(Request $request)
    {

//        $current_record=@$request->current_record;
//        if($current_record==1){
        $data = $this->mobile_repo->getAllOrderForm($request->all());

//            $this->mobile_repo->createUpdateRecord('orderform',$data);
//        }
//        $result=  DB::table('dashboard_data')->where('report_type','orderform')->first();
        $object = json_decode($data, true);
        $newData['data'] = $object;

//        $newData['updated_at'] = $result->updated_at;
        return $newData;


    }

    public function searchOrderForm(Request $request)
    {

//        $current_record=@$request->current_record;
//        if($current_record==1){
        $data = $this->mobile_repo->searchOrderForm($request->all());

//            $this->mobile_repo->createUpdateRecord('orderform',$data);
//        }
//        $result=  DB::table('dashboard_data')->where('report_type','orderform')->first();
        $object = json_decode($data, true);
        $newData['data'] = $object;
//        $newData['updated_at'] = $result->updated_at;
        return $newData;


    }


    public function overDueClients(Request $request)
    {

        $current_record = @$request->current_record;

        if ($current_record == 1) {
            $data = $this->mobile_repo->getOverDueClient($request->all());

            $this->mobile_repo->createUpdateRecord('overdueclient', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'overdueclient')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getOverDueClient($request->all());

            $this->mobile_repo->createUpdateRecord('overdueclient', $data, $request->all());
            $result = DB::table('dashboard_data')->where('report_type', 'overdueclient')->where('user_id', $user_id)->first();

        }
        $object = json_decode($result->data, true);
        $newData['data'] = $object;
        $newData['updated_at'] = $result->updated_at;
        return $newData;


    }

    public function getActiveAgent(Request $request)
    {

        $current_record = @$request->current_record;
//        dd($current_record);
        if ($current_record == 1) {
            $data = $this->mobile_repo->getActiveAgents($request->all());
            $this->mobile_repo->createUpdateRecord('activeagent', $data, $request->all());
        }
        $user_id = self::getUserId($request);
        $result = DB::table('dashboard_data')->where('report_type', 'activeagent')->where('user_id', $user_id)->first();
        if (!$result) {
            $data = $this->mobile_repo->getActiveAgents($request->all());
            $this->mobile_repo->createUpdateRecord('activeagent', $data, $request->all());
            $result = DB::table('dashboard_data')->where('report_type', 'activeagent')->where('user_id', $user_id)->first();

        }

        $object = json_decode($result->data, true);
        $newData['data'] = $object;
        $newData['updated_at'] = $result->updated_at;
        return $newData;


    }

    /**
     * Single request for the React iframe dashboard — returns all widget payloads.
     * Refreshes stale/missing cache (esp. invoice_analytics / sale_analytics) so Oct sale stays live.
     * Pass current_record=1 to force full regenerate of cached sections.
     */
    public function dashboardBundle(Request $request)
    {
        @set_time_limit(120);
        @ini_set('memory_limit', '512M');

        $out = [
            'noof_queries' => null,
            'dueinvoice' => null,
            'queryinfo' => null,
            'invoice_analytics' => null,
            'sale_analytics' => null,
            'bestagents' => null,
            'orderform' => null,
            'overdue_clients' => null,
            'active_agent' => null,
        ];

        try {
            $userId = self::getUserId($request);
        } catch (\Throwable $e) {
            \Log::error('dashboardBundle getUserId: ' . $e->getMessage());

            return response()->json($out);
        }

        $force = (int) $request->input('current_record', 0) === 1;
        $req = $request->all();

        // report_type => [response key, wrap_as_data, max_age_minutes, regenerator]
        // invoice/sale: short TTL so admin/reports matches live invoices
        $sections = [
            'noof_queries' => ['noofqury', false, 60, function () use ($req) {
                return $this->mobile_repo->getNoOfQuries($req);
            }],
            'dueinvoice' => ['dueinvoice', false, 60, function () use ($req) {
                return $this->mobile_repo->getDueInvoices($req);
            }],
            'queryinfo' => ['queryinfo', false, 60, function () use ($req) {
                return $this->mobile_repo->getQueryInfo($req);
            }],
            'invoice_analytics' => ['saleanalysis', false, 15, function () use ($req) {
                return $this->mobile_repo->getInvoiceAnalysis($req);
            }],
            'sale_analytics' => ['receivedpayment', false, 15, function () use ($req) {
                return $this->mobile_repo->getSaleAnalysis($req);
            }],
            'bestagents' => ['bestagents', true, 60, function () use ($req) {
                return $this->mobile_repo->getBestAgents($req);
            }],
            'overdue_clients' => ['overdueclient', true, 60, function () use ($req) {
                return $this->mobile_repo->getOverDueClient($req);
            }],
            'active_agent' => ['activeagent', true, 60, function () use ($req) {
                return $this->mobile_repo->getActiveAgents($req);
            }],
        ];

        foreach ($sections as $key => $meta) {
            try {
                $out[$key] = $this->readOrRefreshDashboardCache(
                    $meta[0],
                    $userId,
                    $meta[1],
                    $meta[2],
                    $force,
                    $meta[3],
                    $req
                );
            } catch (\Throwable $e) {
                \Log::error("dashboardBundle {$key}: " . $e->getMessage());
                $out[$key] = null;
            }
        }

        try {
            $out['orderform'] = $this->normalizeDashboardPayload($this->searchOrderForm($request));
        } catch (\Throwable $e) {
            \Log::error('dashboardBundle orderform: ' . $e->getMessage());
            $out['orderform'] = null;
        }

        return response()->json($out);
    }

    /**
     * Return cached payload, regenerating when missing/stale/forced.
     */
    private function readOrRefreshDashboardCache(
        $reportType,
        $userId,
        $wrapAsData,
        $maxAgeMinutes,
        $force,
        callable $regenerator,
        array $requestAll
    ) {
        $result = DB::table('dashboard_data')
            ->where('report_type', $reportType)
            ->where('user_id', $userId)
            ->first();

        $needsRefresh = $force
            || !$result
            || $result->data === null
            || $result->data === ''
            || empty($result->updated_at)
            || (strtotime($result->updated_at) < (time() - ((int) $maxAgeMinutes * 60)));

        if ($needsRefresh) {
            $data = $regenerator();
            $this->mobile_repo->createUpdateRecord($reportType, $data, $requestAll);
            $result = DB::table('dashboard_data')
                ->where('report_type', $reportType)
                ->where('user_id', $userId)
                ->first();
        }

        return $this->formatDashboardCacheRow($result, $wrapAsData);
    }

    private function readDashboardCache($reportType, $userId, $wrapAsData = false)
    {
        $result = DB::table('dashboard_data')
            ->where('report_type', $reportType)
            ->where('user_id', $userId)
            ->first();

        return $this->formatDashboardCacheRow($result, $wrapAsData);
    }

    private function formatDashboardCacheRow($result, $wrapAsData = false)
    {
        if (!$result || $result->data === null || $result->data === '') {
            return null;
        }

        $object = json_decode($result->data, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }

        if ($wrapAsData) {
            return [
                'data' => $object,
                'updated_at' => $result->updated_at,
            ];
        }

        if (is_array($object)) {
            $object['updated_at'] = $result->updated_at;
        }

        return $object;
    }

    private function normalizeDashboardPayload($payload)
    {
        if ($payload === null || $payload === '') {
            return null;
        }
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            return json_last_error() === JSON_ERROR_NONE ? $decoded : $payload;
        }
        if ($payload instanceof \Illuminate\Http\JsonResponse) {
            return $payload->getData(true);
        }

        return $payload;
    }

    public function getQuery($id)
    {
        $customers = Customer::where('status_active', 1)->get();;
        $boards = LamitechBoard::all();
        $patterns = LamitechPattern::all();
        $order_taking = UsCustomerOrderLastest::with('order_Detail', 'sale_represent', 'customer', 'usOrderImg')->with('usOrderImg')->find($id);
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orderimg1 = UsCustomerOrderImg::where('id', $order_taking->order_Detail[0]->image)->first();
        /*dd($orderimg1);*/
        $orderimg = UsCustomerOrderImg::where('type', $orderimg1->type)->get();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();

        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $this->weight_calculate($order_taking);
        $this->shipment_cost2($order_taking);
        $arr = array();
        $arr['device'] = $order_taking->device;
        $arr['order_taking'] = $order_taking;
        $arr['orders'] = $orders;
        $arr['mylor'] = $mylor;
        $arr['customers'] = $customers;
        $arr['boards'] = $boards;
        $arr['patterns'] = $patterns;
        $arr['sale_represents'] = $sale_represents;
        $arr['material'] = $material;
        $arr['material3'] = $material3;
        $arr['material2'] = $material2;
        $arr['material1'] = $material1;
        $arr['material4'] = $material4;
        $data = json_encode($arr);

        return $data;
    }

    public function updateStatus(Request $request, $id)
    {
        if ($request->user_id == 1) {
            $order_taking = UsCustomerOrderLastest::find($id);
            $order_taking->status_order = $request->status;
            $order_taking->save();
            return response()->json(['success' => 'Status change successfully.']);
        } else {
            return response()->json(['error' => 'You are not authorized to change status.']);
        }


    }

    public function dashboardToken(Request $request)
    {
        $token = $request->token;
        $user_id = null;
        $is_admin = false;


        if ($token) {
//            dd('as');
            $check = DashboardToken::where('token', $token)->first();
            $user = User::find($check->user_id);


            if (isset($user) && $user->hasRole(['admin','supervisor','assistant-sales-manager'])) {
                $is_admin = true;
            } else {
                if (isset($request->user_id) && $request->user_id != null) {
                    $is_admin = true;
                } else {
                    $is_admin = false;

                }
            }

            if ($check) {
                if ($check->used == 0) {
                    if ($token == 5804903129 || $token == 7705679215 || $token == 4513085434) {
                        $check->used = 0;
                    } else {
                        $check->used = 1;
                    }

                    $check->save();
                    if ($is_admin) {
                        $status = 2;
                    } else {
                        $status = 1;
                    }

                } else {
                    $status = 0;
                }
            } else {
                $status = 0;
            }
        } elseif (app()->environment('local')) {
            $status = 2;
            $is_admin = true;
        } else {
            $status = 0;
        }


//        return response()->json([
//            'status'=>$status,
//            'user_id'=>auth()->user()->id
//        ]);


        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        });
        if ($is_admin == 2) {
            $sale_represents->orWhere('id', 1);
        }

        $sale_represents = $sale_represents->pluck('name', 'id');
        if (isset($request->user_id) && $request->user_id != null) {
            $check = new DashboardToken();
            $code = rand(1000000000, 9999999999);
            $check->token = $code;
            $check->user_id = $request->user_id;
            $check->save();
            $token = $code;
            $user_id = $request->user_id;
        }


        $response = array();
        $response['status'] = $status;
        $response['sales_person'] = $sale_represents;
        $response['token'] = $token;
        $response['user_id'] = $user_id;
//      $response['user_id'] = Auth::id();
        return json_encode($response);
    }

    public function getUserId($request)
    {
        $token = $request['token'];
        $user_id = DashboardToken::where('token', $token)->first();
        if(!$user_id){
            $user_id=1;
        }else{
            $user_id=$user_id->user_id;

        }
        $user = User::find($user_id);
        if (isset($user) && $user->hasRole(['admin','supervisor','assistant-sales-manager'])) {
            $ran_userid = 0;
        } else {
            $ran_userid = $user->id;
        }
        return $ran_userid;
    }

    public function InvoiceAnalysiss(Request $request)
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


        $darkColors = [
            '#2c3e50', // Dark Blue
            '#34495e', // Midnight Blue
            '#1a1a1a', // Almost Black
            '#0a0a0a', // Darker Black
            '#4b4b4b', // Charcoal Grey
            '#3b3b3b', // Darker Charcoal
            '#8e44ad', // Dark Purple
            '#2c3e50', // Dark Slate Grey
            '#7f8c8d', // Slate Grey
            '#2c2c2c', // Jet Black
            '#353535', // Onyx
            '#2d2d2d', // Gunmetal
            '#22313f', // Blue Gunmetal
            '#2e2e2e', // Anthracite
            '#4a4a4a', // Dark Gray
            '#5e5e5e', // Dim Gray
            '#6c6c6c', // Light Black
            '#4b4b4b', // Granite
            '#6d6d6d', // Black Pearl
            '#212121', // Eclipse
            '#171717', // Pitch Black
            '#0d0d0d', // Nero
            '#282828', // Carbon Black
            '#3a3a3a'  // Outer Space
        ];

        $payments = UsCustomerAccountPaymentStatusDetail::query();


        $results = $payments->select(DB::raw('MONTH(created_at) AS month'), DB::raw('SUM(amount) AS total'))
            ->whereYear('created_at', 2024)
            ->groupBy('month')
            ->get()->toArray();

        $sale_rep_income = DB::table('us_customer_account_payment_status_detail')
            ->leftJoin('invoices', 'invoices.id', '=', 'us_customer_account_payment_status_detail.invoice_id')
            ->leftJoin('users', 'users.id', '=', 'invoices.sale_rep')
            ->select(
                DB::raw('MONTH(us_customer_account_payment_status_detail.created_at) AS month'),
                DB::raw('SUM(us_customer_account_payment_status_detail.amount) AS total'),
                'invoices.sale_rep as sale_represent',
                'users.name as sale_person'
            )->groupBy('month', 'users.name', 'sale_represent')
            ->get()
            ->toArray();
        $x = [];
        foreach ($sale_rep_income as $key => $incom) {



            if (isset($x[$incom->month])) {
                $total = $x[$incom->month] + $incom->total;
            } else {
                $total = $incom->total;
            }


            $x[$incom->month] = $total;

        }


        dd($results, $x, $sale_rep_income);


        for ($i = 1; $i <= 12; $i++) {
            $monthName = date('M', mktime(0, 0, 0, $i, 1));
            $months[$monthName] = 0;
        }

        foreach ($results as $result) {
            $month = date('M', mktime(0, 0, 0, $result['month'], 1));
            $months[$month] = $result['total'];
        }

        dd($results);


        return json_encode($months);

    }

}
