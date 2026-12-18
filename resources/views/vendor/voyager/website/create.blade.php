@extends('voyager::master')
{{--@dd('as')--}}
@php  $customerset=new App\WebsiteQuery(); @endphp

@can('add',$customerset)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
        <style>
            * {
                box-sizing: border-box;
            }

            body {
                font: 16px Arial;
            }

            /*the container must be positioned relative:*/
            .autocomplete {
                position: relative;
                display: inline-block;
            }

            input {
                border: 1px solid transparent;
                background-color: #f1f1f1;
                padding: 10px;
                font-size: 16px;
            }

            input[type=text] {
                background-color: #f1f1f1;
                width: 100%;
            }

            input[type=submit] {
                background-color: DodgerBlue;
                color: #fff;
                cursor: pointer;
            }

            .autocomplete-items {
                position: absolute;
                border: 1px solid #d4d4d4;
                border-bottom: none;
                border-top: none;
                z-index: 99;
                /*position the autocomplete items to be the same width as the container:*/
                top: 100%;
                left: 0;
                right: 0;
            }

            .autocomplete-items div {
                padding: 10px;
                cursor: pointer;
                background-color: #fff;
                border-bottom: 1px solid #d4d4d4;
            }

            /*when hovering an item:*/
            .autocomplete-items div:hover {
                background-color: #e9e9e9;
            }

            /*when navigating through the items using the arrow keys:*/
            .autocomplete-active {
                background-color: DodgerBlue !important;
                color: #ffffff;
            }
        </style>
    @stop

    {{--@dd('as')--}}

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add New Leads
        </p>

    @stop

    @section('content')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url('admin/website-queries')}}" method="POST" enctype="multipart/form-data">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            <div class="panel-body">


                                <!-- Adding / Editing -->

                                <!-- GET THE DISPLAY OPTIONS -->

                                <div class="form-group  col-md-12 ">

                                    <label class="control-label" for="name">Name</label>
                                    <input type="text" class="form-control" name="name" placeholder="Name" value="">


                                </div>
                                <!-- GET THE DISPLAY OPTIONS -->

                                <div class="form-group  col-md-12 ">

                                    <label class="control-label" for="name">Email</label>
                                    <input type="text" class="form-control" name="email" placeholder="Email" value="">


                                </div>
                                <!-- GET THE DISPLAY OPTIONS -->

                                <div class="form-group  col-md-12 ">

                                    <label class="control-label" for="name">Phone Number</label>
                                    <input type="number" class="form-control" name="phone_number" step="any" placeholder="Phone Number" value="">


                                </div>
                                <!-- GET THE DISPLAY OPTIONS -->

                                <div class="form-group  col-md-12 ">

                                    <label class="control-label" for="name">Type</label>
                                    <select class="form-control select2 " name="type" data-select2-id="1" tabindex="-1" aria-hidden="true">
                                        <option value="1" selected="selected" data-select2-id="3">Email</option>
                                        <option value="2">Whatsapp</option>
                                        <option value="3">Instagram</option>
                                        <option value="4">Massenger</option>
                                    </select>


                                </div>

                            </div>

                            <table id="acc_table"></table>
                            {{--</div>--}}


                            <!-- panel-body -->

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



@stop
