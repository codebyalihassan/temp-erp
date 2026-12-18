@php
    $turnaround_times_by_service = $turnaround_times_by_service ?? [];
    $ups_shipment_services = $ups_shipment_services ?? collect();
    $mode = $mode ?? null;
    $airServiceId = 9;
    $oceanServiceId = 2;

    $detailType = $estimate_detail->type ?? null;
    if (!$detailType && !empty($estimate_detail->json)) {
        $jsonDetail = json_decode($estimate_detail->json);
        $detailType = is_object($jsonDetail) ? ($jsonDetail->type ?? null) : null;
    }

    $currentAirTime = $estimate_detail->air_time ?? '';
    $currentOceanTime = $estimate_detail->ocean_time ?? '';

    $airTurnaround = buildTurnaroundTimeOptions(
        $airServiceId,
        $detailType,
        $currentAirTime,
        $turnaround_times_by_service,
        $ups_shipment_services
    );
    $oceanTurnaround = buildTurnaroundTimeOptions(
        $oceanServiceId,
        $detailType,
        $currentOceanTime,
        $turnaround_times_by_service,
        $ups_shipment_services
    );
@endphp

@if($mode === null || $mode === 'air')
    <label class="d-block turnaround-label" style="font-size:12px;font-weight:600;margin-bottom:4px;">Turnaround (By Air)</label>
    <select class="form-control turnaroundtime-air" name="air_time[]" required>
        @foreach ($airTurnaround['options'] as $opt)
            <option value="{{ $opt }}" @if($airTurnaround['selected'] == $opt) selected @endif>{{ $opt }}</option>
        @endforeach
    </select>
@endif

@if($mode === null)
    <div style="margin-top: 8px;"></div>
@endif

@if($mode === null || $mode === 'sea')
    <label class="d-block turnaround-label" style="font-size:12px;font-weight:600;margin-bottom:4px;margin-top:{{ $mode === null ? '8px' : '0' }};">Turnaround (By Sea)</label>
    <select class="form-control turnaroundtime-sea" name="ocean_time[]" required>
        @foreach ($oceanTurnaround['options'] as $opt)
            <option value="{{ $opt }}" @if($oceanTurnaround['selected'] == $opt) selected @endif>{{ $opt }}</option>
        @endforeach
    </select>
@endif
