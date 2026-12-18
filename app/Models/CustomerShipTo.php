<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CustomerShipTo extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $appends = ['complete_address'];

    public function getCompleteAddressAttribute()
    {
        $address = [];
        if(!empty($this->company_name)) {
            $address[] = $this->company_name;
        }
        if(!empty($this->address)) {
            $address[] = $this->address;
        }
        if(!empty($this->street)) {
            $address[] = $this->street;
        }
        if(!empty($this->city)) {
            $address[] = $this->city;
        }
        if(!empty($this->state)) {
            $address[] = $this->state;
        }
        if(!empty($this->zipcode)) {
            $address[] = $this->zipcode;
        }
        return implode(", ", $address);
    }

    public function customer()
    {
        return   $this->belongsTo(Customer::class,'customer_id','id');
    }

}
