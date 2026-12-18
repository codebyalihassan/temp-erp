@extends('voyager::master')

@php
    $businessCompanyModel = new App\Models\BusinessCompany();
@endphp
@can('add', $businessCompanyModel)
    @section('page_header')
        <p class="page-title">
            <i class="voyager-company"></i>
            {{ isset($businessCompany) && $businessCompany->id ? 'Edit' : 'Add New' }} Business Company
        </p>
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered">
                        <form action="{{ url('admin/business-companies' . (isset($businessCompany) && $businessCompany->id ? '/' . $businessCompany->id : '')) }}" 
                              method="POST" 
                              enctype="multipart/form-data">
                            @csrf
                            @if(isset($businessCompany) && $businessCompany->id)
                                @method('PUT')
                            @endif
                            <div class="panel-body">
                                <legend class="" style="">Business Company Information</legend>
                                
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Company Name <span class="color">*</span></label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="name" 
                                               name="name" 
                                               required 
                                               value="{{ isset($businessCompany) ? $businessCompany->name : old('name') }}" 
                                               placeholder="Enter company name"/>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="phone_no">Phone Number</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="phone_no" 
                                               name="phone_no" 
                                               value="{{ isset($businessCompany) ? $businessCompany->phone_no : old('phone_no') }}" 
                                               placeholder="Enter phone number"/>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="direct_no">Direct Number</label>
                                        <input type="text" 
                                               class="form-control" 
                                               id="direct_no" 
                                               name="direct_no" 
                                               value="{{ isset($businessCompany) ? $businessCompany->direct_no : old('direct_no') }}" 
                                               placeholder="Enter direct number"/>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="email">Email</label>
                                        <input type="email" 
                                               class="form-control" 
                                               id="email" 
                                               name="email" 
                                               value="{{ isset($businessCompany) ? $businessCompany->email : old('email') }}" 
                                               placeholder="company@example.com"/>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="website">Website</label>
                                        <input type="url" 
                                               class="form-control" 
                                               id="website" 
                                               name="website" 
                                               value="{{ isset($businessCompany) ? $businessCompany->website : old('website') }}" 
                                               placeholder="https://example.com"/>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="logo">Logo</label>
                                        <input type="hidden" class="__hidden" name="logo">
                                        <input type="file"
                                               id="logo"
                                               class="form-control file-upload" 
                                               accept="image/jpeg,image/png,image/jpg,image/gif"/>
                                        @if(isset($businessCompany) && $businessCompany->logo)
                                            <small class="text-muted">Current logo:</small>
                                            <div style="margin-top: 10px;">
                                                <img src="{{ Storage::disk('public')->url($businessCompany->logo) }}" 
                                                     alt="Logo" 
                                                     style="max-width: 200px; max-height: 100px;"/>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="usa_member_logo">USA Member Logo</label>
                                        <input type="hidden" class="__hidden" name="usa_member_logo">
                                        <input type="file" 
                                               class="form-control file-upload" 
                                               id="usa_member_logo" 
                                               accept="image/jpeg,image/png,image/jpg,image/gif"/>
                                        @if(isset($businessCompany) && $businessCompany->usa_member_logo)
                                            <small class="text-muted">Current USA member logo:</small>
                                            <div style="margin-top: 10px;">
                                                <img src="{{ Storage::disk('public')->url($businessCompany->usa_member_logo) }}" 
                                                     alt="USA Member Logo" 
                                                     style="max-width: 200px; max-height: 100px;"/>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="bbb_member_logo">BBB Member Logo</label>
                                        <input type="hidden" class="__hidden" name="bbb_member_logo">
                                        <input type="file"
                                               class="form-control file-upload"
                                               id="bbb_member_logo"
                                               accept="image/jpeg,image/png,image/jpg,image/gif"/>
                                        @if(isset($businessCompany) && $businessCompany->bbb_member_logo)
                                            <small class="text-muted">Current BBB member logo:</small>
                                            <div style="margin-top: 10px;">
                                                <img src="{{ Storage::disk('public')->url($businessCompany->bbb_member_logo) }}"
                                                     alt="BBB Member Logo"
                                                     style="max-width: 200px; max-height: 100px;"/>
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="panel-footer">
                                    <div class="col-md-12">
                                        <button type="submit" class="btn btn-primary save">
                                            {{ __('voyager::generic.save') }}
                                        </button>
                                        <a href="{{ url('admin/business-companies') }}" class="btn btn-default">
                                            {{ __('voyager::generic.cancel') }}
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    @stop
    @section('javascript')
        <script>
            
            
            $(document).on("change", ".file-upload", function (event) {
                const file = event.target.files[0];
                const hiddenInput = event.target.closest(".form-group").querySelector("input.__hidden");
                console.log('hiddenInput', hiddenInput);
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (e) {
                        const base64Image = e.target.result;
                        hiddenInput.value = base64Image;
                        console.log('Base64 image:', base64Image);
                    };
                    reader.readAsDataURL(file);
                }
            })
        </script>
    @stop
@endcan
