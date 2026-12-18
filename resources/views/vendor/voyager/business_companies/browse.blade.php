@extends('voyager::master')

@php
    $businessCompany = new App\Models\BusinessCompany();
@endphp
@can('browse', $businessCompany)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-company"></i>
                        Business Companies
                    </p>
                    <a href="{{ url('admin/business-companies/create') }}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>{{ __('voyager::generic.add_new') }}</span>
                    </a>
                </div>
                <div class="col-md-6" style="margin-bottom: 0px">
                    @if ($message = Session::get('message'))
                        <div class="alert alert-{{ Session::get('alert-type', 'success') }} alert-block" style="opacity: 0.7">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <div class="panel-body">
                            <div class="table-responsive">
                                <table id="example" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>ID</th>
                                            <th>Company Name</th>
                                            <th>Phone Number</th>
                                            <th>Direct Number</th>
                                            <th>Email</th>
                                            <th>Website</th>
                                            <th>Logo</th>
                                            <th>USA Member Logo</th>
                                            <th>BBB Member Logo</th>
                                            <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @if(count($businessCompanies) > 0)
                                            @foreach($businessCompanies as $company)
                                                <tr>
                                                    <td>{{ $company->id }}</td>
                                                    <td>{{ $company->name }}</td>
                                                    <td>{{ $company->phone_no ?? 'N/A' }}</td>
                                                    <td>{{ $company->direct_no ?? 'N/A' }}</td>
                                                    <td>
                                                        @if($company->email)
                                                            <a href="mailto:{{ $company->email }}">{{ $company->email }}</a>
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($company->website)
                                                            <a href="{{ $company->website }}" target="_blank">{{ str_replace('https://', '',$company->website) }}</a>
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($company->logo)
                                                            <img src="{{ Storage::disk('public')->url($company->logo) }}" 
                                                                 alt="Logo" 
                                                                 style="max-width: 50px; max-height: 50px;"/>
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($company->usa_member_logo)
                                                            <img src="{{ Storage::disk('public')->url($company->usa_member_logo) }}" 
                                                                 alt="USA Member Logo" 
                                                                 style="max-width: 50px; max-height: 50px;"/>
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                    <td>
                                                        @if($company->bbb_member_logo)
                                                            <img src="{{ Storage::disk('public')->url($company->bbb_member_logo) }}"
                                                                 alt="BBB Member Logo"
                                                                 style="max-width: 50px; max-height: 50px;"/>
                                                        @else
                                                            N/A
                                                        @endif
                                                    </td>
                                                    <td class="no-sort no-click text-right" id="bread-actions">
                                                        <div class="btn-toolbar">
                                                            <a href="{{ url('admin/business-companies/'. $company->id) }}" 
                                                               class="btn btn-warning pull-right" 
                                                               style="text-decoration: none; font-size: 12px; padding: 5px 7px; margin-left: 5px;">
                                                                <i class="voyager-eye"></i> <span>View</span>
                                                            </a>
                                                            <a href="{{ url('admin/business-companies/'.$company->id.'/edit') }}" 
                                                               class="btn btn-primary pull-right" 
                                                               style="text-decoration: none; font-size: 12px; padding: 5px 7px; margin-left: 5px;">
                                                                <i class="voyager-edit"></i> <span>Edit</span>
                                                            </a>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @else
                                            <tr>
                                                <td colspan="10" class="text-center">No business companies found.</td>
                                            </tr>
                                        @endif
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @stop

    @section('javascript')
        <script>
            $(document).ready(function() {
                $('#example').DataTable({
                    "order": false,
                    "pageLength": 50
                });
            });
        </script>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
