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

