@extends('voyager::master')
@php
    $canProceedWithoutPayment = checkUserRoles('admin', 'accountant', 'send-production-order', 'sales', 'supervisor');
@endphp
@if ($canProceedWithoutPayment)
    @section('css')
        @include('vendor.voyager.portal_customer_order.style1')
    @stop
    @section('page_header')
        <p class="page-title"><i class=""></i>Proceed Without Payment</p>
        {!! showColorWingTag(@$data->customer->company_id) !!}
    @stop
    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php
            $order_taking=json_decode($invoice->json);
        @endphp
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                            @php
                                $invoice_detail=$invoice->estimate_detail->where('id',$pdf->detail_id)->first();
                                                                    $order_detail=json_decode($invoice_detail->json);

                            @endphp
                            @include('vendor.voyager.portal_customer_order.include.query_view')
                            <div style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px;margin-left: -21px;">
                                <p style="width: 400px !important;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">Proceed Without Payment</p>
                            </div>
                            <form action="{{url("admin/proceed_without_payment_update/".$data->id)}}" method="post" enctype="multipart/form-data">
                               @csrf
                                <div class="row">
                                    <div class="row">
                                        <div class="col-md-12 col-xs-12 col-sm-12">
                                            <label>Comment</label>
                                           <input type="text" name="comment" value="" class="form-control" required>
                                        </div>
                                    </div>
                                <div class="col-md-12 col-xs-12 col-sm-12">
                                </div>
                                </div>
                                <div class="row">
                                <center> <button class="btn btn-success">Submit for Approval</button></center>
                                </div>
                            </form>
                    </div>
                </div>
            </div>
        </div>
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endif
@section('javascript')
    <script>
        $(document).ready(function() {
            var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            checkboxes.forEach(function(checkbox) {
                if (checkbox.checked) {
                    console.log('ok');
                    var label = checkbox.closest('label');
                    if (label) {
                        label.classList.add('selected-checkbox');
                    }
                }else{
                    var label = checkbox.closest('label');
                    var wrapper = checkbox.closest('div');
                    if (wrapper && wrapper.querySelector('input[type="checkbox"]:checked')) {
                        if (label) {
                            label.remove();
                        }
                    } else if (wrapper) {
                        wrapper.remove();
                    }
                      $('.processing_heading').remove()
                    console.log('hide');
                }
            });
        });

    </script>

@stop
