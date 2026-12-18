<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CombinationDetailItem extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function combination_detail(){
            return $this->hasOne('App\CombinationDetail','id','combination_detail_id');
    }
    public function sku_name(){
        return $this->hasOne('App\OrderSkuName','id','product_id');

    }

}
