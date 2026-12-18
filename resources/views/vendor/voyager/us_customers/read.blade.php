@extends('voyager::master')
@php  $customerset=App\Models\UsCustomer::first(); @endphp
@can('read',$customerset)


@section('page_header')
    <h1 class="page-title">
        <i class=""></i> {{ __('voyager::generic.viewing') }}

        <a href="{{url('admin/us-customers/'.$customer->id.'/edit')}}" class="btn btn-info customBtn">
            <span class="voyager-pen"></span>&nbsp;
            {{ __('voyager::generic.edit') }}
        </a>

        <a href="{{url('admin/customer-reports/'.$customer->id.'/summary')}}" class="btn btn-success customBtn">
            <span class="voyager-bar-chart"></span>&nbsp;
            Summary Report
        </a>

        {{--<a href="javascript:;" title="{{ __('voyager::generic.delete') }}" class="btn btn-danger customBtn" data-id="" id="">--}}
        {{--<i class="voyager-trash"></i> <span class="hidden-xs hidden-sm">{{ __('voyager::generic.delete') }}</span>--}}
        {{--</a>--}}


        <a href="{{url('admin/us-customers')}}" class="btn btn-warning customBtn">
            <span class="voyager-list"></span>&nbsp;
            {{ __('voyager::generic.return_to_list') }}
        </a>
    </h1>
    <style>.pointer {cursor: pointer;}</style>
@stop

