@extends('voyager::master')
@php  $customerset=new  \App\CustomInvoice();
  @endphp
@can('add',$customerset)
@section('css')
    <style>
        .color{
            color: red;
        }
    </style>
@stop

@section('page_header')
    <p class="page-title">
        <i class=""></i>
      Custom Invoice
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-bordered">
                    <form action="{{url('admin/custom-invoices')}}" method="POST" enctype="multipart/form-data">
                        {{ csrf_field() }}
                        <div class="panel-body">
                            <div class="form-group  col-md-12" >
                                <label class="control-label" for="name">Order</label>
                                <select required multiple name="order_id[]" class="form-control select2 order_check">
                                    <option value=" ">Please Select</option>
                                @foreach($order as $dt)
                                    @php
                                    @$shipment_address=$dt->shipment_address->company_name.", ".@$dt->shipment_address->address." ".@$dt->shipment_address->street." ".@$dt->shipment_address->city." ".@$dt->shipment_address->state." ".@$dt->shipment_address->zipcode;
                                    @endphp
                                    <option data-shipid="{{$dt->shipping_id}}" data-address="{{$shipment_address}}" value="{{$dt->id}}">{{$dt->order_ref}}</option>
                                @endforeach
                                </select>
                            </div>
                            <div class="form-group  col-md-12" >
                                <label class="control-label" for="name">Ship to</label>
                                 <input type="text" readonly  class="form-control shipto" >
                                <input type="hidden" name="shipto"  class="form-control shiptoid">
                            </div>
                            <div class="form-group  col-md-12" >
                                <label class="control-label" for="name">Ship From</label>
                                <select class="form-control select2" name="from" required>
                                    <option value="">Select One</option>
                                 @foreach($company as $dt)
                                     <option value="{{$dt->id}}">{{$dt->company_name}}, {{@$dt->address}}, {{@$dt->street}}, {{@$dt->city}}, {{@$dt->state}}, {{@$dt->zipcode}} </option>
                                 @endforeach

                             </select>
                            </div>
                            <div class="form-group  col-md-6 " >
                                    <label class="control-label" >Tracking  Number</label>
                                <input type="text" step="any" class="form-control" name="tracking_number" id="tracking_number" placeholder="Enter Tracking Number" list="tracking_numbers" value="">
                              </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Date</label><input  type="date" class="form-control" name="date"  value="{{date('Y-m-d')}}">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Total Packages</label><input value="0"  type="number" class="form-control" name="total_pakages" placeholder="Enter Total Packages" value="">
                            </div>
                            <div class="form-group  col-md-6 " >
                                <label class="control-label" >Total Weight</label><input  value="0"  type="number" class="form-control" name="total_weight" placeholder="Enter Weight" value="">
                            </div>
                            <div class="row">
                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                                    <div style="margin: 0px;background-color:black!important;-webkit-print-color-adjust: exact; text-align: center"
                                         class="form-control-fullcol"><p
                                            style="color:white!important;-webkit-print-color-adjust: exact;line-height: 40px"
                                            class="simplefont text-uppercase"> Details</p></div>
                                </div>

                            </div>
                            <table class="table">

                                <thead>
                                <tr>
                                    <th>Units</th>
                                    <th>Commodity</th>
                                    <th>Price</th>
                                    <th>Line Total</th>
                                </tr>
                                </thead>
                                <tbody>
                                <tr>
                                    <td><input style="margin-right: -5px" type="number" class="form-control units" required name="units[]"  value=""></td>
                                    <td><select class="form-control select2 commodity" style="margin: -5px"  required  name="commodity[]"  >
                                            <option value="">Select One</option>
                                            @foreach($commodity as $com)
                                                <option value="{{$com->id}}">{{$com->name}}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input style="margin: -5px" type="number" step="any"  required class="form-control price" name="price[]" value=""></td>
                                    <td><input style="margin: -5px" type="number" step="any" required readonly class="form-control line_total" name="line_total[]"  value=""></td>


                                </tr>
                                </tbody>

                            </table>

                            </div><!-- panel-body -->
                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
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

        $(document).ready(function () {

            $('.order_check').on('change', function () {

                const selectedOptions = $(this).find('option:selected');
                const selectedShipIds = [];
                let address;

                selectedOptions.each(function () {
                    selectedShipIds.push($(this).data('shipid'));
                    address = $(this).data('address')
                });
                const uniqueArray = Array.from(new Set(selectedShipIds));

                // if(uniqueArray.length === 1){
                //     console.log(address);
                // }

                if (uniqueArray.length === 1) {
                    $('.shipto').val(address);
                    $('.shiptoid').val(selectedShipIds[0]);
                    // alert('All Same');

                } else {
                    $('.shipto').val("");
                    $('.shiptoid').val("");
                    $('.order_check').val([]);

// Update the HTML to reflect the changes
                    $(this).val(null).trigger('change.select2');

                    alert('Not all orders have the same shipid. All selections cleared.');
                }


            })

        });









        $(document).ready(function () {

            $('.units').keyup(function () {
                var units = $(this).val();

                var price = $(this).closest('tr').find('.price').val();
                console.log(price, units);
                // alert(cost);
                var total = units * price;
                $(this).closest('tr').find('.line_total').val(parseFloat(total.toFixed(2)));

            });
            $('.price').keyup(function () {
                var units = $(this).val();
                var price = $(this).closest('tr').find('.units').val();
                 var total = units * price;
                $(this).closest('tr').find('.line_total').val(parseFloat(total.toFixed(2)));

            });
        });


    </script>
@stop


