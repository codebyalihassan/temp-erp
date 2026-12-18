@extends('voyager::master')
@php  $access = new App\ImpUrl(); @endphp
@can('add',$access)
    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-link"></i>
                    {{ isset($impUrl) ? "Edit" : "Add New" }} Imp URL
                </p>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('message'))
                    <div class="alert alert-{{ Session::get('alert-type', 'info') }} alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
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
                        <form action="{{ isset($impUrl) ? url("admin/imp-urls/{$impUrl->id}") : url("admin/imp-urls") }}"
                              method="post" enctype="multipart/form-data">
                            @if(isset($impUrl))
                                @method("PUT")
                            @endif
                            @csrf
                            <div class="panel-body">
                                <legend class="" style="">Imp URL Information</legend>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">
                                            URL:<span class="color">*</span>
                                        </label>
                                        <input type="url" 
                                               class="form-control" 
                                               required 
                                               name="name" 
                                               placeholder="http://example.com or http://192.168.1.1"
                                               value="{{ old('name', isset($impUrl) ? $impUrl->name : '') }}"/>
                                        @error('name')
                                            <span class="text-danger">{{ $message }}</span>
                                        @enderror
                                        <small class="form-text text-muted">
                                            Enter a valid URL (e.g., http://example.com or http://192.168.1.1)
                                        </small>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="voyager-check"></i> {{ isset($impUrl) ? 'Update' : 'Create' }}
                                    </button>
                                    <a href="{{ url('admin/imp-urls') }}" class="btn btn-default">
                                        <i class="voyager-x"></i> Cancel
                                    </a>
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

