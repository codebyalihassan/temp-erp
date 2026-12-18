<?php

namespace App\Http\Controllers;

use App\Models\UsCustomerOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class UsOrderController extends Controller
{
    public function index(Request $request){
        // Ensure columns exist
        if (!Schema::hasColumn('us_customer_order', 'portal_ship_date')) {
            Schema::table('us_customer_order', function ($table) {
                $table->date('portal_ship_date')->nullable()->after('job_date');
                $table->string('portal_carrier')->nullable()->after('portal_ship_date');
                $table->string('portal_ship_status')->nullable()->after('portal_carrier');
                $table->date('portal_delivered_date')->nullable()->after('portal_ship_status');
            });
        }
        
        $tabs = [
            "pending" => "Pending",
            "completed" => "Completed",
        ];
        return view('vendor.voyager.us-order.browse', compact('tabs'));
    }

    
    public function getTableData(Request $request){
        $tab = $request->tab ?? 'pending';
        $dateFilters = dateFilters();
        $customer_filter = $request->customer_filter ?? '';
        $date = $request->date_filter ?? array_key_first($dateFilters);
        
        $query = UsCustomerOrder::query();
        
        // Apply tab filter based on portal_delivered_date
        if ($tab == 'pending') {
            $query->whereNull('portal_delivered_date');
        } elseif ($tab == 'completed') {
            $query->whereNotNull('portal_delivered_date');
        }
        
        // Apply customer filter
        if ($customer_filter && $customer_filter != 'all' && $customer_filter != '') {
            $query->where('customer_id', $customer_filter);
        }
        
        // Apply date filter
        if (array_key_exists($date, $dateFilters)) {
            $query->whereBetween('job_date', $dateFilters[$date]);
        }
        
        // Get total and filtered counts
        $totalRecords = (clone $query)->count();
        $filteredRecords = $totalRecords;
        
        // Apply pagination for DataTables
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        
        // Apply search if provided
        if ($request->filled('search.value')) {
            $searchValue = $request->input('search.value');
            $query->where(function($q) use ($searchValue) {
                $q->where('ref_order_id', 'like', '%' . $searchValue . '%')
                  ->orWhereHas('customer', function($customerQuery) use ($searchValue) {
                      $customerQuery->where('company_name', 'like', '%' . $searchValue . '%');
                  });
            });
            $filteredRecords = (clone $query)->count();
        }
        
        $orders = $query->with('customer:id,company_name')
            ->orderBy('id', 'desc')
            ->skip($start)
            ->take($length)
            ->get();
        
        $data = [];
        foreach ($orders as $order) {
            $data[] = [
                'representative' => getUserProfileIcon($order->sale_represent) ?? 'N/A',
                'ref_order_id' => $order->order_ref,
                'customer_name' => $order->customer->company_name ?? 'N/A',
                'job_date' => $order->job_date ? date('m-d-Y', strtotime($order->job_date)) : 'N/A',
                'status' => $order->portal_delivered_date ? 'Completed' : 'Pending',
                'actions' => $this->getActions($order, $tab),
            ];
        }
        
        return response()->json([
            'draw' => $request->input('draw'),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $filteredRecords,
            'data' => $data
        ]);
    }

    private function getActions($order, $tab){
        // Only show button in pending tab (when portal_delivered_date is null)
        if ($tab == 'pending' && !$order->portal_delivered_date) {
            return view('vendor.voyager.us-order.action-buttons', compact('order'))->render();
        }
        return '';
    }

    public function updateStatus(Request $request, $id){
        $validator = Validator::make($request->all(), [
            'portal_ship_date' => 'nullable|date',
            'portal_carrier' => 'nullable|string|max:255',
            'portal_ship_status' => 'nullable|in:Pending,Transit,Delivered,Custom,Partially',
            'portal_delivered_date' => 'required_if:portal_ship_status,Delivered|nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => $validator->errors()->first()
            ], 400);
        }

        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json([
                'status' => 'error',
                'message' => 'Order not found'
            ], 404);
        }

        $order->portal_ship_date = $request->portal_ship_date;
        $order->portal_carrier = $request->portal_carrier;
        $order->portal_ship_status = $request->portal_ship_status;
        $order->portal_delivered_date = $request->portal_delivered_date;
        $order->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Status updated successfully'
        ]);
    }
}
