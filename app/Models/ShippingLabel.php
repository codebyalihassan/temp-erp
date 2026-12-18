<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use App\Models\Customer;

class ShippingLabel extends Model
{

    public function customer(){
        return $this->hasOne(Customer::class,'id','company_name');
    }
}
