@php
    $agreementPdf = $agreementPdf ?? false;
    $adobeClientIds = [
        'erp.print247.us' => '0f861bd04c5547fa86e72bc12eb09986',
        'approve.print247.us' => '0f9ad0371e8d4f59946e2ab63bf84167',
    ];
    $adobeClientId = $adobeClientIds[request()->getHost()] ?? $adobeClientIds['approve.print247.us'];
    $detailMap = collect($proof['details'])->pluck('value', 'label');
    $specMap = collect($proof['specifications'])->pluck('value', 'label');
    $initialName = $signature['enabled'] ? ($signature['signer']['name'] ?? '') : ($user ? $user->name : '');
    $initialEmail = $signature['enabled'] ? ($signature['signer']['email'] ?? '') : ($user ? $user->email : '');
    $isApproved = $proof['status']['key'] === 'approved';
    $changesRequested = $proof['status']['key'] === 'changes_requested';
    $proofNumber = $proof['version'] ?: ((int) $data->revision_count + 1);
    $printing = $specMap->get('Printing / colors');
    $finish = $specMap->get('Finish');
    $material = $specMap->get('Material');
    $displayStatus = $proof['status'];
    if ($signature['enabled']) {
        if (in_array($signature['status'], [App\Models\ArtworkSignatureAgreement::PENDING, App\Models\ArtworkSignatureAgreement::CREATING], true)) {
            $displayStatus = ['key' => 'preparing', 'label' => 'Preparing Secure Approval', 'tone' => 'neutral'];
        } elseif ($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE) {
            $displayStatus = ['key' => 'signature_pending', 'label' => 'Signature Pending', 'tone' => 'pending'];
        } elseif ($proof['status']['key'] !== 'changes_requested'
            && in_array($signature['status'], [App\Models\ArtworkSignatureAgreement::SUPERSEDED, App\Models\ArtworkSignatureAgreement::SIGNED_SUPERSEDED], true)) {
            $displayStatus = ['key' => 'superseded', 'label' => 'Newer Proof Available', 'tone' => 'warning'];
        }
    }
    $returnedAgreement = (string) request()->query('agreement');
    $returnedFromSigning = request()->query('signing') === 'returned'
        && !empty($signature['public_id'])
        && strlen($returnedAgreement) === strlen($signature['public_id'])
        && hash_equals((string) $signature['public_id'], $returnedAgreement);
    $browserConfig = [
        'adobeClientId' => $adobeClientId,
        'artworkUrl' => $proof['artwork_url'],
        'fileName' => $proof['artwork_filename'] ?: 'Artwork Proof.pdf',
        'approveUrl' => route('pdf.approval.v3.approve', ['serial' => $data->serial]),
        'requestChangesUrl' => route('pdf.approval.v3.request-changes', ['serial' => $data->serial]),
        'profile' => $user ? ['name' => $user->name, 'email' => $user->email] : ['name' => 'Guest'],
        'canAct' => $proof['can_act'],
        'canApprove' => $proof['can_act'] && $signature['can_approve'],
        'canRequestChanges' => $proof['can_act'],
        'zohoSignEnabled' => $signature['enabled'],
        'signatureStatus' => $signature['status'],
        'signatureStatusUrl' => $signature['public_id']
            ? route('pdf.approval.v3.signature-status', ['serial' => $data->serial, 'agreement' => $signature['public_id']])
            : null,
        'pollSignatureStatus' => $returnedFromSigning,
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $data->name ?: 'Artwork Proof' }} | Print247 Proof Sheet V3</title>
    @if($agreementPdf)
        <style>{!! $agreementStyles !!}</style>
        @include('test.partials.artwork-proof-v3-print-style')
    @else
    <link rel="stylesheet" href="{{ asset('css/artwork-proof-v3.css') }}">
    <script src="https://acrobatservices.adobe.com/view-sdk/viewer.js" defer></script>
    <script>window.artworkProofConfig = @json($browserConfig);</script>
    <script src="{{ asset('js/artwork-proof-v3.js') }}?v={{ filemtime(public_path('js/artwork-proof-v3.js')) }}" defer></script>
    @endif
