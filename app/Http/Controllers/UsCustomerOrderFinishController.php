<?php

namespace App\Http\Controllers;

use App\FinishingAttribute;
use App\FinishingOption;
use App\Models\UsCustomerOrder;
use App\UsCustomerOrderFinish;
use Illuminate\Http\Request;

class UsCustomerOrderFinishController extends Controller
{
    public function index(Request $request)
    {
        $selectedOrderId = (int) $request->query('order_id', 0);

        $orders = UsCustomerOrder::query()
            ->select('id', 'ref_order_id', 'job_date', 'customer_id')
            ->with('customer:id,company_name')
            ->whereIn('id', function ($query) {
                $query->select('order_id')
                    ->from('us_customer_order_finishs')
                    ->distinct();
            })
            ->orderByDesc('id')
            ->limit(500)
            ->get();

        $finishes = collect();
        $selectedOrder = null;

        if ($selectedOrderId > 0) {
            $selectedOrder = UsCustomerOrder::with('customer:id,company_name')->find($selectedOrderId);
            $finishes = $this->getFinishesForOrder($selectedOrderId);
        }

        return view('vendor.voyager.us-customer-order-finishes.browse', compact(
            'orders',
            'finishes',
            'selectedOrder',
            'selectedOrderId'
        ));
    }

    public function searchOrders(Request $request)
    {
        $search = trim((string) $request->query('q', ''));

        $query = UsCustomerOrder::query()
            ->select('id', 'ref_order_id', 'job_date', 'customer_id')
            ->with('customer:id,company_name')
            ->orderByDesc('id');

        if ($search !== '') {
            $query->whereRaw(
                "CONCAT(LPAD(ref_order_id, 4, '0'), DATE_FORMAT(job_date, '-%Y-%m')) LIKE ?",
                ['%' . $search . '%']
            );
        }

        $orders = $query->limit(50)->get();

        return response()->json([
            'status' => 'success',
            'orders' => $orders->map(function (UsCustomerOrder $order) {
                return [
                    'id' => $order->id,
                    'order_ref' => $order->order_ref,
                    'customer' => optional($order->customer)->company_name,
                ];
            }),
        ]);
    }

    public function getFinishes($orderId)
    {
        $order = UsCustomerOrder::with('customer:id,company_name')->find($orderId);

        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found.',
            ], 404);
        }

        $finishes = $this->getFinishesForOrder($orderId);

        return response()->json([
            'status' => 'success',
            'order' => [
                'id' => $order->id,
                'order_ref' => $order->order_ref,
                'customer' => optional($order->customer)->company_name,
            ],
            'finishes' => $finishes,
        ]);
    }

    private function getFinishesForOrder(int $orderId)
    {
        $finishIds = UsCustomerOrderFinish::where('order_id', $orderId)
            ->pluck('finish_id')
            ->unique()
            ->values();

        if ($finishIds->isEmpty()) {
            return collect();
        }

        $attributeNames = FinishingAttribute::pluck('name', 'id')->toArray();

        return FinishingOption::whereIn('id', $finishIds)
            ->orderBy('finishing_attribute')
            ->orderBy('order_no')
            ->get()
            ->map(function (FinishingOption $finish) use ($attributeNames) {
                return [
                    'id' => $finish->id,
                    'name' => $finish->name,
                    'attribute' => $attributeNames[$finish->finishing_attribute] ?? 'Other',
                ];
            })
            ->groupBy('attribute')
            ->map(function ($group, $attribute) {
                return [
                    'attribute' => $attribute,
                    'finishes' => $group->values(),
                ];
            })
            ->values();
    }
}
