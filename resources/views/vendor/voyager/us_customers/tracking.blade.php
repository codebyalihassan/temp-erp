<div class="row">
    <div class="col-md-12">



        @if($us_shipment_tracking)

            @if($us_shipment_tracking->type == 'ups')
                    <?php
                    $resp = json_decode($us_shipment_tracking->json);

                    $x = $resp->Shipment->deliver_count;
                    $total = $resp->Shipment->totalpackage;
                    $pending = $resp->Shipment->pending;
                    $package = $resp->Shipment->Package;
                    $shipmentReferenceNumber = @$resp->Shipment->ReferenceNumber;
                    ?>



                <div class="modal-dialog  modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"></button>
                            <h3 class="modal-title alert alert-info" style="margin-bottom: 0px;font-weight: bold">Shipment
                                Reference: @if(is_array($shipmentReferenceNumber))
                                    {{@$shipmentReferenceNumber[1]->Value}}
                                @else
                                    {{@$shipmentReferenceNumber->Value}}
                                @endif</h3>
                        </div>
                        <div class="modal-body" style="padding-top: 0px">
                            <input type="hidden" name="id" id="id" value="">
                            <div class="row">
                                <div class="col-md-6">
                                    <h4 style="color: black !important;font-weight: bold"><u>Customer Details</u></h4>
                                    <h5>Customer Name : <span id="total_pices">{{@$shipment->customer->company_name}}</span></h5>
                                    <h5>Invoice No: <span>{{@$shipment->invoice->inv_ref}}</span></h5>
                                    <h5>Reference : <span>{{@$shipment->refrence}}</span></h5>
                                    <h5>Total Packages : <span>{{$total}}</span></h5>
                                    <h5>Pending Packages : <span>{{$pending}}</span></h5>
                                </div>
                                <div class="col-md-6">
                                    {{--                            @dd($data->Shipment->ShipmentAddress->Address->StateProvinceCode)--}}
                                    <h4 style="color: black !important;font-weight: bold"><u>Delivery Details</u></h4>
                                    <h5>Delivery Address : <span id="status_address">{{@$resp->delivery_address}}</span></h5>
                                    <h5>Total Weight : <span id="status"></span>{{@$resp->total_weight}} </h5>
                                    <h5>Service Type : <span id="status_desp">{{@$resp->description}}</span></h5>
                                    <h5>Pick up Date : <span id="status_remark">{{$resp->pick_up_date}}</span></h5>
                                    <h5>@if(count($package)==$x) Delivery Date: <span
                                            id="status_remark">{{$package[0]->timestamp}} @else Expected Delivery
                                            Date: <span id="status_remark"> {{@$resp->exp_date}}  @endif </span></span></h5>
                                    <h5>Status: <span id="status_remark">@if(count($package)==$x)
                                                Delivered
                                            @elseif($x==0)
                                                In Transit
                                            @else
                                                Partially Delivered
                                            @endif</span></h5>
                                </div>
                            </div>
                            <div id="accordion">
                                @foreach($package as $key=>$dt)
                                    <div class="card" style="margin-top: 20px;padding-top: 20px;background: whitesmoke;box-shadow: 1px 0 4px 0">
                                        <div class="card-header" id="heading{{$key}}" style="padding-left: 19px">
                                            <div class="row">
                                                <div class="col-md-12">
                                                    <h5>Tracking Number : <span id="status_address"><a
                                                                href="{{asset('https://wwwapps.ups.com/WebTracking/track?track=yes&trackNums='.$dt->TrackingNumber.'&loc=en_pk&requester=ST/trackdetails')}}"
                                                                target="_blank">{{@$dt->TrackingNumber}}</a></span></h5>
                                                    <h5>Total Weight : <span id="status"></span>{{@$dt->total_weight}}</h5>
                                                    <h5> Date : <span id="status_remark">@if(@$dt->timestamp)
                                                                {{$dt->timestamp}}
                                                            @endif</span></h5>
                                                    @if($dt->description=='Delivered')
                                                        <h5>Status : <span id="status_remark"
                                                                           style="color: green;font-weight: bolder">{{@$dt->description}}</span>
                                                        </h5>
                                                    @else
                                                        <h5>Status : <span id="status_remark"
                                                                           style="color: red;font-weight: bolder">{{@$dt->description}}</span>
                                                        </h5>
                                                    @endif
                                                    <button class="btn btn-link btn btn-info"
                                                            style="color: whitesmoke;margin-bottom: -10px;float: right;margin-right: 15px"
                                                            data-toggle="collapse" data-target="#collapse{{$key}}"
                                                            aria-expanded="true" aria-controls="collapseOne">
                                                        View Detail
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="collapse{{$key}}" class="collapse " aria-labelledby="heading{{$key}}"
                                             data-parent="#accordion">
                                            <div class="card-body">
                                                <div class="row">
                                                    <div class="col-md-12">
                                                        <h2>Shipment Tracking History</h2>

                                                        <table class="table table-bordered">
                                                            <thead>
                                                            <tr>
                                                                <th>#</th>
                                                                <th>Address</th>
                                                                <th>Description</th>
                                                                <th>Time</th>
                                                                <th>Pieces</th>
                                                            </tr>
                                                            </thead>
                                                            <tbody id="acc_table">
                                                            @foreach(@$dt->Activity as $key11=>$detail)
                                                                <tr>
                                                                    <td>{{$key11+1}}</td>
                                                                    <td>{{@$detail->full_address}}</td>
                                                                    <td>{{@$detail->description}}</td>
                                                                    <td>@if(@$detail->timestamp)
                                                                            {{$detail->timestamp}}
                                                                        @endif</td>
                                                                    <td></td>
                                                                </tr>
                                                            @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            @else
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            </button>
                            <h3 class="modal-title alert alert-info" style="margin-bottom: 0px;font-weight: bold">Tracking
                                Number: {{$shipment->tracking_number}} </h3>
                        </div>
                        <div class="modal-body" style="padding-top: 0px">
                            <input type="hidden" name="id" id="id" value="">
                            <div class="row">
                                <div class="col-md-6">
                                    <h4 style="color: black !important;font-weight: bold"><u>Customer Details</u></h4>
                                    <h5>Customer Name : <span id="total_pices">{{@$shipment->customer->company_name}}</span></h5>
                                    <h5>Invoice No: <span id="total_pices">{{@$shipment->invoice->inv_ref}}</span></h5>
                                    <h5>Reference : <span id="total_pices">{{@$shipment->refrence}}</span></h5>
                                    <h5>Total Packages : <span id="total_pices">{{$data['details']['totalNumberOfPieces']}}</span>
                                    </h5>
                                </div>
                                <div class="col-md-6">
                                    <h4 style="color: black !important;font-weight: bold"><u>Delivery Details</u></h4>
                                    <h5>Delivery Address : <span
                                            id="status_address">{{$data['destination']['address']['addressLocality']}}</span></h5>
                                    <h5>Service Type : <span id="status_desp" class="text-capitalize"> {{$data['service']}} </span>
                                    </h5>
                                    <h5>Status: <span id="status_remark"
                                                      class="text-capitalize">{{@$data['status']['status']}}</span>
                                    </h5>
                                </div>
                            </div>
                            <div class="card" style="margin-top: 20px;padding-top: 20px;background: whitesmoke;box-shadow: 1px 0 4px 0;">
                                <div class="card-header" id="heading" style="padding-left: 19px">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <h5>Tracking Number : <span id="status_address"><a
                                                        href="{{asset('https://www.dhl.com/pk-en/home/tracking/tracking-express.html?submit=1&tracking-id='.$shipment->tracking_number)}}"
                                                        target="_blank">{{$shipment->tracking_number}}</a></span></h5>

                                            <h5> Date : <span id="status_remark">{{$data['status']['timestamp']}}</span></h5>
                                            @if(@$data['status']['status'])
                                                @if(@$data['status']['status']=='delivered')
                                                    <h5>Status : <span id="status_remark"
                                                                       style="color: green;font-weight: bolder">{{'Delivered'}}</span>
                                                    </h5>
                                                @else
                                                    <h5>Status : <span id="status_remark"
                                                                       style="color: red;font-weight: bolder">{{'Transit'}}</span>
                                                    </h5>
                                                @endif
                                            @else
                                                <h5>Status : <span id="status_remark"
                                                                   style="color: red;font-weight: bolder">{{ $data['status']['description']}}</span>
                                                </h5>
                                            @endif
                                            <button class="btn btn-link btn btn-info"
                                                    style="color: whitesmoke;margin-bottom: -10px;float: right;margin-right: 15px"
                                                    data-toggle="collapse" data-target="#collapse" aria-expanded="true"
                                                    aria-controls="collapseOne">
                                                View Detail
                                            </button>
                                        </div>

                                    </div>
                                </div>
                                <div id="collapse" class="collapse " aria-labelledby="heading" data-parent="#accordion">
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-12">
                                                <h2>Shipment Tracking History</h2>

                                                <table class="table table-bordered">
                                                    <thead>
                                                    <tr>
                                                        <th>#</th>
                                                        <th>Address</th>
                                                        <th>Description</th>
                                                        <th>Time</th>
                                                        <th>Pieces</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody id="acc_table">
                                                    @foreach($data['events'] as $key=>$dt)
                                                        <tr>
                                                            <td>{{$key}}</td>
                                                            <td>{{$dt['location']['address']['addressLocality']}}</td>
                                                            <td>{{$dt['description']}}</td>
                                                            <td>{{$dt['timestamp']}}</td>
                                                            <td>@if(@$dt['pieceIds'])
                                                                    {{count($dt['pieceIds'])}}
                                                                @endif</td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        @else
            <h5 style="color:red;">Either tracking number is wrong or api reponsed is changed</h5>
        @endif

    </div>
</div>

