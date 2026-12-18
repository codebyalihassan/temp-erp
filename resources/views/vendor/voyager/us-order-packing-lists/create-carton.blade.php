@extends('voyager::master')
@php  $jobcardss=new App\Models\UsOrderPackingList(); @endphp
@can('add',$jobcardss)
    @section('css')
    @stop
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Tracking ID
        </p>

    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-lg-1 "></div>
                <div class="col-lg-10 col-md-12">

                    <div class="panel panel-bordered">
                        <form action="{{url('admin/us-order-packing-lists/update-carton')}}" method="POST"
                              enctype="multipart/form-data">
                            @csrf()
                            <input type="hidden" name="packing_list_id" value="{{$packing_list_id}}">
                            <input type="hidden" name="detail_id" value="{{$detail_id}}">
                            <input type="hidden" name="carton" value="{{$carton_no}}">
                            <div class="panel-body">
                                <legend class="" style="">Tracking ID</legend>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <input type="text" required class="form-control" name="tracking_id"
                                               placeholder="Enter Tracking ID" @if($carton) value="{{$carton->tracking_id}}" @endif>
                                    </div>
                                </div>
                                <div class="panel-footer">
                                    <button type="submit"  class="btn btn-primary">{{ __('voyager::generic.save') }}</button>
                                </div>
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
