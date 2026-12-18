@extends('voyager::master')
@php  $customerset= new App\Models\UsExhibition(); @endphp
@can('add',$customerset)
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
        Add Exhibition
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/us-exhibitions')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">

                        <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Exhibition Info</legend>
                            {{--<div class="row">--}}
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Exhibition Name:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" name="name" placeholder="Enter Exhibition Name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Exhibition Country:<span class="color">*</span></label>
                                    <input type="text" required class="form-control" name="country" placeholder="Enter Exhibition Country">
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
                                    <input type="text" class="colorpicker form-control" autocomplete="off" name="color">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Select BackGround-Color:<span class="color">*</span></label>
{{--                                    <select class="select2 form-control" name="bg_color">--}}
{{--                                        <option value=""></option>--}}
{{--                                    </select>--}}
                                    <input type="text" class="colorpicker form-control" autocomplete="off" name="bg_color">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Font Icon class for the Menu (Use a  <a href="{{url('admin/compass')}}" target="_blank">Font Class</a>):<span class="color">*</span></label>
                                    <input type="text" class="form-control" name="icon">
                                </div>
                            </div>
                            </div>
                            <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Date From:<span class="color">*</span></label>
                                    <input type="date" required class="form-control" name="from" placeholder="Enter Exhibition Date From">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Date to:<span class="color">*</span></label>
                                    <input type="date" required class="form-control" name="to" placeholder="Enter Exhibition Date to">
                                </div>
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
