@php
    $logo = asset('images/print247_brand_logo.png');
    $approved = $proof['status']['key'] === 'approved';
    $changed = $proof['status']['key'] === 'changes_requested';
    $canApprove = $proof['can_act'] && $signature['can_approve'];
    $adobeIds = ['erp.print247.us' => '0f861bd04c5547fa86e72bc12eb09986', 'approve.print247.us' => '0f9ad0371e8d4f59946e2ab63bf84167'];
    $adobeId = $adobeIds[request()->getHost()] ?? $adobeIds['approve.print247.us'];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow,noarchive">
    <title>Final Specification — {{ $data->name }}</title>
    <link rel="stylesheet" href="{{ asset('css/artwork-proof-v5.css') }}?v={{ filemtime(public_path('css/artwork-proof-v5.css')) }}">
</head>
<body>
<main class="sheet">
    <aside id="attachment-pane" class="spec-panel">
        <div class="brand"><img src="{{ $logo }}" alt="Print247"></div>
        <h1>Final Specification</h1>
        <ul class="spec-list">
            <li><strong>Customer Name:</strong> {{ optional($data->customer)->company_name ?: optional($data->customer)->name }}</li>
            <li><strong>Job Name:</strong> {{ $data->name }}</li>
            <li><strong>Size:</strong> {{ $data->size }}</li>
            <li><strong>Style:</strong> {{ $data->style }}</li>
            <li><strong>Quantity:</strong> {{ $data->quantity }}</li>
            <li><strong>Material:</strong> {{ $data->stock }}</li>
            <li><strong>Finishing:</strong> {{ $data->printing }}</li>
            <li><strong>Extra Finishing:</strong> {{ $data->finishing }}</li>
            @php $inwardLinks = optional($data->usCustomerOrder)->inward_links; $inwardLinks = is_string($inwardLinks) ? json_decode($inwardLinks, true) : []; @endphp
            @if(is_array($inwardLinks))
                @foreach($inwardLinks as $number => $link)<li><strong>Inward {{ $number }}:</strong> {{ $link }}</li>@endforeach
            @endif
        </ul>
        <div class="approval-note"><strong>Note:</strong> Final approval confirms that the customer reviewed the complete artwork and specifications and accepts the artwork as production-ready. Later amendments may result in additional cost or delay.</div>
        <ul class="check-list">
            @foreach(['Project Title', 'Artwork Description', 'File Names/Numbers', 'Accuracy of Design Elements', 'Color Accuracy', 'Typography and Fonts', 'Image and Illustration Quality', 'Alignment and Composition'] as $item)
                <li><strong>{{ $item }}</strong><span class="tick">✓</span></li>
            @endforeach
        </ul>
        <p class="revision">Artwork proof {{ $proof['version_label'] ?: 'V1' }} @if($proof['order_reference']) · Order {{ $proof['order_reference'] }} @endif</p>
        @if($signature['enabled'] && !($proof['access_authorized'] ?? false))<p class="notice">This V5 review link has expired. Open a new link from the admin artwork table.</p>@endif
        @if($approved)
            <p class="notice success">Artwork approved.</p>
        @elseif($changed)
            <p class="notice">Changes requested.</p>
        @elseif($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE)
            <p class="notice">A Zoho Sign request is awaiting the customer's verified signature.</p>
        @endif
        @if($proof['can_act'])
            <div class="actions"><button id="approve-button" type="button" @unless($canApprove) disabled @endunless>Approve &amp; Send for Signature</button><button id="changes-button" type="button" @unless($proof['access_authorized'] ?? true) disabled @endunless>Request Changes</button></div>
        @endif
        @if($proof['artwork_url'])<p><a href="{{ route('pdf.approval.v5.download', ['serial' => $data->serial]) }}">Download artwork PDF</a></p>@endif
        @foreach($signature['downloads'] as $download)<p><a href="{{ $download['url'] }}">{{ $download['label'] }}</a></p>@endforeach
        <p id="action-message" role="alert" aria-live="polite"></p>
    </aside>
    <section id="adobe-dc-view" class="artwork-view" aria-label="Artwork PDF">
        <iframe id="artwork-fallback" title="Artwork PDF" src="{{ $proof['artwork_url'] }}" hidden></iframe>
    </section>
</main>
{!! print247DisclaimerHtml('social_media_authorization') !!}
<dialog id="action-dialog"><form id="action-form" method="dialog">
    <h2 id="dialog-heading">Send artwork for signature</h2>
    <p id="dialog-description">Confirm the recipient. EmailJS will send a secure Zoho Sign link; Zoho will verify the recipient by email before signing.</p>
    <label id="name-field">Customer name <input name="approved_by" autocomplete="name" value="{{ $signature['signer']['name'] ?? '' }}" readonly></label>
    <label id="email-field">Customer email <input name="email" type="email" autocomplete="email" value="{{ $signature['signer']['email'] ?? '' }}" required></label>
    <label id="comments-field" hidden>Changes required <textarea name="comments" maxlength="5000"></textarea></label>
    <label id="ack-field"><input type="checkbox" name="acknowledgement" value="1"> I confirm the complete artwork and specifications were reviewed.</label>
    <label id="color-field"><input type="checkbox" name="color_acknowledgement" value="1"> I understand on-screen colors may differ from printed colors.</label>
    <div class="dialog-actions"><button type="button" id="cancel-action">Cancel</button><button type="submit" id="confirm-action">Send Zoho Sign Link</button></div>
</form></dialog>
<script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
@php
    $browserConfig = [
        'adobeId' => $adobeId,
        'artworkUrl' => $proof['artwork_url'],
        'filename' => $proof['artwork_filename'] ?: 'Artwork.pdf',
        'approveUrl' => route('pdf.approval.v5.approve', ['serial' => $data->serial]),
        'changesUrl' => route('pdf.approval.v5.request-changes', ['serial' => $data->serial]),
        'csrf' => csrf_token(),
    ];
@endphp
<script>window.artworkV5 = @json($browserConfig);</script>
<script src="{{ asset('js/artwork-proof-v5.js') }}?v={{ filemtime(public_path('js/artwork-proof-v5.js')) }}"></script>
</body>
</html>
