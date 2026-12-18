@php
    $adobeClientIds = [
        'erp.print247.us' => '0f861bd04c5547fa86e72bc12eb09986',
        'approve.print247.us' => '0f9ad0371e8d4f59946e2ab63bf84167',
    ];
    $adobeClientId = $adobeClientIds[request()->getHost()] ?? $adobeClientIds['approve.print247.us'];
    $initialName = $user ? $user->name : '';
    $initialEmail = $user ? $user->email : '';
    $isApproved = $proof['status']['key'] === 'approved';
    $changesRequested = $proof['status']['key'] === 'changes_requested';
    $browserConfig = [
        'adobeClientId' => $adobeClientId,
        'artworkUrl' => $proof['artwork_url'],
        'fileName' => $proof['artwork_filename'] ?: 'Artwork Proof.pdf',
        'approveUrl' => route('pdf.approval.v2.approve', ['serial' => $data->serial]),
        'requestChangesUrl' => route('pdf.approval.v2.request-changes', ['serial' => $data->serial]),
        'profile' => $user ? ['name' => $user->name, 'email' => $user->email] : ['name' => 'Guest'],
        'canAct' => $proof['can_act'],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $data->name ?: 'Artwork Proof' }} | Print247 Artwork Approval V2</title>
    <link rel="stylesheet" href="{{ asset('css/artwork-proof.css') }}">
    <script src="https://acrobatservices.adobe.com/view-sdk/viewer.js" defer></script>
    <script>
        window.artworkProofConfig = @json($browserConfig);
    </script>
    <script src="{{ asset('js/artwork-proof.js') }}" defer></script>
