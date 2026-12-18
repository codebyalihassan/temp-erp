<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErpLoginSession extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_LOGGED_OUT = 'logged_out';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    public const METHOD_PASSWORD = 'password';
    public const METHOD_ZOHO = 'zoho';

    protected $table = 'erp_login_sessions';

    protected $fillable = [
        'user_id',
        'device_id',
        'session_id',
        'login_method',
        'ip_address',
        'user_agent',
        'login_at',
        'logout_at',
        'last_activity_at',
        'status',
    ];

    protected $casts = [
        'login_at' => 'datetime',
        'logout_at' => 'datetime',
        'last_activity_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(ErpDevice::class, 'device_id');
    }
}
