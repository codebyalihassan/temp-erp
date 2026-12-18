<tr id="myTable">

    <td>{{ date('m-d-Y', strtotime($item->date)) }}</td>
    <td>{{ $item->packing_ref }}</td>
    <td></td>
    <td>{{ @$item->order_no_ref }}</td>
    <td>{{ $item->customer->company_name }}</td>
    <td>{{ $item->customer_ship_to ? $item->customer_ship_to->company_name : $item->customer->company_name }}</td>
    <td>

        @if ($item->inv_status == 1)
            <span style="color:red">{{ 'Pending Manager' }}</span> / @if ($item->change_shipment == 0)
                <span style="color: red">Pending Address or Shipment address wrong</span>
            @endif
        @elseif($item->inv_status == 2)
            <a href="#" data-toggle="popover" title="Rejected Reason" data-content="{{ $item->comment }}"><span
                    style="color: red">{{ 'REJECTED' }}</span></a>
        @elseif($item->inv_status == 3)
            <span style="color:green">{{ 'Approve' }}</span> / @if ($item->change_shipment == 0)
                <span style="color: red">Pending Address or Shipment address wrong</span>
            @endif
        @elseif($item->inv_status == 4)
            <span style="color:green">{{ 'Gate Out Clear' }}</span> / @if ($item->change_shipment == 0)
                <span style="color: red">Pending Address or Shipment address wrong</span>
            @endif
        @elseif($item->inv_status == 0)
            <span style="color: red">{{ 'PENDING' }} </span>
        @endif
    </td>
    <td>
        @if($item->customer_pickup==1)
            <span style="color:red">Customer Pickup</span>
        @elseif($item->customer_pickup==2)
            <span style="color:red">Delivered By Truck</span>
        @else
            @if (@$item->us_shipment)
                @foreach ($item->us_shipment as $check)
                    @if (@$check->tracking_number)
                        @php
                            $tracking_number = str_replace(' ', '', $check->tracking_number);
                        @endphp
                        <ol>
                            <li><a href="{{ asset('admin/us-shipment-tracking/' . @$tracking_number) }}">
                                    {{ @$tracking_number }}
                                </a></li>
                        </ol>
                    @endif
                @endforeach
            @endif
        @endif
    </td>
    <td>
        {{$item->packing_detail_sum_no_of_ctn}}
    </td>


    <td class="no-sort no-click text-right" id="bread-actions" style="width: 150px">
        @include('vendor.voyager.us-order-packing-lists.actions')
    </td>
</tr>
