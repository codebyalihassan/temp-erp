@php
    $rawSequence = $invoiceAdjustment->sequence();
    $sequence = $invoiceAdjustment->displaySequence();
    $roleLabels = \App\InvoiceAdjustment::roleLabels();
    $logByRole = [];
    foreach ($invoiceAdjustment->approvalLog() as $entry) {
        if (!empty($entry['role'])) {
            $logByRole[$entry['role']] = $entry;
        }
    }
    $currentRole = $invoiceAdjustment->currentRole();
    $initiator = $invoiceAdjustment->createdBy;
    $initiatorName = $initiator->name ?? 'N/A';
    $initiatedAt = $invoiceAdjustment->created_at
        ? \Carbon\Carbon::parse($invoiceAdjustment->created_at)->format('Y-m-d H:i:s')
        : null;
    $isApproved = (int) $invoiceAdjustment->status === \App\InvoiceAdjustment::STATUS_APPROVED;
    $isPending = (int) $invoiceAdjustment->status === \App\InvoiceAdjustment::STATUS_PENDING;
@endphp
<div style="margin-top: 12px;">
    <h5 style="font-weight: bold; margin-bottom: 10px; color: #333; border-bottom: 2px solid #6c757d; padding-bottom: 8px;">
        <i class="voyager-list"></i> Approval Sequence
    </h5>
    <ol style="padding-left: 18px; margin-bottom: 0;">
        <li style="margin-bottom: 6px; color: #27ae60; font-weight: 500;">
            Request initiated by — {{ $initiatorName }}
            @if($initiatedAt)
                <span style="font-weight:400;color:#888;">({{ $initiatedAt }})</span>
            @endif
        </li>
        @foreach($sequence as $role)
            @php
                $label = $roleLabels[$role] ?? ucwords(str_replace(['-', '_'], ' ', $role));
                $entry = $logByRole[$role] ?? null;
                $rawIdx = array_search($role, $rawSequence, true);
                if ($entry) {
                    $state = ($entry['action'] ?? '') === 'rejected' ? 'rejected' : 'done';
                } elseif ($isPending && $role === $currentRole) {
                    $state = 'current';
                } elseif ($isApproved || ($rawIdx !== false && $rawIdx < (int) $invoiceAdjustment->current_step)) {
                    $state = 'done';
                } else {
                    $state = 'waiting';
                }
                $colors = [
                    'done' => '#27ae60',
                    'current' => '#0d6efd',
                    'rejected' => '#e74c3c',
                    'waiting' => '#6c757d',
                ];
                $color = $colors[$state] ?? '#6c757d';
            @endphp
            <li style="margin-bottom: 6px; color: {{ $color }}; font-weight: {{ $state === 'current' ? '700' : '500' }};">
                {{ $label }}
                @if($entry)
                    — {{ ucfirst($entry['action'] ?? '') }} by {{ $entry['user_name'] ?? 'N/A' }}
                    @if(!empty($entry['at']))
                        <span style="font-weight:400;color:#888;">({{ $entry['at'] }})</span>
                    @endif
                @elseif($state === 'current')
                    — Waiting
                @endif
            </li>
        @endforeach
    </ol>
</div>
