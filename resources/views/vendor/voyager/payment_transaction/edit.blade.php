@extends('voyager::master')
@php  $jobcardss=App\Models\PaymentTransaction::first(); @endphp
@can('edit',$jobcardss)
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

        .input[type="number"] {
            -moz-appearance: textfield;
        }
        .qtyss{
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

        .check_img > ul > li > input[type="radio"][id^="cb"] {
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
        }.pms_input{
             width: 75%;
             display: inline;
             height: 28px;
             border-radius: 5px;
         }
        .pms_chk{
            width: 12%;
            display: inline;
        }
        .select2-container--default .select2-results__option[aria-disabled=true] {
            color: white;
            background-color: #ccc;
        }.table {
             width: 100%;
             max-width: 100%;
             margin-bottom: 0px;
         }.row {
              margin-right: 0px;
              margin-left: 0px;
          }.row>[class*=col-] {
               margin-bottom: 0px;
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
        }
        .prog_set{
              padding-left: 0px;
              padding-right: 0px;
              padding-top: 1px;
              margin-bottom: 5px;
              margin-top: 4px;
          }
        .progress, .progress>.progress-bar, .progress .progress-bar, .progress>.progress-bar .progress-bar {
            border-radius: 7px;


        }
        #progress0{
            background-color: #0aacff;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Payment Transactions
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form role="form"
                          class="form-edit-add"
                          action="{{url('admin/payment-transactions/'.$transaction->id)}}"
                          method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <input type="hidden" name="_method" value="PUT">

                        <!-- CSRF TOKEN -->
                         @csrf
                        <div class="panel-body">


                            <!-- Adding / Editing -->

                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Transaction Number</label>
                                <span><h4>{{$transaction->ref_xid}}</h4></span>
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Tracking iD:</label>
                                <div>
                                    @php
                                        echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($transaction->ref_xid  , "C128",2,40) . '" alt="barcode"   />';
                                    @endphp
                                </div>
                            </div>
                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Customer  Name</label>


                                <select class="form-control select2 customer" required name="cname">
                                    <option readonly value="">Select One</option>
                                    @foreach($customer as $cust)
                                        <option value="{{$cust->id}}" {{($cust->id == $transaction->reference_id) ? 'Selected' : ''}} data-currency="{{$cust->currency}}" data-country="{{@$cust->country->country}}">{{$cust->company_name}}</option>
                                    @endforeach

                                </select>

                            </div>
                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Account Name</label>
                                <select class="form-control select2" required name="accountname">
                                    <option readonly value="">Select One</option>
                                    @foreach($account as $act)
                                        <option value="{{$act->id}}" {{($act->id == $transaction->account_id) ? 'Selected' : ''}}>{{$act->account_holder}}     !! {{$act->account_number}}</option>
                                    @endforeach

                                </select>
                            </div>
                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Invoice No</label>
                                <select name="inv_no" class="form-control" required>
                                    @foreach($invoice_filter as $filter)
                                        <option value="{{$filter->id}}" {{($filter->id == $transaction->invoice_no) ? 'Selected' : ''}}>{{$filter->inv_ref}} !! Total Amount  {{$filter->total}}$</option>
                                    @endforeach
                                </select>

                            </div>
                            <div class="form-group  col-md-3" >
                                <label class="control-label" >Refrence Numer</label>
                                <input  type="text" class="form-control" name="refrense_no" value="{{$transaction->reference_number}}">
                            </div>
                            <div class="form-group  col-md-3" >
                                <label class="control-label currency" >Enter Amount</label>
                                <input  type="number" class="form-control placeholder_currency" step="any" name="amount" placeholder="Please Enter Amount" value="{{$transaction->amount}}">
                            </div>


                            {{--                            @dd(date('d-m-Y', strtotime($transaction->date)));--}}
                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Enter Date</label>
                                <input  type="date" class="form-control" name="date"  value="{{date('Y-m-d', strtotime($transaction->date))}}">
                            </div>

                            <div class="form-group  col-md-6 fire" id="fire" data-dir="payment-transactions">

                                <label class="control-label" for="name">Image</label>

                                <img src="{{$transaction->proof}}" style="max-width:200px; height:auto; clear:both; display:block; padding:2px; border:1px solid #ddd; margin-bottom:10px;">
                                <div class="progress  col-md-6 prog_set" id="">
                                    <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                                  id='progressBar'></progress>  
                                </div>
                                <input id="po_attachment" type="file" class="form-control firebase-upload-file" accept="image/*"  name="">
                                <!-- Paste input field (like WhatsApp) -->
                                <input type="text" class="form-control file-text-input"
                                    placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                    autocomplete="off">
                                <input type="hidden" name="img" id="upic0" class="image-url-input" value="{{@$transaction->proof}}">

{{--                                <div data-field-name="name">--}}
{{--                                    <a href="#" class="voyager-x remove-single-image" style="position:absolute;"></a>--}}
{{--                                    --}}
{{--                                </div>--}}
{{--                                <input type="file" name="img" accept="image/*">--}}


                            </div>
                            <!-- GET THE DISPLAY OPTIONS -->


                            <!-- GET THE DISPLAY OPTIONS -->





                            <!-- GET THE DISPLAY OPTIONS -->

                            <!-- GET THE DISPLAY OPTIONS -->


                        </div>


                        <div class="panel-footer">
                            <button type="submit" id="save" class="btn btn-primary save">Save</button>
                        </div>
                    </form>



                </div>
            </div>
        </div>
    </div>

    <!-- End Delete File Modal -->


    <!-- Javascript Libs -->



    <!-- End Image Modal -->

    <!-- End Delete File Modal -->

    <!-- Move Files Modal -->

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
{{--    <script src="http://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>--}}

    <script>
        $('.customer').on('change',function (){
            currency($(this))
        });

        function currency(thiss){
            var selection = thiss.find('option:selected');
            var currency = selection.data('currency');
            var country = selection.data('country');

            $('.currency').text("Enter Amount " + "("+currency.symbol+")");
            $('.placeholder_currency').attr('placeholder', 'Enter Amount in '+ currency.currency);
        }
        $(document).ready(function(){
            currency($(this))
            $("select.dimension").change(function(){

                // JSON.parse(first);
                var x = 1;
                var radioValue = $(".dimension").val();
                // alert(radioValue);
                $("#delRow").empty();
                $("#newRow").empty();

                var html = '';

                while (x<=radioValue){

                    html += '<div class="col-md-1"> Dimension '+x+' <label class="checkbox-inline"></label> <input type="text" name="dimension_name[]" value="" class="form-control"> </div>';

                    x++;

                }
                $('#newRow').append(html);


            });


        });



    </script>
<script type="text/javascript">
    $(document).ready(function() {
        var public_var='/app-print247/public'
        $('select[name="cname"]').on('change', function() {
            var cid = $(this).val();
            // console.log(cid);
            console.log(cid);

            if(cid) {
                $.ajax({
                    url: public_var+'/admin/myform/ajax/'+cid,
                    type: "GET",
                    dataType: "json",
                    success:function(data) {


                        $('select[name="inv_no"]').empty();
                        $.each(data, function(key, value) {
                            // $('select[name="inv_no"]').append('<option value="'+ value.id +'">'+ value.inv_ref + '        !!   '+ value.heading + '</option>');
                            $('select[name="inv_no"]').append('<option value="'+ value.id +'">'+ value.inv_ref + '        !! Total Amount  $ '+ value.total + '</option>');

                        });


                    }
                });

            }else{
                $('select[name="inv_no"]').empty();
            }

        });
    });
</script>

@stop
