@extends('voyager::master')

@section('css')
    <style>
        .qcr-page { max-width: 1320px; }
        .qcr-page.has-multi { max-width: 1400px; }
        .qcr-hero {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            flex-wrap: wrap;
            padding: 18px 20px;
            margin-bottom: 18px;
            background: #fff;
            border: 1px solid #e6ebf1;
            border-radius: 8px;
        }
        .qcr-meta { margin: 0; color: #5b6775; font-size: 13px; line-height: 1.7; }
        .qcr-meta a { font-weight: 600; }
        .qcr-pills { margin-top: 8px; }
        .qcr-pill {
            display: inline-block;
            margin: 0 6px 0 0;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .02em;
            background: #eef2f6;
            color: #44505c;
        }
        .qcr-pill.is-pending { background: #fff4e5; color: #b76a00; }
        .qcr-pill.is-approved { background: #e6f6ec; color: #1e7e34; }
        .qcr-pill.is-rejected { background: #fdecea; color: #c0392b; }
        .qcr-actions { display: flex; gap: 8px; align-items: center; }
        .qcr-actions .btn { min-width: 140px; padding: 8px 16px; font-weight: 600; }
        .qcr-sticky-actions {
            position: sticky;
            bottom: 0;
            z-index: 30;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            padding: 12px 16px;
            margin-top: 12px;
            background: rgba(255,255,255,.97);
            border-top: 1px solid #e6ebf1;
            box-shadow: 0 -6px 16px rgba(16, 24, 40, .08);
        }
        .qcr-section-title {
            margin: 6px 0 14px;
            font-size: 16px;
            font-weight: 700;
            color: #2c3e50;
        }
        .qcr-card {
            border: 1px solid #e6ebf1;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 20px;
            background: #fff;
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        }
        .qcr-card-head {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            background: #f7f9fc;
            border-bottom: 1px solid #e6ebf1;
        }
        .qcr-project-no {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 86px;
            padding: 4px 10px;
            border-radius: 14px;
            background: #243447;
            color: #fff;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .03em;
            text-transform: uppercase;
        }
        .qcr-unchanged {
            margin: 0;
            padding: 12px 14px;
            background: #f7f9fc;
            border-radius: 6px;
            color: #6b7785;
            font-size: 13px;
        }
        .qcr-card-body { padding: 16px; }
        .qcr-block { margin-bottom: 18px; }
        .qcr-block:last-child { margin-bottom: 0; }
        .qcr-block h5 {
            margin: 0 0 10px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #6b7785;
        }
        .qcr-table { margin: 0; }
        .qcr-table > thead > tr > th {
            background: #f4f6f9;
            border-color: #e6ebf1;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .03em;
            color: #5b6775;
        }
        .qcr-table > tbody > tr > td { vertical-align: middle; }
        .qcr-before { background: #fdf2f2 !important; color: #9b2c2c; }
        .qcr-after { background: #edf8f1 !important; color: #1f7a3f; font-weight: 600; }
        .qcr-sku-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .qcr-page.has-multi .qcr-sku-grid {
            grid-template-columns: 1fr;
        }
        @media (max-width: 991px) {
            .qcr-sku-grid { grid-template-columns: 1fr; }
        }
        .qcr-sku-panel {
            border: 1px solid #e6ebf1;
            border-radius: 8px;
            overflow: hidden;
        }
        .qcr-sku-panel table { margin: 0; }
        .qcr-sku-panel.is-before { border-color: #f3c6c6; }
        .qcr-sku-panel.is-after { border-color: #b7e0c5; }
        .qcr-sku-caption {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 700;
        }
        .qcr-sku-panel.is-before .qcr-sku-caption { background: #fdf2f2; color: #9b2c2c; }
        .qcr-sku-panel.is-after .qcr-sku-caption { background: #edf8f1; color: #1f7a3f; }
        .qcr-count {
            background: #fff;
            border-radius: 10px;
            padding: 1px 8px;
            font-size: 11px;
        }
        .qcr-tags { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 10px; }
        .qcr-tags:last-child { margin-bottom: 0; }
        .qcr-chip {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 16px;
            font-size: 12px;
            font-weight: 600;
            line-height: 1.3;
        }
        .qcr-chip-removed { background: #fde8e8; color: #9b2c2c; }
        .qcr-chip-added { background: #def7e7; color: #1f7a3f; }
        .qcr-chip-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            margin-right: 4px;
            opacity: .8;
        }
    </style>
@stop

@section('page_header')
    <div class="container-fluid">
        <p class="page-title">
            <i class="voyager-params"></i>
            Quote Change Request #{{ $changeRequest->id }}
        </p>
        <a href="{{ !empty($fromPendingApprovals) ? url('admin/pending-approvals') : url('admin/quote-change-requests') }}" class="btn btn-default">
            {{ !empty($fromPendingApprovals) ? 'Back to Pending Approvals' : 'Back to list' }}
        </a>
    </div>
@stop

@section('content')
    @php
        $order = $changeRequest->queryRecord;
        $lines = $changeDiff['lines'] ?? [];
        $changedCount = $changeDiff['changed_count'] ?? 0;
        $projectCount = max(count($lines), (int) ($changeDiff['project_count'] ?? 0));
        $statusClass = 'is-' . strtolower($changeRequest->status);
    @endphp
    <div class="page-content container-fluid qcr-page {{ $projectCount > 1 ? 'has-multi' : '' }}">
        @if(session('message'))
            <div class="alert alert-{{ session('alert-type', 'info') }}">{{ session('message') }}</div>
        @endif

        <div class="qcr-hero">
            <div>
                <p class="qcr-meta">
                    <strong>RFQ</strong>
                    <a href="{{ url('admin/us-customer-order-latests/' . $changeRequest->query_id) }}">
                        {{ $order->order_ref ?? $changeRequest->query_id }}
                    </a>
                    &nbsp;·&nbsp; Submitted by {{ $changeRequest->submittedByUser->name ?? '—' }}
                    on {{ optional($changeRequest->created_at)->format('d M Y H:i') }}
                    @if($changeRequest->approvedByUser)
                        &nbsp;·&nbsp;
                        @if($changeRequest->status === 'rejected')
                            Rejected by {{ $changeRequest->approvedByUser->name }}
                        @else
                            Approved by {{ $changeRequest->approvedByUser->name }}
                        @endif
                        on {{ optional($changeRequest->approved_at)->format('d M Y H:i') }}
                    @endif
                </p>
                <div class="qcr-pills">
                    <span class="qcr-pill {{ $statusClass }}">{{ ucfirst($changeRequest->status) }}</span>
                    <span class="qcr-pill">{{ ucfirst($changeRequest->source_type) }} #{{ $changeRequest->source_id }}</span>
                    <span class="qcr-pill">{{ $projectCount }} project{{ $projectCount == 1 ? '' : 's' }}</span>
                    <span class="qcr-pill">{{ $changedCount }} line{{ $changedCount == 1 ? '' : 's' }} changed</span>
                </div>
            </div>
            @include('voyager::us-customers.quote-change-requests.actions')
        </div>

        @if($changeRequest->reject_reason)
            <div class="alert alert-warning">Reject reason: {{ $changeRequest->reject_reason }}</div>
        @endif

        <h4 class="qcr-section-title">What changed</h4>
        @forelse($lines as $line)
            @php
                $skuChanged = !empty($line['sku_changed']);
                $finishDiff = $line['finishing_diff'] ?? ['added' => [], 'removed' => []];
                $finishChanged = !empty($finishDiff['added']) || !empty($finishDiff['removed']);
                $hasChanges = $line['kind'] !== 'updated' || !empty($line['changes']) || $skuChanged || $finishChanged;
                $projectNo = $line['project_no'] ?? $loop->iteration;
            @endphp
            <div class="qcr-card">
                <div class="qcr-card-head">
                    <span class="qcr-project-no">Project {{ $projectNo }}{{ $projectCount > 1 ? ' / ' . $projectCount : '' }}</span>
                    @if($line['kind'] === 'added')
                        <span class="label label-success">New line</span>
                    @elseif($line['kind'] === 'removed')
                        <span class="label label-danger">Removed line</span>
                    @elseif($hasChanges)
                        <span class="label label-warning">Updated</span>
                    @else
                        <span class="label label-default">No change</span>
                    @endif
                    <strong>{{ $line['job_name'] }}</strong>
                    @if($line['detail_id'])
                        <span class="qcr-pill">Line {{ $line['detail_id'] }}</span>
                    @endif
                </div>
                <div class="qcr-card-body">
                    @if($line['kind'] === 'removed')
                        <p style="margin: 0;">This project line was removed in the request.</p>
                    @elseif(!$hasChanges)
                        <p class="qcr-unchanged">No fields were changed on this project.</p>
                    @else
                        @if(!empty($line['changes']))
                            <div class="qcr-block">
                                <h5>Summary</h5>
                                <table class="table table-bordered qcr-table">
                                    <thead>
                                    <tr>
                                        <th style="width: 22%;">Field</th>
                                        @if($line['kind'] === 'added')
                                            <th>Requested value</th>
                                        @else
                                            <th style="width: 39%;">Before</th>
                                            <th style="width: 39%;">After</th>
                                        @endif
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($line['changes'] as $c)
                                        <tr>
                                            <td>{{ $c['label'] }}</td>
                                            @if($line['kind'] === 'added')
                                                <td class="qcr-after">{{ $c['new'] }}</td>
                                            @else
                                                <td class="qcr-before">{{ $c['old'] }}</td>
                                                <td class="qcr-after">{{ $c['new'] }}</td>
                                            @endif
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if($skuChanged || $line['kind'] === 'added')
                            <div class="qcr-block">
                                <h5>SKUs &amp; quantities</h5>
                                <div class="qcr-sku-grid">
                                    @if($line['kind'] !== 'added')
                                        <div class="qcr-sku-panel is-before">
                                            <div class="qcr-sku-caption">
                                                <span>Before</span>
                                                <span class="qcr-count">{{ count($line['sku_before'] ?? []) }} SKU</span>
                                            </div>
                                            <table class="table table-bordered table-condensed qcr-table">
                                                <thead>
                                                <tr>
                                                    <th style="width:40px;">#</th>
                                                    <th>SKU</th>
                                                    <th>T1</th>
                                                    <th>T2</th>
                                                    <th>T3</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach(($line['sku_before'] ?? []) as $sku)
                                                    <tr class="qcr-before">
                                                        <td>{{ $sku['sku'] }}</td>
                                                        <td>{{ $sku['name'] }}</td>
                                                        <td>{{ $sku['t1'] }}</td>
                                                        <td>{{ $sku['t2'] }}</td>
                                                        <td>{{ $sku['t3'] }}</td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                    <div class="qcr-sku-panel is-after" @if($line['kind'] === 'added') style="grid-column: 1 / -1;" @endif>
                                        <div class="qcr-sku-caption">
                                            <span>{{ $line['kind'] === 'added' ? 'Requested' : 'After' }}</span>
                                            <span class="qcr-count">{{ count($line['sku_after'] ?? []) }} SKU</span>
                                        </div>
                                        <table class="table table-bordered table-condensed qcr-table">
                                            <thead>
                                            <tr>
                                                <th style="width:40px;">#</th>
                                                <th>SKU</th>
                                                <th>T1</th>
                                                <th>T2</th>
                                                <th>T3</th>
                                            </tr>
                                            </thead>
                                            <tbody>
                                            @foreach(($line['sku_after'] ?? []) as $sku)
                                                <tr class="qcr-after">
                                                    <td>{{ $sku['sku'] }}</td>
                                                    <td>{{ $sku['name'] }}</td>
                                                    <td>{{ $sku['t1'] }}</td>
                                                    <td>{{ $sku['t2'] }}</td>
                                                    <td>{{ $sku['t3'] }}</td>
                                                </tr>
                                            @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        @endif

                        @if($finishChanged)
                            <div class="qcr-block">
                                <h5>Finishing</h5>
                                @if(!empty($finishDiff['removed']))
                                    <div class="qcr-tags">
                                        <span class="qcr-chip-label" style="color:#9b2c2c;">Removed</span>
                                        @foreach($finishDiff['removed'] as $f)
                                            <span class="qcr-chip qcr-chip-removed">{{ $f }}</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if(!empty($finishDiff['added']))
                                    <div class="qcr-tags">
                                        <span class="qcr-chip-label" style="color:#1f7a3f;">Added</span>
                                        @foreach($finishDiff['added'] as $f)
                                            <span class="qcr-chip qcr-chip-added">{{ $f }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endif
                    @endif
                </div>
            </div>
        @empty
            <div class="alert alert-info">No field differences were detected between the snapshot and the submitted form.</div>
        @endforelse

        @if($changedCount < 1)
            <div class="alert alert-info">No field differences were detected between the snapshot and the submitted form.</div>
        @endif

        @if($changeRequest->status === 'pending' && $canDecide)
            <div class="qcr-sticky-actions">
                <form action="{{ url('admin/quote-change-requests/' . $changeRequest->id . '/approve') }}" method="post" style="display:inline;margin:0;" onsubmit="return confirm('Apply these changes? Estimate and invoice will be cancelled. Quote will go to Created, changes will apply, then Proceed to Dieline will run.');">
                    @csrf
                    @if(!empty($fromPendingApprovals))
                        <input type="hidden" name="from" value="pending-approvals">
                    @endif
                    <button type="submit" class="btn btn-success">Approve &amp; apply</button>
                </form>
                <button type="button" class="btn btn-warning" data-toggle="modal" data-target="#qcr-reject-modal">Reject</button>
            </div>
        @endif
    </div>
@stop
