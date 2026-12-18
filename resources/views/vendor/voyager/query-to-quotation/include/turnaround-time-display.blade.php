@php
    $layout = $layout ?? 'standard';
    $queryDetailId = $queryDetailId
        ?? (isset($detail) ? ($detail->id ?? null) : null)
        ?? ($data['id'] ?? null);
    $orderId = $orderId
        ?? (isset($order_taking) ? ($order_taking->id ?? null) : null)
        ?? (isset($order_detail) ? ($order_detail->us_customer_order_id ?? null) : null)
        ?? ($data['us_customer_order_id'] ?? null);
    $upsService = $upsService
        ?? (isset($detail) ? ($detail->ups_service ?? null) : null)
        ?? ($data['ups_service'] ?? null);
    $fallbackTime = $fallbackTime
        ?? (isset($detail) ? ($detail->time ?? '') : '')
        ?? ($data['time'] ?? '');

    $estimateDetail = getLatestEstimateDetailForQuery($orderId, $queryDetailId);
    $showAirTime = $estimateDetail && $estimateDetail->air_time && (float) $estimateDetail->air > 0;
    $showOceanTime = $estimateDetail && $estimateDetail->ocean_time && (float) $estimateDetail->occean > 0;
    $hasSplitTime = $showAirTime || $showOceanTime;
@endphp

@if($hasSplitTime)
    @if($showAirTime)
        @if($layout === 'colorwing')
            <div class="flex justify-between items-center"><span class="spec-label">Shipment (By Air):</span><span class="spec-value flex-grow ml-3">{{ $estimateDetail->air_time }} (*T&C Applies)</span></div>
        @elseif($layout === 'pdf-row')
            <tr style="line-height: 0px;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;padding-top: 10px">Turnaround (By Air):</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p>{{ $estimateDetail->air_time }} (*T&C Applies)</p>
                    </div>
                </td>
            </tr>
        @else
            <div class="info paras">
                <p style="margin-top: 16px; margin-left: 22px;width: 161px">Turnaround (By Air):</p>
                <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                    <p>{{ $estimateDetail->air_time }} (*T&C Applies)</p>
                </div>
            </div>
        @endif
    @endif
    @if($showOceanTime)
        @if($layout === 'colorwing')
            <div class="flex justify-between items-center"><span class="spec-label">Turnaround (By Sea):</span><span class="spec-value flex-grow ml-3">{{ $estimateDetail->ocean_time }} (*T&C Applies)</span></div>
        @elseif($layout === 'pdf-row')
            <tr style="line-height: 0px;">
                <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                    <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;padding-top: 10px">Turnaround (By Sea):</p>
                </td>
                <td>
                    <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                        <p>{{ $estimateDetail->ocean_time }} (*T&C Applies)</p>
                    </div>
                </td>
            </tr>
        @else
            <div class="info paras">
                <p style="margin-top: 16px; margin-left: 22px;width: 161px">Turnaround (By Sea):</p>
                <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                    <p>{{ $estimateDetail->ocean_time }} (*T&C Applies)</p>
                </div>
            </div>
        @endif
    @endif
@else
    @if($layout === 'colorwing')
        <div class="flex justify-between items-center"><span class="spec-label">{{ quoteTurnaroundTimeLabel($upsService) }}:</span><span class="spec-value flex-grow ml-3">{{ $fallbackTime }}</span></div>
    @elseif($layout === 'pdf-row')
        <tr style="line-height: 0px;">
            <td width="30%" style="padding: 5px 10px; vertical-align: top;">
                <p style="margin-top:6px;margin-left: 0px;font-size: larger;padding-left: 10px;padding-top: 10px">{{ quoteTurnaroundTimeLabel($upsService) }}:</p>
            </td>
            <td>
                <div class="line" style="border-bottom: 1px solid black; width: 86.78%;font-weight: bold;margin-top: 15px;font-size: larger">
                    <p>{{ $fallbackTime }} (*T&C Applies)</p>
                </div>
            </td>
        </tr>
    @else
        <div class="info paras">
            <p style="margin-top: 16px; margin-left: 22px;width: 161px">{{ quoteTurnaroundTimeLabel($upsService) }}:</p>
            <div class="line" style="border-bottom: 1px solid black; width: 86.78%;">
                <p>{{ $fallbackTime }} (*T&C Applies)</p>
            </div>
        </div>
    @endif
@endif
