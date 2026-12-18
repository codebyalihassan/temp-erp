<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CombinationDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function combination_detail_item(){
        return $this->hasMany('App\CombinationDetailItem','combination_detail_id','id')->with('sku_name');
    }
    public function machine(){
        return $this->hasOne('App\XmlMachine','id','machine_id');
    }
    public function dieBoard(){
        return $this->belongsTo('App\DieBoard','die_id');
    }

}
