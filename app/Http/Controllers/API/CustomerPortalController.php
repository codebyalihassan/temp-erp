<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InvoiceDetail;
use App\Models\UsCustomer;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\Pdf;
use App\Project;
use App\SkuPackingListDetail;
use App\Traits\ChatMessage;
use App\Traits\Whatsapp;
use Illuminate\Http\Request;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Http;
use App\AiGroup;

class CustomerPortalController extends Controller
{
    public function index(Request $request, $id)
    {
        $ids = explode(",", $id);
        $customerZohoIds = Customer::whereIn('id', $ids)->pluck("id", "zoho_ref_id")->toArray();
        $search = $request->search;
        $data = [];
        $withQueries = [
            'queries:id,status_order,project_id',
            'queries.main_invoices:id,po_num,status',
            'queries.main_invoices.pdfs:id,invoice_id,serial,status',
            'zohoCustomers:id,company_name,zoho_ref_id'
        ];
        $getDetails = $request->detail == 1;
        if ($getDetails) {
            $withQueries = array_merge($withQueries, [
                'queries.main_invoices.pdfs.usCustomerOrder:id,invoice_detail_id,ref_order_id,new_status,pdf_id,job_date',
                'queries.main_invoices.pdfs.usCustomerOrder.sku_name_all:id,order_id',
                'queries.main_invoices.pdfs.usCustomerOrder.order_takingDetail:id,job_name,us_customer_order_id',
                'queries.main_invoices.pdfs.usCustomerOrder.shareApprove:id,status',
            ]);
        }
        $customerproject = Project::with($withQueries)
            ->select(
                'id',
                'po_no',
                'project_name',
                'stage',
                'projectdetail',
                'customer_id',
                'created_at'
            )
            ->whereIn('customer_id', array_keys($customerZohoIds))
            ->where('created_at', '>', '2025-09-30 23:59:59')
            ->get();
        foreach ($customerproject as $key => $project) {
            $customerId = $customerZohoIds[$project->customer_id];
            $customer = $project->zohoCustomers->where('id', $customerId)->first();
            $totalPdfs = $approvedPdfs = 0;
            $quoting_status = "Pending";
            $details = [];
            $link = []; 
            foreach ($project->queries as $query) {
                foreach ($query->main_invoices as $invoice) {
                    if ($invoice->status == 2) {
                        foreach ($invoice->pdfs as $pdf) {
                            $totalPdfs++;
                            if ($pdf->status == 1) {
                                $approvedPdfs++;
                            }
                            if ($getDetails) {
                                $order = $pdf->usCustomerOrder;
                                $singleDetail = $this->orderDetail($order, compact('pdf', 'project', 'invoice'));
                                if($singleDetail){
                                    $details[] = $singleDetail;
                                }
                            }
                        }
                    }
                }
                if ($query->status_order >= 4) {
                    $quoting_status = "Done";
                    $link[] = "https://erp.print247.us/us-query-to-quotation2/" . $query->id;
                }
            }
            if ($approvedPdfs === 0) {
                $pdfStatus = 'Pending';
            } elseif ($approvedPdfs < $totalPdfs) {
                $pdfStatus = 'Partial';
            } else { // $approvedPdfs == $totalPdfs
                $pdfStatus = 'Done';
            }


            $projectData = [
                'id' => $project->id,
                'project_id'      => "PO - " . $project->id,
                'po_no' => $project->po_no,
                'project_name' => $project->project_name,
                'stage' => $project->stage,
                'projectdetail' => $project->projectdetail,
                'created_at' => $project->created_at->format('F d, Y'),
                'design_status' => $pdfStatus,
                'quoting_status' => $quoting_status,
                'quoting_idx' => $link,
                'total_design' => $totalPdfs,
                'total_approve_design' => $approvedPdfs,
                'customer_id' => $customerId,
                'customer_name' => $customer->company_name,
                'details' => $details,
            ];

            // Apply search filter on project level if search term is provided

            $fieldsToSearch = [
                'po_no',
                'project_name',
                'stage',
                'projectdetail',
                'created_at',
                'design_status',
                'quoting_status',
                'id',
                'total_design',
                'total_approve_design',
                'customer_id',
                'customer_name',
            ];


            if (!empty($search)) {
                $searchLower = strtolower(trim($search));
                $matches = $details ? true : false;
                if(!$matches){
                    foreach($fieldsToSearch as $field){
                        if(stripos($projectData[$field] ?? '', $searchLower) !== false){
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
        return response()->json(['count' => count($data), 'data' => $data], 200);
    }
    public function projectDetails(Request $request, $id)
    {


        $ids = explode(",", $id);
        $data = [];
        $search = $request->search;
        $projects = Project::select('id', 'po_no', 'project_name', 'stage', 'projectdetail', 'created_at')->whereIn("id", $ids)->get();


        $projects = Project::with([
            'queries:id,status_order,project_id',
            'queries.main_invoices:id,po_num,status,total,date',
            'queries.main_invoices.pdfs:id,invoice_id,serial,status',
            'queries.main_invoices.pdfs.usCustomerOrder:id,invoice_detail_id,ref_order_id,new_status,pdf_id,job_date',
            'queries.main_invoices.pdfs.usCustomerOrder.sku_name_all:id,order_id',
            'queries.main_invoices.pdfs.usCustomerOrder.order_takingDetail:id,job_name,us_customer_order_id',
            'queries.main_invoices.pdfs.usCustomerOrder.shareApprove:id,status',
        ])
            ->select('id', 'po_no', 'project_name', 'project_no', 'stage', 'projectdetail', 'created_at')
            ->whereIn("id", $ids)
            ->get();


        foreach ($projects as $project) {
            foreach ($project->queries as $query) {
                foreach ($query->main_invoices as $invoice) {
                    foreach ($invoice->pdfs as $pdf) {
                        $order = $pdf->usCustomerOrder;
                        if (!$order || $order->new_status == 50) {
                            continue;
                        }
                        if ($invoice->status != 2) {
                            continue;
                        }
                        $otherDetails = compact('pdf', 'project', 'invoice');

                        $projectData = $this->orderDetail($order, $otherDetails);
                        if($projectData){
                            $data[] = $projectData;
                        }
                    }
                }
            }
        }
        return $data;
    }


    public function orderDetail($order, $otherDetails)
    {
        $pdf = $otherDetails['pdf'];
        $project = $otherDetails['project'];
        $invoice = $otherDetails['invoice'];
        $skuIds = $order->sku_name_all->pluck('id');

        $deliver_qty = SkuPackingListDetail::whereIn('sku_id', $skuIds)
            ->selectRaw('SUM(qty * no_of_ctn) as total')
            ->value('total') ?? 0;

        $packingListIds = UsOrderPackingList::where('order_id', 'like', "%{$order->id}%")
            ->where('inv_status', 3)
            ->pluck('id');

        $packing_list_url = $packingListIds->map(
            fn($id) =>
            "https://erp.print247.us/us-order-packing-lists/{$id}/download_pdf"
        )->toArray();

        $shipments = UsShipmentTracking::forPackingLists($packingListIds)->get();

        $ship_status = 'Pending';
        $ship_date = '';
        $delivered_date = '';
        $tracking_numbers = [];
        $carrier = '';

        if ($shipments->isNotEmpty() && $shipments->every(fn($s) => $s->status == 3)) {
            $ship_status = 'Delivered';
            $ship_date = $shipments->min('ship_date');
            $delivered_date = $shipments->max('delivery_date');

            $tracking_numbers = $shipments->pluck('tracking_number')->unique()->values()->toArray();
            $carrier = trackCarrier($tracking_numbers[0] ?? '');
        }

        $tracking_numbers = array_values(array_unique($tracking_numbers));
        $pdfSerial = $pdf->serial;
        $invoiceId = $invoice->id;
        $encodedInvoiceId = base64_encode((($invoiceId * 19) - 452) * 39);
        $data = [
            'customer_po_num'      => $project->po_no,
            'project_no'      => $project->project_no,
            'order_no'      => $order->order_ref,
            'invoice_no'      => $invoice->inv_ref,
            'invoice_amount'      => $invoice->total ?? '',
            'invoice_links'      => "https://erp.print247.us/view-invoice/{$encodedInvoiceId}",
            'sub_item'      => $order->ref_order_id . " - " . $order->order_takingDetail[0]->job_name ?? '',
            'proof_link'    =>  "https://erp.print247.us/test-pdf/" . $pdfSerial,
            'approval'      => ($order->shareApprove && $order->shareApprove->status == 1) ? 'done' : 'pending',
            'customer_qty'  => $order->inv_detail->unit_quantity ?? '',
            'customer_delivered'  => $deliver_qty,
            'packing_list' => $packing_list_url,
            'ship_date'     => $ship_date,
            'carrier' => $carrier ?? '',
            'tracking_number' => $tracking_numbers,
            'tracking_link' => [],
            'ship_status'     => $ship_status,
            'delivered_date' => $delivered_date,
            'project_id' => $project->id,
            'production_status' => $order->new_status == 3 ? 'yes' : 'no',

        ];


        $search = @$_REQUEST['search'] ?? '';
        $matches = true;
        if (!empty($search)) {
            $searchLower = strtolower(trim($search));
            $matches = false;

            // Search in all detail fields
            $fieldsToSearch = [
                'customer_po_num',
                'project_no',
                'order_no',
                'invoice_no',
                'invoice_amount',
                'sub_item',
                'approval',
                'customer_qty',
                'customer_delivered',
                'ship_date',
                'carrier',
                'ship_status',
                'delivered_date',
                'project_id',
                'production_status',
                'tracking_number'
            ];

            foreach ($fieldsToSearch as $field) {
                $value = $data[$field] ?? '';

                // Handle arrays (like tracking_number)
                if ($field === 'tracking_number' && is_array($value)) {
                    foreach ($value as $trackingNum) {
                        if (is_array($trackingNum)) {
                            foreach ($trackingNum as $num) {
                                if (stripos((string)$num, $searchLower) !== false) {
                                    $matches = true;
                                    break 3;
                                }
                            }
                        } else {
                            if (stripos((string)$trackingNum, $searchLower) !== false) {
                                $matches = true;
                                break 2;
                            }
                        }
                    }
                } else {
                    if (stripos((string)$value, $searchLower) !== false) {
                        $matches = true;
                        break;
                    }
                }
            }
        }
        return $matches ? $data : [];
    }


    public function customers()
    {
        $customers = Customer::with('representative_name:id,name')
            // ->where('status_active', 1)
            ->get()
            ->map(function (Customer $c) {
                return [
                    'id' => (int) $c->id,
                    'company_name' => (string) ($c->company_name ?? ''),
                    'zoho_ref_id' => $c->zoho_ref_id ? (string) $c->zoho_ref_id : null,
                    'complete_address' => (string) ($c->complete_address ?? ''),
                    'status' => (int) $c->status_active === 1 ? 'enabled' : 'disabled',
                    'merged_into_id' => null,
                    'email' => $c->email ? (string) $c->email : null,
                    'phone' => $c->phone_no ? (string) $c->phone_no : null,
                    'sales_rep' => optional($c->representative_name)->name,
                    'created_at' => $c->created_at ? $c->created_at->format('Y-m-d') : null,
                    'updated_at' => $c->updated_at ? $c->updated_at->format('Y-m-d') : null,
                ];
            })
            ->values();

        return response()->json(['data' => $customers], 200);
    }
}
