<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrder;
use Illuminate\Http\Request;

class ReprintOrderReportController extends Controller
{


    function index(Request $request)
    {
        // Get date range from request, default to current month
        $fromDate = $request->input('from_date', date('Y-m-01')); // First day of current month
        $toDate = $request->input('to_date', date('Y-m-d')); // Today
        
        $ordersQuery = UsCustomerOrder::whereHas('queryDetail.main', function ($q) {
                $q->where("tags", 1); // reprint tag
            })
            ->with([
                'queryDetail.main.refInvoice.querymain.order_Detail', 
                'inv_detail',
                'customer:id,company_name',
                'sale_represent:id,name'
            ]);
        
        // Apply date filter (always applied with defaults)
        if ($fromDate && $toDate) {
            $ordersQuery->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
        } elseif ($fromDate) {
            $ordersQuery->where('created_at', '>=', $fromDate . ' 00:00:00');
        } elseif ($toDate) {
            $ordersQuery->where('created_at', '<=', $toDate . ' 23:59:59');
        }
        
        $orders = $ordersQuery->where('new_status',3)->orderBy("id", "desc")->get();
        
        // Preload original orders for reprint_order_id
        $reprintOrderIds = $orders->pluck('reprint_order_id')->filter()->unique()->toArray();
        $originalOrders = UsCustomerOrder::whereIn('id', $reprintOrderIds)
            ->get()
            ->keyBy('id');
        
        $reprintOrdersCount = 0;
        $reprintQuantity = 0;
        $totalReprintCost = 0;
        
        $rows = [];
        
        foreach ($orders as $order) {

            $rePrintOrder = UsCustomerOrder::find($order->reprint_order_id);

            // dd($order,$order->queryDetail->main->ref_invoice->querymain);
        
            // Safety checks
            if (!$order->inv_detail || !$order->queryDetail) {
                continue;
            }

            $unitCost = @$rePrintOrder->inv_detail->unit_price ?? 0;
        
            $qty  = (int) $order->inv_detail->unit_quantity;
            if($unitCost == 0){
                $tier = (int) $order->inv_detail->selectedtier;
                $costColumn = "actual_cost" . $tier;
                $unitCost = $order->queryDetail->$costColumn ?? 0;
            }
        
            $orderCost = $unitCost * $qty;
        
            $reprintOrdersCount++;
            $reprintQuantity += $qty;
            $totalReprintCost += $orderCost;
        
            // Get original order number from reprint_order_id
            $reprintFromOrderNo = null;
            if ($order->reprint_order_id && isset($originalOrders[$order->reprint_order_id])) {
                $originalOrder = $originalOrders[$order->reprint_order_id];
                $reprintFromOrderNo = $originalOrder->order_ref ?? sprintf('%04d', $originalOrder->ref_order_id) . date('-Y-m', strtotime($originalOrder->job_date));
            }
        
            $rows[] = [
                'order_no' => $order->order_ref,
                'oldOrderNo' => $order->id,
                'reprint_from_order_no' => $reprintFromOrderNo,
                'company' => $order->customer->company_name ?? '',
                'representative' => $order->sale_represent->name ?? '',
                'quantity' => $qty,
                'unit_cost'=> round($unitCost, 2),
                'cost'     => round($orderCost, 2),
            ];
        }
        
        // Cost factor (optional but recommended)
        // Calculate total revenue for the same date range
        $totalRevenueQuery = UsCustomerOrder::with('queryDetail');
        if ($fromDate && $toDate) {
            $totalRevenueQuery->whereBetween('created_at', [$fromDate . ' 00:00:00', $toDate . ' 23:59:59']);
        } elseif ($fromDate) {
            $totalRevenueQuery->where('created_at', '>=', $fromDate . ' 00:00:00');
        } elseif ($toDate) {
            $totalRevenueQuery->where('created_at', '<=', $toDate . ' 23:59:59');
        }
        
        $totalRevenue = $totalRevenueQuery->get()
        ->sum(function ($order) {
            if (!$order->inv_detail) return 0;
            $tier = $order->inv_detail->selectedtier ?? 0;
            if (!$tier) return 0;

            $priceColumn = "selling_price" . $tier;
            return $order->queryDetail->$priceColumn ?? 0;
        });
        $costFactor = $totalRevenue > 0
            ? round(($totalReprintCost / $totalRevenue) * 100, 2)
            : 0;
        
        $data = [
            'ordersCount' => $reprintOrdersCount,
            'quantity'    => $reprintQuantity,
            'totalCost'   => round($totalReprintCost, 2),
            'costFactor'  => $costFactor,
            'rows'        => $rows,
        ];
        
        // If AJAX request, return JSON
        if ($request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data' => $data
            ]);
        }
        
        return view("vendor.voyager.reprint-order-reports.browse", compact("data"));
    }
}
