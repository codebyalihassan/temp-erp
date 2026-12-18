<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class RateLog extends Model
{
    public function customer(){
        return $this->belongsTo('App\Models\Customer');
    }
}
