<?php

namespace App\Traits;

use App\InvoiceLayout;
use App\InvoicePlacedObject;
use App\InvoicePlan;
use App\Models\Invoice;
use App\Models\UsCustomerOrder;
use App\Models\UsCustomerOrderDetails;
use App\Models\UsCustomerOrderLastest;
use App\Models\UsCustomerOrderLatestDetails;
use App\Models\UsEstimateInvoice;
use App\Models\UsEstimateInvoiceDetails;
use App\Pdf;
use Illuminate\Support\Facades\DB;
use App\XmlMachine;

trait InvoiceUpdate
{


    function updateInvoice($queryId)
    {
        DB::beginTransaction();
        try {
            $query = UsCustomerOrderLastest::find($queryId);
            if (!$query) {
                return ["status" => "error", "message" => "Query not found"];
            }

            $invoice = Invoice::withTrashed()->find($query->estimate_status);
            if (!$invoice) {
                return ["status" => "error", "message" => "Commercial Invoice not found"];
            }
            $estimateInvoice = UsEstimateInvoice::find($invoice->estimate_id);
            if (!$estimateInvoice) {
                return ["status" => "error", "message" => "Estimate Invoice not found"];
            }
            $updateJson = $invoice->id < maxInvIdForJson();


            $isExWork = false;
            $exwork = 0;


            $totalAmount = 0;
            $totalPriceWithRef = 0;
            $totalPriceWithoutRef = 0;
            $shipping = 0;

            $shipmentId = 0;
            $type = 0;

            foreach ($query->order_Detail as $queryDetail) {

                $type = $queryDetail->type;
                $shipmentId = $queryDetail->ups_service;
                $estimateDetail = $estimateInvoice->estimate_detail->where("query_detail_id", $queryDetail->id)->first();
                $invoiceDetail = $invoice->estimate_detail->where("query_detail_id", $queryDetail->id)->first();

                $tier = $estimateDetail->selectedtier;
                $estimateDetail->heading = $queryDetail->job_name;
                $estimateDetail->detail = getDetailedFinishesForInv($queryDetail);

                $qtyColumn = "sku_qty$tier";
                $unitPriceColumn = "final_unit_price$tier";
                $priceColumn = "final_price$tier";

                $sku_qty = $queryDetail->$qtyColumn;

                $unit_quantity = array_sum(json_decode($sku_qty));
                $estimateDetail->unit_quantity = $unit_quantity;
                $estimateDetail->unit_price = $queryDetail->$unitPriceColumn;
                $estimateDetail->line_total = $queryDetail->$priceColumn;


                // $estimateDetail->air = $request->$air ?? 0;
                // $estimateDetail->occean = $request->$occean ?? 0;
                // if ($exwork == 0) {
                //     if ($request->$air > 1 || $request->$occean > 1) {
                //         $exwork = 1;
                //     }
                // }

                $columnName = "final_price$tier";
                $withoutRefColumn = "price$tier";
                $actualTotalAmount = $queryDetail->$columnName;
                $actualTotalAmountWithoutRef = $queryDetail->$withoutRefColumn;
                $totalAmount += $actualTotalAmount;
                $totalPriceWithRef += $actualTotalAmount;
                $totalPriceWithoutRef += $actualTotalAmountWithoutRef;
                if (!$isExWork && in_array($queryDetail->ups_service, [5, 10])) {
                    $isExWork = true;
                }
                weight_calculate_single_detail($queryDetail);
                if ($queryDetail->type == 4) {
                    $estimateDetail->volumatic_weight = round(@$queryDetail->vol_weight, 2);
                } else {
                    $estimateDetail->volumatic_weight = round(@$queryDetail->vol_weight_with_margin, 2);
                }
                $estimateDetail->simple_weight = round(@$queryDetail->weight, 2);
                $print_machine = json_decode($queryDetail->print_machine);
                $print_machine = $print_machine ? @$print_machine[$tier - 1] :  null;
                $estimateDetail->print_machine = $print_machine;
                if ($updateJson) {
                    $data = UsCustomerOrderLatestDetails::with('usOrderdelImg', 'material', "sku_all")
                        ->select(queryDetailColumns())
                        ->selectRaw("order_no as order_no_new")
                        ->find($queryDetail->id);
                    $estimateDetail->json = json_encode($data);
                }
                $estimateDetail->type = $queryDetail->type;
                $countries = ["", "pakistan", "china", "usa"];
                if ($queryDetail->type == 1 || $queryDetail->type == 2) {
                    $machineCountry = 0;
                    if ($queryDetail->type == 1) {
                        $tier = $tier - 1;
                        $plans = json_decode($queryDetail->plans);
                        $_machine = @$plans[$tier];
                        $machineName = getActualMachineName($_machine);
                        $estimateDetail->plan_name = $_machine;
                        $machine = XmlMachine::where("name", $machineName)->first();
                        $machineCountry = $machine->country ?? 0;
                    }
                    if ($queryDetail->type == 2) {
                        $machineCountry = $queryDetail->production_country ?? 0;
                    }

                    $country = $countries[$machineCountry];
                    $estimateDetail->expected_country = $country;
                }
                $estimateDetail->die_cad_no = $data->pdf_id;
                $estimateDetail->referral_percentage = @$data->referral_percentage;
                $estimateDetail->save();

                $estimateDetail = DB::table('us_estimate_invoice_details')->where('id', $estimateDetail->id)->first();
                $estimateDetail = (array)$estimateDetail;
                $ignoreKeys = ["id", "invoice_id", "created_at", "query_detail_id", "pdf_id", "odoo_id", "order_no", "status", "zoho_ref_id"];
                foreach ($estimateDetail as $key => $value) {
                    if (!in_array($key, $ignoreKeys)) {
                        $invoiceDetail->$key = $value;
                    }
                }
                $invoiceDetail->save();

                //update pdf

                $pdf = Pdf::withTrashed()->find($invoiceDetail->pdf_id);

                if ($pdf) {
                    $dims = json_decode($queryDetail->dimension, true);
                    $dims_text = "";
                    if ($dims) {
                        foreach ($dims as $key => $dtdims) {
                            if ($key == 0) {
                                $dims_text = $dtdims . '"';
                            } else {
                                $dims_text = $dims_text . " × " . $dtdims . '"';
                            }
                        }
                    }

                    $pdf->size = $dims_text;
                    $pdf->style = $queryDetail->usOrderdelImg->img_name;
                    $pdf->quantity = $invoiceDetail->unit_quantity;
                    $pdf->stock = $queryDetail->material->product_name;

                    $finishes = getFinishesFromQueryDetail($queryDetail);
                    $extra_finishes = getExtraFinishesFromQueryDetail($queryDetail);

                    $pdf->printing = $finishes;
                    $pdf->finishing = $extra_finishes;
                    //        $pdf->shipped = $request->shipped;
                    $pdf->name = $queryDetail->job_name;
                    $pdf->no_of_sku = $queryDetail->no_of_qty;
                    $pdf->save();


                    $usCustomerOrder = UsCustomerOrder::withTrashed()->where('invoice_detail_id', $invoiceDetail->id)->first();
                    if ($usCustomerOrder) {
                        $country = $queryDetail->production_country ?? null;
                        $usCustomerOrder->dimension = $queryDetail->dimension;
                        $usCustomerOrder->image = $queryDetail->image;
                        $usCustomerOrder->glass = $finishes;
                        $usCustomerOrder->cut = $extra_finishes;


                        $usCustomerOrder->country = $queryDetail->production_country ?? null;
                        $usCustomerOrder->sku_name = $queryDetail->sku_name;
                        $usCustomerOrder->sku_qty = $sku_qty;
                        $usCustomerOrder->customer_qty = $sku_qty;


                        $usCustomerOrder->thickness_micro = $queryDetail->thickness_micro;
                        $usCustomerOrder->thickness_mil = $queryDetail->thickness_mil;
                        $usCustomerOrder->direction = $queryDetail->direction;
                        $usCustomerOrder->core_dia = $queryDetail->core_dia;
                        $usCustomerOrder->no_of_label_per_roll = @$queryDetail->no_of_label_per_roll;
                        $usCustomerOrder->label_type = @$queryDetail->label_type;

                        // $usCustomerOrder->plan_id = $est_inv_detail->plan_id;

                        // $usCustomerOrder->change_shipment = 1;
                        // $usCustomerOrder->shipment_status = 1;


                        $usCustomerOrder->save();


                        $usCustomerOrderDetails = UsCustomerOrderDetails::where('us_customer_order_id', $usCustomerOrder->id)->first();
                        $usCustomerOrderDetails->job_name = $queryDetail->job_name;
                        $usCustomerOrderDetails->board_id = $queryDetail->board_id;
                        $usCustomerOrderDetails->save();
                    }
                }
            }

            $commision_percentage = 0;


            $commission_amount = max($totalPriceWithRef - $totalPriceWithoutRef, 0);


            $estimateInvoice->ups_shipment_service_id = $shipmentId;
            $estimateInvoice->tags = $query->tags;
            if ($updateJson) {
                $jsonForQuery = json_encode(UsCustomerOrderLastest::find($queryId));
                $estimateInvoice->json = $jsonForQuery;
                $invoice->json = $jsonForQuery;
            }



            $estimateInvoice->commission_amount = $commission_amount;
            $estimateInvoice->exwork = $exwork;
            $estimateInvoice->sub_total = $totalPriceWithRef;
            $estimateInvoice->total = $totalPriceWithRef + $shipping;


            if ($totalPriceWithRef > 0 && $commission_amount > 0) {
                $commision_percentage = ($commission_amount * 100) / $totalPriceWithRef;
                $estimateInvoice->commision_percentage = $commision_percentage;
                $invoice->commision_percentage = $commision_percentage;
            }
            // dd($estimateInvoice);
            $estimateInvoice->save();


            if ($type == 1) {
                $this->clonePlans($query->id, $estimateInvoice->id);
                $this->updatePlanIdInDetail($estimateInvoice->id);
            }

            $invoice->ups_shipment_service_id = $shipmentId;
            $invoice->tags = $query->tags;
            $commission_amount = $totalPriceWithRef - $totalPriceWithoutRef;
            $invoice->commission_amount = max($commission_amount, 0);
            $invoice->exwork = $exwork;
            $invoice->sub_total = $totalPriceWithRef;
            $invoice->total = $totalPriceWithRef + $shipping;
            $invoice->save();

            $this->showInvoiceAfterApproving($invoice->po_num);
            DB::commit();

            return ["status" => "success", "message" => "Invoice updated successfully"];
        } catch (\Exception $e) {
            DB::rollBack();
            return ["status" => "error", "message" => $e->getMessage()];
        }

    }




