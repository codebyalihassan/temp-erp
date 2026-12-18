@extends('voyager::master')
@php  $access = new App\PortalCompleteOrder(); @endphp
@can('browse',$access)
    @section('css')
        @include('vendor.voyager.portal_customer_order.style1')
    @stop
    @section('page_header')
        <p class="page-title"><i class=""></i>View Customer Order</p>
        {!! showColorWingTag(@$data->customer->company_id) !!}
    @stop
    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php
            $qty = array();
            $order_taking=$invoice->MainRfqQuery;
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
                                $order_detail=$invoice_detail->MainRfqQueryDetail;
                            @endphp
                            @include('vendor.voyager.portal_customer_order.include.query_view')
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
                    $(document).ready(function () {
                        var checkboxes = document.querySelectorAll('input[type="checkbox"]');
                        checkboxes.forEach(function (checkbox) {
                            if (checkbox.checked) {
                                console.log('ok');
                                var label = checkbox.closest('label');
                                if (label) {
                                    label.classList.add('selected-checkbox');
                                }
                            } else {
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

