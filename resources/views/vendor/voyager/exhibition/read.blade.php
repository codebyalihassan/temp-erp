@extends('voyager::master')
@php  $landing=App\LandingPage::first(); @endphp
@can('read',$landing)
@section('page_header')

    <h1 class="page-title">
        <i class=""></i> {{ __('voyager::generic.viewing') }}

        <a href="{{url('admin/landing-pages/'.$landingPage->id.'/edit')}}" class="btn btn-info customBtn">
            <span class="voyager-pen"></span>&nbsp;
            {{ __('voyager::generic.edit') }}
        </a>

        {{--<a href="javascript:;" title="{{ __('voyager::generic.delete') }}" class="btn btn-danger customBtn" data-id="" id="">--}}
        {{--<i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">{{ __('voyager::generic.delete') }}</span>--}}
        {{--</a>--}}

        <a href="{{url('admin/landing-pages')}}" class="btn btn-warning customBtn">
            <span class="voyager-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>
    </h1>
    <style>
        .pointer 
        {
            cursor: pointer;
        }
    </style>
@stop

@section('content')
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="panel panel-bordered" style="padding-bottom:5px;">
                    <div class="row">

                        <!-- GET THE DISPLAY OPTIONS -->
                        <div class="form-group col-md-3">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Domain Name</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <p>{{$landingPage->domain_name}}</p>
                            </div>
                            <hr style="margin:0;">
                        </div>

                        <!-- GET THE DISPLAY OPTIONS -->
                        <div class="form-group col-md-3">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Main Title</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <p>{{$landingPage->main_title}}</p>
                            </div>
                            <hr style="margin:0;">
                        </div>

                        <!-- GET THE DISPLAY OPTIONS -->
                        <div class="form-group col-md-3">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Contact Title</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <p>{{$landingPage->contact_title}}</p>
                            </div>
                            <hr style="margin:0;">
                        </div>

                        <!-- GET THE DISPLAY OPTIONS -->
                        <div class="form-group col-md-3">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Contact Number</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <p>{{$landingPage->contact_number}}</p>
                            </div>
                            <hr style="margin:0;">
                        </div>

                        <!-- panel-body -->
                        <div class="col-md-4">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Logo</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <img class="img-responsives" src="{{$landingPage->logo}}" style="width:80%">
                            </div>
                            <hr style="margin:0;">
                        </div>

                        <!-- panel-body -->
                        <div class="col-md-4">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Product Image</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <img class="img-responsives" src="{{$landingPage->product_image}}" style="width:80%">
                            </div>
                            <hr style="margin:0;">
                        </div>

                        <!-- panel-body -->
                        <div class="col-md-4">
                            <div class="panel-heading" style="border-bottom:0;">
                                <h3 class="panel-title">Background Image</h3>
                            </div>
                            <div class="panel-body" style="padding-top:0;">
                                <img class="img-responsives" src="{{$landingPage->background_image}}" style="width:80%">
                            </div>
                            <hr style="margin:0;">
                        </div>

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
        $(document).ready(function () {
            $('.side-body').multilingual();
        });
    </script>
    <script src="{{ voyager_asset('js/multilingual.js') }}"></script>

    <script>

        function customer_ship_to(Button,Target){
            (Button).addEventListener("click", function() {
                var response=copyToClipboard((Target));
                if (response == true){
                    toastr.success('Copied Successfully')
                }
            });
        }


        document.getElementById("companyNameButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("companyNameTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });

        document.getElementById("companyNameButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("companyNameTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("nameButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("nameTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("phoneNoButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("phoneNoTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("emailButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("emailTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("addressButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("addressTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("cityButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("cityTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("stateButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("stateTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("zipcodeButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("zipcodeTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });
        document.getElementById("websiteButton").addEventListener("click", function() {
            var response=copyToClipboard(document.getElementById("websiteTarget"));
            if (response == true){
                toastr.success('Copied Successfully')
            }
        });

        function copyToClipboard(elem) {
            // create hidden text element, if it doesn't already exist
            var targetId = "_hiddenCopyText_";
            var isInput = elem.tagName === "INPUT" || elem.tagName === "TEXTAREA";
            var origSelectionStart, origSelectionEnd;
            if (isInput) {
                // can just use the original source element for the selection and copy
                target = elem;
                origSelectionStart = elem.selectionStart;
                origSelectionEnd = elem.selectionEnd;
            } else {
                // must use a temporary form element for the selection and copy
                target = document.getElementById(targetId);
                if (!target) {
                    var target = document.createElement("textarea");
                    target.style.position = "absolute";
                    target.style.left = "-9999px";
                    target.style.top = "0";
                    target.id = targetId;
                    document.body.appendChild(target);
                }
                target.textContent = elem.textContent;
            }
            // select the content
            var currentFocus = document.activeElement;
            target.focus();
            target.setSelectionRange(0, target.value.length);

            // copy the selection
            var succeed;
            try {
                succeed = document.execCommand("copy");
            } catch(e) {
                succeed = false;
            }
            // restore original focus
            if (currentFocus && typeof currentFocus.focus === "function") {
                currentFocus.focus();
            }

            if (isInput) {
                // restore prior selection
                elem.setSelectionRange(origSelectionStart, origSelectionEnd);
            } else {
                // clear temporary content
                target.textContent = "";
            }
            return succeed;
        }
        var deleteFormAction;
        $('.delete').on('click', function (e) {
            var form = $('#delete_form')[0];

            if (!deleteFormAction) {
                // Save form action initial value
                deleteFormAction = form.action;
            }

            form.action = deleteFormAction.match(/\/[0-9]+$/)
                ? deleteFormAction.replace(/([0-9]+$)/, $(this).data('id'))
                : deleteFormAction + '/' + $(this).data('id');

            $('#delete_modal').modal('show');
        });

    </script>
@stop
