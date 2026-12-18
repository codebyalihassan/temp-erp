@extends('voyager::master')
@php  $customerset= new App\Models\UsExhibition(); @endphp
@can('edit',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/2.5.3/css/bootstrap-colorpicker.min.css" rel="stylesheet">
    <style>
        .color{
            color: red;
        }.row>[class*=col-] {
             margin-bottom: 0px;
         }
        .row {
            margin-right: 0;
            margin-left: 0;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Exhibition
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/us-exhibitions/'.$exhibition->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{method_field('put') }}
                        <div class="panel-body">

                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Edit Exhibition Info</legend>
                            {{--<div class="row">--}}
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Exhibition Name:<span class="color">*</span></label>
                                        <input type="text" required class="form-control" value="{{$exhibition->name}}" name="name" placeholder="Enter Exhibition Name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Exhibition Country:<span class="color">*</span></label>
                                        <input type="text" required class="form-control" value="{{$exhibition->country}}" name="country" placeholder="Enter Exhibition Country">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Select Color:<span class="color">*</span></label>
                                        {{--                                    <select class="select2 form-control" name="color">--}}
                                        {{--                                        <option value=""></option>--}}
                                        {{--                                    </select>--}}
                                        <input type="text" class="colorpicker form-control" value="{{$exhibition->color}}" name="color">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Select BackGround-Color:<span class="color">*</span></label>
                                        {{--                                    <select class="select2 form-control" name="bg_color">--}}
                                        {{--                                        <option value=""></option>--}}
                                        {{--                                    </select>--}}
                                        <input type="text" class="colorpicker form-control" value="{{$exhibition->bg_color}}" name="bg_color">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Font Icon class for the Menu (Use a  <a href="{{url('admin/compass')}}" target="_blank">Font Class</a>):<span class="color">*</span></label>
                                        <input type="text" class="form-control" value="{{$exhibition->icon}}" name="icon">
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Date From:<span class="color">*</span></label>
                                        <input type="date" required class="form-control" value="{{$exhibition->from}}" name="from" placeholder="Enter Exhibition Date From">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Date to:<span class="color">*</span></label>
                                        <input type="date" required class="form-control" value="{{$exhibition->to}}" name="to" placeholder="Enter Exhibition Date to">
                                    </div>
                                </div>
                            </div>

                        </div><!-- panel-body -->

                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{'update' }}</button>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap-colorpicker/2.5.3/js/bootstrap-colorpicker.min.js"></script>
    <script>
        $('.colorpicker').colorpicker();
    </script>
@stop
