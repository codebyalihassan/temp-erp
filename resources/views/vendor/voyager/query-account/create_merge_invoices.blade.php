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
            /* Inline mini loader */
            .mini-loader {
                display: none;
                align-items: center;
                gap: 6px;
                font-size: 12px;
                color: #007bff;
                margin-top: 4px;
            }
            .mini-spinner {
                width: 16px;
                height: 16px;
                border: 2px solid rgba(0, 123, 255, 0.2);
                border-top-color: #007bff;
                border-radius: 50%;
                animation: spin 0.8s linear infinite;
            }
            @keyframes spin {
                to { transform: rotate(360deg); }
            }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add Merge Invoice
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
                        <form action="{{url('admin/merge_submit')}}" method="POST" enctype="multipart/form-data">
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
{{--                                    <div class="col-md-12">--}}
{{--                                        <div class="form-group">--}}
{{--                                            <label class="font-weight-bold" for="name">Invoice :<span class="color">*</span></label>--}}
{{--                                            <div>--}}
{{--                                                <select name="invoiceid[]" class="form-control select2 " multiple>--}}
{{--                                                    @foreach($customers as $customer)--}}
{{--                                                        <option data-invoice="{{$customer->invoice}}" value="{{$customer->id}}">{{$customer->company_name}}</option>--}}
{{--                                                    @endforeach--}}
{{--                                                </select>--}}
{{--                                            </div>--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
<div class="col-md-12">
    <div class="form-group">
        <label class="font-weight-bold" for="name">Customer :<span class="color">*</span></label>
        <div>
            <select id="customer_id" name="customer_id" class="form-control select2 ">
                <option value="">Select Customer</option>
                @foreach($customers as $customer)
                    <option value="{{$customer->id}}">{{$customer->name}}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
<div class="col-md-12">
    <div class="form-group">
        <label class="font-weight-bold" for="name">Invoice :<span class="color">*</span></label>
        <div>
            <select id="invoice_id" name="invoiceid[]" class="form-control select2 " multiple>
            </select>
            <div id="invoice_loader" class="mini-loader">
                <div class="mini-spinner"></div>
                <span>Fetching invoices...</span>
            </div>
        </div>
    </div>
</div>

                                </div>


                                <button type="submit" class="btn btn-info" >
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

$(document).on('change', '#customer_id', function(){
    var customer_id = $(this).val();
    // Show loader and prepare UI
    $('#invoice_loader').css('display','inline-flex');
    const $invoice = $('#invoice_id');
    $invoice.prop('disabled', true);
    $invoice.html('');
    $invoice.append('<option value="">Loading...</option>');
    if ($invoice.hasClass('select2-hidden-accessible')) {
        $invoice.select2('destroy');
    }
    $.ajax({
        url: `/admin/get-customer-invoices-for-merge/${customer_id}`,
        type: 'GET',
        timeout: 20000,
        success: function(invoices) {
            $invoice.html('');
            $invoice.append('<option value="">Select Invoices</option>');
            $.each(invoices, function(id, name) {
                $invoice.append('<option value="'+id+'">'+name+'</option>');
            });
            $invoice.prop('disabled', false);
            $invoice.select2();
        },
        error: function(xhr){
            $invoice.html('');
            $invoice.append('<option value="">Failed to load. Please retry.</option>');
            $invoice.prop('disabled', false);
            if (window.toastr) {
                toastr.error('Unable to fetch invoices for the selected customer');
            }
        },
        complete: function(){
            $('#invoice_loader').css('display','none');
            if (!$invoice.hasClass('select2-hidden-accessible')) {
                $invoice.select2();
            }
        }
    });
});



    </script>
@stop
