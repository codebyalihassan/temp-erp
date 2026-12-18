<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoicePaymentChase extends Model
{
    protected $table = 'invoice_payment_chases';

    protected $guarded = [];

    protected $casts = [
        'promised_pay_date' => 'date',
        'next_ask_at' => 'date',
        'last_notified_at' => 'datetime',
        'closed_at' => 'datetime',
        'last_ai_flagged' => 'boolean',
    ];

    public const STATUS_OPEN = 'open';
    public const STATUS_PROMISE_HOLD = 'promise_hold';
    public const STATUS_ESCALATED = 'escalated';
    public const STATUS_CLOSED = 'closed';

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function order()
    {
        return $this->belongsTo(UsCustomerOrder::class, 'order_id');
    }

    public function saleRep()
    {
        return $this->belongsTo(User::class, 'sale_rep_id');
    }

    public function logs()
    {
        return $this->hasMany(InvoicePaymentChaseLog::class, 'chase_id')->orderBy('id', 'desc');
    }

    public function scopeActive($query)
    {
        return $query->whereIn('status', [
            self::STATUS_OPEN,
            self::STATUS_PROMISE_HOLD,
            self::STATUS_ESCALATED,
        ]);
    }
}
