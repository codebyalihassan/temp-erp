<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportTicketActivityLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(SupportTicket::class, 'ticket_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function description()
    {
        $actor = optional($this->actor)->name ?: 'Someone';
        $meta = $this->metadata ?? [];

        switch ($this->action) {
            case 'CREATED':
                return "{$actor} created this ticket.";
            case 'ASSIGNED':
                $assigneeName = isset($meta['assignee_name']) ? $meta['assignee_name'] : 'a user';
                $round = isset($meta['round']) ? $meta['round'] : '';
                $closeNote = !empty($meta['can_close']) ? ' with permission to close' : ' for approval';
                return "{$actor} assigned this to {$assigneeName} (Round {$round}){$closeNote}.";
            case 'APPROVED':
                $note = !empty($meta['decision_note']) ? " — \"{$meta['decision_note']}\"" : '';
                return "{$actor} approved{$note}.";
            case 'REJECTED':
                $note = !empty($meta['decision_note']) ? " — \"{$meta['decision_note']}\"" : '';
                return "{$actor} rejected{$note}.";
            case 'REASSIGNED':
                $round = isset($meta['round']) ? $meta['round'] : '';
                return "{$actor} reassigned the ticket (Round {$round}).";
            case 'MODULE_UPDATED':
                $to = !empty($meta['to']) ? $meta['to'] : 'none';
                return "{$actor} set the module to {$to}.";
            case 'REOPENED':
                return "{$actor} reopened this ticket.";
            case 'COMMENTED':
                return "{$actor} commented.";
            case 'ATTACHMENT_ADDED':
                return "{$actor} added an attachment.";
            default:
                return "{$actor} updated the ticket.";
        }
    }
}
