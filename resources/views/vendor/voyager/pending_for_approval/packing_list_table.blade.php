<div class="panel panel-bordered">
    <div class="panel-body">
        <ul class="nav nav-tabs" id="myTab">
            @foreach($pending as $key => $packing_lists)
                <li @if($key == "pak") class="active" @endif>
                    <a data-toggle="tab" href="#{{$key}}">{{strtoupper($key)}}</a>
                </li>
            @endforeach
        </ul>
        <div class="tab-content">
            @foreach($pending as $key => $packing_lists)
                <div id="{{$key}}" class="tab-pane fade in @if($key == "pak") active @endif">
                    <div class="table-responsive">
                        <table class="table table-hover tablemain">
                            <thead>
                            <tr>
                                <th>Date</th>
                                <th>Packing List#</th>
                                <th>Customer Name</th>
                                <th>Ship To</th>
                                <th>Status</th>
                                <th>Tracking No.</th>
                                <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($packing_lists as $item)
                                <tr>
                                    <td>{{date('d-m-y',strtotime($item->date))}}</td>
                                    <td>{{$item->packing_ref}}</td>
                                    <td>{{$item->customer->company_name}}</td>
                                    <td>{{$item->customer_ship_to ? $item->customer_ship_to->company_name : $item->customer->company_name}}</td>
                                    <td>
                                        @if($item->inv_status==1)
                                            <span style="color:red">{{'Pending Manager'}}</span>
                                        @elseif($item->inv_status==2)
                                            <a href="#" data-toggle="popover" title="Rejected Reason" data-content="{{$item->comment}}"><span
                                                    style="color: red">{{'REJECTED'}}</span></a>
                                        @elseif($item->inv_status==3)
                                            <span style="color:green">{{'Approve'}}</span>
                                        @elseif($item->inv_status==0)
                                            <span style="color: red">{{'PENDING'}} </span>
                                        @endif
                                    </td>
                                    <td>
                                        @if(@$item->us_shipment)
                                            @foreach($item->us_shipment as $check)
                                                @if(@$check->tracking_number)
                                                    <ol>
                                                        <li><a href="{{asset('admin/us-shipment-tracking/'.@$check->tracking_number)}}">
                                                                {{@$check->tracking_number}}
                                                            </a></li>
                                                    </ol>
                                                @endif
                                            @endforeach
                                        @endif
                                    </td>
                                    <td class="no-sort no-click text-right" id="bread-actions" style="width: 150px">
                                        <a href='{{url("admin/packing-list-approval/{$item->id}")}}' class="btn btn-warning pull-right des" style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                            <i class="voyager-eye"></i> <span>View</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

        </div>

    </div>
</div>
