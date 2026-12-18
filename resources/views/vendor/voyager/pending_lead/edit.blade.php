@extends('voyager::master')
@php  $landingPage=new App\PendingLead(); @endphp
@can('edit',$landingPage)
@section('css')

    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
        .voyager input[type=file]
        {
            width: 100%;
        }
        .prog_set{
            padding-left: 0px;
            padding-right: 0px;
            padding-top: 1px;
            margin-bottom: 0;
            margin-top: 4px;
        }
        .progress, .progress>.progress-bar, .progress .progress-bar, .progress>.progress-bar .progress-bar {
            border-radius: 7px;


        }
        #progress_logo, #progress_product_image, progress_background_image{
            background-color: #0aacff;
        }
    </style>
@stop

@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Assign
    </p>

@stop

@section('content')

    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/exhibition-details/'.$data->id)}}" method="POST" enctype="multipart/form-data">

                        <!-- CSRF TOKEN -->
                    {{ csrf_field() }}
                        @method('put')
                    <!-- PUT Method if we are editing -->

                        <div class="panel-body">

                            <!-- GET THE DISPLAY OPTIONS -->

                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group col-md-12">
                                <label class="control-label" for="contact_number">Assign User</label>
                                <select name="user_id" class="form-control" required>
                                    <option value="">Please Select</option>

                                @foreach($user as $dt)
                                    <option value="{{$dt->id}}" @if($dt->id==$data->assign_id) selected @endif>{{$dt->name}}</option>
                                    @endforeach
                                </select>
                            </div>




                        </div>
                        <!-- panel-body -->

                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save" id="save">{{ __('voyager::generic.save') }}</button>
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
@stop
