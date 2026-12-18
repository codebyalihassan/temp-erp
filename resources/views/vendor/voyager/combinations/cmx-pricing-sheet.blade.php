@extends('voyager::master')



@section('page_title', 'Combination CMX pricing — ' . ($combination->combination_ref ?? $combination->id))



@section('page_header')


@stop



@section('content')

    <div class="page-content container-fluid">

        <style>
            @media print {
                .breadcrumb, .navbar, .side-menu, .no-print, .voyager .settings, footer { display: none !important; }
            }
        </style>

        @include('vendor.voyager.combinations.partials.plan-invoice-styles')






        @php

            $headerDate = $combination->date ? date('F j, Y', strtotime($combination->date)) : date('F j, Y');

            $cmxPdfHeaderLeft = $cmx_pdf_header_left ?? ($combination->view_order_ref ?? ($combination->combination_ref ?? ('#' . $combination->id)));

            $cmxPdfTotalPages = (int) ($cmx_pdf_total_pages ?? max(1, count($sections ?? []) + (count($sections ?? []) > 0 ? 1 : 0)));

        @endphp



        {{-- DOM mirrors plan.blade.php: #invoice > div > div (forms only), then summary top-line + .table2 as siblings --}}

        <div id="invoice">

            <div>

                <div>

                    @forelse($sections as $section)

                    <div class=" top-line"
                         style="border-bottom: 1px solid black; display: flex; align-items: center; justify-content: space-between;">
                        <div style="display: flex; align-items: center;">
                            <img style="width: 100px;" src="https://print247.us/image/print247originallogo.svg" alt="">
                        </div>
                        <div>{{ $cmxPdfHeaderLeft }}</div>
                        <div>
                            <p>{{ $headerDate }}</p>
                        </div>
                    </div>

                    <div style="page-break-inside: avoid !important;">

                        <div>

                            <h1>Form {{ $section['index'] }}</h1>

                            <div class="main-tables">

                        <div style="display: grid; gap: 10px; width: 100%; margin-right: 20px;">

                            <div class="main-table1">

                                <h4>Sheet</h4>

                                <table>

                                    <tr><th>Material</th><td>{{ $section['material_display'] ?? '—' }}</td></tr>

                                    <tr><th>Size</th><td>{{ $section['size_display_mm'] ?? '—' }}</td></tr>

                                    <tr><th>Copies</th><td>{{ $section['copies_display'] ?? '—' }}</td></tr>

                                    <tr><th>Press</th><td>{{ $section['press_display'] ?? '—' }}</td></tr>

                                </table>

                                <details class="no-print" style="margin:6px 8px;font-size:11px;">

                                    <summary>Block ids / UPS / colors</summary>

                                    <p style="margin:4px 0;">detail #{{ $section['combination_detail_id'] ?? '—' }} · query colors: {{ $section['query_color_count'] !== null ? $section['query_color_count'] : '—' }}

                                        @if(!empty($section['ups_file_link']))

                                            · <a href="{{ $section['ups_file_link'] }}" target="_blank" rel="noopener">UPS</a>

                                        @endif

                                    </p>

                                </details>


                            </div>

                            <div class="main-table1">

                                <h4>Cost details</h4>

                                <table>

                                    @if(!$section['primary_query_detail'])

                                        <tr><th colspan="4" class="text-warning">No query on first line — CMX cost unavailable.</th></tr>

                                    @elseif(count($section['block_cost_breakdown'] ?? []) > 0)

                                        <tr>

                                            <th>Narration</th>

                                            <th>Qty</th>

                                            <th>&#64;</th>

                                            <th class="number-format">Total</th>

                                        </tr>

                                        @foreach($section['block_cost_breakdown'] as $line)

                                            <tr>

                                                <td>{{ $line['label'] }}</td>

                                                <td class="number-format">{{ isset($line['qty']) ? number_format((float) $line['qty'], 2, '.', '') : '—' }}</td>

                                                <td class="number-format">@if(isset($line['unit_rate']))${{ number_format((float) $line['unit_rate'], 3) }}@else—@endif</td>

                                                <td class="number-format">${{ number_format((float) ($line['amount'] ?? 0), 3) }}</td>

                                            </tr>

                                        @endforeach

                                        <tr>

                                            <th colspan="3" class="summary" style="text-align:right;">Total Cost</th>

                                            <td class="number-format summary">${{ number_format($section['block_cmx_subtotal'] ?? 0, 3) }}</td>

                                        </tr>

                                    @else

                                        <tr><th colspan="4">CMX rates missing or press copies zero.</th></tr>

                                    @endif

                                </table>

                            </div>

                        </div>



                        <div class=" form2">

                            <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">

                                Form {{ $section['index'] }}</h4>

                            <table style="border: 1px solid black;">

                                <tr>

                                    <th>Name</th>

                                    <th>Ups</th>

                                    <th>Required Qty</th>

                                    <th>Output Qty</th>

                                    <th>Area usage</th>

                                    <th>Unit Price</th>

                                    <th>Total Price</th>

                                </tr>

                                @forelse($section['items'] ?? [] as $item)

                                    @php

                                        $rowName = trim((string) ($item['line_project_name'] ?? ''));

                                        if ($rowName === '') {

                                            $rowName = trim((string) ($item['sku_label'] ?? ''));

                                        }

                                        if ($rowName === '') {

                                            $rowName = '—';

                                        }

                                    @endphp

                                    <tr>

                                        <td style="text-align:left;padding-left:6px;">{{ $rowName }}</td>

                                        <td>{{ (int) ($section['form_ups_sum'] ?? 0) }}</td>

                                        <td>{{ (int) ($item['qty'] ?? 0) }}</td>

                                        <td>{{ (int) ($item['qty'] ?? 0) }}</td>

                                        <td>{{ number_format((float) ($item['cmx_area_percent'] ?? 0), 2) }} %</td>

                                        <td class="number-format">@if(isset($item['cmx_unit_price']) && $item['cmx_unit_price'] !== null)${{ number_format((float) $item['cmx_unit_price'], 3) }}@else—@endif</td>

                                        <td class="number-format">${{ number_format((float) ($item['cmx_allocated_total'] ?? 0), 3) }}</td>

                                    </tr>

                                @empty

                                    <tr><td colspan="7" style="text-align:center;">—</td></tr>

                                @endforelse

                                @if(count($section['items'] ?? []) > 0)

                                    <tr>

                                        <th colspan="5" class="summary" style="text-align:right;">Block total (CMX)</th>

                                        <td></td>

                                        <td class="number-format summary">${{ number_format((float) ($section['block_cmx_subtotal'] ?? 0), 3) }}</td>

                                    </tr>

                                @endif

                            </table>

                        </div>

                    </div>

                    </div>

                    <div class="no-print" style="margin-top: 20px;">

                        <div class="main-table1" style="max-width: 100%;">

                            <h4>Sheet detail</h4>

                            <table>

                                <tr>

                                    <th>Sheet width</th>

                                    <th>Sheet cut off</th>

                                    <th>Sheet used</th>

                                    <th>Sheet waste</th>

                                    <th>Total sheet</th>

                                    <th>CMX</th>

                                </tr>

                                <tr>

                                    <td>{{ $section['sheet_width'] ?? '—' }}</td>

                                    <td>{{ $section['sheet_cutoff'] ?? '—' }}</td>

                                    <td>{{ $section['sheet_used'] !== null ? number_format($section['sheet_used'], 0) : '—' }}</td>

                                    <td>{{ $section['wastage'] ?? '—' }}</td>

                                    <td>{{ $section['total_sheet'] !== null ? number_format($section['total_sheet'], 0) : '—' }}</td>

                                    <td>{{ $section['press_display'] ?? '—' }}</td>

                                </tr>

                            </table>

                        </div>
                        @if(!empty($section['ups_file_link']))
                            <div style="margin-top: 20px;">
                                <img style="width: fit-content; max-height: 48vh;margin: auto; display: flex "
                                     src="{{@$section['ups_file_link']}}" alt>
                            </div>

                        @endif

                    </div>




                    </div>

                    <div class="cmx-pdf-page-footer">-- {{ $loop->iteration }} of {{ $cmxPdfTotalPages }} --</div>

                <div class="page-break"></div>

            @empty

                <p class="text-muted">No combination detail rows.</p>

            @endforelse

                </div>

            @if(count($sections ?? []) > 0)

                <div class=" top-line"
                     style="border-bottom: 1px solid black; display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center;">
                        <img style="width: 100px;" src="https://print247.us/image/print247originallogo.svg" alt="">
                    </div>
                    <div>{{ $cmxPdfHeaderLeft }}</div>
                    <div>
                        <p>{{ $headerDate }}</p>
                    </div>
                </div>

                <div class="table2">

                    <h3 style="width: 50%; margin: auto; text-align: center;" class="heading-last">SUMMARY</h3>

                    @if(!empty($summary_press_labels))

                        <p style="width: 50%; margin: 8px auto 0; text-align: center; font-size: 12px;">Press: {{ implode(', ', $summary_press_labels) }}</p>

                    @endif

                    <div style="width: 50%; margin: auto;">

                        @foreach($sections as $sec)

                            <div class=" form2" style="margin-top: 12px;">

                                <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">

                                    Form {{ $sec['index'] }}: {{ $sec['copies_display'] ?? '—' }}</h4>

                                <table style="border: 1px solid black;">

                                    <tr>

                                        <th>Name</th>

                                        <th>Ups</th>

                                        <th>Required Qty</th>

                                        <th>Output Qty</th>

                                        <th>Area usage</th>

                                        <th>Unit Price</th>

                                        <th>Total Price</th>

                                    </tr>

                                    @forelse($sec['items'] ?? [] as $sItem)

                                        @php

                                            $sRowName = trim((string) ($sItem['line_project_name'] ?? ''));

                                            if ($sRowName === '') {

                                                $sRowName = trim((string) ($sItem['sku_label'] ?? ''));

                                            }

                                            if ($sRowName === '') {

                                                $sRowName = '—';

                                            }

                                        @endphp

                                        <tr>

                                            <td style="text-align:left;padding-left:6px;">{{ $sRowName }}</td>

                                            <td>{{ (int) ($sec['form_ups_sum'] ?? 0) }}</td>

                                            <td>{{ (int) ($sItem['qty'] ?? 0) }}</td>

                                            <td>{{ (int) ($sItem['qty'] ?? 0) }}</td>

                                            <td>{{ number_format((float) ($sItem['cmx_area_percent'] ?? 0), 2) }} %</td>

                                            <td class="number-format">@if(isset($sItem['cmx_unit_price']) && $sItem['cmx_unit_price'] !== null)${{ number_format((float) $sItem['cmx_unit_price'], 3) }}@else—@endif</td>

                                            <td class="number-format">${{ number_format((float) ($sItem['cmx_allocated_total'] ?? 0), 3) }}</td>

                                        </tr>

                                    @empty

                                        <tr><td colspan="7" style="text-align:center;">—</td></tr>

                                    @endforelse

                                    @if(count($sec['items'] ?? []) > 0)

                                        <tr>

                                            <th colspan="5" class="summary" style="text-align:right;">Block total (CMX)</th>

                                            <td></td>

                                            <td class="number-format summary">${{ number_format((float) ($sec['block_cmx_subtotal'] ?? 0), 3) }}</td>

                                        </tr>

                                    @endif

                                </table>

                            </div>

                        @endforeach

                        <div class=" form2" style="margin-top: 12px;">

                            <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">

                                Components</h4>

                            <table style="border: 1px solid black;">

                                <tr>

                                    <th>Name</th>

                                    <th>Required Qty</th>

                                    <th>Unit Price</th>

                                    <th>Total Price</th>

                                </tr>

                                @forelse($summary_components ?? [] as $comp)

                                    <tr>

                                        <td style="text-align:left;padding-left:6px;">{{ $comp['name'] }}</td>

                                        <td>{{ (int) ($comp['qty'] ?? 0) }}</td>

                                        <td class="number-format">@if(isset($comp['unit_price']) && $comp['unit_price'] !== null)${{ number_format((float) $comp['unit_price'], 3) }}@else—@endif</td>

                                        <td class="number-format">${{ number_format((float) ($comp['total'] ?? 0), 3) }}</td>

                                    </tr>

                                @empty

                                    <tr><td colspan="4" style="text-align:center;">—</td></tr>

                                @endforelse

                                @if(count($summary_components ?? []) > 0)

                                    <tr>

                                        <td></td>

                                        <td></td>

                                        <td style="font-weight:700;">Total</td>

                                        <td class="number-format" style="font-weight:700;">${{ number_format((float) ($combination_cmx_total ?? 0), 3) }}</td>

                                    </tr>

                                @endif

                            </table>

                        </div>

                        <div class=" form2" style="margin-top: 16px;">

                            <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">

                                Cost Break Down</h4>

                            <table style="border: 1px solid black;">

                                <tr>

                                    <th>Narrations</th>

                                    <th>Qty</th>

                                    <th>&#64;</th>

                                    <th class="number-format">Total</th>

                                </tr>

                                @foreach($summary_cost_breakdown ?? [] as $cbRow)

                                    <tr>

                                        <td>{{ $cbRow['label'] ?? '' }}</td>

                                        <td class="number-format">@if(isset($cbRow['qty']) && (float) $cbRow['qty'] > 0){{ number_format((float) $cbRow['qty'], 2, '.', '') }}@else—@endif</td>

                                        <td class="number-format">@if(isset($cbRow['unit_rate']) && $cbRow['unit_rate'] !== null)${{ number_format((float) $cbRow['unit_rate'], 3) }}@else—@endif</td>

                                        <td class="number-format">${{ number_format((float) ($cbRow['total'] ?? 0), 3) }}</td>

                                    </tr>

                                @endforeach

                                <tr>

                                    <th colspan="3" class="summary" style="text-align:right;">Product Cost Total</th>

                                    <td class="number-format summary">${{ number_format($combination_cmx_total ?? 0, 3) }}</td>

                                </tr>

                                <tr>

                                    <td colspan="3" style="text-align:right;font-weight:700;">Final Total</td>

                                    <td class="number-format" style="font-weight:700;">${{ number_format($combination_cmx_total ?? 0, 3) }}</td>

                                </tr>

                            </table>

                        </div>

                        <p class="cmx-note no-print" style="margin-top:12px;">

                            With <strong>Auto</strong>, blocks can use different CMX presses if query color counts differ.

                        </p>

                    </div>

                    <div class="cmx-pdf-page-footer">-- {{ $cmxPdfTotalPages }} of {{ $cmxPdfTotalPages }} --</div>

                </div>

            @endif

            </div>

        </div>

    </div>

@stop

