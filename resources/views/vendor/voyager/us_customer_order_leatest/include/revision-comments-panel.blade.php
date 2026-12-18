@php
    $approvalEntries = formatQueryApprovalDisplayEntries($order_taking->revision_comments ?? []);
    $comments_for_manager = json_decode($order_taking->comments_for_manager, true) ?? [];
    foreach ($comments_for_manager as $commentTime => $commentText) {
        $commentText = trim((string) $commentText);
        if ($commentText === '') {
            continue;
        }
        $approvalEntries[] = [
            'time' => (string) $commentTime,
            'title' => 'Manager note',
            'subtitle' => '',
            'faults' => [],
            'request' => $commentText,
            'approval' => '',
            'text' => $commentText,
            'user' => null,
            'type' => 'manager',
            'badge' => null,
        ];
    }

    usort($approvalEntries, function ($a, $b) {
        return strtotime($b['time'] ?: '1970-01-01') <=> strtotime($a['time'] ?: '1970-01-01');
    });

    $latestComment = $approvalEntries[0] ?? null;
    $olderComments = array_slice($approvalEntries, 1);
    $olderCount = count($olderComments);
    $totalCount = count($approvalEntries);
@endphp

@once
    <style>
        .rc-section {
            width: 100% !important;
            max-width: 100% !important;
            margin-top: 10px;
            text-align: left !important;
            box-sizing: border-box;
        }
        .rc-card {
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            padding: 12px 14px;
            text-align: left !important;
        }
        .rc-card.is-highlight {
            background: #fffdf7;
            border-color: #f59e0b;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.06);
        }
        .rc-card.is-reprint { border-left: 3px solid #2563eb; }
        .rc-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 8px;
        }
        .rc-meta { min-width: 0; text-align: left; }
        .rc-title {
            margin: 0;
            font-size: 13px;
            font-weight: 700;
            color: #111827;
            line-height: 1.3;
            text-align: left;
        }
        .rc-time {
            flex-shrink: 0;
            font-size: 11px;
            color: #9ca3af;
            white-space: nowrap;
            text-align: right;
            line-height: 1.35;
        }
        .rc-badge {
            display: inline-block;
            margin: 0 0 6px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .02em;
            text-transform: uppercase;
            background: #ecfdf5;
            color: #047857;
        }
        .rc-badge.is-pending { background: #fff7ed; color: #c2410c; }
        .rc-badge.is-rejected { background: #fef2f2; color: #b91c1c; }
        .rc-badge.is-reprint { background: #eff6ff; color: #1d4ed8; }
        .rc-body { font-size: 13px; color: #111827; line-height: 1.45; text-align: left; }
        .rc-quote {
            margin: 0;
            padding: 8px 10px;
            background: #f9fafb;
            border-radius: 6px;
            border: 1px solid #f3f4f6;
            white-space: pre-wrap;
            word-break: break-word;
            text-align: left;
        }
        .rc-quote.is-approval {
            background: #f0fdf4;
            border-color: #dcfce7;
            font-weight: 600;
        }
        .rc-row { margin-top: 8px; }
        .rc-row:first-child { margin-top: 0; }
        .rc-label {
            display: block;
            margin-bottom: 3px;
            font-size: 10px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #9ca3af;
            text-align: left;
        }
        .rc-chips { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 8px; }
        .rc-chip {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            background: #f3f4f6;
            color: #374151;
        }
        .rc-foot {
            margin-top: 8px;
            font-size: 11px;
            color: #6b7280;
            text-align: left;
        }
        .rc-list {
            display: grid;
            gap: 10px;
            width: 100%;
        }
        #firstRevisionComment,
        #revisionCommentsPanel {
            width: 100% !important;
            max-width: 100% !important;
            text-align: left !important;
        }
        #revisionCommentsPanel {
            margin-top: 10px;
        }
        #revisionCommentsPanel.rc-open {
            display: block !important;
        }
        #firstRevisionComment table,
        #revisionCommentsPanel table {
            display: none !important;
        }
    </style>
    <script>
        window.toggleRevisionPanel = function (button) {
            var panel = document.getElementById('revisionCommentsPanel');
            if (!panel) return;

            var isOpen = panel.classList.contains('rc-open')
                || (panel.style.display === 'block');

            var setHeaderLabel = function (open) {
                document.querySelectorAll('button[onclick*="toggleRevisionPanel"]').forEach(function (btn) {
                    var label = btn.querySelector('.btn-label');
                    if (label) {
                        label.textContent = open ? 'Hide Revision Comments' : 'Revision Comments';
                    } else if (!btn.querySelector('i, img, span')) {
                        btn.textContent = open ? 'Hide Revision Comments' : 'Revision Comments';
                    }
                    btn.classList.toggle('active', open);
                });
            };

            if (!isOpen) {
                panel.style.display = 'block';
                panel.classList.add('rc-open');
                setHeaderLabel(true);
            } else {
                panel.style.display = 'none';
                panel.classList.remove('rc-open');
                setHeaderLabel(false);
            }
        };
    </script>
@endonce

<div class="rc-section" id="revisionCommentsSection" data-total-comments="{{ $totalCount }}">
    @if($latestComment)
        <div id="firstRevisionComment">
            @include('vendor.voyager.us_customer_order_leatest.include.revision-comment-card', [
                'entry' => $latestComment,
                'highlight' => true,
            ])
        </div>

        <div id="revisionCommentsPanel" style="display:none;">
            @if($olderCount > 0)
                <div class="rc-list">
                    @foreach($olderComments as $entry)
                        @include('vendor.voyager.us_customer_order_leatest.include.revision-comment-card', [
                            'entry' => $entry,
                            'highlight' => false,
                        ])
                    @endforeach
                </div>
            @else
                <div class="rc-card" style="color:#6b7280;">No additional comments.</div>
            @endif
        </div>
    @else
        <div id="revisionCommentsPanel" style="display:none;">
            <div class="rc-card" style="color:#6b7280;">No revision comments.</div>
        </div>
    @endif
</div>
