@php
    $entry = $entry ?? [];
    $highlight = !empty($highlight);
    $isReprint = in_array($entry['type'] ?? '', ['reprint_approval', 'reprint_request'], true);
    $badge = $entry['badge'] ?? null;
    $badgeClass = '';
    if ($badge === 'Pending') {
        $badgeClass = 'is-pending';
    } elseif ($badge === 'Rejected') {
        $badgeClass = 'is-rejected';
    } elseif ($isReprint) {
        $badgeClass = 'is-reprint';
    }
    $classes = 'rc-card' . ($highlight ? ' is-highlight' : '') . ($isReprint ? ' is-reprint' : '');
    $time = !empty($entry['time']) ? date('M j, Y · g:i A', strtotime($entry['time'])) : '—';
    $title = $entry['title'] ?? 'Comment';
    $subtitle = $entry['subtitle'] ?? '';
    $approval = trim((string) ($entry['approval'] ?? ''));
    $request = trim((string) ($entry['request'] ?? ''));
    $faults = $entry['faults'] ?? [];
    $user = $entry['user'] ?? null;
    $plain = trim((string) ($entry['text'] ?? ''));
@endphp
<div class="{{ $classes }}">
    <div class="rc-head">
        <div class="rc-meta">
            @if($badge)
                <span class="rc-badge {{ $badgeClass }}">{{ $badge }}</span>
            @endif
            <p class="rc-title">{{ $title }}@if($subtitle) · {{ $subtitle }}@endif</p>
        </div>
        <div class="rc-time">{{ $time }}</div>
    </div>

    <div class="rc-body">
        @if($approval !== '')
            <div class="rc-row">
                <span class="rc-label">Approver comment</span>
                <div class="rc-quote is-approval">{{ $approval }}</div>
            </div>
            @if($request !== '')
                <div class="rc-row">
                    <span class="rc-label">Reprint reason</span>
                    <div class="rc-quote">{{ $request }}</div>
                </div>
            @endif
        @elseif($request !== '' || $plain !== '')
            <div class="rc-quote">{{ $request !== '' ? $request : $plain }}</div>
        @endif

        @if(!empty($faults))
            <div class="rc-chips">
                @foreach($faults as $fault)
                    <span class="rc-chip">{{ $fault }}</span>
                @endforeach
            </div>
        @endif
    </div>

    @if($user)
        <div class="rc-foot">{{ $user }}</div>
    @endif
</div>
