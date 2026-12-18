<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use OwenIt\Auditing\Contracts\Auditable;

class Account extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function currency(){
        return $this->hasOne(Currency::class,'id','currency_id');
    }
}
