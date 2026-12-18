@extends('voyager::master')
@if(checkUserRoles("admin","sales"))
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Change Shipment Address
        </p>

    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <form action="{{url("/admin/change-address-post/{$type}/{$id}")}}" method="post">
                                @csrf
                                <div class="form-group">
                                    <h3>{{ucfirst($type)}} No: <span style="font-weight: 600">{{$refNo}}</span></h3>
                                </div>
                                <div class="form-group">


                                    <label class="control-label">Shipment Address:<span class="color">*</span></label>
                                    <select class="form-control select2" name="address_id">
                                        <option value="">Select One</option>
                                        @foreach($addresses as $address)
                                            <option value="{{$address->id}}" @if($address->id == $address_id) selected @endif>{{"{$address->company_name} - ({$address->address}, {$address->street}, {$address->city}, {$address->state}, {$address->zipcode})"}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group">
                                    <button class="btn btn-success" type="submit">Submit</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endif
