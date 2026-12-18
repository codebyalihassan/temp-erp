<div class="row" style="display:flex; justify-content: start">
    <div class="col-md-6">
        <div style="padding: 10px;display: flex;">
            <table class="detail-table" style="width:100%">
                <tr>
                    <th>Packing List:</th>
                    <th>
                        {{$packing_list->packing_ref}}
                    </th>
                </tr>
                <tr>
                    <th>Status:</th>
                    <th>
                        @if($packing_list->inv_status==1)
                            <span style="color:green">{{'APPROVE'}}</span>
                        @elseif($packing_list->inv_status==2)
                            <span style="color: red">{{'REJECTED'}}</span>
                        @elseif($packing_list->inv_status==0)
                            <span style="color: red">{{'PENDING'}} </span>
                        @endif
                    </th>
                </tr>
                <tr>
                    <th>Date:</th>
                    <th>{{date('d-m-y',strtotime($packing_list->date))}}</th>
                </tr>
                <tr>
                    <th>Customer Name:</th>
                    <th>{{$packing_list->customer->company_name}}</th>
                </tr>
                <tr>
                    <th>Ship To:</th>
                    <th>{{$packing_list->customer_ship_to ? @$packing_list->customer_ship_to->company_name : @$packing_list->customer->company_name}}</th>
                </tr>
            </table>
        </div>
    </div>
    <div class="col-md-6">
        <div style="padding: 10px;display: flex;">
            <table class="detail-table" style="width:100%">
                <?php
                $orderRef = $packing_list->order_ref; ?>
                <tr>
                    <th>Order:</th>
                    <th>@if($orderRef)
                            {{$orderRef[0]}}
                        @endif</th>
                </tr>
                @if($orderRef)
                    @foreach($orderRef as $key => $ref)
                        @if($key !== 0)
                            <tr>
                                <th></th>
                                <th>{{$ref}}</th>
                            </tr>
                        @endif
                    @endforeach
                @endif
            </table>
        </div>

    </div>
</div>
@include('vendor.voyager.invoice_report.report.packing.packing-detail')
@include('vendor.voyager.invoice_report.report.packing.cartons')
@include('vendor.voyager.invoice_report.report.packing.tracking')
@include('vendor.voyager.invoice_report.report.activity')
