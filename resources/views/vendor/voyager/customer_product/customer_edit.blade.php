@extends('voyager::master')
@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Customer
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/us-customers/'.$customer->id."/customer_update")}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">
                        {{--<div class="alert alert-danger">--}}
                        {{--<ul>--}}
                        {{--<li></li>--}}
                        {{--</ul>--}}
                        {{--</div>--}}
                        <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Customer Info</legend>
                            {{--<div class="row">--}}

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" value="{{$customer->name}}" name="name" placeholder="Enter Customer Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control"  value="{{$customer->company_name}}" name="company_name" placeholder="Enter Company Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Billing Address:</label>
                                    <input type="text"  class="form-control"  value="{{$customer->address}}" name="address" placeholder="Enter Customer Address">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">City:</label>
                                    <input type="text"  class="form-control"  value="{{$customer->city}}" name="city" placeholder="Enter City">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">State:</label>
                                    <input type="text"  class="form-control"  value="{{$customer->state}}" name="state" placeholder="Enter State">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Postal Code:</label>
                                    <input type="text"  class="form-control"  value="{{$customer->zipcode}}" name="zipcode" placeholder="Enter Postal Code">
                                </div>
                            </div>
                            <div class="form-group  col-md-2" >
                                <label class="control-label" >Select Currency</label>
                                <select class="form-control select2" required name="currency">
                                    <option readonly value="">Select One</option>
                                    @foreach($currency as $cur)
                                        <option value="{{$cur->id}}"   {{($cur->id == $customer->currency_id) ? 'Selected' : ''}}>{{$cur->currency}}     !! {{$cur->code}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="form-group  col-md-2" >
                                <label class="control-label" >Select Country Name</label>
                                <select class="form-control select2" required name="country">
                                    <option readonly value="">Select One</option>
                                    @foreach($country as $count)
                                        <option value="{{$count->id}}"  {{($count->id == $customer->country_id) ? 'Selected' : ''}}>{{$count->country}} </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Phone#:</label>
                                    <input type="text"  class="form-control"  value="{{$customer->phone_no}}" name="phone_no" placeholder="Enter Customer Phone NO">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Email:</label>
                                    <input type="email" class="form-control" value="{{$customer->email}}" name="email" placeholder="Enter Customer Email">
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Website:</label>
                                    <input type="text" class="form-control" value="{{$customer->website}}" name="website" placeholder="Enter Customer Website">
                                </div>
                            </div>
                            {{--</div>--}}


                        </div><!-- panel-body -->
                        <table id="delrow">
                        @foreach($customer_ship_to as $customer_shipto)

                                <tr><td>

                                    <div class="panel-body">
                            <div class="row">
                                <div class="col-md-12">
                                    <legend class="" style="">Edit Ship To</legend>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" value="{{$customer_shipto->name}}" name="sname[]" placeholder="Enter Customer Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" value="{{$customer_shipto->company_name}}" name="scompany_name[]" placeholder="Enter Company Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Address:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->address}}" name="saddress[]" placeholder="Enter Customer Address">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">City:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->city}}" name="scity[]" placeholder="Enter City">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">State:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->state}}" name="sstate[]" placeholder="Enter State">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Postal Code:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->zipcode}}" name="szipcode[]" placeholder="Enter Postal Code">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Phone#:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->phone_no}}" name="sphone_no[]" placeholder="Enter Customer Phone NO">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Email:</label>
                                    <input type="email" class="form-control" name="semail[]" value="{{$customer_shipto->email}}" placeholder="Enter Customer Email">
                                    <input type="hidden" class="form-control" name="detailid[]" value="{{$customer_shipto->id}}" >

                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Website:</label>
                                    <input type="text" class="form-control" name="swebsite[]" value="{{$customer_shipto->website}}" placeholder="Enter Customer Website">
                                </div>
                            </div>
                                    </div>

                                    </td></tr>


                        @endforeach
                        </table>
                        <div class="panel-body">

                        <div class="form-group" >
                            {{--                                                <p>Add</p>--}}
                            <button id="addline" type="button" style="margin-top: 0px;" class="btn btn-info pull-right" ><span class="voyager-plus"></span></button>
                        </div>
                        <table id="acc_table"></table>
                        </div>
                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{'Update' }}</button>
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
        $("#acc_table").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();

        });
        $("#delrow").on('click', '.btnDelete2', function () {
alert('as');
            $(this).closest('tr').remove();

        });
        $("#addline").click(function(){


            $("#acc_table").append('<tr><td><div class="panel-body"><legend class="" style="">Add Ship To Details</legend> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label> <input type="text" required class="form-control" name="sname[]" placeholder="Enter Customer Name"> </div> </div> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label> <input type="text" required class="form-control" name="scompany_name[]" placeholder="Enter Company Name"> </div> </div> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label> <input type="text" required class="form-control" name="saddress[]" placeholder="Enter Customer Address"> </div> </div><div class="col-md-2"><div class="form-group" ><label class="font-weight-bold" for="name">City:<span class="color">*</span></label><input type="text" required class="form-control" name="scity[]" placeholder="Enter City"></div></div><div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name[]">State:<span class="color">*</span></label><input type="text" required class="form-control" name="sstate[]" placeholder="Enter State[]"></div></div> <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Postal Code:<span class="color">*</span></label> <input type="text" required class="form-control" name="szipcode[]" placeholder="Enter Postal Code"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Phone#:<span class="color">*</span></label>                                     <input type="hidden" class="form-control" name="detailid[]"  > <input type="text" required class="form-control" name="sphone_no[]" placeholder="Enter Customer Phone NO"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Email:</label> <input type="email" class="form-control" name="semail[]" placeholder="Enter Customer Email"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Website:</label> <input type="text" class="form-control" name="swebsite[]" placeholder="Enter Customer Website"> </div> <div class="form-group" ><button type="button" class=\"btnDelete btn btn-danger pull-right \" style=\"margin-top: 0px; \" > <i class=\"voyager-trash\"></i>  </button></div></div></div></td><tr>');

            $('#acc_table tr:last').find('select').select2({ width: '200px' })
        });


    </script>
@stop
