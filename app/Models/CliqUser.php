<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CliqUser extends Model
{
    protected $fillable = [
        'email_id',
        'zuid',
        'zoid',
        'display_name',
        'name',
        'organization_id',
        'user_type',
        'cliq_user_id',
        'user_id',
        'last_synced_at',
    ];

    protected $casts = [
        'last_synced_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
