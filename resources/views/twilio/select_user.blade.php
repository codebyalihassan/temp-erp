@extends('voyager::master')

@php  $customerset=new \App\TwilioTwimilApp(); @endphp

@can('add',$customerset)

    @section('css')

        <style>

            .color {

                color: red;

            }


        </style>

    @stop
    @section('page_header')

        <p class="page-title">

            <i class=""></i>

            Select User

        </p>

    @stop



    @section('content')

        <div class="page-content edit-add container-fluid">

            <div class="row">

                <div class="col-md-4 col-md-offset-4">


                    <div class="panel panel-bordered">


                            <div class="panel-body">


                                <div class="form-group  col-md-12">

                                    <label class="control-label">Select User:<span class="color">*</span></label>

                                    <select class="form-control select2"  name="user_id">

                                        <option value="">Select One</option>

                                        @foreach($users as $user)

                                            <option value="{{$user->user_id}}">{{$user->name}}</option>

                                        @endforeach

                                    </select>

                                </div>

                            </div>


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

            $('select[name="user_id"]').change(function () {

                var user_id = $(this).val();
                window.location.href = "/admin/twilio-calls?user_id=" + user_id;

            });
        });


    </script>

@stop