    public function clonePlans($query_id, $invoice_id)
    {
        InvoicePlan::where("invoice_id", $invoice_id)->delete();
        InvoiceLayout::where("invoice_id", $invoice_id)->delete();
        InvoicePlacedObject::where("invoice_id", $invoice_id)->delete();

        $plans = DB::table("project_calculations")->where('query_id', $query_id)->where('active', 1)->get();
        $invoicePlacedObjects = [];
        foreach ($plans as $plan) {
            $planId = $plan->id;
            $plan = get_object_vars($plan);
            unset($plan["id"]);
            unset($plan["created_at"]);
            unset($plan["updated_at"]);
            $plan["invoice_id"] = $invoice_id;
            $invoicePlan = InvoicePlan::create($plan);
            $invoicePlanId = $invoicePlan->id;
            $layouts = DB::table("xml_layouts")->where('query_id', $query_id)->where("project_id", $planId)->get();
            foreach ($layouts as $layout) {
                $layoutId = $layout->id;
                $layout = get_object_vars($layout);
                unset($layout["id"]);
                unset($layout["created_at"]);
                unset($layout["updated_at"]);
                $layout["invoice_id"] = $invoice_id;
                $layout["project_id"] = $invoicePlanId;
                $invoiceLayout = InvoiceLayout::create($layout);
                $invoiceLayoutId = $invoiceLayout->id;
                $placedObjects = DB::table("xml_placed_objects")->where('xml_layout_id', $layoutId)->get();
                foreach ($placedObjects as $placedObject) {
                    $placedObject = get_object_vars($placedObject);
                    unset($placedObject["id"]);
                    $placedObject["invoice_id"] = $invoice_id;
                    $placedObject["xml_layout_id"] = $invoiceLayoutId;
                    $invoicePlacedObjects[] = $placedObject;
                }
            }
        }
        if ($invoicePlacedObjects) {
            InvoicePlacedObject::insert($invoicePlacedObjects);
        }
    }

