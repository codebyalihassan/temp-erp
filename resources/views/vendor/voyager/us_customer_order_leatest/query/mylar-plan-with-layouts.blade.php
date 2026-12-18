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

            <div class=" top-line"
                 style="border-bottom: 1px solid black; display: flex; align-items: center; justify-content: space-between;">
                <div style="display: flex; align-items: center;">
                    <img style="width: 100px;" src="https://print247.us/image/print247originallogo.svg" alt="">
                </div>
                <div>{{@$layout->main_project->xml_name}}</div>
                <div>
                    <p>{{date('F j, Y',strtotime(@$layout->created_at))}}</p>
                </div>
            </div>
            <div>
                <div>
                    <h1>Form </h1>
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
                                        <th>Copies</th>
                                        <td>{{$plan->total_print_on_roll}}</td>
                                    </tr>
                                    {{--                                        @dd($plan->xml_machine)--}}
                                    <tr>
                                        <th>Press</th>
                                        <td>{{@$plan->machine_name->name}}</td>
                                    </tr>
                                    <tr>
                                        <th>Running Meter</th>
                                        <td>{{round(@$plan->running_meter)}} Meter</td>
                                    </tr>
                                    <tr>
                                        <th>Waste</th>
                                        <td>{{@$plan->waste}} Meter</td>
                                    </tr>
                                    <tr>
                                        <th>Total Sqm</th>
                                        <td>{{@$plan->sqm}}</td>
                                    </tr>
                                    <tr>
                                        <th>Ups Per Click</th>
                                        <td>{{@$plan->ups_per_click}}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Click</th>
                                        <td>{{@$plan->click}}</td>
                                    </tr>
                                    <tr>
                                        <th>Total Quantity</th>
                                        <td>{{@$plan->quantity}}</td>
                                    </tr>
                                </table>
                            </div>
                        </div>

                        <div class=" form2">
                            <h4 style="margin: 0; padding: 5px 0px 5px 10px; border-top: 1px solid black; border-left: 1px solid black; border-right: 1px solid black;">
                                Form 1</h4>
                            <table style="border: 1px solid black;">
                                <tr>
                                    <th>Name</th>
                                    <th>Ups</th>
                                    <th>Required Qty</th>
                                    <th>Output Qty</th>
                                    <th>Unit Price</th>
                                    <th>Total Price</th>
                                </tr>
                                @php
                                    $tier=$plan->tier;
                                    $index=$tier-1;
                                    $data=$pricingData[$plan->query_detail_id][$plan->machine_name->name];
                                    $logs=$pricingData[$plan->query_detail_id][$plan->machine_name->name]['logs'][$index];
                                @endphp
                                <tr>
                                    <td>{{$plan->details->job_name}}</td>
                                    <td>{{@$plan->total_ups_on_roll}}</td>
                                    <td>{{@$plan->quantity}}</td>
                                    <td>{{@$plan->quantity}}</td>
                                    <td class="number-format">{{($data['final_cost'][$index]/$plan->quantity)}}</td>
                                    <td class="number-format">{{$data['final_cost'][$index]}}</td>
                                </tr>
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

                    }

      //                          echo $url;
                        $ch = curl_init();
                        curl_setopt($ch, CURLOPT_URL, $url);
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
                        $response = curl_exec($ch);
                        curl_close($ch);





                @endphp
                <div style="margin-top: 20px;">
                    <img data-url="{{$url}}" src="{{@$response}}"
                         style="width: fit-content; max-height: 48vh; margin: auto; display: flex;">
                </div>
                {{--                    <span style=" text-align: center; display: block; ">{{$size_used}} mm</span>--}}


            </div>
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
            <div class="" style="margin-bottom: 10%">
                <h3 style="width: 50%; margin: auto; text-align: center;" class="heading-last">SUMMARY</h3>
                <div style="width: 50%; margin: auto; ">

                    <div class=" form2">


                        <table style="border: 1px solid black;">
                            <tr>
                                <th style=" width: 20%">Narration</th>
                                <th>Fixed Cost</th>
                                <th>Unit Price</th>
                                <th>Sqm Price</th>
                                <th>Production Cost</th>
                                <th>Setup Cost wrt hrs</th>
                                <th>Running Cost wrt hrs</th>
                                <th>Production Cost wrt hrs</th>
                                <th>Total</th>
                            </tr>
                            @foreach($logs as $product_name=>$singlelog)
                                @php
                                    $total_material_cost=0;
                                    $total_material_cost = isset($singlelog['total_via_sqm']) && $singlelog['total_via_sqm'] != 0 ? $singlelog['total_via_sqm'] : ($singlelog['total_via_unit'] ?? 0);
                                    $total_machine_cost=$singlelog['total_qty_per_hour']+$singlelog['total_startup_price_per_hour'];
                                    $linetotal=$total_machine_cost+$total_material_cost;
                                @endphp


                                <tr>
                                    <td>{{$product_name}}</td>
                                    <td>{{$singlelog['start_up'] ?? 0}}</td>
                                    <td class="number-format">{{$singlelog['unit_price'] ?? 0}}</td>
                                    <td class="number-format">{{$singlelog['sqm_price'] ?? 0}}</td>
                                    <td class="number-format">{{$total_material_cost}}</td>
                                    <td class="number-format">{{$singlelog['total_startup_price_per_hour'] ?? 0}}</td>
                                    <td class="number-format">{{$singlelog['total_qty_per_hour'] ?? 0}}</td>
                                    <td class="number-format">{{$total_machine_cost ?? 0}}</td>
                                    <td class="number-format">{{$linetotal}}</td>
                                </tr>
                            @endforeach
                            <tr>
                                <td colspan="8">Product Cost</td>
                                <td class="number-format">{{$data['product_cost'][$index]}}</td>
                            </tr>
                            <tr>
                                <td colspan="8">Shipment Cost</td>
                                <td class="number-format">{{$data['shipment_cost'][$index]}}</td>
                            </tr>
                            <tr>
                                <td colspan="8">Final Total</td>
                                <td class="number-format">{{$data['final_cost'][$index]}}</td>
                            </tr>
                        </table>
                    </div>


                </div>

            </div>
        </div>
    </div>
</div>
</div>

<script>
    for (let i = 1; i <= 4; i++) {
        if (i === 4) {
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
