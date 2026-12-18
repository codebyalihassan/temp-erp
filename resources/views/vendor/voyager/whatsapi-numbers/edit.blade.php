@extends('voyager::master')
@php  $customerset=App\Models\WhatsapiNumber::first(); @endphp
@can('edit',$customerset)
@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .color{
            color: red;
        }
        input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 15px;
        }

        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .slider {
            position: absolute;
            cursor: pointer;
            top: -7px;
            height: 33px;
            width: 87px;
            left: -13px;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            -webkit-transition: .4s;
            transition: .4s;
        }

        .slider:before {
            position: absolute;
            content: "c.us";
            color: #ccc;
            font-size: 25px;
            height: 30px;
            width: 49px;
            left: 7px;
            bottom: 1px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
        }
        .slider.width_op:before {
            position: absolute;
            content: "g.us";
            color: #2196F3;
            font-size: 25px;
            height: 30px;
            width: 49px;
            left: 7px;
            bottom: 1px;
            background-color: white;
            -webkit-transition: .4s;
            transition: .4s;
        }

        input:checked + .slider {
            background-color: #2196F3;
        }

        input:focus + .slider {
            box-shadow: 0 0 1px #2196F3;
        }

        input:checked + .slider:before {
            -webkit-transform: translateX(26px);
            -ms-transform: translateX(26px);
            transform: translateX(26px);
        }

        /* Rounded sliders */
        .slider.round {
            border-radius: 0px
        }

        .slider.round:before {
            border-radius: 0%;
        }
        .input-group-addon input[type=checkbox], .input-group-addon input[type=radio] {
            margin-top: -1px;
        }
        .input-group-addon, .input-group-btn {
            width: 0%;
            white-space: nowrap;
            vertical-align: middle;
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
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <div class="page-content edit-add container-fluid">
                        <div class="row">
                            <div class="col-md-1"></div>
                            <div class="col-md-10">

                                <div class="panel panel-bordered">
                                    <!-- form start -->
                                    <form action="{{url('admin/whatsapi-numbers/'.$number->id)}}" method="POST" enctype="multipart/form-data">
                                        <!-- PUT Method if we are editing -->
                                        <!-- CSRF TOKEN -->
                                        {{method_field('PUT')}}
                                        {{ csrf_field() }}
                                        <div class="panel-body">
                                        {{--<div class="alert alert-danger">--}}
                                        {{--<ul>--}}
                                        {{--<li></li>--}}
                                        {{--</ul>--}}
                                        {{--</div>--}}
                                        <!-- Adding / Editing -->
                                            <!-- GET THE DISPLAY OPTIONS -->
                                            <legend class="" style="">Number Info</legend>
                                            {{--<div class="row">--}}
                                            {{--                                    <div class="col-md-12">--}}
                                            {{--                                        <div class="form-group" >--}}
                                            {{--                                            <label class="font-weight-bold" for="name">Customer Type:<span class="color">*</span></label>--}}
                                            {{--                                            <select required class="form-control select2" name="customer_type">--}}
                                            {{--                                                <option value="Walk_IN">Walk_IN</option>--}}
                                            {{--                                                <option value="Potential">Potential</option>--}}
                                            {{--                                                <option value="Trader">Trader</option>--}}
                                            {{--                                                --}}{{--<option value="audi">Audi</option>--}}
                                            {{--                                            </select>--}}
                                            {{--                                        </div>--}}
                                            {{--                                    </div>--}}
                                            <div class="col-md-11">
                                                <div class="form-group" id="mobile_no">
                                                    <label class="font-weight-bold" for="mobile_no">Mobile Number:<span class="color">*</span></label>
                                                    <input type="text" required class="form-control mobile_no" value="{{$number->mobile_no}}" name="mobile_no" placeholder="eg. 9231111111111">
                                                </div>
                                            </div>
                                            <div class="col-md-1">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Is Group:</label><br>
                                                    <span class="input-group-addon"><label class="switch">
                                            <input type="checkbox" class="contact_type" {{($number->type == 'group' ? 'checked' : '' )}} value="{{$number->type}}" name="contact_type" >
                                            <span class="slider"></span>
                                        </label></span>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Name:<span class="color">*</span></label>
                                                    <input type="text" required class="form-control name" value="{{$number->name}}" name="name" placeholder="Enter Name">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="contact_name">Contact Name:<span class="color">*</span></label>
                                                    <input type="text" required class="form-control contact_name" value="{{$number->contact_name}}"  name="contact_name" placeholder="Enter Contact Name">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold" for="name">Availability:</label>
                                                    <select name="is_active" required id="" class="form-control">
                                                        @if($number->is_active == 1)
                                                            <option value="{{$number->is_active}}">Online</option>
                                                            <option value="0">Offline</option>
                                                        @else
                                                            <option value="{{$number->is_active}}">Offline</option>
                                                            <option value="1">Online</option>
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group" >
                                                    <label class="font-weight-bold"  for="priority">Priority:</label>
                                                    <select name="priority" id="priority" required class="form-control">
                                                        @if($number->is_active == 1)
                                                            <option value="{{$number->priority}}">High</option>
                                                            <option value="0">Low</option>
                                                        @else
                                                            <option value="{{$number->priority}}">Low</option>
                                                            <option value="1">High</option>
                                                        @endif
                                                    </select>
                                                </div>
                                            </div>
                                            {{--</div>--}}


                                        </div><!-- panel-body -->

                                        <div class="panel-footer">
                                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                                        </div>
                                    </form>

                                    {{--<iframe id="form_target" name="form_target" style="display:none"></iframe>--}}
                                    {{--<form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post"--}}
                                    {{--enctype="multipart/form-data" style="width:0;height:0;overflow:hidden">--}}
                                    {{--<input name="image" id="upload_file" type="file"--}}
                                    {{--onchange="$('#my_form').submit();this.value='';">--}}
                                    {{--<input type="hidden" name="type_slug" id="type_slug" value="">--}}
                                    {{--{{ csrf_field() }}--}}
                                    {{--</form>--}}

                                </div>
                            </div>
                        </div>
                    </div>

                    <iframe id="form_target" name="form_target" style="display:none"></iframe>
                    <form id="my_form" action="{{ route('voyager.upload') }}" target="form_target" method="post"
                          enctype="multipart/form-data" style="width:0;height:0;overflow:hidden">
                        <input name="image" id="upload_file" type="file"
                               onchange="$('#my_form').submit();this.value='';">
                        <input type="hidden" name="type_slug" id="type_slug" value="">
                        {{ csrf_field() }}
                    </form>

                </div>
            </div>
        </div>
    </div>

    <div class="modal fade modal-danger" id="confirm_delete_modal">
        <div class="modal-dialog">
            <div class="modal-content">

                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"
                            aria-hidden="true">&times;</button>
                    <h4 class="modal-title"><i class="voyager-warning"></i> {{ __('voyager::generic.are_you_sure') }}</h4>
                </div>

                <div class="modal-body">
                    <h4>{{ __('voyager::generic.are_you_sure_delete') }} '<span class="confirm_delete_name"></span>'</h4>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                    <button type="button" class="btn btn-danger" id="confirm_delete">{{ __('voyager::generic.delete_confirm') }}</button>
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
        $(document).ready(function(){
            if($('.contact_type').prop('checked') == true){
                $('.slider').toggleClass('width_op')
            }
            $(document).on('click','.slider',function (){
                $(this).toggleClass('width_op')
                if( $(this).hasClass('width_op')){
                    $('.contact_type').val('group')
                    $('.contact_type').prop('checked')
                }else {
                    $('.contact_type').val('contact')
                    $('.contact_type').prop('checked','false')
                }
            })
            $('#mobile_no').on('wheel','.mobile_no',function (){
                $(this).blur();
            })
        })
    </script>

@stop
