{{--<div class="alert alert-danger">--}}
{{--<ul>--}}
{{--<li></li>--}}
{{--</ul>--}}
{{--</div>--}}
<!-- Adding / Editing -->
<!-- GET THE DISPLAY OPTIONS -->
<div class="panel-body">

    <legend class="" style="">Shipment Info</legend>
    {{--<div class="row">--}}

    <div class="col-md-3">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-9">
        <div class="form-group">
            <input type="text" required class="form-control" name="sname[]" placeholder="Enter Customer Name">
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-9">
        <div class="form-group">
            <input type="text" required class="form-control" name="scompany_name[]" placeholder="Enter Company Name">
        </div>
    </div>


    <div class="col-md-4">
        <div class="form-group" style="display: flex">
            <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold"
                   for="name"><i class="fa fa-phone"></i></label>

            <input type="text" id="phone" required class="form-control phone" pattern="\(\d{3}\) \d{3}-\d{4}"
                   oninput="formatPhoneNumber(this)" name="sphone_no[]"
                   style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;"
                   placeholder="Phone">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group" style="display: flex">
            <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold"
                   for="name"><i class="fa fa-mobile"></i></label>

            <input type="text" id="phone" class="form-control phone" pattern="\(\d{3}\) \d{3}-\d{4}"
                   oninput="formatPhoneNumber(this)" name="smobile[]"
                   style="width:100%;padding-left: 30px;border-radius: 4px;  border: 1px solid #ccc;"
                   placeholder="Mobile No">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group" style="display: flex">
            <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold"
                   for="name"><i class="fa fa-whatsapp" aria-hidden="true"></i></label>

            <input type="text" id="phone" class="form-control phone" pattern="\(\d{3}\) \d{3}-\d{4}"
                   oninput="formatPhoneNumber(this)" name="swhatsapp[]"
                   style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;"
                   placeholder="Whatsapp">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Email:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group">
            <input type="text" class="form-control" name="semail[]" placeholder="Enter Email">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Look Up:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group">
            <input type="text"  name="lookup"  class="form-control addressValidation">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group">
            <input type="text" required class="form-control" name="saddress[]" placeholder="Enter Address">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Str/Apt/Bid:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group">
            <input type="text" required class="form-control" name="sstreet[]"
                   placeholder="Enter Street or Apartment or Building">
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Country:<span class="color">*</span></label>
            <select name="scountry[]" class="form-control country-select" required>
                <option value="">Please Select</option>
                <option value="usa">USA</option>
                <option value="other">Other</option>
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label class="font-weight-bold sstate-label" for="name">State:</label>
            <select name="sstate[]" class="form-control" required>
                <option value="">Please Select</option>
                @foreach($state as $dt)
                    <option value="{{$dt->code}}">{{$dt->name}} ( {{$dt->code}} )</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label class="font-weight-bold" for="name">City:<span class="color">*</span></label>
            <input type="text" required class="form-control" name="scity[]" placeholder="Enter City">
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label class="font-weight-bold" for="name">Postal Code:<span class="color">*</span></label>
            <input type="text" required class="form-control" name="szipcode[]" placeholder="Enter Postal Code">
        </div>
    </div>
</div>

