<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 18px 20px 22px; }
        body { margin: 0; color: #171717; font-family: DejaVu Sans, Arial, sans-serif; font-size: 11px; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        img { max-width: 100%; }
        .masthead { border-bottom: 6px solid #111; padding: 0 8px 10px; }
        .brand-logo { width: 150px; height: auto; }
        .brand-title { font-size: 15px; letter-spacing: 1px; font-weight: 700; }
        .brand-sub { font-size: 11px; font-weight: 700; }
        .brand-note { color: #626262; font-size: 9px; }
        .key-box { border: 2px solid #222; }
        .key-box strong { display: block; padding: 4px 6px; border-bottom: 1px solid #777; text-align: center; font-size: 9px; letter-spacing: 1px; }
        .key-box span { display: block; padding: 6px; text-align: center; font-size: 9px; font-weight: 700; }
        .ink { display: inline-block; width: 18px; height: 8px; }
        .meta { padding: 12px 8px 8px; }
        .meta td { vertical-align: top; }
        .meta-label { font-weight: 700; width: 78px; }
        .proof-number { width: 118px; color: #fff; background: #df202d; text-align: center; border-radius: 0 0 16px 16px; }
        .proof-number small { display: block; padding: 6px 6px 2px; font-size: 8px; letter-spacing: .4px; text-transform: uppercase; }
        .proof-number strong { display: block; padding: 0 6px 10px; font-size: 18px; }
        .artboard { margin-top: 8px; border: 3px solid #b9b9bc; }
        .artboard-caption { padding: 8px 10px; font-size: 10px; border-bottom: 1px solid #d1d1d3; }
        .artboard-caption strong { display: block; text-align: center; font-size: 12px; }
        .artwork-page { padding: 10px; background: #e9e9eb; text-align: center; page-break-inside: avoid; }
        .artwork-page img { max-width: 100%; max-height: 720px; }
        .artwork-missing { padding: 40px 16px; text-align: center; color: #626262; background: #f2f2f3; }
        .section { margin: 14px 8px 0; }
        .section h2 { margin: 0 0 8px; color: #8a1b63; font-size: 11px; letter-spacing: .8px; }
        .production-box { border: 3px solid #8a1b63; border-radius: 8px; padding: 8px 10px; }
        .direction { display: inline-block; width: 72px; margin: 4px 6px 0 0; text-align: center; font-size: 8px; vertical-align: top; }
        .direction img { width: 64px; height: auto; border: 1px solid #ccc; }
        .direction.selected { font-weight: 700; }
        .direction.selected img { border: 2px solid #8a1b63; }
        .spec td { padding: 5px 7px; border: 1px solid #d7dce2; }
        .spec td:first-child { width: 32%; color: #5d6875; font-weight: 700; }
        .disclaimer { padding: 8px 10px; background: #f5f7fa; border-left: 3px solid #8a1b63; }
        .disclaimer li { margin: 0 0 4px; }
        .signoff { margin-top: 16px; border-top: 2px solid #111; padding-top: 10px; }
        .footer { margin-top: 14px; color: #7b8490; font-size: 8px; }
    </style>
</head>
<body>
@php
    $detailMap = collect($proof['details'])->pluck('value', 'label');
    $specMap = collect($proof['specifications'])->pluck('value', 'label');
    $printing = $specMap->get('Printing / colors');
    $finish = $specMap->get('Finish');
    $material = $specMap->get('Material');
    $proofNumber = $proof['version'] ?: ((int) $data->revision_count + 1);
    $hasCmyk = $printing && Illuminate\Support\Str::contains(strtoupper((string) $printing), 'CMYK');
@endphp

    <table class="masthead">
        <tr>
            <td width="48%" style="vertical-align: bottom;">
                @if(is_file($logoPath))
                    <img class="brand-logo" src="{{ $logoPath }}" alt="Print247">
                @endif
                <div class="brand-title">ARTWORK PROOF</div>
                <div class="brand-sub">Custom Packaging &amp; Labels</div>
                <div class="brand-note">Secure customer proofing portal</div>
            </td>
            <td width="52%" style="vertical-align: bottom;">
                <table>
                    <tr>
                        @if($printing)
                            <td class="key-box">
                                <strong>PRINTING</strong>
                                <span>
                                    @if($hasCmyk)
                                        <span class="ink" style="background:#00a8dd;"></span>
                                        <span class="ink" style="background:#e6007e;"></span>
                                        <span class="ink" style="background:#f4df00;"></span>
                                        <span class="ink" style="background:#252326;"></span>
                                    @endif
                                    {{ $printing }}
                                </span>
                            </td>
                        @endif
                        @if($finish || $material)
                            <td class="key-box" width="52%">
                                <strong>PRODUCTION</strong>
                                @if($finish)<span>{{ $finish }}</span>@endif
                                @if($material)<span>{{ $material }}</span>@endif
                            </td>
                        @endif
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td width="38%">
                @if($detailMap->get('Prepared'))<div><span class="meta-label">Date:</span> {{ $detailMap->get('Prepared') }}</div>@endif
                @if($data->name)<div><span class="meta-label">Project:</span> {{ $data->name }}</div>@endif
                @if($detailMap->get('Designer'))<div><span class="meta-label">Designer:</span> {{ $detailMap->get('Designer') }}</div>@endif
                @if($proof['order_reference'])<div><span class="meta-label">Order:</span> {{ $proof['order_reference'] }}</div>@endif
            </td>
            <td width="38%">
                @if($specMap->get('Product / style'))<div><span class="meta-label">Proof Type:</span> {{ $specMap->get('Product / style') }}</div>@endif
                @if($detailMap->get('Dieline'))<div><span class="meta-label">Die Cut #:</span> {{ $detailMap->get('Dieline') }}</div>@endif
                @if($specMap->get('Size'))<div><span class="meta-label">Finished Size:</span> {{ $specMap->get('Size') }}</div>@endif
                @if($specMap->get('Quantity'))<div><span class="meta-label">Quantity:</span> {{ $specMap->get('Quantity') }}</div>@endif
            </td>
            <td width="24%" style="text-align: right;">
                <div class="proof-number">
                    <small>Awaiting Approval</small>
                    <strong>Proof #{{ $proofNumber }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <div class="artboard">
        <div class="artboard-caption">
            <span>Artwork Preview</span>
            <strong>{{ $proof['artwork_filename'] ?: $data->name }}</strong>
            <span>Current proof{{ $proof['version_label'] ? ' - ' . $proof['version_label'] : '' }}</span>
        </div>
        @forelse($artworkPages as $page)
            <div class="artwork-page">
                <img src="{{ $page }}" alt="Artwork page {{ $loop->iteration }}">
            </div>
        @empty
            <div class="artwork-missing">
                High-resolution artwork is included with this proof. Review the production specifications below before signing.
            </div>
        @endforelse
    </div>

    @if($finish || $selectedDirection)
        <table class="section">
            <tr>
                @if($finish)
                    <td class="production-box" width="{{ $selectedDirection ? '28%' : '100%' }}">
                        <h2>LAMINATION / COATING</h2>
                        <div>{{ $finish }}</div>
                    </td>
                @endif
                @if($selectedDirection)
                    <td class="production-box">
                        <h2>ROLLING DIRECTION</h2>
                        @foreach($directionOptions as $direction)
                            <div class="direction {{ $direction['selected'] ? 'selected' : '' }}">
                                @if(!empty($direction['image']))
                                    <img src="{{ $direction['image'] }}" alt="{{ $direction['label'] }}">
                                @endif
                                <div>{{ $direction['label'] }}@if($direction['tag']) ({{ $direction['tag'] }})@endif</div>
                            </div>
                        @endforeach
                        <div>Selected: <strong>{{ $selectedDirection }}</strong></div>
                    </td>
                @endif
            </tr>
        </table>
    @endif

    @if(count($proof['specifications']))
        <div class="section">
            <h2>PRODUCTION SPECIFICATIONS</h2>
            <table class="spec">
                @foreach($proof['specifications'] as $specification)
                    <tr>
                        <td>{{ $specification['label'] }}</td>
                        <td>{{ $specification['value'] }}</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @endif

    <div class="section">
        <h2>DISCLAIMER:</h2>
        <div class="disclaimer">
            <ul>
                <li>Review materials, dimensions, shapes, colors, fonts, spelling, artwork position, and production information before responding.</li>
                <li>On-screen colors are visual references only and may vary with material, print process, coatings, and monitor calibration.</li>
                <li>Approval authorizes Print247 to proceed using this proof. Later changes may affect production timing and cost.</li>
                <li>Use Request Changes for corrections. Describe every required change as specifically as possible.</li>
            </ul>
        </div>
    </div>

    <div class="section signoff">
        <h2>CUSTOMER AUTHORIZATION</h2>
        <p>The signer confirms that the full artwork and production specifications shown in this V3 proof were reviewed, and authorizes Print247 to proceed using this exact revision.</p>
        <p>The signer also understands that screen colors may differ from the printed product.</p>
        @if($proof['order_reference'])<p><strong>Order:</strong> {{ $proof['order_reference'] }}</p>@endif
        <p><strong>Proof:</strong> #{{ $proofNumber }}{{ $proof['version_label'] ? ', ' . $proof['version_label'] : '' }}</p>
    </div>

    <div class="footer">
        Print247 Artwork Proof V3
        @if($proof['order_reference']) · Document Ref: {{ $proof['order_reference'] }}@endif
        · Proof #{{ $proofNumber }}
    </div>
</body>
</html>
