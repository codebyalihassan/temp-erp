@php $isCommercial = isset($row->is_commercial); $commercialViewAdditionalUrl = $isCommercial ? "?query_type=commercial" : ""; @endphp
<tr @if($isCommercial) style="background-color: skyblue" @endif>
    <td @if(in_array($row->customer_id,$customer_ids_of_Sir_Haroon)) class="position-relative" @endif>

        @if(in_array($row->customer_id,$customer_ids_of_Sir_Haroon))
            <div class="tag_style">H</div>
        @endif
{{--        <center>--}}
{{--            <img class="" src="{{url("storage/".@$row->sale_represent->avatar)}}" height="50px"--}}
{{--                 style="border-radius: 50px">--}}
{{--        </center>--}}
            @if($row->sale_represent)
                @php $profile_color_and_icon = $row->sale_represent->profile_color_and_icon; @endphp
                <div class="profile-name-icon" title="{{$profile_color_and_icon["complete_name"]}}"
                     style="background-color: {{$profile_color_and_icon["color"]}};">{{$profile_color_and_icon["name"]}}</div>

            @endif
    </td>
    <td>
        <p style="font-weight: bold;width: 122px">{{@$row->order_ref}} </p>
    </td>


    <td>
        @php $column = $isCommercial ? "project_name" : "job_name"; @endphp
        {{implode(", ",@$row->order_Detail->pluck($column)->toArray())}}
    </td>

{{--    <td>--}}
{{--        {{@$row->customer->company_name}}--}}
{{--    </td>--}}


    <td>
        <span class="font-weight-bold">{{@$row->job_date}}</span>
    </td>
    <td>
            @if($row->status_order == 1)
                <span class="status" style="color: #007bff;margin-top: 2px">Processing</span>
            @elseif($row->status_order == 2)
                <span class="status" style="color: #ffc107;margin-top: 2px">Pending Manager</span>
            @elseif($row->status_order == 3)
                <span class="status" style="color: #ffc107;">Pending Ceo</span>
            @elseif($row->status_order == 4)
                <span class="status" style="color: #17a2b8;margin-top: 2px">Quote Created</span>
            @elseif($row->status_order == 0)
                <span class="status" style="color: green;">Created</span>
            @elseif($row->status_order == -3)
                <span class="status" style="color: #dc3545;">Soft Edited</span>
            @elseif($row->status_order == 6)
                <span class="status" style="color: #dc3545;">Cancel</span>
            @endif
    </td>

    <td class="actions text-right">
        @if($row->status_order != 6)
            @if($row->status_order >= 4)
                <a onclick="showDetails(this)"
                   data-action="{{url("admin/projects/quote-view-HTML/{$row->id}")}}"
                   class="btn btn-primary btn-sm"
                   style="margin-right: 0;">
                    <span class="voyager-eye"></span> Quote
                </a>
            @endif
                <a onclick="showDetails(this)"
                     data-action="{{url("admin/projects/query-view-order-HTML/{$row->id}$commercialViewAdditionalUrl")}}"
                     class="btn btn-warning btn-sm"
                     style="margin-right: 0;">
                <span class="voyager-eye"></span> Order
            </a>
        @endif
    </td>

</tr>






