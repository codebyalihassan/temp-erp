<?php

namespace App\Services;

use App\Models\SupportTicket;
use App\Models\SupportTicketActivityLog;
use App\Models\SupportTicketAssignment;
use App\Models\SupportTicketAttachment;
use App\Models\SupportTicketComment;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SupportTicketService
{
    public const ALLOWED_MIMES = [
        'image/jpeg', 'image/png', 'image/gif', 'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain', 'text/csv',
        'application/zip', 'application/x-zip-compressed',
    ];

    public const MAX_FILE_BYTES = 10 * 1024 * 1024;
    public const MAX_FILES_PER_REQUEST = 5;

    public function assertParticipant(SupportTicket $ticket, ?User $user = null): void
    {
        if (!$ticket->userCanParticipate($user)) {
            abort(Response::HTTP_FORBIDDEN, 'You do not have access to this ticket.');
        }
    }

    public function assertItStaff(?User $user = null): void
    {
        if (!SupportTicket::userIsItStaff($user)) {
            abort(Response::HTTP_FORBIDDEN, 'IT staff access required.');
        }
    }

    public function createTicket(array $data, array $attachments = []): SupportTicket
    {
        $user = Auth::user();

        $ticket = DB::transaction(function () use ($data, $attachments, $user) {
            $ticket = SupportTicket::create([
                'subject' => $data['subject'],
                'description' => $data['description'],
                'priority' => $data['priority'] ?? 'MEDIUM',
                'module' => $data['module'] ?? null,
                'status' => SupportTicket::STATUS_OPEN,
                'creator_id' => $user->id,
            ]);

            $this->logActivity($ticket, 'CREATED', $user->id);

            if (!empty($attachments)) {
                $this->saveAttachmentsFromPayload($ticket, $attachments, $user->id);
            }

            return $ticket->fresh(['creator']);
        });

        $this->notifyTicketCreated($ticket);

        return $ticket;
    }

    public function assign(SupportTicket $ticket, int $assigneeId, ?string $note = null, bool $isReassign = false, bool $canClose = false): SupportTicket
    {
        $this->assertItStaff();
        $actor = Auth::user();
        $assignee = User::findOrFail($assigneeId);

        $ticket = DB::transaction(function () use ($ticket, $assignee, $note, $isReassign, $actor, $canClose) {
            $ticket = SupportTicket::lockForUpdate()->findOrFail($ticket->id);

            if ($ticket->status === SupportTicket::STATUS_ASSIGNED && !$isReassign) {
                abort(Response::HTTP_CONFLICT, 'Use reassign while an approval is pending.');
            }

            if (!in_array($ticket->status, [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_APPROVED_PENDING_IT,
                SupportTicket::STATUS_REJECTED_PENDING_IT,
                SupportTicket::STATUS_ASSIGNED,
            ], true)) {
                abort(Response::HTTP_CONFLICT, 'Ticket cannot be assigned from current status.');
            }

            $pending = $ticket->assignments()->where('status', SupportTicketAssignment::STATUS_PENDING)->first();
            if ($pending) {
                $pending->update(['status' => SupportTicketAssignment::STATUS_CANCELLED]);
                $this->logActivity($ticket, 'REASSIGNED', $actor->id, [
                    'round' => $pending->round,
                    'assignee_id' => $pending->assignee_id,
                ]);
            }

            $lastRound = (int) $ticket->assignments()->max('round');
            $newRound = $lastRound + 1;

            SupportTicketAssignment::create([
                'ticket_id' => $ticket->id,
                'assignee_id' => $assignee->id,
                'assigner_id' => $actor->id,
                'round' => $newRound,
                'status' => SupportTicketAssignment::STATUS_PENDING,
                'note' => $note,
                'can_close' => $canClose,
            ]);

            $ticket->update(['status' => SupportTicket::STATUS_ASSIGNED]);

            $this->logActivity($ticket, 'ASSIGNED', $actor->id, [
                'round' => $newRound,
                'assignee_id' => $assignee->id,
                'assignee_name' => $assignee->name,
                'can_close' => $canClose,
            ]);

            return $ticket->fresh(['assignments.assignee', 'assignments.assigner', 'creator']);
        });

        $this->notifyTicketAssigned($ticket, $assignee, $actor, $note, $canClose);

        return $ticket;
    }

    public function updateModule(SupportTicket $ticket, ?string $module): SupportTicket
    {
        $this->assertItStaff();
        $actor = Auth::user();

        return DB::transaction(function () use ($ticket, $module, $actor) {
            $ticket = SupportTicket::lockForUpdate()->findOrFail($ticket->id);
            $from = $ticket->module;
            $ticket->update(['module' => $module]);
            $this->logActivity($ticket, 'MODULE_UPDATED', $actor->id, [
                'from' => $from,
                'to' => $module,
            ]);

            return $ticket->fresh();
        });
    }

    public function decide(SupportTicket $ticket, string $decision, ?string $decisionNote = null): SupportTicket
    {
        $user = Auth::user();

        return DB::transaction(function () use ($ticket, $decision, $decisionNote, $user) {
            $ticket = SupportTicket::lockForUpdate()->findOrFail($ticket->id);

            if ($ticket->status !== SupportTicket::STATUS_ASSIGNED) {
                abort(Response::HTTP_CONFLICT, 'Ticket is not awaiting assignee decision.');
            }

            $assignment = $ticket->assignments()
                ->where('status', SupportTicketAssignment::STATUS_PENDING)
                ->latest('round')
                ->first();

            if (!$assignment || (int) $assignment->assignee_id !== (int) $user->id) {
                abort(Response::HTTP_FORBIDDEN, 'Only the current assignee can approve or reject.');
            }

            if ($assignment->can_close) {
                abort(Response::HTTP_CONFLICT, 'This assignment must be closed instead of approved or rejected.');
            }

            $decision = strtoupper($decision);
            if ($decision === 'APPROVE') {
                $assignment->update([
                    'status' => SupportTicketAssignment::STATUS_APPROVED,
                    'decision_note' => $decisionNote,
                    'decided_at' => now(),
                ]);
                $ticket->update(['status' => SupportTicket::STATUS_APPROVED_PENDING_IT]);
                $this->logActivity($ticket, 'APPROVED', $user->id, [
                    'round' => $assignment->round,
                    'decision_note' => $decisionNote,
                ]);
            } elseif ($decision === 'REJECT') {
                $assignment->update([
                    'status' => SupportTicketAssignment::STATUS_REJECTED,
                    'decision_note' => $decisionNote,
                    'decided_at' => now(),
                ]);
                $ticket->update(['status' => SupportTicket::STATUS_REJECTED_PENDING_IT]);
                $this->logActivity($ticket, 'REJECTED', $user->id, [
                    'round' => $assignment->round,
                    'decision_note' => $decisionNote,
                ]);
            } else {
                abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Invalid decision.');
            }

            return $ticket->fresh(['assignments.assignee', 'creator']);
        });
    }

    public function close(SupportTicket $ticket, bool $approveAndClose = false): SupportTicket
    {
        $actor = Auth::user();

        $ticket = DB::transaction(function () use ($ticket, $actor, $approveAndClose) {
            $ticket = SupportTicket::lockForUpdate()->findOrFail($ticket->id);

            $pending = $ticket->assignments()
                ->where('status', SupportTicketAssignment::STATUS_PENDING)
                ->latest('round')
                ->first();

            $assigneeCanClose = $pending
                && (int) $pending->assignee_id === (int) $actor->id
                && (bool) $pending->can_close
                && $ticket->status === SupportTicket::STATUS_ASSIGNED;

            $itCanClose = SupportTicket::userIsItStaff($actor)
                && in_array($ticket->status, [
                    SupportTicket::STATUS_OPEN,
                    SupportTicket::STATUS_APPROVED_PENDING_IT,
                    SupportTicket::STATUS_REJECTED_PENDING_IT,
                ], true);

            if (!$assigneeCanClose && !$itCanClose) {
                if ($ticket->status === SupportTicket::STATUS_ASSIGNED && SupportTicket::userIsItStaff($actor)) {
                    abort(Response::HTTP_CONFLICT, 'Cannot close while approval is pending. Reassign or wait for decision.');
                }
                abort(Response::HTTP_FORBIDDEN, 'You cannot close this ticket.');
            }

            if ($approveAndClose && !$itCanClose) {
                abort(Response::HTTP_FORBIDDEN, 'Only IT can approve and close from the IT queue.');
            }

            if ($assigneeCanClose) {
                $pending->update([
                    'status' => SupportTicketAssignment::STATUS_APPROVED,
                    'decided_at' => now(),
                ]);
                $this->logActivity($ticket, 'APPROVED', $actor->id, [
                    'round' => $pending->round,
                    'closed_by_assignee' => true,
                ]);
            }

            if ($approveAndClose && $itCanClose) {
                $this->logActivity($ticket, 'APPROVED', $actor->id, [
                    'it_approve_and_close' => true,
                ]);
            }

            $ticket->update([
                'status' => SupportTicket::STATUS_CLOSED,
                'closed_at' => now(),
            ]);

            $this->logActivity($ticket, 'CLOSED', $actor->id);

            return $ticket->fresh(['creator']);
        });

        $this->notifyTicketClosed($ticket, $actor);

        return $ticket;
    }

    public function reopen(SupportTicket $ticket): SupportTicket
    {
        $this->assertItStaff();
        $actor = Auth::user();

        return DB::transaction(function () use ($ticket, $actor) {
            $ticket = SupportTicket::lockForUpdate()->findOrFail($ticket->id);

            if ($ticket->status !== SupportTicket::STATUS_CLOSED) {
                abort(Response::HTTP_CONFLICT, 'Only closed tickets can be reopened.');
            }

            $ticket->update([
                'status' => SupportTicket::STATUS_OPEN,
                'closed_at' => null,
            ]);

            $this->logActivity($ticket, 'REOPENED', $actor->id);

            return $ticket->fresh();
        });
    }

    public function addComment(SupportTicket $ticket, string $body): SupportTicketComment
    {
        $this->assertParticipant($ticket);

        if ($ticket->isClosed()) {
            abort(Response::HTTP_CONFLICT, 'Closed tickets are read-only.');
        }

        $user = Auth::user();

        return DB::transaction(function () use ($ticket, $body, $user) {
            $comment = SupportTicketComment::create([
                'ticket_id' => $ticket->id,
                'author_id' => $user->id,
                'body' => trim($body),
            ]);

            $this->logActivity($ticket, 'COMMENTED', $user->id, ['comment_id' => $comment->id]);

            return $comment->load('author');
        });
    }

    public function saveAttachmentsFromPayload(SupportTicket $ticket, array $attachments, int $uploadedById, ?int $commentId = null): array
    {
        if ($ticket->isClosed()) {
            abort(Response::HTTP_CONFLICT, 'Closed tickets are read-only.');
        }

        $stored = [];
        $attachments = array_slice($attachments, 0, self::MAX_FILES_PER_REQUEST);

        foreach ($attachments as $item) {
            if (!is_array($item)) {
                continue;
            }

            $url = trim((string) ($item['url'] ?? ''));
            $name = trim((string) ($item['name'] ?? 'attachment'));
            $mime = trim((string) ($item['mime'] ?? 'application/octet-stream'));
            $size = (int) ($item['size'] ?? 0);

            if (!$this->isValidFirebaseUrl($url)) {
                abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'Invalid attachment URL.');
            }

            if ($size > self::MAX_FILE_BYTES) {
                abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'File exceeds 10 MB limit.');
            }

            if ($mime && !in_array($mime, self::ALLOWED_MIMES, true)) {
                abort(Response::HTTP_UNPROCESSABLE_ENTITY, 'File type not allowed: ' . $name);
            }

            $attachment = SupportTicketAttachment::create([
                'ticket_id' => $ticket->id,
                'comment_id' => $commentId,
                'file_name' => $name,
                'file_path' => $url,
                'mime_type' => $mime ?: 'application/octet-stream',
                'size_bytes' => $size,
                'uploaded_by_id' => $uploadedById,
            ]);

            $this->logActivity($ticket, 'ATTACHMENT_ADDED', $uploadedById, [
                'attachment_id' => $attachment->id,
                'file_name' => $attachment->file_name,
            ]);

            $stored[] = $attachment;
        }

        return $stored;
    }

    protected function isValidFirebaseUrl(string $url): bool
    {
        return (bool) preg_match('#^https://firebasestorage\.googleapis\.com/#i', $url);
    }

    public function getAttachmentForDownload(int $attachmentId): SupportTicketAttachment
    {
        $attachment = SupportTicketAttachment::with('ticket')->findOrFail($attachmentId);
        $this->assertParticipant($attachment->ticket);

        if (empty($attachment->file_path)) {
            abort(Response::HTTP_NOT_FOUND, 'File not found.');
        }

        return $attachment;
    }

    protected function logActivity(SupportTicket $ticket, string $action, int $actorId, array $metadata = []): void
    {
        SupportTicketActivityLog::create([
            'ticket_id' => $ticket->id,
            'actor_id' => $actorId,
            'action' => $action,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }

    protected function notifyTicketCreated(SupportTicket $ticket): void
    {
        $creatorName = optional($ticket->creator)->name ?: 'Unknown';
        $message = "🎫 *New Support Ticket*\n"
            . "Ticket #: *{$ticket->ticket_no}*\n"
            . "Subject: *{$ticket->subject}*\n"
            . "Priority: *{$ticket->priority}*\n"
            . "Created By: *{$creatorName}*\n"
            // . $this->ticketUrl($ticket)
            ;

        // if ($ticket->creator_id) {
        //     $message = tagUsersInClqMessage($ticket->creator_id, $message);
        // }

        zohoCliqSendTextMessageInChannel(env('IT_ACKNOWLEDGEMENT_CHANNEL_ID'), $message);
    }

    protected function notifyTicketAssigned(SupportTicket $ticket, User $assignee, User $actor, ?string $note = null, bool $canClose = false): void
    {
        if (empty($assignee->email)) {
            return;
        }

        $actionLine = $canClose
            ? "Action: *Please close this ticket*"
            : "Action: *Please approve or reject*";

        $message = "🎫 *Support Ticket Assigned*\n"
            . "Ticket #: *{$ticket->ticket_no}*\n"
            . "Subject: *{$ticket->subject}*\n"
            . "Priority: *{$ticket->priority}*\n"
            . "Assigned By: *{$actor->name}*\n"
            . $actionLine;

        if ($note) {
            $message .= "\nNote: {$note}";
        }

        // $message .= "\n" . $this->ticketUrl($ticket);

        zohoCliqSendTextMessage($assignee->email, $message);
    }

    protected function notifyTicketClosed(SupportTicket $ticket, User $actor): void
    {
        $creator = $ticket->creator;
        if (!$creator || empty($creator->email)) {
            return;
        }

        $message = "✅ *Support Ticket Closed*\n"
            . "Ticket #: *{$ticket->ticket_no}*\n"
            . "Subject: *{$ticket->subject}*\n"
            . "Closed By: *{$actor->name}*\n"
            // . $this->ticketUrl($ticket)
            ;

        zohoCliqSendTextMessage($creator->email, $message);
    }

    protected function ticketUrl(SupportTicket $ticket): string
    {
        return url('/admin/support-tickets/' . $ticket->id);
    }
}
