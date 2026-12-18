<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class SkuPackingListDetail extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;

    protected $fillable = [
        'detail_id',
        'sku_id',
    ];

    public function sku(){
        return $this->belongsTo(OrderSkuName::class,'sku_id');
    }
}
