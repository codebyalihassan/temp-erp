<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\Models\Audit;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\User;
use App\XmlLayout;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class AreaReportController extends Controller
{
    public function index(){

        $data = UsCustomerOrderLatestDetails::where('type', 1)
//            ->whereNotNull('area')->wherein('us_customer_order_id',[15424,14878,15420,15234])
            ->whereNotNull('area')
            ->whereDate('created_at', '>=', Carbon::now()->subMonths(1))
            ->orderBy('id', 'asc')
            ->get();
        foreach ($data as $dt) {
                    $dt->layout_area = $dt->area_layout_final;
        }



//
// Step 1: Get grouped dimensions with count >= 2
//        $groupedDimensions = UsCustomerOrderLatestDetails::select('dimension')
//            ->where('type', 1)
//            ->whereNotNull('area')
//            ->groupBy('dimension', 'type')
//            ->havingRaw('COUNT(*) >= 2')
//            ->pluck('dimension');
//
////// Step 2: Fetch records matching the grouped dimensions
//        $data = UsCustomerOrderLatestDetails::where('type', 1)
//            ->whereNotNull('area')
//            ->whereDate('created_at', '>=', Carbon::now()->subMonths(4))
//            ->whereIn('dimension', $groupedDimensions)
//            ->orderBy('dimension', 'asc')
//            ->get();
//
//// Step 3: Filter records where the difference in `area` is > 50
//        $filteredData = $data->groupBy('dimension')
//            ->filter(function ($group) {
//                foreach ($group as $item1) {
//                    foreach ($group as $item2) {
//                        if (abs($item1->area - $item2->area) > 10) {
//                            return false; // Group hatao
//                        }
//                    }
//                }
//                return true; // Group rakho
//            })
//            ->flatten()
//            ->values(); // Keys reset karne ke liye
//
//
//
//        dd($filteredData);
        return view('vendor.voyager.area_report.browse', compact('data'));


    }

}
