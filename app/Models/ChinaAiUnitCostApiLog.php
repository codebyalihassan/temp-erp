<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChinaAiUnitCostApiLog extends Model
{
    protected $table = 'china_ai_unit_cost_api_logs';

    protected $guarded = [];

    protected $casts = [
        'request_payload' => 'array',
        'ai_payload' => 'array',
        'ai_response' => 'array',
        'calculation' => 'array',
        'response_payload' => 'array',
        'query_info' => 'array',
        'dimension' => 'array',
        'qtys' => 'array',
        'finish_ids' => 'array',
        'finishes' => 'array',
        'all_finishing' => 'array',
        'extra_finishes' => 'array',
        'first' => 'array',
        'pasting' => 'array',
        'glass' => 'array',
        'sku_qty1' => 'array',
        'sku_qty2' => 'array',
        'sku_qty3' => 'array',
        'response_status' => 'integer',
        'quantity' => 'integer',
        'no_of_skus' => 'integer',
        'micron' => 'float',
        'mil' => 'float',
        'shipment_service_id' => 'integer',
        'customer_id' => 'integer',
        'sale_representative_id' => 'integer',
        'final_unit_cost' => 'float',
        'query_id' => 'integer',
        'query_detail_id' => 'integer',
        'duration_ms' => 'integer',
        'hanghole' => 'integer',
        'tear_notch' => 'integer',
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

    public function customerQuery()
    {
        return $this->belongsTo(UsCustomerOrderLastest::class, 'query_id');
    }
}
