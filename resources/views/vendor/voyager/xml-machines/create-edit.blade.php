@extends('voyager::master')
@php  $access = new App\XmlMachine(); @endphp
@can('add',$access)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class=""></i>
                    {{@$machine ? "Edit" : "Add New"}} Product
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form action="{{@$machine ? url("admin/xml-machines/{$machine->id}") : url("admin/xml-machines")}}"
                              method="post" enctype="multipart/form-data">
                            @if(@$machine)
                                @method("PUT")
                            @endif
                            @csrf
                            <div class="panel-body">
                                <legend class="" style="">Xml Machine</legend>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Name:<span class="color">*</span>
                                        </label>
                                        <input type="text" class="form-control" required name="name" placeholder="Name"
                                               value="{{ @$machine->name }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Color:<span class="color">*</span>
                                        </label>
                                        <input type="number" class="form-control" required name="color" placeholder="Color"
                                               value="{{ @$machine->color }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Die Cutting:<span class="color">*</span>
                                        </label>
                                        <input type="text" class="form-control" required name="die_cutting" placeholder="Die Cutting"
                                               value="{{ @$machine->die_cutting }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Die Making:<span class="color">*</span>
                                        </label>
                                        <input type="text" class="form-control" required name="die_making" placeholder="Die Making"
                                               value="{{ @$machine->die_making }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Material:<span class="color">*</span>
                                        </label>
                                        <input type="text" class="form-control" required name="material" placeholder="Material"
                                               value="{{ @$machine->material }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Machine Inflow Name:<span class="color">*</span>
                                        </label>
                                        <input type="text" class="form-control" required name="machine_inflow_name" placeholder="Machine Inflow Name"
                                               value="{{ @$machine->machine_inflow_name }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Max Color:<span class="color">*</span>
                                        </label>
                                        <input type="number" class="form-control" required name="max_color" placeholder="Max Color"
                                               value="{{ @$machine->max_color }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Qty Check:<span class="color">*</span>
                                        </label>
                                        <input type="number" class="form-control" required name="qty_check" placeholder="Qty Check"
                                               value="{{ @$machine->qty_check }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Width:<span class="color">*</span>
                                        </label>
                                        <input type="number" class="form-control" required name="width" placeholder="Width"
                                               value="{{ @$machine->width }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Length:<span class="color">*</span>
                                        </label>
                                        <input type="number" class="form-control" required name="length" placeholder="Length"
                                               value="{{ @$machine->length }}"/>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Country Source:<span class="color">*</span>
                                        </label>
                                        <select name="country" class="form-control select2" required>
                                            <option value="">Please Select</option>
                                            @foreach($countries as $country)
                                                <option value="{{$country->id}}"
                                                        @if(@$machine->country == $country->id) selected @endif
                                                >{{$country->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            File Type:<span class="color">*</span>
                                        </label>
                                        <select name="file_type" class="form-control select2" required>
                                            <option value="">Please Select</option>
                                            @foreach($types as $type)
                                                <option value="{{$type->id}}"
                                                        @if(@$machine->file_type == $type->id) selected @endif
                                                >{{$type->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Locations:<span class="color">*</span>
                                        </label>
                                        <select name="location_id" class="form-control select2" required>
                                            <option value="">Please Select</option>
                                            @foreach($locations as $location)
                                                <option value="{{$location->id}}"
                                                        @if(@$machine->location_id == $location->id) selected @endif
                                                >{{$location->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @if(@$machines && !@$machine)
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            Clone From:<span class="color">*</span>
                                        </label>
                                        <select name="clone_from" class="form-control select2" required>
                                            <option value="">Please Select</option>
                                            @foreach($machines as $singleMachine)
                                                <option value="{{$singleMachine->id}}"
                                                >{{$singleMachine->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                @endif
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
