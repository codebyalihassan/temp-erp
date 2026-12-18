<?php

namespace App\Http\Controllers\UsCustomers;

//use App\Models\BasePrice;
use App\Combination;
use App\CommercialOrderDetail;
use App\CommercialOrderProduct;
use App\Models\Customer;
use App\CustomerProduct;
use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\InvoiceDetail;
use App\Models\LamitechBoard;
use App\Models\LamitechPattern;
use App\Models\Representative;
use App\Models\UsCusOrderDetailJobProcesses;
use App\Models\UsCustomer;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderImg;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderPackingList;
use App\Models\WhatsappGroup;
use App\OrderSkuName;
use App\QueryAttributeOption;
use App\Repositories\OrderFromErpToBiotechRepository;
use App\State;
use App\Traits\ChatMessage;
use App\Traits\odoo;
use App\Traits\order;
use App\Traits\Whatsapp;
use App\UpsShipmentService;
use App\UsCustomerOrderProduct;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use function React\Promise\all;
use App\Models\User;
use App\Models\UsOrderMaterial;
use App\Mold;
use App\Services\ColorwingProductionRouteService;
use App\Services\InventoryService;
use App\PendingApproval;
use Carbon\Carbon;

class UsCustomerOrderPortalController extends Controller
{
    use Whatsapp;
    use order;
    use odoo;

    public $inventoryService;
    public function __construct(OrderFromErpToBiotechRepository $orderFromErpToBiotechRepository, InventoryService $inventoryService)
    {
        $this->inventoryService = $inventoryService;
        $this->order_from_erp_to_biotech = $orderFromErpToBiotechRepository;
    }

    public function index(Request $request)
    {

        $countries = ["", "pakistan", "china", "usa"];
        $tabs = [];
        return view('vendor.voyager.portal_customer_order.browse', compact('tabs', 'countries'));
    }
    public function show($id)
    {
        if (@$_REQUEST['ref'] == 1) {
            $data = UsCustomerOrder::with('sku_name_all')->where('ref_order_id', $id)->first();
        } else {
            $data = UsCustomerOrder::with("sku_name_all")->find($id);
        }
        if (!$data) {
            return redirect()->back()->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        if (!$data->sale_represent) {
            return redirect()->back()->with(['message' => 'Sale Represent Not Found', 'alert-type' => 'error']);
        }
        if (!request()->is('dynamic-order-form/*') && !canViewCustomerOrder($data)) {
            return redirect()->back()->with(['message' => 'Access Error', 'alert-type' => 'error']);
        }

        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        if ($data->invoice_type == 1) {
            $estimate_detail_id = $data->invoice_detail_id;
            $invoice_id = $data->inv_detail->invoice_id;
            $invoice = Invoice::find($invoice_id);

            return view('vendor.voyager.commercial-orders.view-order', compact('estimate_detail_id', 'customers', 'sale_represents', 'invoice', "users"));
        }
        $detail = $data->inv_detail->MainRfqQueryDetail;
        weight_calculate_single_detail($detail);
        $wps = @$detail->wps;
        $single_weight = @$detail->weight;
        $shipto = CustomerShipTo::where('customer_id', $data->customer_id)->get();

        $pdf = \App\Pdf::find($data->pdf_id);
        $invoice = Invoice::with("estimate_detail.order")->find($pdf->invoice_id);
        $material = UsOrderMaterial::all();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $pdf_name = "OrderForm_" . sprintf('%04d', @$data->ref_order_id) . '-' . date('y-m', strtotime(@$data->job_date)) . '_' . time() . '.pdf';

        if (request()->is('dynamic-order-form/*')) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('vendor.voyager.portal_customer_order.pdf', compact('single_weight', 'pdf', 'shipto', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'invoice', 'data'));
            return $pdf->stream("$pdf_name");
        }
        return view('vendor.voyager.portal_customer_order.show', compact('single_weight', 'wps', 'pdf', 'shipto', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'invoice', 'data'));
    }

