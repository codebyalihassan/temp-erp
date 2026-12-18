@extends('voyager::master')

@section('page_title', 'Invoice Change Requests (Manager)')

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        @if(session('message'))
                            <div class="alert alert-{{ session('alert-type', 'info') }} alert-dismissible">
                                <button type="button" class="close" data-dismiss="alert">&times;</button>
                                {{ session('message') }}
                            </div>
                        @endif

                        <h4 class="panel-title">Pending change requests</h4>
                        <p class="text-muted">Short summary — approve after review.</p>

                        <table class="table table-striped table-bordered">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Invoice</th>
                                    <th>Summary</th>
                                    <th>Submitted by</th>
                                    <th>Date</th>
                                    <th class="text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($requests as $req)
                                    <tr>
                                        <td>{{ $req->id }}</td>
                                        <td>
                                            <strong>{{ $req->invoice->inv_ref ?? 'Invoice #'.$req->invoice_id }}</strong>
                                            @if($req->invoice->customer ?? null)
                                                <br><small>{{ $req->invoice->customer->name ?? '' }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            <span title="{{ $req->summary }}">{{ Str::limit($req->summary, 60) }}</span>
                                            <br>
                                            <a href="#" class="btn btn-xs btn-default" data-toggle="modal" data-target="#modal-{{ $req->id }}">View detail</a>
                                        </td>
                                        <td>{{ $req->submittedByUser->name ?? '—' }}</td>
                                        <td>{{ $req->created_at->format('d M Y H:i') }}</td>
                                        <td class="text-right">
                                            <form action="{{ route('invoice-changing.approve', $req->id) }}" method="post" class="d-inline" onsubmit="return confirm('Apply these changes to the query?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-warning" data-toggle="modal" data-target="#reject-modal-{{ $req->id }}">Reject</button>
                                        </td>
                                    </tr>
                                    {{-- Reject modal --}}
                                    <div class="modal fade" id="reject-modal-{{ $req->id }}" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form action="{{ route('invoice-changing.reject', $req->id) }}" method="post">
                                                    @csrf
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Reject change request #{{ $req->id }}</h5>
                                                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="form-group">
                                                            <label>Reason (optional)</label>
                                                            <textarea name="reject_reason" class="form-control" rows="2" placeholder="Optional reason..."></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn btn-warning">Reject</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- Detail modal --}}
                                    <div class="modal fade" id="modal-{{ $req->id }}" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Change request #{{ $req->id }} — {{ $req->invoice->inv_ref ?? '' }}</h5>
                                                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                                                </div>
                                                <div class="modal-body">
                                                    @php $data = $req->changing_data ?? []; @endphp
                                                    @foreach($data as $idx => $item)
                                                        @if(!empty($item['has_changes']))
                                                            <div class="border rounded p-2 mb-2">
                                                                <div class="detail-title-highlight" style="background:#e8f4fc; border-left:4px solid #2196F3; padding:8px 10px; margin:-2px -2px 8px -2px; border-radius:4px; font-weight:bold;">
                                                                    Detail {{ $idx + 1 }}: {{ $item['job_name'] ?? '—' }} (Tier {{ $item['invoice_tier'] ?? 1 }})
                                                                </div>
                                                                <ul class="mb-0 small">
                                                                    @foreach($item['changes'] ?? [] as $field => $vals)
                                                                        @if($field === 'sku_name') @continue @endif
                                                                        @if($field === 'all_finishing')
                                                                            <li><strong>Finishing:</strong>
                                                                                @if(!empty($vals['added'])) <span class="text-success">added: {{ is_array($vals['added']) ? implode(', ', $vals['added']) : $vals['added'] }}</span>@endif
                                                                                @if(!empty($vals['added']) && !empty($vals['removed'])) <span class="text-muted"> | </span>@endif
                                                                                @if(!empty($vals['removed'])) <span class="text-danger">removed: {{ is_array($vals['removed']) ? implode(', ', $vals['removed']) : $vals['removed'] }}</span>@endif
                                                                            </li>
                                                                        @elseif($field === 'ups_service')
                                                                            @php
                                                                                $oldS = $vals['old'] ? \App\UpsShipmentService::withoutGlobalScopes()->find($vals['old']) : null;
                                                                                $newS = $vals['new'] ? \App\UpsShipmentService::withoutGlobalScopes()->find($vals['new']) : null;
                                                                            @endphp
                                                                            <li><strong>Service:</strong> <span class="text-muted">{{ $oldS->service ?? $vals['old'] ?? '—' }}</span> → <span>{{ $newS->service ?? $vals['new'] ?? '—' }}</span></li>
                                                                        @elseif($field === 'board_id')
                                                                            @php
                                                                                $oldB = $vals['old'] ? \App\Models\UsOrderMaterial::find($vals['old']) : null;
                                                                                $newB = $vals['new'] ? \App\Models\UsOrderMaterial::find($vals['new']) : null;
                                                                            @endphp
                                                                            <li><strong>Board/Material:</strong> <span class="text-muted">{{ optional($oldB)->name ?? optional($oldB)->product_name ?? $vals['old'] ?? '—' }}</span> → <span>{{ optional($newB)->name ?? optional($newB)->product_name ?? $vals['new'] ?? '—' }}</span></li>
                                                                        @elseif($field === 'color')
                                                                            @php
                                                                                $co = $vals['old'] ?? [];
                                                                                $cn = $vals['new'] ?? [];
                                                                                $oldColorStr = (is_array($co) && count($co) > 0) ? 'Pantone ' . implode(', ', $co) : '—';
                                                                                $newColorStr = (is_array($cn) && count($cn) > 0) ? 'Pantone ' . implode(', ', $cn) : '—';
                                                                            @endphp
                                                                            <li><strong>Pantone color:</strong> <span class="text-muted">{{ $oldColorStr }}</span> → <span>{{ $newColorStr }}</span></li>
                                                                        @else
                                                                            @php
                                                                                $o = $vals['old'] ?? null;
                                                                                $n = $vals['new'] ?? null;
                                                                                $oldStr = ($o === null || $o === '' || (is_array($o) && empty($o))) ? '—' : (is_array($o) ? implode(', ', array_map(function($x) { return is_array($x) ? '…' : $x; }, $o)) : (string)$o);
                                                                                $newStr = ($n === null || $n === '' || (is_array($n) && empty($n))) ? '—' : (is_array($n) ? implode(', ', array_map(function($x) { return is_array($x) ? '…' : $x; }, $n)) : (string)$n);
                                                                                $fieldLabel = ($field === 'sku_qty1' && isset($vals['actual_tier'])) ? 'Qty Tier ' . (int)$vals['actual_tier'] : ($field === 'thickness' ? 'Thickness' : $field);
                                                                            @endphp
                                                                            <li><strong>{{ $fieldLabel }}:</strong> <span class="text-muted">{{ $oldStr }}</span> → <span>{{ $newStr }}</span></li>
                                                                        @endif
                                                                    @endforeach
                                                                </ul>
                                                            </div>
                                                        @endif
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No pending change requests.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>

                        <div class="d-flex justify-content-center">
                            {{ $requests->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
