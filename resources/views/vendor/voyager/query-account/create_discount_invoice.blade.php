@extends('voyager::master')
@php  $queryaccount=new App\QueryAccount(); @endphp
@can('browse',$queryaccount)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            .color{
                color: red;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;}
            label{
                color: black;
            }
            .chk{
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
            .btn_set{
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px 6px 7px;
            }
            #errmsg
            {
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
            .qtyss{
                color: green;
            }
            .table-striped{
                background: #f7f7f7!important;
            }.row>[class*=col-] {
                 margin-bottom: 0px!important;
             }.row {
                  margin-right: 0px!important;
                  margin-left:0px!important;
              }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit Invoice
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered" >
                        <!-- form start -->
                        <form action="{{url('admin/update_discount/'.$invoice->id)}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
{{--                            {{method_field('put')}}--}}
                            <div class="panel-body " id="main_body" >
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style="">Edit Invoice &nbsp;&nbsp;&nbsp;
                                    {{--                                <label class="radio-inline">--}}

                                    {{--                                    <input type="radio" required name="inv_type" @if($invoice->inv_type == 'commercial') checked @endif value="commercial" style="margin-top: 12px"><b style="font-size: 12px;font-weight: bold">Commercial Invoice</b>--}}
                                    {{--                                </label> <label class="radio-inline">--}}
                                    {{--                                    <input type="radio" name="inv_type" @if($invoice->inv_type == 'estimate') checked @endif value="estimate" style="margin-top: 12px" ><b style="font-size: 12px;font-weight: bold">Estimate Invoice</b>--}}
                                    {{--                                </label>--}}
                                </legend>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Customer invoice#:<span class="color">*</span></label>
                                            <h4>{{$invoice->inv_ref}}</h4>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                            <div>
                                                @php
                                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($invoice->inv_ref  , "C128",2,50) . '" alt="barcode"   />';
                                                @endphp
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{--@dd($customers[4]->currency->currency);--}}
                                <div class="row">


                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Sale Person:<span class="color">*</span></label>
                                            <input type="text" class="form-control" readonly value="{{$invoice->sale_person}}" name="sale_person">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">PO#:<span class="color">*</span></label>
                                            <input type="text" class="form-control" readonly value="{{$invoice->po_num}}" name="po_num">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Ship Via:<span class="color">*</span></label>
                                            <input type="text" class="form-control" readonly value="{{$invoice->ship_via}}" name="ship_via">
                                        </div>
                                    </div>



                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-striped table-bordered myTable" id="myTable">
                                            <thead>
                                            <tr>
                                                <th width="60%">Description</th>
                                                <th>Qty</th>
                                                <th class="price"></th>
                                                <th>Line Total</th>
                                                <th>Action</th>

                                            </tr>
                                            </thead>
                                            <tbody id="acc_table">
                                            {{--                                        @dd($invoice->invoice_detail)--}}
                                            @foreach($invoice->estimate_detail as $key=>$detail)
                                                <tr >
                                                    <td>
                                                        <input type="hidden" name="invoice_detail_id[]" value="{{$detail->id}}">
                                                        <input type="text" id="heading" required class="form-control" value="{{$detail->heading}}" readonly autocomplete="off" placeholder="Enter heading">
                                                        <textarea readonly class="form-control"  placeholder="Enter Detail">{{$detail->detail}}</textarea>
                                                        @php
                                                          $order_detail=json_decode($detail->json);
                                                          $enable=1;
                                                          @endphp

{{--                                                        @dd($order_detail);--}}
                                                        <table style="width: 100%">
                                                            <thead>
                                                            <tr >
                                                                <th>
                                                                    <div class="col-md-12">
                                                                        <div class="row ">

                                                                            <div class="col-md-6 col-xs-6 col-sm-6">
                                                                                <label>Sku Name</label>
                                                                            </div>
                                                                            <div class="col-md-6 col-xs-6 col-sm-6">
                                                                                <label>Quantity</label>
                                                                            </div>



                                                                        </div>
                                                                    </div>

                                                                </th>

                                                            </tr>

                                                            </thead>
                                                            <tbody class="appendsku">
                                                            @php
                                                                $sku1=json_decode($order_detail->sku_qty1);
                                                                $sku2=json_decode($order_detail->sku_qty2);
                                                                $sku3=json_decode($order_detail->sku_qty3);
                                                                $sku_name=json_decode($order_detail->sku_name);
                                                            @endphp
                                                            @foreach($sku_name as $keysku=>$dt1)
                                                                <tr @if($keysku!=0) class="countsku" @endif><td><div class="col-md-12">

                                                                            <div class="row">

                                                                                <div class="col-md-6 col-xs-6 col-sm-6">
                                                                                    <input type="text" readonly class="form-control sku_name" value="{{$sku_name[$keysku]}}" placeholder="Sku Name" @if($enable==1)  @else disabled  @endif>
                                                                                </div>
                                                                                @if($detail->unit_quantity==array_sum($sku1))
                                                                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                                                                        <input type="text"  class="form-control sku_qty1" value="{{$sku1[$keysku]}}" name="sku_qty[{{$detail->id}}][]" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                                                                    </div>
                                                                                @elseif($detail->unit_quantity==array_sum($sku2))
                                                                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                                                                        <input type="text"  class="form-control sku_qty1" value="{{$sku2[$keysku]}}" name="sku_qty[{{$detail->id}}][]" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                                                                    </div>
                                                                                @elseif($detail->unit_quantity==array_sum($sku3))
                                                                                    <div class="col-md-6 col-xs-6 col-sm-6">
                                                                                        <input type="text"  class="form-control sku_qty1" value="{{$sku3[$keysku]}}" name="sku_qty[{{$detail->id}}][]" placeholder="Tier 1" @if($enable==1)  @else disabled  @endif>
                                                                                    </div>
                                                                                @endif


                                                                            </div>

                                                                        </div></td></tr>
                                                            @endforeach

                                                            </tbody>
                                                        </table>

                                                    </td>
                                                    <td>
                                                        <input type="number" step="any" readonly required class="form-control qty" value="{{$detail->unit_quantity}}" name="unit_quantity[]" id="unit_quantity" placeholder="Enter Quantity">
                                                                                                      </td>
                                                    <td>
                                                        <input type="number" step="any" required class="form-control unit_price" value="{{$detail->unit_price}}" name="unit_price[]" id="unit_price" placeholder="Enter Unit Price">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="any" required readonly class="form-control line_total" value="{{$detail->line_total}}" name="line_total[]" id="line_total" placeholder="Line Total">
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
                                                <td><input readonly class="form-control" value="{{$invoice->sub_total}}" name="sub_total" id="sub_total" ></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                @php
                                                $tax=$invoice->tax ?? 0;

                                                @endphp


                                                <td><h4 class="float-right">Shipment Charges</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control" readonly name="tax" value="{{$tax}}" id="tax" ></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Discount</h4></td>
                                                <td><input type="number" class="form-control" id="discount_val" value="{{$invoice->discount_amount}}"  placeholder="0.00"></td>
                                                <td></td>
                                                <td><input class="form-control" readonly name="discount_amount" value="{{$invoice->discount_amount}}" id="discount_amount" ></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Total</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control"  value="{{$invoice->line_total}}" readonly name="total" id="total" value="0.00"></td>
                                                <td class="price2"></td>
                                            </tr>

                                        </table>
                                    </div>
                                </div>

                                {{--                            <div class="row">--}}
                                {{--                                <div class="col-md-6">--}}
                                {{--                                    <table class="table table-striped table-bordered" id="myTableTerm">--}}
                                {{--                                        <thead>--}}
                                {{--                                        <tr>--}}
                                {{--                                            <th width="700px">Add Terms</th>--}}
                                {{--                                            <th>Action</th>--}}
                                {{--                                        </tr>--}}
                                {{--                                        </thead>--}}
                                {{--                                        <tbody id="acc_table_term">--}}

                                {{--                                        @for($i=0;$i<=2;$i++)--}}
                                {{--                                            @if($i == 0)--}}

                                {{--                                                @foreach(json_decode($invoice->terms) as $key=> $term)--}}
                                {{--                                                <tr>--}}
                                {{--                                                    <td>--}}
                                {{--                                                        <input type="text" id="terms" required class="form-control" value="{{$term}}"--}}
                                {{--                                                               name="terms[]" autocomplete="off"--}}
                                {{--                                                               placeholder="Enter Terms">--}}
                                {{--                                                    </td>--}}
                                {{--                                                    <td>--}}
                                {{--                                                        @if($key==0)--}}
                                {{--                                                        <button type="button" id="add_term" value="1"--}}
                                {{--                                                                class="btn btn-success pull-right"><i--}}
                                {{--                                                                    class="voyager-plus"></i></button>--}}
                                {{--                                                        @else--}}
                                {{--                                                            <button type="button" value="1"--}}
                                {{--                                                                    class="btn btn-danger pull-right btnDeleteTerm"><i--}}
                                {{--                                                                        class="voyager-trash"></i></button>--}}
                                {{--                                                        @endif--}}
                                {{--                                                    </td>--}}
                                {{--                                                </tr>--}}
                                {{--                                                @endforeach--}}
                                {{--                                            @else--}}
                                {{--                                                <tr>--}}
                                {{--                                                    <td>--}}
                                {{--                                                        <input type="text" id="terms" required class="form-control"--}}
                                {{--                                                               name="terms[]" autocomplete="off"--}}
                                {{--                                                               placeholder="Enter Terms">--}}
                                {{--                                                    </td>--}}
                                {{--                                                    <td>--}}
                                {{--                                                        <button type="button" value="1"--}}
                                {{--                                                                class="btn btn-danger pull-right btnDeleteTerm"><i--}}
                                {{--                                                                    class="voyager-trash"></i></button>--}}
                                {{--                                                    </td>--}}
                                {{--                                                </tr>--}}
                                {{--                                            @endif--}}
                                {{--                                        @endfor--}}

                                {{--                                        </tbody>--}}
                                {{--                                    </table>--}}
                                {{--                                </div>--}}
                                {{--                            </div>--}}




                                <div class="col-md-12">
                                    <button type="submit"  {{--onClick="valthis()"--}}   class="btn btn-primary">{{ "Update"}}</button>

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
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });


        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
                document.activeElement.blur();
            }
        });

        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var customer_ship_to = selection.data('customer_ship_to');
            console.log(customer_ship_to)
            var div=$('.ship_to');
            div.empty();
            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
        });





        $('.same_as').on('click',(function () {
            if($(".same_as").is(':checked')){
                $('.ship_to').attr('disabled',true);
                $('.ship_to').empty();

            }else {
                $('.ship_to').attr('disabled',false);
                var selection = $('.customer option:selected');
                var customer_ship_to = selection.data('customer_ship_to');
                console.log(customer_ship_to)
                var div=$('.ship_to');
                div.empty();
                div.append('<option value="">Select One</option>');
                $.each(customer_ship_to, function( index, value ) {

                    div.append('<option value='+value.id+'>'+value.company_name+'</option>');
                });
            }
        }));

        $(document).ready(function (){
            if($(".same_as").is(':checked')){
                $('.ship_to').attr('disabled',true);
                $('.ship_to').empty();

            }else {
                $('.ship_to').attr('disabled',false);
            }
        });



        $("#btn1").click(function(){

            var btn_val=  parseInt($('#btn1').val());
            // alert(btn_val)

            // alert('a')
            $("#acc_table").append("<tr>\n" +
                "                                    <td>\n" +
                "                                       <input type=\"hidden\" name=\"invoice_detail_id[]\" value=\"\">\n" +
                "                                        <input type=\"text\" id=\"job_name\" required class=\"form-control\" name=\"heading[]\" autocomplete=\"off\" placeholder=\"Enter heading\">\n" +
                "                                        <textarea class=\"form-control\" required name='detail[]' placeholder=\"Enter Detail\"></textarea>\n" +
                "                                    </td>\n" +
                "                                    <td>\n" +
                "                                        <input type=\"number\" step=\"any\" required class=\"form-control qty\" name=\"unit_quantity[]\" id=\"unit_quantity\" placeholder=\"Enter Quantity\">\n" +
                "                                    </td>\n" +
                "                                    <td>\n" +
                "                                        <input type=\"number\" step=\"any\" required class=\"form-control unit_price\" name=\"unit_price[]\" id=\"unit_price\" placeholder=\"Enter Unit Price\">\n" +
                "                                    </td>\n" +
                "                                    <td>\n" +
                "                                        <input type=\"number\" step=\"any\" readonly required class=\"form-control line_total\" name=\"line_total[]\" id=\"line_total\" placeholder=\"Enter Unit Price\">\n" +
                "                                    </td>\n" +
                "                                    <td>\n" +
                "                                                <button type=\"button\" id=\"\" value=\"1\" class=\"btn btn-danger pull-right btnDelete\"><i class=\"voyager-trash\"></i> </button>\n" +
                "                                    </td>\n" +
                "\n" +
                "                                </tr>");
            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
        });

        $("#add_term").click(function(){

            var btn_val=  parseInt($('#add_term').val());
            // alert(btn_val)

            // alert('a')
            $("#acc_table_term").append("<tr>\n" +
                "                                    <td>\n" +
                "                                        <input type=\"text\" id=\"terms\" required class=\"form-control\" name=\"terms[]\" autocomplete=\"off\" placeholder=\"Enter Terms\">\n" +
                "                                    </td>\n" +

                "                                    <td>\n" +
                "                                                <button type=\"button\" id=\"\" value=\"1\" class=\"btn btn-danger pull-right btnDeleteTerm\"><i class=\"voyager-trash\"></i> </button>\n" +
                "                                    </td>\n" +
                "\n" +
                "                                </tr>");
            var selectorParant = $('select').select2();
            $('.acc_table').append(selectorParant);
        });






        $("#myTable").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();

        });
        $("#myTableTerm").on('click', '.btnDeleteTerm', function () {

            $(this).closest('tr').remove();

        });
        $(document).on('keyup click', function(e) {

            var total=0;
            $('#acc_table tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop

                var qty=0;
                var price=0;
                var ans=0;

                //     find the combat elements in the current row and sum it
                $(this).find('.qty').each(function () {
                    qty = $(this).val();
                    // alert(qty)

                });
                $(this).find('.unit_price').each(function () {
                    price = $(this).val();


                });

                ans=qty*price;



                $(this).find('.line_total').each(function () {
                    $(this).val(ans.toFixed(2));

                });




            });


            linetotal();




        });

        function linetotal() {
            var sub_total=0;
            var val=0;

            $('.line_total').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop



                val=$(this).val();

                sub_total=sub_total+ parseFloat(val);


            });
            $('#sub_total').val(sub_total.toFixed(2));


            var tax_per = $('#tax_per').val();
            var discount_val= $('#discount_val').val();
            $('#discount_amount').val(discount_val);
            var tax_per1=tax_per/100*sub_total;
            $('#tax').val(tax_per1.toFixed(2));
            if (tax_per > 0)
            {
                var total=parseFloat(sub_total)+ parseFloat(tax_per1);
                total=total - discount_val;
            }else {
                var total=sub_total;
                total=total - discount_val;
            }

            $('#total').val(total.toFixed(2));
            // var fifty_per_total=total/2;
            // $('#50per_total').val(fifty_per_total.toFixed(2));
        }
        $(document).ready(function(){


            var total=0;
            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop

                var qty=0;
                var price=0;
                var ans=0;

                //     find the combat elements in the current row and sum it
                $(this).find('.qty').each(function () {
                    qty = $(this).val();
                    // alert(qty)

                });
                $(this).find('.unit_price').each(function () {
                    price = $(this).val();


                });

                ans=qty*price;



                $(this).find('.line_total').each(function () {
                    $(this).val(ans.toFixed(2));

                });




            });


            linetotal();

        });
    </script>




    <script>
        $(document).ready(function() {
            $(document).change(function() {
                $('tr').each(function () {
                    if( $(this).find('#dropdown').val() == "METALIZED") {
                        $(this).find('#textInput').prop( "disabled", false );
                        $(this).find('#pattern').prop( "disabled", true );
                    } else {
                        $(this).find('#textInput').prop( "disabled", true );
                        $(this).find('#pattern').prop( "disabled", false );
                    }
                });
            });
        });
        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var currency = selection.data('currency');
            var country = selection.data('country');

            $('.price').text("Enter Amount " + "("+currency.symbol+")");
            $('.price2').text(currency.symbol);

            $('.placeholder_currency').attr('placeholder', 'Enter Amount in '+ currency.currency);
        });
        $(document).ready(function() {
            var selection = $(this).find('option:selected');
            var currency = selection.data('currency');
            var country = selection.data('country');

            $('.price').text("Enter Amount " + "("+currency.symbol+")");
            $('.price2').text(currency.symbol);

            $('.placeholder_currency').attr('placeholder', 'Enter Amount in '+ currency.currency);
        });
    </script>
    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}



    <script>
        document.querySelector("#today").valueAsDate = new Date();
        var date = new Date();

        //   date.setDate(date.getDate() - 30);
        document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 20);
    </script>

    <script>
        total2=0;
        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var customer_ship_to = selection.data('customer_ship_to');
            var open_payments = selection.data('open_payments');
            var div=$('.ship_to');
            var modal_body=$('#modal_body');
            var modal_header=$('#modal_header');

            div.empty();
            modal_body.empty();
            modal_header.empty();

            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
            var sum=0;
            total2=0;

            $.each(open_payments, function (index, value) {
                sum=sum+value.amount;
                console.log(sum)
                modal_body.append(`<tr>` +
                    `<td>` +
                    `${value.date}` +
                    `  </td>` +
                    `   <td>` +
                    `  ${value.reference_number}` +
                    `</td>` +

                    `  <td>` +
                    `  ${value.amount} $` +
                    ` </td>` +
                    `<td>` +
                    `   <div class="custom-control custom-checkbox">` +
                    ` <input type="checkbox"  class="custom-control-input approval_status" data-amountcheck="${value.amount}"    value="${value.id}" id="" name="payment_id[]" >` +
                    `<label class="custom-control-label"  for=""><span class="text-success check_status">Approved</span></label>` +
                    `</div>` +
                    `</td>` +

                    `</tr>`);

            });
            if(open_payments !='') {
                modal_header.append(' <tr><th>Date</th><th>Reference Number</th><th>Amount</th><th>Action</th></tr>');

                modal_body.append(`<tr>` +
                    `<td colspan="2">` +
                    `   Total` +
                    `  </td>` +
                    `   <td  >` +
                    sum +
                    `$</td>` +

                    // `  <td>` +
                    //
                    // ` </td>` +
                    `<td id="totalcheckedsum">$` +

                    `</td>` +

                    `</tr>`);
            }
        });
        $( document ).ready(function() {
            var selection = $(this).find('option:selected');
            var customer_ship_to = selection.data('customer_ship_to');
            var open_payments = selection.data('open_payments');
            var div=$('.ship_to');
            var modal_body=$('#modal_body');
            var modal_header=$('#modal_header');

            div.empty();
            modal_body.empty();
            modal_header.empty();

            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
            var sum=0;
            $.each(open_payments, function (index, value) {
                sum=sum+value.amount;

                var invoice=value.invoice_no;
                if(invoice!=null){
                    total2=total2+value.amount;

                }
                console.log(sum)
                modal_body.append(`<tr>` +
                    `<td>` +
                    `${value.date}` +
                    `  </td>` +
                    `   <td>` +
                    `  ${value.reference_number}` +
                    `</td>` +

                    `  <td>` +
                    `  ${value.amount} $` +
                    ` </td>` +
                    `<td>` +
                    `   <div class="custom-control custom-checkbox">`+
                    ` <input type="checkbox" class="custom-control-input approval_status"   data-amountcheck="${value.amount}" `+(invoice != null ? 'checked' : '') +` data-invoice="${invoice}" value="${value.id}" id="" name="payment_id[]">`+

                    `<label class="custom-control-label"  for=""><span class="text-success check_status">Approved</span></label>` +
                    `</div>` +
                    `</td>` +

                    `</tr>`);

            });
            if(open_payments !='') {
                // alert(sum);
                modal_header.append(' <tr><th>Date</th><th>Reference Number</th><th>Amount</th><th>Action</th></tr>');

                modal_body.append(`<tr>` +
                    `<td colspan="2">` +
                    `   Total` +
                    `  </td>` +
                    `   <td  >` +
                    sum +
                    `$</td>` +

                    // `  <td>` +
                    //
                    // ` </td>` +
                    `<td id="totalcheckedsum">$` +

                    `</td>` +

                    `</tr>`);
            }       });
        $('#correction').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            // var id = button.data('id'); // Extract info from data-* attributes
            // var ref_no = button.data('ref_no'); // Extract info from data-* attributes




            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to Send This  For Correction');
            // modal.find('.modal-body #lb_id').val(id);
        });
    </script>
    <script>


        $(document).on('click', '.approval_status', function() {
            if ($(this).prop("checked") == true) {
                var check=$(this).closest("tr").find(".approval_status").val();
                var data=$(this).closest("tr").find(".approval_status").data('amountcheck');
                total2=total2+data;
                console.log(total2);
                $("#totalcheckedsum").html(total2);

            }
            else{

                var check=$(this).closest("tr").find(".approval_status").val();
                var data=$(this).closest("tr").find(".approval_status").data('amountcheck');
                total2=total2-data;
                console.log(total2);
                $("#totalcheckedsum").html(total2);
            }


        });

        $("#save_approval").click(function(event){
            var total=$("#total").val();

            console.log(total,total2);

            if (total2 <= total) {
// alert('as');
            } else {
                alert("Payment Transaction Amount is Larger than Invoice Total")
                event.preventDefault();

            }


        });


    </script>
    <script>
        $(document).on('keyup', '.sku_qty1', function () {
            // alert('as');
            var sum = 0;
            $(this).closest("tbody").find('.sku_qty1').each(function (index) {
                var skun = $(this).val();
                sum = sum + parseInt(skun);
            });

            console.log(sum);
// alert(sum);
            var parentTableRow = $(this).parents('tr');

            // Update the value of the input field with the calculated 'sum'
            parentTableRow.find('.qty').val(sum);
        });
    </script>

@stop
