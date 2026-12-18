@extends('voyager::master')
@php  @$combination=new App\Models\MylarProductionCombination(); @endphp

@can('browse',@$combination)

    @section('page_header')
        <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">
        <style>
            /*.tooltip {*/
            /*    position: relative;*/
            /*    display: inline-block;*/
            /*    border-bottom: 1px dotted black;*/
            /*}*/
            :checked + label a:before {
                content: "✓";
                /*background-color: green;*/

                font-size: 220%;
                transform: scale(2);
                position: absolute;
                z-index: 1;
                margin-left: 57px;
                margin-top: 35px;
            }

            .tooltiptext {
                visibility: hidden;
                width: 120px;
                background-color: black;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px 0;

                /* Position the tooltip */
                position: absolute;
                z-index: 1;
            }

            .toolmain:hover .tooltiptext {
                visibility: visible;
            }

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

            .input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .font-weight-bold {
                font-weight: 500 !important;
                display: block;
                /* font-size: 14px; */
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="checkbox"][id^="cb"] {
                display: none;
            }

            .check_img > ul > li > label {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label:before {
                background-color: white;
                color: white;
                content: " ";
                display: block;
                border-radius: 50%;
                border: 1px solid grey;
                position: absolute;
                top: -5px;
                left: -5px;
                width: 25px;
                height: 25px;
                text-align: center;
                line-height: 28px;
                transition-duration: 0.4s;
                transform: scale(0);
            }

            label img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label {
                border-color: #ddd;
            }

            :checked + label:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label img {
                transform: scale(0.9);
                box-shadow: 0 0 5px #333;
                z-index: -1;
            }

            .pms_input {
                width: 75%;
                display: inline;
                height: 28px;
                border-radius: 5px;
            }

            .pms_chk {
                width: 12%;
                display: inline;
            }

            .select2-container--default .select2-results__option[aria-disabled=true] {
                color: white;
                background-color: #ccc;
            }

            .table {
                width: 100%;
                max-width: 100%;
                margin-bottom: 0px;
            }

            .row {
                margin-right: 0px;
                margin-left: 0px;
            }

            .row > [class*=col-] {
                margin-bottom: 0px;
            }

            .image-container {
                position: relative;
            }

            .tick-overlay {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                opacity: 1;
            }

            .limain {

                margin: 34px;
                list-style-type: none;
                display: flex;
                margin-left: 0px;
            }

            img {
                margin-left: 7px;
            }
        </style>
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-7" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                        Mylar Production Combinations
                    </p>

                </div>
                <div class="col-md-5" style="margin-bottom: 0px">
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                                ×
                            </button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">


                            <div class="table-responsive">
                                <table id="example" class="table table-hover">
                                    <thead>
                                    <tr>


                                        <th>
                                            URL No
                                        </th>
                                        <th>
                                            Order No
                                        </th>
                                        <th>
                                            ERP Invoice
                                        </th>
                                        <th>
                                            ICBC Invoice
                                        </th>
                                        <th>
                                            Product Type
                                        </th>
                                        <th>
                                            Finishes
                                        </th>
                                        <th>
                                            Micron
                                        </th>
                                        <th>
                                            No. of SKU
                                        </th>
                                        <th>
                                            QTY
                                        </th>
                                        <th>
                                            Area
                                        </th>
                                        <th>
                                            Weight
                                        </th>
                                        <th>
                                            L
                                        </th>
                                        <th>
                                            W
                                        </th>
                                        <th>
                                            H
                                        </th>
                                        <th>
                                            G
                                        </th>
                                        <th>
                                            D
                                        </th>
                                        <th>
                                            Quote Unit Price
                                        </th>
                                        <th>
                                            Quote total Price
                                        </th>
                                        <th>
                                            Unit Cost ¥
                                        </th>
                                        <th>
                                            Total invoiced Cost ¥
                                        </th>


                                        {{--                                        <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>--}}
                                    </tr>
                                    </thead>
                                    <tbody>

                                    @if(count($combination_details)>0)
                                        @foreach($combination_details as $combination)
                                            @if(isset($combination->mylarProduction->temp))
                                                {{--                                                                                        @dd($combination,$combination->usCustomerOrder)--}}
                                                @php
                                                    $customer_order_detil=json_decode(@$combination->usCustomerOrder->inv_detail->json);
                                                    $weight=weight_calculate_single_detail($customer_order_detil);
    //                                                dd($customer_order_detil->us_orderdel_img->name);
                                                @endphp
                                                @if($customer_order_detil)

                                                    <tr id="myTable">

                                                        <td>
                                                            {{@$combination->order_id}}
                                                        </td>
                                                        <td>

                                                            {{@$combination->usCustomerOrder->ref_order_id}}
                                                        </td>

                                                        <td>
                                                            {{@$combination->usCustomerOrder->inv_detail->invoice_id}}
                                                        </td>
                                                        <td>
                                                            {{@$combination->icbc_invoice_no}}
                                                        </td>
                                                        <td>

                                                            {{@$customer_order_detil->us_orderdel_img->img_name}}
                                                        </td>

                                                        <td>
                                                            {{@$combination->mylarProduction->temp}}
                                                        </td>
                                                        <td>

                                                            {{@$combination->mylarProduction->micron}}
                                                        </td>
                                                        @php
                                                            if(isset($combination->usCustomerOrder->sku_name))
                                                                {

                                                                   $a=json_decode($combination->usCustomerOrder->sku_name);

                                                                }
                                                            else{
                                                                       $a=[];
                                                            }
                                                        @endphp
                                                        <td>
                                                            {{@str_pad((count($a)), 4, '0', STR_PAD_LEFT)}}
                                                        </td>
                                                        @php
                                                            if(isset($combination->usCustomerOrder->sku_qty))
                                                                {
                                                                   $a=json_decode($combination->usCustomerOrder->sku_qty);


                                                                }
                                                            else{
                                                                       $a=[];
                                                            }
                                                        @endphp


                                                        <td>{{array_sum($a)}}                                                </td>
                                                        <td>
                                                            {{@$customer_order_detil->area}}
                                                        </td>


                                                        <td>
                                                            {{@$customer_order_detil->weight}}
                                                        </td>
                                                        @php
                                                            $dim_name=json_decode(@$customer_order_detil->us_orderdel_img->dimension_name);
                                                            $dim_val=json_decode(@$customer_order_detil->dimension);

                                                        @endphp
                                                        <td>
                                                            @if($dim_name)

                                                                @if(in_array('L', @$dim_name))
                                                                    @php
                                                                        $key=array_search('L', $dim_name);
                                                                    @endphp
                                                                    {{$dim_val[$key]}}
                                                                @endif
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($dim_name)
                                                                @if(in_array('W', @$dim_name))

                                                                    @php
                                                                        $key=array_search('W', $dim_name);
                                                                    @endphp
                                                                    {{$dim_val[$key]}}
                                                                @endif
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($dim_name)
                                                                @if(in_array('H', @$dim_name))
                                                                    @php
                                                                        $key=array_search('H', $dim_name);
                                                                    @endphp
                                                                    {{$dim_val[$key]}}
                                                                @endif
                                                            @endif
                                                        </td>

                                                        <td>
                                                            @if($dim_name)
                                                                @if(in_array('G', @$dim_name))
                                                                    @php
                                                                        $key=array_search('G', $dim_name);
                                                                    @endphp
                                                                    {{$dim_val[$key]}}
                                                                @endif
                                                            @endif
                                                        </td>

                                                        <td>
                                                            @if($dim_name)
                                                                @if(in_array('D', @$dim_name))
                                                                    @php
                                                                        $key=array_search('D', $dim_name);
                                                                    @endphp
                                                                    {{$dim_val[$key]}}
                                                                @endif
                                                            @endif
                                                        </td>
                                                        @php
                                                            $order_qty=@$combination->usCustomerOrder->sku_qty;
                                                            if($order_qty==$customer_order_detil->sku_qty1){
                                                                $selected_sku_cost='price1';
                                                                $selected_sku_unit_cost='unit_cost1';
                                                            }elseif ($order_qty==$customer_order_detil->sku_qty2)
                                                            {
                                                                $selected_sku_cost='price2';
                                                                $selected_sku_unit_cost='unit_cost2';
                                                            }elseif ($order_qty==$customer_order_detil->sku_qty3)
                                                            {
                                                                $selected_sku_cost='price3';
                                                                $selected_sku_unit_cost='unit_cost3';
                                                            }


                                                        @endphp
                                                        <td>
                                                            @if(isset($customer_order_detil->$selected_sku_unit_cost))
                                                                {{@$customer_order_detil->$selected_sku_unit_cost}}
                                                            @else
                                                                @dd($customer_order_detil)
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if(isset($customer_order_detil->$selected_sku_cost))
                                                                {{@$customer_order_detil->$selected_sku_cost}}
                                                            @else
                                                                @dd($customer_order_detil)
                                                            @endif

                                                        </td>


                                                        <td>
                                                            @php
                                                                $toatal_qty=array_sum($a);
                                                                if($toatal_qty==0){
                                                                    $unit_price=0;
                                                                }else{
                                                                    $unit_price=$combination->price/$toatal_qty;
                                                                }

                                                            @endphp
                                                            {{@$unit_price}}
                                                        </td>
                                                        <td>
                                                            {{$combination->price}}
                                                        </td>


                                                    </tr>

                                                @endif
                                            @endif
                                        @endforeach
                                    @endif
                                    </tbody>
                                </table>
                            </div>


                        </div>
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

        $('.imgclassmain').click(function () {
            var img = $(this).data('id');
            alert(img);
            // $('.tick-overlay').css('opacity', 0);

            // Show the tick overlay for the clicked image
            var dataId = $(this).data('id');
            $(this).closest('li').find('.imgclass').prop("checked", true);
            // $('.imgclass').prop("checked", true);
            // $(this).closest('li').find('imgclass').attr('checked', 'checked');
            $('#imageid').val(img);

        });


        $('#closeform').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var numbers = button.data('numbers'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Share this PDF on WhatApp ');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)
            $('.number').empty();
            $.each(numbers, function (index, value) {
                console.log(value)
                $('.number').append(`<div class="checkbox">` +
                    `<label><input type="checkbox" checked name="contact_id[]" value="${value.number.mobile_no}">${value.number.contact_name}</label>` +
                    `</div>`);
            });

            // modal.find('.modal-body #numbers').val(numbers);
        });
        $('#send_to_production').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Send for Production');
            modal.find('.modal-body #order_id').val(id);
            // console.log(numbers)


            // modal.find('.modal-body #numbers').val(numbers);
        });
        $('#del').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Delete This  Order ' + ref_no + '');
            modal.find('.modal-body #order_id').val(id);
            // modal.find('.modal-body #email').val(email);
            // modal.find('.modal-body #customer_email').val(customer_email);
        });

        $('#proforma_invoice').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var email = button.data('email'); // Extract info from data-* attributes
            var customer_email = button.data('customer_email'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Send This  ' + ref_no + ' For Approval');
            modal.find('.modal-body #bill_id').val(id);
            modal.find('.modal-body #email').val(email);
            modal.find('.modal-body #customer_email').val(customer_email);
        });
        $('#approve_by_customer').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            var quotation_id = button.data('quotation_id'); // Extract info from data-* attributes
            var ref_no = button.data('ref_no'); // Extract info from data-* attributes
            var title = button.data('title'); // Extract info from data-* attributes


            var modal = $(this);
            modal.find('.modal-title').text('Are you sure This ' + title + ' ' + ref_no + ' is approved by customer?');
            modal.find('.modal-body #quotation_id').val(quotation_id);
        });
        $(document).ready(function () {
            $('.deleteCustom').click(function () {
                var id = $(this).attr('dataid');
                $('#deleteid').val(id);
                $('#myModal').modal('show');
            });
        })
        $(document).ready(function () {
            $('#create_us_customer').click(function () {
                $('#myModal').modal('show');
            });
        })
    </script>
    <script type="text/javascript" href="https://cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js"></script>



    //extra
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

    <script>
        //         $(document).ready(function () {
        //             $('.example-table').DataTable({
        //                 "order": false,
        //                 "pageLength": 500,
        //                 dom: 'Bfrtip',
        //                 buttons: [
        //                     'copy', 'csv', 'excel', 'pdf', 'print'
        //                 ]
        // //                "order": [[ 3, "desc" ]]
        //             });
        //         });
        $(document).ready(function () {
            $('#example').DataTable({
                paging: false,
                dom: 'Bfrtip',
                buttons: [
                    'copy', 'csv', 'excel', 'pdf', 'print'
                ]
                // "order": false,
                // "pageLength": 100
//                "order": [[ 3, "desc" ]]
            });
        });
    </script>
    <script>
        $(document).ready(function () {
            $("#myInput").on("keyup", function () {
                var value = $(this).val().toLowerCase();
                $("#myTable tr").filter(function () {
                    $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1)
                });
            });
        });
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });

    </script>

@stop
