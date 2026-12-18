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
{{--<button id="download-button">Download as PDF</button>--}}
<div id="invoice">
    <div>
        <div>
        </div>

        @if(@$_REQUEST["dev"] == 22)
{{--            @dd($plan,$pricingData)--}}
        @endif
        @php
            $tier=$plan->tier-1;
            $summary = $pricingData[$plan->query_detail_id][$plan->machine_name->name]['summary'][$tier]; // returns first element
            $data=$pricingData[$plan->query_detail_id][$plan->machine_name->name];
        @endphp
        @foreach($plan->layouts as $key => $layout)

            <div class=" top-line"
                 style="border-bottom: 1px solid black; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center;">
                    <img style="width: 100px;" src="https://print247.us/image/print247originallogo.svg" alt="">
                </div>
                <div>{{$plan->plan_ref}}</div>
                <div>
                    <p>{{date('F j, Y',strtotime(@$layout->created_at))}}</p>
                </div>
            </div>
            <div>
                <div>
                    <h1>Form {{$key+1}}</h1>
                    <div class="main-tables">
                        <div style="display: grid; gap: 10px; width: 100%; margin-right: 20px ">
                            <div class="main-table1">
                                <h4>Roll</h4>
                                <table>
                                    <tr>
                                        <th>No of Ups</th>
                                        <td>{{$plan->total_ups_on_roll}} </td>
                                    </tr>
                                    <tr>
                                        <th>Shape</th>
                                        <td>{{$plan->details->usOrderdelImg->img_name}} </td>
                                    </tr>
                                    <tr>
                                        <th>Size</th>
                                        <td>{{$plan->width}} mm X {{$plan->lenght}} mm</td>
                                    </tr>
                                    <tr>
                                        <th>Roll Width</th>
                                        <td>{{$plan->size_used}} mm</td>
                                    </tr>
                                    <tr>
                                        <th>Press</th>
                                        <td>{{@$plan->machine_name->name}}</td>
                                    </tr>
                                    <tr>
                                        <th>Running Meter</th>
                                        <td>{{round(@$layout->running_meter)}} Meter</td>
                                    </tr>
                                    <tr>
                                        <th>Waste</th>
                                        <td>{{@$layout->waste}} Meter</td>
                                    </tr>
                                    <tr>
                                        <th>Total Running Meter</th>
                                        <td>{{@$layout->total_running_meter}}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Sqm</th>
                                        <td>{{@$layout->sqm}}</td>
                                    </tr>
                                    <tr>
                                        <th>Ups Per Click</th>
                                        <td>{{@$layout->total_ups_on_click}}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Click</th>
                                        <td>{{@$layout->click}}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Quantity</th>
                                        <td>{{$layout->impression * $plan->total_ups_on_roll}}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Impression</th>
                                        <td>{{$layout->impression}}</td>
                                    </tr>
                                </table>
                            </div>
{{--                            <div class="main-table1">--}}
{{--                                <h4>Time Consumed</h4>--}}
{{--                                <table>--}}
{{--                                    <tr>--}}
{{--                                        <th></th>--}}
{{--                                        <th>Make Ready Time (min)</th>--}}
{{--                                        <th>Production Time (min)</th>--}}
{{--                                    </tr>--}}
{{--                                    @foreach($layout->prices as $finish => $finish_prices)--}}

