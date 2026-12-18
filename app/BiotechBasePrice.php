<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;

class BiotechBasePrice extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $table='biotech_base_prices';
    protected $fillables = [ 'id'];
//    public function contractor_base_price(){
//        return $this->hasMany(HrmContractorBaseprice::class,'base_price_id','id');
//    }
}
