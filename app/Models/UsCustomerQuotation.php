<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class UsCustomerQuotation extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $appends = ['quot_ref'];

    public function getQuotRefAttribute()
    {
        return sprintf('%04d',$this->id).date('-Y-m',strtotime($this->date));
    }
    public function quotation_detail(){
        return $this->hasMany(UsCustomerQuotationsDetail::class,'quotation_id','id');
    }
    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }
    public function customer_ship_to(){
        return $this->hasOne(CustomerShipTo::class,'id','ship_to');
    }
}
