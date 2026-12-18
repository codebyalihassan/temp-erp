@extends('voyager::master')

@section('page_title', 'Estimation AI Dataset')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title">
            <i class="voyager-data"></i> Estimation AI Dataset
        </h1>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-heading">
                        <h3 class="panel-title">Export training CSVs for Estimation AI</h3>
                    </div>
                    <div class="panel-body">
                        <p style="margin-bottom:18px;color:#64748b;">
                            These exports follow the Estimation AI sample schema. Quote rows come from
                            <code>quote_versions</code>. Quote code =
                            <code>ref_order_id-order_no</code>. Only the first selected tier is exported per version.
                            Quote window: <strong>{{ $counts['date_from'] }}</strong> to <strong>{{ $counts['date_to'] }}</strong>
                            (earlier v1/v2… backfilled when a quote continues inside the window).
                            <br>
                            <code>is_final_version</code> / approval flags follow customer acceptance
                            (<code>quote_versions.approved</code>), not chronological last version.
                            Outcomes include <code>last_unit_price</code> + <code>approved_version_no</code>.
                        </p>

                        <div class="row" style="margin-bottom:20px;">
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin:0;">
                                    <div class="panel-body text-center">
                                        <div style="font-size:28px;font-weight:700;">{{ number_format($counts['quote_versions']) }}</div>
                                        <div>Quote version rows</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin:0;">
                                    <div class="panel-body text-center">
                                        <div style="font-size:28px;font-weight:700;">{{ number_format($counts['quote_codes']) }}</div>
                                        <div>Distinct quote codes</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin:0;">
                                    <div class="panel-body text-center">
                                        <div style="font-size:28px;font-weight:700;">{{ number_format($counts['customers']) }}</div>
                                        <div>Customers</div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin:0;">
                                    <div class="panel-body text-center">
                                        <div style="font-size:28px;font-weight:700;">{{ number_format($counts['sales_reps']) }}</div>
                                        <div>Sales reps</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th>Dataset</th>
                                    <th>Source</th>
                                    <th style="width:180px;">Export</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>customers.csv</strong></td>
                                    <td><code>customers</code> (segment / personality blank)</td>
                                    <td>
                                        <a class="btn btn-primary btn-sm" href="{{ url('admin/estimation-ai-dataset/export/customers') }}">
                                            <i class="voyager-download"></i> Download
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>sales_reps.csv</strong></td>
                                    <td><code>users</code> role <code>sales</code> + <code>active_agents</code>; tenure from <code>created_at</code></td>
                                    <td>
                                        <a class="btn btn-primary btn-sm" href="{{ url('admin/estimation-ai-dataset/export/sales-reps') }}">
                                            <i class="voyager-download"></i> Download
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>quote_versions.csv</strong></td>
                                    <td>
                                        <code>quote_versions</code> + details/latests<br>
                                        <small>category=<code>file_types</code>, type=<code>us_customer_order_img</code>, colors=<code>quote_versions.color</code>, dims×25.4, first selected tier only</small>
                                    </td>
                                    <td>
                                        <a class="btn btn-success btn-sm" href="{{ url('admin/estimation-ai-dataset/export/quote-versions') }}">
                                            <i class="voyager-download"></i> Download
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <td><strong>quote_outcomes.csv</strong></td>
                                    <td>
                                        One row per quote code<br>
                                        <small><code>final_*</code> blank when lost; <code>last_unit_price</code> = chronological latest; <code>approved_version_no</code> when won</small>
                                    </td>
                                    <td>
                                        <a class="btn btn-success btn-sm" href="{{ url('admin/estimation-ai-dataset/export/quote-outcomes') }}">
                                            <i class="voyager-download"></i> Download
                                        </a>
                                    </td>
                                </tr>
                            </tbody>
                        </table>

                        <div style="margin-top:16px;">
                            <button type="button" class="btn btn-success" data-toggle="modal" data-target="#estimationAiExportModal">
                                <i class="voyager-download"></i> Export Report
                            </button>
                            <button type="button" class="btn btn-info" data-toggle="modal" data-target="#estimationAiQuotedExportModal" style="margin-left:8px;">
                                <i class="voyager-download"></i> Export Quoted Orders Report
                            </button>
                            <a class="btn btn-warning" href="{{ url('admin/estimation-ai-dataset/export/all') }}" style="margin-left:8px;">
                                <i class="voyager-download"></i> Export All (ZIP)
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="estimationAiExportModal" tabindex="-1" role="dialog" aria-labelledby="estimationAiExportModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border:1px solid #c9dfc4;">
                <form method="POST" action="{{ url('admin/estimation-ai-dataset/export-report') }}" id="estimationAiExportForm">
                    @csrf
                    <div class="modal-header" style="background:linear-gradient(90deg,#f8f4ea,#eef8f0);">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="estimationAiExportModalLabel" style="color:#1f5c45;font-weight:700;">
                            Export Estimation AI Report
                        </h4>
                    </div>
                    <div class="modal-body">
                        <p style="color:#6b7c6f;font-size:13px;">
                            Uses the latest quote version per line inside the selected dates.
                            Sale price / Estimation AI cost use the first selected tier only
                            (batch recommend API).
                        </p>
                        <div class="form-group">
                            <label for="estimation_ai_date_from">Date From</label>
                            <input type="date" class="form-control" id="estimation_ai_date_from" name="date_from" required>
                        </div>
                        <div class="form-group">
                            <label for="estimation_ai_date_to">Date To</label>
                            <input type="date" class="form-control" id="estimation_ai_date_to" name="date_to" required>
                        </div>
                        <input type="hidden" name="format" id="estimation_ai_format" value="xlsx">
                        <div id="estimationAiExportHint" style="display:none;color:#92400e;font-size:12px;margin-top:6px;"></div>
                    </div>
                    <div class="modal-footer" style="background:#faf7ef;">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-default" id="estimationAiExportCsvBtn" data-format="csv">
                            <i class="voyager-download"></i> Download CSV
                        </button>
                        <button type="submit" class="btn btn-success" id="estimationAiExportSubmit" data-format="xlsx">
                            <i class="voyager-download"></i> Download Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="estimationAiQuotedExportModal" tabindex="-1" role="dialog" aria-labelledby="estimationAiQuotedExportModalLabel">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="border:1px solid #c9dfc4;">
                <form method="POST" action="{{ url('admin/estimation-ai-dataset/export-quoted-orders-report') }}" id="estimationAiQuotedExportForm">
                    @csrf
                    <div class="modal-header" style="background:linear-gradient(90deg,#eef8f0,#f8f4ea);">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="estimationAiQuotedExportModalLabel" style="color:#1f5c45;font-weight:700;">
                            Export Quoted Orders Report
                        </h4>
                    </div>
                    <div class="modal-body">
                        <p style="color:#6b7c6f;font-size:13px;">
                            Includes <code>us_customer_order_latest_details</code> whose parent order
                            <code>quote_date</code> (quoted at) falls in the selected dates.
                            Sale price / Estimation AI cost use the latest quote version’s first selected tier
                            (batch recommend API). Plastic mold (<code>image=166</code>) is excluded.
                        </p>
                        <div class="form-group">
                            <label for="estimation_ai_quoted_date_from">Date From</label>
                            <input type="date" class="form-control" id="estimation_ai_quoted_date_from" name="date_from" required>
                        </div>
                        <div class="form-group">
                            <label for="estimation_ai_quoted_date_to">Date To</label>
                            <input type="date" class="form-control" id="estimation_ai_quoted_date_to" name="date_to" required>
                        </div>
                        <div class="form-group">
                            <label for="estimation_ai_quoted_limit">Limit (optional)</label>
                            <input type="number" class="form-control" id="estimation_ai_quoted_limit" name="limit" min="1" step="1" placeholder="Leave empty for all records">
                            <p class="help-block" style="margin:6px 0 0;font-size:12px;color:#6b7c6f;">
                                Empty = all matching records. Set a number to export only the first N rows in the date range.
                            </p>
                        </div>
                        <input type="hidden" name="format" id="estimation_ai_quoted_format" value="xlsx">
                        <div id="estimationAiQuotedExportHint" style="display:none;color:#92400e;font-size:12px;margin-top:6px;"></div>
                    </div>
                    <div class="modal-footer" style="background:#faf7ef;">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-default" id="estimationAiQuotedExportCsvBtn" data-format="csv">
                            <i class="voyager-download"></i> Download CSV
                        </button>
                        <button type="submit" class="btn btn-info" id="estimationAiQuotedExportSubmit" data-format="xlsx">
                            <i class="voyager-download"></i> Download Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        (function () {
            function wireExportForm(options) {
                const form = document.getElementById(options.formId);
                const fromInput = document.getElementById(options.fromId);
                const toInput = document.getElementById(options.toId);
                const hint = document.getElementById(options.hintId);
                const formatInput = document.getElementById(options.formatId);
                const submitBtns = options.submitIds
                    .map(function (id) { return document.getElementById(id); })
                    .filter(Boolean);
                const modalSelector = options.modalSelector;
                if (!form || !fromInput || !toInput || !submitBtns.length || !formatInput) {
                    return;
                }

                const today = new Date();
                const iso = function (d) {
                    const y = d.getFullYear();
                    const m = String(d.getMonth() + 1).padStart(2, '0');
                    const day = String(d.getDate()).padStart(2, '0');
                    return y + '-' + m + '-' + day;
                };

                const start = new Date(today.getFullYear(), today.getMonth(), 1);
                fromInput.value = iso(start);
                toInput.value = iso(today);

                submitBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        formatInput.value = btn.getAttribute('data-format') || 'xlsx';
                    });
                });

                form.addEventListener('submit', function (e) {
                    if (hint) {
                        hint.style.display = 'none';
                    }
                    if (!fromInput.value || !toInput.value) {
                        e.preventDefault();
                        if (hint) {
                            hint.textContent = 'Please select both dates.';
                            hint.style.display = 'block';
                        }
                        return;
                    }
                    if (fromInput.value > toInput.value) {
                        e.preventDefault();
                        if (hint) {
                            hint.textContent = 'Date From cannot be after Date To.';
                            hint.style.display = 'block';
                        }
                        return;
                    }

                    const originals = submitBtns.map(function (btn) {
                        return { btn: btn, html: btn.innerHTML };
                    });
                    submitBtns.forEach(function (btn) {
                        btn.disabled = true;
                        if ((btn.getAttribute('data-format') || 'xlsx') === formatInput.value) {
                            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Preparing…';
                        }
                    });
                    setTimeout(function () {
                        originals.forEach(function (item) {
                            item.btn.disabled = false;
                            item.btn.innerHTML = item.html;
                        });
                        if (typeof $ !== 'undefined' && modalSelector) {
                            $(modalSelector).modal('hide');
                        }
                    }, 2500);
                });
            }

            wireExportForm({
                formId: 'estimationAiExportForm',
                fromId: 'estimation_ai_date_from',
                toId: 'estimation_ai_date_to',
                hintId: 'estimationAiExportHint',
                formatId: 'estimation_ai_format',
                submitIds: ['estimationAiExportSubmit', 'estimationAiExportCsvBtn'],
                modalSelector: '#estimationAiExportModal',
            });

            wireExportForm({
                formId: 'estimationAiQuotedExportForm',
                fromId: 'estimation_ai_quoted_date_from',
                toId: 'estimation_ai_quoted_date_to',
                hintId: 'estimationAiQuotedExportHint',
                formatId: 'estimation_ai_quoted_format',
                submitIds: ['estimationAiQuotedExportSubmit', 'estimationAiQuotedExportCsvBtn'],
                modalSelector: '#estimationAiQuotedExportModal',
            });
        })();
    </script>
@stop
