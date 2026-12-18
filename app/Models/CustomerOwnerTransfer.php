<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerOwnerTransfer extends Model
{
    protected $table = 'customer_owner_transfers';

    protected $fillable = [
        'customer_id',
        'from_owner_id',
        'to_owner_id',
        'comment',
        'transferred_by',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function fromOwner()
    {
        return $this->belongsTo(User::class, 'from_owner_id');
    }

    public function toOwner()
    {
        return $this->belongsTo(User::class, 'to_owner_id');
    }

    public function transferredBy()
    {
        return $this->belongsTo(User::class, 'transferred_by');
    }
}
