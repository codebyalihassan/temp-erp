<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LabelPriceApiLog extends Model
{
    protected $fillable = [
        'user_id',
        'request_payload',
        'response_payload',
        'response_status',
        'ip_address',
        'user_agent',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'response_status' => 'integer',
    ];
}
