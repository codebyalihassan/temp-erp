<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderShipmentAddress extends Model
{
    protected $table = 'order_shipment_addresses';

    protected $fillable = [
        'order_id',
        'shipment_id',
        'percentage',
        'qty',
        'price',
    ];

    protected $casts = [
        'percentage' => 'float',
        'qty' => 'float',
        'price' => 'float',
    ];

    public function order()
    {
        return $this->belongsTo(UsCustomerOrder::class, 'order_id');
    }

    public function shipment()
    {
        return $this->belongsTo(CustomerShipTo::class, 'shipment_id');
    }
}
