@extends('voyager::master')
@php  $customerset=new App\Models\UsCustomer(); @endphp
@can('add',$customerset)
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            {{@$subCharge ? "Edit" : "Add New"}} Leave Application
        </p>
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form action="{{url('admin/ups-fuel-subcharges'.(@$subCharge ? '/'.$subCharge->id : ''))}}" method="POST"
                              enctype="multipart/form-data">
                            @csrf
                            @if(@$subCharge)

                            {{@$subCharge ? method_field('PUT') : ''}}
                            @endif
                            <div class="panel-body">
                                <legend class="" style="">Fuel Sub Charge</legend>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Rate: (%)<span
                                                class="color">*</span></label>
                                        <input type="number" step="any" class="form-control" required name="rate" value="{!! @$subCharge->rate ?? '' !!}"/>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Date From:<span
                                                class="color">*</span></label>
                                        <input type="date" class="form-control" id="from" @if(@$subCharge->from) @else readonly @endif required name="from" value="{!! @$subCharge->from ?? $last_date !!}"/>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Date To:<span
                                                class="color">*</span></label>
                                        <input type="date" class="form-control" min="{{$last_date}}" required id="to" name="to" value="{!! @$subCharge->to ?? '' !!}"/>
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
        const fromInput = document.getElementById("from")
        const toInput = document.getElementById("to")
        document.addEventListener("change",function (event){
            if(event.target === fromInput){
                toInput.setAttribute("min", fromInput.value);
            }
        })


    </script>
@stop
