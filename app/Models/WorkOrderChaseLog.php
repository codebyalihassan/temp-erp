<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrderChaseLog extends Model
{
    protected $table = 'work_order_chase_logs';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
    ];

    public function chase()
    {
        return $this->belongsTo(WorkOrderChase::class, 'chase_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
