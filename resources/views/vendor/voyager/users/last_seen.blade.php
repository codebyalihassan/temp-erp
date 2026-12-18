@if($dataTypeContent->last_seen && $dataTypeContent->last_seen > now()->subMinutes(5))
    <span style="color: green;">Online</span>
@else
    <span style="color: red;">Offline</span>
@endif
