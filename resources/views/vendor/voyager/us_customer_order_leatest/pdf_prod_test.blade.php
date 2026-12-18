<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    {{--    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>--}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css" integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A==" crossorigin="anonymous" referrerpolicy="no-referrer" />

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
        h6{
            margin:0;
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
            gap:"30px"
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

        span.bg-gray:nth-child(1) {
            /*margin-right: 70px;*/
        }

        span.bg-gray:nth-child(2) {
            /*margin-right: 70px;*/
        }
    </style>
</head>

<body>
{{--@dd($invoice->estimate_detail);--}}

        @php
            $order_detail=$detail;
        @endphp

        <table>
            {{--@dd($data);--}}
            <!-- FIRST HEADING -->
            <tr style="margin-top: -30px">
                <td colspan="4">
                    <h2>Estimate Order</h2>
                    <h5>Query Estimate Order #{{@$detail->main->ref_order_id}}-{{@$_REQUEST['detailid']}}-{{@$_REQUEST['selecttier']}}</h5>
                </td>
                <td >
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


            <!-- FIRST SELECT OPTION SECTIONS -->
            <tr>
                <!-- COMPANY NAME -->

                <!-- SALE REPRESENTATIVE -->
                <td colspan="1">
                    <h6>Date</h6>
                    <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;padding-right: 20px"
                           type="text" value="{{date('m-d-Y',strtotime($detail->main->job_date))}}">
                </td>
                <td  colspan="2" style="padding-right: 20px">
                    <h6>Representative</h6>
                    <input type="text" value="{{$detail->main->sale_represent->representative_name}}" style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                           name="" id=""></input>
                </td>

                <!-- DATE -->

                <td  colspan="2" style="padding-right: 20px">
                    <h6>Company Name</h6>
                    <input type="text" value="{{$detail->main->customer->company_name}}" style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                           name="" id=""></input>
                </td>
            </tr>
            {{--    <td  colspan="3" style="padding-right: 20px">--}}
            {{--        <h6>Customer Name</h6>--}}
            {{--        <input type="text" value="{{$data->customer->name}}" style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"--}}
            {{--               name="" id=""></input>--}}
            {{--    </td>     <td  colspan="2" style="padding-right: 20px">--}}
            {{--        <h6>Phone</h6>--}}
            {{--        <input type="text" value="{{$data->customer->phone_no}}" style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"--}}
            {{--               name="" id=""></input>--}}
            {{--    </td>--}}

            {{--    <tr>--}}
            {{--        <!-- COMPANY NAME -->--}}
            {{--        <td colspan="5" style="padding-right: 20px">--}}
            {{--            <h6>Shipping Adddress</h6>--}}
            {{--            <input type="text" value="{{@$data->shipment_address->company_name}}, {{@$data->shipment_address->address}}, {{@$data->shipment_address->street}}, {{@$data->shipment_address->city}}, {{@$data->shipment_address->state}}, {{@$data->shipment_address->zipcode}},  +1 (469) 990-9878"  style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"--}}
            {{--                   name="" id=""></input>--}}
            {{--        </td>--}}
            {{--        <!-- SALE REPRESENTATIVE -->--}}

            {{--    </tr>--}}
            <!-- PROJECT 1 HEADING -->
            <div style="margin-top: 8px; color: transparent">8778</div>
            <tr class="section-heading section-heading-black" >
                <td colspan="5">
                    <h4  style="padding: 10px 0px; ">Project 1</h4>
                </td>
            </tr>
            @php
                $filetype=\App\Models\FileType::find($order_detail->type);
            @endphp

                <!-- PROJECT 1 DATA -->
            <tr  style="margin-top: 10px;padding: 10px " >
                <!-- LEFT SECTION -->
                @if($order_detail->type==1)
                    <td colspan="1" >
                        <img style="width:100px" src="https://erp.print247.us/img/img/box1.jpg" alt="">
                    </td>
                    <td colspan="1"><p style="font-weight: bolder">Category:</p><p>Boxes</p>
                    </td>
                @elseif($order_detail->type==2)
                    <td colspan="1">
                        <img style="width:100px" src="https://erp.print247.us/img/img/box2.jpg" alt="">
                    </td>
                    <td colspan="1"><p style="font-weight: bolder">Category:</p><p>Myler Bag</p>
                    </td>
                @else
                    <td colspan="1">
                        <img style="width:100px" src="{{asset('storage/'.@$filetype->image)}}" alt="">
                    </td>
                    <td colspan="1"><p style="font-weight: bolder">Category:</p><p>{{$filetype->name}}</p>
                    </td>
                @endif

                @php
                    $text=$order_detail->usOrderdelImg->name;
                $text=str_replace(' ','%20',$text);
                @endphp


                <td colspan="1" style="padding: 20px">
                    <img style="width:100px" src="{{asset('storage/'.@$text)}}" alt="">
                </td>
                <td style="">
                    <p style="font-weight: bolder">Type:</p>
                    <p>{{@$order_detail->usOrderdelImg->img_name}}</p>
                </td>
                <td >
                    <p>
                        @php
                            $dimension=json_decode(@$order_detail->usOrderdelImg->dimension_name);
                            $value=json_decode($order_detail->dimension);
                        @endphp
                        @if($dimension)
                            @foreach(@$dimension as $keydem=>$dt1)
                                <span class="bg-gray" style=" padding: 2px 5px; width: 120px; text-align: center; border-radius: 10px;margin-bottom: 10px">{{$dt1}} : {{$value[$keydem]}} Inch</span>
                            @endforeach
                        @endif


                    </p>

                </td>
            </tr>

            <!-- PROJECT DETAIL -->
            <tr class="section-heading section-heading-black" >
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Project Detail</h4>
                </td>
            </tr>
            <div style="margin-top: 8px; color: transparent">8778</div>
            <!-- PROJECT NAME AND SKU NAME -->
            <tr style="margin-top: 10px;">
                <td colspan="3" style="padding-right:15px;padding-bottom: 10px">
                    <h6>Project Name</h6>
                    <input type="text" style="width:103%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" value="{{$order_detail->job_name}}">
                </td>
                <td colspan="2" style="padding-right:15px;padding-bottom: 10px">
                    <h6>Number of Sku</h6>
                    <input type="text" style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" value="{{$order_detail->no_of_qty}}">
                </td>
            </tr>
            <!-- SKU NAME AND QUANTITY -->

            <tr>
                <td colspan="4" style="padding-right:15px;">
                    <h6>Sku Name </h6>
                </td>

                <td>
                    <h6>Customer Quantity</h6>
                </td>

            </tr>
            @php
                $sku1=json_decode($order_detail->sku_qty1);
                $sku2=json_decode($order_detail->sku_qty2);
                $sku3=json_decode($order_detail->sku_qty3);
                $sku_name=json_decode($order_detail->sku_name);



            @endphp

            @foreach($sku_name as $keysku=>$dt1)



                <tr>

                    <td colspan="4" style="padding-right:15px;">
                        <input style="width: 103%; padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text" value="{{@$dt1 ? $dt1 : " "}}">
                    </td>

                    @if(@$_REQUEST['selecttier']==1)

                        <td  style="padding-right:15px;">
                            <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text" value="{{$sku1[$keysku]}}">
                        </td>


                    @elseif(@$_REQUEST['selecttier']==2)

                        <td  style="padding-right:15px;">
                            <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text" value="{{$sku2[$keysku]}}">
                        </td>

                    @elseif(@$_REQUEST['selecttier']==3)

                        <td  style="padding-right:15px;">
                            <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text" value="{{$sku3[$keysku]}}">
                        </td>

                    @endif

                </tr>
            @endforeach
            {{--    @dd($weight)--}}
            <tr>
                <td colspan="4" style="padding-right:15px;">
                    Total Qty
                </td>
                @if(@$_REQUEST['selecttier']==1)

                    <td  style="padding-right:15px;">
                        <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text" value="{{array_sum($sku1)}}">
                    </td>


                @elseif(@$_REQUEST['selecttier']==2)

                    <td  style="padding-right:15px;">
                        <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text"  value="{{array_sum($sku2)}}">
                    </td>

                @elseif(@$_REQUEST['selecttier']==3)

                    <td  style="padding-right:15px;">
                        <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;" type="text"  value="{{array_sum($sku3)}}">
                    </td>

                @endif

            </tr>
            <tr>
                <td colspan="3" style="padding-right:15px;">
                    Expected Weight (Unit Weight: {{round(@$single_weight,2)}})
                </td>


            </tr>


            <!-- PROCESSING -->
            <div style="margin-top: 0px; color: transparent">8778</div>
            <tr class="section-heading section-heading-black">
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Processing Detail</h4>
                </td>
            </tr>
            @php
                $enable=1;
                $data=$detail->main;
            @endphp

            <div style="margin-top: 0px; color: transparent">8778</div>
            <tr>

                @include('vendor.voyager.portal_customer_order.processing_read')
            </tr>
            <tr class="section-heading section-heading-black">
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Any Special Requirement</h4>
                </td>
            </tr>
            <tr>
                <td colspan="5">

  <textarea style="width: 99%;margin-top: 10px;font-size: 12px"
            class="form-control-bottom form-control"
            rows="5">{{$data->special_requirement}}</textarea>

                </td>
            </tr>
        </table>
{{--@dd('as')--}}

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
            }else{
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
    $(document).on('keyup', '.no_of_sku', function () {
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
{{--@dd('as')--}}

