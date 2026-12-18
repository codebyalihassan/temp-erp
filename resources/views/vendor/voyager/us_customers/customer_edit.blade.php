@extends('voyager::master')
@php  $customerset=App\Models\UsCustomer::first(); @endphp

@can('add',$customerset)
@section('css')

    {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
    <style>
        .color{
            color: red;
        }
    </style>
@stop



@section('page_header')
    <p class="page-title">
        <i class=""></i>
        Edit Customer
    </p>
    {!! showColorWingTag($customer->company_id) !!}
@stop

@section('content')

    <div class="page-content edit-add container-fluid">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">

                <div class="panel panel-bordered">
                    <!-- form start -->
                    <form id="customer-edit-form" action="{{url('admin/us-customers/'.$customer->id."/customer_update")}}" method="POST" enctype="multipart/form-data">
                        <!-- PUT Method if we are editing -->
                        <!-- CSRF TOKEN -->
                        {{ csrf_field() }}
                        <input type="hidden" name="update_unpaid_invoices" id="update_unpaid_invoices" value="0">
                        <div class="panel-body">
                            {{--<div class="alert alert-danger">--}}
                            {{--<ul>--}}
                            {{--<li></li>--}}
                            {{--</ul>--}}
                            {{--</div>--}}
                            <!-- Adding / Editing -->
                            <!-- GET THE DISPLAY OPTIONS -->
                            <legend class="" style="">Customer Info</legend>
                            {{--<div class="row">--}}
                            @if(checkUserRoles("admin"))
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Sale Representative:<span class="color">*</span></label>
                                    </div>
                                </div>


                                {{--                                @dd(Auth::user());--}}
                                <div class="col-md-9">
                                    <div class="form-group" >
                                            <select name="sale_representative" class="form-control select2" required>
                                                <option value="">Please Select</option>
                                                @foreach($sale_represents as $dt)
                                                    <option value="{{$dt->id}}"  @if($customer->sale_representative==$dt->id) selected @endif>{{$dt->name}} </option>
                                                @endforeach
                                            </select>


                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">BD:</label>
                                    </div>
                                </div>
                                <div class="col-md-5">
                                    <div class="form-group" >
                                        <select name="bd_id" class="form-control select2">
                                            <option value="">Please Select</option>
                                            @foreach(($bd_users ?? []) as $dt)
                                                <option value="{{$dt->id}}" @if((int)$customer->bd_id === (int)$dt->id) selected @endif>{{$dt->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Referral:<span class="color">*</span></label>
                                    </div>
                                </div>


                                {{--                                @dd(Auth::user());--}}
                                <div class="col-md-3">
                                    <div class="form-group" >
                                            <select name="referral_id" class="form-control select2">
                                                <option value="">Please Select</option>
                                                @foreach($referrals as $referral)
                                                    <option value="{{$referral->id}}"  @if($customer->referral_id==$referral->id) selected @endif>{{$referral->name}} </option>
                                                @endforeach
                                            </select>


                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name">Referral Commission (%):<span class="color">*</span></label>
                                    </div>
                                </div>


                                {{--                                @dd(Auth::user());--}}
                                <div class="col-md-4">
                                    <div class="form-group" >
                                        <input type="number" class="form-control" value="{{$customer->referral_commission}}" name="referral_commission" >



                                    </div>
                                </div>
                            </div>
                            @endif

                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Customer First Name:<span class="color">*</span></label>
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="form-group" >
                                    <input type="text" readonly  required class="form-control" value="{{$customer->name}}" name="name" placeholder="Enter Customer Name">
                                    @if(@$_REQUEST['project'])
                                        <input type="hidden" readonly  required class="form-control" value="{{$_REQUEST['project']}}" name="project" >
                                    @endif
                                </div>
                            </div>
                            @if(auth()->user()->hasRole('admin'))
                            <div class="col-md-2">
                                <label class="switch">
                                    <input type="checkbox" @class('toggle') data-id="{{$customer->id}}" @if($customer->status_active ==1) checked @endif>
                                    <span class="slider round"></span>
                                </label>
                                Active
                            </div>
                            @endif
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" readonly="" for="name">Customer Last Name:<span class="color">*</span></label>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="form-group" >
                                    <input type="text" readonly  required class="form-control" value="{{$customer->last_name}}" name="last_name" placeholder="Enter Customer Name">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="form-group" >
                                    <input type="text" required readonly class="form-control" value="{{$customer->company_name}}" name="company_name" placeholder="Enter Company Name">
                                </div>
                            </div>



                            <div class="col-md-4">
                                <div class="form-group" style="display: flex">
                                    <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-phone"></i></label>

                                    <input type="text" readonly  maxlength="10" id="phone" required value="{{$customer->phone_no}}" class="form-control" pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)"  name="phone_no" style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;" placeholder="Phone">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group" style="display: flex">
                                    <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-mobile"></i></label>

                                    <input type="text" maxlength="10"  id="phone" value="{{$customer->mobile}}"  class="form-control" pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)" name="mobile" style="width:100%;padding-left: 30px;border-radius: 4px;  border: 1px solid #ccc;" placeholder="Mobile No">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group" style="display: flex">
                                    <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-whatsapp" aria-hidden="true"></i></label>

                                    <input type="text" maxlength="10"  id="phone" value="{{$customer->whatsapp}}" class="form-control" pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)" name="whatsapp" style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;" placeholder="Whatsapp">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Email:<span class="color">*</span></label>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <div class="form-group" >
                                    <input type="text"  readonly  class="form-control" value="{{$customer->email}}" name="email" placeholder="Enter Email">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Look Up:<span class="color">*</span></label>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <div class="form-group">
                                    <input type="text"  name="lookup" required class="form-control addressValidation">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label>
                                </div>
                            </div>


                            <div class="col-md-10">
                                <div class="form-group" >
                                    <input type="text"  required class="form-control address-input" value="{{$customer->address}}" name="address" placeholder="Enter Address">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Str/Apt/Bid:<span class="color">*</span></label>
                                </div>
                            </div>
                            <div class="col-md-10">
                                <div class="form-group" >
                                    <input type="text"   class="form-control building-input" value="{{$customer->street}}" name="street" placeholder="Enter Street or Apartment or Building">
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">City:<span class="color">*</span></label>
                                    <input type="text"  class="form-control city-input" value="{{$customer->city}}" name="city" placeholder="Enter City">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">State:<span class="color">*</span></label>
                                    <select name="state" class="form-control state-select" >
                                        <option value="">Please Select</option>
                                        @foreach($state as $dt)
                                            <option @if($dt->code==$customer->state) selected @endif value="{{$dt->code}}">{{$dt->name}} ( {{$dt->code}} )</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Country:<span class="color">*</span></label>
                                    <select name="country_id" class="form-control state-select" required>
                                        <option value="">Please Select</option>
                                        @foreach($country as $_country)
                                            <option @if($_country->id==$customer->country_id) selected @endif value="{{$_country->id}}">{{$_country->country}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Zip Code:<span class="color">*</span></label>
                                    <input type="text"  maxlength="5" value="{{$customer->zipcode}}" class="form-control postal-code-input" name="zipcode" placeholder="Enter Postal Code">
                                </div>
                            </div>
                            @if(Auth::user()->hasRole('admin') || Auth::user()->hasRole('accountant'))
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="name">Payment Terms:<span class="color">*</span></label>
                                    <select name="terms" class="form-control" id="customer_payment_terms" required data-original="{{ (int) $customer->terms }}">
                                        <option value="">Please Select</option>
                                        @foreach(($paymentTerms ?? []) as $paymentTerm)
                                            <option @if((int)$customer->terms === (int)$paymentTerm->id) selected @endif value="{{ $paymentTerm->id }}">
                                                {{ $paymentTerm->name }}
                                                @if(method_exists($paymentTerm, 'scheduleSummary'))
                                                    — {{ $paymentTerm->scheduleSummary() }}
                                                @elseif($paymentTerm->due_days)
                                                    ({{ $paymentTerm->due_days }} days credit)
                                                @endif
                                                @if((int)$paymentTerm->status !== 1)
                                                    — legacy, please change
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group fire" data-dir="customer-payment-term-proofs">
                                    <label class="font-weight-bold" for="policy_proof_file">Payment Term Proof / Contract:</label>
                                    <input type="file"
                                           id="policy_proof_file"
                                           class="form-control firebase-upload-file"
                                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,image/*">
                                    <input type="text"
                                           class="form-control file-text-input"
                                           placeholder="Or paste image here (Ctrl+V)"
                                           style="margin-top: 5px;"
                                           autocomplete="off">
                                    <input type="hidden"
                                           id="policy_proof"
                                           name="policy_proof"
                                           class="image-url-input"
                                           value="{{ old('policy_proof', $customer->policy_proof ?? '') }}">
                                    <progress value="0" max="100" id="progressBar" style="width: 100%; margin-top: 5px;"></progress>
                                    @if(!empty($customer->policy_proof))
                                        <div style="margin-top: 8px;">
                                            <a href="{{ $customer->policy_proof }}" target="_blank" rel="noopener" class="btn btn-xs btn-info">
                                                <i class="voyager-eye"></i> View Current Contract
                                            </a>
                                        </div>
                                    @endif
                                    <small class="text-muted">Upload approval/policy proof for payment term (saved to Firebase).</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group" >
                                    <label class="font-weight-bold" for="credit_limit">Credit Limit:</label>
                                    <input type="number"
                                           name="credit_limit"
                                           id="credit_limit"
                                           class="form-control"
                                           {{-- step="0.01" --}}
                                           min="0"
                                           max="300000"
                                           value="{{ old('credit_limit', $customer->credit_limit ?? '') }}"
                                           placeholder="e.g. 300000 (blank = no cap)">
                                    <small class="text-muted">Open unpaid balance above this amount holds production and shipment. 0–300000.</small>
                                </div>
                            </div>
                            @endif

{{--                            <div class="col-md-12">--}}
{{--                                <div class="form-group" >--}}
{{--                                    --}}{{--                                                <p>Add</p>--}}
{{--                                    <button id="addline" type="button" style="margin-top: 0px;" class="btn btn-info pull-right" ><span class="voyager-plus"></span></button>--}}
{{--                                </div>--}}
{{--                            </div>--}}
                        </div>
{{--                        <table id="delrow">--}}
{{--                            @dd($customer_ship_to);--}}
{{--                        @foreach($customer_ship_to as $keynew=>$customer_shipto)--}}

{{--                                <tr><td>--}}

{{--                                        <div class="panel-body">--}}

{{--                                            <legend class="" style="color: red" >Shipment Address ({{$keynew+1}}) </legend>--}}
{{--                                            --}}{{--<div class="row">--}}

{{--                                            <div class="col-md-3">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-7">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <input type="text"   required class="form-control" value="{{$customer_shipto->name}}" name="sname[]" placeholder="Enter Customer Name">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-2">--}}
{{--                                                <label class="switch">--}}
{{--                                                    <input type="checkbox" @class('toggle2') data-id="{{$customer_shipto->id}}" @if($customer_shipto->status_active ==1) checked @endif>--}}
{{--                                                    <span class="slider round"></span>--}}
{{--                                                </label>--}}
{{--                                                Active--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-3">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-9">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <input type="hidden" value="{{$customer_shipto->id}}" name="detailid[]">--}}
{{--                                                    <input type="text" required value="{{$customer_shipto->company_name}}" class="form-control" name="scompany_name[]" placeholder="Enter Company Name">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}



{{--                                            <div class="col-md-4">--}}
{{--                                                <div class="form-group" style="display: flex">--}}
{{--                                                    <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-phone"></i></label>--}}

{{--                                                    <input type="text" id="phone" maxlength="10" value="{{$customer_shipto->phone_no}}" required class="form-control" pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)"  name="sphone_no[]" style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;" placeholder="Phone">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-4">--}}
{{--                                                <div class="form-group" style="display: flex">--}}
{{--                                                    <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-mobile"></i></label>--}}

{{--                                                    <input type="text"  id="phone" maxlength="10" value="{{$customer_shipto->mobile}}" class="form-control" pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)" name="smobile[]" style="width:100%;padding-left: 30px;border-radius: 4px;  border: 1px solid #ccc;" placeholder="Mobile No">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-4">--}}
{{--                                                <div class="form-group" style="display: flex">--}}
{{--                                                    <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-whatsapp" aria-hidden="true"></i></label>--}}

{{--                                                    <input type="text" maxlength="10" value="{{$customer_shipto->whatsapp}}" id="phone" class="form-control" pattern="\(\d{3}\) \d{3}-\d{4}" oninput="formatPhoneNumber(this)" name="swhatsapp[]" style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;" placeholder="Whatsapp">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-2">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Email:<span class="color">*</span></label>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-10">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <input type="email" value="{{$customer_shipto->email}}"  class="form-control" name="semail[]" placeholder="Enter Email">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-2">--}}
{{--                                                <div class="form-group">--}}
{{--                                                    <label class="font-weight-bold" for="name">Look Up:<span class="color">*</span></label>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-10">--}}
{{--                                                <div class="form-group">--}}
{{--                                                    <input type="text"  name="lookup" required class="form-control addressValidation">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-2">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold"  for="name">Address:<span class="color">*</span></label>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-10">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <input type="text" value="{{$customer_shipto->address}}" required class="form-control" name="saddress[]" placeholder="Enter Address">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-2">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Str/Apt/Bid:<span class="color">*</span></label>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-10">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <input type="text" value="{{$customer_shipto->street}}"  class="form-control" name="sstreet[]" placeholder="Enter Street or Apartment or Building">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}

{{--                                            <div class="col-md-4">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">City:<span class="color">*</span></label>--}}
{{--                                                    <input type="text" value="{{$customer_shipto->city}}"  class="form-control" name="scity[]" placeholder="Enter City">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-4">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">State:<span class="color">*</span></label>--}}
{{--                                                    @dd($customer_ship_to)--}}
{{--                                                    <select name="sstate[]" class="form-control" >--}}
{{--                                                        <option value="">Please Select</option>--}}
{{--                                                        @foreach($state as $dt)--}}
{{--                                                            <option  @if(@$customer_shipto->state==$dt->code) selected @endif value="{{$dt->code}}">{{$dt->name}} ( {{$dt->code}} )</option>--}}

{{--                                                        @endforeach--}}
{{--                                                    </select>--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                            <div class="col-md-4">--}}
{{--                                                <div class="form-group" >--}}
{{--                                                    <label class="font-weight-bold" for="name">Postal Code:<span class="color">*</span></label>--}}
{{--                                                    <input type="text" maxlength="5" value="{{$customer_shipto->zipcode}}"  class="form-control" name="szipcode[]" placeholder="Enter Postal Code">--}}
{{--                                                </div>--}}
{{--                                            </div>--}}
{{--                                        </div>--}}




{{--                                    </td></tr>--}}


{{--                        @endforeach--}}
{{--                        </table>--}}
{{--                        <div class="panel-body">--}}


{{--                        <table id="acc_table"></table>--}}
                        </div>
                        @if(!empty($canEditCustomer) && $canEditCustomer)
                        <div class="panel-footer">
                            <button type="submit" class="btn btn-primary save">{{'Update' }}</button>
                        </div>
                        @endif
                    </form>

                </div>
            </div>
        </div>
    </div>

    <div id="shipment" class="hidden">
        @include('vendor.voyager.us_customers.formshipment')
    </div>
@stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')

    <script>
        $(document).on('change','.toggle',function() {
    // alert('asd');
            var status = $(this).prop('checked') == true ? 1 : 0;
            var id = $(this).data('id');
            console.log(status,id)
            $.ajax({
                type: "GET",
                dataType: "json",
                url: "{{url('admin/customer/change_status')}}/"+id,
                data: {'status': status},
                success: function(data){
                    toastr.success("Status Update Successfully");
                }
            });
        });
$(document).on('change','.toggle2',function() {
    // alert('asd');
            var status = $(this).prop('checked') == true ? 1 : 0;

            var thiss= $(this);
            var id = $(this).data('id');
            console.log(status,id)
            $.ajax({
                type: "GET",
                dataType: "json",
                url: "{{url('admin/customer_shipto/change_status')}}/"+id,
                data: {'status': status},
                success: function(data){
                    if(data==1){
                        toastr.success("Status Update Successfully");
                    }else{
                        toastr.success("Status Not Update  1 Shipment is Enable Require");
                       thiss.prop('checked', true);
                    }
                }
            });
        });

        $("#acc_table").on('click', '.btnDelete', function () {

            $(this).closest('tr').remove();

        });
        $("#delrow").on('click', '.btnDelete2', function () {
alert('as');
            $(this).closest('tr').remove();

        });
        $("#addline").click(function(){

            var x=$('#shipment').html();

            $("#acc_table").append('<tr><td>'+x+'</td><tr>');
            $('#acc_table tr:last').find('select').select2({ width: '200px' })
        });
        function formatPhoneNumber(input) {
            var phoneNumber = input.value.replace(/\D/g, '');
            var formattedPhoneNumber = phoneNumber.replace(/(\d{3})(\d{3})(\d{4})/, '($1) $2-$3');
            input.value = formattedPhoneNumber;
        }

        (function () {
            var form = document.getElementById('customer-edit-form');
            var termsEl = document.getElementById('customer_payment_terms');
            var flagEl = document.getElementById('update_unpaid_invoices');
            if (!form || !termsEl || !flagEl) return;
            var unpaidCount = {{ (int) ($unpaidInvoiceCount ?? 0) }};
            form.addEventListener('submit', function () {
                flagEl.value = '0';
                var original = String(termsEl.getAttribute('data-original') || '');
                var selected = String(termsEl.value || '');
                if (!selected || selected === original || unpaidCount < 1) {
                    return;
                }
                var ok = window.confirm(
                    'The payment term is being changed.\n\nApply the new payment term to this customer\'s ' + unpaidCount +
                    ' unpaid invoice(s) as well?'
                );
                flagEl.value = ok ? '1' : '0';
            });
        })();


    </script>





@stop
