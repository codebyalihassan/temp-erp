@php
    $qrLink = 'https://dqr.verisys.us/' . $data->customer_id . '/' . $data->{$row->field};
@endphp
<a href="{{ $qrLink }}" target="_blank">
    {{ $qrLink }}
</a>
