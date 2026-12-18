@php include(base_path('resources/views/vendor/voyager/us_customer_order_leatest/single-query-custom.php')); @endphp
<style>
    .newbtnstyle {
        text-decoration: none !important;
        color: white !important;
        font-size: 12px !important;
        padding: 5px 7px !important;
    }


</style>
<tr id="myTable" data-type="{{ $query->is_commercial ? '/commercial' : '' }}"
    style="{{ $query->is_commercial ? 'background-color: #c5e2ff;' : '' }}"
    class="{{ $query->is_commercial ? 'tooltipp' : '' }}"
    title="{{ $query->is_commercial ? 'This is Commercial Order' : '' }}">
    <td class="ribbon-parent" style="display: flex;justify-content: center">
        <div class="card mobile-card">
            <div class="card-header">
                <div class="salesperson-wrapper">
                    @if($query->sale_represent)
                        @php $profile_color_and_icon = $query->sale_represent->profile_color_and_icon; @endphp
                        <div class="main-profile"
                             style="display: flex;flex-direction: column;justify-content: center;align-items: center">
                            <div class="profile-name-icon" title="{{$profile_color_and_icon["complete_name"]}}"
                                 style="background-color: {{$profile_color_and_icon["color"]}};">{{$profile_color_and_icon["name"]}}</div>
                            <div style="font-size: 12px">
                                {{$profile_color_and_icon["complete_name"]}}
                            </div>
                        </div>
                    @endif
                </div>
                <span
                    class="label status-badge">@include("vendor.voyager.us_customer_order_leatest.status-button")</span>
            </div>

            <div class="card-info">
                <p><span class="info-label">Query No:</span> <span class="info-label">{{@$query->order_ref}}</span>
                    @include('vendor.voyager.us_customer_order_leatest.include.invoice-payment-tag')
                </p>
                <p><span class="info-label">Customer Name:</span> {{@$query->customer->company_name}}</p>
                <p><span class="info-label">Project No:</span> {{@$query->project->project_no}}</p>
                <p><span class="info-label">Job Name:</span> {{$jobName}}</p>
                <p><span class="info-label">Date:</span> {{ optional($query->updated_at)->format('m-d-y H:i:s') }}</p>
            </div>

            <div class="action-buttons">
                <select class="form-control @if($isCommercial) commercial-order @endif changestatus" name="changestatus"
                        style="width: 160px; color: #000; background-color: #f8f9fa; border-color: #ced4da;">
                    @include("vendor.voyager.us_customer_order_leatest.change-status-options")
                </select>
                @include("vendor.voyager.us_customer_order_leatest.action-buttons")
            </div>
        </div>
    </td>
</tr>