</head>
<body class="proof-portal" data-proof-status="{{ $proof['status']['key'] }}">
    <a class="proof-skip-link" href="#proof-details">Skip to proof details</a>

    <header class="proof-header">
        <div class="proof-header__brand">
            <a href="https://print247.us/" aria-label="Print247 home">
                <img src="{{ asset('images/print247_brand_logo.png') }}" alt="Print247">
            </a>
        </div>
        <div class="proof-header__title">
            <p class="proof-eyebrow">Customer Proofing Portal</p>
            <h1>Artwork Approval</h1>
            <p class="proof-header__project" title="{{ $data->name }}">{{ $data->name }}</p>
        </div>
        <div class="proof-header__summary">
            @if($proof['order_reference'])
                <span>Order {{ $proof['order_reference'] }}</span>
            @endif
            @if($proof['version_label'])
                <span>Proof {{ $proof['version_label'] }}</span>
            @endif
            <strong class="proof-status proof-status--{{ $proof['status']['tone'] }}" data-proof-status-label>
                <span aria-hidden="true"></span>{{ $proof['status']['label'] }}
            </strong>
        </div>
    </header>

    <main class="proof-workspace">
        <section class="proof-viewer" aria-labelledby="viewer-title">
            <div class="proof-viewer__toolbar">
                <div class="proof-viewer__identity">
                    <span class="proof-viewer__file-icon" aria-hidden="true">PDF</span>
                    <div>
                        <h2 id="viewer-title" title="{{ $proof['artwork_filename'] }}">{{ $proof['artwork_filename'] ?: 'Artwork proof' }}</h2>
                        <p>
                            @if($proof['version_label'])
                                Proof {{ $proof['version_label'] }} ·
                            @endif
                            Current artwork
                        </p>
                    </div>
                </div>
                <div class="proof-viewer__tools" aria-label="Artwork viewer tools">
                    <span class="proof-viewer__hint">Zoom and page controls are inside the viewer</span>
                    @if($proof['artwork_url'])
                        <a class="proof-tool-button" href="{{ route('pdf.approval.v2.download', ['serial' => $data->serial]) }}" aria-label="Download artwork PDF">
                            Download
                        </a>
                    @endif
                    <button class="proof-tool-button" type="button" data-viewer-fullscreen aria-label="View artwork fullscreen">
                        Fullscreen
                    </button>
                </div>
            </div>

            <div class="proof-viewer__stage" id="proof-viewer-stage">
                <div class="proof-viewer__loading" data-viewer-loading role="status" aria-live="polite">
                    <span class="proof-spinner" aria-hidden="true"></span>
                    <strong>Loading artwork...</strong>
                    <small>Preparing the high-resolution proof viewer</small>
                </div>
                <div id="adobe-dc-view" class="proof-viewer__embed" aria-label="Artwork PDF viewer"></div>
                <iframe class="proof-viewer__fallback" data-viewer-fallback title="Artwork PDF viewer" hidden></iframe>
                <div class="proof-viewer__error" data-viewer-error hidden role="alert">
                    <span class="proof-viewer__error-mark" aria-hidden="true">!</span>
                    <h3>Artwork could not be displayed</h3>
                    <p>We couldn't load this proof in the viewer. You can download it directly or contact your Print247 representative.</p>
                    @if($proof['artwork_url'])
                        <a class="proof-button proof-button--primary" href="{{ route('pdf.approval.v2.download', ['serial' => $data->serial]) }}">Download artwork</a>
                    @endif
                </div>
            </div>

            <noscript>
                <div class="proof-noscript">JavaScript is required for the embedded proof viewer. Please use the Download button to review the artwork.</div>
            </noscript>
        </section>

        <aside class="proof-sidebar" id="proof-details" aria-label="Proof details and approval">
            <section class="proof-card proof-state-card proof-state-card--approved" data-state-panel="approved" @if(!$isApproved) hidden @endif>
                <span class="proof-state-card__icon" aria-hidden="true">✓</span>
                <p class="proof-eyebrow">Approval complete</p>
                <h2>Artwork Approved</h2>
                <p>This artwork has been approved for production review.</p>
                <dl class="proof-state-card__facts">
                    <div data-approved-by-row @if(empty($proof['approval']['actor'])) hidden @endif>
                        <dt>Approved by</dt>
                        <dd data-approved-by>{{ $proof['approval']['actor'] ?? 'Not recorded' }}</dd>
                    </div>
                    <div data-approved-at-row @if(empty($proof['approval']['date'])) hidden @endif>
                        <dt>Date</dt>
                        <dd data-approved-at>{{ $proof['approval']['date'] ?? 'Not recorded' }}</dd>
                    </div>
                    @if($proof['version_label'])
                        <div><dt>Proof version</dt><dd>{{ $proof['version_label'] }}</dd></div>
                    @endif
                </dl>
            </section>

            <section class="proof-card proof-state-card proof-state-card--changes" data-state-panel="changes_requested" @if(!$changesRequested) hidden @endif>
                <span class="proof-state-card__icon" aria-hidden="true">↻</span>
                <p class="proof-eyebrow">Revision required</p>
                <h2>Changes Requested</h2>
                <p>Your request has been recorded. Print247 will prepare a revised proof for review.</p>
                <div class="proof-state-card__comment" data-change-comment-wrap @if(empty($proof['revision']['description'])) hidden @endif>
                    <strong data-change-category>{{ $proof['revision']['category'] ?? 'Requested changes' }}</strong>
                    <p data-change-comment>{{ $proof['revision']['description'] ?? '' }}</p>
                </div>
                <p class="proof-state-card__date" data-change-date>{{ $proof['revision']['date'] ?? '' }}</p>
            </section>

            @if($proof['status']['key'] === 'preparing')
                <section class="proof-card proof-state-card proof-state-card--neutral">
                    <p class="proof-eyebrow">Production workflow</p>
                    <h2>Proof in Review</h2>
                    <p>This artwork is still being prepared and is not yet available for customer approval.</p>
                </section>
            @elseif($proof['status']['key'] === 'unavailable')
                <section class="proof-card proof-state-card proof-state-card--unavailable">
                    <p class="proof-eyebrow">Approval unavailable</p>
                    <h2>This proof is no longer active</h2>
                    <p>Please contact your Print247 representative before taking action.</p>
                </section>
            @endif

            @if(count($proof['details']))
                <section class="proof-card">
                    <div class="proof-card__heading">
                        <div><p class="proof-eyebrow">Current proof</p><h2>Artwork Details</h2></div>
                        @if($proof['version_label'])<span class="proof-current-badge">Latest {{ $proof['version_label'] }}</span>@endif
                    </div>
                    <dl class="proof-detail-list">
                        @foreach($proof['details'] as $detail)
                            <div>
                                <dt>{{ $detail['label'] }}</dt>
                                <dd title="{{ $detail['value'] }}">{{ $detail['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if(count($proof['specifications']))
                <section class="proof-card">
                    <div class="proof-card__heading"><div><p class="proof-eyebrow">Manufacturing reference</p><h2>Production Specifications</h2></div></div>
                    <dl class="proof-spec-list">
                        @foreach($proof['specifications'] as $specification)
                            <div>
                                <dt>{{ $specification['label'] }}</dt>
                                <dd>{{ $specification['value'] }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>
            @endif

            @if($proof['can_act'])
                <section class="proof-card proof-review-card" data-state-panel="actions">
                    <p class="proof-eyebrow">Before you decide</p>
                    <h2>Review Carefully</h2>
                    <p>Please verify the final proof, including:</p>
                    <ul class="proof-check-list">
                        <li>Text, spelling, product information, and contact details</li>
                        <li>Dimensions, layout, bleed, safe area, and artwork position</li>
                        <li>Colors, Pantone references, barcodes, and QR codes</li>
                        <li>Material, finish, orientation, and roll direction where applicable</li>
                    </ul>
                    <div class="proof-actions">
                        <button type="button" class="proof-button proof-button--secondary" data-modal-open="changes" data-review-trigger disabled>Request Changes</button>
                        <button type="button" class="proof-button proof-button--approve" data-modal-open="approve" data-review-trigger disabled>Approve Artwork</button>
                    </div>
                    <p class="proof-view-required" data-view-required>Approval becomes available when the artwork is loaded.</p>
                </section>
            @endif

            <section class="proof-card proof-disclaimer">
                <h2>Color & Production Notice</h2>
                <p>Screen colors are for visual reference only. Final printed colors may vary with material, printing process, coatings, and monitor calibration. Pantone/PMS references, where specified, are the production color standard.</p>
                <p>Approval confirms that you reviewed the artwork and supplied specifications. Later changes may affect cost and production timing.</p>
            </section>

            @if(count($proof['history']))
                <section class="proof-card">
                    <div class="proof-card__heading"><div><p class="proof-eyebrow">Recorded customer actions</p><h2>Revision History</h2></div></div>
                    <ol class="proof-timeline" data-proof-history>
                        @foreach($proof['history'] as $event)
                            <li>
                                <span class="proof-timeline__dot" aria-hidden="true"></span>
                                <div>
                                    <strong>{{ $event['title'] }}</strong>
                                    @if($event['category'])<span>{{ $event['category'] }}</span>@endif
                                    @if($event['description'])<p>{{ $event['description'] }}</p>@endif
                                    @if($event['date'])<time datetime="{{ $event['date_iso'] }}">{{ $event['date'] }}</time>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if(count($proof['downloads']))
                <section class="proof-card">
                    <div class="proof-card__heading"><div><p class="proof-eyebrow">Approved production resources</p><h2>Available Files</h2></div></div>
                    <div class="proof-file-list">
                        @foreach($proof['downloads'] as $download)
                            <a href="{{ $download['url'] }}" target="_blank" rel="noopener noreferrer">{{ $download['label'] }}<span aria-hidden="true">↓</span></a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="proof-help">
                <strong>Need help with this proof?</strong>
                <p>Contact your Print247 representative before approving.</p>
                @if($proof['sales_contact_email'])
                    <a href="mailto:{{ $proof['sales_contact_email'] }}">Email your representative</a>
                @endif
            </section>
        </aside>
        {!! print247DisclaimerHtml('social_media_authorization') !!}
    </main>

    @if($proof['can_act'])
        <div class="proof-mobile-actions" data-state-panel="mobile-actions">
            <button type="button" class="proof-button proof-button--secondary" data-modal-open="changes" data-review-trigger disabled>Request Changes</button>
            <button type="button" class="proof-button proof-button--approve" data-modal-open="approve" data-review-trigger disabled>Approve</button>
        </div>
    @endif

    @if($proof['can_act'])
    <div class="proof-modal" data-modal="approve" hidden aria-hidden="true">
        <div class="proof-modal__backdrop" data-modal-close></div>
        <section class="proof-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="approve-modal-title" tabindex="-1">
            <button type="button" class="proof-modal__close" data-modal-close aria-label="Close approval dialog">×</button>
            <p class="proof-eyebrow">Final confirmation</p>
            <h2 id="approve-modal-title">Approve this artwork?</h2>
            <p class="proof-modal__intro">You are authorizing Print247 to proceed using this proof.</p>
            <div class="proof-modal__summary">
                <strong>{{ $data->name }}</strong>
                <span>
                    @if($proof['order_reference'])Order {{ $proof['order_reference'] }}@endif
                    @if($proof['order_reference'] && $proof['version_label']) · @endif
                    @if($proof['version_label'])Proof {{ $proof['version_label'] }}@endif
                </span>
            </div>
            <form data-proof-form="approve" action="{{ route('pdf.approval.v2.approve', ['serial' => $data->serial]) }}" method="post" novalidate>
                @csrf
                <div class="proof-form-grid">
                    <label><span>Approved by <b aria-hidden="true">*</b></span><input type="text" name="approved_by" value="{{ $initialName }}" maxlength="191" autocomplete="name" required></label>
                    <label><span>Email <b aria-hidden="true">*</b></span><input type="email" name="email" value="{{ $initialEmail }}" maxlength="191" autocomplete="email" required></label>
                </div>
                <label class="proof-checkbox"><input type="checkbox" name="acknowledgement" value="1" required><span>I have reviewed the artwork and production specifications shown with this proof.</span></label>
                <label class="proof-checkbox"><input type="checkbox" name="color_acknowledgement" value="1" required><span>I understand that on-screen colors may differ from the final printed product.</span></label>
                <div class="proof-form-error" data-form-error role="alert" hidden></div>
                <div class="proof-modal__actions">
                    <button type="button" class="proof-button proof-button--secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="proof-button proof-button--approve">Confirm & Approve</button>
                </div>
            </form>
        </section>
    </div>

    <div class="proof-modal" data-modal="changes" hidden aria-hidden="true">
        <div class="proof-modal__backdrop" data-modal-close></div>
        <section class="proof-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="changes-modal-title" tabindex="-1">
            <button type="button" class="proof-modal__close" data-modal-close aria-label="Close change request dialog">×</button>
            <p class="proof-eyebrow">Revision request</p>
            <h2 id="changes-modal-title">Request Artwork Changes</h2>
            <p class="proof-modal__intro">Be specific so the next proof can be prepared accurately.</p>
            <form data-proof-form="changes" action="{{ route('pdf.approval.v2.request-changes', ['serial' => $data->serial]) }}" method="post" novalidate>
                @csrf
                <div class="proof-form-grid">
                    <label><span>Requested by <b aria-hidden="true">*</b></span><input type="text" name="requested_by" value="{{ $initialName }}" maxlength="191" autocomplete="name" required></label>
                    <label><span>Email <b aria-hidden="true">*</b></span><input type="email" name="email" value="{{ $initialEmail }}" maxlength="191" autocomplete="email" required></label>
                </div>
                <label><span>Issue category</span>
                    <select name="category">
                        <option value="">Select a category</option>
                        <option value="text">Text / spelling</option>
                        <option value="color">Color</option>
                        <option value="graphics">Image / graphics</option>
                        <option value="position">Size / position</option>
                        <option value="barcode">Barcode / QR code</option>
                        <option value="production">Production specification</option>
                        <option value="other">Other</option>
                    </select>
                </label>
                <label><span>Comments / changes required <b aria-hidden="true">*</b></span><textarea name="comments" rows="7" maxlength="5000" required placeholder="Please describe the changes required. For example: text corrections, color changes, positioning, dimensions, or image replacement."></textarea></label>
                <div class="proof-form-error" data-form-error role="alert" hidden></div>
                <div class="proof-modal__actions">
                    <button type="button" class="proof-button proof-button--secondary" data-modal-close>Cancel</button>
                    <button type="submit" class="proof-button proof-button--primary">Submit Change Request</button>
                </div>
            </form>
        </section>
    </div>
    @endif

    <div class="proof-toast" data-proof-toast role="status" aria-live="polite" hidden></div>
</body>
</html>
