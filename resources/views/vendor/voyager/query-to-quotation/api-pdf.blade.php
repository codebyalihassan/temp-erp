<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Quote {{ $quote->order_ref }}</title>
    <style>
        @page { margin: 75pt 16pt 24pt 13pt; }
        body { margin: 0; color: #000; font: 10.5pt Helvetica, sans-serif; }
        .project { position: relative; }
        .new-page { page-break-before: always; }
        .brand { position: absolute; top: 0; left: 0; width: 120pt; }
        .quote-title {
            position: absolute;
            top: 443pt;
            left: 14pt;
            width: 320pt;
            font-size: 84pt;
            line-height: 1;
            letter-spacing: 2pt;
            transform-origin: 0 0;
            transform: rotate(-90deg);
        }
        .badges { position: absolute; top: 498pt; left: 19pt; width: 66pt; }
        .badges img { display: block; max-width: 66pt; max-height: 59pt; margin: 0 auto 5pt; }
        .content { margin-left: 130pt; }
        .disclaimer { margin: 0 0 6pt 3pt; }
        .disclaimer h2 { margin: 2pt 0 3pt; font-size: 13pt; }
        .disclaimer p { margin: 0; line-height: 16.5pt; text-align: justify; }
        table { width: 100%; border-collapse: collapse; }
        .details th, .details td { text-align: left; vertical-align: bottom; padding: 9pt 0 3pt; line-height: 16pt; }
        .details th { width: 88pt; font-weight: normal; }
        .details td { border-bottom: 0.6pt solid #646464; padding-left: 7pt; font-weight: bold; word-wrap: break-word; }
        .details .spaced th, .details .spaced td { padding-top: 15pt; }
        .pricing { margin: 14pt 3pt 0 8pt; width: 97.5%; table-layout: fixed; page-break-inside: avoid; }
        .pricing th, .pricing td { padding: 7pt; border: 0.6pt solid #444; font-weight: bold; text-align: center; }
        .pricing th { width: 37%; text-align: left; }
        .single-tier th { width: 72%; }
        .signoff { margin-top: 40pt; width: 100%; font-size: 9pt; page-break-inside: avoid; }
        .signoff td { vertical-align: top; }
        .signoff .signature { width: 73pt; margin-left: 109pt;}
        .signoff .date { width: 64pt; margin-left: auto; margin-right: 36pt; }
        .signoff .line { display: block; min-height: 11pt; padding-bottom: 2pt; border-bottom: 1pt solid #000; margin-bottom: 3pt;  }
        .signoff i { font-family: Brush Script MT; }
        .multiple-tiers .signoff { margin-top: 14pt; }
    </style>
</head>
<body>
@foreach ($pages as $page)
    <section class="project {{ $loop->first ? '' : 'new-page' }} {{ count($page['tiers']) > 1 ? 'multiple-tiers' : '' }}">
        @if ($logo)
            <img class="brand" src="{{ $logo }}" alt="">
        @endif
        <div class="quote-title">QUOTE</div>
        @if ($badges)
            <div class="badges">
                @foreach ($badges as $badge)
                    <img src="{{ $badge }}" alt="">
                @endforeach
            </div>
        @endif

        <div class="content">
            <div class="disclaimer">
                <h2>Disclaimer:</h2>
                <p>We want to emphasize that our estimate is comprehensive, encompassing all essential operations
                    and materials in line with industry standards. If you have any queries, please don't hesitate to
                    reach out. The estimate remains valid for 30 days from the specified date, and pricing
                    adjustments may occur after a final artwork inspection. The countdown for delivery initiation
                    starts upon design file approval and payment receipt. We value your business and eagerly
                    anticipate the opportunity to serve you in the future. Feel free to contact us for any further
                    information or clarification you may need. In addition; While we make every effort to adhere
                    to the committed timelines, delays caused by unforeseen global circumstances or third-party
                    carriers (such as UPS, FedEx, or DHL) are beyond our control.</p>
            </div>

            <table class="details">
                @foreach ([
                    'Query No:' => $quote->order_ref,
                    'Customer:' => $quote->customer?->company_name,
                    'Job Name:' => $page['job_name'],
                    "No of Sku's:" => $page['sku_count'],
                    $page['turnaround_label'] . ':' => $page['turnaround'] ? $page['turnaround'] . ' (*T&C Applies)' : null,
                    'Shipping :' => $page['shipping'],
                    'Stock:' => $page['stock'],
                    'Finished Size:' => $page['size'],
                    'Finishing:' => $page['finishes'],
                    'Extra Finishes:' => $page['extra_finishes'],
                    'Representative:' => $quote->sale_represent?->name,
                ] as $label => $value)
                    <tr class="{{ $loop->iteration >= 9 ? 'spaced' : '' }}">
                        <th scope="row">{{ $label }}</th><td>{{ $value }}</td>
                    </tr>
                @endforeach
            </table>

            @if ($page['tiers'])
                <table class="pricing {{ count($page['tiers']) === 1 ? 'single-tier' : '' }}">
                    @if (count($page['tiers']) > 1)
                        <tr>
                            <th scope="row">Tier's:</th>
                            @foreach ($page['tiers'] as $tier)
                                <td>Tier {{ $loop->iteration }}</td>
                            @endforeach
                        </tr>
                    @endif
                    @foreach (['quantity' => 'Quantities:', 'unit_cost' => 'Unit Cost :', 'total' => 'Estimate Price:'] as $key => $label)
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            @foreach ($page['tiers'] as $tier)
                                <td>{{ $tier[$key] ?? '—' }}{{ $key === 'total' && $tier[$key] !== null && (int) $quote->customer?->country_id === 3 ? ' (USD)' : '' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            @endif
        </div>

        <table class="signoff">
            <tr>
                <td><div class="date"><span class="line">{{ $quote->job_date ? \Illuminate\Support\Carbon::parse($quote->job_date)->format('m-d-Y') : '' }}</span>Date</div></td>
            </tr>
        </table>
    </section>
@endforeach
</body>
</html>
