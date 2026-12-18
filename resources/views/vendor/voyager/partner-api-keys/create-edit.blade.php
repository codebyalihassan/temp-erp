@extends('voyager::master')

@php
    $isEdit = isset($record) && $record !== null;
@endphp

@section('page_header')
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <p class="page-title">
                    @if ($isEdit)
                        <i class="voyager-edit"></i>
                        Edit partner API key #{{ $record->id }}
                    @else
                        <i class="voyager-plus"></i>
                        Add partner API key
                    @endif
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="panel panel-bordered">
                    <div class="panel-heading">
                        <h4 class="panel-title">Details</h4>
                    </div>
                    <div class="panel-body">
                        @if ($errors->any())
                            <div class="alert alert-danger">
                                <ul style="margin: 0; padding-left: 18px;">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form action="{{ $isEdit ? url('admin/partner-api-keys/'.$record->id) : url('admin/partner-api-keys') }}" method="post">
                            @csrf
                            @if ($isEdit)
                                @method('PUT')
                            @endif
                            <div class="form-group">
                                <label for="domain">Website / domain</label>
                                <input type="text" name="domain" id="domain" class="form-control" value="{{ old('domain', $isEdit ? $record->domain : '') }}" required @unless($isEdit) placeholder="https://portal.example.com" @endunless>
                            </div>
                            <div class="form-group">
                                <label for="app_name">App name</label>
                                <input type="text" name="app_name" id="app_name" class="form-control" value="{{ old('app_name', $isEdit ? $record->app_name : '') }}" required @unless($isEdit) placeholder="Customer portal" @endunless>
                            </div>
                            <div class="form-group">
                                <label for="app_key">App key
                                    @unless ($isEdit)
                                        <span class="text-muted">(optional — auto-generated if empty)</span>
                                    @endunless
                                </label>
                                <input type="text" name="app_key" id="app_key" class="form-control" value="{{ old('app_key', $isEdit ? $record->app_key : '') }}" @unless($isEdit) placeholder="Leave blank to generate" @endunless>
                            </div>
                            <div class="form-group">
                                <label for="api_key">API key
                                    @unless ($isEdit)
                                        <span class="text-muted">(optional — auto-generated if empty)</span>
                                    @else
                                        <span class="text-muted">— leave unchanged unless rotating</span>
                                    @endunless
                                </label>
                                <input type="text" name="api_key" id="api_key" class="form-control" value="{{ old('api_key', $isEdit ? $record->api_key : '') }}" @unless($isEdit) placeholder="Leave blank to generate" @endunless>
                            </div>
                            <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
                            <a href="{{ url('admin/partner-api-keys') }}" class="btn btn-default">{{ $isEdit ? 'Back to list' : 'Cancel' }}</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
