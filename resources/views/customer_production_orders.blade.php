<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>Production Status Report - {{ $customer->company_name }}</title>
    <style>
        * { box-sizing: border-box; }
        html { -webkit-text-size-adjust: 100%; }
        body {
            margin: 0;
            font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, Roboto, Arial, sans-serif;
            background: #eef1f5;
            color: #111827;
            line-height: 1.35;
        }
        .actions {
            max-width: 1040px;
            margin: 0 auto;
            padding: 16px 16px 0;
            display: flex;
            justify-content: flex-end;
        }
        .pdf-btn {
            appearance: none;
            border: 0;
            background: #0e2440;
            color: #fff;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
            padding: 9px 16px;
            border-radius: 8px;
            cursor: pointer;
        }
        .pdf-btn:hover { background: #16365c; }
        .sheet {
            max-width: 1040px;
            margin: 12px auto 32px;
            background: #fff;
            padding: 28px 28px 36px;
            border: 1px solid #e5e7eb;
            box-shadow: 0 8px 24px rgba(15, 23, 42, .06);
        }
        h1 {
            margin: 0;
            font-size: 20px;
            letter-spacing: .01em;
            font-weight: 800;
            color: #0f172a;
        }
        .company {
            margin-top: 8px;
            color: #6d28d9;
            font-size: 16px;
            font-weight: 700;
        }
        .meta {
            margin: 4px 0 14px;
            color: #6b7280;
            font-size: 12.5px;
        }
        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 0 0 18px;
        }
        .chip {
            appearance: none;
            border: 1px solid #d1d5db;
            background: #fff;
            color: #374151;
            font: inherit;
            font-size: 12.5px;
            font-weight: 700;
            padding: 6px 10px;
            border-radius: 999px;
            cursor: pointer;
        }
        .chip span {
            display: inline-block;
            margin-left: 6px;
            color: #6b7280;
            font-weight: 700;
        }
        .chip.on {
            background: #0e2440;
            border-color: #0e2440;
            color: #fff;
        }
        .chip.on span { color: #dbe4ee; }
        .project { margin-top: 18px; }
        .project:first-of-type { margin-top: 0; }
        .project-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: #f3f5f8;
            border-left: 4px solid #2563eb;
            padding: 10px 14px;
        }
        .project-bar strong { font-size: 14px; color: #111827; }
        .project-bar span { font-size: 13px; color: #4b5563; white-space: nowrap; font-weight: 600; }
        table { width: 100%; border-collapse: collapse; }
        thead th {
            background: #0e2440;
            color: #fff;
            text-align: left;
            font-size: 13px;
            font-weight: 700;
            padding: 9px 12px;
        }
        tbody td {
            padding: 12px;
            border-bottom: 1px solid #e5e7eb;
            vertical-align: top;
            font-size: 13.5px;
        }
        tbody tr:last-child td { border-bottom: 0; }
        .ord { font-weight: 700; white-space: nowrap; color: #111827; }
        .job { font-weight: 700; color: #111827; }
        .hold {
            display: inline-block;
            margin-left: 6px;
            font-size: 11px;
            font-weight: 700;
            color: #b45309;
            background: #fef3c7;
            padding: 1px 7px;
            border-radius: 999px;
            vertical-align: middle;
        }
        .qtyline { margin-top: 2px; color: #6b7280; font-size: 12.5px; }
        .when { font-weight: 600; color: #111827; white-space: nowrap; }
        .when-sub { color: #6b7280; font-size: 12.5px; margin-top: 1px; white-space: nowrap; }
        .when-sub.ok { color: #15803d; font-weight: 600; }
        .when-sub.late { color: #dc2626; font-weight: 700; }
        .st { font-weight: 700; }
        .st-production { color: #15803d; }
        .st-packed { color: #b45309; }
        .st-transit { color: #1d4ed8; }
        .st-partial { color: #047857; }
        .track { margin-top: 4px; font-size: 11.5px; color: #4b5563; font-weight: 600; white-space: nowrap; }
        .track a { color: #1d4ed8; text-decoration: none; }
        .ticket { margin-top: 4px; font-size: 11.5px; font-weight: 600; white-space: nowrap; color: #4b5563; }
        .empty { padding: 28px 0 8px; color: #6b7280; }

        @media (max-width: 760px) {
            .sheet { margin: 12px; padding: 16px; }
            .sheet-scroll { overflow-x: auto; }
            table { min-width: 760px; }
        }

        @media print {
            body { background: #fff; }
            .actions, .filters { display: none !important; }
            .sheet {
                max-width: none;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }
            .project { break-inside: auto; }
            .project-bar, thead, tr { break-inside: avoid; }
            thead { display: table-header-group; }
            a { color: inherit; text-decoration: none; }
            .project-bar, thead th, .st, .when-sub.ok, .when-sub.late, .company {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        @page { size: A4 landscape; margin: 10mm; }
    </style>
</head>
<body>
@php
    $total = $rows->count();
    $projectCount = $rows->groupBy('project_no')->count();
    $jobWord = $total === 1 ? 'Job' : 'Jobs';
    $projectWord = $projectCount === 1 ? 'Project' : 'Projects';
@endphp

<div class="actions">
    <button type="button" class="pdf-btn" onclick="window.print()">Download PDF</button>
</div>

<div class="sheet">
    <h1>PRODUCTION STATUS REPORT - ACTIVE JOBS ONLY</h1>
    <div class="company">{{ $customer->company_name }}</div>
    <div class="meta">
        Updated {{ $generatedAt->format('M d, Y h:i A') }}
        |
        <span id="summary">Showing {{ $total }} Active {{ $jobWord }} Currently In Production across {{ $projectCount }} {{ $projectWord }}</span>
    </div>

    @if($rows->isNotEmpty())
        @php
            $statusOrder = ['production', 'packed', 'transit', 'partial'];
            $statusCounts = $rows->countBy('status_key');
        @endphp
        <div class="filters" id="statusFilters">
            <button type="button" class="chip on" data-status="all">All <span>{{ $total }}</span></button>
            @foreach($statusOrder as $statusKey)
                @if(($statusCounts[$statusKey] ?? 0) > 0)
                    <button type="button" class="chip" data-status="{{ $statusKey }}">
                        {{ $rows->firstWhere('status_key', $statusKey)['status_label'] }}
                        <span>{{ $statusCounts[$statusKey] }}</span>
                    </button>
                @endif
            @endforeach
        </div>
    @endif

    @if($rows->isEmpty())
        <div class="empty">No active jobs are currently in production.</div>
    @else
        <div class="sheet-scroll">
            @foreach($rows->groupBy('project_no') as $projectNo => $projectRows)
                @php $projectName = $projectRows->pluck('project_name')->filter()->first(); @endphp
                <section class="project">
                    <div class="project-bar">
                        <strong>Project: {{ $projectNo }}@if($projectName) - {{ $projectName }}@endif</strong>
                        <span class="job-count" data-count="{{ $projectRows->count() }}">{{ $projectRows->count() }} {{ $projectRows->count() === 1 ? 'Job' : 'Jobs' }} In Production</span>
                    </div>
                    <table>
                        <thead>
                        <tr>
                            <th style="width:16%">Order No</th>
                            <th>Order Name</th>
                            <th style="width:16%">Production Date</th>
                            <th style="width:18%">Expected Delivery</th>
                            <th style="width:16%">Job in Production</th>
                        </tr>
                        </thead>
                        <tbody>
                        @foreach($projectRows as $row)
                            <tr data-status="{{ $row['status_key'] }}">
                                <td class="ord">
                                    {{ $row['order_ref'] }}
                                    @if(!empty($row['job_ticket_ref']))
                                        <div class="ticket">Job Ticket {{ $row['job_ticket_ref'] }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="job">
                                        {{ $row['name'] }}
                                        @if($row['on_hold'])<span class="hold">On Hold</span>@endif
                                    </div>
                                    @php
                                        $qtyLine = null;
                                        if ($row['qty'] !== null) {
                                            $qtyLine = 'Qty: ' . number_format($row['qty']);
                                            if (!empty($row['subcategory'])) {
                                                $qtyLine .= ' ' . $row['subcategory'];
                                            }
                                        } elseif (!empty($row['subcategory'])) {
                                            $qtyLine = $row['subcategory'];
                                        }
                                    @endphp
                                    @if($qtyLine)
                                        <div class="qtyline">{{ $qtyLine }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($row['production_date'])
                                        <div class="when">{{ $row['production_date']->format('M d, Y') }}</div>
                                        <div class="when-sub">{{ $row['production_date']->format('l') }}</div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    @if($row['expected_delivery'])
                                        <div class="when">{{ $row['expected_delivery']->format('M d, Y') }}</div>
                                        <div class="when-sub {{ $row['overdue'] ? 'late' : 'ok' }}">
                                            {{ $row['expected_delivery']->format('l') }}
                                            ({{ $row['overdue'] ? 'Overdue' : 'On schedule' }})
                                        </div>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td>
                                    <div class="st st-{{ $row['status_key'] }}">{{ $row['status_label'] }}</div>
                                    @if($row['days_in_production'] !== null)
                                        <div class="when-sub">{{ $row['days_in_production'] }} {{ $row['days_in_production'] === 1 ? 'Business Day' : 'Business Days' }}</div>
                                    @endif
                                    @foreach($row['shipments'] as $ship)
                                        @if($ship['tracking'] !== '')
                                            <div class="track">
                                                {{ $ship['carrier'] ?: 'Tracking' }}:
                                                @if($ship['url'])
                                                    <a href="{{ $ship['url'] }}" target="_blank" rel="noopener">{{ $ship['tracking'] }}</a>
                                                @else
                                                    {{ $ship['tracking'] }}
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </section>
            @endforeach
        </div>
    @endif
    <div class="empty" id="filterEmpty" hidden>No jobs match this status.</div>
</div>
<script>
    (function () {
        var filters = document.getElementById('statusFilters');
        var summary = document.getElementById('summary');
        if (!filters || !summary) return;

        function word(count, one, many) {
            return count === 1 ? one : many;
        }

        function apply(status) {
            var jobs = 0;
            var projects = 0;
            document.querySelectorAll('.project').forEach(function (section) {
                var visible = 0;
                section.querySelectorAll('tr[data-status]').forEach(function (row) {
                    var show = status === 'all' || row.getAttribute('data-status') === status;
                    row.hidden = !show;
                    if (show) visible++;
                });
                section.hidden = visible === 0;
                var label = section.querySelector('.job-count');
                if (label) {
                    label.textContent = visible + ' ' + word(visible, 'Job', 'Jobs') + ' In Production';
                }
                if (visible > 0) {
                    jobs += visible;
                    projects++;
                }
            });
            summary.textContent = 'Showing ' + jobs + ' Active ' + word(jobs, 'Job', 'Jobs')
                + ' Currently In Production across ' + projects + ' ' + word(projects, 'Project', 'Projects');
            var empty = document.getElementById('filterEmpty');
            if (empty) empty.hidden = jobs !== 0;
        }

        filters.addEventListener('click', function (event) {
            var chip = event.target.closest('.chip');
            if (!chip) return;
            filters.querySelectorAll('.chip').forEach(function (button) {
                button.classList.toggle('on', button === chip);
            });
            apply(chip.getAttribute('data-status'));
        });
    })();
</script>
</body>
</html>
