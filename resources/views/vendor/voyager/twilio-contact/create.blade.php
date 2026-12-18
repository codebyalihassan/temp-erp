@extends('voyager::master')
@php  $customerset= new \App\TwilioContact(); @endphp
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
            Edit Twilio Contact
        </p>
        <a href="{{url('admin/twilio-contacts')}}" class="btn btn-success">Return Back</a>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form id="form-edit" role="form" class="form-edit-add" action="{{url('admin/twilio-contacts')}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            <div class="panel-body">
                                <legend class="" style="">Customer Info</legend>
                                <div class="col-md-6">

                                    <div class="form-group">

                                        <label class="font-weight-bold" for="name">Name:<span
                                                class="color">*</span></label>

                                        <input type="text" class="form-control" name="name"
                                               placeholder="Name">

                                    </div>

                                </div>
                                <div class="col-md-6">

                                    <div class="form-group">

                                        <label class="font-weight-bold" for="name">Number:<span
                                                class="color">*</span></label>

                                        <input type="text" class="form-control" name="number"
                                               placeholder="Number">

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
    </script>

@stop
