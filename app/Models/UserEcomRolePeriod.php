<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserEcomRolePeriod extends Model
{
    protected $table = 'user_ecom_role_periods';

    protected $fillable = [
        'user_id',
        'started_at',
        'ended_at',
        'changed_by',
        'source',
        'notes',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function changer()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public function scopeActive($query)
    {
        return $query->whereNull('ended_at');
    }

    /**
     * Periods that overlap [from, to).
     */
    public function scopeOverlapping($query, string $from, string $to)
    {
        return $query
            ->where('started_at', '<', $to)
            ->where(function ($q) use ($from) {
                $q->whereNull('ended_at')
                    ->orWhere('ended_at', '>', $from);
            });
    }
}
