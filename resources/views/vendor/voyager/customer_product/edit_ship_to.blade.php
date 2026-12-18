@extends('voyager::master')
@php  $customerset=App\M::first(); @endphp
@can('edit',$customerset)
@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .color{
            color: red;
        }.row>[class*=col-] {
             margin-bottom: 5px;
         }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Ship TO
    </p>
    <a href="{{url('admin/us-customers')}}" class="btn btn-success">Return Back</a>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/us-customers/'.$customer_shipto->id."/ship_to_update")}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}

                        <div class="panel-body">

                            <div class="row">
                                <div class="col-md-12">
                                    <legend class="" style="">Edit Ship To</legend>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" value="{{$customer_shipto->name}}" name="name" placeholder="Enter Customer Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" value="{{$customer_shipto->company_name}}" name="company_name" placeholder="Enter Company Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Address:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->address}}" name="address" placeholder="Enter Customer Address">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">City:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->city}}" name="city" placeholder="Enter City">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">State:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->state}}" name="state" placeholder="Enter State">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Postal Code:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->zipcode}}" name="zipcode" placeholder="Enter Postal Code">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Phone#:</label>
                                    <input type="text"  class="form-control" value="{{$customer_shipto->phone_no}}" name="phone_no" placeholder="Enter Customer Phone NO">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Email:</label>
                                    <input type="email" class="form-control" name="email" value="{{$customer_shipto->email}}" placeholder="Enter Customer Email">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Website:</label>
                                    <input type="text" class="form-control" name="website" value="{{$customer_shipto->website}}" placeholder="Enter Customer Website">
                                </div>
                            </div>


                        </div><!-- panel-body -->



                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                        </div>
                    </form>



                </div>
            </div>
        </div>
    </div>


    <!-- End Delete File Modal -->
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        jQuery('form').submit(function(){
            $(this).find(':submit').attr( 'disabled','disabled' );
        });
    </script>

@stop
