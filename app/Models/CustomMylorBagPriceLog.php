<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomMylorBagPriceLog extends Model
{
    protected $table = 'custom_mylor_bag_price_logs';

    protected $fillable = [
        'imageid',
        'board_id',
        'no_of_sku',
        'qtys',
        'micro',
        'mil',
        'ship',
        'dimensionall',
        'all_finishing',
        'tiers',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'qtys'          => 'array',
        'dimensionall'  => 'array',
        'all_finishing' => 'array',
        'tiers'         => 'array',
    ];
}
