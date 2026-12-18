@extends('voyager::master')
@php  $customerset=App\Models\PaymentTransaction::first();
 if ($customerset == null){
          $customerset = App\Models\ExpenseHead::first();;
      }
@endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }   /*progress bar setting*/
        .prog_set{
            padding-left: 0px;
            padding-right: 0px;
            padding-top: 1px;
            margin-bottom: 0;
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
        Add New Payment Refunds
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/payment-refunds')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">


                                <!-- Adding / Editing -->

                                <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Refund Number</label>
                                <span><h4>XID-{{sprintf('%04d',$max+1)}}</h4></span>
                            </div>

                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Tracking iD:</label>
                                <div>
                                    @php
                                        echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG("XID".sprintf("%04d",$max+1)  , "C128",2,40) . '" alt="barcode"   />';
                                    @endphp
                                </div>
                            </div>

                            <div class="form-group  col-md-6" >

                                <label class="control-label" for="name">Customer  Name</label>


                                <select class="form-control select2 customer" required name="cname">
                                    <option readonly value="">Select One</option>
                                    @foreach($customer as $cust)
                                        <option value="{{$cust->id}}" data-currency="{{$cust->currency}}" data-country="{{@$cust->country->country}}">{{$cust->company_name}}</option>
                                    @endforeach
                                </select>

                            </div>
                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Bank Name</label>
                                <select class="form-control select2" required name="accountname">
{{--                                    <option readonly value="">Select One</option>--}}
                                    @foreach($account as $act)
                                        <option value="{{$act->id}}" >{{$act->account_holder}}     !! {{$act->account_number}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Refund Type</label>
                                <select class="form-control select2" required name="refundtype">
                                    <option readonly value="">Select One</option>
                                    @foreach($refund_types as $refund_type)
                                        <option value="{{$refund_type->id}}" >{{$refund_type->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group  col-md-3" >
                                <label class="control-label" >Refrence Numer</label>
                                <input  type="text" class="form-control" name="refrense_no" >
                            </div>
                            <div class="form-group  col-md-3" >
                                <label class="control-label currency" >Enter Amount</label>
                                <input  type="number" class="form-control placeholder_currency" step="any" name="amount" placeholder="Please Enter Amount" value="">
                            </div>

                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Enter Date</label>
                                <input  type="date" class="form-control" name="date"  value="{{date("Y-m-d")}}">
                            </div>
                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Invoice No (Optional)</label>
                                <input  type="text" class="form-control" name="invno"  value="">
                            </div>
                            <div class="form-group  col-md-6" >
                                <label class="control-label" >Reason</label>
                                <input  type="text" class="form-control" name="reason"  placeholder="Enter Reason">
                            </div>
                            <div class="col-md-6 fire" id="fire" data-dir="payment-refunds">
                                <label class="font-weight-bold col-md-5" >Attach Proof:  </label>
                                <div class="progress  col-md-6 prog_set" id="">
                                    <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                                  id='progressBar'></progress>
                                </div>
                                <input id="po_attachment" type="file" class="form-control firebase-upload-file" accept="image/jpeg,image/jpg"  name="">
                                <!-- Paste input field (like WhatsApp) -->
                                <input type="text" class="form-control file-text-input"
                                    placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                    autocomplete="off">
                                <input type="hidden" name="img" id="upic0" class="image-url-input">
                            </div>

                            {{--                            <div class="form-group  col-md-6" >--}}

{{--                                <label class="control-label" for="name">Image</label>--}}
{{--                                <input  required  type="file" name="img" accept="image/*">--}}


{{--                            </div>--}}

                            </div><!-- panel-body -->


                        <div class="panel-footer">
                            <button type="submit" id="save" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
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
        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var currency = selection.data('currency');
            var country = selection.data('country');

            $('.currency').text("Enter Amount " + "("+currency.symbol+")");
            $('.placeholder_currency').attr('placeholder', 'Enter Amount in '+ currency.currency);
        });
        $(document).ready(function(){
            $("select.dimension").change(function(){
                var x = 1;
                var radioValue = $(".dimension").val();
                // alert(radioValue);
                $("#newRow").empty();
                var html = '';
                while (x<=radioValue){
                    var letter=" "+ (x+9).toString(36);
                    html += '<div class="col-md-1"> Dimension '+x+' <label class="checkbox-inline"></label> <input type="text" name="dimension_name[]" value="" class="form-control"> </div>';
                    x++;
                }
                $('#newRow').append(html);
            });
        });
    </script>

@stop
