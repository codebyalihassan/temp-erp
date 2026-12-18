@extends('voyager::master')
@php  $jobcardss=App\Models\UsShipmentTracking::first(); @endphp
@can('edit',$jobcardss)

@section('css')


    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .new_item_error{
            border-color: red!important;
        }
        .filter {
            position: relative;
            width: 195px;
            height: 30px;
            border-radius: 5px;
            outline: none;
            padding: 5px;
            border: 1px solid lightblue;
        }

        .placeholder {
            position: absolute;
            left: 20px;
            top: 0px;
            background-color: white;
            padding: 0 20px;
        }

        .filter:focus ~ .placeholder,
        .filter:valid ~ .placeholder {
            display: none;
        }
        .changeInput {
            border: 1px inset #ccc;
        }
        .changeInput input {
            border: 0;
        }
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
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit  SHIPMENT DETAIL
    </p>

@stop

@section('content')
{{--    @dd($data->packing)--}}
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-2"></div>
            <div class="col-md-8">

                <div class="panel panel-bordered" >
                    <!-- form start -->
                    <form action="{{url('admin/us-shipment-tracking/'.@$data->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        @method('put')

                        <div class="panel-body " >
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Shipment Info
                                @php
                                    $linkedPackings = collect();
                                    if (\App\Models\UsShipmentTracking::pivotReady() && $data->relationLoaded('packingLists')) {
                                        $linkedPackings = $data->packingLists;
                                    } elseif ($data->packing) {
                                        $linkedPackings = collect([$data->packing]);
                                    }
                                @endphp
                                @if($linkedPackings->isNotEmpty())
                                    <span style="font-weight: bold">
                                        {{ $linkedPackings->map(fn($pl) => $pl->packing_ref)->implode(', ') }}
                                    </span>
                                @endif
                            </legend>
                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Select Shipment Type</label>


                                <select class="form-control select2 type" required name="type" disabled>
                                    <option readonly value="">Select One</option>
                                    <option data-id="10" @if($data->type=='dhl') selected @endif value="dhl">DHL Shipment Tracking</option>
                                    <option data-id="18" @if($data->type=='ups') selected @endif value="ups">UPS Shipment Tracking</option>
                                </select>

                            </div>

                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Customer  Name</label>


                                <select class="form-control select2 customer" required name="cname" disabled>
                                    <option readonly value="">Select One</option>
                                    @foreach($customer as $cust)
                                        <option  @if($data->customer_id==$cust->id) selected @endif value="{{$cust->id}}" data-currency="{{$cust->currency}}">{{$cust->company_name}}</option>
                                    @endforeach
                                </select>

                            </div>

                                <input  type="hidden" readonly value="{{$data->inv_no}}" class="form-control" name="inv_no">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Tracking #:<span class="color">*</span></label>

                                    <input  type="text" required id="track" value="{{$data->tracking_number}}"  class="form-control" name="tracking_number">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="font-weight-bold">Refrence:  (Optional)</label>
                                    <input  type="text"   class="form-control" value="{{$data->refrence}}" name="refrence">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="font-weight-bold">Expected Delivery Date <input type="checkbox" @if($data->exp_date_check=='1') checked @endif value="1" name="exp_date_check"></label>
                                    <input  type="date"   class="form-control" value="{{$data->exp_date}}" name="exp_date">

                                </div>
                            </div>
                            <div class="form-group  col-md-4" >

                                <label class="control-label" for="name">Select  Status</label>


                                <select class="form-control select2"  name="status" >
                                    <option value="0" @if((int)$data->status === 0) selected @endif>Transit</option>
                                    <option value="1" @if((int)$data->status === 1) selected @endif>Partial Delivered</option>
                                    <option value="2" @if((int)$data->status === 2) selected @endif>Dispute</option>
                                    <option value="3" @if((int)$data->status === 3) selected @endif>Delivered</option>
                                </select>

                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="font-weight-bold">Delivery Date</label>
                                    <input type="date" class="form-control" name="delivery_date"
                                           value="{{ $data->delivery_date ? date('Y-m-d', strtotime($data->delivery_date)) : '' }}">
                                    <small class="text-muted">Required when marking Delivered (defaults to today if empty).</small>
                                </div>
                            </div>

                            <div class="col-md-12">
                                <button id="save" type="submit" class="btn btn-primary save">{{ __('Update') }}</button>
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
        $(document).on('change','.type',function (){
// alert('as');
            $('#track').val("");
            var selection = $(this).find('option:selected');
            var id = selection.data('id');
        $('#track').attr({"maxlength":id});
        });



        $(document).click(function () {


            if( $('#po_number').val() == "" && $('#po_attachment').val() == "" )
            {
                // $('#submit').prop('disabled',true);
                // toastr.error('samwe ');
                // $('table#example input[type=checkbox]').attr('disabled',false);

                $('#po_number').prop('required',false); $('#po_attachment').prop('required',false);

            }
            else
            {
                $('#po_number').prop('required',true); $('#po_attachment').prop('required',true);


                console.log($('#po_attachment').val(),$('#po_number').val());
            }




        })


        $(document).on('keyup', function(e) {
            var joboption =$("#joboption").val()

            console.log('okk '+joboption)
            if (joboption == 2 ){
                ordersheet();
                calculate_item_sheet()
                sheetupsum();
                sheetqtysum();


            }else if(joboption == 1) {
                console.log('option1')
            }

        });



        $("input").keypress(function(){



            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                var ups = $(this).find('.ups').val();
                var sheet = $('#sheet_as_order').val();
                var ans=0;

                //     find the combat elements in the current row and sum it
                $(this).find('.ups').each(function () {
                    ups = $(this).val();
                    //  alert(sheet*ups)
                    if (!isNaN(ups) && ups.length !== 0) {

                        ans=sheet*ups;

                    }
                });

                //   alert(ans);
                $(this).find('.qtyss').val(ans);
                //set the value of currents rows sum to the total-combat element in the current row

            });
        });




    </script>
    <script>


        function show1(aval) {
            aval = 2;
            var unit_quantity = parseFloat($('#unit_quantity').val());
            var upsheet = parseFloat($('#up_on_sheet').val());
            var upsheets = sheetupsum();

            if (aval ==1) {

                alert(1)

                $("#myTable").find("input,button,textarea,select").attr("disabled", true);
                $('.hiddenDiv1_ed').prop( "disabled", true );
                $('#job_name').prop( "disabled", false );
                $("#job_name").attr("placeholder", "Enter Job Name").val("").focus().blur();
                $('#hiddenDiv1').hide();
                $('#hiddenDiv').show();
                $('.hiddenDiv_ed').prop( "disabled", false );
                console.log(aval);
                check =0;
                $("#myTable").find("tr:gt(2)").remove();
                $('#myTable').find('input').each(function(){
                    var defaultVal = $(this).data('default');
                    $(this).val("");
                });
                $('#result1').val('');
                $('#waste').val('');
                var temp =  divide(check,unit_quantity,upsheet)
                $('#sheet_as_order').val(temp);
                $('#result').val(temp);
            }

            else if(aval == 2)
            {
                $("#myTable").find("input,button,textarea,select").attr("disabled", false);
                $('.hiddenDiv_ed').prop( "disabled", true );
                $('#job_name').prop( "disabled", true );
                $('#job_name').val('');
                $("#job_name").attr("placeholder", 'Enter Combination Job Name Below ' ).val("").focus().blur();
                $('#hiddenDiv').hide();
                $('#hiddenDiv1').show();
                $('.hiddenDiv1_ed').prop( "disabled", false );

                console.log(aval);
                check=1;

                var temp =  divide(check,unit_quantity,upsheet,upsheets)
                $('#sheet_as_order').val(temp);
                $('#result').val(temp);


            }
            else {
                $('#hiddenDiv').hide();
                // $('.hiddenDiv').prop( "disabled", false );
                $('#hiddenDiv1').show();
                Form.fileURL.focus();
                console.log(aval);
                check=0;
            }
        }



        $(document).ready(function(){

//======================    =============================== my Work =================================================================

            //Stop save if error
            $('#save').click(function (){
                var errorExist =  $('.new_item_error').length
                if(errorExist>0){
                    $(this).attr('type','button')
                }else {
                    $(this).attr('type','submit')
                }
            })
            var trLength = $('#acc_table tr').length

            if (trLength>1){
                $('#joboptionId').val(2)
                $('#joboptiontxt').val('Combination')
            }else {
                $('#joboptionId').val(1)
            }

            //Remove red border
            $('#acc_table').on('input','.item_name',function (){
                $(this).removeClass('new_item_error')
                $(this).closest('tr').find('.selectChange').removeClass('new_item_error');
            })
            //Display Error on Duplicate product
            $('#acc_table').on('blur','.item_name',function (){

                var thiss = $(this);
                var new_item = $(this).val();
                var customer_id = $('#customer_id').val();
                var check = 0;

                if(check>0){
                    $(this).addClass('new_item_error');
                    $(this).closest('tr').find('.selectChange').addClass('new_item_error');
                }
            })

            // Input to select Convert


            //Remove Duplicate selected


            $('#acc_table').on('change','.customer_products', function (e) {

                var selectCurrent = $(this).val();
                var trIndex = $(this).closest('tr').index()

                var status=  eachtr(trIndex,selectCurrent)
                if (status == 1) {
                    $(this).children("option:selected").remove()
                }
            })

            // Add new item in select
            $('#acc_table').on('change','.customer_products',function (){
                var newItem = $(this).val()
                var td= $(this).closest('td');
                if(newItem== -1 ) {
                    var idIndex = $(this).closest('tr').index()
                    td.empty();

                    // $('#newItem'+idIndex).append('<input type="text" id="" name="item_name[]" placeholder="Enter Item Name" required class="form-control item_name filter "><span  class="placeholder">Double Tap  </span>')
                    td.append('<div class="input-group selectChangeDiv ">\n' +
                        '      <input type="text" id="" name="item_name[]"  style="border-right: 0px;" placeholder="Enter Item Name" required class="form-control item_name ">\n' +
                        '      <span style=" color: blue;background: transparent; border: 1px solid black; border-left: 0px;" class="input-group-addon selectChange">Double Click Here</span>\n' +
                        '    </div>')
                }
            })



            //Get Customer Prodcut on page load




            var noCombination =  $('.customer_products option').length
            // If combinaion No combination Item Exists





            var sum = 0;
            // show1(2)
            // $('#joboption').children('option:selected').val(2)
            // $('#joboption option[value="2"]').prop('selected', true);

            $('#acc_table').on('click','#btn2',function(){

                sheetupsum();
                $('#joboptiontxt').val('Combination')
                $('#joboptionId').val(2)

                $("#acc_table").append("<tr>\n" +
                    // "                            <td><input type=\"text\" name=\"item_name[]\" placeholder='Enter Item Name'  required class=\"form-control\"></td>\n" +
                    "                            <td><select name=\"item_name[]\" required id=\"\" class=\"form-control select2 customer_products\" >\n" +
                    "                                                <option value=\"\">Select One:<span class=\"color\">*</span></option>\n" +
                    "                                            </select></td>\n" +
                    "                            <td><input readonly type=\"text\" name=\"item_qty[]\" id=\"combi_qty_a\"  placeholder='Enter Qty' required class=\"form-control qtyss sumqty\"></td>\n" +
                    //                    "                            <td> <select class=\" select2 form-control \" name=\"items[]\" >\n" +

                    // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                    // "                            <td><input type=\"text\" name=\"board_type[]\"  required class=\"form-control\"></td>\n" +
                    "                            <td><input  id=\"upss\"type=\"number\" name=\"item_ups[]\"  required placeholder='Enter Up' class=\"form-control ups sumup\"></td>\n" +
                    "\n" +
                    "                     <td class=\"action pull-right\"><button style=\"margin-top: 0px\" class=\"btnDelete btn btn-danger\" > <i class=\"voyager-trash\"></i>  </button></td>    </tr>");

                // Customer Items when Add new item

                var selectorParant = $('select').select2({width:'100%'});
                $('.acc_table').append(selectorParant);

            });



            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                var ups = $(this).find('.ups').val();
                var sheet = $('#sheet_as_order').val();
                var ans=0;
                var sum=0;

                //     find the combat elements in the current row and sum it
                $(this).find('.ups').each(function () {
                    ups = $(this).val();
                    //  alert(sheet*ups)
                    if (!isNaN(ups) && ups.length !== 0) {

                        ans=sheet*ups;

                    }
                });







            });


            //jQuery("input[name='item_qty[]']").removeClass("qtyss");

            $("input[name=item_ups]").removeClass('ups');
            $("input[name=item_ups]").removeClass('sumup');


            // jQuery("input[name='item_qty[]']").addClass("qtyss");
            // $("input[name=item_qty]").addClass(sumqty);
            // $("input[name=item_ups]").addClass(ups);
            // $("input[name=item_ups]").addClass(sumup);
        });





    </script>

    <script>
        $("#myTable").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();
            var trCount = $('#acc_table tr').length;
            if (trCount==1){
                $('#joboptiontxt').val('Straight Upping')
                $('#joboptionId').val(1)
            }
            sheetupsum();
            sheetqtysum();
        });
    </script>



    <script>
        $(document).ready(function(){
            $('#result1').keyup(calculate);
            $('#cutoff').keyup(calculate);

            calculate();
        });
        function calculate()
        { alert('hh');
            // $('#a3').val($('#result1').val() * $('#cutoff').val() / $('#a5').val());
            var rslt = $('#result1').val()
            var cutof =$('#cutoff').val()
            var ans = rslt * cutof / 1000;
            $('#a3').val(ans)

        }
    </script>
    <script>
        $(document).ready(function(){
            $('#acc_table').on('input','.sumup',function (){
                sheetqtysum();
                sheetupsum();
            })
            $('#acc_table').on('input','.ups',function (){
                sheetqtysum();
                sheetupsum();
            })
            $("#hide_comb").click(function(){
                $("#p").hide();
                sheetqtysum();
                sheetupsum();
            });
            $("#show_comb").click(function(){

                $("#p1").show();
                $("#combi_ups_c_remarks").prop('required',true);
                $("#combi_up_c").prop('required',true);
                sheetqtysum();
                sheetupsum();
            });
            $("#hide_comb_c").click(function(){

                $('#combi_up_c').val(Math.floor(''));
                $('#combi_qty_c').val(Math.floor(''));
                $('#combi_ups_c_remarks').val('');

                sheetqtysum();
                sheetupsum();

                $("#p1").hide();
                $("#combi_ups_c_remarks").prop('required',false);
                $("#combi_up_c").prop('required',false);
            });
            $("#show_comb_d").click(function(){
                $("#p2").show();
                $("#combi_ups_d_remarks").prop('required',true);
                $("#combi_up_d").prop('required',true);
                sheetqtysum();
                sheetupsum();
            });
            $("#hide_comb_d").click(function(){
                $('#combi_up_d').val(Math.floor(''));
                $('#combi_qty_d').val(Math.floor(''));
                $('#combi_ups_d_remarks').val('');
                sheetqtysum();
                sheetupsum();
                $("#p2").hide();
                $("#combi_ups_d_remarks").prop('required',false);
                $("#combi_up_d").prop('required',false);
            });
            $("#show_comb_e").click(function(){
                $("#p3").show();
                $("#combi_ups_e_remarks").prop('required',true);
                $("#combi_up_e").prop('required',true);
                sheetqtysum();
                sheetupsum();
            });
            $("#hide_comb_e").click(function(){
                $('#combi_up_e').val(Math.floor(''));
                $('#combi_qty_e').val(Math.floor(''));
                $('#combi_ups_e_remarks').val('');
                sheetqtysum();
                sheetupsum();
                $("#p3").hide();
                $("#combi_ups_e_remarks").prop('required',false);
                $("#combi_up_e").prop('required',false);
            });
            $("#show_comb_f").click(function(){


                $("#p4").show();
                $("#combi_ups_f_remarks").prop('required',true);
                $("#combi_up_f").prop('required',true);
                sheetqtysum();
                sheetupsum();
            });
            $("#hide_comb_f").click(function(){
                $('#combi_up_f').val(Math.floor(''));
                $('#combi_qty_f').val(Math.floor(''));
                $('#combi_ups_f_remarks').val('');
                sheetqtysum();
                sheetupsum();
                $("#p4").hide();
                $("#combi_ups_f_remarks").prop('required',false);
                $("#combi_up_f").prop('required',false);
            });
        });





    </script>
    <script>
        $(document).ready(function() {

            $('#dropdown').change(function() {
                if( $(this).val() == "METALIZED") {
                    $('#textInput').prop( "disabled", false );
                } else {
                    $('#textInput').prop( "disabled", true );
                }
            });
            $('.hiddenDiv1_ed').prop("disabled",true);
            $('#hiddenDiv1').hide();
            $('#hiddenDiv').show();
            $('.hiddenDiv_ed').prop("disabled",false);

            $("#myTable").find("input,button,textarea,select").attr("disabled",true);

            check =0;

            var temp =  divide(check,unit_quantity,upsheet)
            $('#sheet_as_order').val(temp);
            $('#result').val(temp);




        });


    </script>
    {{--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>--}}
    <script>
        var x = 0;
        var y = 0;
        var check=0;
        $(document).ready(function() {
            show(2)
        })
        function show(aval) {
            aval =2;

            var unit_quantity = parseFloat($('#unit_quantity').val());
            var upsheet = parseFloat($('#up_on_sheet').val());
            var upsheets = sheetupsum();

            if (aval ==1) {


                $("#myTable").find("input,button,textarea,select").attr("disabled", true);
                $('.hiddenDiv1_ed').prop( "disabled", true );
                $('#job_name').prop( "disabled", false );
                $("#job_name").attr("placeholder", "Enter Job Name").val("").focus().blur();
                $('#hiddenDiv1').hide();
                $('#hiddenDiv').show();
                $('.hiddenDiv_ed').prop( "disabled", false );
                console.log(aval);
                check =0;
                $("#myTable").find("tr:gt(2)").remove();
                $('#myTable').find('input').each(function(){
                    var defaultVal = $(this).data('default');
                    $(this).val("");
                });
                $('#result1').val('');
                $('#waste').val('');
                var temp =  divide(check,unit_quantity,upsheet)
                $('#sheet_as_order').val(temp);
                $('#result').val(temp);
            }

            else if(aval == 2)
            {
                $("#myTable").find("input,button,textarea,select").attr("disabled", false);
                $('.hiddenDiv_ed').prop( "disabled", true );
                $('#job_name').prop( "disabled", true );
                $('#job_name').val('');
                $("#job_name").attr("placeholder", 'Enter Combination Job Name Below ' ).val("").focus().blur();
                $('#hiddenDiv').hide();
                $('#hiddenDiv1').show();
                $('.hiddenDiv1_ed').prop( "disabled", false );

                console.log(aval);
                check=1;

                var temp =  divide(check,unit_quantity,upsheet,upsheets)
                $('#sheet_as_order').val(temp);
                $('#result').val(temp);


            }
            else {
                $('#hiddenDiv').hide();
                // $('.hiddenDiv').prop( "disabled", false );
                $('#hiddenDiv1').show();
                Form.fileURL.focus();
                console.log(aval);
                check=0;
            }
        }



        function  divide ( check,quantity,upsheet,upsheets) {


            if(check == 0 && quantity )
            {
                return quantity/upsheet;

            }
            else if(check == 1)
            {
                return quantity/upsheets;
            }
            else
                return 0;



        }


        function  sheetqtysum() {


            var totalsum=0;
            $('.sumqty').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                }
            });


            $('#combi_qty').val(totalsum);
            return totalsum;



        }
        function  sheetupsum() {

            var totalsum=0;
            $('.sumup').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                }
            });


            $('#combi_up').val(totalsum);
            return totalsum;








        }

        function ordersheet()
        {
            var combi_qty_a = parseFloat($('#combi_qty_a').val());
            y = parseFloat($('#combi_up_a').val());
            var ans=combi_qty_a/y;
            console.log(x);
            $('#sheet_as_order').val(Math.floor(ans));

            return ans;
        }


        function calculate_item_sheet()
        {
            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                var ups = $(this).find('.ups').val();
                var sheet = $('#sheet_as_order').val();
                var ans=0;


                //     find the combat elements in the current row and sum it
                $(this).find('.ups').each(function () {
                    ups = $(this).val();
                    //  alert(sheet*ups)
                    if (!isNaN(ups) && ups.length !== 0) {

                        ans=sheet*ups;

                    }
                });
                $(this).find('.qtyss').val(ans);

            });
        }


        $('#up_on_sheet').on('change keyup',function (t) {
            var unit_quantity = parseFloat($('#unit_quantity').val());
            x = parseFloat($('#up_on_sheet').val());
            var ans=0;
            ans = parseFloat($('#waste').val());
            ans = ans + unit_quantity / x ;



            $('#sheet_as_order').val(unit_quantity/x);
            $('#result1').val(Math.floor(ans));

        })



        $('#combi_qty_a').on('change keyup',function (t) {
            ordersheet();

            var ans = parseFloat($('#waste').val());
            ans = ans + ordersheet();

            $('#result1').val(Math.floor(ans));

        })
        jQuery("input[name='item_ups[]']").on('change keyup',function (t) {
            ordersheet();
            calculate_item_sheet()
            sheetupsum();
            sheetqtysum();


            var ans = parseFloat($('#waste').val());
            ans = ans + ordersheet();

            $('#result1').val(Math.floor(ans));

        })



        $('#unit_quantity').on('change keyup',function (t) {
            var unit_quantity = parseFloat($('#unit_quantity').val());
            var combi_qty = parseFloat($('#combi_qty').val());
            var ans
            x = parseFloat($('#up_on_sheet').val());
            y = parseFloat($('#combi_up').val());
            ans = parseFloat($('#waste').val());
            ans = ans + unit_quantity / x ;

            calculate();


            console.log(x);
            if(check == 0 && x > 0) {
                $('#sheet_as_order').val(Math.floor(unit_quantity / x));


                $('#result1').val(Math.floor(ans));
            }
            else if(check == 1 && y > 0)
            {
                $('#sheet_as_order').val(Math.floor(combi_qty/y));
            }

        })



        $('form').change(function() {
            calculate();

        }).on('keyup',function() {
            calculate();
        });
        // .onkeyup (function() {
        //     calculate();
        // });
        $(document).ready(function(){
            $('#sheet_as_order').keyup(calculate);
            // $('.ups').keyup(calculate);
            $('#combi_up_c').keyup(calculate);
            $('#combi_up_d').keyup(calculate);
            $('#combi_up_e').keyup(calculate);
            $('#combi_up_f').keyup(calculate);
        });



        function calculate(e)
        {

            var sum=0;
            var up=0;

            //iterate through each row in the table

            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                var ups = $(this).find('.ups').val();
                var sheet = $('#sheet_as_order').val();
                var ans=0;


                //     find the combat elements in the current row and sum it
                $(this).find('.ups').each(function () {
                    ups = $(this).val();
                    //  alert(sheet*ups)
                    if (!isNaN(ups) && ups.length !== 0) {

                        ans=sheet*ups;

                    }
                });

                $(this).find('.qtyss').val(ans);

            });
            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                var ups = $(this).find('.ups').val();
                var sheet = $('#sheet_as_order').val();
                var ans=0;

                var qt=1;

                //     find the combat elements in the current row and sum it

                $(this).find('.sumqty').each(function () {
                    var qtyss = $(this).val();
                    if (!isNaN(qtyss) && qtyss.length !== 0) {
                        sum = sum + parseFloat(qtyss);
                    }
                });

                $('#combi_qty').val(sum);

            });

            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                var ups = $(this).find('.ups').val();
                var sheet = $('#sheet_as_order').val();
                var ans=0;



                //     find the combat elements in the current row and sum it

                $(this).find('.sumup').each(function () {
                    var qtyss = $(this).val();
                    if (!isNaN(qtyss) && qtyss.length !== 0) {
                        up = up + parseFloat(qtyss);
                    }
                });

                $('#combi_up').val(up);

            });



            // $('#combi_qty_b').val($('#sheet_as_order').val() * $('#combi_up_b').val() );
            // $('#combi_qty_c').val($('#sheet_as_order').val() * $('#combi_up_c').val() );
            // $('#combi_qty_d').val($('#sheet_as_order').val() * $('#combi_up_d').val() );
            // $('#combi_qty_e').val($('#sheet_as_order').val() * $('#combi_up_e').val() );
            // $('#combi_qty_f').val($('#sheet_as_order').val() * $('#combi_up_f').val() );
            // // console.log(#combi_qty_b);



        }


        //        $('.sumup').on('change keyup input',function (t) {
        //            alert('ok');
        //         sheetupsum();
        //
        //        })



        $('.unit_quantity').on('change keyup input',function (t) {
            var unit_quantity = parseFloat($('#unit_quantity').val());
            x = parseFloat($('#result').val());
            console.log(x);

            if(x > 0)
                $('#sheet_as_order').val(Math.floor(unit_quantity/ x));

        })


        // function show(aval1) {
        //     if (aval1 == "Draft") {
        //         hiddenDiv1.style.display='block';
        //         Form.fileURL.focus();
        //     }
        //     else
        //     {
        //         hiddenDiv1.style.display='none';
        //     }
        // }
        $(document).on('click','.form-check-input',function (){
            var check=0;
            var $gloss=$('input[name=gloss_uv_chk]');
            var $drip_off=$('input[name=drip_off_chk]');
            if ($gloss.is(':checked')){
                $drip_off.prop('checked',false)
            }else if($drip_off.is(':checked')) {
                $gloss.prop('checked',false)
                console.log('b')
                //check=1;
            }
        });
        $(document).ready( function($) {

            // Disable scroll when focused on a number input.


        });
    </script>




    {{--<script type="text/javascript">--}}
    {{--$('.sm').on('input','.prc',function(){--}}
    {{--var totalsum=0;--}}
    {{--$('.form-group .prc').each(function(){--}}
    {{--var inputval=$(this).val();--}}
    {{--if ($.isNumeric(inputval)) {--}}
    {{--totalsum +=parseFloat(inputval)--}}
    {{--}--}}
    {{--});--}}
    {{--$('#combi_qty').val(totalsum);--}}
    {{--})--}}
    {{--</script>--}}
    <script type="text/javascript">
        $('.sm_up').on('input','.prc_up',function(){
            var totalsum=0;
            $('.form-group .prc_up').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                }
            });
            $('#combi_up').val(totalsum);



        })
    </script>

    <script>
        $( "form" ).mousemove(function( event ) {

        });

        $('form').on('focus', 'input[type=number]', function(e) {
            $(this).on('wheel', function(e) {

                e.preventDefault();
            });
        });

        // Restore scroll on number inputs.
        $('form').on('blur', 'input[type=number]', function(e) {

            $(this).off('wheel');

        });

        // Disable up and down keys.
        $('form').on('keydown', 'input[type=number]', function(e) {
            if ( e.which == 38 || e.which == 40 )
                e.preventDefault();
        });

    </script>
    <script>
        // $('.someElement').prop('disabled', 'false');
    </script>
    <script type="text/javascript">
        $('.sx').on('input','.prc1',function(){
            var totalsum=0;
            $('.form-group .prc1').each(function(){
                var inputval=$(this).val();
                if ($.isNumeric(inputval)) {
                    totalsum +=parseFloat(inputval)
                }
            });
            $('#result1').val(totalsum);



        })
    </script>
    <script type="text/javascript">
        // $('td').on('input','.sumqty',function(){
        //     var totalsum=0;
        //     $('.form-group .prc1').each(function(){
        //         var inputval=$(this).val();
        //         if ($.isNumeric(inputval)) {
        //             totalsum +=parseFloat(inputval)
        //         }
        //     });
        //     $('#combi_qty').val("10");
        //
        //
        //
        // })




    </script>
    <script>

        // $(document).ready(function () {
        //     //called when key is pressed in textbox
        //     $("#combi_up_b").keypress(function (e) {
        //         //if the letter is not digit then display error and don't type anything
        //         if (e.which != 8 && e.which != 0 && (e.which < 48 || e.which > 57)) {
        //             //display error message
        //             $("#errmsg").html("Digits Only").show().fadeOut("slow");
        //             return false;
        //         }
        //     });
        // });
        //  today = new Date().toISOString().substr(0, 10);
        // document.querySelector("#today").value = today;
        // or...
        document.querySelector("#today").valueAsDate = new Date();
    </script>
    <script type="text/javascript">
        var public_var=''
        $(document).ready(function() {
            $('select[name="cname"]').on('change',function (){
                //  var selection = $(this).find('option:selected');
                //    var currency = selection.data('currency');
                //   var country = selection.data('country');
                // alert('a');
                //   $('.price').text("Enter Amount " + "("+currency.symbol+")");

            });

            $('select[name="cname"]').on('change', function() {
                var cid = $(this).val();
                // console.log(cid);
                console.log(cid);
                if(cid) {

                    var selection = $(this).find('option:selected');
                var currency = selection.data('currency');
                //console.log(currency.symbol)
                let symbol=currency.symbol;
                let mysymbol="in "+symbol;
                $('#symbol').html(mysymbol)


                    $.ajax({
                        url: public_var+'/admin/myform/ajax/'+cid,
                        type: "GET",
                        dataType: "json",
                        success:function(data) {


                            $('select[name="inv_no"]').empty();
                            $.each(data, function(key, value) {
                                $('select[name="inv_no"]').append('<option value="'+ value.id +'">'+ value.inv_ref + '   |  $'+ value.total + '</option>');
                            });
                            var selectorParant = $('select').select2();
                            $('select[name="inv_no"]').append(selectorParant);


                        }
                    });

                }else{
                    $('select[name="inv_no"]').empty();
                }

            });
        });

    </script>

@stop
