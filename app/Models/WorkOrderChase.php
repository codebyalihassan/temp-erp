<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkOrderChase extends Model
{
    protected $table = 'work_order_chases';

    protected $guarded = [];

    protected $casts = [
        'expected_ship_date' => 'date',
        'next_ask_at' => 'date',
        'last_notified_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public const STATUS_OPEN = 'open';
    public const STATUS_REASON_HOLD = 'reason_hold';
    public const STATUS_ESCALATED = 'escalated';
    public const STATUS_CLOSED = 'closed';

    public function order()
    {
        return $this->belongsTo(UsCustomerOrder::class, 'order_id');
    }

    public function logs()
    {
        return $this->hasMany(WorkOrderChaseLog::class, 'chase_id')->orderBy('id', 'desc');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_OPEN,
            self::STATUS_REASON_HOLD,
            self::STATUS_ESCALATED,
        ]);
    }
}
