<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ZohoSignWebhookEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'dispatched_at' => 'datetime',
        'processed_at' => 'datetime',
        'failed_at' => 'datetime',
    ];
}