    public function send_for_production($id)
    {
        app(ColorwingProductionRouteService::class)->ensureColumns();
        $data = UsCustomerOrder::find($id);
        $colorwingRoute = (int) ($data->colorwing_route ?? 0) === 1;
        if ($colorwingRoute) {
            $data->country = 3;
        }

        $shipto = CustomerShipTo::where('customer_id', $data->customer_id)->get();


        $pdf = \App\Pdf::find($data->pdf_id);
        $invoice = Invoice::find($pdf->invoice_id);
        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $material10 = UsOrderMaterial::where('type', 10)->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        $ups_shipment_services = UpsShipmentService::all();



        return view('vendor.voyager.portal_customer_order.send_for_production', compact('ups_shipment_services', 'data', 'pdf', 'shipto', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material10', 'material4', 'invoice', 'colorwingRoute'));
    }


    public function send_for_production_update(Request $request, $id)
    {
        app(ColorwingProductionRouteService::class)->ensureColumns();
        if (!checkUserRoles('admin', 'accountant', 'send-production-order')) {
            return redirect('admin/customer-orders')->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }
        $order = UsCustomerOrder::with([
            'detail.invoice_detail',
            'shipment_address',
            'inv_detail.invoice_main.customer_payment_status_detail.paymentHead',
            'customer.paymentTerm',
        ])->find($id);
        $invoiceDate = @$order->inv_detail->invoice_main->date;

        $minimumDate = "2026-01-01 00:00:00";
        if (!$invoiceDate || $invoiceDate < $minimumDate) {
            return redirect('admin/customer-orders')->with(['message' => 'Invoice is not 2026.', 'alert-type' => 'error']);
        }

        if (!$order->shipment_address) {
            return redirect('admin/customer-orders')->with(['message' => 'Shipment Address not confirmed.', 'alert-type' => 'error']);
        }

        // Account Hold blocks normal production; Without Payment override is allowed
        if (customerHasAccountHold($order->customer) && empty($order->without_payment_status)) {
            $msg = 'Account Hold: clear overdue unpaid invoices before production.';
            if (customerExceedsCreditLimit($order->customer)) {
                $open = getCustomerOpenBalance($order->customer);
                $max = getCustomerCreditLimit($order->customer);
                $msg = 'Credit limit exceeded. Open balance $' . number_format($open, 2)
                    . ($max !== null ? ' / max $' . number_format($max, 2) : '')
                    . '. Clear payments before production.';
            }
            return redirect('admin/customer-orders')->with([
                'message' => $msg,
                'alert-type' => 'error',
            ]);
        }

        if (!orderMeetsProductionPaymentRequirement($order)) {
            $term = resolveOrderPaymentTerm($order);
            $msg = 'Payment required before production.';
            if ($term && $term->hasDueDays() && customerHasAccountHold($order->customer)) {
                $msg = 'Account Hold: Net term production allowed only if no overdue invoice.';
            } elseif ($term) {
                $msg = $term->productionRequirementLabel() . '.';
            }
            return redirect('admin/customer-orders')->with([
                'message' => $msg,
                'alert-type' => 'error',
            ]);
        }

        if ((int) $order->new_status === 3 && (int) $order->colorwing_route === 1 && empty($order->color_wing_order_id)) {
            $note = app(ColorwingProductionRouteService::class)->sendMarkedOrder($order);
            $sent = $note && (str_contains($note, 'was sent to Colorwing') || str_contains($note, 'Already sent'));
            return redirect('admin/customer-orders')->with([
                'message' => $note ?: 'Colorwing send did not run.',
                'alert-type' => $sent ? 'success' : 'error',
            ]);
        }

        if (!Auth::user()->hasRole('admin') && $order->new_status == 3) {
            return redirect('admin/customer-orders')->with(['message' => 'Error Successfully', 'alert-type' => 'success']);
        }
        $json = @$order->inv_detail->json;
        if ($json) {
            $json = json_decode($json);
        }
        if (!$json) {
            return redirect('admin/customer-orders')->with(['message' => 'Invoice Detail Not Found', 'alert-type' => 'success']);
        }
        DB::beginTransaction();
        try {
            if (array_sum(json_decode($order->customer_qty)) == array_sum(json_decode($order->sku_qty))) {
                $orderType = $json->type;
                $qtys = json_decode($order->sku_qty);
                if ($orderType < 5) {
                    $qtys = array_map(function ($qty) {
                        $usedqty = max(1, $qty * 0.02);  // Add 2% or minimum 1
                        $addqty = min(100, $usedqty);         // Cap at 100
                        return (int)($qty + $addqty);        // Add and cast to integer
                    }, $qtys);
                    $order->sku_qty = json_encode($qtys);
                }

            }
            
            
            
            if ($request->imageid == 2 && $order->type == 5) {
                $order->assign_vendor = 14;
            }
            
            $order->special_requirement = trim($request->special_requirement . "\n" . $request->remarks);
            $order->country = $request->imageid;
            app(ColorwingProductionRouteService::class)->applyUsaAndFacility($order);
            $order->new_status = 3;
            $order->job_date = date('Y-m-d');
            $order->delivery_date = getDeliveryDateFromShipmentService($json->ups_service, date("Y-m-d"));


            weight_calculate_single_detail($json);
            if (@$json->weight > 0) {
                $single_weight = round(@$json->weight / 1.13, 2);
            } else {
                $single_weight = @$json->weight;
            }
            $weightKg = round((array_sum(json_decode($order->sku_qty)) * @$single_weight ?? 1) / 1000, 0);
            $order->weight = $weightKg;
            $order->save();
            
            updateSkuNamesAndQty($order);


            if ($order->invoice_detail_id) {
                $invoice = InvoiceDetail::find($order->invoice_detail_id);
                if ($invoice) {
                    changeApprovedStatusInQuoteVersion($invoice->query_detail_id, $invoice->selectedtier);
                    $mainInv = Invoice::withCount([
                        'estimate_detail as total_orders_count',
                        'estimate_detail as production_orders_count' => function ($q) {
                            $q->whereHas('order', function ($qq) {
                                $qq->where('new_status', 3);
                            });
                        }
                    ])->find($invoice->invoice_id);
                    if ($mainInv) {
                        if ($mainInv->total_orders_count == $mainInv->production_orders_count) {
                            $mainInv->last_production_time = now();
                        } else {
                            $mainInv->last_production_time = null;
                        }
                        $mainInv->inv_status = 1;
                        $mainInv->save();
                    }
                }
            }

            $this->inventoryService->moldStockReservation($order->id);

            $message = 'Send for Production Successfully';
            $alertType = 'success';
            DB::commit();
            try {
                $colorwingNote = app(ColorwingProductionRouteService::class)->sendMarkedOrder($order);
                if ($colorwingNote) {
                    $message .= ' ' . $colorwingNote;
                    if (str_contains($colorwingNote, 'needs a developer check')) {
                        $alertType = 'error';
                    }
                }
            } catch (\Throwable $e) {
                \Log::error('Colorwing auto send after production failed: ' . $e->getMessage(), [
                    'order_id' => $order->id,
                ]);
                $message .= ' Colorwing send failed: ' . $e->getMessage();
                $alertType = 'error';
            }
            return redirect('admin/customer-orders')->with(['message' => $message, 'alert-type' => $alertType]);

            return redirect('admin/customer-orders')->with(['message' => 'Send for Production Successfully', 'alert-type' => 'success']);
        } catch (\Throwable $e) {
            DB::rollBack();
            \Log::error('Send for production failed: ' . $e->getMessage(), [
                'order_id' => $id,
            ]);
            return redirect('admin/customer-orders')->with([
                'message' => 'Send for production failed: ' . $e->getMessage(),
                'alert-type' => 'error',
            ]);
        }

        return redirect('admin/customer-orders')->with(['message' => $message, 'alert-type' => 'success']);
    }

    public function sendCommercialOrder($id)
    {

        $order = UsCustomerOrder::with('detail.invoice_detail')->with('inv_detail')->where('id', $id)->first();
        //dd($id,$order,isset($order->invoice_type) && $order->invoice_type == 1,isset($order->invoice_type) , $order->invoice_type == 1);
        if (isset($order->invoice_type) && $order->invoice_type == 1) {

            $commercial_order_response = $this->order_from_erp_to_biotech->postCommercialOrder($order);

            if ($commercial_order_response['data'] == true) {
                $message = $commercial_order_response['message'];
                if (isset($message['orderId'])) {
                    $order = UsCustomerOrder::find($order->id);
                    $order->commercial_order_id = $message['orderId'];
                    $order->new_status = 3;
                    $order->save();
                    if ($order->invoice_detail_id) {
                        $invoice = InvoiceDetail::find($order->invoice_detail_id);
                        if ($invoice) {
                            $mainInv = Invoice::find($invoice->invoice_id);
                            if ($mainInv) {
                                $mainInv->inv_status = 1;
                                $mainInv->save();
                            }
                        }
                    }
                    return redirect(url('/admin/customer-orders'))->with(['message' => $message['message'], 'alert-type' => 'success']);
                }
            } else {
                $message = $commercial_order_response['message'];
                return redirect(url('/admin/customer-orders'))->with(['message' => $message['message'], 'alert-type' => 'error']);
            }
        }
        return redirect(url('/admin/customer-orders'))->with(['message' => 'No Order Found', 'alert-type' => 'error']);
    }


    public function change_address(Request $request, $id)
    {

        $data = UsCustomerOrder::find($id);

        $shipto = CustomerShipTo::where('customer_id', $data->customer_id)->get();


        $pdf = \App\Pdf::find($data->pdf_id);
        $invoice = Invoice::find($pdf->invoice_id);
        $customers = Customer::all();

        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $material10 = UsOrderMaterial::where('type', 10)->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        return view('vendor.voyager.portal_customer_order.confirm_address', compact('pdf', 'shipto', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'material10', 'invoice', 'data'));
    }

    public function change_address_update(Request $request, $id)
    {
        //    dd($request->all());
        $data = UsCustomerOrder::find($id);
        $data->shipping_id = $request->shipping_id;
        $data->change_shipment = $request->change_shipment;
        $data->shipment_status = 1;
        $data->save();
        return redirect('admin/customer-orders')->with(['message' => 'Address Change Successfully', 'alert-type' => 'success']);
    }

    public function proceed_without_payment($id)
    {
        $data = UsCustomerOrder::find($id);
        if (!$data) {
            return redirect('admin/customer-orders')->with(['message' => 'Order not found', 'alert-type' => 'error']);
        }
        if (!$this->canRequestProceedWithoutPayment($data)) {
            return redirect('admin/customer-orders')->with(['message' => 'Access Denied', 'alert-type' => 'error']);
        }
        if ((int) $data->without_payment_status === 1) {
            return redirect('admin/customer-orders')->with(['message' => 'Already approved to proceed without payment', 'alert-type' => 'error']);
        }
        $pending = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', 'Payment Deferred')
            ->exists();
        if ($pending) {
            return redirect('admin/customer-orders')->with(['message' => 'Request already pending approval', 'alert-type' => 'error']);
        }
        $shipto = CustomerShipTo::where('customer_id', $data->customer_id)->get();
        $pdf = \App\Pdf::find($data->pdf_id);
        $invoice = Invoice::find($pdf->invoice_id);
        $customers = Customer::all();
        $sale_represents = User::whereHas('role', function ($q) {
            $q->where('name', 'sales');
        })->get();
        $material = UsOrderMaterial::all();
        $orders = UsCustomerOrderImg::where('type', 2)->get();
        $mylor = UsCustomerOrderImg::where('type', 1)->get();
        $material1 = UsOrderMaterial::where('type', 1)->get();
        $material2 = UsOrderMaterial::where('type', 2)->get();
        $material3 = UsOrderMaterial::where('type', 3)->get();
        $material4 = UsOrderMaterial::where('type', 4)->get();
        $users = User::whereHas('role', function ($q) {
            $q->where('name', 'designer');
        })->get();
        return view('vendor.voyager.portal_customer_order.proceed_without_payment', compact('pdf', 'shipto', 'users', 'orders', 'mylor', 'customers', 'sale_represents', 'material', 'material3', 'material2', 'material1', 'material4', 'invoice', 'data'));
    }

    public function proceed_without_payment_update(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return $this->proceedWithoutPaymentResponse($request, 'Order not found', 'error', 404);
        }

        $isApproverApprove = (int) $request->input('is_approve') === 1
            && checkUserRoles('admin', 'approve-proceed-without-payment');
        if (!$isApproverApprove && !$this->canRequestProceedWithoutPayment($order)) {
            return $this->proceedWithoutPaymentResponse($request, 'Access Denied', 'error', 403);
        }

        if ((int) $order->without_payment_status === 1) {
            return $this->proceedWithoutPaymentResponse($request, 'Already approved to proceed without payment', 'error', 400);
        }

        $comment = trim((string) $request->input('comment', ''));
        if ($comment === '') {
            return $this->proceedWithoutPaymentResponse($request, 'Comment is required', 'error', 422);
        }

        // Approvers (admin / approve-proceed-without-payment) via Pending Approvals (is_approve=1)
        if ($isApproverApprove) {
            $order->without_payment_status = 1;
            $order->without_payment_comment = $comment;
            $order->save();

            return $this->proceedWithoutPaymentResponse($request, 'Request Deferred Payment approved', 'success');
        }

        $requestExists = PendingApproval::where('module', 'order')
            ->where('module_id', $id)
            ->where('status', 0)
            ->where('status_name', 'Payment Deferred')
            ->first();

        if ($requestExists) {
            return $this->proceedWithoutPaymentResponse($request, 'Request already pending approval', 'error', 400);
        }

        $pendingApproval = new PendingApproval();
        $pendingApproval->module = 'order';
        $pendingApproval->module_id = $id;
        $pendingApproval->module_ref_no = $order->order_ref;
        $pendingApproval->user_id = Auth::user()->id;
        $pendingApproval->status_name = 'Payment Deferred';
        $pendingApproval->status = 0;
        $pendingApproval->comments = $comment;
        $pendingApproval->request_url = "/admin/proceed_without_payment_update/{$id}";
        $pendingApproval->request_method = 'POST';
        $pendingApproval->request_payload = json_encode([
            'is_approve' => 1,
            'comment' => $comment,
        ]);
        $pendingApproval->customer_id = $order->customer_id;
        $pendingApproval->approval_roles = 'approve-proceed-without-payment';
        $pendingApproval->approval_sequence = json_encode(['approve-proceed-without-payment']);
        $pendingApproval->current_step = 0;
        $pendingApproval->save();

        return $this->proceedWithoutPaymentResponse($request, 'Request sent for approval', 'success');
    }

    protected function proceedWithoutPaymentResponse(Request $request, $message, $alertType = 'success', $httpStatus = 200)
    {
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => $alertType === 'success' ? 'success' : 'error',
                'message' => $message,
            ], $httpStatus);
        }

        return redirect('admin/customer-orders')->with([
            'message' => $message,
            'alert-type' => $alertType,
        ]);
    }

    protected function canRequestProceedWithoutPayment($order): bool
    {
        if (checkUserRoles('admin', 'accountant', 'send-production-order', 'supervisor')) {
            return true;
        }
        if (checkUserRoles('sales', 'bd')) {
            return hasRecordAccess($order->sale_rep ?? 0, $order->customer);
        }
        return false;
    }

    public function sendCombinationForProduction($combination_id)
    {

        $combination = Combination::with('combination_detail', 'orders')->where('id', $combination_id)->first();
        $detail = array();
        foreach ($combination->orders as $key => $single_order) {
            $detail[$key] = $single_order;
        }
        $combination->order_detail = collect($detail);
        $json_response = false;
        if ($combination) //folding carton only goes to biotech
        {
            $json_response = $this->order_from_erp_to_biotech->sendOrderToBiotech($combination);
        }
        if ($json_response == true) {
            return redirect('admin/combinations')->with(['message' => 'Job Card Created Successfully.', 'alert-type' => 'success']);
        } else {
            return redirect('admin/combinations')->with(['message' => 'something went wrong, Order not sent', 'alert-type' => 'error']);
        }
    }

    public function approveByManager(Request $request, $id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return redirect()->back()->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        $order->approve_by_manager = 1;
        $order->approve_by = Auth::user()->id;
        $order->approval_comments = $request->approval_comments;
        $order->save();
        return redirect(url("admin/portal-complete-orders"))->with(['message' => 'Order Approved Successfully.', 'alert-type' => 'success']);
    }
    public function sendToOdoo($id)
    {

        $order = UsCustomerOrder::find($id);
        if (!$order) {
            if (request()->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Order Not Found'], 404);
            }
            return redirect(url("admin/portal-complete-orders"))->with(['message' => 'Order Not Found', 'alert-type' => 'error']);
        }
        if ($order->odoo_id_new != null) {
            if (request()->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Order is already sent to Odoo'], 400);
            }
            return redirect(url("admin/portal-complete-orders"))->with(['message' => 'Order is already sent to Odoo', 'alert-type' => 'error']);
        }

        try {
            $response = $this->sendInvoicesInOdoo($id);
            if ($response['status'] == false) {
                $message = $response['message']['data']['message'] ?? 'Error sending order to Odoo';
                if (request()->ajax()) {
                    return response()->json(['status' => 'error', 'message' => $message], 400);
                }
                return redirect(url("admin/portal-complete-orders"))->with(['message' => $message, 'alert-type' => 'error']);
            }
            $order = UsCustomerOrder::find($id);
            $order->ship_status = 3;
            $order->save();

            if (request()->ajax()) {
                return response()->json(['status' => 'success', 'message' => 'Order sent to Odoo successfully']);
            }
            return redirect(url("admin/portal-complete-orders"))->with(['message' => 'Send to Odoo.', 'alert-type' => 'success']);
        } catch (\Exception $e) {
            if (request()->ajax()) {
                return response()->json(['status' => 'error', 'message' => 'Error sending order to Odoo: ' . $e->getMessage()], 500);
            }
            return redirect(url("admin/portal-complete-orders"))->with(['message' => 'Error sending order to Odoo', 'alert-type' => 'error']);
        }
    }
    public function enableReverse($id)
    {
        $order = UsCustomerOrder::find($id);
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order Not Found'], 404);
        }
        if ($order->ship_status != 0) {
            return response()->json(['status' => 'error', 'message' => 'Order is not in pending status to enable reverse'], 400);
        }
        $order->enable_reverse = 1;
        $order->save();
        return response()->json(['status' => 'success', 'message' => 'Reverse enabled successfully']);
    }
}
