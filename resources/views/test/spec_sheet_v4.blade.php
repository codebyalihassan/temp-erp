@php
    $agreementPdf = $agreementPdf ?? false;
    $logo = $logoData ?? asset('images/print247_brand_logo.png');
    $approved = $proof['status']['key'] === 'approved';
    $changed = $proof['status']['key'] === 'changes_requested';
    $canApprove = !$agreementPdf && $proof['can_act'] && $signature['can_approve'];
    $adobeIds = ['erp.print247.us' => '0f861bd04c5547fa86e72bc12eb09986', 'approve.print247.us' => '0f9ad0371e8d4f59946e2ab63bf84167'];
    $adobeId = $adobeIds[request()->getHost()] ?? $adobeIds['approve.print247.us'];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Final Specification — {{ $data->name }}</title>
    @if($agreementPdf)
        <style>{!! $agreementStyles !!}</style>
    @else
        <link rel="stylesheet" href="{{ asset('css/artwork-proof-v4.css') }}?v={{ filemtime(public_path('css/artwork-proof-v4.css')) }}">
    @endif
</head>
<body class="{{ $agreementPdf ? 'is-agreement' : '' }}">
@foreach(($agreementPdf ? $artworkPages : [null]) as $singleArtworkPage)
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
                @foreach($inwardLinks as $number => $link)
                    <li><strong>Inward {{ $number }}:</strong> {{ $link }}</li>
                @endforeach
            @endif
        </ul>
        <div class="approval-note"><strong>Note:</strong> By giving your final approval, you confirm that you have thoroughly reviewed and examined the artworks and are satisfied with their overall quality, accuracy, and adherence to the project requirements. Your consent signifies that you consider the artwork complete, ready for implementation, and fit for its intended purpose. Further amendments after final approval may result in additional costs or delays. Please carefully review the following details.</div>
        <ul class="check-list">
            @foreach(['Project Title', 'Artwork Description', 'File Names/Numbers', 'Accuracy of Design Elements', 'Color Accuracy', 'Typography and Fonts', 'Image and Illustration Quality', 'Alignment and Composition'] as $item)
                <li><strong>{{ $item }}</strong><span class="tick">✓</span></li>
            @endforeach
        </ul>
        <p class="revision">Artwork proof {{ $proof['version_label'] ?: 'V1' }} @if($proof['order_reference']) · Order {{ $proof['order_reference'] }} @endif</p>
        @if(!$agreementPdf)
            @if($signature['enabled'] && !($proof['access_authorized'] ?? false))<p class="notice">Open the latest secure Print247 approval link to sign this proof.</p>@endif
            @if($approved)
                <p class="notice success">Artwork approved.</p>
            @elseif($changed)
                <p class="notice">Changes requested.</p>
            @elseif($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE)
                <p class="notice">Zoho Sign request is awaiting your signature.</p>
            @endif
            @if($proof['can_act'])
                <div class="actions"><button id="approve-button" type="button" @unless($canApprove) disabled @endunless>{{ $signature['enabled'] ? 'Approve & Sign' : 'Approve Artwork' }}</button><button id="changes-button" type="button" @unless($proof['access_authorized'] ?? true) disabled @endunless>Request Changes</button></div>
            @endif
            @if($proof['artwork_url'])<p><a href="{{ route('pdf.approval.v4.download', ['serial' => $data->serial]) }}">Download artwork PDF</a></p>@endif
            @foreach($signature['downloads'] as $download)<p><a href="{{ $download['url'] }}">{{ $download['label'] }}</a></p>@endforeach
            <p id="action-message" role="alert" aria-live="polite"></p>
        @else
            <div class="pdf-acknowledgement">Artwork and specifications reviewed. On-screen colors may differ from printed colors. Final approval requires the customer's Zoho Sign signature.</div>
        @endif
    </aside>
    <section id="adobe-dc-view" class="artwork-view" aria-label="Artwork PDF">
        @if($agreementPdf)
            <div class="artwork-page"><img src="{{ $singleArtworkPage }}" alt="Artwork page"></div>
        @else
            <iframe id="artwork-fallback" title="Artwork PDF" src="{{ $proof['artwork_url'] }}" hidden></iframe>
        @endif
    </section>
</main>
@endforeach
{!! print247DisclaimerHtml('social_media_authorization') !!}
@unless($agreementPdf)
<dialog id="action-dialog"><form id="action-form" method="dialog">
    <h2 id="dialog-heading">Approve artwork</h2>
    <p id="dialog-description">Review the artwork and specifications before continuing.</p>
    <label id="name-field">Name <input name="approved_by" autocomplete="name" value="{{ $signature['enabled'] ? ($signature['signer']['name'] ?? '') : ($user->name ?? '') }}"></label>
    <label id="email-field">Email <input name="email" type="email" autocomplete="email" value="{{ $signature['enabled'] ? ($signature['signer']['email'] ?? '') : ($user->email ?? '') }}"></label>
    <label id="category-field" hidden>Category <select name="category"><option value="other">Other</option><option value="text">Text</option><option value="color">Color</option><option value="graphics">Graphics</option><option value="position">Position</option><option value="barcode">Barcode</option><option value="production">Production</option></select></label>
    <label id="comments-field" hidden>Changes required <textarea name="comments" maxlength="5000"></textarea></label>
    <label id="ack-field"><input type="checkbox" name="acknowledgement" value="1"> I have reviewed the artwork and specifications.</label>
    <label id="color-field"><input type="checkbox" name="color_acknowledgement" value="1"> I understand on-screen colors may differ from print.</label>
    <div class="dialog-actions"><button type="button" id="cancel-action">Cancel</button><button type="submit" id="confirm-action">Continue to Zoho Sign</button></div>
</form></dialog>
<script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
@php
    $browserConfig = [
        'adobeId' => $adobeId,
        'artworkUrl' => $proof['artwork_url'],
        'filename' => $proof['artwork_filename'] ?: 'Artwork.pdf',
        'approveUrl' => route('pdf.approval.v4.approve', ['serial' => $data->serial]),
        'changesUrl' => route('pdf.approval.v4.request-changes', ['serial' => $data->serial]),
        'csrf' => csrf_token(),
        'signEnabled' => $signature['enabled'],
        'statusUrl' => $signature['public_id'] ? route('pdf.approval.v4.signature-status', ['serial' => $data->serial, 'agreement' => $signature['public_id']]) : null,
        'returned' => request()->query('signing') === 'returned',
    ];
@endphp
<script>window.artworkV4 = @json($browserConfig);</script>
<script src="{{ asset('js/artwork-proof-v4.js') }}?v={{ filemtime(public_path('js/artwork-proof-v4.js')) }}"></script>
@endunless
</body>
</html>
