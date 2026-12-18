<link rel="stylesheet" href="{{ voyager_asset('css/app.css') }}">
<link href="{{asset("/fontawesome/css/all.css")}}" rel="stylesheet">
<link href="{{asset("/fontawesome/css/fontawesome.css")}}" rel="stylesheet">
<link href="{{asset('/fontawesome/css/brands.css')}}" rel="stylesheet">
<link href="{{asset("/fontawesome/css/solid.css")}}" rel="stylesheet">
@if(__('voyager::generic.is_rtl') == 'true')
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-rtl/3.4.0/css/bootstrap-rtl.css">
    <link rel="stylesheet" href="{{ voyager_asset('css/rtl.css') }}">
@endif
<script type="text/javascript" src="{{ voyager_asset('js/app.js') }}"></script>


<div class="col-md-12 as" style="margin-top: -100px">
    @if(!(array_key_exists("type",$_REQUEST) && $_REQUEST["type"] == "report"))
        <h1 class="page-title" id="page-title1">
            <a href="{{url("admin/commercial-orders")}}" id="butn" class="btn btn-warning customBtn">
                <span class="voyager-list"></span>&nbsp;
                {{ __('voyager::generic.return_to_list') }}
            </a>
        </h1>
    @endif
    <button class="btn btn-success" onclick="window.print()">Print</button>

</div>
<style>
    * {
        padding: 0px;
        margin: 0px;
        box-sizing: border-box;

    }

    .form {
        width: 235mm;
        margin: auto;
        height: 297mm;
        color: black;
    }

    .headlink {
        display: flex;
        justify-content: space-between;

    }

    .header h1 {
        transform: rotate(-90deg);
        float: left;
        margin-top: -671px;
        margin-left: -147px;
        font-size: 130px;


    }

    .para {
        margin-left: 37px;
        text-align: justify;
        font-size: larger;
        color: #000000;

    }

    .name {
        padding-left: 473px;
        font-size: 19px;
        font-weight: bold;

    }

    .line {
        border-bottom: 1px solid black;
        width: 80%;
        font-weight: bold;
        margin-top: 15px;

    }

    .info {
        display: flex;
        font-size: larger;

    }

    .line1 {
        border-bottom: 1px solid black;
        display: flex;
        font-weight: bold;
        margin-top: 15px;
    }

    .info input {
        justify-content: space-between;
        margin-left: 9px;
    }

    .paras p {
        padding-left: 10px;
        padding-top: 10px;
    }

    .paras1 p {
        padding-left: 2px;
        padding-top: 10px;
    }

    .tables {
        width: 670px;
        margin: auto;
        margin-top: 15px;
        margin-left: 67px;
        font-size: larger;
        font-weight: bold;

    }

    .table-2 {
        border: 1px solid black;
        width: 670px;
        padding-bottom: 36px;
        margin: auto;
        margin-top: 20px;
        margin-right: 0px;
        font-size: larger;
        font-weight: bold;
    }

    .line-a {
        display: flex;
        width: 636px;
        justify-content: space-between;

        margin: auto;
        margin-top: 25px;
    }

    .endp-para {
        margin: 2px;

    }

    .end-para p {
        font-weight: bold;
        margin-top: -238px;
        font-size: 18px;
        margin-left: 20px

    }
    @media print {
        html, body {
            margin-right: 40px;
            margin-left: 0px;
            padding: 0px;
            width: 210mm;
            height: 297mm;
            background: #FFF;
            overflow: visible;
        }

        @page :blank {
            display: none;
        }
    }

    td, th {
        padding: 5px;
    }

</style>


@foreach($commercial_order->order_Detail as $key=> $detail)
        <?php
        $printingCheckOptions = json_decode($detail->printing_option_check);
        $productCost = json_decode($detail->product_cost);
        $shipmentCost = json_decode($detail->shipment_cost);
        $productData = json_decode($detail->product_data);
        $productData = get_object_vars($productData);
        $qty = get_object_vars($productData["qty"]);
        $sku_qty = json_decode($detail->sku_qty);
        $markUp = json_decode($detail->markup);

        $tiers = [];
        foreach ($productCost as $productCostKey => $cost) {
            $quantity = (int)$qty[$sku_qty[$productCostKey]];
            $p_cost = (float)$cost;
            $ship_cost = (float)$shipmentCost[$productCostKey];
            $totalCost = $p_cost + $ship_cost;
            $markUp_percent = $markUp[$productCostKey];
            $totalCostAfterMarkUp = (((float)$markUp_percent * $totalCost) / 100) + $totalCost;
            $unitCost = $totalCostAfterMarkUp / $quantity;
            $tiers[] = ["qty" => $quantity, "unitCost" => $unitCost, "totalCost" => $totalCostAfterMarkUp];
        }

        $finishes = [];
        foreach ($printingCheckOptions as $printingOption) {
            foreach ($productData as $productDataKey => $pr_data) {
                $pr_data = get_object_vars($pr_data);
                foreach ($pr_data as $pr_data_key => $pr_data_val) {
                    if ($printingOption == $pr_data_key) {
                        $finishes[ucfirst($productDataKey)] = $pr_data_val;
                    }
                }
            }
        }
        ?>
    <div class="page-content read container-fluid" style="margin-top: 100px;page-break-before: always">
        <div class="form">
            <div class="print-container">
                <button class="btn"></button>
            </div>
            <div class="headlink">
                <img src="{{asset('./images/newlogo.jpeg')}}"
                     style="width: 216px;margin-top: -0px;margin-left: 5px;position: absolute">
                <h2 style="margin-left: 220px"></h2>
                <div>
                    <p class="para" style="color: black;font-size: 18px">

                        We want to emphasize that our estimate is comprehensive, encompassing all essential operations
                        and materials in line with industry standards. If you have any queries, please don't hesitate to
                        reach out. The estimate remains valid for 30 days from the specified date, and pricing
                        adjustments may occur after a final artwork inspection. The countdown for delivery initiation
                        starts upon design file approval and payment receipt. We value your business and eagerly
                        anticipate the opportunity to serve you in the future. Feel free to contact us for any further
                        information or clarification you may need.

                    </p>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Query No:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{sprintf('%04d',$commercial_order->id).date('-Y-m',strtotime($commercial_order->date))}}
                                / {{$key+1}}</p>
                        </div>
                    </div>
                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Customer:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{@$commercial_order->customer->company_name}}</p>
                        </div>
                    </div>


                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Job Name::</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p>{{$detail->project_name}}</p>
                        </div>
                    </div>

                    @foreach($finishes as $finishes_key => $finishes_val)
                        <div class="info paras">
                            <p style="margin-top: 16px; margin-left: 22px;width: 161px">{{$finishes_key}}:</p>
                            <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                                <p> {{$finishes_val}}
                                </p>
                            </div>
                        </div>
                    @endforeach

                    <div class="info paras">
                        <p style="margin-top: 16px; margin-left: 22px;width: 161px">Representative:</p>
                        <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                            <p> {{@$commercial_order->sale_represent->name}}
                            </p>
                        </div>
                    </div>

                    <table class="tables" style="margin-top: 22px" border="1">
                        <tr>
                            <td style="padding: 10px">Tier's:</td>
                            @foreach($tiers as $tierKey => $val)
                                <td>
                                    <center>Tier {{$tierKey + 1}}</center>
                                </td>
                            @endforeach
                        </tr>
                        <tr>
                            <td style="padding: 10px">Quantities:</td>
                            @foreach($tiers as $val)
                                <td>
                                    <center>{{$val["qty"]}}</center>
                                </td>
                            @endforeach
                        </tr>

                        <tr>
                            <td style="padding: 10px">Unit Cost:</td>
                            @foreach($tiers as $val)
                                <td>
                                    <center>{{round($val["unitCost"],3)}}</center>
                                </td>
                            @endforeach
                        </tr>


                        <tr>
                            <td style="padding: 10px">Estimate Price:</td>

                            @foreach($tiers as $val)
                                <td>
                                    <center>{{round($val["totalCost"],2)}}</center>

{{--                                    <center>{{$val["totalCost"]}}</center>--}}
                                </td>
                            @endforeach
                        </tr>

                    </table>

                    <div class="line-a " style="margin-top: 56px">
                        <div>
                            <div
                                style="border-bottom: 2px solid black; width: 126%;font-family: Brush Script MT;">{{'Shoaib M.'}}</div>
                            <p>Authorized By</p>
                        </div>
                        <div>
                            <div
                                style="border-bottom: 2px solid black; width: 136%;">{{date("m-d-Y",strtotime($commercial_order->date))}}</div>
                            <p>Date</p>
                        </div>
                    </div>


                </div>

            </div>
            <div class="header">
                <div>

                    <h1>QUOTE</h1>
                </div>
            </div>
        </div>
    </div>

@endforeach
