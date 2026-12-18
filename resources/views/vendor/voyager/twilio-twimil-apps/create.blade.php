@extends('voyager::master')

@php  $customerset=new \App\TwilioTwimilApp(); @endphp

@can('add',$customerset)

    @section('css')

        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}

        <style>

            .color {

                color: red;

            }


        </style>

    @stop







    @section('page_header')

        <p class="page-title">

            <i class=""></i>

            Add New Customer

        </p>

    @stop



    @section('content')

        <div class="page-content edit-add container-fluid">

            <div class="row">

                <div class="col-md-8 col-md-offset-2">


                    <div class="panel panel-bordered">

                        <!-- form start -->

                        <form action="{{url('admin/twilio-twimil-apps')}}" method="POST" enctype="multipart/form-data">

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

                                <div class="form-group  col-md-6">

                                    <label class="control-label">Select User:<span class="color">*</span></label>

                                    <select class="form-control select2"  name="user_id">

                                        <option value="">Select One</option>

                                        @foreach($users as $user)

                                            <option value="{{$user->id}}">{{$user->name}}</option>

                                        @endforeach

                                    </select>

                                </div>
                                <div class="col-md-6">

                                    <div class="form-group">

                                        <label class="font-weight-bold" for="name">Twilio Number:<span
                                                class="color">*</span></label>

                                        <input type="text"  class="form-control" name="number"
                                               placeholder="Twilio Number">

                                    </div>

                                </div>

                                <div class="col-md-6">

                                    <div class="form-group">

                                        <label class="font-weight-bold" for="name">App Name:<span class="color">*</span></label>

                                        <input type="text" required class="form-control" name="name"
                                               placeholder="Enter App Name">

                                    </div>

                                </div>

                                <div class="col-md-6">

                                    <div class="form-group">

                                        <label class="font-weight-bold" for="name">App ID Name:<span
                                                class="color">*</span></label>

                                        <input type="text" required class="form-control" name="app_id"
                                               placeholder="Enter App ID">

                                    </div>

                                </div>


                            </div>
                            <div class="panel-footer">

                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>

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

        $("#addline").click(function () {


            $("#acc_table").append('<tr><td><div class="panel-body"><legend class="" style="">Add Ship To Details</legend> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label> <input type="text" required class="form-control" name="sname[]" placeholder="Enter Customer Name"> </div> </div> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label> <input type="text" required class="form-control" name="scompany_name[]" placeholder="Enter Company Name"> </div> </div> <div class="col-md-6"> <div class="form-group" > <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label> <input type="text" required class="form-control" name="saddress[]" placeholder="Enter Customer Address"> </div> </div><div class="col-md-2"><div class="form-group" ><label class="font-weight-bold" for="name">City:<span class="color">*</span></label><input type="text" required class="form-control" name="scity[]" placeholder="Enter City"></div></div><div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name[]">State:<span class="color">*</span></label><input type="text" required class="form-control" name="sstate[]" placeholder="Enter State[]"></div></div> <div class="col-md-2"> <div class="form-group" > <label class="font-weight-bold" for="name">Postal Code:<span class="color">*</span></label> <input type="text" required class="form-control" name="szipcode[]" placeholder="Enter Postal Code"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Phone#:<span class="color">*</span></label> <input type="text" required class="form-control" name="sphone_no[]" placeholder="Enter Customer Phone NO"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Email:</label> <input type="email" class="form-control" name="semail[]" placeholder="Enter Customer Email"> </div> </div> <div class="col-md-4"> <div class="form-group" > <label class="font-weight-bold" for="name">Website:</label> <input type="text" class="form-control" name="swebsite[]" placeholder="Enter Customer Website"> </div> <div class="form-group" ><button type="button" class=\"btnDelete btn btn-danger pull-right \" style=\"margin-top: 0px; \" > <i class=\"voyager-trash\"></i>  </button></div></div></div></td><tr>');


            $('#acc_table tr:last').find('select').select2({width: '200px'})

        });


    </script>

@stop

