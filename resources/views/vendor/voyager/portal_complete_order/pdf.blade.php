<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
          integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
          crossorigin="anonymous" referrerpolicy="no-referrer"/>

    <style>
        .form-control-bottom {
            display: block;
            width: 100%;
            height: calc(1.5rem + 9px);
            padding: 3px 1px 1px 3px;
            font-size: 0.9rem;
            line-height: 1.5;
            color: #495057;
            background-color: #fff;
            background-clip: padding-box;
            border: 2px solid;
            transition: border-color .15s ease-in-out, box-shadow .15s ease-in-out;
        }

        .form-control
        body {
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
            width: 10%;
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
            gap: 30px;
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

        .flex-container > div {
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

        .flex-container > div {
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

        label {
            font-size: 15px;
        }

        td {
            line-height: 1;
        }

        .tablenew {
            margin-left: 0px;
        }

        .table-collapse {
            width: 90%;
            border-collapse: collapse;
        }

        .table-collapse th, .table-collapse td {
            border: 1px solid black;
            padding: 8px;
            /*text-align: center;*/
        }

        .input-box {
            padding: 0.25rem 0.5rem;
            font-size: 12px;
            line-height: 1.5;
            border-radius: 0.2rem;
        }
    </style>
</head>

<body>




<table>
    <tr style="margin-top: -30px">
        <td colspan="4">
            <h2>Order Form</h2>
            <h5>Order #{{@$order->order_ref}}</h5>
        </td>
        <td>
            <img style="height:50px;margin-left: 11px"
                 src="{{asset('images/newlogo.jpeg')}}"
                 alt="scan Image">
        </td>
    </tr>
    <tr>
        <td colspan="5">
            <hr>
        </td>
    </tr>
    <tr>
        <td colspan="1">
            <h6>Date</h6>
            <input
                style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;padding-right: 20px"
                type="text" value="{{date('m-d-Y',strtotime($order->job_date))}}">
        </td>
        <td colspan="2" style="padding-right: 20px">
            <h6>Representative</h6>
            <input type="text" value="{{$order->sale_represent->representative_name}}"
                   class="input-box"/>
        </td>

        <td colspan="2" style="padding-right: 20px">
            <h6>Company Name</h6>
            <input type="text" value="{{$order->customer->company_name}}"
                   class="input-box"/>
        </td>
    </tr>
    <div style="margin-top: 8px; color: transparent">Text For Margin</div>
    <tr class="section-heading section-heading-black">
        <td colspan="5">
            <h4 style="padding: 10px 0px; ">Category & Type</h4>
        </td>
    </tr>

    <tr style="margin-top: 10px;padding: 10px ">
        <td colspan="1">
            <img style="width:100px" src="{{$category["img"]}}" alt="">
        </td>
        <td colspan="1"><p style="font-weight: bolder">Category:</p>
            <p>{{$category["name"]}}</p>
        </td>
        <td colspan="1" style="padding: 20px">
            <img style="width:100px" src="{{$type["img"]}}" alt="">
        </td>
        <td style="">
            <p style="font-weight: bolder">Type:</p>
            <p>{{$type["name"]}}</p>
        </td>
        <td>
            <p>
                @foreach($type["dimensions"] as $key => $value)
                    <span class="bg-gray"
                          style=" padding: 2px 5px; width: 120px; text-align: center; border-radius: 10px;margin-bottom: 10px">{{"{$key} : {$value}"}} Inch</span>
                @endforeach
            </p>
        </td>
    </tr>

    <tr class="section-heading section-heading-black">
        <td colspan="5">
            <h4 style="padding: 10px 0px; ">Project Detail</h4>
        </td>
    </tr>
    <div style="margin-top: 8px; color: transparent">Text For Margin</div>
    <tr style="margin-top: 10px;">
        <td colspan="3" style="padding-right:15px;padding-bottom: 10px">
            <h6>Project Name</h6>
            <input type="text"
                   style="width:103%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                   value="{{$order_detail->job_name}}">
        </td>
        <td colspan="2" style="padding-right:15px;padding-bottom: 10px">
            <h6>Number of Sku</h6>
            <input type="text"
                   class="input-box"
                   value="{{$order_detail->no_of_qty}}">
        </td>
    </tr>

    <tr>
        <td colspan="3" style="padding-right:15px;">
            <h6>Sku Name</h6>
        </td>
        <td colspan="2">
            <h6>Quantity</h6>
        </td>
    </tr>
    @foreach($skus as $key => $value)
        <tr>
            <td colspan="3" style="padding-right:15px;">
                <input
                    style="width: 103%; padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    type="text" value="{{preg_replace('/.{0,1}---.{0,1}/i', '', $key)}}">
            </td>
            <td colspan="2" style="padding-right:15px;">
                <input
                    class="input-box"
                    type="text" value="{{$value}}">
            </td>

        </tr>
    @endforeach
    <tr>
        <td colspan="3" style="padding-right:15px;">
            Total Qty
        </td>
        <td colspan="2" style="padding-right:15px;">
            <input
                class="input-box"
                type="text" value="{{array_sum($skus)}}">
        </td>
    </tr>

    <div style="color: transparent">Text For Margin</div>
    <tr class="section-heading section-heading-black">
        <td colspan="5">
            <h4 style="padding: 10px 0px; ">Processing Detail</h4>
        </td>
    </tr>
    <div style="color: transparent">Text For Margin</div>

    <tr>
    <tr>
        <td colspan="5">
            <table class="tablenew">
                @foreach($processing as $key => $value)
                    <tr>
                        @if (strpos($key, "array") !== false)
                            @foreach($value as $val => $lue)
                                <td colspan="1">
                                    <h6 class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                        {{$val}}:</h6>
                                </td>
                                <td colspan="2">
                                    <div class="row" style="margin-left: 10px">
                                        {{$lue}}
                                    </div>
                                </td>
                            @endforeach
                        @else
                            <td colspan="1"><p class="bg-gray"
                                               style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                    {{$key}}:</p></td>
                            <td colspan="2">
                                <div class="row" style="margin-left: 10px">
                                    {{$value}}
                                </div>
                            </td>
                        @endif

                    </tr>
                @endforeach
            </table>
        </td>
    </tr>

    <tr>
        <td colspan="1"><p class="bg-gray"
                           style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                Artwork Link:</p></td>
        <td colspan="4"><a target="_blank" href="{{$artwork_link}}"><p class="bg-success"
                                                           style="padding: 8px 0px; width: 100%; text-align: center; border-radius: 0.2rem;margin-bottom: 5px;font-weight: bolder">
            {{$artwork_link}}</p></a></td>
    </tr>


    @if(!empty(str_replace("\n", "", $order->special_requirement)))

        <tr class="section-heading section-heading-black">
            <td colspan="5">
                <h4 style="padding: 10px 0px; ">Any Special Requirement</h4>
            </td>
        </tr>
        <tr>
            <td colspan="5">
            <textarea style="width: 99%;margin-top: 10px;font-size: 12px" class="form-control-bottom form-control"
                      rows="5">{{$order->special_requirement}}</textarea>

            </td>
        </tr>
    @endif
</table>
@foreach($packing_lists as $packing_list)
    <div style="page-break-before: always;">
    <table>

        <div style="margin-top: 8px; color: transparent">Text For Margin</div>
        <tr style="margin-top: -30px">
            <td colspan="3">
                <h2>Packing List</h2>
            </td>

            <td colspan="2" style="text-align: right">
                <h4><span>{{$packing_list->packing_ref}}</span></h4>
                <h4><span style="font-weight: bold">Date: </span>{{date('m-d-Y',strtotime($packing_list->date))}}</h4>
            </td>
        </tr>
        <div style="margin-top: 8px; color: transparent">Text For Margin</div>

        <tr style="margin-top: -30px">
            <td colspan="2">
                <h3>Ship To</h3>
            </td>
            <td colspan="3">
                <div style="display: flex;justify-content: end">
                    <table class="table-collapse" style="margin: 0">
                            <?php $customer = $packing_list->customer_ship_to ?? $packing_list->customer; ?>
                        <tr>
                            <th>Customer Name</th>
                            <th>{{$customer->name}}</th>
                        </tr>
                        <tr>
                            <th>Company Name</th>
                            <th>{{$customer->company_name}}</th>
                        </tr>
                        <tr>
                            <th>Number</th>
                            <th>{{$customer->phone_no}}</th>
                        </tr>
                        <tr>
                            <th>Address</th>
                            <th>{{$customer->address}}</th>
                        </tr>
                        <tr>
                            <th>City / State / Postal</th>
                            <th>{{"{$customer->city} {$customer->state} {$customer->zipcode}"}}</th>
                        </tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>
    <div style="margin-top: 8px; color: transparent">Text For Margin</div>
    <table class="table-collapse">
        <thead>
        <tr>
            <th style="width: 10%">Ctn#</th>
            <th style="width: 40%">Commodity</th>
            <th style="width: 10%">No of Ctn</th>
            <th style="width: 15%">Qty</th>
            <th style="width: 15%">Wt per Ctn</th>
            <th style="width: 10%">Dims</th>
        </tr>
        </thead>
        <tbody>
        <tr>
            @php
                $qty=0;
                $weight=0;
                $product=[];
            @endphp

            @foreach ($packing_list->packingDetail as $key=>$detail){
        @php
            $qty=$qty+($detail->qtytotal*$detail->no_of_ctn);
            $weight=$weight+($detail->wt_per_ctn*$detail->no_of_ctn);
            $qtyall=json_decode($detail->qty);
            $commodity=json_decode($detail->commodity);
        @endphp
        <tr>
            <td>{{$key+1}}</td>
            <td>
                <ol style="padding-left: 20px">
                    @foreach($detail->newproduct as $key7=>$single)
                        <li>{{str_replace("-"," ",$single)}}</li>
                    @endforeach
                    @foreach($commodity as $key7=>$single)
                        @php
                            $product[]=str_replace("-"," ",$single);
                        @endphp
                    @endforeach
                </ol>
                Total Accumulated Quantity Per Shipping Carton= {{$detail->qtytotal}}

            </td>
            <td>{{$detail->no_of_ctn}}</td>
            <td>
                <ol style="padding-left: 20px">

                    @foreach($qtyall as $key7=>$singleqty)
                        <li>{{$singleqty*$detail->no_of_ctn}}</li>
                    @endforeach
                </ol>
            </td>
            <td>{{number_format($detail->wt_per_ctn,1)}} KGs <br> {{number_format($detail->wt_per_ctn*2.205,1)}} LBs
            </td>
            <td>{{$detail->dimsL}} * {{$detail->dimsW}} * {{$detail->dimsH}}</td>

        </tr>
        @endforeach
        <tr>
            <td></td>
            <td style="text-align: center;">
                <h3>Total</h3>
            </td>
            <td>{{$packing_list->packing_detail_sum_no_of_ctn}}</td>
            <td>{{$qty}}</td>
            <td>{{number_format($weight,1)}} KGs <br> {{number_format($weight*2.205,1)}} LBs</td>
            <td></td>
        </tr>
        </tbody>
    </table>
    <table>

        <tr style="margin-top: -30px">
            <td colspan="4">
                <h3>Cartons</h3>
            </td>
            <td>
                <h3>{{$packing_list->cartons_count}}/{{$packing_list->packing_detail_sum_no_of_ctn}}</h3>
            </td>
        </tr>
    </table>

    @if(count($packing_list->cartons)>0)
        <table class="table-collapse">
            <thead>
            <tr>
                <th style="width: 3%">Ctn#</th>
                <th style="width: 29%">Items</th>
                <th style="width: 3%">Qty</th>
                <th style="width: 15%">Tracking No</th>
                <th style="width: 50%">Status</th>
            </tr>
            </thead>
            <tbody>
            @foreach($packing_list->cartons as $carton)
                <tr>
                    <td>{{$carton->carton_no}}</td>
                    <td>@foreach($carton->items as $item)
                            <span>{{$item->item}}</span><br>
                        @endforeach</td>
                    <td>@foreach($carton->items as $item)
                            <span>{{$item->qty}}</span><br>
                        @endforeach</td>
                    <td>{{$carton->tracking_id}}</td>
                    <td>{{$carton->status}}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    @endif
    </div>
@endforeach
</body>
</html>
