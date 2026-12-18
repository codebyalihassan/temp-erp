@extends('voyager::master')

@section('page_title', 'Change Request #' . $changeRequest->id)

@section('content')
    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <p><a href="{{ route('invoice-changing.browse') }}" class="btn btn-default">&larr; Back to list</a></p>

                        <p><strong>Invoice:</strong> {{ $changeRequest->invoice->inv_ref ?? '#' . $changeRequest->invoice_id }}
                        &nbsp;|&nbsp; <strong>Submitted by:</strong> {{ $changeRequest->submittedByUser->name ?? '—' }} on {{ $changeRequest->created_at->format('d M Y H:i') }}
                        &nbsp;|&nbsp; <strong>Status:</strong> <span class="label label-{{ $changeRequest->status === 'pending' ? 'warning' : ($changeRequest->status === 'approved' ? 'success' : 'danger') }}">{{ ucfirst($changeRequest->status) }}</span></p>
                        <hr>
                        @php $data = $changeRequest->changing_data ?? []; @endphp
                        @foreach($data as $idx => $item)
                            <div class="panel panel-default">
                                <div class="panel-heading detail-title-highlight" style="background:#e8f4fc; border-left:4px solid #2196F3; padding:10px 15px; font-weight:bold; font-size:15px;">
                                    Detail {{ $idx + 1 }}: {{ $item['job_name'] ?? '—' }}
                                    @if(!empty($item['invoice_tier'])) (Tier {{ $item['invoice_tier'] }}) @endif
                                    @if(!empty($item['has_changes'])) <span class="label label-info">Has changes</span> @endif
                                </div>
                                <div class="panel-body">
                                    @if(!empty($item['error']))
                                        <p class="text-danger">{{ $item['error'] }}</p>
                                    @elseif(!empty($item['changes']))
                                        <table class="table table-condensed table-bordered">
                                            <thead><tr><th>Field</th><th>Old</th><th>New</th></tr></thead>
                                            <tbody>
                                                @foreach($item['changes'] as $field => $vals)
                                                    @if($field === 'all_finishing')
                                                        <tr>
                                                            <td>Finishing</td>
                                                            <td>
                                                                @if(!empty($vals['old'])) {{ is_array($vals['old']) ? implode(', ', $vals['old']) : $vals['old'] }} @else — @endif
                                                                @if(!empty($vals['removed'])) <br><small class="text-danger">Removed: {{ is_array($vals['removed']) ? implode(', ', $vals['removed']) : $vals['removed'] }}</small> @endif
                                                            </td>
                                                            <td>
                                                                @if(!empty($vals['new'])) {{ is_array($vals['new']) ? implode(', ', $vals['new']) : $vals['new'] }} @else — @endif
                                                                @if(!empty($vals['added'])) <br><small class="text-success">Added: {{ is_array($vals['added']) ? implode(', ', $vals['added']) : $vals['added'] }}</small> @endif
                                                            </td>
                                                        </tr>
                                                    @elseif($field === 'ups_service')
                                                        @php
                                                            $oldS = isset($vals['old']) ? \App\UpsShipmentService::withoutGlobalScopes()->find($vals['old']) : null;
                                                            $newS = isset($vals['new']) ? \App\UpsShipmentService::withoutGlobalScopes()->find($vals['new']) : null;
                                                        @endphp
                                                        <tr>
                                                            <td>Service</td>
                                                            <td>{{ $oldS->service ?? ($vals['old'] ?? '—') }}</td>
                                                            <td>{{ $newS->service ?? ($vals['new'] ?? '—') }}</td>
                                                        </tr>
                                                    @elseif($field === 'board_id')
                                                        @php
                                                            $oldB = isset($vals['old']) ? \App\Models\UsOrderMaterial::find($vals['old']) : null;
                                                            $newB = isset($vals['new']) ? \App\Models\UsOrderMaterial::find($vals['new']) : null;
                                                        @endphp
                                                        <tr>
                                                            <td>Board/Material</td>
                                                            <td>{{ optional($oldB)->name ?? optional($oldB)->product_name ?? ($vals['old'] ?? '—') }}</td>
                                                            <td>{{ optional($newB)->name ?? optional($newB)->product_name ?? ($vals['new'] ?? '—') }}</td>
                                                        </tr>
                                                    @elseif($field === 'color')
                                                        @php
                                                            $co = $vals['old'] ?? [];
                                                            $cn = $vals['new'] ?? [];
                                                            $oldColorStr = (is_array($co) && count($co) > 0) ? 'Pantone ' . implode(', ', $co) : '—';
                                                            $newColorStr = (is_array($cn) && count($cn) > 0) ? 'Pantone ' . implode(', ', $cn) : '—';
                                                        @endphp
                                                        <tr>
                                                            <td>Pantone color</td>
                                                            <td>{{ $oldColorStr }}</td>
                                                            <td>{{ $newColorStr }}</td>
                                                        </tr>
                                                    @else
                                                        @php
                                                            $o = $vals['old'] ?? null;
                                                            $n = $vals['new'] ?? null;
                                                            $oldDisplay = ($o === null || $o === '' || (is_array($o) && empty($o))) ? '—' : (is_array($o) ? implode(', ', $o) : $o);
                                                            $newDisplay = ($n === null || $n === '' || (is_array($n) && empty($n))) ? '—' : (is_array($n) ? implode(', ', $n) : $n);
                                                            $fieldLabel = ($field === 'sku_qty1' && isset($vals['actual_tier'])) ? 'Qty Tier ' . (int)$vals['actual_tier'] : ($field === 'thickness' ? 'Thickness' : $field);
                                                        @endphp
                                                        <tr>
                                                            <td>{{ $fieldLabel }}</td>
                                                            <td><pre class="mb-0 small">{{ $oldDisplay }}</pre></td>
                                                            <td><pre class="mb-0 small">{{ $newDisplay }}</pre></td>
                                                        </tr>
                                                    @endif
                                                @endforeach
                                            </tbody>
                                        </table>
                                    @else
                                        <p class="text-muted">No changes.</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop
