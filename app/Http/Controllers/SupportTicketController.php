<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketAssignment;
use App\Models\User;
use App\Services\SupportTicketService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class SupportTicketController extends Controller
{
    /** @var SupportTicketService */
    protected $ticketService;

    public function __construct(SupportTicketService $ticketService)
    {
        $this->ticketService = $ticketService;
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $isItStaff = SupportTicket::userIsItStaff($user);
        $tab = $request->get('tab', $isItStaff ? 'it_queue' : 'created_by_me');
        $counts = $this->ticketCounts($user);
        $statuses = [
            SupportTicket::STATUS_OPEN,
            SupportTicket::STATUS_ASSIGNED,
            SupportTicket::STATUS_APPROVED_PENDING_IT,
            SupportTicket::STATUS_REJECTED_PENDING_IT,
            SupportTicket::STATUS_CLOSED,
        ];

        return view('vendor.voyager.support-tickets.browse', compact('tab', 'counts', 'user', 'isItStaff', 'statuses'));
    }

    public function data(Request $request)
    {
        $user = Auth::user();
        $isItStaff = SupportTicket::userIsItStaff($user);
        $tab = $request->get('tab', $isItStaff ? 'it_queue' : 'created_by_me');

        $query = SupportTicket::with(['creator', 'pendingAssignment.assignee'])
            ->visibleTo($user);

        $this->applyTabFilter($query, $tab, $user, $isItStaff);

        $recordsTotal = (clone $query)->count();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $search = trim((string) ($request->input('search_term', $request->input('search.value', ''))));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'like', "%{$search}%")
                    ->orWhere('ticket_no', 'like', "%{$search}%");
            });
        }

        $recordsFiltered = (clone $query)->count();

        $start = max(0, (int) $request->get('start', 0));
        $length = (int) $request->get('length', 25);
        if ($length < 1) {
            $length = 25;
        }

        $tickets = $query->latest('updated_at')
            ->skip($start)
            ->take($length)
            ->get();

        $data = $tickets->map(function (SupportTicket $ticket) {
            $showUrl = route('voyager.support-tickets.show', $ticket->id);

            return [
                'ticket_no' => '<strong>#' . e($ticket->ticket_no) . '</strong>',
                'subject' => e($ticket->subject),
                'status' => '<span class="label ' . e($ticket->statusBadgeClass()) . '">' . e($ticket->statusLabel()) . '</span>',
                'priority' => e($ticket->priority),
                'module' => e($ticket->module ?: '—'),
                'creator' => e(optional($ticket->creator)->name),
                'assignee' => e(optional(optional($ticket->pendingAssignment)->assignee)->name ?: '—'),
                'updated_at' => $ticket->updated_at ? $ticket->updated_at->format('Y-m-d H:i') : '',
                'actions' => '<a href="' . $showUrl . '" class="btn btn-sm btn-primary"><i class="voyager-eye"></i> View</a>',
            ];
        })->values();

        return response()->json([
            'draw' => (int) $request->get('draw', 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
            'counts' => $this->ticketCounts($user),
        ]);
    }

    public function create()
    {
        return view('vendor.voyager.support-tickets.create', [
            'priorities' => SupportTicket::PRIORITIES,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'subject' => 'required|string|max:255',
            'description' => 'required|string|min:10',
            'priority' => ['required', Rule::in(SupportTicket::PRIORITIES)],
            'module' => ['nullable', 'string', Rule::in(supportTicketModules())],
        ], $this->attachmentValidationRules()));

        $attachments = $validated['attachments'] ?? [];
        unset($validated['attachments']);
        if (empty($validated['module'])) {
            $validated['module'] = null;
        }

        $ticket = $this->ticketService->createTicket($validated, $attachments);

        return redirect()
            ->route('voyager.support-tickets.show', $ticket->id)
            ->with(['message' => 'Ticket #' . $ticket->ticket_no . ' created successfully.', 'alert-type' => 'success']);
    }

    public function show($id)
    {
        $ticket = SupportTicket::with([
            'creator',
            'assignments.assignee',
            'assignments.assigner',
            'attachments.uploader',
            'comments.author',
            'activities.actor',
        ])->findOrFail($id);

        $this->ticketService->assertParticipant($ticket);

        $user = Auth::user();
        $isItStaff = SupportTicket::userIsItStaff($user);
        $pendingAssignment = $ticket->pendingAssignment;
        $isCurrentAssignee = $pendingAssignment
            && (int) $pendingAssignment->assignee_id === (int) $user->id
            && $ticket->status === SupportTicket::STATUS_ASSIGNED;
        $canAssigneeClose = $isCurrentAssignee && (bool) $pendingAssignment->can_close;
        $canDecide = $isCurrentAssignee && !$canAssigneeClose;

        $assignableUsers = $isItStaff
            ? User::orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        $timeline = $this->buildTimeline($ticket);

        return view('vendor.voyager.support-tickets.read', compact(
            'ticket',
            'user',
            'isItStaff',
            'canDecide',
            'canAssigneeClose',
            'assignableUsers',
            'pendingAssignment',
            'timeline'
        ));
    }

    public function assign(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $this->ticketService->assertParticipant($ticket);

        $validated = $request->validate([
            'assignee_id' => 'required|exists:users,id',
            'note' => 'nullable|string|max:2000',
            'reassign' => 'nullable|boolean',
            'can_close' => 'nullable|boolean',
        ]);

        $this->ticketService->assign(
            $ticket,
            (int) $validated['assignee_id'],
            $validated['note'] ?? null,
            (bool) ($validated['reassign'] ?? false),
            (bool) ($validated['can_close'] ?? false)
        );

        return redirect()
            ->back()
            ->with(['message' => 'Ticket assigned successfully.', 'alert-type' => 'success']);
    }

    public function decision(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);

        $validated = $request->validate([
            'decision' => 'required|in:APPROVE,REJECT',
            'decision_note' => 'nullable|string|max:2000',
        ]);

        $this->ticketService->decide($ticket, $validated['decision'], $validated['decision_note'] ?? null);

        return redirect()
            ->back()
            ->with(['message' => 'Decision recorded successfully.', 'alert-type' => 'success']);
    }

    public function close($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $this->ticketService->close($ticket);

        return redirect()
            ->back()
            ->with(['message' => 'Ticket closed.', 'alert-type' => 'success']);
    }

    public function updateModule(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $validated = $request->validate([
            'module' => ['nullable', 'string', Rule::in(array_merge([''], supportTicketModules()))],
        ]);
        $module = $validated['module'] ?? '';
        $this->ticketService->updateModule($ticket, $module === '' ? null : $module);

        return redirect()
            ->back()
            ->with(['message' => 'Module updated.', 'alert-type' => 'success']);
    }

    public function approveAndClose($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $this->ticketService->close($ticket, true);

        return redirect()
            ->back()
            ->with(['message' => 'Ticket approved and closed.', 'alert-type' => 'success']);
    }

    public function reopen($id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $this->ticketService->reopen($ticket);

        return redirect()
            ->back()
            ->with(['message' => 'Ticket reopened.', 'alert-type' => 'success']);
    }

    public function storeComment(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);

        $validated = $request->validate([
            'body' => 'required|string|min:1|max:5000',
        ]);

        $this->ticketService->addComment($ticket, $validated['body']);

        return redirect()
            ->back()
            ->with(['message' => 'Comment added.', 'alert-type' => 'success']);
    }

    public function storeAttachments(Request $request, $id)
    {
        $ticket = SupportTicket::findOrFail($id);
        $this->ticketService->assertParticipant($ticket);

        $validated = $request->validate($this->attachmentValidationRules(true));

        $this->ticketService->saveAttachmentsFromPayload(
            $ticket,
            $validated['attachments'],
            Auth::id()
        );

        return redirect()
            ->back()
            ->with(['message' => 'Attachments uploaded.', 'alert-type' => 'success']);
    }

    public function downloadAttachment($attachmentId)
    {
        $attachment = $this->ticketService->getAttachmentForDownload((int) $attachmentId);

        return redirect()->away($attachment->file_path);
    }

    public function searchUsers(Request $request)
    {
        $this->ticketService->assertItStaff();

        $search = $request->get('search', '');
        $users = User::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'email']);

        return response()->json(['success' => true, 'data' => $users]);
    }

    protected function buildTimeline(SupportTicket $ticket): array
    {
        $items = [];

        $items[] = [
            'type' => 'description',
            'at' => $ticket->created_at,
            'ticket' => $ticket,
        ];

        foreach ($ticket->activities as $activity) {
            if ($activity->action === 'COMMENTED') {
                continue;
            }
            $items[] = [
                'type' => 'activity',
                'at' => $activity->created_at,
                'activity' => $activity,
            ];
        }

        foreach ($ticket->comments as $comment) {
            $items[] = [
                'type' => 'comment',
                'at' => $comment->created_at,
                'comment' => $comment,
            ];
        }

        usort($items, function ($a, $b) {
            return $a['at'] <=> $b['at'];
        });

        return $items;
    }

    protected function applyTabFilter($query, string $tab, $user, bool $isItStaff): void
    {
        if ($tab === 'created_by_me') {
            $query->where('creator_id', $user->id);
        } elseif ($tab === 'assigned_to_me') {
            $query->whereHas('assignments', function ($q) use ($user) {
                $q->where('assignee_id', $user->id);
            });
        } elseif ($tab === 'it_queue' && $isItStaff) {
            $query->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_APPROVED_PENDING_IT,
                SupportTicket::STATUS_REJECTED_PENDING_IT,
            ]);
        }
    }

    protected function ticketCounts($user): array
    {
        return [
            'it_queue' => SupportTicket::visibleTo($user)->whereIn('status', [
                SupportTicket::STATUS_OPEN,
                SupportTicket::STATUS_APPROVED_PENDING_IT,
                SupportTicket::STATUS_REJECTED_PENDING_IT,
            ])->count(),
            'assigned_to_me' => SupportTicket::visibleTo($user)
                ->where('status', SupportTicket::STATUS_ASSIGNED)
                ->whereHas('assignments', function ($q) use ($user) {
                    $q->where('assignee_id', $user->id)
                        ->where('status', SupportTicketAssignment::STATUS_PENDING);
                })->count(),
            'created_by_me' => SupportTicket::where('creator_id', $user->id)->count(),
        ];
    }


    protected function attachmentValidationRules(bool $required = false): array
    {
        $attachmentsRule = ($required ? 'required' : 'nullable') . '|array|max:5';

        return [
            'attachments' => $attachmentsRule,
            'attachments.*.url' => ['required', 'url', 'regex:#^https://firebasestorage\.googleapis\.com/#i'],
            'attachments.*.name' => 'required|string|max:255',
            'attachments.*.mime' => 'nullable|string|max:128',
            'attachments.*.size' => 'nullable|integer|min:0|max:10485760',
        ];
    }
}
