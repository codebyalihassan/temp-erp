<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class CombinationOrder extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    public function main_order()
    {
        return $this->hasOne('App\Models\UsCustomerOrder', 'id', 'order_id')->with('order_takingDetail','sku_name_all');
    }
}
