@extends('voyager::master')
@php  $customerset=App\Models\UsCustomerOrderImg::first();
 if ($customerset == null){
          $customerset = App\Models\ExpenseHead::first();;
      }
@endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add Base Price
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-4"></div>
            <div class="col-md-4  ">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/base-price-parents')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">


                                <!-- Adding / Editing -->

                                <!-- GET THE DISPLAY OPTIONS -->

                                <div class="form-group  col-md-12 " >

                                    <label class="control-label" for="name">Start</label>
                                    <input  required class="form-control" type="number" name="start" >


                                </div>
                                <div class="form-group  col-md-12 " >

                                    <label class="control-label" for="name">End</label>
                                    <input  required class="form-control" type="number" name="end" >


                                </div>
                                <div class="form-group  col-md-12 " >

                                    <label class="control-label" for="name">Type</label>
                                    <select  name="type" class="form-control select2">
                                        @foreach($type as $dt)
                                            <option value="{{$dt->id}}">{{$dt->name}}</option>
                                        @endforeach
                                    </select>


                                </div>
                                <!-- GET THE DISPLAY OPTIONS -->



                            </div><!-- panel-body -->


                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                        </div>
                    </form>

                </div>
            </div>
            <div class="col-md-4"></div>

        </div>
    </div>


@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/1.7.1/jquery.min.js" type="text/javascript"></script>

    <script>



    </script>
