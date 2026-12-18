<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge"/>
    <title></title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <!-- html2pdf CDN link -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"
            integrity="sha512-GsLlZN/3F2ErC5ifS5QtgpiJtWd43JWSuIgh7mbzZ8zBps+dvLusV+eNQATqgA/HdeKFVgA5v3S/cIrLF7QnIg=="
            crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <style>
        body {
            font-family: Arial, sans-serif;
            /* margin: 20px; */
        }

        h1,
        h2,
        h3 {
            color: #333;
        }

        h1 {
            display: flex;
            justify-content: center;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            /* height: 90px; */
        }


        th,
        td {
            padding: 2px;
            text-align: left;
            font-size: 12px;
            font-weight: 400;
        }

        th {
            padding-left: 10px;
            /*background-color: #f2f2f2;*/
        }

        .summary {
            font-weight: bold;
        }

        .main-tables {
            display: grid;
            flex-wrap: wrap;
            grid-template-columns: 1fr 1fr;
            grid-gap: 8px;
            /* height: 150px; */
        }

        .main-table1 {
            /*width: 50%;*/
            border: 1px solid black;
            height: fit-content;
        }

        .main-table1 h4 {
            margin: 0px;
            padding: 5px 0px 5px 0px;
            padding-left: 10px;
            /* border: 1px solid black; */
            /* border-bottom: none !important; */
            border-bottom: 1px solid black;
        }

        .main-table1 th {
            border-right: 1px solid black;
        }

        .form2 table th td {
            font-weight: 600px !important;
            text-align: center;
            display: flex !important;
            justify-content: center;
            padding-left: 10px;
        }

        .form2 th {
            border-bottom: 1px solid black;
            border-right: 1px solid black;
        }

        .form2 td {
            border-right: 1px solid black;
        }

        .form2 table tr {
            font-weight: 600px !important;
            text-align: center;
        }

        .form2 table th {
            font-weight: 600px !important;
            text-align: center;
            /* display: flex !important;
   justify-content: center;
   padding-left: 10px; */
        }

        .form2 table td {
            font-weight: 600px !important;
            text-align: center;
            /* display: flex !important;
   justify-content: center;
   padding-left: 10px; */
        }

        .heading-last {
            border: 1px solid black;
            background-color: #f2f2f2;
        }

        .form2 {
            /*width: 48%;*/
            /*margin: 0;*/
        }

        @media print {
            body {
                margin: 0;
                font-size: 8px;
            }

            tr {
                padding: 0px !important;
                margin: 0px !important;
            }

            th {
                padding: 0px !important;
                margin: 0px !important;
            }

            td {
                padding: 0px !important;
                margin: 0px !important;
            }

            /* .main-tables {
                display: block;
            } */
            .main-table1 {
                page-break-inside: avoid;
            }

            .table2 {
                page-break-inside: avoid;
            }

            .form2 {
                width: 100%;
                margin: 0;
            }

            table,
            th,
            td {
                border: 1px solid #000;
            }

            th,
            td {
                padding: 5px;
            }

            img {
                width: 100%;
                height: auto;
            }
        }

        .top-line p {
            margin: 0 !important;
        }

        .main-table2 {
            border: 1px solid black;
            border-top: none;
        }

        .main-table2 h4 {
            margin: 0px;
            padding: 5px 10px;
            border-bottom: 1px solid black;
            /* border-left: 1px solid black; */
            /* border-right: 1px solid black; */
        }

        .main-table2 th {
            border-right: 1px solid black;
        }

        .table2 {
            margin-top: 30px;
        }

        .page-break {
            page-break-after: always;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid #ddd;
            padding: 8px;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        tr:nth-child(odd) {
            background-color: #ffffff;
        }

        tr:hover {
            background-color: #ddd;
        }

    </style>
</head>

<body>
@php
    $roundPlanMoney = !empty($roundPlanMoney);
    $planUnit = function ($value) use ($roundPlanMoney) {
        if (!$roundPlanMoney || $value === null || $value === '' || !is_numeric($value)) {
            return $value;
        }
        return number_format(round((float) $value, 2), 2, '.', '');
    };
    $planTotal = function ($value) use ($roundPlanMoney) {
        if (!$roundPlanMoney || $value === null || $value === '' || !is_numeric($value)) {
            return $value;
        }
        return number_format(round((float) $value), 0, '.', '');
    };
@endphp
{{--<button id="download-button">Download as PDF</button>--}}
<div id="invoice">
    <div>
        <div>
            <!-- first page print -->
            @foreach($plan->layouts as $key => $layout)

                <div class=" top-line"
                     style="border-bottom: 1px solid black; display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center;">
                        {{--                <img src="data:image/png;base64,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" alt="">--}}
                        <img style="width: 100px;" src="https://print247.us/image/print247originallogo.svg" alt="">
                        {{--                <p>IMP3</p>--}}
                    </div>
                    <div>{{$layout->main_project->xml_name}}</div>
                    <div>
                        <p>{{date('F j, Y',strtotime($layout->created_at))}}</p>
                    </div>
                </div>
                <div @unless($roundPlanMoney) style="page-break-inside: avoid !important;" @endunless>
                    <div>
                        <h1>Form {{$loop->iteration}} </h1>
                        <div class="main-tables">
                            <div style="display: grid; gap: 10px; width: 100%; margin-right: 20px ">
                                <div class="main-table1">
                                    <h4>Sheet</h4>
                                    <table>
                                        <tr>
                                            <th>Material</th>
                                            <td>{{$layout->material->product_name}}</td>
                                        </tr>
                                        <tr>
                                            <th>Size</th>
                                            <td>{{implode(" ",array_map(function($item){ return $item."mm"; },explode(" ",$layout->CutSheetSize))) }}</td>
                                        </tr>
                                        <tr>
                                            <th>Copies</th>
                                            <td>{{$layout->Copies }} ({{$layout->Copies - $layout->WastageCopies }}
                                                + {{$layout->WastageCopies}})
                                            </td>
                                        </tr>
                                        {{--                                        @dd($plan->xml_machine)--}}
                                        <tr>
                                            <th>Press</th>
                                            <td>{{$plan->xml_machine->name}}</td>
                                        </tr>
                                    </table>
                                </div>
                                <div class="main-table1">
                                    <h4>Cost details</h4>
                                    <table>
                                        <tr>
                                            <th>Material Cost</th>
                                            <td class="number-format">${{$layout->material_cost }}</td>
                                        </tr>
                                        <tr>
                                            <th>Shipment Weight</th>
                                            <td class="number-format">{{$layout->weight_kg }}</td>
                                        </tr>
                                        <tr>
                                            <th>Shipment Cost</th>
                                            {{--                                @dd($layout->shipment_cost_check)--}}
                                            <td class="number-format">{{(strpos($plan->plan_method,"US") !== false) ? ($layout->total_cost * 0.1) : $layout->shipment_cost_check}}</td>
                                        </tr>
{{--                                        @dd($layout)--}}
                                        @foreach($layout->calculate_new_values as $singlevalue)
                                            @if($singlevalue['totalCost']>0)
                                                <tr>
                                                    <th>{{$singlevalue['name']}}</th>
                                                    <td class="number-format">${{$singlevalue['totalCost']}}</td>
                                                </tr>
                                            @endif
                                            @if($singlevalue['startup_cost']>0)
                                                <tr>
                                                    <th>{{$singlevalue['name']}} / Startup</th>
                                                    <td class="number-format">${{$singlevalue['startup_cost']}}</td>
                                                </tr>
                                             @endif
                                        @endforeach







{{--                                            <?php--}}
{{--                                            $finishingNames = array_column($layout->finishes, "name");--}}
{{--                                            $finishingTotalCost = array_column($layout->finishes, "totalCost");--}}
{{--                                            ?>--}}
{{--                                        @foreach($layout->finishes as $finish)--}}
{{--                                            @if(@$finish["totalCost"])--}}
{{--                                                <tr>--}}
{{--                                                    <th>{{$finish["name"]}}</th>--}}
{{--                                                    <td class="number-format">${{$finish["totalCost"] }}</td>--}}
{{--                                                </tr>--}}
{{--                                            @endif--}}
{{--                                            @if(@$finish["startup_cost"] != 0)--}}
{{--                                                <tr>--}}
{{--                                                    <td>Startup / {{$finish["name"]}}</td>--}}
{{--                                                    <td class="number-format">${{$finish["startup_cost"] }}</td>--}}
{{--                                                </tr>--}}
{{--                                            @endif--}}
{{--                                        @endforeach--}}
                                        <tr>
                                            <th>Total Cost</th>
                                            <td class="number-format">${{$planTotal($layout->total_cost)}}</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>

                            <div class=" form2">
                                <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">
                                    Form {{$key+1}}</h4>
                                <table style="border: 1px solid black;">
                                    <tr>
                                        {{--                            <th></th>--}}
                                        <th>Name</th>
                                        <th>Ups</th>
                                        <th>Required Qty</th>
                                        <th>Output Qty</th>
                                        <th>Area usage</th>
                                        <th>Unit Price</th>
                                        <th>Total Price</th>
                                    </tr>
                                    @foreach($layout->Components as $component)
                                        <tr>
                                            {{--                                <td>{{$component->ComponentName}}</td>--}}
                                            <td>{{$component->job_name}}</td>
                                            <td>{{$component->Ups}}</td>
                                            <td>{{$component->RequiredCopies }}</td>
                                            <td>{{$component->ProducedCopies }}</td>
                                            <td>{{$component->AreaUsage}} %</td>
                                            <td class="number-format">${{$planUnit($component->unit_cost) }}</td>
                                            <td class="number-format">${{$planTotal($component->total_cost) }}</td>
                                        </tr>
                                    @endforeach
                                </table>
                            </div>


                        </div>
                    </div>


                    <div style="margin-top: {{ $roundPlanMoney ? '6px' : '20px' }};">
                        <img class="plan-layout-img" style="width: auto; max-width: 100%; max-height: {{ $roundPlanMoney ? '155mm' : '48vh' }}; margin: auto; display: block;"
                             src="{{$layout->image}}" alt>
                    </div>
                </div>
                <div class="page-break"></div>
            @endforeach
        </div>
        <div class=" top-line"
             style="border-bottom: 1px solid black; display: flex; align-items: center; justify-content: space-between;">
            <div style="display: flex; align-items: center;">
                {{--                <img src="data:image/png;base64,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" alt="">--}}
                <img style="width: 100px;" src="https://print247.us/image/print247originallogo.svg" alt="">
                {{--                <p>IMP3</p>--}}
            </div>
        </div>

        {{--        <div class="page-break"></div>--}}
        <div class="table2">
            <div class="">
                <h3 style="width: {{ $roundPlanMoney ? '100%' : '50%' }}; margin: auto; text-align: center;" class="heading-last">SUMMARY</h3>
                <div style="width: {{ $roundPlanMoney ? '100%' : '50%' }}; margin: auto; ">
{{--                    @dd($plan)--}}
                    @if((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) !== 29)
                    @foreach($plan->layouts as $key => $layout)
                        <div class=" form2">
                            <div>
                                <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">
                                    Form {{$key+1}}: <span style="font-weight: 100;">{{$layout->Copies }} ({{$layout->Copies - $layout->WastageCopies }}
                                + {{$layout->WastageCopies}})</span></h4>
                            </div>

                            <table style="border: 1px solid black;">
                                <tr>
                                    {{--                            <th></th>--}}
                                    <th>Name</th>
                                    <th>Ups</th>
                                    <th>Required Qty</th>
                                    <th>Output Qty</th>
                                    <th>Area usage</th>
                                    <th>Unit Price</th>
                                    <th>Total Price</th>
                                </tr>
                                @foreach($layout->Components as $component)
                                    <tr>
                                        {{--                                <td>{{$component->ComponentName}}</td>--}}
                                        <td>{{$component->job_name}}</td>
                                        <td>{{$component->Ups}}</td>
                                        <td>{{$component->RequiredCopies }}</td>
                                        <td>{{$component->ProducedCopies }}</td>
                                        <td>{{$component->AreaUsage}} %</td>
                                        <td class="number-format">${{$planUnit($component->unit_cost) }}</td>
                                        <td class="number-format">${{$planTotal($component->total_cost) }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        </div>
                    @endforeach
                        <div class=" form2">
                            <div>
                                <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">
                                    Components</h4>
                            </div>

                            <table style="border: 1px solid black;">
                                <tr>
                                    {{--                            <th></th>--}}
                                    <th>Name</th>
                                    <th>Required Qty</th>
                                    <th>Unit Price</th>
                                    <th>Total Price</th>
                                </tr>
                                @foreach($plan->components as $component)
                                    <tr>
                                        {{--                                <td>{{$component->ComponentName}}</td>--}}
                                        <td>{{$component["job_name"]}}</td>
                                        <td>{{$component["qty"]}}</td>
                                        <td class="number-format">${{$planUnit($component["qty"] != 0 ? $component["total"] / $component["qty"] : 0) }}</td>
                                        <td class="number-format">${{$planTotal($component["total"])}}</td>
                                    </tr>
                                @endforeach
                                <tr>
                                    {{--                                <td>{{$component->ComponentName}}</td>--}}
                                    <td></td>
                                    <td></td>
                                    <td>Total</td>
                                    <td class="number-format">${{(int)array_sum(array_column($plan->components, 'total'))}}</td>
                                </tr>
                            </table>
                        </div>
                    @endif
                    <div class="main-table2">
                        <table>
                            @foreach($plan->category_tag  as $tag)
                                <tr>
                                    <th>{{$tag["id"]}} {{$tag["name"]}}</th>
                                    <td>{{$tag["count"]}}</td>
                                </tr>
                            @endforeach
                        </table>
                    </div>
                    <div class=" form2">
                        <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">
                            Cost Break Down</h4>
                        <table style="border: 1px solid black;">
                            <tr>
                                <th>Narrations</th>
                                <th>Qty</th>
                                @if((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29)
                                    <th>Unit</th>
                                @endif
                                <th>@</th>
                                <th>Total</th>
                            </tr>
                           @foreach($plan->summary as $singlesummary)
                               @if($singlesummary['total']>0)
                               <tr>
                                <th title="{{ @$singlesummary['logs'] }}">{{@$singlesummary['norration']}}</th>
                                <th class="number-format" title="{{ @$singlesummary['logs'] }}">{{@$singlesummary['qty']}}</th>
                                @if((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29)
                                    <th>{{ @$singlesummary['unit'] }}</th>
                                @endif
                                <th class="number-format">${{$planUnit(@$singlesummary['cost'])}}</th>
                                <th class="number-format">${{$planTotal(@$singlesummary['total'])}}</th>
                               </tr>
                                @endif
                           @endforeach
                            @php
                            $m29Shipment = (int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29;
                            $shipment_price=($m29Shipment || strpos($plan->plan_method,"US") !== false) ? ($plan->finaltotal * 0.1) : $plan->shipment_price;
                            @endphp

                            <tr>
                                <td></td>
                                <td></td>
                                @if((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29)
                                    <td></td>
                                @endif
                                <td>Product Cost Total</td>
                                <td class="number-format">${{(int)$plan->finaltotal}}</td>
                            </tr>

                            <tr>
                                <td>{{ $m29Shipment ? 'Shipment' : 'Shipment Weight' }}</td>
                                <td class="number-format">{{ $m29Shipment ? 10 : $plan->total_weight }}</td>
                                @if((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29)
                                    <td>%</td>
                                @endif
                                <td>Shipment Cost</td>
                                <td class="number-format">${{(int)$shipment_price}}</td>
                            </tr>


                            <tr>
                                <td></td>
                                <td></td>
                                @if((int) ($plan->xml_machine->id ?? $plan->machine_id ?? 0) === 29)
                                    <td></td>
                                @endif
                                <td>Final Total</td>
                                <td class="number-format">${{(int)((int)$plan->finaltotal+$shipment_price)}}</td>
                            </tr>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener("DOMContentLoaded", function () {
        const selectElements = document.querySelectorAll("select.plan");

        selectElements.forEach(select => {
            if (select.getAttribute("data-old_name")?.includes("US_Komori")) {
                select.style.backgroundColor = "red";
            }
        });
    });
    @if(empty($roundPlanMoney))
    for (let i = 1; i <= 4; i++) {
        if (i === 3) {
            formatNumber(`.number-format`, i)
        }
        formatNumber(`.number-format-${i}`, i)
    }
    @endif

    function formatNumber(formatClass, decimals) {
        const numberFormats = document.querySelectorAll(formatClass);
        numberFormats.forEach((number) => {
            let value = number.textContent.trim();
            const firstIndexIsDollar = value?.[0];
            let dollarSign = '';
            if (firstIndexIsDollar === '$') {
                dollarSign = '$';
                value = value.substring(1);
            }

            const numericValue = parseFloat(value);
            if (isNaN(numericValue)) {
                console.error(`Invalid number: ${value}`);
                return;
            }
            const formatted = numericValue.toFixed(decimals);
            const cleanedFormatted = formatted.replace(/\.?0+$/, '');

            number.textContent = `${dollarSign}${cleanedFormatted}`;
        });
    }

</script>
</body>

</html>
