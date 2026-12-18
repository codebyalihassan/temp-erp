<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LiveChatNotification extends Model
{
    protected $guarded = [];

    protected $casts = [
        'acknowledged_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function assignedUser()
    {
        return $this->belongsTo(\App\Models\User::class, 'assigned_user_id');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    public function scopeAcknowledged($query)
    {
        return $query->where('status', 'acknowledged');
    }

    public function scopeForUser($query, $userId)
    {
        return $query->where('assigned_user_id', $userId);
    }
}
