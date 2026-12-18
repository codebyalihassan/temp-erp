<?php

namespace App\Http\Controllers;

use App\ActivityLog;
use App\CalculateMylor;
use App\Models\Audit;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderImg;
use App\MylorBagsCombination;
use App\MylorRange;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class MylorCombinationController extends Controller
{
    public function index()
    {


        $finalData = [];

        $combinations = MylorBagsCombination::all();
        $groupedCombinations = $combinations->groupBy('type');

        $ranges = MylorRange::all();
        $rangeInfo = [];
        foreach ($ranges as $range) {
            $rangeInfo[$range->id]['name'] = $range->from . ' - ' . $range->to;
            $rangeInfo[$range->id]['rate'] = 0;
            $rangeInfo[$range->id]['total_order'] = 0;
            $rangeInfo[$range->id]['order_no'] = "";
            $rangeInfo[$range->id]['order_id'] = "";
            $rangeInfo[$range->id]['weight'] = "";
        }

        foreach ($groupedCombinations as $typeKey => $combinationsByType) {
            $typeData = [];

            foreach ($combinationsByType as $combination) {
                $orders = CalculateMylor::where('combination_id', $combination->id)
                    ->where('production_date', '>=', now()->subYear())
                    ->get();
                $groupedOrders = $orders->groupBy('range_id');

                $rangeStats = $rangeInfo; // Clone base range info
                foreach ($groupedOrders as $rangeId => $rangeOrders) {
//                    dd($rangeOrders,$rangeOrders->pluck('weight')->toArray());
                    $totalRate = $rangeOrders->sum('total_rate_in_kg');
                    $orderCount = $rangeOrders->count();
                    $orderNo = $rangeOrders->pluck('order_ref')->toArray();
                    $orderId = $rangeOrders->pluck('order_id')->toArray();
                    $weight = $rangeOrders->pluck('weight')->toArray();
                    $averageRate = $totalRate / $orderCount;

                    $rangeStats[$rangeId]['rate'] = $averageRate;
                    $rangeStats[$rangeId]['total_order'] = $orderCount;
                    $rangeStats[$rangeId]['order_no'] = $orderNo;
                    $rangeStats[$rangeId]['order_id'] = $orderId;
                    $rangeStats[$rangeId]['weight'] = $weight;
//                    dd($rangeInfo);
                }

                $combinationName = $this->combination_name($combination);
                $typeData[$combinationName] = $rangeStats;
            }

            $img = UsCustomerOrderImg::find($typeKey);
            if ($img) {
                $finalData[$img->img_name] = $typeData;
            }
        }
//        dd($finalData);

        return view('vendor.voyager.mylor-bags-combinations.browse',compact('finalData'));

        dd($finalData);
    }

    public function combination_name($combination)
    {
        $parts = [];

        if ($combination->zipper_st) $parts[] = 'Standard Zipper';
        if ($combination->zipper_cr) $parts[] = 'Cr Zipper';
        if ($combination->spot_uv) $parts[] = 'Spot UV';
        if ($combination->d3_spot_uv) $parts[] = '3d Raised Spot UV';
        if ($combination->gloss_lamination) $parts[] = 'Gloss Lamination';
        if ($combination->softtouch_lamination) $parts[] = 'Softtouch Lamination';
        if ($combination->matt_lamination) $parts[] = 'Matt Lamination';
        if ($combination->foiling) $parts[] = 'Foiling';
        if ($combination->panton_clr) $parts[] = 'Panton Clr';

        return implode(' + ', $parts);
    }

}
