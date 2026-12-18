<?php

namespace App\Console\Commands\old;

use App\Models\UsShipmentTracking;
use App\Services\FedExTrackingService;
use App\Services\UpsTrackingService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Models\UsCustomerOrder;
use App\Models\JobOrder;
use App\FinishingOption;
use App\FinishingAttribute;
use Illuminate\Support\Facades\DB;

class CreateJobOrder extends Command
{


    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:create-job-order';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function __construct()
    {

        parent::__construct();
    }
    public function handle()
    {
            $data=[];
        $orders =UsCustomerOrder::where('sync_job_orders', 0)
            ->limit(500)
            ->get();

        $ids = $orders->pluck('id')->toArray();

        DB::table('us_customer_order')
            ->whereIn('id', $ids)
            ->update(['sync_job_orders' => 1]);
        foreach ($orders as $key11=>$order) {
                if($order->inv_detail){
                    $json= json_decode($order->inv_detail->json);

                    $data[$key11]['id']=$order->id;
                    $data[$key11]['ref_order_id']=$order->ref_order_id;
                    $data[$key11]['sale_rep']=$order->sale_rep;
                    $data[$key11]['customer_id']=$order->customer_id;
                    $data[$key11]['job_date']=$order->job_date;
                    $data[$key11]['job_name']=@$order->order_takingDetail[0]->job_name;
                    $data[$key11]['dimension']=$order->dimension;
                    $data[$key11]['image']=$order->image;
                    $data[$key11]['box_type']=$order->usOrderImg->type ?? null;
                    $data[$key11]['special_requirement']=$order->special_requirement;
                    $data[$key11]['sku_name']=$order->sku_name;
                    $data[$key11]['sku_qty']=$order->sku_qty;
                    $data[$key11]['material_id']=@$order->order_takingDetail[0]->board_id;
                    if(@$json->zipper==1){
                        $data[$key11]['zipper']="Standard Zipper";
                    }else{
                        $data[$key11]['zipper']=@$json->zipper;

                    }
                    $data[$key11]['thickness_micro']=@$json->thickness_micro;
                    $data[$key11]['thickness_mil']=@$json->thickness_mil;
                    $data[$key11]['tear_notch']=@$json->tear_notch;
                    $data[$key11]['hanghole']=@$json->hanghole;
                    $data[$key11]['hole']=@$json->hole;
                    $data[$key11]['label_type']=@$json->label_type;
                    $data[$key11]['direction']=@$json->direction;
                    $data[$key11]['core_dia']=@$json->core_dia;
                    $data[$key11]['no_of_label_per_roll']=@$json->no_of_label_per_roll;
                    $data[$key11]['maximum_roll_dia']=@$json->maximum_roll_dia;
                    $data[$key11]['previous_order_ref']=@$json->previous_order_ref;
                    $data[$key11]['color']=@$json->color;
                    $data[$key11]['cad_pdf_id']=@$order->order_takingDetail[0]->cad_pdf_id;
                    $data[$key11]['order_form']=$order;
                    $data[$key11]['unit']="inch";
                    $data[$key11]['print_machine']=@$order->inv_detail->print_machine;
                    $data[$key11]['previous_order_ref']=@$json->previous_order_ref;

                    $finishingData = [
                        'glass'    =>@$json->glass,
                        'bossing'  => @$json->bossing,
                        'cut'      =>@$json->cut,
                        'pasting'  => @$json->pasting,
                        'first'    => @$json->first,
                        'extra_finishes'    => @$json->extra_finishes,
                    ];

                    $allFinishing = [];

                    foreach ($finishingData as $value) {
                        if (empty($value)) continue;

                        // Make sure we are working with an array
                        $items = [];

                        if (is_array($value)) {
                            $items = $value; // already array
                        } else {
                            $decoded = json_decode($value, true);

                            if (json_last_error() === JSON_ERROR_NONE) {
                                if (is_array($decoded)) {
                                    $items = $decoded;
                                } elseif (is_string($decoded)) {
                                    $items = [$decoded];
                                }
                            } else {
                                $items = [$value];
                            }
                        }

                        // Split + separated strings inside the array
                        foreach ($items as $item) {
                            if (empty($item)) continue;

                            if (str_contains($item, '+')) {
                                foreach (explode('+', $item) as $sub) {
                                    $allFinishing[] = trim($sub);
                                }
                            } else {
                                $allFinishing[] = trim($item);
                            }
                        }
                    }



                    $allfinishingSelectedValue=[];
                    $allfinishingSelected=[];
                    foreach($allFinishing as $key=>$singlefiinish){
                        if($singlefiinish!=null && $singlefiinish!="null"){
                            $rawFinish = trim($singlefiinish);

                            $parts = array_map('trim', explode('|', $rawFinish));

                            $singlefiinish = $parts[0];              // Hot Foil
                            $finishValue = $parts[1] ?? null;     // green

                            if (!empty($order->usOrderImg->type)) {

                                $finishing = FinishingOption::where('file_type', $order->usOrderImg->type)
                                    ->where(function ($q) use ($singlefiinish) {
                                        $q->where('dev_name', $singlefiinish)
                                            ->orWhere('show_name', $singlefiinish)
                                            ->orWhere('name', $singlefiinish)
                                            ->orWhere('old_name', $singlefiinish)
                                            ->orWhere('old_dev_name', $singlefiinish)
                                            ->orWhere('old_dev_name2', $singlefiinish)
                                            ->orWhere('old_dev_name3', $singlefiinish);
                                    })
                                    ->orderByRaw("
        CASE 
            WHEN status_active = 1 AND finishing_attribute != 18 THEN 1
            WHEN status_active = 1 AND finishing_attribute = 18 THEN 2
            ELSE 3
        END
    ")
                                    ->first();


                                if (!$finishing) {
                                    dd($singlefiinish, $order->usOrderImg, $order);
                                }

                                $allfinishingSelected[$key]      = $finishing->id;
                                $allfinishingSelectedValue[$key] = $finishValue;

                            } else {
                            }


                        }
                    }

                    $data[$key11]['all_finishing']=$allfinishingSelected;
                    $data[$key11]['all_finishing_value']=$allfinishingSelectedValue;



                }
                else{
                    $finishingData = [
                        "first"   =>$order->first,
                        "glass"   =>$order->glass,
                        "bossing" => $order->bossing,
                        "cut"     =>$order->cut,
                        "pasting" =>$order->pasting,
                        "extra_finishes" =>$order->extra_finishes,
                    ];

                    $allFinishings = [];

                    foreach ($finishingData as $value) {


                        // Agar JSON array hai
                        if (is_string($value) && str_starts_with(trim($value), '[')) {
                            $decoded = json_decode($value, true);

                            if (is_array($decoded)) {
                                $allFinishings = array_merge($allFinishings, $decoded);
                            }
                        }
                        // Simple string
                        else if (!empty($value)) {
                            $allFinishings[] = $value;
                        }
                    }



                    $allFinishings = array_values(array_unique($allFinishings));
                    $allfinishingSelected=[];
                    foreach($allFinishings as $key=>$singlefiinish){
                        if($singlefiinish!=null && $singlefiinish!="null"){
                            if (@$order->usOrderImg->type) {
                                $finishing_id = FinishingOption::where('dev_name', $singlefiinish)->where('file_type', $order->usOrderImg->type)->first();
                                if (!$finishing_id) {
                                    $finishing_id = FinishingOption::where('old_name', $singlefiinish)->where('file_type', $order->usOrderImg->type)->first();
                                    if (!$finishing_id) {
                                        $finishing_id = FinishingOption::where('old_dev_name', $singlefiinish)->where('file_type', $order->usOrderImg->type)->first();
                                        if (!$finishing_id) {
                                            $finishing_id = FinishingOption::where('old_dev_name2', $singlefiinish)->where('file_type', $order->usOrderImg->type)->first();
                                            if (!$finishing_id) {
                                                $finishing_id = FinishingOption::where('old_dev_name3', $singlefiinish)->where('file_type', $order->usOrderImg->type)->first();
                                                if (!$finishing_id) {

                                                }
                                            }                                        }
                                    }
                                    if($finishing_id){
                                        $allfinishingSelected[$key] = $finishing_id->id;
                                    }
                                }
                            } else {
                                dd($order->id, $order->usOrderImg);
                            }
                        }
                    }


                    $data[$key11]['id']=$order->id;
                    $data[$key11]['ref_order_id']=$order->ref_order_id;
                    $data[$key11]['job_date']=$order->job_date;
                    $data[$key11]['sale_rep']=$order->sale_rep;
                    $data[$key11]['customer_id']=$order->customer_id;
                    $data[$key11]['job_name']=@$order->order_takingDetail[0]->job_name;
                    $data[$key11]['dimension']=$order->dimension;
                    $data[$key11]['image']=$order->image;
                    $data[$key11]['box_type']=$order->usOrderImg->type ?? null;
                    $data[$key11]['special_requirement']=$order->special_requirement;
                    $data[$key11]['sku_name']=$order->sku_name;
                    $data[$key11]['sku_qty']=$order->sku_qty;
                    $data[$key11]['material_id']=$order->order_takingDetail[0]->old_material_id;
                    if($order->zipper==1){
                        $data[$key11]['zipper']="Standard Zipper";
                    }
                    $allfinishingSelected = array_values(array_unique($allfinishingSelected));

//                    $data[$key11]['material_id']=$order->board_id;
                    $data[$key11]['all_finishing']=$allfinishingSelected;
                    if($order->thickness) {
                        $thickness = (float) $order->thickness; // ensure numeric

                        $data[$key11]['thickness_micro'] = $thickness;
                        $data[$key11]['thickness_mil'] = $thickness / 25.4;
                    }

                    $data[$key11]['tear_notch']=$order->tear_notch;
                    $data[$key11]['hanghole']=$order->hanghole;
                    $data[$key11]['hole']=$order->hole;
                    $data[$key11]['color']=$order->color;
                    $data[$key11]['order_form']=$order;
                    $data[$key11]['unit']="mm";

//                    dd($order);

                }
            }


            foreach ($data as $dt){
                $job_order=JobOrder::find($dt['id']);
                if(!$job_order){
                    $job_order = new JobOrder();

                }
                $job_order->id = $dt['id'] ?? null;
                $job_order->ref_order_id = $dt['ref_order_id'] ?? null;
                $job_order->user_id = $dt['sale_rep'] ?? null;
                $job_order->customer_id = $dt['customer_id'] ?? null;
                $job_order->product_id = $dt['image'] ?? null;
                $job_order->material_id = $dt['material_id'] ?? null;
                $job_order->cad_pdf_id = $dt['cad_pdf_id'] ?? null;
                $job_order->invoice_detail_id = $dt['order_form']->invoice_detail_id ?? null;
                $job_order->pdf_id = $dt['order_form']->pdf_id ?? null;
                $job_order->color_wing_order_id =  $dt['order_form']->color_wing_order_id ?? null;
                $job_order->ups_shipment_service_id =  $dt['order_form']->ups_shipment_service_id ?? null;
                $job_order->country = $dt['order_form']->country ?? null;
                $job_order->order_no = $dt['order_form']->order_no?? null;
                $job_order->name = $dt['job_name'] ?? null;
                $job_order->status = $dt['order_form']->status ?? null;
                $job_order->job_date = $dt['job_date'] ?? null;
                $job_order->delivery_date = $dt['delivery_date'] ?? null;
                $job_order->plan_id = $dt['order_form']->plan_id ?? null;
                $job_order->odo_id = $dt['order_form']->odoo_id ?? null;
                $job_order->odo_id_new = $dt['order_form']->odoo_id_new ?? null;
                $job_order->reprint_order_id = $dt['order_form']->reprint_order_id ?? null;
                $job_order->dimension = $dt['dimension'] ?? null;
                $job_order->thickness_mil = $dt['thickness_mil'] ?? null;
                $job_order->thickness_micro = $dt['thickness_micro'] ?? null;
                $job_order->hang_hole = $dt['hanghole'] ?? null;
                $job_order->tear_notch = $dt['tear_notch'] ?? null;
                $job_order->zipper = $dt['zipper'] ?? null;
                $job_order->no_of_label_per_roll = $dt['no_of_label_per_roll'] ?? null;
                $job_order->label_type = $dt['label_type'] ?? null;
                $job_order->core_dia = $dt['core_dia'] ?? null;
                $job_order->direction = $dt['direction'] ?? null;
                $job_order->color = $dt['color'] ?? null;
                $job_order->shipping_id = $dt['order_form']->shipping_id ?? null;
                $job_order->ship_status = $dt['order_form']->ship_status ?? 0;
                $job_order->shipment_status = $dt['order_form']->shipment_status ?? 0;
                $job_order->change_shipment = $dt['order_form']->change_shipment ?? 0;
                $job_order->is_approve = $dt['order_form']->is_approve ?? 0;
                $job_order->approve_by = $dt['order_form']->approve_by ?? null;
                $job_order->approve_by_manager = $dt['order_form']->approve_by_manager ?? null;
                $job_order->approve_comments = $dt['order_form']->approve_comments ?? null;
                $job_order->is_delivered = $dt['is_delivered'] ?? 0;
                $job_order->without_payment_status = $dt['order_form']->without_payment_status ?? 0;
                $job_order->without_payment_comment = $dt['order_form']->without_payment_comment ?? null;
                $job_order->special_requirement = $dt['special_requirement'] ?? null;
                $job_order->nfc_file = $dt['order_form']->nfc_file ?? null;
                $job_order->file_type = $dt['box_type'] ?? null;
                $job_order->all_finishing = json_encode($dt['all_finishing'] ?? null);
                $job_order->created_at = $dt['created_at'] ?? null;
                $job_order->updated_at = $dt['updated_at'] ?? null;
                $job_order->unit = $dt['unit'] ?? null;
                $job_order->print_machine = $dt['print_machine'] ?? null;
                $job_order->previous_order_ref = $dt['previous_order_ref'] ?? null;
                $job_order->hole = $dt['hole'] ?? null;
                $job_order->save();
            }
        }


}
