@extends('voyager::master')

@php
    $businessCompanyModel = new App\Models\BusinessCompany();
@endphp
@can('read', $businessCompanyModel)
    @section('page_header')
        <p class="page-title">
            <i class="voyager-company"></i>
            View Business Company
        </p>
    @stop

    @section('content')
        <div class="page-content read container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered" style="padding-bottom: 5px;">
                        <div class="panel-heading" style="border-bottom: 0;">
                            <h3 class="panel-title">{{ $businessCompany->name }}</h3>
                        </div>
                        <div class="panel-body" style="padding-top: 0;">
                            <div class="row">
                                <div class="col-md-6">
                                    <table class="table table-striped">
                                        <tbody>
                                            <tr>
                                                <td><strong>Company Name</strong></td>
                                                <td>{{ $businessCompany->name }}</td>
                                            </tr>
                                            @if($businessCompany->phone_no)
                                                <tr>
                                                    <td><strong>Phone Number</strong></td>
                                                    <td>{{ $businessCompany->phone_no }}</td>
                                                </tr>
                                            @endif
                                            @if($businessCompany->direct_no)
                                                <tr>
                                                    <td><strong>Direct Number</strong></td>
                                                    <td>{{ $businessCompany->direct_no }}</td>
                                                </tr>
                                            @endif
                                            @if($businessCompany->email)
                                                <tr>
                                                    <td><strong>Email</strong></td>
                                                    <td><a href="mailto:{{ $businessCompany->email }}">{{ $businessCompany->email }}</a></td>
                                                </tr>
                                            @endif
                                            @if($businessCompany->website)
                                                <tr>
                                                    <td><strong>Website</strong></td>
                                                    <td><a href="{{ str_replace('https://', '',$businessCompany->website) }}" target="_blank">{{ $businessCompany->website }}</a></td>
                                                </tr>
                                            @endif
                                            <tr>
                                                <td><strong>Created At</strong></td>
                                                <td>{{ $businessCompany->created_at ? $businessCompany->created_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                                            </tr>
                                            <tr>
                                                <td><strong>Updated At</strong></td>
                                                <td>{{ $businessCompany->updated_at ? $businessCompany->updated_at->format('Y-m-d H:i:s') : 'N/A' }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="col-md-6">
                                    @if($businessCompany->logo)
                                        <div class="form-group">
                                            <label class="font-weight-bold">Logo</label>
                                            <div>
                                                <img src="{{ Storage::disk('public')->url($businessCompany->logo) }}" 
                                                     alt="Logo" 
                                                     style="max-width: 300px; max-height: 200px; border: 1px solid #ddd; padding: 5px;"/>
                                            </div>
                                        </div>
                                    @endif
                                    
                                    @if($businessCompany->usa_member_logo)
                                        <div class="form-group">
                                            <label class="font-weight-bold">USA Member Logo</label>
                                            <div>
                                                <img src="{{ Storage::disk('public')->url($businessCompany->usa_member_logo) }}" 
                                                     alt="USA Member Logo" 
                                                     style="max-width: 300px; max-height: 200px; border: 1px solid #ddd; padding: 5px;"/>
                                            </div>
                                        </div>
                                    @endif

                                    @if($businessCompany->bbb_member_logo)
                                        <div class="form-group">
                                            <label class="font-weight-bold">BBB Member Logo</label>
                                            <div>
                                                <img src="{{ Storage::disk('public')->url($businessCompany->bbb_member_logo) }}"
                                                     alt="BBB Member Logo"
                                                     style="max-width: 300px; max-height: 200px; border: 1px solid #ddd; padding: 5px;"/>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                        <div class="panel-footer">
                            <a href="{{ route('business-companies.index') }}" class="btn btn-default">
                                {{ __('voyager::generic.back') }}
                            </a>
                            @can('edit', $businessCompanyModel)
                                <a href="{{ route('business-companies.edit', $businessCompany->id) }}" class="btn btn-primary">
                                    {{ __('voyager::generic.edit') }}
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop
@endcan
