<div class="row" id="visitor_details">
    <div class="col-md-8 col-md-offset-2 " style="background-color: #D5D5D5;text-align: center;border-radius: 10px;padding: 5px 0px;">
        <h3 style="font-weight: bold;color: black;margin: 10px 0px 10px 0px;">Visitor Details</h3>
    </div>
    <div class="row">
{{--@dd($exhibition)--}}
        <div class="col-md-offset-3 col-md-6" style="margin-top: 10px">
            <div class="col-md-6 input-f">
                <label>Name:</label>
                <input type="text" name="name" value="{{$exhibition->name}}">
            </div>
            <div class="col-md-6 input-f">
                <label>Email:</label>
                <input type="text" name="email" value="{{$exhibition->email}}">
            </div>
            <div class="col-md-6 input-f">
                <label>Phone Number:</label>
                <input type="text" name="phone" value="{{$exhibition->phone_number}}">
            </div>
            <div class="col-md-6 input-f">
                <label>Mobile Number:</label>
                <input type="text" name="phone" value="{{$exhibition->mobile_no}}">
            </div>
            <div class="col-md-6 input-f">
                <label>WhatsApp Number:</label>
                <input type="text" name="whatsapp" value="{{$exhibition->whatsApp_no}}">
            </div>
            <div class="col-md-6 input-f">
                <label>Company:</label>
                <input type="text" name="company" value="{{$exhibition->company_name}}">
            </div>
            <div class="col-md-6 input-f">
                <label>Company Address:</label>
                <input type="text" name="company_address" value="{{$exhibition->company_address}}">
            </div>
            <div class="col-md-6 input-f">
                <label>website:</label>
                <input type="text" name="company_address" value="{{$exhibition->website}}">
            </div>
            <div class="col-md-6 input-f">
                <label>Position in Company:</label>
                <input type="text" name="position_in_company" value="">
            </div>
            <div class="col-md-12 contact">
                <label>Contact by:</label>
            </div>
            @if(@$exhibition->contact_by)
            @php

            $check=json_decode($exhibition->contact_by);
            @endphp
            <div class="col-md-12 contact-buttons">
                @if(in_array("WhatsApp",$check))
                <button id="whatsapp-btn">Whatsapp</button>
                @endif
                @if(in_array("Email",$check))
                <button id="email-btn">Email</button>
                    @endif
                @if(in_array("Phone Number",$check))
                <button id="phone-btn">Phone</button>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>
