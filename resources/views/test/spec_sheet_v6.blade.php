@php
    $logo = asset('images/print247_brand_logo.png');
    $viewerScriptPath = public_path('js/artwork-proof-v5.js');
    $viewerScriptVersion = file_exists($viewerScriptPath) ? filemtime($viewerScriptPath) : '20260926';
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
    <style>
        #action-dialog{position:relative}
        #dialog-loading{position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;background:rgba(255,255,255,.94);text-align:center;padding:28px 20px}
        #dialog-loading[hidden]{display:none!important}
        #dialog-loading-text{margin:0;font-size:15px;font-weight:600;color:#184a6b;line-height:1.4;max-width:22rem}
        .dialog-loading-spinner{width:38px;height:38px;border:3px solid #d5e8f4;border-top-color:#1876af;border-radius:50%;animation:artwork-v6-spin .75s linear infinite}
        @keyframes artwork-v6-spin{to{transform:rotate(360deg)}}
        .download-actions{display:flex;flex-direction:column;gap:8px;margin:14px 0 0 16px}
        .download-actions a{
            display:flex;align-items:center;justify-content:center;gap:8px;
            padding:10px 12px;border-radius:6px;font-size:13px;font-weight:700;
            text-decoration:none;text-align:center;line-height:1.25;
            border:1px solid transparent;transition:background-color .15s ease,border-color .15s ease,transform .15s ease;
        }
        .download-actions a:hover{transform:translateY(-1px)}
        .download-actions a:active{transform:none}
        .download-actions a.download-certificate{background:#fff;color:#184a6b;border-color:#c5d7e6}
        .download-actions a.download-certificate:hover{background:#f3f8fc;border-color:#1876af}
    </style>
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
        @if($signature['enabled'] && !($proof['access_authorized'] ?? false))<p class="notice">This V6 review link has expired. Open a new link from the admin artwork table.</p>@endif
        @if($approved)
            <p class="notice success">Artwork approved through Zoho Sign.</p>
        @elseif($changed)
            <p class="notice">Changes requested.</p>
        @elseif($signature['status'] === App\Models\ArtworkSignatureAgreement::OUT_FOR_SIGNATURE)
            <p class="notice">Zoho Sign has emailed the customer and is awaiting completion.</p>
        @elseif($proof['can_act'] && !$canApprove)
            @if(empty($signature['connected']))
                <p class="notice">Send is unavailable until Zoho Sign is connected in Admin → Zoho Sign.</p>
            @elseif(trim((string) data_get($signature, 'signer.name')) === '')
                <p class="notice">Send is unavailable until this artwork has a customer name.</p>
            @else
                <p class="notice">Send for Customer Approval is unavailable until Zoho Sign is ready.</p>
            @endif
        @endif
        @if($proof['can_act'])
            <div class="actions"><button id="approve-button" type="button" @unless($canApprove) disabled @endunless>Send for Customer Approval</button></div>
        @endif
        @php
            $certificateDownloads = array_values(array_filter($signature['downloads'] ?? [], function ($download) {
                return strpos(strtolower((string) ($download['label'] ?? '')), 'certificate') !== false;
            }));
        @endphp
        @if(count($certificateDownloads))
            <div class="download-actions">
                @foreach($certificateDownloads as $download)
                    <a class="download-certificate" href="{{ $download['url'] }}">{{ $download['label'] }}</a>
                @endforeach
            </div>
        @endif
        <p id="action-message" role="alert" aria-live="polite"></p>
    </aside>
    <section id="adobe-dc-view" class="artwork-view" aria-label="Artwork PDF">
        <iframe id="artwork-fallback" title="Artwork PDF" src="{{ $proof['artwork_url'] }}" hidden></iframe>
    </section>
</main>
{!! print247DisclaimerHtml('social_media_authorization') !!}
<dialog id="action-dialog"><form id="action-form" method="dialog">
    <div id="dialog-loading" hidden aria-live="polite">
        <div class="dialog-loading-spinner" aria-hidden="true"></div>
        <p id="dialog-loading-text">Sending to Zoho Sign…</p>
    </div>
    <h2 id="dialog-heading">Send artwork for customer approval</h2>
    <p id="dialog-description">Confirm the recipient. Zoho Sign will email the customer directly and record the completed approval.</p>
    <label id="name-field">Customer name <input name="approved_by" autocomplete="name" value="{{ $signature['signer']['name'] ?? '' }}" readonly></label>
    <label id="email-field">Customer email <input name="email" type="email" autocomplete="email" value="{{ $signature['signer']['email'] ?? '' }}" required></label>
    <label id="ack-field"><input type="checkbox" name="acknowledgement" value="1"> I confirm the complete artwork and specifications were reviewed.</label>
    <label id="color-field"><input type="checkbox" name="color_acknowledgement" value="1"> I understand on-screen colors may differ from printed colors.</label>
    <div class="dialog-actions"><button type="button" id="cancel-action">Cancel</button><button type="submit" id="confirm-action">Send via Zoho Sign</button></div>
</form></dialog>
<script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
@php
    $browserConfig = [
        'adobeId' => $adobeId,
        'artworkUrl' => $proof['artwork_url'],
        'filename' => $proof['artwork_filename'] ?: 'Artwork.pdf',
        'approveUrl' => route('pdf.approval.v6.approve', ['serial' => $data->serial]),
        'csrf' => csrf_token(),
        'nativeZohoEmail' => true,
        'showDownloadPDF' => false,
        'showPrintPDF' => true,
    ];
@endphp
<script>window.artworkV5 = @json($browserConfig);</script>
<script src="{{ asset('js/artwork-proof-v5.js') }}?v={{ $viewerScriptVersion }}"
        onerror="document.getElementById('artwork-fallback').hidden=false"></script>
</body>
</html>
