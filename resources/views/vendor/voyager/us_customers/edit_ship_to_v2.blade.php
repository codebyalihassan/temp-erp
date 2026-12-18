@extends('voyager::master')
@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('edit',$customerset)
@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        .color { color: red; }
        .row > [class*=col-] { margin-bottom: 5px; }
    </style>
@stop

@section('page_header')
    <p class="page-title">
        Edit Ship To <small class="text-muted">(Worldwide v2)</small>
    </p>
    <a href="{{ url('admin/us-customers/'.$customer_shipto->customer_id.'/edit') }}" class="btn btn-success">Return Back</a>
    {!! showColorWingTag(@$customer_shipto->customer->company_id) !!}
@stop

@section('content')
    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <form action="{{ url('admin/us-customers/'.$customer_shipto->id.'/ship-to-v2/update') }}"
                          method="POST" enctype="multipart/form-data">
                        {{ csrf_field() }}
                        @include('vendor.voyager.us_customers._add_shipto_fields_v2')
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
    <script>
        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });
    </script>
@stop
