@extends('voyager::master')
@php  $customerset=\App\TwilioTwimilApp::first(); @endphp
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
        Edit Twilio Twimil App
    </p>
    <a href="{{url('admin/twilio-twimil-apps')}}" class="btn btn-success">Return Back</a>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form id="form-edit" role="form" class="form-edit-add" action="{{url('admin/twilio-twimil-apps/'.$twimil_app->id)}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        {{method_field('PUT')}}
                        <div class="panel-body">
                            <legend class="" style="">Customer Info</legend>
                            <div class="form-group  col-md-6">

                                <label class="control-label">Select User:<span class="color">*</span></label>

                                <select class="form-control select2" name="user_id">

                                    <option value="">Select One</option>

                                    @foreach($users as $user)

                                        <option value="{{$user->id}}" @if($twimil_app->user_id == $user->id) selected @endif >{{$user->name}}</option>

                                    @endforeach

                                </select>

                            </div>
                            <div class="col-md-6">

                                <div class="form-group">

                                    <label class="font-weight-bold" for="name">Twilio Number:<span
                                            class="color">*</span></label>

                                    <input type="text" class="form-control" name="number"
                                           placeholder="Twilio Number" value="{{$twimil_app->number}}">

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="form-group">

                                    <label class="font-weight-bold" for="name">App Name:<span class="color">*</span></label>

                                    <input type="text" required class="form-control" name="name"
                                           placeholder="Enter App Name" value="{{$twimil_app->name}}">

                                </div>

                            </div>

                            <div class="col-md-6">

                                <div class="form-group">

                                    <label class="font-weight-bold" for="name">App ID Name:<span
                                            class="color">*</span></label>

                                    <input type="text" required class="form-control" name="app_id"
                                           placeholder="Enter App ID" value="{{$twimil_app->app_id}}">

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

    <div class="modal fade" id="myModal" role="dialog">
        <div class="modal-dialog">

            <!-- Modal content-->
            <div class="modal-content">
                <div class="modal-header" style="background-color:#22a7f0;color:#fff;">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title" style="text-align: left">&nbsp;Have you change `user_id` on twilio ?</h4>
                </div>
                <div class="modal-footer">
                    <a href="https://twilio.com" target="_blank" class="btn btn-default pull-right" style="background-color:#f39c12 ; color:#fff; border-color:#f39c12;">Go to Twilio</a>
                    <button id="form-submit" type="button" class="btn btn-default pull-right" style="background-color:#22a7f0 ; color:#fff; border-color:#22a7f0;">Yes</button>
                </div>
            </div>
        </div>
    </div>
    <input type="hidden" name="old_user_id" value="{{$twimil_app->user_id}}">

@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        $('#form-edit').submit(function(e){
            var user_id = $('select[name="user_id"]').val();
            var old_user_id = $('input[name="old_user_id"]').val();
            if(user_id != old_user_id){
                $('#myModal').modal('show');
                e.preventDefault();
            }
            $(this).find(':submit').attr( 'disabled','disabled' );
        });
        $('#form-submit').click(function(){
            var user_id = $('select[name="user_id"]').val();
            $('input[name="old_user_id"]').val(user_id);
            $('#form-edit').submit()
        })
    </script>

@stop
