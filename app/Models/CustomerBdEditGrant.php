<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerBdEditGrant extends Model
{
    protected $table = 'customer_bd_edit_grants';

    protected $fillable = [
        'customer_id',
        'sale_representative_id',
        'batch_key',
        'bd_id',
        'granted_by',
        'granted_at',
        'expires_at',
        'revoked_at',
        'status',
        'note',
    ];

    protected $casts = [
        'granted_at' => 'datetime',
        'expires_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function bdUser()
    {
        return $this->belongsTo(User::class, 'bd_id');
    }

    public function grantedByUser()
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
