@php
    $turnaround_times_by_service = $turnaround_times_by_service ?? [];
    $selectedServiceId = $order_detail->ups_service;
    $service = collect($ups_shipment_services)->firstWhere('id', $selectedServiceId);
    $serviceDefaultTime = $service->time ?? '';
    if ($selectedServiceId == 9 && $order_detail->type == 4 && !empty($service->time2)) {
        $serviceDefaultTime = $service->time2;
    }
    $tableTimes = $turnaround_times_by_service[$selectedServiceId]
        ?? $turnaround_times_by_service[(string) $selectedServiceId]
        ?? [];
    $turnaroundOptions = array_values(array_unique(array_filter(array_merge(
        [$serviceDefaultTime],
        (array) $tableTimes,
        [$order_detail->time]
    ))));
    $selectedTurnaround = $order_detail->time ?: $serviceDefaultTime;
@endphp
<select class="form-control turnaroundtime" name="turnaroundtime[]">
    @foreach ($turnaroundOptions as $opt)
        <option value="{{ $opt }}" @if($selectedTurnaround == $opt) selected @endif>{{ $opt }}</option>
    @endforeach
    @if(checkUserRoles('admin'))
        <option value="__add_more__">Add more</option>
    @endif
</select>
