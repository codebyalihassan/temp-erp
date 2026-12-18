@extends('voyager::master')
@php($access = new App\QueryShipmentCost())
@can('add',$access)
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            {{@$query_shipment_cost ? "Edit" : "Add New"}} Query Shipment Cost
        </p>
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form
                            action="{{@$query_shipment_cost ? url("admin/query-shipment-costs/{$query_shipment_cost->id}") : url("admin/query-shipment-costs")}}"
                            method="POST"
                            enctype="multipart/form-data">
                            @csrf
                            {{@$query_shipment_cost ? method_field('PUT') : ''}}
                            <div class="panel-body">
                                <legend class="" style="">Query Shipment Cost</legend>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Query Shipment:<span class="color">*</span>
                                        </label>
                                        <select name="query_shipment_id" class="form-control select2">
                                            <option value="">Please Select</option>
                                            @foreach($query_shipments as $query_shipment)
                                                <option value="{{$query_shipment->id}}" @if(@$query_shipment_cost->query_shipment_id == $query_shipment->id) selected @endif>{{$query_shipment->service}} ({{$query_shipment->time}})</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Unit Type:<span class="color">*</span>
                                        </label>
                                        <select name="unit_type" class="form-control select2">
{{--                                            <option value="">Please Select</option>--}}
                                            @foreach(["lb","kg"] as $unit_type)
                                                <option value="{{$unit_type}}" @if(@$query_shipment_cost->unit_type == $unit_type) selected @endif>{{strtoupper($unit_type)}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            From:<span class="color">*</span>
                                        </label>
                                        <input step="any" type="number" name="from" class="form-control" required value="{{old('from',@$query_shipment_cost->from)}}" />
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            To:<span class="color">*</span>
                                        </label>
                                        <input step="any" type="number" name="to" class="form-control" required value="{{old('to',@$query_shipment_cost->to)}}" />
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Pak Rate:<span class="color">*</span>
                                        </label>
                                        <input step="any" type="number" name="pak_rate" class="form-control" required value="{{old('pak_rate',@$query_shipment_cost->pak_total)}}" />
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            China Rate:<span class="color">*</span>
                                        </label>
                                        <input step="any" type="number" name="china_rate" class="form-control" required value="{{old('china_rate',@$query_shipment_cost->china_total)}}" />
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            USA Rate:<span class="color">*</span>
                                        </label>
                                        <input step="any" type="number" name="usa_rate" class="form-control" required value="{{old('usa_rate',@$query_shipment_cost->usa_total)}}" />
                                    </div>
                                </div>
                                <div class="panel-footer">
                                    <div class="col-md-12">
                                        <button type="submit"
                                                class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                                    </div>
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
    <script>
    </script>
@stop