{{--                                        <tr>--}}
{{--                                            <th>{{$finish}}</th>--}}
{{--                                            <td>{{@$finish_prices["make_ready_time"]}}</td>--}}
{{--                                            <td>{{@$finish_prices["production_time"]}}</td>--}}
{{--                                        </tr>--}}
{{--                                    @endforeach--}}
{{--                                </table>--}}
{{--                            </div>--}}
                        </div>

                        <div class=" form2">
                            <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">
                                Skus</h4>
                            <table style="border: 1px solid black;">
                                <tr>
                                    <th>Name</th>
                                    <th>Ups</th>
                                    <th>Required Qty</th>
                                    <th>Output Qty</th>
                                </tr>
                                @foreach($layout->layout_details as $detail)
                                    {{--                                                                @dd($detail)--}}
                                    <tr>
                                        <td>{{$detail->sku_name}}</td>
                                        <td>{{@$layout->no_of_ups}}</td>
                                        <td>{{@$detail->qty}}</td>
                                        <td>{{@$layout->impression*@$layout->no_of_ups}}</td>
                                        </tr>
                                @endforeach
                            </table>
                        </div>


                    </div>
                </div>
                @php
                    $detail=$plan->details;
      //              dd($detail);
                     $dimensionsArr = [];
                    foreach ($detail->dimensions_as_array as $dimension) {
                        $dimensionsArr[$dimension['name']] = $dimension['inch'];
                    }

                    $w = $dimensionsArr['W'] ?? ($dimensionsArr['w'] ?? 0);
                    $h = $dimensionsArr['H'] ?? ($dimensionsArr['h'] ?? 0);
                    $g = $dimensionsArr['G'] ?? ($dimensionsArr['g'] ?? 0);
                    $w=$w*25.4;
                    $h=$h*25.4;
                    $g=$g*25.4;
                    $ups=$plan->total_ups_on_roll;
                    $size_used=$plan->size_used;
                    $length = $plan->width_with_gripper;
                    $width = $plan->impression_size;


                    if($plan->details->image==51){
                        $w=$w/2;
                                                        $url = "https://mylar-dieline-api.vercel.app/api/data?x=$w&y=$h&ups=$ups&z=$g&canvas_size=$size_used&imp_length=$length&imp_width=$width";

                    }else{
                                                        $url = "https://mylar-dieline-api.vercel.app/api/data?x=$h&y=$w&ups=$ups&z=$g&canvas_size=$size_used&imp_length=$length&imp_width=$width";

                    }                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                        $response = curl_exec($ch);
                        curl_close($ch);





                @endphp
                <div style="margin-top: 20px;">
                    <img data-url="{{$url}}" src="{{@$response}}"
                         style="width: fit-content; max-height: 48vh; margin: auto; display: flex;">
                </div>
{{--                <span style=" text-align: center; display: block; ">{{$size_used}} mm</span>--}}


            </div>
            <div class="page-break"></div>
        @endforeach
    </div>




            <div class="page-break"></div>
                <div class="table2">
                    <div class="" style="margin-bottom: 10%">
                        <h3 style="width: 50%; margin: auto; text-align: center;" class="heading-last">SUMMARY</h3>
                        <div style="width: 50%; margin: auto; ">

                                <div class=" form2">


                                    <table style="border: 1px solid black;">
                                        <tr>
                                            <th style=" width: 20%">Narration</th>
                                            <th>QTY</th>
                                            <th>Unit</th>
                                            <th>Cost</th>
                                            <th>Total Price</th>
                                        </tr>
{{--                                        @dump($summary);--}}
                                        @foreach($summary as $key=>$singlesummary)
                                          <tr>
                                              <td>{{@$singlesummary['narration']}}</td>
                                              <td title="{{@$singlesummary['qty_logs']}}" class="number-format">{{@$singlesummary['qty']}}</td>
                                              <td class="number-format">{{@$singlesummary['unit']}}</td>
                                              <td class="number-format">{{@$singlesummary['cost']}}</td>
                                              <td class="number-format">{{@$singlesummary['total_price']}}</td>
                                          </tr>
                                         @endforeach
                                        @php
                                        $index=$plan->tier-1;
                                        @endphp
                                                                    <tr>
                                                                        <td colspan="4">Product Cost</td>
                                                                        <td class="number-format">{{@$data['product_cost'][$index]}}</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td colspan="4">Shipment Cost</td>
                                                                        <td class="number-format">{{@$data['shipment_cost'][$index]}}</td>
                                                                    </tr>
                                                                    <tr>
                                                                        <td colspan="4">Final Total</td>
                                                                        <td class="number-format">{{@$data['final_cost'][$index]}}</td>
                                                                    </tr>
                                    </table>

</div>
</div>
</div>

<script>
    for (let i = 1; i <= 4; i++) {
        if (i === 3) {
            formatNumber(`.number-format`, i)
        }
        formatNumber(`.number-format-${i}`, i)
    }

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
