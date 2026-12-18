<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicketAssignment extends Model
{
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_APPROVED = 'APPROVED';
    public const STATUS_REJECTED = 'REJECTED';
    public const STATUS_CANCELLED = 'CANCELLED';

    protected $guarded = [];

    protected $casts = [
        'decided_at' => 'datetime',
        'can_close' => 'boolean',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigner_id');
    }

    public function statusIcon()
    {
        switch ($this->status) {
            case self::STATUS_PENDING:
                return '⏳';
            case self::STATUS_APPROVED:
                return '✅';
            case self::STATUS_REJECTED:
                return '❌';
            case self::STATUS_CANCELLED:
                return '⛔';
            default:
                return '•';
        }
    }
}
