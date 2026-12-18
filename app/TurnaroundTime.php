<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class TurnaroundTime extends Model
{
    protected $fillable = [
        'shipment_service_id',
        'type',
        'text',
    ];

    public function shipmentService()
    {
        return $this->belongsTo(UpsShipmentService::class, 'shipment_service_id');
    }
}
