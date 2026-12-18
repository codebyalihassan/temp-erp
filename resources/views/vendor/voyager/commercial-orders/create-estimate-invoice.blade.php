@extends('voyager::master')
@php  $jobcardss=App\CommercialOrder::first(); @endphp
@can('add',$jobcardss)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            .color {
                color: red;
            }

            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;
            }

            label {
                color: black;
            }

            .chk {
                width: 12%;
                font-size: 9px;
            }

            .panel-body .select2-selection {
                border: 1px solid black;
            }

            .form-control {
                color: #76838f;
                background-color: #fff;
                background-image: none;
                border: 1px solid black;
                border-radius: 0px;
            }

            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px 6px 7px;
            }

            #errmsg {
                color: red;
                position: absolute;
            }

            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .table-striped {
                background: #f7f7f7 !important;
            }

            .row > [class*=col-] {
                margin-bottom: 0px !important;
            }

            .row {
                margin-right: 0px !important;
                margin-left: 0px !important;
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Create Estimate Invoice
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">



                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url("admin/commercial-orders/{$quotation->id}/store-estimate-invoice")}}" method="POST"
                              enctype="multipart/form-data" id="myForm">
                            {{ csrf_field() }}
                            <div class="panel-body " id="main_body">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style=""> Create Estimate Invoice</legend>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Customer Invoice#:<span
                                                    class="color">*</span></label>
                                            <h4>{{sprintf('%04d',$maxId+1)}}{{'-'}}{{date('Y-m')}}</h4>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking iD:<span
                                                    class="color">*</span></label>
                                            <div>
                                                @php
                                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(1452  , "C128",2,50) . '" alt="barcode"   />';
                                                @endphp
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Select Customer:<span
                                                    class="color">*</span></label>
                                            <select class="form-control select2" required name="customer_id" disabled>
                                                <option readonly value="">Select One</option>
                                                @foreach($customers as $customer)
                                                    <option style="white-space: pre;"
                                                            @if(@$quotation->customer_id == $customer->id ) selected
                                                            @endif
                                                            value="{{$customer->id}}">{{$customer->company_name}}
                                                        &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$customer->address}}
                                                        , {{$customer->city}}, {{$customer->state}}
                                                        , {{$customer->zipcode}} )
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <input type="hidden" name="customer_id" value="{{$quotation->customer_id}}">
                                    <input type="hidden" name="id" value="{{$quotation->id}}">



                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="name"> Date:<span class="color">*</span></label>
                                            <input type="date" value="{{$quotation->date}}" class="form-control"
                                                   readonly name="date">
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Sale Person:<span
                                                    class="color">*</span></label>
                                            <input type="text" class="form-control"
                                                   value="{{$quotation->sale_represent->name}}" readonly
                                                   name="sale_person">
                                            <input type="hidden" class="form-control"
                                                   value="{{$quotation->sale_representative_id}}"
                                                   name="sale_representative_id">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Banks:<span
                                                    class="color">*</span></label>
                                            &nbsp;&nbsp; <label style="margin-bottom: 0px"></label>
                                            <select class="form-control select2 " required name="bank">
                                                <option value="2">Chase Bank</option>
                                            </select>
                                        </div>
                                    </div>

                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="name" class="font-weight-bold"> Add Payment Terms:<span
                                                    class="color">*</span></label>
                                            <textarea type="text" class="form-control form-control-sm" rows="2"
                                                      name="payment_terms">{{@$quotation->payment_terms}}</textarea>

                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-striped table-bordered" id="myTable">
                                            <thead>
                                            <tr>
                                                <th width="60%">Description</th>
                                                <th>Qty</th>
                                                <th>Price {{$quotation->customer->currency->symbol}}</th>
                                                <th>Line Total</th>
                                                <th>Action</th>

                                            </tr>
                                            </thead>
                                            <tbody id="acc_table">
                                                <?php $subTotal = 0; ?>
                                            @foreach($orders as $key=>$order)
                                                    <?php

                                                    $printingCheckOptions = json_decode($order->printing_option_check);
                                                    $productCost = json_decode($order->product_cost);
                                                    $shipmentCost = json_decode($order->shipment_cost);
                                                    $productData = json_decode($order->product_data);
                                                    $productData = get_object_vars($productData);
                                                    $qty = get_object_vars($productData["qty"]);
                                                    $sku_qty = json_decode($order->sku_qty);
                                                    $markUp = json_decode($order->markup);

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

                                                    $finishes = "";
                                                    foreach ($printingCheckOptions as $printingOption) {
                                                        foreach ($productData as $productDataKey => $pr_data) {
                                                            $pr_data = get_object_vars($pr_data);
                                                            foreach ($pr_data as $pr_data_key => $pr_data_val) {
                                                                if ($printingOption == $pr_data_key) {
                                                                    $finishes .= ucfirst($productDataKey) . ": " . $pr_data_val . " + ";
                                                                }
                                                            }
                                                        }
                                                    }
                                                    $finishes = rtrim($finishes, ' + ');

                                                    $tierIndex = (int)$checkBoxTier[$key] - 1;
                                                    $tier = $tiers[$tierIndex];
                                                    $subTotal += (float)$tier["totalCost"];
                                                    ?>
                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="quotation_detail_id[]"
                                                               value="{{$order->id}}">
                                                        <input type="text" id="heading" readonly required
                                                               class="form-control" value="{{$order->project_name}}"
                                                               name="heading[]" autocomplete="off"
                                                               placeholder="Enter heading">
                                                        <textarea readonly rows="4" class="form-control" name="detail[]"
                                                                  placeholder="Enter Detail">{{$finishes}}</textarea>
                                                    </td>
                                                    <td>
                                                        <input readonly type="number" step="any" required
                                                               class="form-control qty" value="{{$tier["qty"]}}"
                                                               name="unit_quantity[]" id="unit_quantity"
                                                               placeholder="Enter Quantity">
                                                    </td>
                                                    <td>
                                                        <input type="number" readonly min="0" step="any" required
                                                               class="form-control unit_price"
                                                               value="{{$tier["unitCost"]}}"
                                                               name="unit_price[]" id="unit_price"
                                                               placeholder="Enter Unit Price">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="any" readonly
                                                               class="form-control line_total"
                                                               value="{{$tier["totalCost"]}}" name="line_total[]"
                                                               id="line_total" placeholder="Line Total">
                                                        <input type="hidden" step="any" readonly class="form-control"
                                                               value="{{$order->id}}" name="detailid[]">
                                                    </td>
                                                    <td>
                                                    </td>

                                                </tr>
                                            @endforeach

                                            </tbody>
                                            <tr>
                                                <td><h4 class="float-right">Sub Total</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td><input readonly class="form-control"
                                                           value="{{$subTotal}}" name="sub_total"
                                                           id="sub_total"></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Discount</h4></td>
                                                <td><input type="number" readonly class="form-control" id="discount_val"
                                                           value="0" placeholder="0.00">
                                                </td>
                                                <td></td>
                                                <td><input class="form-control" readonly name="discount_amount"
                                                           value="0" id="discount_amount">
                                                </td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Total</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control" value="0" readonly name="total"
                                                           id="total" value="{{$subTotal}}"></td>
                                                <td>$</td>
                                            </tr>

                                        </table>
                                    </div>
                                </div>




                                <div class="col-md-12">
                                    <input type="hidden" id="check" name="order_query_quote" value="">
                                    <button id="submit-button" type="submit"
                                            class="btn btn-success">{{ __('Create Estimate Invooice') }}</button>

                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')

    <script>


        $(document).on('keyup click', function (e) {
            var total = 0;
            $('#acc_table tr').each(function () {
                var qty = 0;
                var price = 0;
                var ans = 0;
                $(this).find('.qty').each(function () {
                    qty = $(this).val();
                });
                $(this).find('.unit_price').each(function () {
                    price = $(this).val();
                });
                ans = qty * price;
                $(this).find('.line_total').each(function () {
                    $(this).val(ans.toFixed(2));
                });
            });
            linetotal();
        });

        function linetotal() {
            var sub_total = 0;
            var val = 0;
            $('.line_total').each(function () {
                val = $(this).val();
                sub_total = sub_total + parseFloat(val);
            });
            $('#sub_total').val(sub_total.toFixed(2));
            var tax = $('#tax').val();
            var discount_val = $('#discount_val').val();
            $('#discount_amount').val(discount_val);
            if (tax > 0) {
                var total = parseFloat(sub_total) + parseFloat(tax);
                total = total - discount_val;
            } else {
                var total = sub_total;
                total = total - discount_val;
            }
            $('#total').val(total.toFixed(2));
        }

        $(document).ready(function () {
            var total = 0;
            $('tr').each(function () {
                var qty = 0;
                var price = 0;
                var ans = 0;
                $(this).find('.qty').each(function () {
                    qty = $(this).val();
                });
                $(this).find('.unit_price').each(function () {
                    price = $(this).val();
                });
                ans = qty * price;
                $(this).find('.line_total').each(function () {
                    $(this).val(ans.toFixed(2));
                });
            });
            linetotal();
        });
        $("#myForm").submit(function (event){
            event.preventDefault();
            const proceed = confirm("Are you sure you want to proceed?");
            if (proceed){
                document.getElementById("submit-button").setAttribute("disabled", true);
                $(this).unbind().submit()
            }
        })
        function showLoader() {
            body.style.pointerEvents = "none";
            body.style.opacity = "0.5";
            customLoader.style.display = "block"
        }
    </script>



@stop

