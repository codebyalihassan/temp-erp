<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <title>{{ $order_taking->order_ref }} · Packaging Quote</title>
    <style>
        @page { size: letter; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0 28px 12px; background: #d9e1e6; color: #1b2a41; font-family: "Inter", "Helvetica Neue", Arial, Helvetica, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        h1, h2, b, th, .qbox .qn, .tier .th, .tier .pill, .tier .est .price { font-family: 'Plus Jakarta Sans', 'Inter', 'Segoe UI', Arial, sans-serif; }
        .toolbar { position: sticky; top: 0; z-index: 9; background: #12326e; padding: 8px 16px; display: flex; align-items: center; flex-wrap: wrap; gap: 6px; margin: 0 -28px; }
        .toolbar a, .toolbar button { font-family: Arial, Helvetica, sans-serif; background: #fff; color: #12326e; border: 0; border-radius: 4px; padding: 6px 10px; font-weight: 700; margin-right: 0; cursor: pointer; text-decoration: none; font-size: 13px; }
        .toolbar .layouts { margin-left: auto; display: flex; gap: 6px; flex-wrap: wrap; }
        .toolbar .layouts a.on { background: #1f4fd8; color: #fff; }

        .page { width: 816px; max-width: 100%; min-height: 1056px; height: auto; margin: 16px auto 8px; background: #fff; position: relative; overflow: visible; display: flex; flex-direction: column; page-break-after: always; }

        /* ---------- Header ---------- */
        .qhead { display: flex; justify-content: space-between; align-items: flex-start; padding: 18px 36px 12px; flex: none; }
        .qhead .brand img { height: 40px; width: auto; display: block; margin-left: -10px; }
        .qhead h1 { margin: 6px 0 2px; font-size: 22px; line-height: 1.1; font-weight: 800; color: #1f4fd8; letter-spacing: -0.2px; }
        .qhead .tag { margin: 0; font-size: 11px; color: #5b6b82; }
        .qbox { width: 260px; background: #eaf2fd; border: 1px solid #cfdcf0; padding: 9px 12px 10px; flex: none; }
        .qbox .k { display: block; font-size: 8.5px; letter-spacing: 0.9px; color: #5b6b82; font-weight: 700; text-transform: uppercase; }
        .qbox .qn { font-size: 17px; font-weight: 800; color: #12326e; margin-top: 2px; overflow-wrap: anywhere; }
        .qbox .dates { display: flex; gap: 8px; margin-top: 7px; }
        .qbox .dates > div { flex: 1; background: #fff; border: 1px solid #cfdcf0; padding: 4px 8px 5px; }
        .qbox .dates b { display: block; font-size: 11.5px; margin-top: 1px; color: #12326e; }
        .qrule { border: 0; border-top: 2px solid #12326e; margin: 0; flex: none; }

        .qbody { flex: 1; display: flex; flex-direction: column; gap: 14px; padding: 14px 36px 8px; }

        /* ---------- Info strip ---------- */
        .info { display: grid; grid-template-columns: 1fr 1fr 1.15fr 1.45fr; border: 1px solid #cfd8e6; }
        .info > div { padding: 9px 14px 10px; border-right: 1px solid #cfd8e6; min-width: 0; }
        .info > div:last-child { border-right: 0; }
        .info .k { display: block; font-size: 9.5px; letter-spacing: 0.9px; color: #5b6b82; font-weight: 700; text-transform: uppercase; }
        .info .v { display: block; margin-top: 4px; font-size: 13px; font-weight: 700; color: #12326e; overflow-wrap: anywhere; line-height: 1.3; }

        /* ---------- Tier cards ---------- */
        .tiers { display: grid; gap: 12px; align-items: stretch; }
        .tier { border: 1px solid #cfdcf0; background: #fff; display: flex; flex-direction: column; }
        .tier .th { display: flex; justify-content: space-between; align-items: center; background: #1f4fd8; color: #fff; padding: 5px 10px; font-weight: 800; font-size: 12px; }
        .tier .pill { background: rgba(255,255,255,0.25); border-radius: 20px; padding: 2px 8px; font-size: 9px; font-weight: 700; white-space: nowrap; }
        .tier .est { background: #eaf2fd; text-align: center; padding: 7px 8px 7px; }
        .tier .est .k { display: block; font-size: 9px; letter-spacing: 0.9px; color: #5b6b82; font-weight: 700; text-transform: uppercase; }
        .tier .est .price { display: block; font-size: 24px; line-height: 1.1; font-weight: 800; color: #1f4fd8; margin-top: 2px; }
        .tier .tr { display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 4px 10px; border-top: 1px solid #e3e9f2; font-size: 11px; color: #4d5b70; }
        .tier .tr b { color: #12326e; font-weight: 800; }
        .tier .tr.gt { background: #eaf2fd; margin-top: auto; padding: 6px 10px; font-size: 11.5px; font-weight: 800; color: #12326e; }
        .tier .tr.gt b { font-size: 14px; color: #1f4fd8; }
        .tier.best .tr.gt b { color: #0a8fcf; }
        .tier.best { border: 2px solid #14a6e6; }
        .tier.best .th { background: #14a6e6; }
        .tier.best .est .price { color: #0a8fcf; }

        /* ---------- Spec sections ---------- */
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; align-items: start; }
        .col { display: flex; flex-direction: column; gap: 14px; min-width: 0; }
        .sec { border: 1px solid #cfdcf0; }
        .sec h2 { margin: 0; background: #eaf2fd; color: #1f4fd8; font-size: 10.5px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 9px 12px; }
        .sec .r { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; padding: 8px 12px; border-top: 1px solid #e3e9f2; font-size: 11.5px; line-height: 1.3; }
        .sec .r span { color: #4d5b70; flex: 0 1 auto; max-width: 62%; }
        .sec .r b { color: #12326e; font-weight: 800; text-align: right; flex: 1 1 auto; overflow-wrap: anywhere; }
        .sec .r:nth-child(2) { border-top: 0; }
        .tc { border: 1px solid #cfdcf0; padding: 0 0 10px; }
        .tc h2 { margin: 0; background: #fff; color: #12326e; font-size: 10.5px; font-weight: 800; letter-spacing: 0.9px; text-transform: uppercase; padding: 10px 12px 6px; }
        .tc.wide h2 { background: #eaf2fd; color: #1f4fd8; padding: 9px 12px; margin-bottom: 4px; }
        .tc ol { margin: 0; padding: 0 14px 0 30px; font-size: 10.5px; line-height: 1.5; color: #3c4a60; }
        .tc ol li { margin: 0 0 3px; }

        .accept { border-top: 2px solid #1f4fd8; padding-top: 10px; margin-top: auto; font-size: 11px; line-height: 1.5; color: #3c4a60; }
        .accept a { color: #1f4fd8; font-weight: 700; text-decoration: none; }
        .foot { margin: auto 36px 14px; border-top: 1px solid #d5dee3; padding-top: 8px; display: flex; justify-content: space-between; gap: 16px; font-size: 11px; color: #5b6b82; flex: none; }
        .foot span:first-child { flex: 1; line-height: 1.35; }
        .foot b { color: #1f4fd8; }

        /* ---------- Terms page ---------- */
        .page.terms { height: 1056px; max-height: 1056px; overflow: hidden; page-break-inside: avoid; }
        .page.terms .qhead { padding-bottom: 14px; }
        .page.terms .qhead h1 { margin-top: 0; font-size: 24px; }
        .page.terms .qbody { gap: 8px; padding: 14px 36px 6px; }
        .page.terms h2.tt { margin: 0 0 2px; font-size: 11px; letter-spacing: 0.9px; text-transform: uppercase; color: #1f4fd8; font-weight: 800; }
        .page.terms .terms-list { display: flex; flex-direction: column; gap: 7px; }
        .page.terms .term { display: flex; gap: 8px; margin: 0; font-size: 13px; line-height: 1.32; color: #2b3a52; }
        .page.terms .term b { display: block; font-size: 14px; margin-bottom: 1px; color: #12326e; }
        .page.terms .term a { color: #1f4fd8; font-weight: 700; }
        .page.terms .num { color: #1f4fd8; font-weight: 800; font-size: 15px; width: 30px; flex: none; }
        .page.terms .foot { margin-bottom: 10px; }

        @if(!empty($forPdf))
        html, body { background: #fff; padding: 0; }
        .page { margin: 0 auto; page-break-after: always; break-after: page; }
        .page:last-child { page-break-after: auto; }
        @endif
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff; padding: 0; }
            .toolbar { display: none; }
            .page { margin: 0; box-shadow: none; }
            .page.terms { height: 1056px; max-height: 1056px; overflow: hidden; }
        }
    </style>
</head>
<body>
@php
    // All quote content is prepared by App\Services\Quotes\Quote2Builder (see UsQueryToQuotationController@showQuote2).
    $layout = $quote['activeLayout'];
    $mylarPick = $quote['activeVariant'];
    $shipPick = $quote['activeShip'];
    $quoteUrl = url('admin/us-customer-order-latests/'.$order_taking->id.'/quote2');
@endphp
@if(empty($forPdf))
<div class="toolbar">
    <a href="/admin/us-customer-order-latests">Back</a>
    <button type="button" onclick="window.print()">Print</button>
    <button type="button" id="downloadBtn" onclick="downloadQuotePdf()">Download PDF</button>
    <div class="layouts">
        <a href="{{ $quoteUrl }}/mylar?variant=film&ship=dap" class="{{ $layout === 'mylar' && $mylarPick === 'film' && $shipPick !== 'separate' ? 'on' : '' }}">Film Roll DAP</a>
        <a href="{{ $quoteUrl }}/mylar?variant=film&ship=separate" class="{{ $layout === 'mylar' && $mylarPick === 'film' && $shipPick === 'separate' ? 'on' : '' }}">Separate Shipment</a>
        <a href="{{ $quoteUrl }}/mylar?variant=standup" class="{{ $layout === 'mylar' && $mylarPick === 'standup' ? 'on' : '' }}">Stand Up</a>
        @foreach(['folding' => 'Folding', 'rigid' => 'Rigid', 'label' => 'Label'] as $layoutKey => $layoutLabel)
            <a href="{{ $quoteUrl }}/{{ $layoutKey }}{{ $shipPick === 'separate' ? '?ship=separate' : '' }}" class="{{ $layout === $layoutKey ? 'on' : '' }}">{{ $layoutLabel }}</a>
        @endforeach
        @if($layout !== 'mylar')
            <a href="{{ $quoteUrl }}/{{ $layout }}{{ $shipPick === 'separate' ? '' : '?ship=separate' }}" class="{{ $shipPick === 'separate' ? 'on' : '' }}">Separate Shipment</a>
        @endif
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
    async function downloadQuotePdf() {
        var btn = document.getElementById('downloadBtn');
        var original = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Downloading...';

        try {
            var quotes = Array.from(document.querySelectorAll('.page'));
            if (!quotes.length) {
                throw new Error('Quote content was not found.');
            }

            var jsPDF = window.jspdf.jsPDF;
            var pdf = new jsPDF('p', 'pt', [816, 1056]);

            for (var index = 0; index < quotes.length; index++) {
                var quote = quotes[index];
                var sourceWidth = Math.max(quote.scrollWidth, quote.offsetWidth);
                var sourceHeight = Math.max(quote.scrollHeight, quote.offsetHeight);
                var canvas = await html2canvas(quote, {
                    scale: 2,
                    useCORS: true,
                    logging: false,
                    backgroundColor: '#ffffff',
                    width: sourceWidth,
                    height: sourceHeight,
                    windowWidth: sourceWidth,
                    scrollX: -window.scrollX,
                    scrollY: -window.scrollY
                });

                if (index > 0) {
                    pdf.addPage([816, 1056], 'p');
                }
                var fit = Math.min(816 / canvas.width, 1056 / canvas.height);
                var imageWidth = canvas.width * fit;
                var imageHeight = canvas.height * fit;
                pdf.addImage(
                    canvas.toDataURL('image/jpeg', 0.98),
                    'JPEG',
                    (816 - imageWidth) / 2,
                    (1056 - imageHeight) / 2,
                    imageWidth,
                    imageHeight
                );
            }

            pdf.save(@json(($order_taking->order_ref ?: 'Quote') . '.pdf'));
        } catch (error) {
            console.error('Quote PDF download failed:', error);
            alert('PDF download failed. Please try again.');
        } finally {
            btn.disabled = false;
            btn.textContent = original;
        }
    }
</script>
@endif
@php
    $customer = $order_taking->customer;
    $company = optional($customer)->company;
    $companyLogo = asset('images/print247_quote_logo.png');
    $companyName = $company->name ?? $company->domain ?? 'Print247.us';
    $issuedText = $quote['issuedText'];
    $validText = $quote['validText'];
    $pageTotal = $quote['pageTotal'];
    $dash = function ($v) { $v = trim((string) $v); return $v === '' ? '—' : $v; };
@endphp

@foreach($quote['pages'] as $page)
@php
    $tiers = $page['tiers'];
@endphp
<section class="page quote">
    <div class="qhead">
        <div>
            <div class="brand"><img src="{{ $companyLogo }}" alt="{{ $companyName }}"></div>
            <h1>Packaging Quotation</h1>
            <p class="tag">{{ $page['subtitle'] }}</p>
        </div>
        <div class="qbox">
            <span class="k">Quote number</span>
            <div class="qn">{{ $order_taking->order_ref }}</div>
            <div class="dates">
                <div><span class="k">Issued</span><b>{{ $issuedText }}</b></div>
                <div><span class="k">Valid through</span><b>{{ $validText }}</b></div>
            </div>
        </div>
    </div>
    <hr class="qrule">
    <div class="qbody">
        <div class="info">
            <div><span class="k">Customer / Company</span><span class="v">{{ $dash(@$customer->company_name) }}</span></div>
            <div><span class="k">Representative</span><span class="v">{{ $dash(optional($order_taking->sale_represent)->name) }}</span></div>
            <div><span class="k">{{ $page['timeLabel'] }}</span><span class="v">{{ $dash($page['time']) }}</span></div>
            <div><span class="k">Shipping</span><span class="v">{{ $dash($page['shipping']) }}</span></div>
        </div>

        <div class="tiers" style="grid-template-columns: repeat({{ max(1, count($tiers)) }}, minmax(0, 1fr));">
            @foreach($tiers as $tier)
            <div class="tier{{ $tier['best'] ? ' best' : '' }}">
                <div class="th">
                    <span>Tier {{ $tier['no'] }}</span>
                    <span class="pill">{{ $tier['pill'] }}</span>
                </div>
                <div class="est"><span class="k">Unit price</span><span class="price">{{ $tier['unit'] }}</span></div>
                <div class="tr"><span>Quantity</span><b>{{ $tier['qty'] }}</b></div>
                <div class="tr"><span>Price</span><b>{{ $tier['total'] }}</b></div>
                @if($page['separateShipment'])
                <div class="tr"><span>By Air 30% · 5 - 7 days</span><b>{{ $tier['air'] }}</b></div>
                <div class="tr"><span>By Sea 70% · 6 - 8 weeks</span><b>{{ $tier['sea'] }}</b></div>
                @endif
                <div class="tr gt"><span>Grand Total</span><b>{{ $tier['grand'] }}</b></div>
            </div>
            @endforeach
        </div>

        <div class="cols">
            <div class="col">
                @foreach($page['leftSections'] as $si => $section)
                <div class="sec">
                    <h2>{{ sprintf('%02d', $si + 1) }} — {{ $section[0] }}</h2>
                    @foreach($section[1] as $row)
                    <div class="r"><span>{{ $row[0] }}</span><b>{{ $dash($row[1]) }}</b></div>
                    @endforeach
                </div>
                @endforeach
            </div>
            <div class="col">
                @foreach($page['rightSections'] as $si => $section)
                <div class="sec">
                    <h2>{{ sprintf('%02d', count($page['leftSections']) + $si + 1) }} — {{ $section[0] }}</h2>
                    @foreach($section[1] as $row)
                    <div class="r"><span>{{ $row[0] }}</span><b>{{ $dash($row[1]) }}</b></div>
                    @endforeach
                </div>
                @endforeach
                <div class="tc">
                    <h2>Terms &amp; Conditions</h2>
                    <ol>
                        @foreach($page['terms'] as $termItem)
                        <li>{{ $termItem }}</li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>

    </div>
    <div class="foot"><span>By accepting this quote, issuing a purchase order, paying a deposit or authorizing production, the customer agrees to this quote and the Print247.us Terms &amp; Conditions: <a href="https://print247.us/terms-and-conditions" target="_blank" rel="noopener">https://print247.us/terms-and-conditions</a></span><span>{{ $loop->iteration }} / {{ $pageTotal }}</span></div>
</section>
@endforeach

</body>
</html>
