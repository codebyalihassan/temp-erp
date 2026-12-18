<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChinaCostCalculatorLog extends Model
{
    protected $table = 'china_cost_calculator_logs';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
        'qty' => 'float',
        'unit_cost' => 'float',
        'total_price' => 'float',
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
