<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegrationOAuthAccount extends Model
{
    protected $table = 'integration_oauth_accounts';

    protected $fillable = [
        'provider',
        'access_token',
        'refresh_token',
        'access_token_expires_at',
        'accounts_domain',
        'scopes',
        'metadata',
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
        'access_token_expires_at' => 'datetime',
        'metadata' => 'array',
    ];
}
