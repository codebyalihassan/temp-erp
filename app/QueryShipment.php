<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Contracts\Auditable;


class QueryShipment extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected $guarded = [];

    public function shipmentCosts()
    {
        return $this->hasMany(QueryShipmentCost::class);
    }
}
