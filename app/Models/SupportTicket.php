<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SupportTicket extends Model
{
    public const STATUS_OPEN = 'OPEN';
    public const STATUS_ASSIGNED = 'ASSIGNED';
    public const STATUS_APPROVED_PENDING_IT = 'APPROVED_PENDING_IT';
    public const STATUS_REJECTED_PENDING_IT = 'REJECTED_PENDING_IT';
    public const STATUS_CLOSED = 'CLOSED';

    public const PRIORITIES = ['LOW', 'MEDIUM', 'HIGH', 'URGENT'];

    protected $guarded = [];

    protected $casts = [
        'closed_at' => 'datetime',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $ticket) {
            if (empty($ticket->ticket_no)) {
                $max = (int) self::max('ticket_no');
                $ticket->ticket_no = $max + 1;
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignments()
    {
        return $this->hasMany(SupportTicketAssignment::class, 'ticket_id')->orderBy('round');
    }

    public function pendingAssignment()
    {
        return $this->hasOne(SupportTicketAssignment::class, 'ticket_id')
            ->where('status', SupportTicketAssignment::STATUS_PENDING)
            ->orderBy('round', 'desc');
    }

    public function attachments()
    {
        return $this->hasMany(SupportTicketAttachment::class, 'ticket_id');
    }

    public function comments()
    {
        return $this->hasMany(SupportTicketComment::class, 'ticket_id');
    }

    public function activities()
    {
        return $this->hasMany(SupportTicketActivityLog::class, 'ticket_id');
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function scopeVisibleTo($query, ?User $user = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if (SupportTicket::userIsItStaff($user)) {
            return $query;
        }

        return $query->where(function ($q) use ($user) {
            $q->where('creator_id', $user->id)
                ->orWhereHas('assignments', function ($assignmentQuery) use ($user) {
                    $assignmentQuery->where('assignee_id', $user->id);
                });
        });
    }

    public static function userIsItStaff(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        return checkUserRoles('it_department', 'admin', 'developer');
    }

    public static function userIsItAdmin(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        return checkUserRoles('admin', 'developer');
    }

    public function userCanParticipate(?User $user = null): bool
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return false;
        }

        if (self::userIsItStaff($user)) {
            return true;
        }

        if ((int) $this->creator_id === (int) $user->id) {
            return true;
        }

        return $this->assignments()->where('assignee_id', $user->id)->exists();
    }

    public function statusLabel()
    {
        switch ($this->status) {
            case self::STATUS_OPEN:
                return 'Open';
            case self::STATUS_ASSIGNED:
                return 'Assigned';
            case self::STATUS_APPROVED_PENDING_IT:
                return 'Approved — IT Review';
            case self::STATUS_REJECTED_PENDING_IT:
                return 'Rejected — IT Review';
            case self::STATUS_CLOSED:
                return 'Closed';
            default:
                return $this->status;
        }
    }

    public function statusBadgeClass()
    {
        switch ($this->status) {
            case self::STATUS_OPEN:
                return 'label-primary';
            case self::STATUS_ASSIGNED:
                return 'label-warning';
            case self::STATUS_APPROVED_PENDING_IT:
                return 'label-success';
            case self::STATUS_REJECTED_PENDING_IT:
                return 'label-danger';
            case self::STATUS_CLOSED:
                return 'label-default';
            default:
                return 'label-default';
        }
    }
}
