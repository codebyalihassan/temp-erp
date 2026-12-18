<?php

namespace App;

use App\Models\UsOrderPackingList;
use App\Models\UsShipmentTracking;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;


use OwenIt\Auditing\Contracts\Auditable;

class UpsShipmentService extends Model implements Auditable
{
    use \OwenIt\Auditing\Auditable;
    protected static function booted()
    {
        static::addGlobalScope('ordered', function (Builder $builder) {
            $builder->orderBy('order_by');
        });
    }

    public function shipmentCosts()
    {
        return $this->hasMany(QueryShipmentCost::class,"query_shipment_id");
    }

    public function times(){
        return $this->hasMany(TurnaroundTime::class,"shipment_service_id");
    }
}