@section('content')
    <div class="page-content read container-fluid">
        <div class="row">
            <div class="col-md-6">
{{--@dd($customer->phone_no);--}}
                <div class="panel panel-bordered" style="padding-bottom:0px;">
                    <!-- form start -->
                    <legend>Customer Info</legend>
                    <ul>
                        <li>Company Name : <span id="companyNameTarget">{{$customer->company_name}}</span> &nbsp;<i class="fas fa-copy pointer" id="companyNameButton"></i></li>
                        <li>Name : <span id="nameTarget">{{$customer->name}}</span> &nbsp;<i class="fas fa-copy pointer" id="nameButton"></i></li>
                        <li>Phone NO : <span id="phoneNoTarget">{{$customer->phone_no}}</span> &nbsp;<i class="fas fa-copy pointer" id="phoneNoButton"></i></li>
                        <li>Email : <span id="emailTarget">{{$customer->email}}</span> &nbsp;<i class="fas fa-copy pointer" id="emailButton"></i></li>
                        <li>Address : <span id="addressTarget">{{$customer->address}}</span> &nbsp;<i class="fas fa-copy pointer" id="addressButton"></i></li>
                        <li>City : <span id="cityTarget">{{$customer->city}}</span> &nbsp;<i class="fas fa-copy pointer" id="cityButton"></i></li>
                        <li>State : <span id="stateTarget">{{$customer->state}}</span> &nbsp;<i class="fas fa-copy pointer" id="stateButton"></i></li>
                        <li>Postal Code : <span id="zipcodeTarget">{{$customer->zipcode}}</span> &nbsp;<i class="fas fa-copy pointer" id="zipcodeButton"></i></li>
                        <li>Website : <span id="websiteTarget">{{$customer->website}}</span> &nbsp;<i class="fas fa-copy pointer" id="websiteButton"></i></li>
                        <li>Str/Apr/Build : <span class="copydata">{{$customer->street}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                        <li>WhatsApp: <span class="copydata">{{$customer->whatsapp}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                        <li>Mobile : <span class="copydata">{{$customer->mobile}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                    </ul>

                </div>

            </div>
            <div class="col-md-6">

                <div class="panel panel-bordered" style="padding-bottom:0px;">
                    <!-- form start -->
                    <legend>Ship To Info</legend>
                    <input type="hidden" class="ship_tos" value="{{$customer->customer_ship_to}}">
                    @if(count($customer->customer_ship_to)>0)
                    @foreach($customer->customer_ship_to as $key=> $ship_to)
                        <h4 style="margin-left: 15px">NO {{$key+1}}</h4>
                    <ul>
                        <li>Company Name : <span id="stcompanyNameTarget{{$key}}"> {{$ship_to->company_name}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stcompanyNameButton{{$key}},stcompanyNameTarget{{$key}})" id="stcompanyNameButton{{$key}}"></i></li>
                        <li>Name : <span id="stnameTarget{{$key}}">{{$ship_to->name}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stnameButton{{$key}},stnameTarget{{$key}})" id="stnameButton{{$key}}"></i></li>
                        <li>Phone NO : <span id="stphoneNoTarget{{$key}}">{{$ship_to->phone_no}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stphoneNoButton{{$key}},stphoneNoTarget{{$key}})" id="stphoneNoButton{{$key}}"></i></li>
                        <li>Email : <span id="stemailTarget{{$key}}">{{$ship_to->email}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stemailButton{{$key}},stemailTarget{{$key}})" id="stemailButton{{$key}}"></i></li>
                        <li>Address :<span id="staddressTarget{{$key}}">{{$ship_to->address}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(staddressButton{{$key}},staddressTarget{{$key}})" id="staddressButton{{$key}}"></i></li>
                        <li>City : <span id="stcityTarget{{$key}}">{{$ship_to->city}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stcityButton{{$key}},stcityTarget{{$key}})" id="stcityButton{{$key}}"></i></li>
                        <li>State : <span id="ststateTarget{{$key}}">{{$ship_to->state}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(ststateButton{{$key}},ststateTarget{{$key}})" id="ststateButton{{$key}}"></i></li>
                        <li>Postal Code : <span id="stzipcodeTarget{{$key}}">{{$ship_to->zipcode}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stzipcodeButton{{$key}},stzipcodeTarget{{$key}})" id="stzipcodeButton{{$key}}"></i></li>
                        <li>Website : <span id="stwebsiteTarget{{$key}}">{{$ship_to->website}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stwebsiteButton{{$key}},stwebsiteTarget{{$key}})" id="stwebsiteButton{{$key}}"></i></li>
                        <li>Str/Apr/Build : <span class="copydata">{{$ship_to->street}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                        <li>WhatsApp: <span class="copydata">{{$ship_to->whatsapp}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                        <li>Mobile : <span class="copydata">{{$ship_to->mobile}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                    </ul>
                    <hr >
                    @endforeach
                    @endif

                </div>

            </div>
            <div class="col-md-6">
                {{--@dd($customer->phone_no);--}}
                <div class="panel panel-bordered" style="padding-bottom:0px;">
                    <!-- form start -->
                    <legend>Validated Address</legend>
                    <ul>

                        <li style="font-weight: bolder"><span class="copydata">{{$customer->lookup}}</span><i class="fas fa-copy pointer copybutton"></i></li>
                    </ul>

                </div>

            </div>
            <div class="col-md-6">

                <div class="panel panel-bordered" style="padding-bottom:0px;">
                    <!-- form start -->
                    <legend>Contact All</legend>
                    <input type="hidden" class="ship_tos" value="{{$customer->customer_ship_to}}">
                    @if($customer->contact_all->count()>0)
                        @foreach($customer->contact_all as $key=> $contact)
                            <h4 style="margin-left: 15px">NO {{$key+1}}</h4>
                            <ul>
                                <li>First Name :{{$contact->f_name}}</li>
                                <li>Last Name :{{$contact->l_name}}</li>
                                <li>Email :{{$contact->email}}</li>
                                <li>Phone :{{$contact->phone}}</li>
                                <li>Mobile :{{$contact->mobile}}</li>
{{--                                <li>Company Name : <span id="stcompanyNameTarget{{$key}}"> {{$ship_to->company_name}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stcompanyNameButton{{$key}},stcompanyNameTarget{{$key}})" id="stcompanyNameButton{{$key}}"></i></li>--}}
{{--                                <li>Name : <span id="stnameTarget{{$key}}">{{$ship_to->name}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stnameButton{{$key}},stnameTarget{{$key}})" id="stnameButton{{$key}}"></i></li>--}}
{{--                                <li>Phone NO : <span id="stphoneNoTarget{{$key}}">{{$ship_to->phone_no}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stphoneNoButton{{$key}},stphoneNoTarget{{$key}})" id="stphoneNoButton{{$key}}"></i></li>--}}
{{--                                <li>Email : <span id="stemailTarget{{$key}}">{{$ship_to->email}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stemailButton{{$key}},stemailTarget{{$key}})" id="stemailButton{{$key}}"></i></li>--}}
{{--                                <li>Address :<span id="staddressTarget{{$key}}">{{$ship_to->address}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(staddressButton{{$key}},staddressTarget{{$key}})" id="staddressButton{{$key}}"></i></li>--}}
{{--                                <li>City : <span id="stcityTarget{{$key}}">{{$ship_to->city}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stcityButton{{$key}},stcityTarget{{$key}})" id="stcityButton{{$key}}"></i></li>--}}
{{--                                <li>State : <span id="ststateTarget{{$key}}">{{$ship_to->state}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(ststateButton{{$key}},ststateTarget{{$key}})" id="ststateButton{{$key}}"></i></li>--}}
{{--                                <li>Postal Code : <span id="stzipcodeTarget{{$key}}">{{$ship_to->zipcode}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stzipcodeButton{{$key}},stzipcodeTarget{{$key}})" id="stzipcodeButton{{$key}}"></i></li>--}}
{{--                                <li>Website : <span id="stwebsiteTarget{{$key}}">{{$ship_to->website}}</span> &nbsp;<i class="fas fa-copy pointer" onclick="customer_ship_to(stwebsiteButton{{$key}},stwebsiteTarget{{$key}})" id="stwebsiteButton{{$key}}"></i></li>--}}
{{--                                <li>Str/Apr/Build : <span class="copydata">{{$ship_to->street}}</span><i class="fas fa-copy pointer copybutton"></i></li>--}}
{{--                                <li>WhatsApp: <span class="copydata">{{$ship_to->whatsapp}}</span><i class="fas fa-copy pointer copybutton"></i></li>--}}
{{--                                <li>Mobile : <span class="copydata">{{$ship_to->mobile}}</span><i class="fas fa-copy pointer copybutton"></i></li>--}}
                            </ul>
                            <hr >
                        @endforeach
                    @endif

                </div>

            </div>


        </div>
    </div>

    {{-- Single delete modal --}}
    <div class="modal modal-danger fade" tabindex="-1" id="delete_modal" role="dialog">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('voyager::generic.close') }}"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><i class="voyager-trash"></i> {{ __('voyager::generic.delete_question') }}?</h4>
                </div>
                <div class="modal-footer">
                    <form action="" id="delete_form" method="POST">
                        {{ method_field('DELETE') }}
                        {{ csrf_field() }}
                        <input type="submit" class="btn btn-danger pull-right delete-confirm"
                               value="{{ __('voyager::generic.delete_confirm') }} ">
                    </form>
                    <button type="button" class="btn btn-default pull-right" data-dismiss="modal">{{ __('voyager::generic.cancel') }}</button>
                </div>
            </div><!-- /.modal-content -->
        </div><!-- /.modal-dialog -->
    </div><!-- /.modal -->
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

        $('.copybutton').click(function (){
    var x=$(this).closest('li').find('.copydata').text();
    // alert(x);
            var response=copyToClipboard2(x);
            if (x){
                toastr.success('Copied Successfully')
            }
        });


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
        function copyToClipboard2(text) {
            const input = document.createElement('textarea');
            input.value = text;
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
        }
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
