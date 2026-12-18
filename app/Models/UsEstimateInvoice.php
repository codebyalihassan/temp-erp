<?php

namespace App\Models;

use App\Pdf;
use App\CommercialOrder;
use App\Tag;
use App\UpsShipmentService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class UsEstimateInvoice extends Model implements Auditable
{

    use \OwenIt\Auditing\Auditable;

    protected $table = 'us_estimate_invoice';

    use HasFactory;

    protected $appends = ['inv_ref', 'time_calculate','is_shipment_address_complete'];

    protected $casts = [
        'superseded_at' => 'datetime',
    ];

    public function getinvRefAttribute()
    {
        return sprintf('%04d', $this->id) . date('-Y-m', strtotime($this->date));
    }
    public function querytag()
    {
        return $this->belongsTo(Tag::class, 'tags', 'id');
    }
    public function getTimeCalculateAttribute()
    {
//        $obj = new \App\Traits\MyClass();
//        $finishes = $obj->time_calculate($this);
//        return $finishes;
    }

    public function estimate_detail()
    {
        return $this->hasMany(UsEstimateInvoiceDetails::class, 'invoice_id', 'id');
    }
    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class,"ups_shipment_service_id");
    }
    
    public function invoice()
    {
        return $this->hasOne(Invoice::class,"id","id");
    }

    public function customer()
    {
        return $this->hasOne(Customer::class, 'id', 'customer_id');
    }

    public function customer_ship_to()
    {
        return $this->hasOne(CustomerShipTo::class, 'id', 'ship_to');
    }

    public function querymain()
    {
        return $this->hasOne(UsCustomerOrderLastest::class, 'id', 'po_num')->with('order_Detail');
    }

    public function sinalitequerymain()
    {
        return $this->hasOne(CommercialOrder::class, 'id', 'po_num');
    }

    public function sale_person_name()
    {
        return $this->belongsTo(User::class, 'sale_rep');
    }
//    public function customer_payment_status_detail(){
//        return $this->hasMany(UsCustomerAccountPaymentStatusDetail::class,'invoice_id','id')->orderBy('created_at','desc');
//    }


    public function getIsShipmentAddressCompleteAttribute()
    {
        $details = $this->estimate_detail;
        $shippingIds = $details->pluck("ship_to")->toArray();
        $shippingIds = array_filter($shippingIds, function ($value) {
            return !is_null($value) && $value !== 0;
        });
        return count($shippingIds) == $details->count();
    }
    public function getMainRfqQueryAttribute()
    {
        if($this->id>50000){
            $order_taking=$this->querymain;
            unset($order_taking->order_Detail);
        }else{
            $order_taking=json_decode($this->json);
        }
        return $order_taking;
    }
}