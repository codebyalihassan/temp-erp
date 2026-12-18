<?php

namespace App\Models;

use App\InvoiceLayout;
use App\InvoicePlacedObject;
use App\InvoicePlan;
use App\LabelType;
use App\Notification;
use App\OrderSkuName;
use App\Pdf;
use App\ProjectCalculation;
use App\Models\Facility;
use App\QueryDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Auth;
use OwenIt\Auditing\Contracts\Auditable;

class UsCustomerOrder extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable, SoftDeletes;

    protected $appends = [
        'order_ref',
        'new_status2',
        'dimension_view',
        'production_type_name',
        'production_stages_name',
        'production_stage_current',
        'production_stage_options',
    ];

    public function getNewStatus2Attribute()
    {
        try {
            $obj = new \App\Traits\NewCheck();
            $status = $obj->status_order2($this);
            return $status;
        } catch (\Exception $e) {
            // Log or handle the error appropriately
            // For now, returning a default status of 1
            return 1;
        }
    }

    public function getDimensionViewAttribute()
    {
        $dimension = json_decode($this->dimension);
        $text = "";
        if ($dimension) {
            foreach ($dimension as $key => $dt) {
                if ($key === 0) {
                    $text .= $dt;
                } else {
                    $text .= " x " . $dt;
                }
            }
            $text = rtrim($text, " x");
        }
        return $text;
    }

    public function getOrderRefAttribute()
    {
        return sprintf('%04d', $this->ref_order_id) . date('-Y-m', strtotime($this->job_date));
    }

    protected $table = 'us_customer_order';

    public function customer()
    {
        return $this->belongsTo('App\Models\Customer')->withoutGlobalScope('is_dispute');
    }
    public function countryname()
    {
        return $this->belongsTo('App\CountrySource', "country");
    }
    public function approveByUser()
    {
        return $this->belongsTo('App\Models\User', "approve_by");
    }

    public function order_takingDetail()
    {
        return $this->hasMany('App\Models\UsCustomerOrderDetails', 'us_customer_order_id', 'id')->with('invoice_detail');
    }

    public function invoice()
    {
        return $this->belongsTo('App\Models\Invoice', 'inv_no');
    }
    
    public function siblings()
    {
        return $this->hasMany('App\Models\UsCustomerOrder', 'inv_no', 'inv_no');
    }

    public function shareApprove()
    {
        return $this->belongsTo(Pdf::class, 'pdf_id');
    }

    public function logs()
    {
        return $this->hasMany('App\OrderStatusLog', 'order_id', 'id');
    }

    public function sku_name_all()
    {
        return $this->hasMany('App\OrderSkuName', 'order_id', 'id');
    }

    public function packingLists()
    {
        return $this->belongsToMany(
            UsOrderPackingList::class,
            'us_customer_order_packing_lists',
            'us_customer_order_id',
            'packing_list_id'
        )->withTimestamps();
    }

    public function sku_name_all_with_select()
    {
        return $this->hasMany('App\OrderSkuName', 'order_id', 'id')->select("id", "name", "qty","order_id","ComponentName");
    }

    //
    public function sale_represent()
    {
        return $this->hasOne('App\Models\User', 'id', 'sale_rep')->withoutGlobalScope(ActiveScope::class);
    }

    public function usOrderImg()
    {
        return $this->belongsTo('App\Models\UsCustomerOrderImg', 'image');
    }

    public function shipment_address()
    {
        return $this->hasOne('App\Models\CustomerShipTo', 'id', 'shipping_id');
    }

    public function orderShipmentAddresses()
    {
        return $this->hasMany(OrderShipmentAddress::class, 'order_id');
    }

    public function shipmentAddresses()
    {
        return $this->belongsToMany(
            CustomerShipTo::class,
            'order_shipment_addresses',
            'order_id',
            'shipment_id'
        )->withPivot(['percentage', 'qty', 'price'])->withTimestamps();
    }

    public function facility()
    {
        return $this->belongsTo(Facility::class, 'facility_id');
    }

    public function qc_view()
    {
        return $this->hasOne('App\Pdf', 'id', 'pdf_id');
    }

    public function inv_detail()
    {
        return $this->belongsTo('App\Models\InvoiceDetail', 'invoice_detail_id');
    }

    public function workOrderChases()
    {
        return $this->hasMany(WorkOrderChase::class, 'order_id');
    }

    public function activeWorkOrderChases()
    {
        return $this->hasMany(WorkOrderChase::class, 'order_id')->active();
    }
    
    public function labelType()
    {
        return $this->belongsTo(LabelType::class, 'label_type');
    }

    public function labelDirection()
    {
        return $this->belongsTo(QueryDirection::class, 'direction','value');
    }

    public function detail()
    {
        return $this->hasOne('App\Models\UsCustomerOrderDetails');
    }
    
    public function combination()
    {
        return $this->belongsTo('App\Combination');
    }
    
    public function oldOrder()
    {
        return $this->belongsTo(self::class, 'old_order_no', 'ref_order_id');
    }

    public function getSkusAttribute()
    {
        $names = json_decode($this->sku_name);
        $qty = json_decode($this->sku_qty);
        $arr = [];
        foreach ($names as $key => $name) {
            $arr[] = (object)['name' => $name, 'qty' => $qty[$key]];
        }
        return $arr;
    }

    protected static function boot()
    {
        parent::boot();


        static::saved(function ($record) {
            if ((int) $record->shipping_id < 1) {
                return;
            }

            if ($record->wasRecentlyCreated && function_exists('ensureOrderShipmentAddress')) {
                ensureOrderShipmentAddress((int) $record->id, (int) $record->shipping_id);
            } elseif ($record->wasChanged('shipping_id') && function_exists('replaceOrderShipmentAddress')) {
                replaceOrderShipmentAddress(
                    (int) $record->id,
                    (int) $record->shipping_id,
                    (int) $record->getOriginal('shipping_id')
                );
            }

            $changes = $record->getDirty();
            if (array_key_exists("new_status", $changes) && $changes["new_status"] == 3) {
                $user_id = $record->sale_represent->user_id;
                $title = $record->order_ref;
                $body = "Your order has been send for Production";
                $image = url('notification/order.png');
                $unread_users = json_encode([$user_id]);
                Notification::create(compact("title", "body", "image", "unread_users"));
            }
            $order = $record;
            if (isset($order->country) && $order->country == 1) {

                if (isset($order->order_takingDetail[0]->invoice_detail->json) && json_decode($order->order_takingDetail[0]->invoice_detail->json)->type == 1) //folding carton only goes to biotech
                {
                    // $payload = $order->toArray();


                    // $res = Http::post('https://biotecherp.work/api/fetch/print247/order/update', $payload);
                    // \Log::info('ordersdddd outtt resss');
                    // \Log::info($res);
                }
            }
            //            }
            //dd($record);
            $all_sku = json_decode($record->sku_name);
            $all_qty = json_decode($record->sku_qty);
            $oldSkuName = json_decode($record->getOriginal('sku_name'));
            //            dd($oldSkuName);
            if ($all_qty && !checkUserRoles("developer")) {
                $id_all = array();
                // if (isset($all_sku)) {
                //     foreach ($all_sku as $key_sku => $sku_name_value) {
                //         if (isset($all_qty[$key_sku])) {

                //             $orderSkuName = OrderSkuName::where('name', @$oldSkuName[$key_sku])->where('order_id', $record->id)->first();
                //             if (!$orderSkuName) {
                //                 $orderSkuName = new OrderSkuName();
                //             }
                //             $orderSkuName->order_id = $record->id;
                //             $orderSkuName->name = $sku_name_value;
                //             $orderSkuName->qty = $all_qty[$key_sku];
                //             $orderSkuName->save();
                //             $idsku = $orderSkuName->id;
                //             $ordernew = UsCustomerOrder::withTrashed()->find($orderSkuName->order_id);
                //             $orderSkuName->id_ref = "P247-" . $ordernew->ref_order_id . "-" . $idsku;
                //             $orderSkuName->save();
                //             $id_all[$key_sku] = $orderSkuName->id;
                //         }
                //     }
                // }

                // $delete = OrderSkuName::whereNotIn('id', $id_all)->where('order_id', $record->id)->delete();
            }
        });
    }

    public function qc_check()
    {
        return $this->hasOne(Pdf::class, 'id', 'pdf_id');
    }

    public function getPlanAttribute()
    {
        $order = $this;
        $invoiceDetail = $order->inv_detail;
        $invoice_id = @$invoiceDetail->invoice_id;
        $orderQty = (int)@$invoiceDetail->unit_quantity;
        $orderDetail = json_decode(@$invoiceDetail->json);
        if (!$orderDetail) {
            return null;
        }
        $found = false;
        for ($tier = 1; $tier <= 3; $tier++) {
            $column = "sku_qty" . $tier;

            if (property_exists($orderDetail, $column)) {
                $qty = array_sum(json_decode($orderDetail->$column));
                if ($qty == $orderQty) {
                    $found = true;
                    break;
                }
            } else {
                return NULL;
            }
        }
        if (!$found) {
            return null;
        }

        $plans = null;
        if (property_exists($orderDetail, 'plans')) {
            $plans = $orderDetail->plans;
        }
        $plans = json_decode($plans);
        $plan_name = @$plans[$tier - 1];
        $query_id = $orderDetail->us_customer_order_id;
        $data = DB::table("invoice_plans")->where("query_id", $query_id)->where("tier", $tier)->where("plan_method", $plan_name)->where("invoice_id", $invoice_id)->first();

        // dd($data,$query_id,$tier,$plan_name,$invoice_id);
        if (@$data && Auth::user() && Auth::user()->id == 54) {
            $layouts = InvoiceLayout::where("project_id", $data->id)->get();
            $copies = 0;
            foreach ($layouts as $layout) {
                $total_usage = $layout->placedObjects->where("order_no", $this->inv_detail->order_no)->sum("AreaUsage");
                $layout->total_usage = $total_usage;
                $copies = $copies + (int)(($layout->Copies / 100) * $total_usage);
            }
            //            $layoutsids=$layouts->pluck("id")->toArray();
            //            $placeobject=InvoicePlacedObject::wherein('xml_layout_id',$layoutsids)->where('order_no',$this->inv_detail->order_no)->get();
            //            $area_usage=$placeobject->sum("AreaUsage");


            $total_sheets = $copies;
            $data->total_sheets = $copies;
            $data->sheet_size = $layouts[0]->CutSheetSize;
        }
        return $data;
    }

    public function getPlanIdAttribute()
    {
        return $this->plan ? $this->plan->id : null;
    }

    public function queryDetail()
    {
        return $this->belongsTo(UsCustomerOrderLatestDetails::class, "order_no", "order_no");
    }


    public function getFinalStatusNameAttribute()
    {
        $status="";
        if($this->final_status==0){
            $status="In Production";
        }elseif($this->final_status==1){
            $status="Packing List Created";
        } elseif($this->final_status==2){
            $status="In Transit";
        }elseif($this->final_status==3){
            $status="Delivered";
        }elseif($this->final_status==4){
            $status="Partial Delivered";
        }
        return $status;
    }

    public function getProductionTypeNameAttribute()
    {
        $detailType = (int) optional($this->queryDetail)->type;

        if ($detailType === 1) {
            return 'Folding Carton';
        }

        if ($detailType === 2) {
            return 'Pouches';
        }

        if ($detailType === 3) {
            return 'Label';
        }

        return 'Others';
    }

    public function getProductionStagesNameAttribute()
    {
        return implode(' -> ', $this->production_stage_options);
    }

    public function getProductionStageOptionsAttribute()
    {
        return $this->productionStageOptions();
    }

    public function getProductionStageCurrentAttribute()
    {
        $stages = $this->productionStageOptions();
        $savedStage = trim((string) $this->production_stage);

        if ($savedStage !== '' && in_array($savedStage, $stages, true)) {
            return $savedStage;
        }

        return '';
        return $stages[0] ?? '';
    }

    public function productionStageOptions(): array
    {
        $type = $this->production_type_name;

        if ($type === 'Label') {
            return [
                'Printing',
                'Lamination',
                'Finishes',
                'Die cutting/ On roll',
            ];
        }

        if ($type === 'Pouches') {
            return [
                'Printing',
                'Lamination',
                'Cutting',
                'Finishes (UV, Gloss ,Matt etc)',
                'Pouch making',
                'Packing',
            ];
        }

        return [
            'Printing',
            'Lamination',
            'Finishes',
            'Die cutting',
            'Double tape',
            'Machine gluing',
            'Packing',
        ];
    }

    public function getBusinessDaysAttribute()
    {
        return calculateBusinessDays($this->job_date);
        // return $days;
    }
}
