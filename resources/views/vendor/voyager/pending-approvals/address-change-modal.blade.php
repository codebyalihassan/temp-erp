<div class="modal fade">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true"></span></button>
                <h4 class="modal-title">
                    Address Change Request Details
                </h4>
            </div>
            <div class="modal-body">
                <div class="row" style="margin-bottom: 20px">
                    <div class="col-md-12">
                        <label class="font-weight-bold">Old Address</label>
                        <select readonly disabled id="oldAddressSelectBox" class="form-control select2 address-select">
                            @foreach($addresses as $address)
                                <option value="{{$address->id}}" @if($address->id == $oldAddressId) selected @endif>{{$address->company_name}} - ({{$address->address}}, {{$address->street}}, {{$address->city}}, {{$address->state}}, {{$address->zipcode}})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row" style="margin-bottom: 20px">
                    <div class="col-md-12">
                        <label class="font-weight-bold">New Address</label>
                        <select id="newAddressSelectBox" class="form-control select2 address-select" readonly disabled>
                            @foreach($addresses as $address)
                                <option value="{{$address->id}}" @if($address->id == $newAddressId) selected @endif>{{$address->company_name}} - ({{$address->address}}, {{$address->street}}, {{$address->city}}, {{$address->state}}, {{$address->zipcode}})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="row" style="margin-bottom: 20px">
                    <div class="col-md-12">
                        <label class="font-weight-bold">Reason</label>
                        <input disabled type="text" placeholder="Type Reason Here" class="form-control" value="{{$approval->comments}}">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>