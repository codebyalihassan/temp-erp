<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class RealTimeUppingCache extends Model
{
    protected $table = 'real_time_upping_caches';

    protected $fillable = [
        'payload_hash',
        'upping_source',
        'product_id',
        'payload',
        'response',
    ];
}
