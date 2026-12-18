<div class="form-group  col-md-4 ">
    <label class="control-label" for="name">Name</label>
    <input type="text" class="form-control" name="name" placeholder="Name" value="{{@$referral->name}}" @if(@$view) readonly @endif >
</div>
<div class="form-group  col-md-4 ">
    <label class="control-label" for="name">Email</label>
    <input type="email" class="form-control" name="email" placeholder="Email" value="{{@$referral->email}}" @if(@$view) readonly @endif>
</div>
<div class="form-group  col-md-4 ">
    <label class="control-label" for="name">Phone</label>
    <input type="number" class="form-control" name="phone" placeholder="Phone" value="{{@$referral->phone}}" @if(@$view) readonly @endif>
</div>
<div class="form-group  col-md-4 ">
    <label class="control-label" for="name">Address</label>
    <input type="text" class="form-control" name="address" placeholder="Address" value="{{@$referral->address}}" @if(@$view) readonly @endif>
</div>
@if(@$view)
    <div class="form-group  col-md-4 ">
        <label class="control-label" for="name">Total Commission</label>
        <input type="text" class="form-control" name="address" placeholder="Total Commission %" value="{{$referral->commissionLogs->where("type","in")->sum("amount")}}" readonly>
    </div>
    <div class="form-group  col-md-4 ">
        <label class="control-label" for="name">Payout</label>
        <input type="text" class="form-control" name="address" placeholder="Payout" value="{{$referral->commissionLogs->where("type","out")->sum("amount")}}" readonly>
    </div>
    <div class="form-group  col-md-4 ">
        <label class="control-label" for="name">Balance</label>
        <input type="text" class="form-control" name="address" placeholder="Balance" value="{{$referral->commissionLogs->where("type","in")->sum("amount") - $referral->commissionLogs->where("type","out")->sum("amount")}}" readonly>
    </div>
@endif
