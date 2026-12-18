<div class="panel-body">

    <legend class="" style="">Edit Ship To</legend>
    <div class="col-md-3">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">Customer Name:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-9">
        <div class="form-group" >
            <input type="text"  required class="form-control" value="{{@$customer_shipto->name}}" name="name" placeholder="Enter Customer Name">
        </div>
    </div>
    <div class="col-md-3">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-9">
        <div class="form-group" >
            <input type="text" required class="form-control" value="{{@$customer_shipto->company_name}}" name="company_name" placeholder="Enter Company Name">
        </div>
    </div>


    <div class="col-md-4">
        <div class="form-group" style="display: flex">
            <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-phone"></i></label>

            <input type="text" value="{{@$customer_shipto->phone_no}}" required class="form-control" name="phone_no" style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;" placeholder="Phone">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group" style="display: flex">
            <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-mobile"></i></label>

            <input type="text" value="{{@$customer_shipto->mobile}}" class="form-control" name="mobile" style="width:100%;padding-left: 30px;border-radius: 4px;  border: 1px solid #ccc;" placeholder="Mobile No">
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group" style="display: flex">
            <label style="position: absolute;top: 38%;left: 20px;transform: translateY(-50%);" class="font-weight-bold" for="name"><i class="fa fa-whatsapp" aria-hidden="true"></i></label>

            <input type="text" value="{{@$customer_shipto->whatsapp}}" class="form-control"  name="whatsapp" style="width:100%;padding-left: 30px; border-radius: 4px;  border: 1px solid #ccc;" placeholder="Whatsapp">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">Email:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group" >
            <input type="email"   value="{{@$customer_shipto->email}}" class="form-control" name="email" placeholder="Enter Email">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">Address:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group" >
            <input type="text"  value="{{@$customer_shipto->address}}" required class="form-control" name="address" placeholder="Enter Address">
        </div>
    </div>
    <div class="col-md-2">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">Str/Apt/Bid:<span class="color">*</span></label>
        </div>
    </div>
    <div class="col-md-10">
        <div class="form-group" >
            <input type="text"  value="{{@$customer_shipto->street}}" required class="form-control" name="street" placeholder="Enter Street or Apartment or Building">
        </div>
    </div>

    <div class="col-md-4">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">City:<span class="color">*</span></label>
            <input type="text"  value="{{@$customer_shipto->city}}"  class="form-control" name="city" placeholder="Enter City">
        </div>
    </div>
    {{--@dd($customer_shipto->state);--}}
    <div class="col-md-4">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">State:<span class="color">*</span></label>
            <select name="state" class="form-control" >
                <option value="">Please Select</option>
                @foreach($state as $dt)
                    <option @if($dt->name==@$customer_shipto->state) selected @endif value="{{$dt->name}}">{{$dt->name}} ( {{$dt->code}} )</option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-group" >
            <label class="font-weight-bold" for="name">Postal Code:<span class="color">*</span></label>
            <input type="text"  maxlength="7" value="{{@$customer_shipto->zipcode}}" class="form-control" name="zipcode" placeholder="Enter Postal Code">
        </div>
    </div>
</div>
