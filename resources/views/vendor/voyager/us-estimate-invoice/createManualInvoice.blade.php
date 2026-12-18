@extends('voyager::master')
@php  $jobcardss=\App\Models\UsEstimateInvoice::first();
if ($jobcardss == null){
          $jobcardss = App\Models\ExpenseHead::first();
      }
      @endphp
@can('add',$jobcardss)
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
        Add Manual Invoice
    </p>

@stop

@section('content')
{{--    @dd('as');--}}
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-1"></div>
            <div class="col-md-10">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/us-estimate-invoice')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body " id="main_body" >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Customer Invoice &nbsp;&nbsp;&nbsp;

                            </legend>
                            <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Invoice#:<span class="color">*</span></label>
                                    <h4>{{sprintf('%04d',$maxId+1)}}{{'-'}}{{date('Y-m')}}</h4>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                    <div>
                                        @php
                                            echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$maxId+1)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                        @endphp
                                    </div>
                                </div>
                            </div>
                            </div>
                            <div class="row">
{{--                                @dd($customers);--}}

                                <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Select Customer:<span class="color">*</span></label>
                                    <select class="form-control select2 customer" required name="customer_id">
                                        <option readonly value="">Select One</option>

                                        @foreach($customers as $customer)
                                            <option data-customer_ship_to="{{$customer->customer_ship_to}}"
                                                    value="{{$customer->id}}"
                                                    data-currency="{{$customer->currency}}">{{$customer->company_name}} - {{$customer->name}}
                                                <span style="font-weight: bold;margin-right: 10px">({{$customer->address}} , {{$customer->street}} , {{$customer->city}}, {{$customer->state}}, {{$customer->zipcode}})</span>
                                            </option>                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Select Ship To:<span class="color">*</span></label>
                                        &nbsp;&nbsp; <label style="margin-bottom: 0px"><input type="checkbox" class="same_as" value="">&nbsp;Same as</label>
                                    <select class="form-control select2 ship_to" required name="ship_to">
                                        <option readonly value="">Select One</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label for="name"> Date:<span class="color">*</span></label>
                                    <input id="today" type="date" class="form-control" readonly name="date">
                                    <input  type="hidden" class="form-control" name="type" value="manual">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="sample" style="display: block;">Sample Invoice</label>
                                    <input type="hidden" name="sample" value="0">
                                    <label style="font-weight: normal; margin-top: 8px;">
                                        <input type="checkbox" id="sample" name="sample" value="1">
                                        &nbsp;This is a sample invoice
                                    </label>
                                </div>
                            </div>


                            <div class="row">
                                <div class="col-md-3 col-xs-3 col-sm-3">
                                    <label>Sales Representative</label>
                                    @if( Auth::user()->hasRole('admin') )
                                        <select class="form-control select2" name="sale_person" id="sale_person_select"
                                                required>
                                            <option readonly value="">Select One</option>
                                            @foreach($sale_represents as $sale_represent)
                                                <option
                                                    @if(@$customer_query->representative_id == $sale_represent->id) selected
                                                    @endif value="{{$sale_represent->name}}" data-action="{{@$sale_represent->id}}">{{$sale_represent->name}}</option>
                                            @endforeach

                                        </select>
                                        <input type="hidden" name="sale_representative_id" id="sale_representative_id">
                                    @else
                                        <input type="hidden" name="sale_person"  value="{{Auth::user()->name}}">
                                        <input type="hidden" name="sale_representative_id" id="sale_representative_id" value="{{Auth::user()->id}}">
                                        <input type="text" class="form-control" readonly
                                               value="{{Auth::user()->name}}">
                                    @endif
                                </div>
                                <div>

                            </div>
                            <div class="row">
                                <div class="col-md-12">
                                 <table class="table table-striped table-bordered" id="myTable">
                                <thead>
                                    <tr>
                                        <th width="60%">Description</th>
                                        <th>Qty</th>
                                        <th class="price">Price </th>
                                        <th>Line Total</th>
                                        <th>Action</th>

                                    </tr>
                                </thead>
                                <tbody id="acc_table">
                                <tr >
                                    <td>
                                        <input type="text" id="heading" required class="form-control" name="heading[]" autocomplete="off" placeholder="Enter heading">
                                        <textarea  class="form-control" name="detail[]" placeholder="Enter Detail"></textarea>
                                    </td>
                                    <td>
                                        <input type="number" step="any" required class="form-control qty" name="unit_quantity[]" id="unit_quantity" placeholder="Enter Quantity">
                                    </td>
                                    <td>
                                        <input type="number" min="0" step="any" required class="form-control unit_price" name="unit_price[]" id="unit_price" placeholder="Enter Unit Price">
                                    </td>
                                    <td>
                                        <input type="number" step="any" required readonly class="form-control line_total" name="line_total[]" id="line_total" placeholder="Line Total">
                                    </td>
                                    <td>
                                        <button type="button" id="btn1" value="1" class="btn btn-success pull-right"><i class="voyager-plus"></i></button>
                                    </td>

                                </tr>

                                </tbody>
                                <tr>
                                    <td><h4 class="float-right">Sub Total</h4></td>
                                    <td></td>
                                    <td></td>
                                    <td><input readonly class="form-control" name="sub_total" id="sub_total" value="0.00"></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td><h4 class="float-right">Tax Rate</h4></td>
                                    <td><input type="number" class="form-control" id="tax_per" name="tax_per" value="" placeholder="0.00%"></td>
                                    <td></td>
                                    <td><input class="form-control" readonly name="tax" id="tax" value="0.00"></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td><h4 class="float-right">Discount</h4></td>
                                    <td><input type="number" class="form-control" id="discount_val" autocomplete="off" value="" placeholder="0.00"></td>
                                    <td></td>
                                    <td><input class="form-control" readonly name="discount_amount" id="discount_amount" value="0.00"></td>
                                    <td></td>
                                </tr>
                                <tr>
                                    <td><h4 class="float-right">Total</h4></td>
                                    <td></td>
                                    <td></td>
                                    <td><input class="form-control" readonly name="total" id="total" value="0.00"></td>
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

