<tr>
{{--    <td>--}}
{{--        <center>--}}
{{--            <img class="" src="{{url("storage/".@$row->sale_represent->user->avatar)}}" height="50px"--}}
{{--                 style="border-radius: 50px">--}}
{{--        </center>--}}
{{--    </td>--}}
    <td>
        <p style="font-weight: bold">{{@$row->all_query_ref}} </p>
    </td>
    <td>
        <p style="font-weight: bold">{{@$row->all_invoice_ref}} </p>
    </td>
    <td>
        <p style="font-weight: bold">{{@$row->order_no_ref}} </p>
    </td>
    <td>
        <p style="font-weight: bold">{{@$row->packing_ref}} </p>
    </td>
    <td>
        @if($row->inv_status == 0)
            <span class="status" style="color: #007bff;margin-top: 2px">Pending</span>
        @elseif($row->inv_status == 1)
            <span class="status" style="color: #ffc107;margin-top: 2px">Pending Manager</span>
        @elseif($row->inv_status == 2)
            <span class="status" style="color: green;">Rejected</span>
        @elseif($row->inv_status == 3)
            <span class="status" style="color: green;">Approve</span>
        @elseif($row->inv_status == 4)
            <span class="status" style="color: green;">Completed</span>
        @endif
    </td>

    <td class="actions text-right">
        <a onclick="showDetails(this)"
           data-action="{{url("admin/get-invoice-data/{$row->id}/packing")}}"
               class="btn btn-warning btn-sm"
               style="margin-right: 0;">
                <span class="voyager-eye"></span> View
            </a>
    </td>

</tr>






