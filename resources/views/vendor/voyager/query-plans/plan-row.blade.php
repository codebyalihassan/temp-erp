@php
use Carbon\Carbon;
$endTime = date("Y-m-d H:i:s");
if ($plan->status == 5) {
    $endTime = $plan->finish_time ?? $plan->updated_at;
}
$startTime = Carbon::parse($plan->retry_start_time ?? $plan->created_at);
$timeDifference = $startTime->diffInMinutes($endTime);
$rowClass = !empty($isChild) ? 'm29-child-row m29-collapsed' : (!empty($groupId) ? 'm29-parent-row' : '');
$sortKey = $sortKey ?? $label;
// Combined ColorWing parent (290) waits for its project plans. It is not sent to Imp, so Retry does not apply.
$hideRetry = (int) ($plan->processing_type ?? 0) === 290;
@endphp
<tr id="myTable" class="{{ $rowClass }}" @if(!empty($isChild) && !empty($groupId)) data-m29-group="{{ $groupId }}" @endif>
    <td data-order="{{ $sortKey }}">
        @if(empty($isChild) && !empty($groupId))
            {{-- Toggle lives on the parent page (m29Toggle). This table is often injected via AJAX innerHTML, so a <script> here would not run. --}}
            <div class="m29-name-wrap" onclick="if(event.target.closest('.m29-toggle'))return;var b=this.querySelector('.m29-toggle');if(b)b.click();">
                <button type="button"
                        class="m29-toggle"
                        data-group="{{ $groupId }}"
                        data-open="0"
                        title="Show projects"
                        onclick="if(window.m29Toggle){m29Toggle(this);}return false;">
                    <span class="m29-toggle-icon"></span>
                </button>
                <span class="m29-name">{{ $label }}</span>
            </div>
        @elseif(!empty($isChild))
            <div class="m29-child-label">{{ $label }}</div>
        @else
            <p class="m29-name">{{ $label }}</p>
        @endif
    </td>
    <td>
        @if($plan->status==4 || $plan->status==3)
            ...
        @else
            {{ $plan->processing_time }}
        @endif
    </td>
    <td style="font-weight: bold">
        @if($plan->status == 5)
            <span style="color: green;">Complete @if($plan->retry_start_time!=null)
                    / Retry
                @endif</span>
        @elseif($plan->status==4)
            <span style="color: red;">Failed </span>
        @elseif($plan->status==3)
            <span style="color: blue;">Not Required / Inactive </span>
        @else
            @if($plan->in_xml_fail_count >= 3)
                <span style="color: red;">Fail {{ $plan->in_xml_fail_count }}</span>
            @else
                <span style="color: #f39c12;">In-Process</span>
            @endif
        @endif
    </td>
    <td>
        @if($plan->api_status == 1)
            <span style="color: orange;font-weight: bold">Processing Hit</span>
        @elseif($plan->api_status == 2)
            <span style="color: black;font-weight: bold"> Imp Processing Complete</span>
        @elseif($plan->api_status == 3)
            <span style="color: green;font-weight: bold"> Complete</span>
        @else
            <span style="color: #f39c12;font-weight: bold">Imp Processing Pending</span>
        @endif
    </td>
    <td>{{ date("m-d-Y", strtotime($plan->processing_time)) }}</td>
    <td class="no-sort no-click bread-actions">
        @php
            // Complete on ERP but Imp never recorded the job: Retry must stay so it can be hit again.
            $impStillPending = !in_array((string) ($plan->api_status ?? ''), ['1', '2', '3'], true);
            $showRetry = (($plan->in_xml_fail_count == 3 && $plan->status < 5) || $plan->status == 3)
                || ($timeDifference > 15 && $plan->status != 5)
                || ((int) $plan->status === 5 && $impStillPending)
                || @$_REQUEST['dev'] == 1;
        @endphp
        @if($userIsAdmin && !$hideRetry && $showRetry)
            <form action="{{ url("admin/query-plans") }}/{{ $plan->id }}" method="post">
                @csrf
                @method("PUT")
                <button type="submit" title="Retry" class="btn btn-sm btn-success pull-right">
                    <span class="hidden-xs hidden-sm">Retry</span>
                </button>
            </form>
        @endif
        @if($plan->status == 5 && $userCanShowImp)
            <a href="{{ url("admin/show_plan") }}/{{ $plan->id }}" title="View"
               class="btn btn-sm btn-warning pull-right view">
                <i class="voyager-eye"></i> <span class="hidden-xs hidden-sm">View</span>
            </a>
        @endif
        @if($plan->status == 5)
            <a href="{{ url("admin/query-plans") }}/{{ $plan->id }}/view-images" title="View Images"
               class="btn btn-sm btn-primary pull-right view">
                <i class="voyager-eye"></i> <span class="hidden-xs hidden-sm">View Images</span>
            </a>
        @endif
    </td>
</tr>
