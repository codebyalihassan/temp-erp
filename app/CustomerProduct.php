<?php

namespace App;

use App\Models\Country;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CustomerProduct extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function customer(){
        return $this->hasOne(Customer::class,'id','customer_id');
    }

}
