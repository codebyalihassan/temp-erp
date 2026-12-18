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
use App\Models\UsCustomerOrderLatestDetails;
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
use App\ReferralPayoutRequest;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminAppController extends Controller
{
    public function dashboard(Request $request)
    {
        $recentQueries = $this->getRecentQueries();
        $recentPayouts = $this->getRecentPayouts();
        $recentTasks = array_merge($recentQueries, $recentPayouts);
        krsort($recentTasks);
        $recentTasks = array_slice($recentTasks, 0, 5);
        $recentTasks = array_values($recentTasks);
        return response()->json([
            'pending_quotes' => count($recentQueries),
            'pending_payouts' => count($recentPayouts),
            'recent_tasks' => $recentTasks,
        ], 200);
    }
    public function getRecentPayouts($limit = null)
    {
        $recentTasks = [];
        $recentPayouts = ReferralPayoutRequest::where("status", 0)->orderBy("updated_at", "desc");
        if ($limit) {
            $recentPayouts = $recentPayouts->take($limit);
        }
        $recentPayouts = $recentPayouts->get();

        foreach ($recentPayouts as $payout) {
            $lastTime = $payout->updated_at->format('Y-m-d H:i:s');
            $recentTasks[$lastTime] = [
                'id' => $payout->id,
                'payout_no' => $payout->payout_ref,
                'referral_name' => $payout->referral->name,
                'amount' => $payout->amount,
                'last_time_updated' => $lastTime,
                'task_type' => 'payout'
            ];
        }
        return $recentTasks;
    }
    public function getRecentQueries()
    {
        $pendingQuoteStatuses = [2, 3];

        $recentQueries = UsCustomerOrderLastest::whereIn("status_order", $pendingQuoteStatuses)->get();
        $recentTasks = [];
        foreach ($recentQueries as $query) {
            $lastTime = $query->updated_at->format('Y-m-d H:i:s');
            $recentTasks[$lastTime] = [
                'id' => $query->id,
                'query_no' => $query->order_ref,
                'customer_name' => $query->customer->company_name,
                'last_time_updated' => $lastTime,
                'task_type' => 'query'
            ];
        }
        return $recentTasks;
    }

    public function search(Request $request)
    {
        $search = $request->search;

        $dateLesThan3Months = Carbon::now()->subMonths(1)->startOfDay();
        $approvedOrders = UsCustomerOrder::where("is_delivered", 1)->where("created_at", ">=", Carbon::now()->subMonths(6)->startOfDay())->pluck("order_no");
        $approvedQueryIds = UsCustomerOrderLatestDetails::whereIn("order_no", $approvedOrders)->pluck("us_customer_order_id")->unique();
        $onGoingProjects = UsCustomerOrderLastest::where('status_order', '!=', 6,)
            ->where("created_at", ">=", $dateLesThan3Months)
            ->whereNotIn("id", $approvedQueryIds)
            ->whereHas('project', function ($q) {
                $q->whereNotIn("stage", ["Project Complete", "Project Completed"]);
            })
            ->pluck("project_id")->unique();
        $activeCustomers = Project::whereIn("id", $onGoingProjects)->pluck("customer_id")->unique()->values();

        $customers = Customer::withCount("projects")->whereIn("zoho_ref_id", $activeCustomers);
        $customers->when($search, function ($q) use ($search) {
            $q->where("company_name", "like", "%$search%")
                ->orWhere("name", "like", "%$search%")
                ->orWhere("email", "like", "%$search%")
                ->orWhereHas("representative_name", function ($q) use ($search) {
                    $q->where("name", "like", "%$search%");
                });
        });
        if (!empty($request->customer_id)) {
            $customerIds = $this->getCustomerIdsFromRequest($request->customer_id);
            $customers->whereIn("id", $customerIds);
        }
        $customers = $customers->get()->map(function ($customer) {
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'company_name' => $customer->company_name,
                'projects_count' => $customer->projects_count,
            ];
        });
        return response()->json([
            'customer_count' => $customers->count(),
            'customers' => $customers,
        ], 200);
    }
    public function customers(Request $request)
    {
        $search = $request->search;

        $dateLesThan3Months = Carbon::now()->subMonths(1)->startOfDay();
        $approvedOrders = UsCustomerOrder::where("is_delivered", 1)->where("created_at", ">=", Carbon::now()->subMonths(6)->startOfDay())->pluck("order_no");
        $approvedQueryIds = UsCustomerOrderLatestDetails::whereIn("order_no", $approvedOrders)->pluck("us_customer_order_id")->unique();
        $onGoingProjects = UsCustomerOrderLastest::where('status_order', '!=', 6,)
            ->where("created_at", ">=", $dateLesThan3Months)
            ->whereNotIn("id", $approvedQueryIds)
            ->whereHas('project', function ($q) {
                $q->whereNotIn("stage", ["Project Complete", "Project Completed"]);
            })
            ->pluck("project_id")->unique();
        $activeCustomers = Project::whereIn("id", $onGoingProjects)->pluck("customer_id")->unique()->values();

        $customers = Customer::withCount("projects")->whereIn("zoho_ref_id", $activeCustomers);
        $customers->when($search, function ($q) use ($search) {
            $q->where("company_name", "like", "%$search%")
                ->orWhere("name", "like", "%$search%")
                ->orWhere("email", "like", "%$search%")
                ->orWhereHas("representative_name", function ($q) use ($search) {
                    $q->where("name", "like", "%$search%");
                });
        });
        if (!empty($request->customer_id)) {
            $customerIds = $this->getCustomerIdsFromRequest($request->customer_id);
            $customers->whereIn("id", $customerIds);
        }
        $customers = $customers->get()->map(function ($customer) {
            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'company_name' => $customer->company_name,
                'projects_count' => $customer->projects_count,
            ];
        });
        return response()->json([
            'customer_count' => $customers->count(),
            'customers' => $customers,
        ], 200);
    }


    public function customerProjects(Request $request, $customer_id)
    {
        $projects = $this->getProjects($request->search, $customer_id);
        return response()->json(["projects" => $projects]);
    }

    public function projects(Request $request)
    {
        $projects = $this->getProjects($request->search, $request->customer_id);
        return response()->json(["projects" => $projects]);
    }



    public function getProjects($search, $customer_id)
    {
        $limit = @$_REQUEST["limit"] ?? 10;

        $dateLesThan3Months = Carbon::now()->subMonths(1)->startOfDay();
        $approvedOrders = UsCustomerOrder::where("is_delivered", 1)->where("created_at", ">=", Carbon::now()->subMonths(6)->startOfDay())->pluck("order_no");
        $approvedQueryIds = UsCustomerOrderLatestDetails::whereIn("order_no", $approvedOrders)->pluck("us_customer_order_id")->unique();
        $onGoingProjects = UsCustomerOrderLastest::where('status_order', '!=', 6,)
            ->where("created_at", ">=", $dateLesThan3Months)
            ->whereNotIn("id", $approvedQueryIds)
            ->whereHas('project', function ($q) {
                $q->whereNotIn("stage", ["Project Complete", "Project Completed"]);
            })
            ->pluck("project_id")->unique();
        $projects = Project::whereIn("id", $onGoingProjects);
        if (!empty($search)) {
            // Find project IDs that have matching order_ref_no
            //check if search contains - teh get only first 

            $searchOrderRef = explode("-", $search)[0];
            $searchProjectIds = UsCustomerOrder::where('ref_order_id', 'like', "%$searchOrderRef%")
                ->whereHas('queryDetail.main')
                ->with('queryDetail.main:id,project_id')
                ->get()
                ->pluck('queryDetail.main.project_id')
                ->filter()
                ->unique()
                ->toArray();

            $projects->where(function ($query) use ($search, $searchProjectIds) {
                $query->where("project_name", "like", "%$search%")
                    ->orWhere("project_no", "like", "%$search%")
                    ->orWhereHas("customer", function ($q) use ($search) {
                        $q->where("company_name", "like", "%$search%")->orWhere("name", "like", "%$search%")->orWhere("email", "like", "%$search%");
                    })
                    ->orWhereHas("user", function ($q) use ($search) {
                        $q->where("name", "like", "%$search%");
                    });

                if (!empty($searchProjectIds)) {
                    $query->orWhereIn("id", $searchProjectIds);
                }
            });
        }
        if (!empty($customer_id)) {
            $customer_ids = $this->getCustomerIdsFromRequest($customer_id);
            $projects->whereHas("customer", function ($q) use ($customer_ids) {
                $q->whereIn("id", $customer_ids);
            });
        }
        $projectsData = $projects->with('customer')->orderBy("id", "desc")->limit($limit)->get();
        $projectIds = $projectsData->pluck('id')->toArray();
        $orderItemsByProject = [];

        UsCustomerOrder::with([
            "queryDetail:id,order_no,us_customer_order_id,job_name",
            "queryDetail.main:id,project_id"
        ])
            ->select("id", "ref_order_id", "new_status", "job_date", "order_no")
            ->whereHas("queryDetail.main", function ($q) use ($projectIds) {
                $q->whereIn("project_id", $projectIds);
            })
            ->where("new_status", "!=", 50)
            ->get()->map(function ($q) use (&$orderItemsByProject) {
                $projectId = $q->queryDetail->main->project_id ?? null;
                if ($projectId) {
                    if (!isset($orderItemsByProject[$projectId])) {
                        $orderItemsByProject[$projectId] = [];
                    }
                    $orderItemsByProject[$projectId][] = [
                        'id' => $q->id,
                        'order_ref_no' => $q->order_ref,
                        'job_name' => $q->queryDetail->job_name ?? null,
                    ];
                }
            });

        return $projectsData->map(function ($project) use ($orderItemsByProject) {
            return [
                'id' => $project->id,
                'name' => $project->project_name,
                'stage' => $project->stage,
                'customer_id' => $project->customer->id ?? null,
                'customer_name' => $project->customer->company_name ?? null,
                'project_no' => $project->project_no,
                'orderItems' => $orderItemsByProject[$project->id] ?? [],
            ];
        });
    }


    public function getCustomerIdsFromRequest($customer_id)
    {
        $customer_ids = $customer_id;
        if (!is_array($customer_ids)) {
            if (strpos($customer_ids, ",") !== false) {
                $customer_ids = explode(",", $customer_ids);
            } else {
                $customer_ids = [$customer_ids];
            }
        }
        return $customer_ids;
    }


    public function quotes(Request $request)
    {
        $pendingQuoteStatuses = range(0, 5);
        if (!empty($request->pending_approval)) {
            $pendingQuoteStatuses = [2, 3];
        }
        $getDetails = $request->getDetails == 1;
        $limit = $request->limit ?? 20;
        $with = ['customer:id,company_name'];
        if ($getDetails) {
            $with = array_merge($with, [
                'order_Detail:id,us_customer_order_id,job_name,image,board_id',
                'order_Detail.usOrderdelImg:id,img_name',
                'order_Detail.material:id,product_name'
            ]);
        }
        $recentQueries = UsCustomerOrderLastest::with($with)->select('id', 'ref_order_id', 'customer_id', 'status_order', 'created_at', 'updated_at')
            ->whereIn("status_order", $pendingQuoteStatuses);
        if (!empty($request->search)) {
            $search = $request->search;
            $searchOrderRef = explode("-", $search)[0];
            $recentQueries->where(function ($mainQ) use ($search, $searchOrderRef, $getDetails) {
                $mainQ->where('ref_order_id', 'like', "%$searchOrderRef%")
                    ->when($getDetails, function ($subQ) use ($search) {
                        $subQ->orWhereHas("order_Detail", function ($q) use ($search) {
                            $q->where("job_name", "like", "%{$search}%")
                                ->orWhereHas("usOrderdelImg", function ($q) use ($search) {
                                    $q->where("img_name", "like", "%{$search}%");
                                })
                                ->orWhereHas("material", function ($q) use ($search) {
                                    $q->where("product_name", "like", "%{$search}%");
                                });
                        });
                    });
            });
        }

        $recentQueries = $recentQueries->orderBy("updated_at", "desc")->limit($limit)->get()->map(function ($query) use ($getDetails) {
            if ($getDetails) {
                $details = $query->order_Detail->map(function ($detail) {
                    return [
                        'id' => $detail->id,
                        'job_name' => $detail->job_name,
                        'product' => $detail->usOrderdelImg->img_name ?? 'N/A',
                        'material' => $detail->material->product_name ?? 'N/A'
                    ];
                });
            } else {
                $details = [];
            }
            return [
                'id' => $query->id,
                'query_no' => $query->order_ref,
                'customer_name' => $query->customer->company_name ?? 'N/A',
                'last_time_updated' => $query->updated_at->format('Y-m-d H:i:s'),
                'details' => $details,
                'task_type' => 'query'
            ];
        });
        return response()->json([
            'quotes' => $recentQueries,
        ], 200);
    }

    public function projectDetails(Request $request, $id)
    {
        $customerIds = $this->getCustomerIds($request);
        $customerZohoIds = Customer::whereIn('id', $customerIds)->pluck("id", "zoho_ref_id")->toArray();

        $dateRange = $this->getDateRange($request);


        $project = Project::find($id);
        $allOrders = 0;

        $invoices = $project->queries->map(function ($query) use (&$allOrders) {
            if (!$query->activeInvoice) {
                return [];
            }
            $activeInvoice = $query->activeInvoice;
            $order = $activeInvoice->estimate_detail->map(function ($estimate_detail) use (&$allOrders) {
                $allOrders++;
                $order_Data = [
                    'id' => $estimate_detail->order->id,
                    'order_no' => $estimate_detail->order->order_ref,
                    'job_name' => $estimate_detail->heading,
                    'status' => $estimate_detail->order == null ? "In Process" : getOrderStatus($estimate_detail->order, true),
                    'last_updated' => $estimate_detail->order->updated_at->format('Y-m-d H:i:s'),
                    'quantity' => array_sum(json_decode($estimate_detail->order->customer_qty) ?? []),
                    'quantity_delivered' => array_sum(json_decode($estimate_detail->order->sku_qty) ?? []),
                    'no_of_sku' => $estimate_detail->order->sku_name_all->count(),
                ];
                if ($estimate_detail->pdf_main && $estimate_detail->pdf_main->file) {
                    $order_Data['pdf_url'] = $estimate_detail->pdf_main->file;
                }
                return $order_Data;
            });
            return [
                'id' => $activeInvoice->id,
                "invoice_no" => $activeInvoice->inv_ref,
                "invoice_date" => $activeInvoice->date,
                "invoice_amount" => $activeInvoice->total,
                "orders" => $order,
            ];
        })->filter();

        $projectData = [
            "id" => $project->id,
            "name" => $project->project_name,
            "project_no" => $project->project_no,
            "stage" => $project->stage,
            "created_at" => $project->created_at->format('Y-m-d H:i:s'),
            "customer_id" => $project->customer->id,
            "customer_name" => $project->customer->company_name,
            "order_items" => $allOrders,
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
            $project = $quote->project->project_no ?? "";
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



    public function getEstimates(Request $request)
    {

        $customerIds = $this->getCustomerIds($request);
        $dateRange = $this->getDateRange($request);

        $estimateInvoices = UsEstimateInvoice::with([
            'querymain:id,ref_order_id,job_date,project_id',
            'querymain.project:id,project_no,project_name',
            'invoice:id,total,date',
            'estimate_detail:id,invoice_id,heading',
        ])
            ->select('id', 'date', 'customer_id', 'created_at', 'status')
            ->whereIn('status', [0, 2])
            ->whereIn('customer_id', $customerIds)

            ->whereBetween('created_at', $dateRange)

            ->orderBy('created_at', 'desc')->get();


        foreach ($estimateInvoices as $estimateInvoice) {
            $project = $estimateInvoice->querymain->project->project_no ?? "";
            $name = $estimateInvoice->estimate_detail->pluck('heading')->implode(', ');
            $total = $estimateInvoice->total ?? 0;
            $status = $estimateInvoice->status == 0 ? "Pending" : "Approved";
            $data[] = [
                'id' => $estimateInvoice->id,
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



    public function getInvoices(Request $request)
    {
        $dateRange = $this->getDateRange($request);
        $limit = @$_REQUEST["limit"] ?? 20;
        $invoices = Invoice::with([
            'rfq:id,ref_order_id,job_date,project_id',
            'rfq.project:id,project_no,project_name',
            'estimate_detail:id,invoice_id,heading',
        ])
            ->select('id', 'date', 'customer_id', 'created_at', 'status','po_num','total')
            ->whereIn('status', [2])->whereNotIn('po_num',["merge"])
            ->whereBetween('created_at', $dateRange)

            ->orderBy('created_at', 'desc')->limit($limit)->get();


        foreach ($invoices as $invoice) {
            $project = $invoice->rfq->project->project_no ?? "";
            $name = $invoice->estimate_detail->pluck('heading')->implode(', ');
            $total = $invoice->total ?? 0;
            $status = "Approved";
            $data[] = [
                'id' => $invoice->id,
                'project_no' => $project,
                'name' => $name,
                'total' => $total,
                'status' => $status,
                'invoice_type' => $invoice->po_num == "manual" ? "manual" : "invoice",
            ];
        }

        return response()->json([
            'data' => $data,
        ], 200);
    }

    public function getAllOrders(Request $request)
    {
        $customerIds = $this->getCustomerIds($request);
        $search = $request->search;
        $limit = $request->limit ?? 20;

        $orders = UsCustomerOrder::with([
            'detail:id,us_customer_order_id,job_name',
            'customer:id,company_name'
        ])
            ->select('id', 'ref_order_id', 'customer_id', 'is_delivered', 'delivery_date', 'job_date', 'new_status','ship_status','qc_approve',DB::raw('(SELECT COUNT(*) FROM order_sku_names WHERE order_id = id) as sku_name_all_count'))
            // ->whereIn('customer_id', $customerIds)
            // ->where('is_delivered', 1)
            ->where('new_status', 3)
            ->whereNotNull('delivery_date')
            ->when(!empty($search), function ($q) use ($search) {
                $q->where(function ($mainQ) use ($search) {
                    $mainQ->where('ref_order_id', 'like', "%{$search}%")
                        ->orWhereHas('order_takingDetail', function ($q) use ($search) {
                            $q->where('job_name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('customer', function ($q) use ($search) {
                            $q->where('company_name', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($order) {
                return [
                    'id' => $order->id,
                    'order_no' => $order->order_ref,
                    'job_name' => $order->detail->job_name,
                    'customer_name' => $order->customer->company_name ?? 'N/A',
                    'items' => $order->sku_name_all_count,
                    'delivery_date' => date('F d, Y', strtotime($order->delivery_date)),
                    'status' => getOrderStatus($order,true)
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
            'detail:id,us_customer_order_id,job_name',
            'sku_name_all:id,name,qty,order_id',
            'customer:id,company_name',
            'sale_represent:id,name',
            'inv_detail:id,invoice_id,query_detail_id,json,order_no,unit_quantity',
            'inv_detail.invoice_main:id,date,po_num',
            'inv_detail.invoice_main.querymain:id,project_id',
            'inv_detail.invoice_main.querymain.project:id,project_no',
        ])
            ->select('id', 'ref_order_id', 'job_date', 'customer_id', 'invoice_detail_id', 'delivery_date','sale_rep','customer_qty')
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
                $customerQty = json_decode($order->customer_qty);
                $skus = $order->sku_name_all->map(function ($sku, $key) use ($customerQty) {
                    return [
                        'id' => $sku->id,
                        'name' => $sku->name,
                        'qty' => $sku->qty,
                        'customer_qty' => $customerQty[$key] ?? 0
                    ];
                });
                $orderDetail = compact('finishing', 'extra_finishes', 'material', 'noOfSku', 'dimensions', 'turnaround_time', 'skus');
                $projectNo = $order->inv_detail->invoice_main->querymain->project->project_no ?? "";
                return array_merge([
                    'id' => $order->id,
                    'order_no' => $order->order_ref,
                    'order_date' => $order->job_date,
                    'invoice_no' => $order->inv_detail->invoice_main->inv_ref,
                    'invoice_link' => url("view-invoice/$encodedInvoiceId"),
                    'project_no' => $projectNo,
                    'order_name' => $order->ref_order_id . " - " . $order->detail->job_name,
                    'job_name' => $order->detail->job_name,
                    'sale_rep' => $order->sale_represent->name,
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
                $unit_cost = $detail->$unit_priceColumn;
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
            "company_name" => $invoice->customer->company_name,
            "billing_address" => $invoice->customer->complete_address,
            "shipping_address" => $invoice->customer_ship_to->complete_address,
            "phone" => $invoice->customer->phone_no,
        ];

        $data = [
            "invoice_no" => $invoice->id,
            "created_at" => $invoice->created_at->format('F d, Y'),
            "status" => $paymentStatus[$invoice->payment_status],
            "rep" => $invoice->sale_person_name,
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


    public function finances(Request $request)
    {

        $limit = $request->limit ?? 20;
        $getRecentPayouts = $this->getRecentPayouts($limit);

        return response()->json([
            'recent_payouts' => $getRecentPayouts,
        ], 200);
    }
}
