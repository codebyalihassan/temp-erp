<?php

namespace App\Http\Controllers;

use App\Combination;
use App\CombinationDetail;
use App\CombinationDetailItem;
use App\CombinationOrder;
use App\Machine;
use App\Models\Customer;
use App\Models\UsCustomerOrderLastest;
use App\OrderSkuName;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use TCG\Voyager\Models\MenuItem;
use Carbon\Carbon;

class UsQueryController extends Controller
{
    public function index(Request $request)
    {

// Last 3 months
        $startDate = now()->subMonths(1)->startOfMonth()->format('Y-m-d'); // 3 months ago ka first day
        $endDate = now()->endOfDay()->format('Y-m-d'); // aaj ki date

        $query = UsCustomerOrderLastest::where('id', '>', 3250)
            ->whereNotNull('plan')
            ->whereIn('status_order', [4, 5])
            ->where('plan', 'LIKE', '%us%')
            ->whereBetween('created_at', [$startDate, $endDate]) // last 3 months
            ->orderBy('id', 'desc')
            ->get();
        $type="us";

        return view('vendor.voyager.plan-us.browse', compact('query','startDate','endDate','type'));
    }
    public function store(Request $request)
    {
        $startDate=$request->from_date;
        $endDate=$request->end_date;
        $type=$request->type;
        if($request->type=="all"){
            $query = UsCustomerOrderLastest::where('id', '>', 3250)
                ->whereNotNull('plan')
                ->whereIn('status_order', [4, 5])
/*                ->where('plan', 'LIKE', '%us%')*/
                ->whereBetween('created_at', [$startDate, $endDate])
                ->orderBy('id', 'desc')
                ->get();
        }elseif ($request->type=="us"){
            $query = UsCustomerOrderLastest::where('id', '>', 3250)
                ->whereNotNull('plan')
                ->whereIn('status_order', [4, 5])
                ->where('plan', 'LIKE', '%us%')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->orderBy('id', 'desc')
                ->get();
        }elseif ($request->type=="pk"){
            $query = UsCustomerOrderLastest::where('id', '>', 3250)
                ->whereNotNull('plan')
                ->whereIn('status_order', [4, 5])
                ->where('plan', 'LIKE', '%pk%')
                ->whereBetween('created_at', [$startDate, $endDate])
                ->orderBy('id', 'desc')
                ->get();
        }

        return view('vendor.voyager.plan-us.browse', compact('query','startDate','endDate','type'));


    }




}
