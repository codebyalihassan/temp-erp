<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class DesignerCommissionTarget extends Model
{
    protected $fillable = [
        'user_id',
        'display_name',
        'monthly_target',
    ];

    protected $casts = [
        'monthly_target' => 'integer',
    ];
}
