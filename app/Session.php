<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class Session extends Model
{

    protected $fillable = [
        'id',
        'user_id',
        'ip_address',
        'latitude',
        'longitude',
        'user_agent',
        'last_activity',
        'active',
    ];


    protected $guarded = [];
    protected $keyType = 'string'; // 👈 Add this
    public $incrementing = false;  // 👈 Add this
}
