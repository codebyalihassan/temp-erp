<?php

namespace App\Http\Controllers\API;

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
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CustomerAppController extends Controller
{
    public function projectBrowse(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);
        $customerZohoIds = Customer::whereIn('id', $customerIds)->pluck("id", "zoho_ref_id")->toArray();

        $dateRange = $this->getDateRange($request);
        $search = $request->search;
        $data = [];
        $withQueries = [
            'queries:id,status_order,project_id',
            'queries.main_invoices:id,po_num,status,date,total',
            'queries.main_invoices.estimate_detail:id,invoice_id',
            'zohoCustomers:id,company_name,zoho_ref_id'
        ];

        $totalOrders = $totalInvoices = $activeProjects = 0;
        $closedStages = ['Closed Lost', 'Closed Lost to Competition', 'Project Complete'];

        $customerproject = Project::with($withQueries)
            ->select(
                'id',
                'po_no',
                'project_no',
                'project_name',
                'stage',
                'projectdetail',
                'customer_id',
                'created_at'
            )
            ->whereIn('customer_id', array_keys($customerZohoIds))

            ->whereBetween('created_at', $dateRange)
            ->orderBy('created_at', 'desc')->get();
        foreach ($customerproject as $key => $project) {
            if (!in_array($project->stage, $closedStages)) {
                $activeProjects++;
            }
            $customerId = $customerZohoIds[$project->customer_id] ?? null;
            $customer = $customerId
                ? $project->zohoCustomers->where('id', $customerId)->first()
                : null;
            $details = [];
            // Count ALL approved invoice line items for this project (do not overwrite per invoice).
            $orders = 0;
            foreach ($project->queries as $query) {
                foreach ($query->main_invoices as $invoice) {
                    if ((int) $invoice->status === 2) {
                        $totalInvoices++;
                        $lineCount = $invoice->estimate_detail->count();
                        $orders += $lineCount;
                        $totalOrders += $lineCount;
                    }
                }
            }


            $projectData = [
                'id' => $project->id,
                'project_id'      => "PO - " . $project->id,
                'customer_po_num' => $project->po_no,
                'project_no' => $project->project_no,
                'project_name' => $project->project_name,
                'stage' => $project->stage,
                'projectdetail' => $project->projectdetail,
                'date' => $project->created_at ? $project->created_at->format('F d, Y') : null,
                'created_at' => $project->created_at ? $project->created_at->format('F d, Y') : null,
                'customer_id' => $customerId,
                'customer_name' => ($customer ? $customer->company_name : null) ?? optional(Customer::find($customerId))->company_name ?? '',
                'progress' => rand(0, 100),
                'orders' => $orders,
            ];

            // Apply search filter on project level if search term is provided

            $fieldsToSearch = [
                'project_name',
                'customer_name',
                'stage'
            ];


            if (!empty($search)) {
                $searchLower = strtolower(trim($search));
                $matches = $details ? true : false;
                if (!$matches) {
                    foreach ($fieldsToSearch as $field) {
                        if (stripos($projectData[$field] ?? '', $searchLower) !== false) {
                            $matches = true;
                            break;
                        }
                    }
                }
                // Only add to data if search matches
                if ($matches) {
                    $data[] = $projectData;
                }
            } else {
                // No search term, add all projects
                $data[] = $projectData;
            }
        }

        // Stage-wise count from returned data
        $stageCounts = [];
        foreach ($data as $row) {
            $stage = $row['stage'] ?? '';
            $stageKey = $stage === '' || $stage === null ? 'Unknown' : (string) $stage;
            $stageCounts[$stageKey] = ($stageCounts[$stageKey] ?? 0) + 1;
        }
        ksort($stageCounts);

        $totalCount = count($data);
        $data = $this->applyPagination($request, $data);

        return response()->json([
            'count' => $totalCount,
            'active_projects' => $activeProjects,
            'total_orders' => $totalOrders,
            'invoices' => $totalInvoices,
            'stage_wise_count' => $stageCounts,
            'data' => $data,
        ], 200);
    }

    public function projectDetails(Request $request, $id)
    {
        $customerIds = $this->getCustomerIds($request);
        $customerZohoIds = Customer::whereIn('id', $customerIds)->pluck("id", "zoho_ref_id")->toArray();

        $project = Project::with([
            'queries.main_invoices.estimate_detail.order.sku_name_all',
            'queries.main_invoices.estimate_detail.pdf_main',
            'customer:id,company_name,zoho_ref_id',
        ])->find($id);

        if (!$project) {
            return response()->json([
                'data' => [],
                'error' => 'Project not found',
            ], 404);
        }

        $allOrders = 0;

        // Same rule as project browse: approved invoices (status = 2) line-item count.
        $invoices = $project->queries->flatMap(function ($query) use (&$allOrders) {
            return $query->main_invoices
                ->where('status', 2)
                ->values()
                ->map(function ($activeInvoice) use (&$allOrders) {
                    $orders = $activeInvoice->estimate_detail->map(function ($estimate_detail) use (&$allOrders) {
                        $allOrders++;
                        $order = $estimate_detail->order;
                        $orderData = [
                            'id' => optional($order)->id,
                            'order_reference' => optional($order)->order_ref,
                            'order_no' => optional($order)->order_ref,
                            'job_name' => $estimate_detail->heading,
                            'status' => $order == null ? "In Process" : getOrderStatus($order, true),
                            'last_updated' => optional(optional($order)->updated_at)->format('Y-m-d H:i:s'),
                            'date' => optional(optional($order)->updated_at)->format('F d, Y'),
                            'quantity' => $order ? array_sum(json_decode($order->customer_qty) ?? []) : 0,
                            'quantity_delivered' => $order ? array_sum(json_decode($order->sku_qty) ?? []) : 0,
                            'no_of_sku' => $order ? $order->sku_name_all->count() : 0,
                        ];
                        if ($estimate_detail->pdf_main && $estimate_detail->pdf_main->file) {
                            $orderData['pdf_url'] = $estimate_detail->pdf_main->file;
                        }
                        return $orderData;
                    })->values();

                    $dateValue = $activeInvoice->date ?: $activeInvoice->created_at;

                    return [
                        'id' => $activeInvoice->id,
                        'invoice_reference' => $activeInvoice->inv_ref,
                        'invoice_no' => $activeInvoice->inv_ref,
                        'date' => $dateValue ? date('F d, Y', strtotime($dateValue)) : null,
                        'invoice_date' => $dateValue ? date('F d, Y', strtotime($dateValue)) : null,
                        'invoice_amount' => $activeInvoice->total,
                        'total' => $activeInvoice->total,
                        'orders' => $orders,
                    ];
                });
        })->values();

        $customerId = $customerZohoIds[$project->customer_id] ?? optional($project->customer)->id;

        $projectData = [
            "id" => $project->id,
            "name" => $project->project_name,
            "project_name" => $project->project_name,
            "project_no" => $project->project_no,
            "stage" => $project->stage,
            "date" => $project->created_at ? $project->created_at->format('F d, Y') : null,
            "created_at" => $project->created_at ? $project->created_at->format('F d, Y') : null,
            "customer_id" => $customerId,
            "customer_name" => optional($project->customer)->company_name,
            // Same key + meaning as /projects list (`orders`)
            "orders" => $allOrders,
            "invoices" => $invoices,
            "progress" => rand(0, 100)
        ];
        return response()->json([
            'data' => $projectData,
        ], 200);
    }




    public function getQuotes(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);
        $dateRange = $this->getDateRange($request);

        $quotes = UsCustomerOrderLastest::with([
            'project:id,project_no,project_name',
            'order_Detail:id,us_customer_order_id,job_name,final_price1',
            'activeInvoices:id,po_num,total',
        ])
            ->select('id', 'ref_order_id', 'job_date', 'project_id', 'customer_id', 'created_at', 'status_order')
            ->whereIn('customer_id', $customerIds)

            ->whereBetween('created_at', $dateRange)

            ->orderBy('created_at', 'desc')->get();


        foreach ($quotes as $quote) {
            $project = optional($quote->project)->project_no ?? "";
            $name = $quote->order_Detail->pluck('job_name')->implode(', ');
            if ($quote->activeInvoices->count() > 0) {
                $activeInvoice = $quote->activeInvoices->first();
                $total = $activeInvoice->total ?? 0;
                $status = "Approved";
            } else {
                $total = $quote->order_Detail->pluck('final_price1')->sum();
                $status = "Pending";
            }
            $data[] = [
                'id' => $quote->id,
                'quote_reference' => $quote->order_ref,
                'date' => $quote->created_at
                    ? $quote->created_at->format('F d, Y')
                    : ($quote->job_date ? date('F d, Y', strtotime($quote->job_date)) : null),
                'project_no' => $project,
                'name' => $name,
                'total' => $total,
                'status' => $status,
            ];
        }
        return response()->json([
            'data' => $this->applyPagination($request, $data ?? []),
        ], 200);
    }



    public function getEstimates(Request $request)
    {

        $customerIds = $this->getCustomerIds($request);
        $dateRange = $this->getDateRange($request);

        $estimateInvoices = UsEstimateInvoice::with([
            'querymain:id,ref_order_id,job_date,project_id',
            'querymain.project:id,project_no,project_name',
            'estimate_detail:id,invoice_id,heading,query_detail_id',
            'estimate_detail.query_detail:id,us_customer_order_id',
            'estimate_detail.query_detail.main:id,project_id',
            'estimate_detail.query_detail.main.project:id,project_no,project_name',
        ])
            // po_num is required for querymain; total must be selected or it always reads as 0
            ->select('id', 'date', 'customer_id', 'created_at', 'status', 'po_num', 'total')
            ->whereIn('status', [0, 2])
            ->whereIn('customer_id', $customerIds)

            ->whereBetween('created_at', $dateRange)

            ->orderBy('created_at', 'desc')->get();


        foreach ($estimateInvoices as $estimateInvoice) {
            $project = optional(optional($estimateInvoice->querymain)->project)->project_no
                ?? optional(
                    optional(
                        optional(
                            optional($estimateInvoice->estimate_detail->first())->query_detail
                        )->main
                    )->project
                )->project_no
                ?? "";
            $name = $estimateInvoice->estimate_detail->pluck('heading')->implode(', ');
            $total = $estimateInvoice->total ?? 0;
            $status = $estimateInvoice->status == 0 ? "Pending" : "Approved";
            $dateValue = $estimateInvoice->date ?: $estimateInvoice->created_at;
            $data[] = [
                'id' => $estimateInvoice->id,
                'estimate_reference' => $estimateInvoice->inv_ref,
                'date' => $dateValue ? date('F d, Y', strtotime($dateValue)) : null,
                'project_no' => $project,
                'name' => $name,
                'total' => $total,
                'status' => $status,
            ];
        }
        return response()->json([
            'data' => $this->applyPagination($request, $data ?? []),
        ], 200);
    }



    public function getInvoices(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);
        $dateRange = $this->getDateRange($request);
        $invoices = Invoice::with([
            'querymain:id,ref_order_id,job_date,project_id',
            'querymain.project:id,project_no,project_name',
            'estimate_detail:id,invoice_id,heading,query_detail_id',
            'estimate_detail.query_detail:id,us_customer_order_id',
            'estimate_detail.query_detail.main:id,project_id',
            'estimate_detail.query_detail.main.project:id,project_no,project_name',
            'customer_payment_status_detail:id,invoice_id,amount',
        ])
            ->whereNotIn('po_num', ['manual', 'merge'])
            // po_num is required for querymain; total must be selected or it always reads as 0
            ->select('id', 'date', 'customer_id', 'created_at', 'status', 'po_num', 'total')
            ->whereIn('status', [2])
            ->whereIn('customer_id', $customerIds)

            ->whereBetween('created_at', $dateRange)

            ->orderBy('created_at', 'desc')->get();


        foreach ($invoices as $invoice) {
            $project = optional(optional($invoice->querymain)->project)->project_no
                ?? optional(
                    optional(
                        optional(
                            optional($invoice->estimate_detail->first())->query_detail
                        )->main
                    )->project
                )->project_no
                ?? "";
            $name = $invoice->estimate_detail->pluck('heading')->implode(', ');
            $total = $invoice->total ?? 0;
            $paidAmount = (float) $invoice->customer_payment_status_detail->sum('amount');
            $status = "Approved";
            $dateValue = $invoice->date ?: $invoice->created_at;
            $data[] = [
                'id' => $invoice->id,
                'invoice_reference' => $invoice->inv_ref,
                'date' => $dateValue ? date('F d, Y', strtotime($dateValue)) : null,
                'project_no' => $project,
                'name' => $name,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'status' => $status,
            ];
        }

        return response()->json([
            'data' => $this->applyPagination($request, $data ?? []),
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
            ->select('id', 'ref_order_id', 'job_date', 'customer_id', 'is_delivered', 'delivery_date', 'created_at')
            ->whereIn('customer_id', $customerIds)
            ->where('is_delivered', 1)
            ->where('new_status', 3)
            ->whereNotNull('delivery_date')
            ->orderBy('created_at', 'desc')->get()->map(function ($order) {
                $jobName = optional($order->order_takingDetail->first())->job_name ?? '';
                return [
                    'id' => $order->id,
                    'order_reference' => $order->order_ref,
                    'date' => $order->delivery_date
                        ? date('F d, Y', strtotime($order->delivery_date))
                        : ($order->created_at ? $order->created_at->format('F d, Y') : null),
                    'order_name' => $order->ref_order_id . " - " . $jobName,
                    'customer_name' => optional($order->customer)->company_name,
                    'items' => $order->sku_name_all->count(),
                    'delivery_date' => $order->delivery_date ? date('F d, Y', strtotime($order->delivery_date)) : null,
                ];
            });
        $totalCount = $orders->count();
        return response()->json([
            'count' => $totalCount,
            'data' => $this->applyPagination($request, $orders),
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
                $invDetail = $order->inv_detail;
                $detail = $invDetail ? $invDetail->MainRfqQueryDetail : null;
                if (!$detail) {
                    return null;
                }
                $finishing = getFinishesFromQueryDetail($detail);
                $extra_finishes = getExtraFinishesFromQueryDetail($detail);
                $material = getMaterialFromQueryDetail($detail);
                $noOfSku = $detail->no_of_qty ?? null;
                $dimensions = implode(' x ', json_decode($detail->dimension ?? '[]') ?: []);
                $turnaround_time = $detail->time ?? "N/A";
                $invoiceMain = optional($invDetail)->invoice_main;
                $invoiceId = optional($invoiceMain)->id;
                $encodedInvoiceId = $invoiceId ? encodeInvoiceId($invoiceId) : null;
                $skus = $order->sku_name_all->map(function ($sku) {
                    return [
                        'id' => $sku->id,
                        'name' => $sku->name,
                        'qty' => $sku->qty,
                    ];
                });
                $orderDetail = compact('finishing', 'extra_finishes', 'material', 'noOfSku', 'dimensions', 'turnaround_time', 'skus');
                $projectNo = optional(optional(optional($invoiceMain)->querymain)->project)->project_no ?? "";
                $jobName = optional($order->order_takingDetail->first())->job_name ?? '';
                return array_merge([
                    'id' => $order->id,
                    'order_reference' => $order->order_ref,
                    'order_no' => $order->order_ref,
                    'date' => $order->delivery_date ? date('F d, Y', strtotime($order->delivery_date)) : null,
                    'invoice_reference' => optional($invoiceMain)->inv_ref,
                    'invoice_no' => optional($invoiceMain)->inv_ref,
                    'invoice_link' => $encodedInvoiceId ? url("view-invoice/$encodedInvoiceId") : null,
                    'project_no' => $projectNo,
                    'order_name' => $order->ref_order_id . " - " . $jobName,
                    'customer_name' => optional($order->customer)->company_name,
                    'items' => $order->sku_name_all->count(),
                    'delivery_date' => $order->delivery_date ? date('F d, Y', strtotime($order->delivery_date)) : null,
                ], $orderDetail);
            })->filter()->values();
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

    public function getCustomerIds($request)
    {

        $role = strtolower(trim((string) ($request->role ?? 'customer')));
        $id = trim((string) ($request->id ?? $request->customer_id ?? ''));

        // Resolve customer ids by role: admin = all, ba = referral_id -> that referral's customers, customer = customer_id(s)
        $customerIds = [];
        if ($role === 'admin') {
            $customerIds = Customer::pluck('id')->toArray();
        } elseif ($role === 'ba') {
            $referralIds = array_filter(array_map('trim', explode(",", $id)));
            $customerIds = Customer::whereIn('referral_id', $referralIds)->pluck('id')->toArray();
            $customerIds = array_values(array_unique($customerIds));
        } elseif ($role === 'customer' && $id !== '') {
            $customerIds = array_values(array_filter(array_map('trim', explode(",", $id))));
        }

        $customerIds = [1122];
        return $customerIds;
    }

    public function getDateRange($request)
    {

        $dateFrom = $request->filled('date_from')
            ? Carbon::parse($request->date_from)->startOfDay()
            : Carbon::now()->subMonth()->startOfDay();
        $dateTo = $request->filled('date_to')
            ? Carbon::parse($request->date_to)->endOfDay()
            : Carbon::now()->endOfDay();
        return ["2000-01-01 00:00:00", "2026-1-16 23:59:59"];
        return [$dateFrom, $dateTo];
    }
    public function getShipmentAddresses(Request $request)
    {

        $customerIds = $this->getCustomerIds($request);
        $shipmentAddresses = CustomerShipTo::whereIn('customer_id', $customerIds)->get();
        $totalCount = $shipmentAddresses->count();
        return response()->json([
            'count' => $totalCount,
            'data' => $this->applyPagination($request, $shipmentAddresses),
        ], 200);
    }

    public function getQuoteDetails(Request $request, $queryId)
    {

        $query = UsCustomerOrderLastest::with([
            'customer:id,company_name',
            'sale_represent:id,name',
            'activeInvoice:id,po_num,total,status',
            'order_Detail',
        ])->find($queryId);

        if (!$query) {
            return response()->json([
                'data' => [],
                'error' => 'Quote not found',
            ], 404);
        }

        $queryDetails = [];
        $customerName = optional($query->customer)->company_name;
        foreach ($query->order_Detail as $detail) {

            $job_name = $detail->job_name;
            $noOfSku = $detail->no_of_qty;
            $turnaround_time = $detail->time ?? "N/A";
            $shipping = (@$detail->ups_service == 5 || @$detail->ups_service == 10)
                ? optional($detail->shipmentService)->service
                : 'DAP (Delivered At Place)';
            $stock = getMaterialFromQueryDetail($detail);
            $dimensions = implode(' x ', json_decode($detail->dimension ?? '[]') ?: []);
            $finishing = getFinishesFromQueryDetail($detail);
            $extra_finishes = getExtraFinishesFromQueryDetail($detail);
            $pricing = [];
            $selected_tiers = json_decode($detail->selected_tiers) ?? [1, 2, 3];
            foreach ($selected_tiers as $tier) {
                $qtyColumn = 'sku_qty' . $tier;
                $qty = array_sum(json_decode($detail->$qtyColumn ?? '[]') ?: []);

                $unit_priceColumn = 'final_unit_price' . $tier;
                $unit_cost = $detail->$unit_priceColumn ?? null;
                if ($unit_cost == null) {
                    $unit_priceColumn = 'unit_cost' . $tier;
                    $unit_cost = $detail->$unit_priceColumn;
                }

                $total_price = round(((float) $unit_cost) * ((float) $qty));
                $pricing[$tier] = compact('qty', 'unit_cost', 'total_price');
            }
            $queryDetails[] = compact('job_name', 'noOfSku', 'turnaround_time', 'shipping', 'stock', 'dimensions', 'finishing', 'extra_finishes', 'pricing');
        }
        $total = collect($queryDetails)->sum(function ($row) {
            $pricing = $row['pricing'] ?? [];
            if (!is_array($pricing) || empty($pricing)) {
                return 0;
            }
            $first = reset($pricing);

            return (float) ($first['total_price'] ?? 0);
        });
        if ($query->activeInvoice) {
            $total = (float) ($query->activeInvoice->total ?? $total);
        }

        $data = [
            "query_no" => $query->order_ref,
            "quote_reference" => $query->order_ref,
            "date" => $query->created_at ? $query->created_at->format('F d, Y') : null,
            "created_at" => $query->created_at ? $query->created_at->format('F d, Y') : null,
            "status" => $query->activeInvoice ? "Approved" : "Pending",
            "rep" => optional($query->sale_represent)->name,
            "customerName" => $customerName,
            "total" => $total,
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
        if($invoice == null){
            return response()->json([
                'data' => [],
                'error' => 'Invoice not found',
            ], 404);
        }
        $invoiceDetails = [];
        $customerName = optional($invoice->customer)->company_name;
        foreach ($invoice->estimate_detail as $estimate_detail) {
            $detail = $estimate_detail->MainRfqQueryDetail;
            if (!$detail) {
                continue;
            }

            $job_name = $detail->job_name ?? ($estimate_detail->heading ?? '');
            $noOfSku = $detail->no_of_qty ?? null;
            $turnaround_time = $detail->time ?? "N/A";
            $shipping = (@$detail->ups_service == 5 || @$detail->ups_service == 10)
                ? optional($detail->shipmentService)->service
                : 'DAP (Delivered At Place)';
            $stock = getMaterialFromQueryDetail($detail);
            $dimensions = implode(' x ', json_decode($detail->dimension ?? '[]') ?: []);
            $finishing = getFinishesFromQueryDetail($detail);
            $extra_finishes = getExtraFinishesFromQueryDetail($detail);
            $quantity = $estimate_detail->unit_quantity;
            $unit_cost = $estimate_detail->unit_price;
            $total = $estimate_detail->line_total;
            $invoiceDetails[] = compact('job_name', 'noOfSku', 'turnaround_time', 'shipping', 'stock', 'dimensions', 'finishing', 'extra_finishes', 'quantity', 'unit_cost', 'total');
        }
        $paymentStatus = ["Not Paid", "Partially Paid", "Fully Paid"];
        $paymentStatusLabel = $paymentStatus[$invoice->payment_status] ?? 'Not Paid';

        $billing = [
            "customer_name" => optional($invoice->customer)->name,
            "company_name" => optional($invoice->customer)->name,
            "billing_address" => optional($invoice->customer)->complete_address,
            "shipping_address" => optional($invoice->customer_ship_to)->complete_address,
            "phone" => optional($invoice->customer)->phone_no,
        ];

        $paidAmount = (float) $invoice->customer_payment_status_detail()->sum('amount');
        $dateValue = $invoice->date ?: $invoice->created_at;

        $data = [
            "invoice_no" => $invoice->id,
            "invoice_reference" => $invoice->inv_ref,
            "date" => $dateValue ? date('F d, Y', strtotime($dateValue)) : null,
            "created_at" => $invoice->created_at ? $invoice->created_at->format('F d, Y') : null,
            "status" => $paymentStatusLabel,
            "rep" => optional($invoice->sale_person_name)->name,
            "customerName" => $customerName,
            "total_amount" => $invoice->total,
            "paid_amount" => $paidAmount,
            "billing" => $billing,
            "invoiceDetails" => $invoiceDetails,

        ];
        // $data = compact('customerName','queryDetails');
        return response()->json([
            'data' => $data,
        ], 200);
    }
    
    public function shippingAddresses(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);
        $addresses = CustomerShipTo::whereIn('customer_id', $customerIds)->get();
        return response()->json([
            'data' => $this->applyPagination($request, $addresses),
        ], 200);
    }

    /**
     * Slice items when ?page= and/or ?perPage= are present.
     * Response shape stays the same — only `data` length changes.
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
