<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMylarCost extends Model
{
    protected $table = 'chat_mylar_costs';

    protected $guarded = [];

    protected $casts = [
        'dimensions' => 'array',
        'finishing_ids' => 'array',
        'request_payload' => 'array',
        'ai_payload' => 'array',
        'response_payload' => 'array',
        'micron' => 'float',
        'weight_kg' => 'float',
        'shipment_weight_kg' => 'float',
        'unit_cost' => 'float',
        'shipment_cost' => 'float',
        'unit_cost_with_shipment' => 'float',
        'premium_percent' => 'float',
        'final_unit_cost' => 'float',
        'total_price' => 'float',
        'qty' => 'integer',
        'no_of_sku' => 'integer',
        'response_status' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function product()
    {
        return $this->belongsTo(UsCustomerOrderImg::class, 'product_id');
    }

    public function material()
    {
        return $this->belongsTo(UsOrderMaterial::class, 'material_id');
    }
}
