<tr onclick="showDetails(this, 'Estimate 1 details...')">
    <td>
        {{--        <center>--}}
        {{--            <img class="" src="{{url("storage/".@$row->sale_person_name->user->avatar)}}" height="50px"--}}
        {{--                 style="border-radius: 50px">--}}
        {{--        </center>--}}
        @if($row->sale_person_name)
            @php $profile_color_and_icon = $row->sale_person_name->profile_color_and_icon; @endphp
            <div class="profile-name-icon" title="{{$profile_color_and_icon["complete_name"]}}"
                 style="background-color: {{$profile_color_and_icon["color"]}};">{{$profile_color_and_icon["name"]}}</div>
        @endif
    </td>
    <td>
        <p style="font-weight: bold">{{$row->inv_ref}}</p>
    </td>
    <td>
        @if($row->invoice_type==1)
            <p style="font-weight: bold">{{@$row->sinalitequerymain->order_ref}}</p>
        @else
            <p style="font-weight: bold">{{@$row->querymain->order_ref}}</p>
        @endif
    </td>
    <td>
        @php $firstDetail = $row->estimate_detail->first(); @endphp
        @if($firstDetail)
            {{$row->estimate_detail->first()->heading}}, ...
        @endif
    </td>
{{--    <td>--}}
{{--        {{@$row->customer->company_name}}--}}
{{--    </td>--}}
    <td>
        {{@$row->customer->currency->code}} {{number_format(@$row->total,2)}}
    </td>
    <td>
        <span class="font-weight-bold">{{date('m-d-Y', strtotime(@$row->date))}}</span>
    </td>
{{--    <td>--}}
{{--        @if($row->status==0)--}}

{{--            <select class="form-control changestatus" name="changestatus"--}}
{{--                    style="width: 200px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">--}}
{{--                <option value="">Please Select</option>--}}


{{--                <option data-id="{{$row->id}}" value="1" style="color: #000; background-color: #fff;">Cancel--}}
{{--                </option>--}}
{{--                <option data-id="{{$row->id}}" value="2" style="color: #000; background-color: #fff;">Approve--}}
{{--                </option>--}}

{{--            </select>--}}
{{--        @else--}}
{{--            <div>--}}
{{--                @if($row->status == 1)--}}
{{--                    <span class="font-weight-bold" style="color: #dc3545;"><strong style="font-weight: bolder"><center>{{ 'Cancelled' }}</center></strong></span>--}}
{{--                @elseif($row->status == 2)--}}
{{--                    <span class="font-weight-bold" style="color: #17a2b8;"><strong style="font-weight: bolder"><center>{{ 'Approved' }}</center></strong></span>--}}
{{--                @endif--}}
{{--            </div>--}}

{{--        @endif--}}


{{--    </td>--}}
{{--    <td>--}}

{{--        <div class="progress-bar">--}}
{{--            <div class="progress-bar-fill" style="width: 100%; background-color: blue;"></div>--}}

{{--            <div class="progress-bar-text">{{$row->time_calculate}}</div>--}}
{{--        </div>--}}
{{--    </td>--}}


    <td>
        @if($row->inv_status == 0)
            <span class="status" style="color: #ffc107;">Pending</span>
        @elseif($row->inv_status == 1)
            <span class="status" style="color: green;">Approved</span>
        @endif
    </td>



    <td class="actions text-right">
        @if($row->status != 1)
            <a onclick="showDetails(this,'pdf')"
               data-action="{{url("admin/query-account/{$row->id}")}}"
               class="btn btn-warning btn-sm"
               style="margin-right: 0;">
                <span class="voyager-eye"></span> View Invoice
            </a>
        @endif
    </td>
</tr>
