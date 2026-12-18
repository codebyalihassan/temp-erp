@php
    $qcrQueryId = $qcrQueryId ?? null;
    $qcrPending = $qcrQueryId ? \App\Models\QuoteChangeRequest::hasPendingForQuery($qcrQueryId) : false;
@endphp
@if($qcrQueryId && checkUserRoles('admin','sales') && !$qcrPending)
    <a href="{{ url('admin/quote-change-requests/create/' . $qcrQueryId) }}" class="btn btn-warning" style="margin-left: 8px;">
        Quote Change Request
    </a>
@elseif($qcrQueryId && $qcrPending)
    <a href="{{ url('admin/quote-change-requests') }}" class="btn btn-default" style="margin-left: 8px;">
        Change request pending
    </a>
@endif
