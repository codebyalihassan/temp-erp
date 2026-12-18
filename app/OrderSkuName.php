<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;
class OrderSkuName extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    public function order_form(){
        return $this->hasOne('App\Models\UsCustomerOrder','id','order_id');
    }
    public function sku_refname(){
        $name=$this->name;
        $id=$this->id;
        return "P247-".$id."-".$name;
    }
    public function ship_details()
    {
        return $this->hasMany('App\SkuPackingListDetail', 'sku_id', 'id');
    }
}
