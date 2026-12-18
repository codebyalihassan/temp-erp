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
@dd($order)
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
            <img style="width:100px" src="{{url("/img/sinalite.png")}}" alt="">
        </td>
        <td colspan="1"><p style="font-weight: bolder">Category:</p>
            <p>Commercial Order</p>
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
                   value="{{$project_name}}">
        </td>
        <td colspan="2" style="padding-right:15px;padding-bottom: 10px">
            <h6>Quantity</h6>
            <input type="text"
                   class="input-box"
                   value="{{$quantity}}">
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
                @foreach($finishes as $key => $value)
                    <tr>
                                <td colspan="1">
                                    <h6 class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 0.2rem;margin-bottom: 5px">
                                        {{$key}}:</h6>
                                </td>
                                <td colspan="2">
                                    <div class="row" style="margin-left: 10px">
                                        {{$value["name"]}}
                                    </div>
                                </td>
{{--                            <td colspan="1"><p class="bg-gray"--}}
{{--                                               style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">--}}
{{--                                    {{$key}}:</p></td>--}}
{{--                            <td colspan="2">--}}
{{--                                <div class="row" style="margin-left: 10px">--}}
{{--                                    {{$value}}--}}
{{--                                </div>--}}
{{--                            </td>--}}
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
</table>
</body>
</html>
