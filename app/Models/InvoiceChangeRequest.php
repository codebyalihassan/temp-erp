<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceChangeRequest extends Model
{
    protected $guarded = [];

    protected $casts = [
        'changing_data' => 'array',
        'approved_at'  => 'datetime',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class)->withTrashed();
    }

    public function submittedByUser()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function approvedByUser()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }
}
