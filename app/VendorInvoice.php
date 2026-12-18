<?php

namespace App;

use App\Models\Customer;
use App\Models\UsOrderPackingList;
use Illuminate\Database\Eloquent\Model;


class VendorInvoice extends Model
{
    public function vendor_name(){
        return $this->hasOne(Vendor::class,'id','vendor_id');
    }
    public function company(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function paking_list(){
        return $this->hasOne(UsOrderPackingList::class,'id','paking_id')->with('packingDetail');
    }

}
