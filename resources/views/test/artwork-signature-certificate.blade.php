@php
    $wide = !empty($widePage);
    $sig = $signatureField ?? ['x' => 18, 'y' => 999, 'width' => 190, 'height' => 105];
    $sigX = (int) $sig['x'];
    $sigY = (int) $sig['y'];
    $sigW = (int) $sig['width'];
    $sigH = (int) $sig['height'];
    $pageW = (float) ($pageWidthPt ?? 1133.86);
    $pageH = (float) ($pageHeightPt ?? 1603.94);
    $fields = $snapshot['fields'] ?? [];
    $labels = $snapshot['related_labels'] ?? [];
    $artworkFile = basename((string) parse_url($agreement->source_url, PHP_URL_PATH));
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: {{ $wide ? '0' : '42px 56px' }}; }
        body { font-family: DejaVu Sans, sans-serif; color: #18212b; font-size: 12px; line-height: 1.45; margin: 0; padding: 0; }
        h1 { margin: 0; font-size: 26px; color: #111827; }
        h2 { margin: 22px 0 8px; font-size: 13px; color: #8e165f; text-transform: uppercase; letter-spacing: .5px; }
        .page {
            position: relative;
            @if($wide)
            width: {{ $pageW }}pt;
            height: {{ $pageH }}pt;
            overflow: hidden;
            @endif
        }
        .content { @if($wide) padding: 42px 56px 220px; @endif }
        .header { border-bottom: 3px solid #8e165f; padding-bottom: 14px; }
        .header p { margin: 4px 0 0; color: #5d6875; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 7px 10px; border: 1px solid #d7dce2; vertical-align: top; }
        td:first-child { width: 28%; color: #5d6875; font-weight: bold; }
        .hash { font-family: DejaVu Sans Mono, monospace; font-size: 8px; word-break: break-all; }
        .notice { padding: 10px 12px; background: #f5f7fa; border-left: 3px solid #8e165f; }
        .footer { margin-top: 18px; color: #7b8490; font-size: 8px; }
        .sign-row { margin-top: 36px; width: 100%; }
        .sign-row td { border: 0; padding: 0 18px 0 0; vertical-align: top; width: 50%; }
        /* Must match zoho_sign.certificate_signature_field (page points from top-left). */
        .sign-area-fixed {
            position: absolute;
            /* Outer guide slightly larger than Zoho field so the signature stays inside the border. */
            left: {{ max(0, $sigX - 6) }}pt;
            top: {{ max(0, $sigY - 6) }}pt;
            width: {{ $sigW + 12 }}pt;
        }
        .sign-box {
            border: 1.5px solid #8e98a5;
            padding: 6px 8px;
            box-sizing: border-box;
            overflow: hidden;
        }
        .sign-area-fixed .sign-box {
            width: {{ $sigW + 12 }}pt;
            height: {{ $sigH + 12 }}pt;
        }
        .sign-box strong, .date-box strong {
            display: block;
            color: #8e165f;
            font-size: 10px;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .sign-box span, .date-box span { color: #6b7280; font-size: 11px; }
        .date-box {
            border: 1.5px solid #8e98a5;
            padding: 8px 10px;
            margin-top: 8px;
            box-sizing: border-box;
        }
        .sign-area-fixed .date-box {
            width: {{ $sigW }}pt;
            height: 36pt;
        }
        .evidence-page { page-break-before: always; }
    </style>
</head>
<body>
    <div class="page">
        <div class="content">
            <div class="header">
                <h1>Print247 Artwork Approval Certificate</h1>
                <p>This certificate binds the signer to the exact artwork and production snapshot identified below.</p>
            </div>

            <h2>Approval identity</h2>
            <table>
                <tr><td>Order</td><td>{{ $snapshot['order_reference'] ?: $snapshot['serial'] }}</td></tr>
                <tr><td>Project</td><td>{{ $fields['name'] ?? 'Not provided' }}</td></tr>
                <tr><td>Proof</td><td>#{{ $snapshot['proof_number'] ?? $agreement->proof_version }}</td></tr>
                <tr><td>Revision</td><td>V{{ $agreement->proof_version }}</td></tr>
                <tr><td>Artwork file</td><td>{{ $artworkFile ?: 'Artwork Proof.pdf' }}</td></tr>
                <tr><td>Customer</td><td>{{ $agreement->signer_name }}</td></tr>
                <tr><td>Customer email</td><td>{{ $agreement->signer_email }}</td></tr>
                <tr><td>Finished size</td><td>{{ $fields['size'] ?? $fields['dimension'] ?? 'Not provided' }}</td></tr>
                <tr><td>Quantity</td><td>{{ $fields['quantity'] ?? 'Not provided' }}</td></tr>
                <tr><td>Material</td><td>{{ $fields['stock'] ?? $labels['material'] ?? 'Not provided' }}</td></tr>
                <tr><td>Printing</td><td>{{ $fields['printing'] ?? 'Not provided' }}</td></tr>
                <tr><td>Finish</td><td>{{ $fields['finishing'] ?? 'Not provided' }}</td></tr>
                <tr><td>Artwork SHA-256</td><td class="hash">{{ $agreement->source_sha256 }}</td></tr>
                <tr><td>Specification SHA-256</td><td class="hash">{{ $agreement->snapshot_sha256 }}</td></tr>
                <tr><td>Agreement ID</td><td class="hash">{{ $agreement->public_id }}</td></tr>
            </table>

            <h2>Customer acknowledgements</h2>
            <div class="notice">
                The signer confirms that the full artwork and production specifications were reviewed and authorizes Print247 to proceed using this exact proof. The signer also understands that on-screen colors may differ from the printed product.
            </div>
            @if($wide)
                <div class="notice" style="margin-top:14px;">
                    @if(!empty($signEveryPage))
                        <strong>Signature location:</strong> Sign
                        <strong>each Final Specification page</strong> and
                        <strong>each Approval Certificate page</strong>
                        in the signature box at the bottom of the page.
                        The terms checkbox is on Final Specification page 1.
                    @else
                        <strong>Signature location:</strong> Sign
                        <strong>Final Specification page 1</strong> and
                        <strong>Approval Certificate page 1</strong>
                        in the signature box at the bottom of the page.
                    @endif
                </div>
                <div class="footer">Generated by Print247. Verification requires the matching signed package and Zoho Sign completion certificate.</div>
            @else
                <table class="sign-row">
                    <tr>
                        <td>
                            <div class="sign-box" style="min-height:78px;">
                                <strong>Customer signature</strong>
                                <span>Sign in this box</span>
                            </div>
                            <div class="date-box" style="min-height:42px;">
                                <strong>Signed date</strong>
                                <span>Applied automatically by Zoho Sign</span>
                            </div>
                        </td>
                        <td></td>
                    </tr>
                </table>
                <div class="footer">Generated by Print247. Verification requires the matching signed package and Zoho Sign completion certificate.</div>
            @endif
        </div>

        @if($wide)
            <div class="sign-area-fixed">
                <div class="sign-box">
                    <strong>Customer signature</strong>
                    <span>Sign here</span>
                </div>
                <div class="date-box">
                    <strong>Signed date</strong>
                    <span>Applied by Zoho Sign</span>
                </div>
            </div>
        @endif
    </div>

    <div class="page evidence-page">
        <div class="content">
            <div class="header">
                <h1>Production Snapshot Evidence</h1>
                <p>Agreement {{ $agreement->public_id }}</p>
            </div>
            <h2>Complete captured specification</h2>
            <table>
                @foreach(($snapshot['fields'] ?? []) as $label => $value)
                    @if($value !== null && $value !== '')
                        <tr><td>{{ ucwords(str_replace('_', ' ', $label)) }}</td><td>{{ is_scalar($value) ? $value : json_encode($value) }}</td></tr>
                    @endif
                @endforeach
            </table>
        </div>
        @if($wide && !empty($signEveryPage))
            <div class="sign-area-fixed">
                <div class="sign-box">
                    <strong>Customer signature</strong>
                    <span>Sign here</span>
                </div>
            </div>
        @endif
    </div>
</body>
</html>
