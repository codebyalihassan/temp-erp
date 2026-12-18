<?php

namespace App;

use Illuminate\Database\Eloquent\Model;


class DashboardToken extends Model
{
    protected $fillable = [
        'user_id',
        'token',
    ];
}
