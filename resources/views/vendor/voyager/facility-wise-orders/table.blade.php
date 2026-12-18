@php
    $facilityWiseRowBgColors = [
    "blue"   => "#bbdefb", // soft blue (a bit darker)
    "orange" => "#ffe0b2", // soft orange
    "red"    => "#f8c1c1", // soft red
];
@endphp
<div class="table-responsive">
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Order Ref</th>
                <th>Customer</th>
                <th>Sale Rep</th>
                <th>Facility</th>
                <th>Date</th>
                <th>Production Type</th>
                <th>Production Stage</th>
                <th>Business Days</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($orders as $order)
                @php
                    $businessDays = (int) ($order->business_days ?? 0);
                    if ($businessDays >= 8) {
                        $rowBg = $facilityWiseRowBgColors['red'];
                    } elseif ($businessDays >= 6) {
                        $rowBg = $facilityWiseRowBgColors['orange'];
                    } elseif ($businessDays >= 4) {
                        $rowBg = $facilityWiseRowBgColors['blue'];
                    } else {
                        $rowBg = null;
                    }
                @endphp
                <tr @if($rowBg) style="background-color: {{ $rowBg }};" @endif>
                    <td>{{ $order->order_ref }}</td>
                    <td>{{ optional($order->customer)->company_name }}</td>
                    <td>{{ optional($order->sale_represent)->name }}</td>
                    <td>{{ optional($order->facility)->name }}</td>
                    <td>{{ $order->job_date ? date('d-M-Y', strtotime($order->job_date)) : '' }}</td>
                    <td>{{ $order->production_type_name }}</td>
                    <td>
{{--                        @dump( $order)--}}

                    @if((int) $order->final_status === 0)
                            <select class="form-control input-sm js-production-stage" data-order-id="{{ $order->id }}">
                                <option value="">Please Select</option>
                                @foreach($order->production_stage_options as $stage)
                                    <option value="{{ $stage }}" {{ $order->production_stage == $stage ? 'selected' : '' }}>
                                        {{ $stage }}
                                    </option>
                                @endforeach
                            </select>
                        @else
                            <span class="text-muted" style="font-weight: bold;color: {{ finalStatusesForFacility()[$order->final_status]["color"] ?? 'black' }}">{{ finalStatusesForFacility()[$order->final_status]["name"] }}</span>
                        @endif
                    </td>
                    <td>
                        @if($businessDays === 1)
                            Arrived today
                        @else
                            {{ $businessDays }} Business Days
                        @endif
                    </td>
                    <td>
                        <a href="{{ url('/admin/portal-complete-orders/pdf/' . $order->id) }}" class="btn btn-sm btn-primary" target="_blank">
                            View PDF
                        </a>
                    </td>
                </tr>
            @empty
                <tr class="empty-row">
                    <td colspan="9" class="text-center">No orders found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- @if(method_exists($orders, 'links'))
    <div style="margin-top: 12px;">
        {{ $orders->links() }}
    </div>
@endif --}}
