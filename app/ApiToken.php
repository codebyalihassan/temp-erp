<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'token',
        'refresh_token',
        'expires_at',
        'last_used_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'last_used_at' => 'datetime',
    ];

    /**
     * Get the user that owns the token
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Check if token is expired
     */
    public function isExpired()
    {
        if (!$this->expires_at) {
            return false; // No expiry set
        }
        return $this->expires_at->isPast();
    }

    /**
     * Update last used timestamp
     */
    public function updateLastUsed()
    {
        $this->last_used_at = now();
        $this->save();
    }
}
