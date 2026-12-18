<?php

namespace App\Http\Controllers;

use App\AbcTable;
use App\CustomerProductNew;
use App\Imports\YourImportClass;
use App\Models\Audit;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\User;
use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use App\Traits\OrderDeliveryTime;
use App\Traits\ShipmentTracking;
use Google\Service\Datastore\Sum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class InvoiceReportController extends Controller
{
    use OrderDeliveryTime, ShipmentTracking;

    function index()
    {
        $salerep = User::whereHas('roles', function ($q) {
            $q->where('name', 'active_agents');
        })->get();
        $from_date = date('Y-m-d', strtotime(date('Y-m-d') . ' -30 days'));
        $to_date = date('Y-m-d');
        $invoices = Invoice::whereBetween('date', [$from_date, $to_date])->get();
        return view('vendor.voyager.invoice_report.index', compact('salerep', 'from_date', 'to_date', 'invoices'));
    }


    function filter($from_date, $to_date, $salerep, $type)
    {
        $invoices = Invoice::whereBetween('date', [$from_date, $to_date]);
        if ($type == "all") {
            $invoices = $invoices;
        } elseif ($type == "approve") {
            $invoices = $invoices->where('status', 2);
        } elseif ($type == "paid") {
            $invoices = $invoices->whereHas('customer_payment_status_detail_count');
        } elseif ($type == "unpaid") {
            $invoices = $invoices->doesntHave('customer_payment_status_detail_count')->where('status', 2);
        } elseif ($type == "cancel") {
            $invoices = $invoices->where('status', 1);
        }

        if ($salerep == "all") {

        } else {
            $invoices = $invoices->where('sale_person', $salerep);
        }

        $invoices = $invoices->get();
        if ($invoices) {

        } else {
            $invoices = [];
        }
//        dd('as');

        return view('vendor.voyager.invoice_report.tableajax', compact('invoices'));


    }

    function show($id)
    {
        $invoice = Invoice::withCount('estimate_detail')->with('querymain', 'estimate_detail.order.order_takingDetail')->where('id', $id)->first();
        if (!$invoice) {
            return redirect()->back()->with(['message' => "Invoice Not found", 'alert-type' => 'error']);
        }
        $orders = $packing = [];
        foreach ($invoice->estimate_detail as $key => $detail) {
            $data = $this->getReportData($detail);
            if ($data) {
                $packing = array_merge($packing, $data['packing_list']);
                $data['delivery_time'] = $this->estimateDeliveryTime($data["order"]["id"]);
                $orders[] = $data;
            }
        }

        $packing_ids = array_column($packing, "id");
        $user = Auth::user();
        $showApproveButton = ($user->hasRole('admin') || $user->hasRole('invoices-clearance')) && $invoice->is_clear !== 1;
        $showInvoiceSummary = !$user->hasRole("logistic");
        return view('vendor.voyager.invoice_report.report.browse', compact('invoice', 'orders', 'packing_ids', 'showApproveButton',"showInvoiceSummary"));
    }

    protected function updateBiocosIDs()
    {
        Excel::import(new YourImportClass, 'your_file.xlsx');
        $records = AbcTable::all();
        foreach ($records as $record) {
            if ($record->biocos_id) {
                if ($record->biotech_id) {
                    $product = CustomerProductNew::find($record->biotech_id);
                    if ($product) {
                        $product->biocos_id = $record->biocos_id;
                        $product->save();
                    } else {

                        CustomerProductNew::create(['item_name' => $record->name, 'biocos_id' => $record->biocos_id, 'customer_id' => 4]);
                    }
                } else {
                    CustomerProductNew::create(['item_name' => $record->name, 'biocos_id' => $record->biocos_id, 'customer_id' => 4]);
                }
            }
        }
    }

    function get_invoice_data(Request $request, $id, $type)
    {
        if (in_array($type, ['invoice', 'order', 'artwork', 'packing', 'all_packing', 'packing-detail'])) {
            if ($type == 'invoice') {
                $invoice = Invoice::with('querymain.invoices', 'estimate_detail', 'customer_payment_status_detail_count')->where('id', $id)->first();
                $dates = [];
                $total = 0;
                foreach ($invoice->estimate_detail as $detail) {
                    if (@$detail->order) {
                        $total++;
                        $deliveryDate = $this->estimateDeliveryTime($detail->order->id);
                        if ($deliveryDate['status']) {
                            $intValue = intval(preg_replace('/[^0-9]+/', '', $deliveryDate['data']));
                            $dates[] = $intValue;
                        }
                    }

                }
                $sum = array_sum($dates);
                $count = count($dates);
                if ($count) {
                    $percentage = (int)(($count / $total) * 100);
                    $percentage = "$percentage%";
                } else {
                    $percentage = "0%";
                }
                $average = $count > 0 ? $sum / $count : 0;
                if ($average) {
                    $day = $average > 1 ? ' days' : ' day';
                    $estimateDeliveryDate = $average . $day;
                } else {
                    $estimateDeliveryDate = "0 Orders Delivered";
                }
                $payment_ids = [];
                if ($invoice->customer_payment_status_detail_count) {
                    $payment_ids = $invoice->customer_payment_status_detail_count->pluck('id')->toArray();
                }
                $paymentModels = [];
                foreach ($payment_ids as $ids) {
                    $paymentModels[] = ['auditable_type' => 'App\Models\UsCustomerAccountPaymentStatusDetail', 'auditable_id' => $ids];
                }
                $query = $invoice->querymain;
                if ($query) {
                    
                    $models = [
                        ['auditable_type' => 'App\Models\UsCustomerOrderLastest', 'auditable_id' => $query->id],
                    ];
                    $models = array_merge($models, $paymentModels);
                    $models[] = ['auditable_type' => 'App\Models\UsEstimateInvoice', 'auditable_id' => $id];
                    $models[] = ['auditable_type' => 'App\Models\Invoice', 'auditable_id' => $id];
                    $audits = $this->getRecordsFromAudits($models);
                    
                // ddWithUserId(43,$dates);
                    return view('vendor.voyager.invoice_report.report.summary', compact('invoice', 'audits', 'estimateDeliveryDate', 'percentage'))->render();
                }
                return 'Query not found';
            } elseif ($type == 'artwork') {
                if ($id) {
                    $pdf = \App\Pdf::find($id);
                    if ($pdf) {
                        $models = [['auditable_type' => 'App\Pdf', 'auditable_id' => $pdf->id]];
                        $audits = $this->getRecordsFromAudits($models);
                        return view('vendor.voyager.invoice_report.report.artwork.browse', compact('pdf', 'audits'))->render();
                    }
                }
                return 'Pdf Not Found';
            } elseif ($type == 'order') {
                if ($id) {
                    $order = UsCustomerOrder::with('inv_detail')->find($id);
                    if ($order) {
                        $models = [['auditable_type' => 'App\Models\UsCustomerOrder', 'auditable_id' => $order->id]];
                        $audits = $this->getRecordsFromAudits($models);
                        $deliveryTime = $this->estimateDeliveryTime($id);
                        return view('vendor.voyager.invoice_report.report.order.browse', compact('order', 'audits', 'deliveryTime'))->render();
                    }
                }
                return 'Order Not Found';
            } elseif ($type == 'packing') {
                $order_id = $request->order_id;
                $order = UsCustomerOrder::select('sku_name', 'sku_qty')->find($order_id);
                if ($id) {
                    list($packing_list, $shipment, $data) = $this->getPackingDetail($id);
                    if ($packing_list) {
                        $models = [['auditable_type' => 'App\Models\UsOrderPackingList', 'auditable_id' => $packing_list->id]];
                        $audits = $this->getRecordsFromAudits($models);
                        return view('vendor.voyager.invoice_report.report.packing.browse', compact('packing_list', 'audits', 'shipment', 'data', 'order'))->render();
                    }
                }
                return 'Packing list Not Found';
            } elseif ($type == 'all_packing') {
                $ids = json_decode($id);
                if ($ids[0]) {
                    $packing_list = UsOrderPackingList::whereIn('id', $ids)->get();
                    return view('vendor.voyager.invoice_report.report.packing.all-packing', compact('packing_list'))->render();
                }
            } elseif ($type == 'packing-detail') {
                if ($id) {
                    list($packing_list, $shipment, $data) = $this->getPackingDetail($id);
                    if ($packing_list) {
                        $models = [['auditable_type' => 'App\Models\UsOrderPackingList', 'auditable_id' => $packing_list->id]];
                        $audits = $this->getRecordsFromAudits($models);
                        return view('vendor.voyager.invoice_report.report.packing.packing-list', compact('packing_list', 'audits', 'shipment', 'data'))->render();
                    }
                }
            }
        }
        return 'Sorry for disturbance report will bo show soon';
    }

    protected function getRecordsFromAudits($models): \Illuminate\Support\Collection
    {
//        dd($models);
        $results = DB::table('audits')
            ->select('audits.id', 'users.name as user_name', 'users.avatar', 'user_id', 'event', 'auditable_id', 'auditable_type', 'old_values', 'new_values', 'audits.created_at')
            ->leftJoin('users', 'users.id', '=', 'audits.user_id')
            ->where(function ($query) use ($models) {
                $query->where($models[0]);
            });
        array_shift($models);
        foreach ($models as $model) {
            $results = $results->orWhere(function ($query) use ($model) {
                $query->where($model);
            });
        }
        return $results->orderBy('audits.id')->get();
    }

    protected function getPackingDetail($id)
    {
        $packing_list = UsOrderPackingList::withSum('packingDetail', 'no_of_ctn')->withCount('cartons')->with('packingDetail', 'cartons')->find($id);
        $shipment = UsShipmentTracking::forPackingList((int) $id)->first();
        if ($shipment) {
            $tracking_number = $shipment->tracking_number;
            $count = strlen($tracking_number);
            if ($count == 10) {
                if (in_array($shipment->status, [2, 3])) {
                    $data = json_decode($shipment->json, 2);
                } else {
                    $data = $this->dhl_tracking($tracking_number);
                    $data = $data[2];
                }
                $shipment = UsShipmentTracking::where('tracking_number', $tracking_number)->first();
            } elseif ($count == 18) {
                if ($shipment->status == 3) {
                    $data = json_decode($shipment->json);
                } elseif ($shipment->status == 2) {
                    $data = json_decode($shipment->json);
                } elseif ($shipment->status == -1) {
                    $data = null;
                } else {
                    $result = $this->ups_tracking($tracking_number);
                    if ($result[0] == "error") {
                        return redirect('admin/us-shipment-tracking')->with(['message' => 'Something went wrong', 'alert-type' => 'error']);
                    }
                    $data = $result[0];
                    $shipment = $result[1];
                }
            } else {
                $shipment->status = -1;
                $shipment->save();
                $data = null;
            }
        } else {
            $data = null;
        }

        return [$packing_list, $shipment, $data];
    }

    public function update($id)
    {
        $invoice = Invoice::findOrFail($id);

        if (!$invoice->is_clear) {
            $ordersPdfIds = UsCustomerOrder::whereHas('inv_detail', function ($q) use ($id) {
                $q->where('invoice_id', $id);
            })
                ->where('new_status', 3)
                ->pluck('pdf_id')
                ->toArray();

            $detailPdfIds = $invoice->estimate_detail->pluck('pdf_id')->toArray();

            if (array_values($detailPdfIds) === array_values($ordersPdfIds)) {
                $invoice->update(['is_clear' => 1]);
                return redirect("/admin/pending-for-clearances")->with(['message' => 'Invoice has been Cleared', 'alert-type' => 'success']);
            }

            return redirect()->back()->with(['message' => 'Invoice is not completed', 'alert-type' => 'error']);
        }

        return redirect()->back()->with(['message' => 'Invoice already cleared', 'alert-type' => 'error']);

    }

//    protected function getReportData1($detail): ?array
//    {
//        $order = $detail->order;
//        if(!$order){
//            return null;
//        }
//        $order_id = $order->id;
//        $allOrderTypes = [1 => 'Folding Carton', 2 => 'Mylor Bag', 3 => 'Label', 4 => 'Rigid Box'];
//        $orderType = json_decode($detail->json)->type;
//        $orderType = array_key_exists($orderType, $allOrderTypes) ? $allOrderTypes[$orderType] : "Custom";
//
//        $shipmentStatus = 'Pending';
//        $pdf = $detail->pdf_main;
//        $pdf = $pdf ? $detail->pdf_main : null;
//        $qc_approved = $pdf && $pdf->ap_status > 0;
//        list($color, $status) = ["red", "Designer Not Assign"];
//        if ($pdf && $pdf->designer_name) {
//            list($color, $status) = ["green", "Pending For Customer Approval"];
//            if ($pdf->status == 1) {
//                list($color, $status) = ["green", "Pending For QC"];
//                if ($pdf->ap_status > 0) {
//                    list($color, $status) = ["green", "QC Approved"];
//                }
//            } elseif ($pdf->status == 3) {
//                list($color, $status) = ["green", "Customer Revision"];
//            }
//        }
//        $pdfStatus = $this->makeStatusHTML($color,$status);
//
//
//
//        $packing_lists = UsOrderPackingList::select('id', 'inv_status', 'date', 'ref_no')->with('us_shipment')->where("order_id", "like", "%$order_id%")->get();
//        $pkl_S = $statuses = [];
//        foreach ($packing_lists as $packing_list) {
//            switch ($packing_list->inv_status) {
//                case 1: list($color, $status) = ["green", "Approved"]; break;
//                case 2: list($color, $status) = ["#FFC107", "Rejected"]; break;
//                default: list($color, $status) = ["red", "Pending"];
//            }
//            $pkl_S[] = ['id' => $packing_list->id, 'ref' => $packing_list->packing_ref, 'status' => $this->makeStatusHTML($color,$status)];
//
//            $us_shipment = $packing_list->us_shipment;
//            if ($us_shipment->isNotEmpty()) {
//                $s_status = $us_shipment->pluck('status')->toArray();
//                if (in_array(-1, $s_status)) {
//                    $shipment_id = $us_shipment->where('status', 0)->first()->id;
//                    $url = url("/admin/us-shipment-tracking/$shipment_id/edit");
//                }
//                $statuses = array_merge($s_status, $statuses);
//            } else {
//                $statuses[] = 0;
//            }
//        }
//
//        if ($qc_approved) {
//            if ($packing_lists->isEmpty()) {
//                $color = "red";
//                $status = "Production/Pending Packing List";
//            } else {
//                if ($statuses) {
//                    if (in_array(-1, $statuses)) {
//                        $shipmentStatus = 'In-Valid Tracking Number';
//                        $color = "red";
//                        $status = $shipmentStatus;
//                    } elseif (in_array(0, $statuses) || in_array(1, $statuses)) {
//                        $shipmentStatus = in_array(1, $statuses) ? 'Partial Delivered' : 'Transit';
//                        $color = "#FFC107";
//                        $status = $shipmentStatus;
//                    } elseif (in_array(2, $statuses)) {
//                        $shipmentStatus = 'Dispute';
//                        $color = "red";
//                        $status = $shipmentStatus;
//                    } elseif (in_array(3, $statuses)) {
//                        $shipmentStatus = 'Delivered';
//                        $color = "green";
//                        $status = $shipmentStatus;
//                    } else {
//                        $color = "green";
//                        $status = "Unknown";
//                    }
//                } else {
//                    $color = "red";
//                    $status = "Production/Pending Shipment";
//                }
//            }
//        } else {
//            $color = "red";
//            $status = "Pending Production";
//        }
//        $orderStatus = $this->makeStatusHTML($color,$status);
//
//        if (isset($url)) {
//            $orderStatus = "<a target='_blank' href='$url' style='margin-left:10px;color:$color;font-weight:bold;text-decoration:none;'>$status</a>";
//        }
//        $pdf_S = $pdf ? ['id' => $pdf->id, 'status' => $pdfStatus] : [];
//        $order_S = ['id' => $order_id, "ref"=>$order->order_ref, 'type' => $orderType, 'status' => $orderStatus, 'shipment' => $shipmentStatus,'name'=>@$detail->order->order_takingDetail[0]->job_name,"country"=>$order->country,"address"=>@$order->shipment_address->address];
//        return ['order' => $order_S, 'pdf' => $pdf_S, 'packing_list' => $pkl_S];
//    }
    protected function getReportData($detail): ?array
    {
        $order = $detail->order;

        if (!$order) {
            return null;
        }

        $order_id = $order->id;
        $allOrderTypes = [1 => 'Folding Carton', 2 => 'Mylor Bag', 3 => 'Label', 4 => 'Rigid Box'];
        $orderType = $allOrderTypes[json_decode($detail->json)->type] ?? "Custom";

        $pdf = $detail->pdf_main;
//        $pdfStatus = $pdf ? $this->makeStatusHTML("green", "Pending For Customer Approval") : $this->makeStatusHTML("red", "Designer Not Assign");

        if ($pdf && $pdf->designer_name) {
            list($color, $status) = ["red", "Pending For Customer Approval"];
            if ($pdf->status == 1) {
                list($color, $status) = ["red", "Pending For QC"];
                if ($pdf->ap_status > 0) {
                    list($color, $status) = ["green", "QC Approved"];
                }
            } elseif ($pdf->status == 3) {
                list($color, $status) = ["#FFC107", "Customer Revision"];
            }
        } else {
            $color = "red";
            $status = "Designer Not Assign";
        }

        $pdfStatus = $this->makeStatusHTML($color, $status);

        $packing_lists = UsOrderPackingList::with('us_shipment')
            ->where("order_id", "like", "%$order_id%")
            ->get();

        $pkl_S = $statuses = [];

        foreach ($packing_lists as $packing_list) {
            $statusMappings = [
                ["red", "Pending"],
                ["green", "Approved"],
                ["#FFC107", "Rejected"],
            ];

            list($color, $status) = $statusMappings[$packing_list->inv_status] ?? $statusMappings[0];

            $pkl_S[] = ['id' => $packing_list->id, 'ref' => $packing_list->packing_ref, 'status' => $this->makeStatusHTML($color, $status)];

            $us_shipment = $packing_list->us_shipment;

            if ($us_shipment->isNotEmpty()) {
                $statuses = array_merge($us_shipment->pluck('status')->toArray(), $statuses);
            }
        }

        $orderStatus = $this->getOrderStatus($pdf, $packing_lists, $statuses);

        $order_S = ['id' => $order_id, "ref" => $order->order_ref, 'type' => $orderType, 'status' => $orderStatus, 'shipment' => $this->getShipmentStatus($statuses, "black"), 'name' => @$detail->order->order_takingDetail[0]->job_name, "country" => $order->country, "address" => @$order->shipment_address->address];

        return ['order' => $order_S, 'pdf' => $pdf ? ['id' => $pdf->id, 'status' => $pdfStatus] : [], 'packing_list' => $pkl_S];
    }

    protected function getOrderStatus($pdf, $packing_lists, $statuses): string
    {
        if ($pdf && $pdf->ap_status > 0) {
            return $this->getOrderStatusWithPackingLists($packing_lists, $statuses);
        }
        return $this->makeStatusHTML("red", "Pending Production");
    }

    protected function getOrderStatusWithPackingLists($packing_lists, $statuses): string
    {
        if ($packing_lists->isEmpty()) {
            return $this->makeStatusHTML("red", "Production/Pending Packing List");
        }
        return $this->getShipmentStatus($statuses);
    }

    protected function getShipmentStatus($statuses, $black = null): string
    {
        if ($statuses) {
            if (in_array(-1, $statuses) || in_array(2, $statuses)) {
                return $this->makeStatusHTML($black ?? "red", in_array(2, $statuses) ? 'Dispute' : "In-Valid Tracking Number");
            } elseif (in_array(0, $statuses) || in_array(1, $statuses)) {
                return $this->makeStatusHTML($black ?? "#FFC107", in_array(1, $statuses) ? 'Partial Delivered' : 'Transit');
            } elseif (in_array(3, $statuses)) {
                return $this->makeStatusHTML($black ?? "green", "Delivered");
            } else {
                return $this->makeStatusHTML($black ?? "red", "Unknown");
            }
        } else {
            return $this->makeStatusHTML($black ?? "red", $black ? "Pending" : "Production/Pending Shipment");
        }
    }

    protected function makeStatusHTML($color, $status): string
    {
        return "<span style='height:20px;margin-left:10px;color:$color;font-weight:bold;'>$status</span>";
    }

}
