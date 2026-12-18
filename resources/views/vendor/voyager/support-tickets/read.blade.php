@extends('voyager::master')

@section('page_title', 'Ticket #' . $ticket->ticket_no)

@section('css')
    <style>
        .st-timeline { list-style: none; padding: 0; margin: 0; }
        .st-timeline li { border-left: 3px solid #e2e8f0; margin-left: 12px; padding: 0 0 20px 20px; position: relative; }
        .st-timeline li::before { content: ''; width: 12px; height: 12px; border-radius: 50%; background: #3b82f6; position: absolute; left: -8px; top: 4px; }
        .st-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px 16px; margin-bottom: 10px; }
        .st-activity { color: #64748b; font-size: 13px; background: #f8fafc; border-radius: 8px; padding: 10px 12px; }
        .st-sidebar-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; margin-bottom: 16px; }
        .st-round { display: flex; gap: 10px; align-items: flex-start; padding: 8px 0; border-bottom: 1px dashed #e5e7eb; }
        .st-round:last-child { border-bottom: none; }
    </style>
@stop

@section('page_header')
    <div class="container-fluid">
        <p class="page-title">
            <i class="voyager-ticket"></i> #{{ $ticket->ticket_no }} — {{ $ticket->subject }}
        </p>
        <a href="{{ route('voyager.support-tickets.index') }}" class="btn btn-default">
            <i class="voyager-angle-left"></i> Back
        </a>
        <span class="label {{ $ticket->statusBadgeClass() }}" style="margin-left: 8px;">{{ $ticket->statusLabel() }}</span>
        <span class="label label-info">{{ $ticket->priority }}</span>
    </div>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-8">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <ul class="st-timeline">
                            @foreach($timeline as $item)
                                <li>
                                    @if($item['type'] === 'description')
                                        <div class="st-card">
                                            <strong>{{ optional($ticket->creator)->name }}</strong>
                                            <small class="text-muted">opened {{ $ticket->created_at ? $ticket->created_at->format('Y-m-d H:i') : '' }}</small>
                                            <div style="margin-top: 10px; white-space: pre-wrap;">{{ $ticket->description }}</div>
                                            @if($ticket->attachments->whereNull('comment_id')->count())
                                                <div style="margin-top: 10px;">
                                                    @foreach($ticket->attachments->whereNull('comment_id') as $attachment)
                                                        <a href="{{ route('voyager.support-tickets.attachments.download', $attachment->id) }}" class="btn btn-xs btn-default" target="_blank" rel="noopener">
                                                            <i class="voyager-paperclip"></i> {{ $attachment->file_name }}
                                                        </a>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($item['type'] === 'activity')
                                        <div class="st-activity">{{ $item['activity']->description() }}</div>
                                    @elseif($item['type'] === 'comment')
                                        <div class="st-card">
                                            <strong>{{ optional($item['comment']->author)->name }}</strong>
                                            <small class="text-muted">{{ $item['comment']->created_at ? $item['comment']->created_at->format('Y-m-d H:i') : '' }}</small>
                                            @if($item['comment']->is_edited)
                                                <small class="text-muted">(edited)</small>
                                            @endif
                                            <div style="margin-top: 8px; white-space: pre-wrap;">{{ $item['comment']->displayBody() }}</div>
                                        </div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        @if(!$ticket->isClosed())
                            <form action="{{ route('voyager.support-tickets.comments.store', $ticket->id) }}" method="post" style="margin-top: 20px;">
                                @csrf
                                <div class="form-group">
                                    <label>Add comment</label>
                                    <textarea name="body" class="form-control" rows="4" placeholder="Write a comment..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">Post comment</button>
                            </form>
                        @else
                            <p class="text-muted">This ticket is closed and read-only.</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="st-sidebar-card">
                    <h4 style="margin-top: 0;">Details</h4>
                    <p><strong>Creator:</strong> {{ optional($ticket->creator)->name }}</p>
                    <p><strong>Module:</strong> {{ $ticket->module ?: '—' }}</p>
                    <p><strong>Created:</strong> {{ $ticket->created_at ? $ticket->created_at->format('Y-m-d H:i') : '' }}</p>
                    @if($ticket->closed_at)
                        <p><strong>Closed:</strong> {{ $ticket->closed_at->format('Y-m-d H:i') }}</p>
                    @endif
                </div>

                <div class="st-sidebar-card">
                    <h4 style="margin-top: 0;">Approval Chain</h4>
                    @forelse($ticket->assignments as $assignment)
                        <div class="st-round">
                            <span style="font-size: 18px;">{{ $assignment->statusIcon() }}</span>
                            <div>
                                <strong>Round {{ $assignment->round }}:</strong> {{ optional($assignment->assignee)->name }}<br>
                                <small>{{ $assignment->status }}</small>
                                @if($assignment->can_close)
                                    <span class="label label-info">Can close</span>
                                @endif
                                @if($assignment->decision_note)
                                    <div><em>{{ $assignment->decision_note }}</em></div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <p class="text-muted">No assignments yet.</p>
                    @endforelse
                </div>

                @if($isItStaff)
                    <div class="st-sidebar-card">
                        <h4 style="margin-top: 0;">IT Actions</h4>
                        <form action="{{ route('voyager.support-tickets.module', $ticket->id) }}" method="post" style="margin-bottom: 16px;">
                            @csrf
                            <div class="form-group">
                                <label>Module</label>
                                <select name="module" class="form-control">
                                    <option value="">None</option>
                                    @foreach(supportTicketModules() as $module)
                                        <option value="{{ $module }}" {{ $ticket->module === $module ? 'selected' : '' }}>{{ $module }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button type="submit" class="btn btn-default btn-block">Update module</button>
                        </form>

                        @if(in_array($ticket->status, [\App\Models\SupportTicket::STATUS_OPEN, \App\Models\SupportTicket::STATUS_APPROVED_PENDING_IT, \App\Models\SupportTicket::STATUS_REJECTED_PENDING_IT], true))
                            <form action="{{ route('voyager.support-tickets.assign', $ticket->id) }}" method="post" style="margin-bottom: 12px;">
                                @csrf
                                <div class="form-group">
                                    <label>Assign to user</label>
                                    <select name="assignee_id" class="form-control select2" required>
                                        <option value="">Select user</option>
                                        @foreach($assignableUsers as $assignableUser)
                                            <option value="{{ $assignableUser->id }}">{{ $assignableUser->name }} ({{ $assignableUser->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Note (optional)</label>
                                    <textarea name="note" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="can_close" value="1">
                                        Allow this person to close the ticket
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-warning btn-block">Assign for approval</button>
                            </form>

                            <form action="{{ route('voyager.support-tickets.approve-and-close', $ticket->id) }}" method="post" onsubmit="return confirm('Approve and close this ticket?');" style="margin-bottom: 8px;">
                                @csrf
                                <button type="submit" class="btn btn-success btn-block">Approve and close</button>
                            </form>

                            <form action="{{ route('voyager.support-tickets.close', $ticket->id) }}" method="post" onsubmit="return confirm('Close this ticket?');">
                                @csrf
                                <button type="submit" class="btn btn-default btn-block">Close ticket</button>
                            </form>
                        @endif

                        @if($ticket->status === \App\Models\SupportTicket::STATUS_ASSIGNED)
                            <form action="{{ route('voyager.support-tickets.assign', $ticket->id) }}" method="post">
                                @csrf
                                <input type="hidden" name="reassign" value="1">
                                <div class="form-group">
                                    <label>Reassign to</label>
                                    <select name="assignee_id" class="form-control select2" required>
                                        <option value="">Select user</option>
                                        @foreach($assignableUsers as $assignableUser)
                                            <option value="{{ $assignableUser->id }}">{{ $assignableUser->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <textarea name="note" class="form-control" rows="2" placeholder="Optional note"></textarea>
                                </div>
                                <div class="checkbox">
                                    <label>
                                        <input type="checkbox" name="can_close" value="1">
                                        Allow this person to close the ticket
                                    </label>
                                </div>
                                <button type="submit" class="btn btn-warning btn-block">Reassign</button>
                            </form>
                        @endif

                        @if($ticket->status === \App\Models\SupportTicket::STATUS_CLOSED)
                            <form action="{{ route('voyager.support-tickets.reopen', $ticket->id) }}" method="post">
                                @csrf
                                <button type="submit" class="btn btn-success btn-block">Reopen ticket</button>
                            </form>
                        @endif
                    </div>
                @endif

                @if(!empty($canAssigneeClose))
                    <div class="st-sidebar-card">
                        <h4 style="margin-top: 0;">Close ticket</h4>
                        <p class="text-muted">IT assigned this ticket to you with permission to close it.</p>
                        <form action="{{ route('voyager.support-tickets.close', $ticket->id) }}" method="post" onsubmit="return confirm('Close this ticket?');">
                            @csrf
                            <button type="submit" class="btn btn-success btn-block">Close ticket</button>
                        </form>
                    </div>
                @endif

                @if($canDecide)
                    <div class="st-sidebar-card">
                        <h4 style="margin-top: 0;">Your decision</h4>
                        <form action="{{ route('voyager.support-tickets.decision', $ticket->id) }}" method="post" style="margin-bottom: 10px;">
                            @csrf
                            <input type="hidden" name="decision" value="APPROVE">
                            <div class="form-group">
                                <textarea name="decision_note" class="form-control" rows="3" placeholder="Optional approval note"></textarea>
                            </div>
                            <button type="submit" class="btn btn-success btn-block">Approve</button>
                        </form>
                        <form action="{{ route('voyager.support-tickets.decision', $ticket->id) }}" method="post">
                            @csrf
                            <input type="hidden" name="decision" value="REJECT">
                            <div class="form-group">
                                <textarea name="decision_note" class="form-control" rows="3" placeholder="Optional rejection note"></textarea>
                            </div>
                            <button type="submit" class="btn btn-danger btn-block">Reject</button>
                        </form>
                    </div>
                @endif

                <div class="st-sidebar-card">
                    <h4 style="margin-top: 0;">Attachments</h4>
                    @forelse($ticket->attachments as $attachment)
                        <div style="margin-bottom: 6px;">
                            <a href="{{ route('voyager.support-tickets.attachments.download', $attachment->id) }}" target="_blank" rel="noopener">
                                <i class="voyager-paperclip"></i> {{ $attachment->file_name }}
                            </a>
                        </div>
                    @empty
                        <p class="text-muted">No attachments.</p>
                    @endforelse

                    @if(!$ticket->isClosed())
                        <form action="{{ route('voyager.support-tickets.attachments.store', $ticket->id) }}" method="post" class="st-firebase-attachment-form" style="margin-top: 12px;">
                            @csrf
                            @include('vendor.voyager.support-tickets.firebase-attachments', [
                                'firebaseDir' => 'support-tickets/' . $ticket->id,
                                'pickerId' => 'st-ticket-attachment-picker-' . $ticket->id,
                            ])
                            <button type="submit" class="btn btn-sm btn-primary" style="margin-top: 8px;">Save attachments</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            if ($.fn.select2) {
                $('.select2').select2({ width: '100%' });
            }
        });
    </script>
@stop