{{--                                            @for($i=0;$i<=0;$i++)--}}
{{--                                                @if($i == 0)--}}
{{--                                                    <tr>--}}
{{--                                                    <td>--}}
{{--                                                        <input type="text" id="terms" required class="form-control"--}}
{{--                                                               name="terms[]" autocomplete="off"--}}
{{--                                                               placeholder="Enter Terms">--}}
{{--                                                    </td>--}}
{{--                                                    <td>--}}
{{--                                                        <button type="button" id="add_term" value="1"--}}
{{--                                                                class="btn btn-success pull-right"><i--}}
{{--                                                                    class="voyager-plus"></i></button>--}}
{{--                                                    </td>--}}
{{--                                                    </tr>--}}
{{--                                                @else--}}
{{--                                                    <tr>--}}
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
{{--                                                    </tr>--}}
{{--                                                @endif--}}
{{--                                            @endfor--}}

{{--                                        </tbody>--}}
{{--                                    </table>--}}
{{--                                </div>--}}
{{--                            </div>--}}

                            <div class="modal fade" id="correction" style="display: none;">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true"></span></button>
                                            <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                                                <strong style="font-weight: bold">Note!</strong>  Are you sure you want to Approve This Bill.

                                            </h4>
                                        </div>
                                        <div class="modal-body" style="padding-top: 0px">
                                            <form action="{{url('admin/hr-advances/approve')}}" method="post" enctype="multipart/form-data">
                                                {{csrf_field()}}

                                                <input type="hidden" id="lb_id" name="labour_advance_id" value="">
                                                <input type="hidden"  name="status" value="3">

                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <table class="table table-hover"  >
                                                            <thead id="modal_header">
                                                            </thead>
                                                            <tbody id="modal_body">

                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button"  class="btn btn-default pull-left" data-dismiss="modal">Close</button>
                                                    <input type="submit" id="save_approval" name="close" value="Yes I'm Sure!" class="btn btn-primary">
                                                </div>
                                            </form>
                                        </div>

                                    </div>
                                    <!-- /.modal-content -->
                                </div>
                                <!-- /.modal-dialog -->
                            </div>


                            <button type="button" class="btn btn-info" id="saveandclose" data-toggle="modal" data-target="#correction" >
                                <span>Submit</span>
                            </button>
{{--                            <div class="col-md-12">--}}
{{--                                <input type="hidden" id="check" name="order_query_quote" value="">--}}
{{--                                <button type="submit" id="save" --}}{{--onClick="valthis()"--}}{{-- class="btn btn-primary generate save">{{ __('Generate') }}</button>--}}

