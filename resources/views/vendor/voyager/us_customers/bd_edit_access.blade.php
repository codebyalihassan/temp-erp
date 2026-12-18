@extends('voyager::master')

@section('page_header')
    <p class="page-title"><i class="voyager-lock"></i> BD Edit Access</p>
@stop

@section('content')
    <div class="page-content container-fluid">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form method="GET" action="{{ url('admin/bd-edit-access') }}" class="form-inline" style="margin-bottom: 20px;">
                            <label class="font-weight-bold" style="margin-right: 8px;">Sale Representative:</label>
                            <select name="sale_rep_id" class="form-control select2" style="min-width: 260px; margin-right: 8px;" onchange="this.form.submit()">
                                <option value="">Please Select</option>
                                @foreach($saleReps as $rep)
                                    <option value="{{ $rep->id }}" @if((int)$saleRepId === (int)$rep->id) selected @endif>{{ $rep->name }}</option>
                                @endforeach
                            </select>
                            <noscript><button type="submit" class="btn btn-primary">Load</button></noscript>
                        </form>

                        @if(!$saleRepId)
                            <p class="text-muted">Select a sale representative to see BDs.</p>
                        @elseif($bds->isEmpty())
                            <p class="text-muted">No BD is assigned on this sale rep's customers.</p>
                        @else
                            <div style="margin: 10px 0 18px; padding: 15px; border: 1px solid #ddd; border-radius: 6px; background: #f9f9f9;">
                                <p class="text-muted" style="margin-bottom: 12px;">
                                    Edit access applies to RFQ / Invoice / Work Order / Share &amp; Approve only.
                                    Customer records stay read-only for BD.
                                </p>

                                <form id="bd-edit-grant-form" action="{{ url('admin/bd-edit-access/grant') }}" method="POST"
                                      onsubmit="return confirm('Grant edit access to the selected BD(s) for the chosen time?');">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="sale_rep_id" value="{{ $saleRepId }}">

                                    <div style="margin-bottom: 12px;">
                                        <label class="font-weight-bold" style="margin-right: 12px;">
                                            <input type="checkbox" id="bd-check-all" checked> Select all
                                        </label>
                                    </div>

                                    <table class="table table-bordered table-condensed" style="background:#fff; max-width: 720px;">
                                        <thead>
                                        <tr>
                                            <th style="width: 50px;"></th>
                                            <th>BD</th>
                                            <th>Customers</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach($bds as $bd)
                                            <tr>
                                                <td class="text-center">
                                                    <input type="checkbox" class="bd-check" name="bd_ids[]" value="{{ $bd->bd_id }}" checked>
                                                </td>
                                                <td>{{ $bd->bd_name }} <span class="text-muted">(#{{ $bd->bd_id }})</span></td>
                                                <td>{{ $bd->customer_count }}</td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>

                                    <div class="form-inline" style="margin-top: 10px; margin-bottom: 10px;">
                                        <label class="font-weight-bold" style="margin-right: 8px;">Duration:</label>
                                        <select name="duration_hours" class="form-control" style="margin-right: 8px; max-width: 160px;">
                                            <option value="">Custom expiry</option>
                                            <option value="2">2 hours</option>
                                            <option value="4">4 hours</option>
                                            <option value="8">8 hours</option>
                                            <option value="24" selected>24 hours</option>
                                            <option value="72">3 days</option>
                                            <option value="168">7 days</option>
                                        </select>
                                        <input type="datetime-local" name="expires_at" class="form-control" style="margin-right: 8px;" min="{{ now()->format('Y-m-d\TH:i') }}">
                                        <input type="text" name="note" class="form-control" placeholder="Note (optional)" style="margin-right: 8px; min-width: 180px;">
                                        <button type="submit" class="btn btn-success">Grant edit access</button>
                                    </div>
                                </form>

                                <form id="bd-edit-revoke-form" action="{{ url('admin/bd-edit-access/revoke') }}" method="POST" style="display:inline;"
                                      onsubmit="return confirm('Revoke edit access for the selected BD(s) now?');">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="sale_rep_id" value="{{ $saleRepId }}">
                                    <div id="bd-revoke-ids"></div>
                                    <button type="submit" class="btn btn-warning">Revoke selected</button>
                                </form>
                            </div>

                            <h4>Timeline</h4>
                            @if($timeline->isEmpty())
                                <p class="text-muted">No grants yet for this sale rep.</p>
                            @else
                                <table class="table table-bordered table-condensed" style="background:#fff;">
                                    <thead>
                                    <tr>
                                        <th>Granted</th>
                                        <th>Expires</th>
                                        <th>By</th>
                                        <th>BDs</th>
                                        <th>Customers</th>
                                        <th>Status</th>
                                        <th>Note</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach($timeline as $row)
                                        <tr>
                                            <td>{{ optional($row->granted_at)->format('Y-m-d H:i') }}</td>
                                            <td>{{ optional($row->expires_at)->format('Y-m-d H:i') }}</td>
                                            <td>{{ $row->granted_by_name ?? '—' }}</td>
                                            <td>{{ $row->bd_count }} <small class="text-muted">{{ $row->bd_names }}</small></td>
                                            <td>{{ $row->customer_count }}</td>
                                            <td>{{ ucfirst($row->status) }}</td>
                                            <td>{{ $row->note ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            var checkAll = document.getElementById('bd-check-all');
            var checks = function () { return Array.prototype.slice.call(document.querySelectorAll('.bd-check')); };
            var revokeBox = document.getElementById('bd-revoke-ids');
            var revokeForm = document.getElementById('bd-edit-revoke-form');
            var grantForm = document.getElementById('bd-edit-grant-form');

            function syncRevokeInputs() {
                if (!revokeBox) return;
                revokeBox.innerHTML = '';
                checks().forEach(function (cb) {
                    if (!cb.checked) return;
                    var input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'bd_ids[]';
                    input.value = cb.value;
                    revokeBox.appendChild(input);
                });
            }

            function syncCheckAll() {
                if (!checkAll) return;
                var list = checks();
                checkAll.checked = list.length > 0 && list.every(function (cb) { return cb.checked; });
            }

            if (checkAll) {
                checkAll.addEventListener('change', function () {
                    checks().forEach(function (cb) { cb.checked = checkAll.checked; });
                    syncRevokeInputs();
                });
            }

            checks().forEach(function (cb) {
                cb.addEventListener('change', function () {
                    syncCheckAll();
                    syncRevokeInputs();
                });
            });

            if (grantForm) {
                grantForm.addEventListener('submit', function (e) {
                    if (!checks().some(function (cb) { return cb.checked; })) {
                        e.preventDefault();
                        alert('Select at least one BD.');
                    }
                });
            }

            if (revokeForm) {
                revokeForm.addEventListener('submit', function (e) {
                    syncRevokeInputs();
                    if (!checks().some(function (cb) { return cb.checked; })) {
                        e.preventDefault();
                        alert('Select at least one BD.');
                    }
                });
            }

            syncRevokeInputs();
        })();
    </script>
@stop
