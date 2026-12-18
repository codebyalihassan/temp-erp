@extends('voyager::master')
@php  $jobcardss=new App\PortalCompleteOrder(); @endphp
@can('edit',$jobcardss)
    @section('css')
        @include('vendor.voyager.portal_customer_order.style1')
    @stop
    @section('page_header')
        <p class="page-title"><i class=""></i>Confirm Order</p>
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

                            <div
                                    style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px;margin-left: -21px;">
                                <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                    Shipping Detail</p>
                            </div>
                            <form action="{{url("admin/changeaddress/".$data->id)}}" method="post"
                                  enctype="multipart/form-data">
                                @csrf
                                <div class="row">
                                    <div class="row">
                                        <div class="col-md-12 col-xs-12 col-sm-12">
                                            <label>Shipping Address</label>
                                            <select class="form-control select2" required name="shipping_id"
                                                    style="background-color: #F7F7F9 !important">
                                                <option value="">Select One</option>
                                                <option value="0">No Require</option>
                                                @foreach($shipto as $customer)
                                                    <option @if(@$data->shipping_id!=null) @if(@$data->shipping_id==$customer->id) selected
                                                            @endif  @else @if(@$query->shipment_id==$customer->id) selected
                                                            @endif  @endif value="{{$customer->id}}">{{$customer->company_name}}
                                                        &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$customer->address}}
                                                        ,{{@$customer->street}}, {{$customer->city}}
                                                        , {{$customer->state}}, {{$customer->zipcode}} )
                                                    </option>
                                                @endforeach

                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12 col-xs-12 col-sm-12">
                                            <label> Select Option</label>
                                            <div style="display: flex">
                                                <input type="radio"
                                                       style="display: block;margin-top: -3px;margin-right: 11px;"
                                                       @if($data->change_shipment==1) checked
                                                       @endif name="change_shipment" value="1"><label
                                                        style="font-size: 13px">I have Confirm and verify this Shipment
                                                    Address Good to Go.</label>
                                            </div>
                                            <div style="display: flex">
                                                <input type="radio"
                                                       style="display: block;margin-top: -3px;margin-right: 11px;"
                                                       @if($data->change_shipment==0) checked
                                                       @endif name="change_shipment" value="0"><label
                                                        style="font-size: 13px">Customer Not Confirm Shipment Address
                                                    get has to go reverify before Shipment</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-12 col-xs-12 col-sm-12">
                                    </div>
                                </div>
                                <div class="row">
                                    <center>
                                        <button class="btn btn-success">Save</button>
                                    </center>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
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
