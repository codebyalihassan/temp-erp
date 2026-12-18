<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoicePaymentChaseLog extends Model
{
    protected $table = 'invoice_payment_chase_logs';

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
    ];

    public function chase()
    {
        return $this->belongsTo(InvoicePaymentChase::class, 'chase_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