</head>
<body class="proof-sheet-page" data-proof-status="{{ $displayStatus['key'] }}">
    <a class="proof-skip-link" href="#proof-sheet-details">Skip to proof details</a>

    <main class="proof-sheet" aria-label="Print247 artwork proof sheet">
        <header class="proof-sheet__masthead">
            <div class="proof-sheet__brand">
                <a href="https://print247.us/" aria-label="Print247 home">
                    <img src="{{ $agreementPdf ? $logoData : asset('images/print247_brand_logo.png') }}" alt="Print247">
                </a>
                <div>
                    <strong>ARTWORK PROOF</strong>
                    <span>Custom Packaging &amp; Labels</span>
                    <small>Secure customer proofing portal</small>
                </div>
            </div>

            <div class="proof-sheet__production-keys" aria-label="Production reference">
                @if($printing)
                    <section class="production-key">
                        <strong>PRINTING</strong>
                        <div class="production-key__value">
                            @if(Illuminate\Support\Str::contains(strtoupper($printing), 'CMYK'))
                                <span class="ink-dot ink-dot--cyan" aria-hidden="true"></span>
                                <span class="ink-dot ink-dot--magenta" aria-hidden="true"></span>
                                <span class="ink-dot ink-dot--yellow" aria-hidden="true"></span>
                                <span class="ink-dot ink-dot--black" aria-hidden="true"></span>
                            @endif
                            <span>{{ $printing }}</span>
                        </div>
                    </section>
                @endif
                @if($finish || $material)
                    <section class="production-key production-key--wide">
                        <strong>PRODUCTION</strong>
                        @if($finish)<span><i class="key-chip key-chip--finish" aria-hidden="true"></i>{{ $finish }}</span>@endif
                        @if($material)<span><i class="key-chip key-chip--material" aria-hidden="true"></i>{{ $material }}</span>@endif
                    </section>
                @endif
            </div>
        </header>

        <section class="proof-sheet__meta" id="proof-sheet-details">
            <dl>
                @if($detailMap->get('Prepared'))<div><dt>Date:</dt><dd>{{ $detailMap->get('Prepared') }}</dd></div>@endif
                @if($data->name)<div><dt>Project:</dt><dd>{{ $data->name }}</dd></div>@endif
                @if($detailMap->get('Designer'))<div><dt>Designer:</dt><dd>{{ $detailMap->get('Designer') }}</dd></div>@endif
                @if($proof['order_reference'])<div><dt>Order:</dt><dd>{{ $proof['order_reference'] }}</dd></div>@endif
            </dl>
            <dl>
                @if($specMap->get('Product / style'))<div><dt>Proof Type:</dt><dd>{{ $specMap->get('Product / style') }}</dd></div>@endif
                @if($detailMap->get('Dieline'))<div><dt>Die Cut #:</dt><dd>{{ $detailMap->get('Dieline') }}</dd></div>@endif
                @if($specMap->get('Size'))<div><dt>Finished Size:</dt><dd>{{ $specMap->get('Size') }}</dd></div>@endif
                @if($specMap->get('Quantity'))<div><dt>Quantity:</dt><dd>{{ $specMap->get('Quantity') }}</dd></div>@endif
            </dl>
            <div class="proof-number proof-number--{{ $displayStatus['tone'] }}">
                <small class="proof-status proof-status--{{ $displayStatus['tone'] }}" data-proof-status-label><span aria-hidden="true"></span>{{ $displayStatus['label'] }}</small>
                <strong>Proof #{{ $proofNumber }}</strong>
            </div>
        </section>

        @if($returnedFromSigning && !$isApproved)
            <section class="proof-signing-return" role="status" aria-live="polite">
                <strong>Thank you.</strong>
                <span>Your artwork signature has been submitted.</span>
                <small>We are verifying your completed approval with Zoho Sign. This page will update automatically.</small>
            </section>
        @endif

        @if($signature['enabled'] && !$proof['access_authorized'])
            <section class="proof-signing-return proof-signing-return--warning" role="alert">
                <strong>This review page is read-only.</strong>
                <span>Use the latest secure artwork approval link sent by Print247 to approve or request changes.</span>
            </section>
        @endif

        <section class="proof-artboard proof-artboard--flat" aria-labelledby="viewer-title">
            <div class="proof-artboard__caption">
                <span>Artwork Preview</span>
                <strong id="viewer-title" title="{{ $proof['artwork_filename'] }}">{{ $proof['artwork_filename'] ?: $data->name }}</strong>
                <span>Current proof{{ $proof['version_label'] ? ' - ' . $proof['version_label'] : '' }}</span>
            </div>
            @if(!$agreementPdf)
            <div class="proof-artboard__tools">
                <span>Review at high zoom before approving</span>
                @if($proof['artwork_url'])
                    <a href="{{ route('pdf.approval.v3.download', ['serial' => $data->serial]) }}">Download PDF</a>
                @endif
                <button type="button" data-viewer-fullscreen>Fullscreen</button>
            </div>
            @endif
            @if($agreementPdf)
                <div class="proof-artboard__printed-pages">
                    @foreach($artworkPages as $artworkPage)
                        <figure class="proof-artboard__printed-page">
                            <img src="{{ $artworkPage }}" alt="Artwork page {{ $loop->iteration }}">
                            @if(count($artworkPages) > 1)<figcaption>Artwork page {{ $loop->iteration }} of {{ count($artworkPages) }}</figcaption>@endif
                        </figure>
                    @endforeach
                </div>
            @else
            <div class="proof-artboard__viewer" id="proof-viewer-stage">
                <div class="proof-viewer__loading" data-viewer-loading role="status" aria-live="polite">
                    <span class="proof-spinner" aria-hidden="true"></span>
                    <strong>Loading production artwork...</strong>
                    <small>Preparing the high-resolution proof</small>
                </div>
                <div id="adobe-dc-view" class="proof-viewer__embed" aria-label="Artwork PDF viewer"></div>
                <iframe class="proof-viewer__fallback" data-viewer-fallback title="Artwork PDF viewer" hidden></iframe>
                <div class="proof-viewer__error" data-viewer-error hidden role="alert">
                    <span aria-hidden="true">!</span>
                    <h2>Artwork could not be displayed</h2>
                    <p>Download the PDF to review it, or contact your Print247 representative.</p>
                    @if($proof['artwork_url'])
                        <a class="proof-button proof-button--dark" href="{{ route('pdf.approval.v3.download', ['serial' => $data->serial]) }}">Download artwork</a>
                    @endif
                </div>
            </div>
            @endif
        </section>

        @if($finish || $selectedDirection)
            <section class="proof-production-strip proof-production-strip--flat {{ $selectedDirection ? 'proof-production-strip--with-direction' : '' }}">
                @if($finish)
                    <div class="production-box">
                        <h2>LAMINATION / COATING</h2>
                        <p>{{ $finish }}</p>
                    </div>
                @endif
                @if($selectedDirection)
                    <div class="production-box production-box--direction {{ $finish ? '' : 'production-box--direction-only' }}" data-selected-direction="{{ $selectedDirection }}">
                        <h2>ROLLING DIRECTION</h2>
                        <div class="direction-options" role="list" aria-label="Rolling directions; selected direction is {{ $selectedDirection }}">
                            @forelse($directionOptions as $direction)
                                <figure class="direction-option {{ $direction['selected'] ? 'direction-option--selected' : '' }}" data-direction-option role="listitem">
                                    <b>{{ $loop->iteration }}.</b>
                                    <span class="direction-option__image">
                                        <img src="{{ $direction['image'] }}" alt="{{ $direction['label'] }}">
                                        @if($direction['selected'])<i aria-label="Selected">✓</i>@endif
                                    </span>
                                    <figcaption>{{ $direction['label'] }}@if($direction['tag']) <small>{{ $direction['tag'] }}</small>@endif</figcaption>
                                </figure>
                            @empty
                                <p class="direction-options__empty">Selected: <strong>{{ $selectedDirection }}</strong></p>
                            @endforelse
                        </div>
                        <p class="direction-selection"><span>Selected:</span> <strong>{{ $selectedDirection }}</strong></p>
                    </div>
                @endif
            </section>
        @endif

        @if(count($proof['specifications']))
            <section class="proof-spec-table" aria-labelledby="specifications-title">
                <h2 id="specifications-title">PRODUCTION SPECIFICATIONS</h2>
                <dl>
                    @foreach($proof['specifications'] as $specification)
                        <div><dt>{{ $specification['label'] }}</dt><dd>{{ $specification['value'] }}</dd></div>
                    @endforeach
                </dl>
            </section>
        @endif

        <section class="proof-disclaimer-sheet">
            <h2>DISCLAIMER:</h2>
            <ul>
                <li>Review materials, dimensions, shapes, colors, fonts, spelling, artwork position, and production information before responding.</li>
                <li>On-screen colors are visual references only and may vary with material, print process, coatings, and monitor calibration.</li>
                <li>Approval authorizes Print247 to proceed using this proof. Later changes may affect production timing and cost.</li>
                <li>Use Request Changes for corrections. Describe every required change as specifically as possible.</li>
            </ul>
        </section>

        <section class="proof-signoff">
            @if($agreementPdf)
                <div class="proof-state proof-state--pending">
                    <div>
                        <span>CUSTOMER AUTHORIZATION</span>
                        <strong>I reviewed the full artwork and production specifications.</strong>
                        <small>I understand that screen colors may differ from the printed product.</small>
                    </div>
                </div>
            @else
            <div class="proof-state proof-state--approved" data-state-panel="approved" @if(!$isApproved) hidden @endif>
                @if($proof['order_reference'])<div><span>ORDER:</span><strong>{{ $proof['order_reference'] }}</strong></div>@endif
                <div><span>PROOF:</span><strong>#{{ $proofNumber }}{{ $proof['version_label'] ? ', ' . $proof['version_label'] : '' }}</strong></div>
                <div data-approved-by-row><span>APPROVED BY:</span><strong data-approved-by>{{ $proof['approval']['actor'] ?? 'Customer approval recorded' }}</strong></div>
                <div data-approved-at-row @if(empty($proof['approval']['date'])) hidden @endif><span>DATE:</span><strong data-approved-at>{{ $proof['approval']['date'] ?? 'Not recorded' }}</strong></div>
                <p>Electronic approval recorded for this proof.</p>
                @if(count($signature['downloads']))
                    <p>
                        @foreach($signature['downloads'] as $download)
                            <a href="{{ $download['url'] }}">{{ $download['label'] }}</a>@if(!$loop->last) &middot; @endif
                        @endforeach
                    </p>
                @endif
            </div>

            <div class="proof-state proof-state--changes" data-state-panel="changes_requested" @if(!$changesRequested) hidden @endif>
                <div><span>CHANGES REQUESTED BY:</span><strong>{{ $proof['revision']['actor'] ?? 'Customer' }}</strong></div>
                <div><span>DATE:</span><strong data-change-date>{{ $proof['revision']['date'] ?? '' }}</strong></div>
                <div class="proof-state__comment" data-change-comment-wrap @if(empty($proof['revision']['description'])) hidden @endif>
                    <strong data-change-category>{{ $proof['revision']['category'] ?? 'Requested changes' }}</strong>
                    <p data-change-comment>{{ $proof['revision']['description'] ?? '' }}</p>
                </div>
            </div>

            @if($proof['can_act'])
                <div class="proof-state proof-state--pending" data-state-panel="actions">
                    <div>
                        <span>CUSTOMER AUTHORIZATION</span>
                        <strong>Review the full artwork before signing off.</strong>
                        <small data-view-required>
                            @if($signature['enabled'] && !$signature['can_approve'])
                                Secure approval is unavailable until Print247 adds a valid customer signer email.
                            @elseif($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE)
                                Your Zoho Sign request is ready. Continue signing or request artwork changes.
                            @else
                                Actions become available after the artwork loads.
                            @endif
                        </small>
                    </div>
                    <div class="proof-actions">
                        <button type="button" class="proof-button proof-button--outline" data-modal-open="changes" data-review-trigger data-review-action="changes" disabled>Request Changes</button>
                        <button type="button" class="proof-button proof-button--approve" data-modal-open="approve" data-review-trigger data-review-action="approve" disabled>{{ $signature['enabled'] ? ($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE ? 'Continue Signing' : 'Approve & Sign') : 'Approve Artwork' }}</button>
                    </div>
                </div>
            @endif
            @endif
        </section>

        @if(!$agreementPdf && count($proof['history']))
            <details class="proof-history">
                <summary>Customer action history ({{ count($proof['history']) }})</summary>
                <ol data-proof-history>
                    @foreach($proof['history'] as $event)
                        <li>
                            <strong>{{ $event['title'] }}</strong>
                            @if($event['category'])<span>{{ $event['category'] }}</span>@endif
                            @if($event['description'])<p>{{ $event['description'] }}</p>@endif
                            @if($event['date'])<time datetime="{{ $event['date_iso'] }}">{{ $event['date'] }}</time>@endif
                        </li>
                    @endforeach
                </ol>
            </details>
        @endif

        <footer class="proof-sheet__footer">
            <span>@if($proof['order_reference'])Document Ref: {{ $proof['order_reference'] }}@endif</span>
            <strong>Print247 Artwork Proof</strong>
            <span>Proof #{{ $proofNumber }}</span>
        </footer>
        {!! print247DisclaimerHtml('social_media_authorization') !!}
    </main>

    @if(!$agreementPdf && $proof['can_act'])
        <div class="proof-mobile-actions" data-state-panel="mobile-actions">
            <button type="button" class="proof-button proof-button--outline" data-modal-open="changes" data-review-trigger data-review-action="changes" disabled>Request Changes</button>
            <button type="button" class="proof-button proof-button--approve" data-modal-open="approve" data-review-trigger data-review-action="approve" disabled>{{ $signature['enabled'] ? ($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE ? 'Continue Signing' : 'Approve & Sign') : 'Approve' }}</button>
        </div>

        <div class="proof-modal" data-modal="approve" hidden aria-hidden="true">
            <div class="proof-modal__backdrop" data-modal-close></div>
            <section class="proof-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="approve-modal-title" tabindex="-1">
                <button type="button" class="proof-modal__close" data-modal-close aria-label="Close approval dialog">&times;</button>
                <p class="proof-modal__kicker">ELECTRONIC SIGN-OFF</p>
                <h2 id="approve-modal-title">Approve Artwork Proof</h2>
                @if($signature['enabled'])
                    <p>
                        You are approving <strong>Proof #{{ $proofNumber }}{{ $proof['version_label'] ? ', Revision ' . $proof['version_label'] : '' }}</strong>
                        @if($proof['order_reference']) for Order <strong>{{ $proof['order_reference'] }}</strong>@endif.
                    </p>
                    <p>By continuing, you confirm that you reviewed the artwork, spelling, dimensions, colors, material, finishes, and production specifications shown in this proof.</p>
                    <p>You will continue to Zoho Sign to electronically sign this approval. Print247 approves this exact revision only after Zoho verifies completion.</p>
                @else
                    <p>Approval authorizes Print247 to proceed using the artwork and specifications shown.</p>
                @endif
                <form data-proof-form="approve" action="{{ route('pdf.approval.v3.approve', ['serial' => $data->serial]) }}" method="post" novalidate>
                    @csrf
                    <div class="proof-form-grid">
                        <label><span>Approved by *</span><input type="text" name="approved_by" value="{{ $initialName }}" maxlength="191" autocomplete="name" required @if($signature['enabled']) readonly @endif></label>
                        <label><span>Email *</span><input type="email" name="email" value="{{ $initialEmail }}" maxlength="191" autocomplete="email" required @if($signature['enabled']) readonly @endif></label>
                    </div>
                    <label class="proof-checkbox"><input type="checkbox" name="acknowledgement" value="1" required><span>I reviewed the full artwork and production specifications.</span></label>
                    <label class="proof-checkbox"><input type="checkbox" name="color_acknowledgement" value="1" required><span>I understand that screen colors may differ from the printed product.</span></label>
                    <div class="proof-form-error" data-form-error role="alert" hidden></div>
                    <div class="proof-modal__actions">
                        <button type="button" class="proof-button proof-button--outline" data-modal-close>Cancel</button>
                        <button type="submit" class="proof-button proof-button--approve">{{ $signature['enabled'] ? 'Continue to Zoho Sign' : 'Confirm & Approve' }}</button>
                    </div>
                </form>
            </section>
        </div>

        <div class="proof-modal" data-modal="changes" hidden aria-hidden="true">
            <div class="proof-modal__backdrop" data-modal-close></div>
            <section class="proof-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="changes-modal-title" tabindex="-1">
                <button type="button" class="proof-modal__close" data-modal-close aria-label="Close change request dialog">&times;</button>
                <p class="proof-modal__kicker">REVISION REQUEST</p>
                <h2 id="changes-modal-title">Request Artwork Changes</h2>
                <p>List every correction required for the next proof.</p>
                <form data-proof-form="changes" action="{{ route('pdf.approval.v3.request-changes', ['serial' => $data->serial]) }}" method="post" novalidate>
                    @csrf
                    <div class="proof-form-grid">
                        <label><span>Requested by *</span><input type="text" name="requested_by" value="{{ $initialName }}" maxlength="191" autocomplete="name" required></label>
                        <label><span>Email *</span><input type="email" name="email" value="{{ $initialEmail }}" maxlength="191" autocomplete="email" required></label>
                    </div>
                    <label><span>Issue category</span><select name="category"><option value="">Select a category</option><option value="text">Text / spelling</option><option value="color">Color</option><option value="graphics">Image / graphics</option><option value="position">Size / position</option><option value="barcode">Barcode / QR code</option><option value="production">Production specification</option><option value="other">Other</option></select></label>
                    <label><span>Comments / changes required *</span><textarea name="comments" rows="7" maxlength="5000" required placeholder="Please describe the changes required. For example: text corrections, color changes, positioning, dimensions, or image replacement."></textarea></label>
                    <div class="proof-form-error" data-form-error role="alert" hidden></div>
                    <div class="proof-modal__actions">
                        <button type="button" class="proof-button proof-button--outline" data-modal-close>Cancel</button>
                        <button type="submit" class="proof-button proof-button--dark">Submit Change Request</button>
                    </div>
                </form>
            </section>
        </div>
    @endif

    <div class="proof-toast" data-proof-toast role="status" aria-live="polite" hidden></div>
</body>
</html>
