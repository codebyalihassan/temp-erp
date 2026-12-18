<!DOCTYPE html>
<html lang="en">

<head>
    @php
        $orignal_total_qty = 0;
        $company_id = @$data->customer->company_id ?? 1;
        $company = \App\Models\BusinessCompany::find($company_id);
        $logoImagePath = Storage::disk('public')->url($company->logo);
    @endphp
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($company->domain) }}</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    {{--    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script> --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

    <style>
        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 3px 1px 1px 3px;
            /*padding: .375rem .75rem;*/
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            /*border-bottom: 0px;*/
            /*border-radius: .25rem;*/
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control body {
            font-family: Arial, sans-serif;
        }

        table {
            width: 90%;
            margin: auto;
        }

        h2 {
            font-weight: 700;
            margin: 0;
        }

        h4 {
            margin: 0;
        }

        h5 {
            margin: 0;
        }

        h6 {
            margin: 0;
        }

        hr {
            border: none;
            border-top: 1px solid #000;
        }

        td {
            /* width: 10%; */
        }

        img {
            width: 100%;
            max-width: 150px;
        }

        select,
        input[type="text"] {
            width: 100%;
            height: 20px;

            margin-top: 10px;
            outline: none;
            border: 1px solid #ccc;
            gap: "30px"
                padding: 5px;
            border-radius: 5px;
        }


        .flex-container {
            display: flex;
            gap: 20px;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            align-items: center;
        }

        .flex-container p {
            margin: 0;
        }

        .flex-container>div {
            display: flex;
            align-items: center;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            gap: 4px;
        }

        .checkbox-label p {
            margin: 0;
        }

        .checkbox-label input[type="checkbox"] {
            margin-top: 2px;
        }

        .section-heading {
            text-align: center;
            color: white;
            padding: 10px;
        }

        .section-heading h4 {
            margin: 0;
        }

        .section-heading-black {
            background-color: black;
            border-radius: 20px;
        }

        .section-heading-black h4 {
            color: white;
        }

        .bg-gray {
            background-color: rgb(218, 218, 218);
        }

        .flex-container {
            display: flex;
            gap: 20px;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            align-items: center;
        }

        .flex-container p {
            margin: 0;
        }

        .flex-container>div {
            display: flex;
            align-items: center;
            width: 300px;
            justify-content: space-between;
            margin-top: 10px;
            gap: 20px;
        }

        .checkbox-label {
            display: flex;
            gap: 4px;
        }

        .checkbox-label p {
            margin: 0;
        }

        .checkbox-label input[type="checkbox"] {
            margin-top: 2px;
        }

        .input-group {
            display: flex;
            gap: 20px;
        }

        span.bg-gray {
            display: inline-block;
            padding: 2px 5px;
            /*width: 120px;*/
            text-align: center;
            border-radius: 10px;
        }

        /* SKU / qty block: real table cells (not inputs) — PDF engines render inputs poorly */
        table.pdf-sku-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 4px 0 8px;
            font-size: 11px;
            line-height: 1.35;
        }

        table.pdf-sku-table th,
        table.pdf-sku-table td {
            border: 1px solid #bdbdbd;
            padding: 6px 8px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.pdf-sku-table thead th {
            background: #eceff1;
            color: #263238;
            font-weight: 600;
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        table.pdf-sku-table thead th.pdf-sku-num {
            text-align: right;
        }

        table.pdf-sku-table .pdf-sku-id {
            width: 12%;
            text-align: left;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        table.pdf-sku-table thead th.pdf-sku-id {
            text-align: left;
        }

        table.pdf-sku-table .pdf-sku-desc {
            width: 52%;
        }

        table.pdf-sku-table .pdf-sku-num {
            width: 18%;
            text-align: right;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        table.pdf-sku-table tbody tr.pdf-sku-total td {
            font-weight: 700;
            background: #f5f5f5;
            border-top: 2px solid #9e9e9e;
        }

        table.pdf-sku-table tbody tr:not(.pdf-sku-total) td.pdf-sku-id,
        table.pdf-sku-table tbody tr:not(.pdf-sku-total) td.pdf-sku-num {
            vertical-align: middle;
        }

        /* One <tr> per order_sku_id: stacked lines, each tinted with that placed object’s plan_color */
        table.pdf-sku-table tbody tr.pdf-sku-group-row td.pdf-sku-stacked {
            vertical-align: top;
            white-space: normal;
        }

        table.pdf-sku-table tbody tr.pdf-sku-group-row td.pdf-sku-desc-group {
            vertical-align: middle;
        }

        table.pdf-sku-table .pdf-sku-plan-line {
            display: block;
            padding: 4px 6px;
            margin: 0 0 4px;
            border-radius: 2px;
            line-height: 1.4;
            box-sizing: border-box;
        }

        table.pdf-sku-table .pdf-sku-plan-line:last-child {
            margin-bottom: 0;
        }

        table.pdf-sku-table tbody tr.pdf-sku-group-row td.pdf-sku-num .pdf-sku-plan-line {
            text-align: right;
        }

        /* Press / Size / Copies / Wastage — table cells, not inputs (avoids fixed 20px height clipping) */
        table.pdf-meta-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 4px 0 6px;
            font-size: 11px;
            line-height: 1.4;
        }

        table.pdf-meta-table th,
        table.pdf-meta-table td {
            border: 1px solid #bdbdbd;
            padding: 6px 8px;
            vertical-align: top;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        table.pdf-meta-table thead th {
            background: #eceff1;
            color: #263238;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: left;
        }

        table.pdf-meta-table .pdf-meta-col-press {
            width: 24%;
        }

        table.pdf-meta-table .pdf-meta-col-size {
            width: 18%;
        }

        table.pdf-meta-table .pdf-meta-col-ups {
            width: 12%;
            text-align: center;
        }

        table.pdf-meta-table thead th.pdf-meta-col-ups {
            text-align: center;
        }

        table.pdf-meta-table .pdf-meta-col-copies {
            width: 12%;
            text-align: center;
        }

        table.pdf-meta-table thead th.pdf-meta-col-copies {
            text-align: center;
        }

        table.pdf-meta-table .pdf-meta-col-wastage {
            width: 17%;
        }

        table.pdf-meta-table tbody td {
            min-height: 1.2em;
        }

        /* Project summary row (under Processing Detail) */
        table.pdf-project-summary-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            margin: 2px 0 4px;
            font-size: 11px;
            line-height: 1.35;
        }

        table.pdf-project-summary-table th,
        table.pdf-project-summary-table td {
            border: 1px solid #bdbdbd;
            padding: 6px 8px;
            vertical-align: middle;
            word-wrap: break-word;
        }

        table.pdf-project-summary-table thead th {
            background: #eceff1;
            color: #263238;
            font-weight: 600;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            text-align: left;
        }

        table.pdf-project-summary-table .pps-num {
            text-align: right;
            font-variant-numeric: tabular-nums;
            width: 14%;
        }

        table.pdf-project-summary-table thead th.pps-num {
            text-align: right;
        }

        table.pdf-project-summary-table .pps-name {
            width: 34%;
        }

        /* Layout preview image — framed to match SKU / meta tables */
        .pdf-layout-preview {
            margin-top: 12px;
            border: 1px solid #b0bec5;
            border-radius: 10px;
            overflow: hidden;
            background: #eceff1;
        }

        .pdf-layout-preview-caption {
            padding: 8px 12px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: #263238;
            background: linear-gradient(180deg, #eceff1 0%, #dfe4e8 100%);
            border-bottom: 1px solid #b0bec5;
        }

        .pdf-layout-preview-inner {
            padding: 14px 16px 16px;
            text-align: center;
            background: #fff;
        }

        .pdf-layout-preview-img {
            width: 100%;
            max-width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            background: #fafafa;
        }
    </style>
</head>

<body>


    @php
        $current_order_detail = $invoice->estimate_detail->where('id', $pdf->detail_id)->first();
        $plan_name = $current_order_detail->plan_name;
        $isGang = strpos($plan_name, 'gang') !== false;
        $invoicePlan = \App\InvoicePlan::where('plan_method', $current_order_detail->plan_name)
            ->where('tier', $current_order_detail->selectedtier)
            ->where('invoice_id', $invoice->id)
            ->first();
        $layouts = $invoicePlan ? $invoicePlan->layouts : collect([]);

    @endphp


    <table>


        {{-- @dd($data); --}}
        <!-- FIRST HEADING -->
        <tr style="margin-top: -30px">
            <td colspan="4">
                <h2>Order Form</h2>
                <h5>Order #{{ @$data->order_ref }}</h5>
            </td>
            <td>
                <img style="height:50px;margin-left: 11px" src="{{ $logoImagePath }}" alt="scan Image">
            </td>
        </tr>
        <tr>
            <td colspan="5">
                <hr>
            </td>
        </tr>


        <!-- FIRST SELECT OPTION SECTIONS -->
        <tr>
            <!-- COMPANY NAME -->

            <!-- SALE REPRESENTATIVE -->
            <td colspan="1">
                <h6>Date</h6>
                <input
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;padding-right: 20px"
                    type="text" value="{{ date('m-d-Y', strtotime($data->job_date)) }}">
            </td>
            <td colspan="2" style="padding-right: 20px">
                <h6>Representative</h6>
                <input type="text" value="{{ $data->sale_represent->name }}"
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    name="" id=""></input>
            </td>

            <!-- DATE -->

            <td colspan="2" style="padding-right: 20px">
                <h6>Company Name</h6>
                <input type="text" value="{{ $data->customer->company_name }}"
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    name="" id=""></input>
            </td>
        </tr>
        <div style="margin-top: 8px; color: transparent">8778</div>

        @foreach ($invoice->estimate_detail as $key11 => $dt)

            @if ($dt->id == $pdf->detail_id || $isGang)
                @php
                    $order_detail = $dt->MainRfqQueryDetail;
                @endphp

                <!-- PROJECT 1 HEADING -->
                <tr class="section-heading section-heading-black">
                    <td colspan="5">
                        <h4 style="padding: 10px 0px; ">Project {{ $key11 + 1 }}</h4>
                    </td>
                </tr>
                @php
                    $filetype = \App\Models\FileType::find($order_detail->type);
                @endphp

                <!-- PROJECT 1 DATA -->
                <tr style="margin-top: 10px;padding: 10px ">
                    <!-- LEFT SECTION -->
                    @if ($order_detail->type == 1)
                        <td colspan="1">
                            <img style="width:100px" src="https://erp.print247.us/img/img/box1.jpg" alt="">
                        </td>
                        <td colspan="1">
                            <p style="font-weight: bolder">Category:</p>
                            <p>Boxes</p>
                        </td>
                    @elseif($order_detail->type == 2)
                        <td colspan="1">
                            <img style="width:100px" src="https://erp.print247.us/img/img/box2.jpg" alt="">
                        </td>
                        <td colspan="1">
                            <p style="font-weight: bolder">Category:</p>
                            <p>Myler Bag</p>
                        </td>
                    @else
                        <td colspan="1">
                            <img style="width:100px" src="{{ asset('storage/' . @$filetype->image) }}" alt="">
                        </td>
                        <td colspan="1">
                            <p style="font-weight: bolder">Category:</p>
                            <p>{{ $filetype->name }}</p>
                        </td>
                    @endif

                    @php
                        $text = $order_detail->us_orderdel_img->name;
                        $text = str_replace(' ', '%20', $text);

                        $isNfc = strpos($data->cut, 'Nfc Embedded') !== false || @$order_detail->image == 180;
                    @endphp


                    <td colspan="1" style="padding: 20px">
                        <img style="width:100px" src="{{ asset('storage/' . @$text) }}" alt="">
                    </td>
                    <td style="">
                        <p style="font-weight: bolder">Type:</p>
                        <p>
                            {{ @$order_detail->us_orderdel_img->img_name }}
                            @if ($isNfc)
                                <span style="color:blue;">(Nfc Embedded)</span>
                            @endif
                        </p>
                    </td>
                    <td>

                        <p>
                            @php
                                $dimension = json_decode(@$order_detail->us_orderdel_img->dimension_name);
                                $value = json_decode($order_detail->dimension);
                            @endphp
                            @if ($dimension)
                                @foreach (@$dimension as $keydem => $dt1)
                                    <span class="bg-gray"
                                        style=" padding: 2px 5px; width: 160px; text-align: center; border-radius: 10px;margin-bottom: 10px">{{ $dt1 }}:
                                        {{ $value[$keydem] }} Inch ({{ $value[$keydem] * 25.4 }} mm)</span>
                                @endforeach
                            @endif


                        </p>

                    </td>
                </tr>
                {{-- <tr class="section-heading section-heading-black">
                    <td colspan="5">
                        <h4 style="padding: 10px 0px; ">Processing Detail</h4>
                    </td>
                </tr> --}}
                @php
                    $enable = 1;
                    $totalQty = array_sum(json_decode($data->sku_qty, true));
                @endphp
                @include('vendor.voyager.portal_customer_order.pdfs.v2.processing')
                @if (@$data->special_requirement)
                    <tr>
                        <td colspan="5">
                            <textarea style="width: 99%;margin-top: 10px;font-size: 12px" class="form-control-bottom form-control" rows="5">{{ $data->special_requirement }}</textarea>
                        </td>
                    </tr>
                @endif
                <tr>
                    <td colspan="5" style="padding: 4px 0 10px;">
                        <table class="pdf-project-summary-table" cellpadding="0" cellspacing="0">
                            <thead>
                                <tr>
                                    <th class="pps-name">Project name</th>
                                    <th class="pps-num">No. of SKUs</th>
                                    <th class="pps-num">Total qty</th>
                                    <th class="pps-num">Est. unit weight</th>
                                    <th class="pps-num">Total weight</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td class="pps-name">{{ $order_detail->job_name }}</td>
                                    <td class="pps-num">{{ $order_detail->no_of_qty }}</td>
                                    <td class="pps-num">{{ number_format($totalQty, 0, '.', ',') }}</td>
                                    <td class="pps-num">{{ round($single_weight, 2) }} g</td>
                                    <td class="pps-num">
                                        {{ number_format(round(($totalQty * (float) (@$single_weight ?? 1)) / 1000, 0), 0, '.', ',') }}
                                        kg</td>
                                </tr>
                            </tbody>
                        </table>
                    </td>
                </tr>
            @endif
        @endforeach

        @foreach ($layouts as $key => $layout)
            @if (!$isGang && $layout->placedObjects->where('order_no', $current_order_detail->order_no)->count() == 0)
                @continue
            @endif
            <!-- PROJECT DETAIL -->
            <tr class="section-heading section-heading-black">
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Form {{ $key + 1 }}</h4>
                </td>
            </tr>



            <tr>
                <td colspan="1">
                    <div style="height: 10px;"></div>
                </td>
            </tr>

            @php
                $cutSheetParts = array_values(
                    array_filter(
                        preg_split('/\s+/', trim((string) ($layout->CutSheetSize ?? '')), -1, PREG_SPLIT_NO_EMPTY),
                    ),
                );
                $cutSheetLinesHtml = implode(
                    '<br>',
                    array_map(function ($item) {
                        return e($item) . 'mm';
                    }, $cutSheetParts),
                );
            @endphp
            <!-- Press / Size / No. of Ups / Copies / Wastage: nested table (inputs had height:20px and clipped wrapped size) -->
            <tr>
                <td colspan="5" style="padding: 2px 0;">
                    <table class="pdf-meta-table" cellpadding="0" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="pdf-meta-col-press">Press</th>
                                <th class="pdf-meta-col-size">Size</th>
                                <th class="pdf-meta-col-ups">No. of Ups</th>
                                <th class="pdf-meta-col-copies">Copies</th>
                                <th class="pdf-meta-col-wastage">Wastage</th>
                                <th class="pdf-meta-col-wastage">Wastage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="pdf-meta-col-press">{{ @$invoicePlan->xml_machine->name }}</td>
                                <td class="pdf-meta-col-size">{!! $cutSheetLinesHtml ?: '&nbsp;' !!}</td>
                                <td class="pdf-meta-col-ups">{{ $layout->TotalStationsCount }}</td>
                                <td class="pdf-meta-col-copies">{{ $layout->Copies - $layout->WastageCopies }}</td>
                                <td class="pdf-meta-col-wastage"></td>
                                <td class="pdf-meta-col-wastage"></td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>



            <tr>
                <td colspan="1">
                    <div style="height: 10px;"></div>
                </td>
            </tr>
            <!-- SKU / qty: nested table (avoids input styling in PDF) -->
            <tr>
                <td colspan="5" style="padding: 2px 0 8px;">
                    <table class="pdf-sku-table" cellpadding="0" cellspacing="0">
                        <thead>
                            <tr>
                                <th class="pdf-sku-id">ID</th>
                                <th class="pdf-sku-desc">Sku Name</th>
                                <th class="pdf-sku-num">Required Qty</th>
                                <th class="pdf-sku-num">Output Qty</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php                            
                            $placedObjectGroups = $layout->placedObjects->groupBy('order_sku_id');
                            $orderSkuNames = \App\OrderSkuName::whereIn('id', $placedObjectGroups->keys())->pluck('name','id')->toArray();
                            @endphp
                            @foreach ($placedObjectGroups as $orderSkuId => $placedObjects)
                                @php
                                    $planLines = $placedObjects->map(function ($po) {
                                        $c = $po->plan_color ?? null;

                                        return [
                                            // 'bg' => is_string($c) && $c !== '' ? $c : '#ffffff',
                                            'bg' => '#ffffff',
                                            'po' => $po,
                                        ];
                                    });
                                @endphp
                                <tr class="pdf-sku-group-row">
                                    <td class="pdf-sku-id pdf-sku-stacked">
                                        @foreach ($planLines as $line)
                                            <span class="pdf-sku-plan-line"
                                                style="background-color: {{ e($line['bg']) }};">{{ $line['po']->ComponentName }}</span>
                                        @endforeach
                                    </td>
                                    <td class="pdf-sku-desc pdf-sku-desc-group">{{ @$orderSkuNames[$orderSkuId] ?? '' }}</td>
                                    <td class="pdf-sku-num pdf-sku-stacked">
                                        @foreach ($planLines as $line)
                                            <span class="pdf-sku-plan-line"
                                                style="background-color: {{ e($line['bg']) }};">{{ $line['po']->RequiredCopies }}</span>
                                        @endforeach
                                    </td>
                                    <td class="pdf-sku-num pdf-sku-stacked">
                                        @foreach ($planLines as $line)
                                            <span class="pdf-sku-plan-line"
                                                style="background-color: {{ e($line['bg']) }};">{{ $line['po']->ProducedCopies }}</span>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                            <tr class="pdf-sku-total">
                                <td class="pdf-sku-id">&nbsp;</td>
                                <td class="pdf-sku-desc">Total</td>
                                <td class="pdf-sku-num">{{ @$layout->placedObjects->sum('RequiredCopies') }}</td>
                                <td class="pdf-sku-num">{{ @$layout->placedObjects->sum('ProducedCopies') }}</td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>


            <tr>
                <td colspan="5" style="padding-top: 4px;">
                    <div class="pdf-layout-preview">
                        <div class="pdf-layout-preview-caption">Layout preview — Form {{ $key + 1 }}</div>
                        <div class="pdf-layout-preview-inner">
                            <img class="pdf-layout-preview-img" src="{{ $layout->image }}"
                                alt="Layout preview for form {{ $key + 1 }}">
                        </div>
                    </div>
                </td>
            </tr>
        @endforeach
    </table>

</body>

</html>
<script>
    $(document).ready(function() {


        var checkboxes = document.querySelectorAll('input[type="checkbox"]');

        checkboxes.forEach(function(checkbox) {
            if (checkbox.checked) {
                console.log('ok');

                var label = checkbox.closest('label');
                if (label) {
                    label.classList.add('selected-checkbox');
                }
            } else {
                var label = checkbox.closest('label');
                var wrapper = checkbox.closest('div');
                if (wrapper && wrapper.querySelector('input[type="checkbox"]:checked')) {
                    if (label) {
                        label.remove();
                    }
                } else if (wrapper) {
                    wrapper.remove();
                }
                $('.processing_heading').remove()
                console.log('hide');

            }
        });


    });
    $(document).on('keyup', '.no_of_sku', function() {
        $(this).closest('tr').find('.countsku').remove();
        var number = $(this).val();
        var text = $('#sku').html();
        var x = 1;
        while (x < number) {
            $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td>' + text + '</td></tr>');
            x = x + 1;
        }
        var text = $(this).closest('tr').find('.project_name').val();
        $(this).closest('tr').find('.sku_name').val(text);


    });
</script>
{{-- @dd('as') --}}
