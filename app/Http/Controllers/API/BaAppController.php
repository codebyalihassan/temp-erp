<?php

namespace App\Http\Controllers\API;

use App\ApiToken;
use App\Bank;
use App\DesignerPdfLog;
use App\Http\Controllers\Controller;
use App\Http\Controllers\InvoiceController;
use App\InvoicePaymentHead;
use App\Models\Customer;
use App\Models\CustomerShipTo;
use App\Models\Invoice;
use App\Models\UsCustomer;
use App\Models\UsCustomerAccountPaymentStatusDetail;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsShipmentTracking;
use App\Project;
use App\Referral;
use App\SkuPackingListDetail;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\UsEstimateInvoice;
use App\Models\UsOrderPackingList;
use App\Pdf;
use App\QcReverseLog;
use App\ReferralBank;
use App\ReferralPayoutRequest;
use App\XmlLayout;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class BaAppController extends Controller
{
    public function dashboard(Request $request)
    {

        $data = [];
        $referralId = $this->getReferralId($request);

        $availableBalance = $this->availableBalance($request, $referralId);
        $data = array_merge($data, $availableBalance);
        $customerIds = Customer::where('status_active', 1)->where('referral_id', $referralId)->pluck('id');
        $activeCustomers = $customerIds->count();
        $allOrders = UsCustomerOrder::whereIn('customer_id', $customerIds)->get()->countBy('new_status');
        $ordersInProgress = $allOrders[0] ?? 0;
        $completedOrders = $allOrders[3] ?? 0;

        $data = array_merge($data, compact('activeCustomers', 'ordersInProgress', 'completedOrders'));

        $recentActivity = $this->transactionHistory($request, $referralId);
        $data['recentActivity'] = $this->applyPagination($request, $recentActivity);
        return response()->json([
            'data' => $data,
        ], 200);
    }


    public function availableBalance($request, $referralId)
    {
        $referral = Referral::find($referralId);
        $totalEarned = $referral->commissionLogs()->where('type', 'in')->sum('amount');
        $paidOut = $referral->commissionLogs()->where('type', 'out')->sum('amount');
        $availableBalance = max(0, $totalEarned - $paidOut);
        return compact('totalEarned', 'paidOut', 'availableBalance');
    }


    public function transactionHistory($request, $referralId)
    {
        $query = DB::table('referral_commission_logs as logs')
            ->leftJoin('us_customer_account_payment_status_detail as payments', 'payments.id', '=', 'logs.payment_id')
            ->leftJoin('customers', 'customers.id', '=', 'payments.customer_id')
            ->whereNull('payments.deleted_at')
            ->whereNull('logs.deleted_at')
            ->where('logs.referral_id', $referralId);

        // Apply date filter only once
        if ($request->date_from || $request->date_to) {
            $dateRange = $this->getDateRange($request);
            $query->whereBetween('logs.date', $dateRange);
        }

        // Base fields; balance will be computed from logs (wallet-style: in/out)
        $query->select([
            'logs.id',
            'payments.invoice_id as invoice',
            'customers.id as customer_id',
            'customers.company_name as company',
            'logs.amount',
            'logs.type',
            'logs.date',
        ]);

        // Apply ordering
        $query->orderBy('logs.date', 'asc')->orderBy('logs.id', 'asc');

        $rows = $query->get();

        // Compute running wallet balance: type 'in' adds, 'out' subtracts
        $balance = 0;
        foreach ($rows as $row) {
            $delta = strtolower((string) $row->type) === 'out'
                ? -1 * floatval($row->amount)
                : floatval($row->amount);
            $balance += $delta;
            $row->balance = $balance;
        }

        $rows = $rows->sortByDesc('date')->sortByDesc('id')->values();

        // If a limit is requested, apply it after computing balance (keep latest N)
        if (!empty($request->history_limit) && is_numeric($request->history_limit) && !$request->filled('page') && !$request->filled('perPage') && !$request->filled('per_page')) {
            $rows = $rows->take((int) $request->history_limit)->values();
        }

        return $rows;
    }


    public function customers(Request $request)
    {
        $referralId = $this->getReferralId($request);
        $dateRange = $this->getDateRange($request);

        $status = $request->customer_status;


        $customers = Customer::where('referral_id', $referralId)->get();
        $orders = UsCustomerOrder::whereIn('customer_id', $customers->pluck('id'))->get()->groupBy('customer_id');
        $data = [];
        foreach ($customers as $customer) {
            $customerStatus = $this->getCustomerStatus($orders[$customer->id] ?? collect([]));
            $data[] = [
                'id' => $customer->id,
                'company_name' => $customer->company_name,
                'completedOrders' => $customerStatus["completedOrders"],
                'inProgress' => $customerStatus["inProgress"],
                'status' => $customerStatus["status"]
            ];
        }
        if ($status) {
            $data = collect($data)->filter(function ($item) use ($status) {
                return $item['status'] == $status;
            })->values()->toArray();
        }
        $totalCount = count($data);
        return response()->json([
            'count' => $totalCount,
            'data' => $this->applyPagination($request, $data),
        ], 200);
    }

    public function customerDetails(Request $request, $id)
    {
        $customer = Customer::find($id);
        if (!$customer) {
            return response()->json([
                'message' => 'Customer not found',
            ], 404);
        }
        $orders = UsCustomerOrder::where('customer_id', $customer->id)->get();
        $commission_earned = DB::table('referral_commission_logs as logs')
            ->leftJoin('us_customer_account_payment_status_detail as paymnets', 'paymnets.id', '=', 'logs.payment_id')
            ->whereNull('paymnets.deleted_at')
            ->whereNull('logs.deleted_at')
            ->where('paymnets.customer_id', $customer->id)
            ->sum('logs.amount');

        $customerStatus = $this->getCustomerStatus($orders);

        $projects = Project::with("queries.activeInvoice.estimate_detail.order", "queries.activeInvoice.customer_payment_status_detail.referralCommissionLog")->where('customer_id', $customer->zoho_ref_id)->get()
            ->map(function ($project) {
                $allOrders = 0;
                $invoices = $project->queries->map(function ($query) use (&$allOrders) {
                    if (!$query->activeInvoice) {
                        return [];
                    }
                    $activeInvoice = $query->activeInvoice;
                    $orders = $activeInvoice->estimate_detail->map(function ($estimate_detail) use (&$allOrders) {
                        $allOrders++;
                        return [
                            'id' => $estimate_detail->order->id,
                            'order_no' => $estimate_detail->order->order_ref,
                            'job_name' => $estimate_detail->heading,
                            'status' => $estimate_detail->order == null ? "In Process" : getOrderStatus($estimate_detail->order, true),
                            'last_updated' => $estimate_detail->order->updated_at->format('Y-m-d H:i:s'),
                        ];
                    });
                    $commission_earned = $activeInvoice->customer_payment_status_detail->map(function ($payment) {
                        return $payment->referralCommissionLog->amount ?? 0;
                    })->sum();
                    return [
                        'id' => $activeInvoice->id,
                        'inv_no' => $activeInvoice->inv_ref,
                        'commission_earned' => $commission_earned,
                        'orders' => $orders,
                    ];
                });
                return [
                    'id' => $project->id,
                    'project_name' => $project->project_name,
                    'project_no' => $project->project_no,
                    'created_at' => $project->created_at->format('F d, Y'),
                    'allOrders' => $allOrders,
                    'invoices' => $invoices,
                ];
            });
        $customerInfo = [
            'id' => $customer->id,
            'company_name' => $customer->company_name,
            'status' => $customerStatus["status"],
            'completedOrders' => $customerStatus["completedOrders"],
            'inProgress' => $customerStatus["inProgress"],
            "commission_earned" => $commission_earned,
            "projects" => $projects,
        ];
        return response()->json([
            'data' => $customerInfo,
        ], 200);
    }

    public function wallet(Request $request)
    {
        $referralId = $this->getReferralId($request);
        $availableBalance = $this->availableBalance($request, $referralId);
        $transactionHistory = $this->transactionHistory($request, $referralId);
        $data = array_merge($availableBalance, [
            'transactionHistory' => $this->applyPagination($request, $transactionHistory),
        ]);
        return response()->json([
            'data' => $data,
        ], 200);
    }
    public function payoutBankDetails(Request $request)
    {
        $referralId = $this->getReferralId($request);
        $referral = Referral::find($referralId);
        if (!$referral) {
            return response()->json([
                'message' => 'Referral not found',
            ], 404);
        }
        $payfrom = Bank::where('company_id', 1)
            ->where('active', 1)
            ->select(
                'id',
                'account_title',
                'name',
                \DB::raw('RIGHT(account_number, 4) as account_number')
            )
            ->first();
        $payto = ReferralBank::where('referral_id', $referralId)->where('status', 1)->get();
        return response()->json([
            'payfrom' => $payfrom,
            'payto' => $payto,
        ], 200);
    }

    public function payoutRequest(Request $request)
    {
        $referralId = $this->getReferralId($request);
        $referral = Referral::find($referralId);
        if (!$referral) {
            return response()->json([
                'message' => 'Referral not found',
            ], 404);
        }
        $availableBalance = $this->availableBalance($request, $referralId);
        $max = $availableBalance["availableBalance"];
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:1|max:' . $max,
            'payto_id' => 'required|exists:referral_banks,id',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 400);
        }
        $payOutRequest = new ReferralPayoutRequest();
        $payOutRequest->referral_id = $referralId;
        $payOutRequest->amount = $request->amount;
        $payOutRequest->pay_to_bank_id = $request->payto_id;
        $payOutRequest->save();
        return response()->json([
            'status' => 'success',
            'message' => 'Payout request submitted successfully',
        ], 200);
    }

    public function getCustomerStatus($orders)
    {
        $ordersCount = $orders->countBy('new_status');
        $completedOrders = $ordersCount[3] ?? 0;
        $inProgress = $ordersCount[0] ?? 0;
        $customerStatus = 'inactive';
        if ($inProgress > 0) {
            $customerStatus = 'active';
        } else {
            if ($completedOrders > 0) {
                $lastCompletedOrderTime = $orders->where('new_status', 3)->max('created_at');
                if ($lastCompletedOrderTime->diffInDays(Carbon::now()) <= 30) {
                    $customerStatus = 'active';
                }
            }
        }

        return [
            'status' => $customerStatus,
            'completedOrders' => $completedOrders,
            'inProgress' => $inProgress,
        ];
    }



    public function getInvoices(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);
        $dateRange = $this->getDateRange($request);
        $invoices = Invoice::with([
            'querymain:id,ref_order_id,job_date,project_id',
            'querymain.project:id,project_no,project_name',
            'estimate_detail:id,invoice_id,heading',
        ])
            ->select('id', 'date', 'customer_id', 'created_at', 'status')
            ->whereIn('status', [2])
            ->whereIn('customer_id', $customerIds)

            ->whereBetween('created_at', $dateRange)

            ->orderBy('created_at', 'desc')->get();


        foreach ($invoices as $invoice) {
            $project = $invoice->querymain->project->project_no ?? "";
            $name = $invoice->estimate_detail->pluck('heading')->implode(', ');
            $total = $invoice->total ?? 0;
            $status = "Approved";
            $data[] = [
                'id' => $invoice->id,
                'project_no' => $project,
                'name' => $name,
                'total' => $total,
                'status' => $status,
            ];
        }

        return response()->json([
            'data' => $data,
        ], 200);
    }

    public function pastOrders(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);

        $orders = UsCustomerOrder::with([
            'order_takingDetail:id,us_customer_order_id,job_name',
            'sku_name_all:id,name,qty,order_id',
            'customer:id,company_name'
        ])
            ->select('id', 'ref_order_id', 'customer_id', 'is_delivered', 'delivery_date')
            ->whereIn('customer_id', $customerIds)
            ->where('is_delivered', 1)
            ->where('new_status', 3)
            ->whereNotNull('delivery_date')
            ->orderBy('created_at', 'desc')->get()->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_name' => $order->ref_order_id . " - " . $order->order_takingDetail->first()->job_name,
                    'customer_name' => $order->customer->company_name,
                    'items' => $order->sku_name_all->count(),
                    'delivery_date' => date('F d, Y', strtotime($order->delivery_date)),
                ];
            });
        return response()->json([
            'count' => $orders->count(),
            'data' => $orders,
        ], 200);
    }

    public function orderDetail(Request $request, $orderId)
    {
        // $customerIds = $this->getCustomerIds($request);

        $orders = UsCustomerOrder::with([
            'order_takingDetail:id,us_customer_order_id,job_name',
            'sku_name_all:id,name,qty,order_id',
            'customer:id,company_name',
            'inv_detail:id,invoice_id,query_detail_id,json,order_no,unit_quantity',
            'inv_detail.invoice_main:id,date,po_num',
            'inv_detail.invoice_main.querymain:id,project_id',
            'inv_detail.invoice_main.querymain.project:id,project_no',
        ])
            ->select('id', 'ref_order_id', 'job_date', 'customer_id', 'invoice_detail_id', 'delivery_date')
            // ->whereIn('customer_id', $customerIds)
            // ->where('is_delivered', 1)
            ->where('id', $orderId)
            ->where('new_status', 3)
            // ->whereNotNull('delivery_date')
            ->orderBy('created_at', 'desc')->get()->map(function ($order) {
                $detail = $order->inv_detail->MainRfqQueryDetail;
                // if(!$detail){continue;}
                $finishing = getFinishesFromQueryDetail($detail);
                $extra_finishes = getExtraFinishesFromQueryDetail($detail);
                $material = getMaterialFromQueryDetail($detail);
                $noOfSku = $detail->no_of_qty;
                $dimensions = implode(' x ', json_decode($detail->dimension));
                $turnaround_time = $detail->time ?? "N/A";
                $invoiceId = $order->inv_detail->invoice_main->id;
                $encodedInvoiceId = encodeInvoiceId($invoiceId);
                $skus = $order->sku_name_all->map(function ($sku) {
                    return [
                        'id' => $sku->id,
                        'name' => $sku->name,
                        'qty' => $sku->qty,
                    ];
                });
                $orderDetail = compact('finishing', 'extra_finishes', 'material', 'noOfSku', 'dimensions', 'turnaround_time', 'skus');
                $projectNo = $order->inv_detail->invoice_main->querymain->project->project_no ?? "";
                return array_merge([
                    'id' => $order->id,
                    'order_no' => $order->order_ref,
                    'invoice_no' => $order->inv_detail->invoice_main->inv_ref,
                    'invoice_link' => url("view-invoice/$encodedInvoiceId"),
                    'project_no' => $projectNo,
                    'order_name' => $order->ref_order_id . " - " . $order->order_takingDetail->first()->job_name,
                    'customer_name' => $order->customer->company_name,
                    'items' => $order->sku_name_all->count(),
                    'delivery_date' => date('F d, Y', strtotime($order->delivery_date)),
                ], $orderDetail);
            });
        return response()->json([
            'count' => $orders->count(),
            'data' => $orders,
        ], 200);
    }

    public function orderDetailData($order, $otherDetails)
    {
        $pdf = $otherDetails['pdf'];
        $project = $otherDetails['project'];
        $invoice = $otherDetails['invoice'];
        $customer = @$otherDetails['customer'];

        $invoiceId = $invoice->id;
        $encodedInvoiceId = encodeInvoiceId($invoiceId);

        $data = [
            'order_no'      => $order->order_ref,
            'name' => @$pdf->name ?? '',
            'status' => getOrderStatus($order, true),
            'last_updated' => $order->updated_at,
            'quantity' => array_sum(json_decode($order->customer_qty) ?? []),
            'quantity_delivered' => array_sum(json_decode($order->sku_qty) ?? []),
            'no_of_sku' => $order->sku_name_all->count(),
            'tracking_link' => url('admin/us-shipment-trackings'),
            'design_file' => $pdf->file,
            'invoice_id' => $invoice->id,
            'invoice_date' => $invoice->date,
            'invoice_amount' => $invoice->total,
            'invoice_link' => url("view-invoice/{$encodedInvoiceId}"),
            'project_id' => $project->id,
            'customer_id' => @$customer->id

        ];
        // dd($data);

        $search = @$_REQUEST['search'] ?? '';
        $matches = true;
        if (!empty($search)) {
            $searchLower = strtolower(trim($search));
            $matches = false;

            // Search in all detail fields
            $fieldsToSearch = [
                'order_no',
                'name',
                'status',
                'invoice_id',
                'status'
            ];

            foreach ($fieldsToSearch as $field) {
                $value = $data[$field] ?? '';
                if (stripos((string)$value, $searchLower) !== false) {
                    $matches = true;
                    break;
                }
            }
        }
        return $matches ? $data : [];
    }

    public function getReferralId($request)
    {
        return 2;
    }

    public function getDateRange($request)
    {

        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subMonth()->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();
        // return ["2000-01-01 00:00:00", "2026-1-16 23:59:59"];
        return [$dateFrom, $dateTo];
    }
    public function getShipmentAddresses(Request $request)
    {

        $customerIds = $this->getCustomerIds($request);
        $shipmentAddresses = CustomerShipTo::whereIn('customer_id', $customerIds)->get();
        return response()->json([
            'count' => $shipmentAddresses->count(),
            'data' => $shipmentAddresses,
        ], 200);
    }

    public function getQuoteDetails(Request $request, $queryId)
    {

        $query = UsCustomerOrderLastest::find($queryId);
        $queryDetails = [];
        $customerName = $query->customer->company_name;
        foreach ($query->order_Detail as $detail) {

            $job_name = $detail->job_name;
            $noOfSku = $detail->no_of_qty;
            $turnaround_time = $detail->time ?? "N/A";
            $shipping =  $detail->ups_service == 5 || @$detail->ups_service == 10 ? $detail->shipmentService->service : 'DAP (Delivered At Place)';
            $stock = getMaterialFromQueryDetail($detail);
            $dimensions = implode(' x ', json_decode($detail->dimension));
            $finishing = getFinishesFromQueryDetail($detail);
            $extra_finishes = getExtraFinishesFromQueryDetail($detail);
            $pricing = [];
            $selected_tiers = json_decode($detail->selected_tiers) ?? [1, 2, 3];
            foreach ($selected_tiers as $tier) {
                $qtyColumn = 'sku_qty' . $tier;
                $qty = array_sum(json_decode($detail->$qtyColumn));

                $unit_priceColumn = 'final_unit_price1' . $tier;
                $unit_cost = $detail->uniunit_priceColumn;
                if ($unit_cost == null) {
                    $unit_priceColumn = 'unit_cost' . $tier;
                    $unit_cost = $detail->$unit_priceColumn;
                }

                $total_price = round($unit_cost * $qty);
                $pricing[$tier] = compact('qty', 'unit_cost', 'total_price');
            }
            $queryDetails[] = compact('job_name', 'noOfSku', 'turnaround_time', 'shipping', 'stock', 'dimensions', 'finishing', 'extra_finishes', 'pricing');
        }
        $data = [
            "query_no" => $query->order_ref,
            "created_at" => $query->created_at->format('F d, Y'),
            "status" => $query->activeInvoice ? "Approved" : "Pending",
            "rep" => $query->sale_represent->name,
            "customerName" => $customerName,
            "query_details" => $queryDetails,
        ];
        // $data = compact('customerName','queryDetails');
        return response()->json([
            'data' => $data,
        ], 200);
    }

    public function getInvoiceDetails(Request $request, $invoiceId)
    {

        $invoice = Invoice::find($invoiceId);
        $invoiceDetails = [];
        $customerName = $invoice->customer->company_name;
        foreach ($invoice->estimate_detail as $estimate_detail) {
            $detail = $estimate_detail->MainRfqQueryDetail;

            $job_name = $detail->job_name;
            $noOfSku = $detail->no_of_qty;
            $turnaround_time = $detail->time ?? "N/A";
            $shipping =  $detail->ups_service == 5 || @$detail->ups_service == 10 ? $detail->shipmentService->service : 'DAP (Delivered At Place)';
            $stock = getMaterialFromQueryDetail($detail);
            $dimensions = implode(' x ', json_decode($detail->dimension));
            $finishing = getFinishesFromQueryDetail($detail);
            $extra_finishes = getExtraFinishesFromQueryDetail($detail);
            $quantity = $estimate_detail->unit_quantity;
            $unit_cost = $estimate_detail->unit_price;
            $total = $estimate_detail->line_total;
            $invoiceDetails[] = compact('job_name', 'noOfSku', 'turnaround_time', 'shipping', 'stock', 'dimensions', 'finishing', 'extra_finishes', 'quantity', 'unit_cost', 'total');
        }
        $paymentStatus = ["Not Paid", "Partially Paid", "Fully Paid"];

        $billing = [
            "customer_name" => $invoice->customer->name,
            "company_name" => $invoice->customer->name,
            "billing_address" => $invoice->customer->complete_address,
            "shipping_address" => $invoice->customer_ship_to->complete_address,
            "phone" => $invoice->customer->phone_no,
        ];

        $data = [
            "invoice_no" => $invoice->id,
            "created_at" => $invoice->created_at->format('F d, Y'),
            "status" => $paymentStatus[$invoice->payment_status],
            "rep" => $invoice->sale_person_name->name,
            "customerName" => $customerName,
            "total_amount" => $invoice->total,
            "billing" => $billing,
            "invoiceDetails" => $invoiceDetails,

        ];
        // $data = compact('customerName','queryDetails');
        return response()->json([
            'data' => $data,
        ], 200);
    }

    public function profile(Request $request)
    {
        $referralId = $this->getReferralId($request);

        $referral = Referral::find($referralId);
        if (!$referral) {
            return response()->json([
                'message' => 'Referral not found',
            ], 404);
        }
        $data = [
            "id" => $referral->id,
            "name" => $referral->name,
            "role" => "Business Associate",
            "email" => $referral->email,
            "phone" => $referral->phone,
            "country" => $referral->country
        ];
        return response()->json([
            'referral' => $data,
        ], 200);
    }
    public function associates(Request $request)
    {
        $referralId = $this->getReferralId($request);

        $referral = Referral::with([
            'firstCustomer:id,referral_id,sale_representative,company_id,referral_commission',
            'firstCustomer.company:id,name',
            'firstCustomer.representative_name:id,name'
        ])->find($referralId);

        if (!$referral) {
            return response()->json([
                'message' => 'Referral not found',
            ], 404);
        }
        if (!$referral->firstCustomer) {
            return response()->json([
                'message' => 'Referal Customer not found',
            ], 404);
        }
        if (!$referral->firstCustomer->company) {
            return response()->json([
                'message' => 'Associate Company not found',
            ], 404);
        }
        if (!$referral->firstCustomer->representative_name) {
            return response()->json([
                'message' => 'Associate Representative not found',
            ], 404);
        }
        $data = [
            "id" => $referral->id,
            "associate_company" => $referral->firstCustomer->company->name,
            "code" => $referral->referral_code,
            "sale_rep" => $referral->firstCustomer->representative_name->name,
            "commission" => $referral->firstCustomer->referral_commission
        ];
        return response()->json([
            'data' => $data,
        ], 200);
    }
    public function paymentMethods(Request $request)
    {
        $referralId = $this->getReferralId($request);

        $referral = Referral::with([
            'referralBanks'
        ])->find($referralId);

        if (!$referral) {
            return response()->json([
                'message' => 'Referral not found',
            ], 404);
        }
        return response()->json([
            'data' => $this->applyPagination($request, $referral->referralBanks),
        ], 200);
    }

    public function addPaymentMethod(Request $request)
    {
        $referralId = $this->getReferralId($request);
        $validator = Validator::make($request->all(), [
            'bank_name' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_no' => 'required|string|max:255',
            'iban' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => $validator->errors()->first(),
            ], 400);
        }

        $referralBank = new ReferralBank();
        $referralBank->referral_id = $referralId;
        $referralBank->bank_name = $request->bank_name;
        $referralBank->account_name = $request->account_name;
        $referralBank->account_no = $request->account_no;
        $referralBank->iban = $request->iban;
        $referralBank->status = 1;
        $referralBank->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Payment method added successfully',
            'data' => $referralBank,
        ], 200);
    }

    public function changePaymentMethodStatus(Request $request, $id)
    {
        $referralId = $this->getReferralId($request);
        $referralBank = ReferralBank::where('id', $id)->where('referral_id', $referralId)->first();

        if (!$referralBank) {
            return response()->json([
                'message' => 'Payment method not found',
            ], 404);
        }

        $referralBank->status = $referralBank->status == 1 ? 0 : 1;
        $referralBank->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Status changed successfully',
            'data' => $referralBank,
        ], 200);
    }

    /**
     * Slice items when ?page= and/or ?perPage= are present.
     * Response shape stays the same — only list length changes.
     */
    protected function applyPagination(Request $request, $items)
    {
        $collection = collect($items)->values();

        if (!$request->filled('page') && !$request->filled('perPage') && !$request->filled('per_page')) {
            return $collection;
        }

        $page = max(1, (int) $request->input('page', 1));
        $perPage = (int) $request->input('perPage', $request->input('per_page', 15));
        $perPage = max(1, min(100, $perPage > 0 ? $perPage : 15));

        return $collection->forPage($page, $perPage)->values();
    }
}
