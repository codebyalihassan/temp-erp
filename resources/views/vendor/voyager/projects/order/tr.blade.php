<tr>
    <td>
{{--        <center>--}}
{{--            <img class="" src="{{url("storage/".@$row->sale_represent->user->avatar)}}" height="50px"--}}
{{--                 style="border-radius: 50px">--}}
{{--        </center>--}}
        @if(@$row->sale_represent)
            @php $profile_color_and_icon = $row->sale_represent->profile_color_and_icon; @endphp
            <div class="profile-name-icon" title="{{$profile_color_and_icon["complete_name"]}}"
                 style="background-color: {{$profile_color_and_icon["color"]}};">{{$profile_color_and_icon["name"]}}</div>
        @endif
    </td>
    <td>
        <p style="font-weight: bold">{{@$row->inv_detail->invoice_main->querymain->order_ref}} </p>
    </td>
    <td>
        <p style="font-weight: bold">{{@$row->inv_detail->invoice_main->inv_ref}} </p>
    </td>
    <td>
        <p style="font-weight: bold">{{@$row->order_ref}} </p>
    </td>

    <td>
        {{@$row->order_takingDetail->first()->job_name}}
    </td>
    <td>
        <span class="font-weight-bold">{{@$row->job_date}}</span>
    </td>
    <td>
        @if($row->country==1)
            <img class="imgclassmain" data-id="1" src="/images/pakistan.png"
                 width="50px" height="30px"
                 style="border: 1px solid black;">
        @elseif($row->country==2)
            <img class="imgclassmain" data-id="2" src="/images/china.png"
                 width="50px" height="30px"
                 style="border: 1px solid black;">
        @elseif($row->country==3)
            <img class="imgclassmain" data-id="3" src="/images/usa.png"
                 width="50px" height="30px"
                 style="border: 1px solid black;">
        @endif
    </td>
    <td>
        @if($row->new_status == 0)
            <span class="status" style="color: #007bff;margin-top: 2px">Pending</span>
        @elseif($row->new_status == 3)
            <span class="status" style="color: green;">Completed</span>
        @endif
    </td>

    <td class="actions text-right">
        <a onclick="showDetails(this)"
           data-action="{{url("admin/get-invoice-data/{$row->id}/order")}}"
               class="btn btn-warning btn-sm"
               style="margin-right: 0;">
                <span class="voyager-eye"></span> Order
            </a>
        <a onclick="showDetails(this,'pdf')"
           data-action="{{@$row->shareApprove->file}}"
           class="btn btn-primary btn-sm"
           style="margin-right: 0;">
            <span class="voyager-eye"></span> Artwork
        </a>
    </td>

</tr>






