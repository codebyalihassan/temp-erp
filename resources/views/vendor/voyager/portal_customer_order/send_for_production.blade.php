@extends('voyager::master')
@php  $jobcardss=new App\PortalCompleteOrder(); @endphp
@can('edit',$jobcardss)
    @section('css')
        @include('vendor.voyager.portal_customer_order.style1')
    @stop
    @section('page_header')
        <p class="page-title"><i class=""></i>Send for Production</p>
        {!! showColorWingTag(@$data->customer->company_id ?? $invoice->customer->company_id) !!}
    @stop
    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php
            $qty = array();
            $order_taking=json_decode($invoice->json);
        @endphp
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">

                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        <div class="panel-body " id="main_body" style=" background-color: #F7F7F9; ">
                            <form action="{{url("admin/customer-orders/send_for_production_update/".$data->id)}}"
                                  method="post"
                                  enctype="multipart/form-data">@csrf

                                @php
                                    $invoice_detail=$invoice->estimate_detail->where('id',$pdf->detail_id)->first();
                                    $order_detail=$invoice_detail->MainRfqQueryDetail;
                                    $order_detail->usOrderdelImg = $invoice_detail->us_orderdel_img;
                                 @endphp
                                @include('vendor.voyager.portal_customer_order.include.query_view')
                                <div style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px;margin-left: -21px;">
                                    <p style="width: 199px;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                        Shipping Detail</p>
                                </div>
                                <div class="row">
                                    @php
                                        $query=$invoice->MainRfqQuery;
                                    @endphp
                                    <div class="col-md-12 col-xs-12 col-sm-12">
                                        <label>Shipping Address</label>
                                        <select class="form-control select2" disabled name="shipping_id"
                                                style="background-color: #F7F7F9 !important">
                                            <option value="">Select One</option>
                                            <option value="no_require">No Require</option>
                                            @foreach($shipto as $customer)
                                                <option
                                                        @if(@$data->shipping_id!=null) @if(@$data->shipping_id==$customer->id) selected
                                                        @endif  @else @if(@$query->shipment_id==$customer->id) selected
                                                        @endif  @endif value="{{$customer->id}}">{{$customer->company_name}}
                                                    &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$customer->address}}
                                                    , {{$customer->city}}, {{$customer->state}}, {{$customer->zipcode}}
                                                    )
                                                </option>
                                            @endforeach

                                        </select>
                                    </div>
                                    <div class="col-md-12 col-xs-12 col-sm-12">
                                        <label>Shipping Address</label>
                                        <input type="checkbox" class="form-control" name="checkbox" checked><label
                                                for="vehicle2"> I have a car</label>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Any Special Requirment:</label>
                                            <textarea class="form-control" name="special_requirement" readonly
                                                      rows="3">{{$order_detail->special_requirement}}</textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Remarks:</label>
                                            <textarea class="form-control" name="remarks"
                                                      rows="3">{{$data->special_requirement}}</textarea>
                                        </div>
                                    </div>
                                </div>
                                <p style="margin-top: 10px;">.</p>


                                <div
                                        style="height: 50px;background: #DEDEDE;display: flex;justify-content: space-between;margin-bottom: 10px;margin-left: -21px;">
                                    <p style="width: 250px !important;background-color: #3E4041;height: 50px;font: normal normal bold 20px/27px IBM Plex Sans;color: #FFFFFF;padding: 12px;padding-left: 29px;font-size: 23px;">
                                        Send for Production</p>
                                </div>
                                <input type="hidden" id="order_id" name="order_id" value="{{$pdf->detail_id}}">
                                @if(!empty($colorwingRoute))
                                    <input type="hidden" id="imageid" required name="imageid" value="3">
                                    <div class="image-container">
                                        <ul style="display: flex">
                                            <li class="limain">
                                                <input type="radio" required checked name="image" data-id="3" class="imgclass imgclassmain">
                                                <img class="imgclassmain" data-id="3" src="/images/usa.png" width="120px" height="100px">
                                            </li>
                                        </ul>
                                    </div>
                                @else
                                @if($data->country!=null)
                                    <input type="hidden" id="imageid" required name="imageid"
                                           value="{{$data->country}}">

                                @else
                                    @if(!auth()->user()->hasRole('admin'))
                                        @if($invoice_detail->expected_country=="usa")
                                            <input type="hidden" id="imageid" required name="imageid" value="3">
                                        @elseif($invoice_detail->expected_country=="china")
                                            <input type="hidden" id="imageid" required name="imageid" value="2">
                                        @else
                                            <input type="hidden" id="imageid" required name="imageid" value="1">
                                        @endif
                                    @else

                                        <input type="hidden" id="imageid" required name="imageid"
                                               value="{{$data->country}}">
                                    @endif
                                @endif
                                <div class="image-container">
                                    <ul style="display: flex">
                                        @if(!auth()->user()->hasRole('admin'))
                                            @if($invoice_detail->expected_country=="usa")
                                                <li class="limain">
                                                    <input type="radio" required @if($data->country==3) checked
                                                           @endif name="image" data-id="3"
                                                           class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="3" src="/images/usa.png"
                                                         width="120px" height="100px">
                                                </li>
                                            @elseif($invoice_detail->expected_country=="china")
                                                <li class="limain">
                                                    <input type="radio" @if($data->country==2) checked @endif required
                                                           name="image" data-id="2" class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="2" src="/images/china.png"
                                                         width="120px" height="100px">
                                                </li>

                                            @elseif($invoice_detail->expected_country=="pakistan")
                                                <li class="limain">
                                                    <input type="radio" @if($data->country==1) checked @endif required
                                                           name="image" data-id="1" class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="1" src="/images/pakistan.png"
                                                         width="120px" height="100px">
                                                </li>
                                                <li class="limain">
                                                    <input type="radio" @if($data->country==2) checked @endif required
                                                           name="image" data-id="2" class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="2" src="/images/china.png"
                                                         width="120px" height="100px">
                                                </li>
                                            @else
                                                <li class="limain">
                                                    <input type="radio" @if($data->country==1) checked @endif required
                                                           name="image" data-id="1" class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="1" src="/images/pakistan.png"
                                                         width="120px" height="100px">
                                                </li>

                                                <li class="limain">
                                                    <input type="radio" @if($data->country==2) checked @endif required
                                                           name="image" data-id="2" class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="2" src="/images/china.png"
                                                         width="120px" height="100px">
                                                </li>
                                                <li class="limain">
                                                    <input type="radio" required @if($data->country==3) checked
                                                           @endif name="image" data-id="3"
                                                           class="imgclass imgclassmain">
                                                    <img class="imgclassmain" data-id="3" src="/images/usa.png"
                                                         width="120px" height="100px">
                                                </li>
                                            @endif
                                        @else

                                            <li class="limain">
                                                <input type="radio" @if($data->country==1) checked @endif required
                                                       name="image" data-id="1" class="imgclass imgclassmain">
                                                <img class="imgclassmain" data-id="1" src="/images/pakistan.png"
                                                     width="120px" height="100px">
                                            </li>

                                            <li class="limain">
                                                <input type="radio" @if($data->country==2) checked @endif required
                                                       name="image" data-id="2" class="imgclass imgclassmain">
                                                <img class="imgclassmain" data-id="2" src="/images/china.png"
                                                     width="120px" height="100px">
                                            </li>
                                            <li class="limain">
                                                <input type="radio" required @if($data->country==3) checked
                                                       @endif name="image" data-id="3" class="imgclass imgclassmain">
                                                <img class="imgclassmain" data-id="3" src="/images/usa.png"
                                                     width="120px" height="100px">
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                                @endif
                                <button type="submit">Submit</button>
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

            @endcan
            @section('javascript')
                <script>
                    $('.imgclassmain').click(function () {
                        var img = $(this).data('id');
                        var dataId = $(this).data('id');
                        $(this).closest('li').find('.imgclass').prop("checked", true);
                        $('#imageid').val(img);
                    });
                </script>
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
