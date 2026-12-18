<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ ucfirst($data['company']['domain']) }}</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/css/bootstrap.min.css">
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.2.0/css/all.min.css"
        integrity="sha512-xh6O/CkQoPOWDdYTDqeRdPCVd1SpvCA9XXcUnZS2FmJNp1coAFzvtCN9BmamE+4aHK8yyUHUSCcJHgXloTyT2A=="
        crossorigin="anonymous" referrerpolicy="no-referrer" />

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
            width: 10%;
        }

        img {
            width: 100%;
            max-width: 150px;
        }

        select,
        input[type="text"],
        .input-box {
            width: 100%;
            min-height: 20px;
            margin-top: 10px;
            outline: none;
            border: 1px solid #ccc;
            padding: 5px;
            border-radius: 5px;
            background-color: #fff;
            box-sizing: border-box;
            word-wrap: break-word;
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
    </style>
</head>

<body>


    <table>
        <tr style="margin-top: -30px">
            <td colspan="4">
                <h2>Order Form</h2>
                <h5>Order #{{ @$data['order_ref'] }}</h5>
            </td>
            <td>
                <img style="height:50px;margin-left: 11px" src="{{ url('storage/' . $data['company']['logo']) }}"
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
                <input
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;padding-right: 20px"
                    type="text" value="{{ date('m-d-Y', strtotime($data['job_date'])) }}">
            </td>
            <td colspan="2" style="padding-right: 20px">
                <h6>Representative</h6>
                <input type="text" value="{{ $data['sale_rep'] }}"
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    name="" id=""></input>
            </td>

            <!-- DATE -->

            <td colspan="2" style="padding-right: 20px">
                <h6>Company Name</h6>
                <input type="text" value="{{ $data['company_name'] }}"
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    name="" id=""></input>
            </td>
        </tr>
        <div style="margin-top: 8px; color: transparent">8778</div>
        <tr class="section-heading section-heading-black">
            <td colspan="5">
                <h4 style="padding: 10px 0px; ">Project 1</h4>
            </td>
        </tr>

        <!-- PROJECT 1 DATA -->
        <tr style="margin-top: 10px;padding: 10px ">
            <!-- LEFT SECTION -->
            <td colspan="1">
                <img style="width:100px" src="{{ url('storage/' . $data['category']['image']) }}" alt="">
            </td>
            <td colspan="1">
                <p style="font-weight: bolder">Category:</p>
                <p>{{ $data['category']['name'] }}</p>
            </td>
            <td colspan="1" style="padding: 20px">
                <img style="width:100px" src="{{ url('storage/' . @$data['product']['image']) }}" alt="">
            </td>
            <td style="">
                <p style="font-weight: bolder">Type:</p>
                <p>
                    {{ @$data['product']['name'] }}
                    @if ($data['is_nfc'])
                        <span style="color:blue;">(Nfc Embedded)</span>
                    @endif
                </p>
            </td>
            <td>

                <p>
                    @if ($data['dimensions'])
                        @foreach (@$data['dimensions'] as $dimName => $dim)
                            <span class="bg-gray"
                                style=" padding: 2px 5px; width: 160px; text-align: center; border-radius: 10px;margin-bottom: 10px">{{ $dimName }}:
                                {{ $dim }} Inch ({{ $dim * 25.4 }} mm)</span>
                        @endforeach
                    @endif


                </p>

            </td>
        </tr>

        <!-- PROJECT DETAIL -->
        <tr class="section-heading section-heading-black">
            <td colspan="5">
                <h4 style="padding: 10px 0px; ">Project Detail</h4>
            </td>
        </tr>
        <div style="margin-top: 8px; color: transparent">8778</div>
        <!-- PROJECT NAME AND SKU NAME -->
        <tr style="margin-top: 10px;">
            <td colspan="3" style="padding-right:15px;padding-bottom: 10px">
                <h6>Project Name</h6>
                <div class="input-box" style="width: 103%; padding: 0.25rem 0.5rem; font-size: 12px; line-height: 1.3; border-radius: 0.2rem;">
                    {{ $data['project_name'] }}
                </div>
            </td>
            <td colspan="2" style="padding-right:15px;padding-bottom: 10px">
                <h6>Number of Sku</h6>
                <input type="text"
                    style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    value="{{ count($data['skus']) }}">
            </td>
        </tr>
        <!-- SKU NAME AND QUANTITY -->

        <tr>
            <td colspan="3" style="padding-right:15px;">
                <h6>Sku Name </h6>
            </td>

            <td>
                <h6>Customer Quantity</h6>
            </td>
            <td>
                <h6>Order Quantity</h6>
            </td>
        </tr>

        @foreach ($data['skus'] as $keysku => $sku)
            <tr>
                <td colspan="3" style="padding-right:15px;">
                    <input
                                style="width: 97%; padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                                type="text"
                                value="{{ @@$sku['name'] }}">
                </td>

                <td style="padding-right:15px;">
                    <input
                        style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                        type="text" value="{{ $sku['customer_qty'] }}">
                </td>
                <td style="padding-right:15px;">
                    <input
                        style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                        type="text" value="{{ $sku['qty'] }}">
                </td>

            </tr>
        @endforeach
        {{--    @dd($weight) --}}
        <tr>
            <td colspan="3" style="padding-right:15px;">
                Total Qty
            </td>
            <td style="padding-right:15px;">
                <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    type="text" value="{{ array_sum(array_column($data['skus'], 'customer_qty')) }}">
            </td>
            <td style="padding-right:15px;">
                <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    type="text" value="{{ array_sum(array_column($data['skus'], 'qty')) }}">
            </td>


        </tr>
        <tr>
            <td colspan="3" style="padding-right:15px;">
                Expected Weight (Unit Weight: {{ round(@$data['weight'], 2) }})
            </td>
            <td colspan="2" style="padding-right:15px;">
                <input style=" padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;"
                    type="text"
                    value="{{ round((array_sum(array_column($data['skus'], 'qty')) * @$data['weight'] ?? 1) / 1000, 0) }} kg">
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
            $enable = 1;
        @endphp

        <div style="margin-top: 0px; color: transparent">8778</div>
        <tr>
            <td colspan="5">
                <table class="tablenew" style="width:100%;">
                    @if (@$data['recommended'])
                        <tr>
                            <td>
                                <p class="bg-gray"
                                    style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                    Recommended:</p>
                            </td>
                            <td colspan="5"><input type="text" value="{{ @$data['recommended'] }}"
                                    class="form-control" id=""
                                    style="width:90%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td>
                            <p class="bg-gray"
                                style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                Material:</p>
                        </td>
                        <td colspan="5"><input type="text" value="{{ @$data['material'] }}"
                                class="form-control" id=""
                                style="width:90%;padding: 0.25rem 0.5rem;  font-size: 12px;  line-height: 1.5;  border-radius: 0.2rem;margin-left:10px;margin-top:-10px">
                        </td>
                    </tr>
                    @foreach ($data['finishes'] as $finishes)
                        <tr>
                            @foreach ($finishes as $finish)
                                <td>
                                    <p class="bg-gray"
                                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                                        {{ $finish['head'] }}:</p>
                                </td>
                                <td colspan="{{ count($finishes) == 1 ? 5 : 2 }}">
                                    @if (@$finish['img'])
                                        <div class="row" style="margin-left: 10px">
                                            <img src="{{ url('storage') }}/{{ @$finish['img'] }}"
                                                style="width: 100px;height: 100px">
                                        </div>
                                    @endif

                                    @if (@$finish['value'])
                                        <div class="row" style="margin-left: 10px">
                                            {{ $finish['value'] }}
                                        </div>
                                    @endif
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
        @if (@$data['previous_order_ref'])
            <tr>
                <td>
                    <p class="bg-gray"
                        style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                        Important:</p>
                </td>
                <td colspan="4">
                    Color Same as Previous:
                    <a href="{{ url('dynamic-order-form/' . $data['previous_order_ref']) }}?pdf=3&ref=1"
                        style="text-decoration: none">
                        {{ @$data['previous_order_ref'] }}
                    </a>
                </td>
            </tr>
        @endif
        <tr>
            <td>
                <p class="bg-gray" style="padding: 8px 0px; width: 100px; text-align: center; border-radius: 10px;">
                    Source File:</p>
            </td>
            <td colspan="4">
                <a href="{{ url('generate-pdf-link') }}?token={{ @$data['source_file_link_token'] }}"
                    target="_blank"
                    style="display: inline-block; padding: 8px 0px; width: 100%; text-align: center; border-radius: 0.2rem; margin-bottom: 5px; font-weight: bolder; background-color: #dff0d8; color: ##337ab7 !important;">
                    Click Here!
                </a>
            </td>
        </tr>

        @if (@$data['special_requirement'] && trim($data['special_requirement']) != '')
            <tr class="section-heading section-heading-black">
                <td colspan="5">
                    <h4 style="padding: 10px 0px; ">Any Special Requirement</h4>
                </td>
            </tr>
            <tr>
                <td colspan="5">

                    <textarea style="width: 99%;margin-top: 10px;font-size: 12px" class="form-control-bottom form-control"
                        rows="5">{{ $data["special_requirement"] }}</textarea>

                </td>
            </tr>
        @endif
    </table>
</body>

</html>
