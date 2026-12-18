@extends('voyager::master')
@php  $customerset=App\Models\UsExhibitionLead::first(); @endphp
@can('add',$customerset)
@section('css')
    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }.row>[class*=col-] {
              margin-bottom: 0px;
         }.row {
              margin-right: 0;
              margin-left: 0;
          }b, optgroup, strong {
               font-weight: 500;
           }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Add Leads
    </p>

@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form action="{{url('admin/us-exhibition-leads')}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <div class="panel-body">

                        <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Lead Info</legend>
                            <input type="hidden" name="exhibition_id" value="{{$exhibition_id}}">
                            <div class="row">

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Attach Front Picture:</label>
                                    <input type="file" accept="image/png,image/jpg,image/jpeg" class="form-control" name="front_picture" >
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Attach Back Picture:</label>
                                    <input type="file" accept="image/png,image/jpg,image/jpeg" class="form-control" name="back_picture" >
                                </div>
                            </div>

                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                        <input type="text" required class="form-control" name="company_name" placeholder="Enter Company Name">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Contact Person Name:<span class="color">*</span></label>
                                        <input type="text"  class="form-control" name="contact_person_name" placeholder="Enter Contact Person Name">
                                    </div>
                                </div>

                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Office Number:</label>
                                        <input type="text" step="any"  class="form-control" name="office_number" placeholder="Enter Office Number">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Mobile Number:</label>
                                        <input type="text" step="any" class="form-control" name="mobile_number" placeholder="Enter Mobile Number">
                                    </div>
                                </div>

                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Email:</label>
                                        <input type="email"  class="form-control" name="email" placeholder="Enter Email">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Website:</label>
                                        <input type="text"  class="form-control" name="website" placeholder="Enter Website">
                                    </div>
                                </div>

                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Address:</label>
                                        <input type="text"  class="form-control" name="address" placeholder="Enter Address">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">City:</label>
{{--                                        <select class="form-control select2" name="city">--}}
{{--                                            <option value=""></option>--}}
{{--                                            @foreach($us_cities as $city)--}}
{{--                                                <option value="{{$city->city}}">{{$city->city}}</option>--}}
{{--                                            @endforeach--}}
{{--                                        </select>--}}
                                        <input type="text"  class="form-control" name="city" placeholder="Enter City">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">ZipCode:</label>
                                        <input type="number"  class="form-control" name="zipcode" placeholder="Enter ZipCode">
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">State:</label>
{{--                                        <select class="form-control select2" name="state">--}}
{{--                                            <option value=""></option>--}}
{{--                                            @foreach($us_cities as $city)--}}
{{--                                                <option value="{{$city->state_id}}">{{$city->state_id}}</option>--}}
{{--                                            @endforeach--}}
{{--                                        </select>--}}
                                        <input type="text"  class="form-control" name="state" placeholder="Enter State">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Interested In:</label>
                                    <div>
                                    <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" value="mylar_bag">Mylar Bag</label>
                                    <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" value="labels">Labels</label>
                                    <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" value="display_box">Display Box</label>
                                    <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" value="unit_box">Unit Box</label>
                                    <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" value="artwork_design">Artwork Design</label>
                                    <label class="checkbox-inline"><input type="checkbox" name="interested_in[]" value="others">Other</label>
                                    </div>
{{--                                    <input type="checkbox"  class="form-control" name="interested_in" >--}}
                                </div>
                            </div>
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Priority:</label>
                                        <div>
                                            <label class="radio-inline"><input type="radio" name="priority" value="very_interested"><b>Very Interested</b></label>
                                            <label class="radio-inline"><input type="radio" name="priority" value="moderate"><b>Moderate</b></label>
                                            <label class="radio-inline"><input type="radio" name="priority" value="rare"><b>Rare</b></label>
                                        </div>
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

@stop
