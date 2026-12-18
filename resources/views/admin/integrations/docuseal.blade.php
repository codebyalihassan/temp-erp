@extends('voyager::master')

@section('page_title', 'DocuSeal')

@section('css')
    <style>
        .docuseal-page { padding-bottom: 28px; }
        .docuseal-card {
            background: #fff;
            border: 1px solid #e4eaec;
            border-radius: 4px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, .04);
            margin-bottom: 20px;
        }
        .docuseal-card__header,
        .docuseal-card__body { padding: 18px 20px; }
        .docuseal-card__header {
            align-items: center;
            border-bottom: 1px solid #edf1f2;
            display: flex;
            gap: 12px;
            justify-content: space-between;
        }
        .docuseal-card__header h3 { font-size: 16px; margin: 0; }
        .docuseal-card__header p { color: #76838f; font-size: 12px; margin: 4px 0 0; }
        .docuseal-status { align-items: center; display: flex; gap: 14px; }
        .docuseal-status__icon {
            align-items: center;
            background: #f1f4f5;
            border-radius: 50%;
            display: flex;
            height: 48px;
            justify-content: center;
            width: 48px;
        }
        .docuseal-status__icon.ok { background: #e5f7ee; color: #22a06b; }
        .docuseal-status__icon.off { background: #fff1f0; color: #d9534f; }
        .docuseal-status h2 { font-size: 20px; margin: 0 0 4px; }
        .docuseal-status p { color: #76838f; margin: 0; }
        .docuseal-meta { color: #76838f; font-size: 12px; margin-top: 10px; }
        .docuseal-meta code { font-size: 12px; }
        .docuseal-table td, .docuseal-table th { vertical-align: middle !important; }
        .docuseal-empty { color: #76838f; margin: 0; }
        .docuseal-links { margin: 0; padding-left: 18px; }
        .docuseal-links li { margin-bottom: 4px; }
    </style>
@endsection

@section('content')
    <div class="page-content container-fluid docuseal-page">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error') || $error)
            <div class="alert alert-danger">{{ session('error') ?: $error }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                <ul style="margin: 0; padding-left: 18px;">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if (session('signing_links'))
            <div class="alert alert-info">
                <strong>Signing links</strong>
                <ul class="docuseal-links">
                    @foreach (session('signing_links') as $link)
                        <li>
                            {{ $link['name'] ?: 'Signer' }}
                            @if ($link['email']) — {{ $link['email'] }} @endif
                            @if ($link['role']) ({{ $link['role'] }}) @endif
                            @if ($link['url'])
                                — <a href="{{ $link['url'] }}" target="_blank" rel="noopener">Open form</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="docuseal-card">
            <div class="docuseal-card__body">
                <div class="docuseal-status">
                    <div class="docuseal-status__icon {{ $configured ? 'ok' : 'off' }}">
                        <i class="voyager-file-text"></i>
                    </div>
                    <div>
                        <h2>DocuSeal</h2>
                        <p>{{ $configured ? 'API key is set. Templates and signature requests load from DocuSeal.' : 'Add DOCUSEAL_API_KEY, then reload this page.' }}</p>
                    </div>
                </div>
                <div class="docuseal-meta">
                    API: <code>{{ $baseUrl }}</code><br>
                    Webhook: <code>{{ $webhookUrl }}{{ $webhookSecretSet ? '?secret=YOUR_DOCUSEAL_WEBHOOK_SECRET' : '' }}</code>
                    @if ($webhookSecretSet)
                        <br>Secret is set. Paste the URL above into the DocuSeal webhook settings.
                    @else
                        <br>Optional: set <code>DOCUSEAL_WEBHOOK_SECRET</code> and append <code>?secret=...</code> to the webhook URL.
                    @endif
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="docuseal-card">
                    <div class="docuseal-card__header">
                        <div>
                            <h3>Send a template</h3>
                            <p>Uses an existing DocuSeal template. Role must match a signer role on that template.</p>
                        </div>
                    </div>
                    <div class="docuseal-card__body">
                        <form method="post" action="{{ route('admin.docuseal.submissions.store') }}">
                            @csrf
                            <div class="form-group">
                                <label>Template</label>
                                <select name="template_id" class="form-control" required>
                                    <option value="">Select a template</option>
                                    @foreach ($templates as $template)
                                        <option value="{{ $template['id'] }}" {{ (string) old('template_id') === (string) $template['id'] ? 'selected' : '' }}>
                                            {{ $template['name'] ?? ('Template '.$template['id']) }}
                                            @php
                                                $roleNames = collect($template['submitters'] ?? [])->pluck('name')->filter()->implode(', ');
                                            @endphp
                                            @if ($roleNames) — {{ $roleNames }} @endif
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Signer role</label>
                                <input type="text" name="role" class="form-control" list="docuseal-roles" value="{{ old('role', $roles[0] ?? 'First Party') }}" required>
                                <datalist id="docuseal-roles">
                                    @foreach ($roles as $role)
                                        <option value="{{ $role }}"></option>
                                    @endforeach
                                </datalist>
                            </div>
                            <div class="form-group">
                                <label>Signer name</label>
                                <input type="text" name="signer_name" class="form-control" value="{{ old('signer_name') }}" required>
                            </div>
                            <div class="form-group">
                                <label>Signer email</label>
                                <input type="email" name="signer_email" class="form-control" value="{{ old('signer_email') }}" required>
                            </div>
                            <div class="form-group">
                                <label>Email subject</label>
                                <input type="text" name="subject" class="form-control" value="{{ old('subject') }}" placeholder="Optional">
                            </div>
                            <div class="form-group">
                                <label>Email body</label>
                                <textarea name="body" class="form-control" rows="3" placeholder="Optional. A custom body should include @{{submitter.link}}.">{{ old('body') }}</textarea>
                            </div>
                            <div class="checkbox">
                                <label>
                                    <input type="hidden" name="send_email" value="0">
                                    <input type="checkbox" name="send_email" value="1" {{ old('send_email', '1') == '1' ? 'checked' : '' }}>
                                    Email the signer
                                </label>
                            </div>
                            <button type="submit" class="btn btn-primary" {{ $configured ? '' : 'disabled' }}>Send for signature</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="docuseal-card">
                    <div class="docuseal-card__header">
                        <div>
                            <h3>Send a PDF</h3>
                            <p>One-off request. Leave the signature block on to place name, date, and signature on page 1. Turn it off if the PDF already has DocuSeal text tags.</p>
                        </div>
                    </div>
                    <div class="docuseal-card__body">
                        <form method="post" action="{{ route('admin.docuseal.submissions.pdf') }}" enctype="multipart/form-data">
                            @csrf
                            <div class="form-group">
                                <label>Request name</label>
                                <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                            </div>
                            <div class="form-group">
                                <label>PDF</label>
                                <input type="file" name="pdf" class="form-control" accept="application/pdf,.pdf" required>
                            </div>
                            <div class="form-group">
                                <label>Signer role</label>
                                <input type="text" name="role" class="form-control" value="{{ old('role', 'Signer') }}">
                            </div>
                            <div class="form-group">
                                <label>Signer name</label>
                                <input type="text" name="signer_name" class="form-control" value="{{ old('signer_name') }}" required>
                            </div>
                            <div class="form-group">
                                <label>Signer email</label>
                                <input type="email" name="signer_email" class="form-control" value="{{ old('signer_email') }}" required>
                            </div>
                            <div class="checkbox">
                                <label>
                                    <input type="hidden" name="add_signature_block" value="0">
                                    <input type="checkbox" name="add_signature_block" value="1" {{ old('add_signature_block', '1') == '1' ? 'checked' : '' }}>
                                    Add name, date, and signature on page 1
                                </label>
                            </div>
                            <div class="checkbox">
                                <label>
                                    <input type="hidden" name="send_email" value="0">
                                    <input type="checkbox" name="send_email" value="1" {{ old('send_email', '1') == '1' ? 'checked' : '' }}>
                                    Email the signer
                                </label>
                            </div>
                            <button type="submit" class="btn btn-primary" {{ $configured ? '' : 'disabled' }}>Upload and send</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        @if ($submission)
            <div class="docuseal-card">
                <div class="docuseal-card__header">
                    <div>
                        <h3>Submission #{{ $submission['id'] ?? '' }}</h3>
                        <p>{{ $submission['name'] ?? ($submission['template']['name'] ?? 'Untitled') }} · {{ $submission['status'] ?? '' }}</p>
                    </div>
                    <a href="{{ route('admin.docuseal.index') }}" class="btn btn-default btn-sm">Close</a>
                </div>
                <div class="docuseal-card__body">
                    <div class="table-responsive">
                        <table class="table table-striped docuseal-table">
                            <thead>
                                <tr>
                                    <th>Signer</th>
                                    <th>Role</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Link</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($submission['submitters'] ?? [] as $submitter)
                                    <tr>
                                        <td>{{ $submitter['name'] ?? '—' }}</td>
                                        <td>{{ $submitter['role'] ?? '—' }}</td>
                                        <td>{{ $submitter['email'] ?? '—' }}</td>
                                        <td>{{ $submitter['status'] ?? '—' }}</td>
                                        <td>
                                            @php
                                                $signUrl = $submitter['embed_src'] ?? '';
                                                if ($signUrl === '' && !empty($submitter['slug'])) {
                                                    $signUrl = $appUrl.'/s/'.$submitter['slug'];
                                                }
                                            @endphp
                                            @if ($signUrl)
                                                <a href="{{ $signUrl }}" target="_blank" rel="noopener">Open</a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="docuseal-empty">No signers on this submission.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <p>
                        @if (!empty($submission['audit_log_url']))
                            <a href="{{ $submission['audit_log_url'] }}" target="_blank" rel="noopener">Audit log</a>
                        @endif
                        @if (!empty($submission['combined_document_url']))
                            · <a href="{{ $submission['combined_document_url'] }}" target="_blank" rel="noopener">Combined PDF</a>
                        @endif
                    </p>
                    @if ($documents)
                        <strong>Documents</strong>
                        <ul class="docuseal-links">
                            @foreach ($documents as $document)
                                <li>
                                    {{ $document['name'] ?? 'Document' }}
                                    @if (!empty($document['url']))
                                        — <a href="{{ $document['url'] }}" target="_blank" rel="noopener">Download</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <p class="docuseal-empty">Signed files appear here after the submission is completed. Partial documents show while it is still in progress.</p>
                    @endif
                </div>
            </div>
        @endif

        <div class="docuseal-card">
            <div class="docuseal-card__header">
                <div>
                    <h3>Templates</h3>
                    <p>Reusable forms from the DocuSeal account.</p>
                </div>
            </div>
            <div class="docuseal-card__body">
                <div class="table-responsive">
                    <table class="table table-striped docuseal-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Roles</th>
                                <th>Updated</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($templates as $template)
                                <tr>
                                    <td>{{ $template['id'] }}</td>
                                    <td>{{ $template['name'] ?? '—' }}</td>
                                    <td>{{ collect($template['submitters'] ?? [])->pluck('name')->filter()->implode(', ') ?: '—' }}</td>
                                    <td>{{ isset($template['updated_at']) ? \Illuminate\Support\Carbon::parse($template['updated_at'])->format('M j, Y g:i A') : '—' }}</td>
                                    <td>
                                        <form method="post" action="{{ route('admin.docuseal.templates.archive', $template['id']) }}" onsubmit="return confirm('Archive this template?');">
                                            @csrf
                                            <button type="submit" class="btn btn-default btn-xs">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="docuseal-empty">No templates yet. Create one in DocuSeal, or send a PDF from this page.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="docuseal-card">
            <div class="docuseal-card__header">
                <div>
                    <h3>Submissions</h3>
                    <p>Signature requests in this DocuSeal account.</p>
                </div>
                <form method="get" action="{{ route('admin.docuseal.index') }}" class="form-inline">
                    <select name="status" class="form-control input-sm" onchange="this.form.submit()">
                        <option value="">All statuses</option>
                        @foreach (['pending', 'completed', 'declined', 'expired'] as $status)
                            <option value="{{ $status }}" {{ $statusFilter === $status ? 'selected' : '' }}>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </form>
            </div>
            <div class="docuseal-card__body">
                <div class="table-responsive">
                    <table class="table table-striped docuseal-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Status</th>
                                <th>Signers</th>
                                <th>Created</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($submissions as $row)
                                <tr>
                                    <td>{{ $row['id'] }}</td>
                                    <td>{{ $row['name'] ?? ($row['template']['name'] ?? '—') }}</td>
                                    <td>{{ $row['status'] ?? '—' }}</td>
                                    <td>
                                        @foreach ($row['submitters'] ?? [] as $submitter)
                                            <div>{{ $submitter['email'] ?? $submitter['name'] ?? 'Signer' }} · {{ $submitter['status'] ?? '' }}</div>
                                        @endforeach
                                    </td>
                                    <td>{{ isset($row['created_at']) ? \Illuminate\Support\Carbon::parse($row['created_at'])->format('M j, Y g:i A') : '—' }}</td>
                                    <td style="white-space: nowrap;">
                                        <a class="btn btn-primary btn-xs" href="{{ route('admin.docuseal.index', ['submission' => $row['id'], 'status' => $statusFilter]) }}">Open</a>
                                        <form method="post" action="{{ route('admin.docuseal.submissions.archive', $row['id']) }}" style="display:inline;" onsubmit="return confirm('Archive this submission?');">
                                            @csrf
                                            <button type="submit" class="btn btn-default btn-xs">Archive</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="docuseal-empty">No submissions yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if (!empty($submissionPagination['next']))
                    <a class="btn btn-default btn-sm" href="{{ route('admin.docuseal.index', ['after' => $submissionPagination['next'], 'status' => $statusFilter]) }}">Next page</a>
                @endif
            </div>
        </div>

        <div class="docuseal-card">
            <div class="docuseal-card__header">
                <div>
                    <h3>Recent webhooks</h3>
                    <p>form.viewed, form.completed, submission.completed, and the other DocuSeal events posted to this ERP.</p>
                </div>
            </div>
            <div class="docuseal-card__body">
                <div class="table-responsive">
                    <table class="table table-striped docuseal-table">
                        <thead>
                            <tr>
                                <th>Received</th>
                                <th>Event</th>
                                <th>Submission</th>
                                <th>Email</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($webhooks as $hook)
                                <tr>
                                    <td>{{ $hook['received_at'] ?? '—' }}</td>
                                    <td>{{ $hook['event_type'] ?? '—' }}</td>
                                    <td>
                                        @if (!empty($hook['submission_id']))
                                            <a href="{{ route('admin.docuseal.index', ['submission' => $hook['submission_id']]) }}">{{ $hook['submission_id'] }}</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                    <td>{{ $hook['email'] ?? '—' }}</td>
                                    <td>{{ $hook['status'] ?? ($hook['name'] ?? '—') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="docuseal-empty">No webhook events stored yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
