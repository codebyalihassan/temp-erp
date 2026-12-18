@php
    $lastVersion = is_array($order_detail->priceversion()) ? array_key_last($order_detail->priceversion()) : 0;
@endphp
@if (checkUserRoles('it_department') || in_array(auth()->user()->id, [18]))
    @foreach ($order_detail->priceversion() as $keyversion => $singleversion)
        <a onclick="showDetails(this)"
           data-action="{{ url('admin/projects/detail-quote-view-HTML/' . $order_detail->id . '?version=' . $keyversion) }}"
           class="btn btn-info btn-sm version-btn @if ($lastVersion == $keyversion) last-version @endif"
           style="margin-right: 0;">
            <span class="voyager-eye"></span> Quote
            V{{ $keyversion + 1 }}
        </a>
    @endforeach
@endif
