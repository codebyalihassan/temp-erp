<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerConversionRoundRobin extends Model
{
    protected $table = 'customer_conversion_round_robin';

    protected $fillable = [
        'last_assigned_user_id',
        'last_customer_id',
        'assignment_count',
    ];
}
