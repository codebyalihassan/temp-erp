<?php

namespace App;

use App\Models\Customer;
use App\Models\CustomerShipTo;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class VendorPo extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $appends = ['po_ref'];

    public function getPoRefAttribute()
    {
        return "P".sprintf('%03d',$this->id);
    }
    public function details(){
        return $this->hasMany(VendorPoDetail::class,'vendor_po_id','id');
    }
    public function vendor_name(){
        return $this->hasOne(Vendor::class,'id','vendor_id');
    }
    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function customer_ship_tos()
    {
        return $this->hasOne(CustomerShipTo::class,'id','ship_to');

    }
}
