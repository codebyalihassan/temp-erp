@extends('voyager::master')
@php  $landingPage=new App\Exhibition(); @endphp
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
        Edit Exhibition
    </p>

@stop

@section('content')

    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/exhibitions/'.$data->id)}}" method="POST" enctype="multipart/form-data">

                        <!-- CSRF TOKEN -->
                    {{ csrf_field() }}
                        @method('put')
                    <!-- PUT Method if we are editing -->

                        <div class="panel-body">

                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group col-md-3">
                                <label class="control-label" for="domain_name"> Name</label>
                                <input type="text" name="name" class="form-control" value="{{$data->name}}"  required>
                            </div>

                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group col-md-3">
                                <label class="control-label" for="main_title">Start Date</label>
                                <input type="date" name="start_date" value="{{$data->from}}" class="form-control"  required>
                            </div>

                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group col-md-3">
                                <label class="control-label" for="contact_title">End Title</label>
                                <input type="date" name="end_date" value="{{$data->end}}" class="form-control"  required>
                            </div>

                            <!-- GET THE DISPLAY OPTIONS -->
                            <div class="form-group col-md-3">
                                <label class="control-label" for="contact_number">Status</label>
                                <select name="status" class="form-control" required>

                                    <option @if($data->status==1) selected @endif value="1">Enable</option>
                                    <option @if($data->status==0) selected @endif value="0">Disable</option>

                                </select>
                            </div>


                            <div class="col-md-3" style="padding-left: 0px;">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Category<span class="color">*</span></label>
                                    <select class="form-control select2 expense_head" id="cat_id" name="cat_id">
                                        <option readonly value="">Select One</option>
                                        @foreach($exi_product_cat as $cat)
                                            <option @if($data->cat_id == $cat->id) selected @endif value="{{$cat->id}}">{{$cat->name}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="form-group col-md-6">
                                <label class="control-label" for="contact_number">Address</label>
                                <input type="text" name="address" value="{{$data->address}}" class="form-control"  required>
                            </div>


                            <div class="form-group  col-md-6 fire "  id="fire" data-dir="exhibitions">

                                <label class="font-weight-bold col-md-5" >Attach Proof:  </label>
                                <div class="progress  col-md-6 prog_set" id="">
                                    <progress value='0' max='100' style="width: 100%; margin-top: 0px;"
                                                                              id='progressBar'></progress>
                                </div>
                                <input id="po_attachment" type="file"  class="form-control firebase-upload-file" accept="image/jpeg,image/jpg"  name="" required>
                                <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                <input type="hidden" name="img" id="upic0" class="image-url-input" value="{{$data->logo}}">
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