{{--                            </div>--}}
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
            var open_payments = selection.data('open_payments');
// alert(open_payments);
//             alert(customer_ship_to);
//             alert(selection);

            var div=$('.ship_to');

           var modal_body=$('#modal_body');
           var modal_header=$('#modal_header');
            div.empty();
            modal_body.empty();
            modal_header.empty();

            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option  value=' + value.id + '>' + value.company_name + ' (' + value.address + ' ,' + value.street + ' ,' + value.city + ' ,' + value.state + ' ,' + value.zipcode + '</option>');
            });
            var sum=0;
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
                    `  ${value.amount}$` +
                    ` </td>` +
                    `<td>` +
                    `   <div class="custom-control custom-checkbox">` +
                    ` <input type="checkbox" class="custom-control-input approval_status" data-amountcheck="${value.amount}" value="${value.id}" id="" name="payment_id[]">` +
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

        $('#correction').on('show.bs.modal', function (event) {
            // console.log('model opened');
            var button = $(event.relatedTarget);// Button that triggered the modal
            // var id = button.data('id'); // Extract info from data-* attributes
            // var ref_no = button.data('ref_no'); // Extract info from data-* attributes




            var modal = $(this);
            modal.find('.modal-title').text('Are you sure you want to save');
            // modal.find('.modal-body #lb_id').val(id);
        });



        $('.same_as').on('click',(function () {
            if($(".same_as").is(':checked')){
               $('.ship_to').attr('disabled',true);
               $('.ship_to').empty();

            }else {
                $('.ship_to').attr('disabled',false);
            }
        }));




        $("#btn1").click(function(){

            var btn_val=  parseInt($('#btn1').val());
            // alert(btn_val)

            // alert('a')
            $("#acc_table").append("<tr>\n" +
                "                                    <td>\n" +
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

               var tax_per1=tax_per/100*sub_total;
               var discount_val= $('#discount_val').val();
                $('#discount_amount').val(discount_val);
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


        $(document).on('change','#sale_person_select',function(){
            var sale_rep_id=$(this).find('option:selected').attr('data-action');
            $('#sale_representative_id').val(sale_rep_id)
        })
        $('.customer').on('change',function (){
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
        document.querySelector("#expected_date").valueAsDate = new Date(date.getFullYear(), date.getMonth(), date.getDate() + 6);
    </script>
    <script>
        var totalcheck=0;

        $(document).on('click', '.approval_status', function() {
            if ($(this).prop("checked") == true) {
                var check=$(this).closest("tr").find(".approval_status").val();
                var data=$(this).closest("tr").find(".approval_status").data('amountcheck');
                totalcheck=totalcheck+data;
                console.log(totalcheck);
                $("#totalcheckedsum").html(totalcheck);

            }
else{

                var check=$(this).closest("tr").find(".approval_status").val();
                var data=$(this).closest("tr").find(".approval_status").data('amountcheck');
                totalcheck=totalcheck-data;
                console.log(totalcheck);
                $("#totalcheckedsum").html(totalcheck);
            }


        });
        $("#save_approval").click(function(event){
            var total=$("#total").val();

console.log(total,totalcheck);

    if (totalcheck <= total) {

    } else {
        alert("Payment Transaction Amount is Larger than Invoice Total")
        event.preventDefault();

    }


        });


    </script>
@stop
