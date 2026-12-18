<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class UsPackingList extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function getPackingRefAttribute()
    {
        return "PL-".sprintf('%04d',$this->ref_no).date('-Y-m', strtotime($this->date));
    }
    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function customer_ship_to(){
        return $this->hasOne(CustomerShipTo::class,'id','ship_to');
    }
    public function packingDetail(){
        return $this->hasMany(UsPackingListDetail::class,'us_packing_list_id','id');
    }
    public function shipment(){
        return $this->hasOne(UsShipmentTracking::class,'id','shipment_id');
    }
}
