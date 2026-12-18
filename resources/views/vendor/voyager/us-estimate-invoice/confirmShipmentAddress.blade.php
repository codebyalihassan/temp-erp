@php
    $permission = new App\PortalCompleteOrder();
    $enable=0;
@endphp
@extends('voyager::master')

@can('edit', $permission)
    @section('page_header')
        <p class="page-title"><i class="voyager-location"></i>Confirm Shipment Address</p>
        {!! showColorWingTag($estimateInvoice->customer->company_id ?? null) !!}
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                            @include('vendor.voyager.us_customer_order_leatest.company_detail')

                            <form action="{{ url("admin/us-estimate-invoice/{$estimateInvoice->id}/update-shipment-address") }}"
                                  method="post" class="shipment-address-form">
                                @csrf

                                @foreach ($estimateInvoice->estimate_detail as $key => $detail)
                                    @php($order_detail = $detail->mainRfqQueryDetail)

                                    <div class="estimate-detail-block" style="margin-bottom: 20px;">
                                        <div class="row">
                                            <p class="simplefont"
                                               style="color: #fff !important; padding: 10px; font-weight: bolder; background: black; text-align: center;">
                                                Project {{ $key + 1 }}
                                            </p>
                                        </div>

                                        @include('vendor.voyager.us_customer_order_leatest.query.viewcontent')

                                        <div class="row">
                                            @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                                        </div>

                                        <div class="shipment-address-block">
                                            @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                            <div class="row">
                                                <div class="col-md-12">
                                                    <h3 class="text-center bg-success"
                                                        style="padding: 8px; border-radius: 7px;">Change Shipment
                                                        Address</h3>
                                                </div>
                                            </div>

                                            <div class="row">
                                                <div class="col-md-12 col-xs-12 col-sm-12">
                                                    <label>Shipping Address</label>
                                                    <select class="form-control select2" required
                                                            name="shipping_id[{{ $detail->id }}]"
                                                            style="background-color: #F7F7F9 !important">
                                                        <option value="">Select One</option>
                                                        @foreach ($estimateInvoice->customer->customer_ship_to as $shipTo)
                                                            <option value="{{ $shipTo->id }}"
                                                                    @if($detail->ship_to == $shipTo->id) selected @endif>
                                                                {{ $shipTo->company_name }}
                                                                ({{ trim(implode(', ', array_filter([$shipTo->address, $shipTo->street ?? null, $shipTo->city, $shipTo->state, $shipTo->zipcode]))) }}
                                                                )
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="row" style="margin-top: 12px;">
                                                <div class="col-md-12 col-xs-12 col-sm-12">
                                                    <p style="font-size: 18px;">
                                                        <span style="color: red; font-weight: bold;">Note!</span>
                                                        This shipment address will be used as the final customer
                                                        shipping address if you do not change it before the order is
                                                        sent to production.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        @endforeach
                                        @if($estimateInvoice->estimate_detail[0]->ship_to==null)
                                        <div class="row"
                                             style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">
                                            <div class="col-md-12 col-xs-12 col-sm-12">
                                                <button type="submit" class="btn btn-success">Update</button>
                                            </div>
                                        </div>
                                        @endif
                                    </div>
                            </form>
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
@stop