    public function updatePlanIdInDetail($invoice_id)
    {
        $details = UsEstimateInvoiceDetails::where("invoice_id", $invoice_id)->get();
        foreach ($details as $invoiceDetail) {
            $orderQty = (int)@$invoiceDetail->unit_quantity;
            $orderDetail = $invoiceDetail->MainRfqQueryDetail;
            for ($tier = 1; $tier <= 3; $tier++) {
                $column = "sku_qty" . $tier;
                $qty = array_sum(json_decode($orderDetail->$column));
                if ($qty == $orderQty) {
                    break;
                }
            }
            $plans = json_decode($orderDetail->plans);
            $plan_name = @$plans[$tier - 1];
            $plan = DB::table("invoice_plans")->where("tier", $tier)->where("plan_method", $plan_name)->where("invoice_id", $invoice_id)->first();
            if ($plan) {
                $invoiceDetail->plan_id = $plan->id;
                $invoiceDetail->save();
            }
        }
    }


    public function hideInvoiceWhileApproving($queryId)
    {
        $query = UsCustomerOrderLastest::find($queryId);
        $query->invoice_update_status=1;
        $tags = json_decode($query->tag_names) ?? [];
        $tags[] = "Invoice Update";
        $tags = json_encode(array_values(array_unique($tags)));
        $query->tag_names = $tags;
        $query->save();
        Invoice::where("id", $query->estimate_status)->delete();
        Pdf::where("invoice_id", $query->estimate_status)->delete();
        UsCustomerOrder::where("inv_no", $query->estimate_status)->delete();
    }


    public function showInvoiceAfterApproving($queryId)
    {
        $query = UsCustomerOrderLastest::find($queryId);
        $query->invoice_update_status=0;
        $query->status_order=5;
        $tags = json_decode($query->tag_names) ?? [];
        $tags = array_diff($tags, ["Invoice Update"]);
        $query->tag_names = $tags ? json_encode($tags) : null;
        $query->save();
        DB::table("invoices")->where("id", $query->estimate_status)->update(["deleted_at" => null]);
        DB::table("pdfs")->where("invoice_id", $query->estimate_status)->update(["deleted_at" => null]);
        DB::table("us_customer_order")->where("inv_no", $query->estimate_status)->update(["deleted_at" => null]);

    }



}
