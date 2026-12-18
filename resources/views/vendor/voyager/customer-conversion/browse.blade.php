@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <style>
        .cc-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            padding: 4px 0 8px;
        }
        .cc-header-title {
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 26px;
            font-weight: 600;
            color: #1f2937;
        }
        .cc-header-title i { color: #4b5563; }
        .cc-header-stats {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-left: auto;
        }
        .cc-mini-card {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 180px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 10px 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06);
        }
        .cc-mini-card .icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            flex-shrink: 0;
        }
        .cc-mini-card .icon.ready {
            background: #eff6ff;
            color: #2563eb;
        }
        .cc-mini-card .icon.paid {
            background: #ecfdf5;
            color: #059669;
        }
        .cc-mini-card .meta .label {
            display: block;
            font-size: 11px;
            font-weight: 600;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: .03em;
            margin-bottom: 2px;
        }
        .cc-mini-card .meta .value {
            font-size: 20px;
            font-weight: 700;
            color: #111827;
            line-height: 1.1;
        }
        .cc-mini-card .meta .value.money { color: #059669; }
    </style>

    <div class="container-fluid">
        <div class="cc-header-row">
            <p class="page-title cc-header-title">
                <i class="voyager-people"></i>
                Customer Conversion
            </p>
            <div class="cc-header-stats">
                <div class="cc-mini-card">
                    <div class="icon ready"><i class="voyager-people"></i></div>
                    <div class="meta">
                        <span class="label">Customers ready</span>
                        <div class="value">{{ $total }}</div>
                    </div>
                </div>
                <div class="cc-mini-card">
                    <div class="icon paid"><i class="voyager-dollar"></i></div>
                    <div class="meta">
                        <span class="label">Total payments</span>
                        <div class="value money">${{ number_format($sumPayments, 2) }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('content')
    <style>
        .cc-page { max-width: 100%; }
        .cc-toolbar {
            display: flex;
            align-items: center;
            flex-wrap: nowrap;
            gap: 10px;
            margin-bottom: 18px;
            padding: 14px 16px;
            background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%);
            border: 1px solid #e5e7eb;
            border-radius: 12px;
        }
        .cc-toolbar label {
            margin: 0;
            white-space: nowrap;
            font-weight: 600;
            color: #374151;
            font-size: 13px;
        }
        .cc-sample-select {
            width: 210px;
            min-width: 180px;
        }
        .cc-toolbar .form-control {
            width: 180px;
            min-width: 160px;
            border-radius: 8px !important;
            border-color: #d1d5db !important;
            height: 36px;
        }
        .cc-toolbar .btn {
            border-radius: 8px;
            white-space: nowrap;
            height: 36px;
            line-height: 22px;
            padding-top: 6px;
            padding-bottom: 6px;
        }
        .cc-toolbar .btn-primary {
            background: #2563eb;
            border-color: #2563eb;
        }
        .cc-toolbar .btn-export {
            background: #fff;
            border: 1px solid #d1d5db;
            color: #374151;
        }
        .cc-toolbar .btn-export:hover {
            background: #f9fafb;
            border-color: #9ca3af;
            color: #111827;
        }
        .cc-toolbar-spacer { flex: 1; }
        .cc-panel {
            border: 1px solid #e5e7eb !important;
            border-radius: 12px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
            overflow: hidden;
        }
        .cc-panel > .panel-body { padding: 18px; }
        .cc-assign-wrap {
            display: flex;
            gap: 8px;
            align-items: center;
            min-width: 280px;
        }
        .cc-assign-wrap .select2-container { flex: 1; min-width: 180px; }
        .cc-badge {
            display: inline-block;
            border-radius: 999px;
            font-size: 11px;
            padding: 3px 9px;
            font-weight: 600;
        }
        .cc-badge-ecom {
            background: #f3e8ff;
            color: #7e22ce;
        }
        .cc-badge-unverified {
            background: #fef3c7;
            color: #b45309;
        }
        .cc-badge-hold {
            background: #ffedd5;
            color: #c2410c;
        }
        .cc-help {
            font-size: 12px;
            color: #6b7280;
            margin-top: 5px;
        }
        .cc-empty {
            padding: 28px 16px;
            text-align: center;
            color: #6b7280;
            font-size: 14px;
        }
        #customer-conversion-table {
            border-radius: 8px;
            overflow: hidden;
        }
        #customer-conversion-table > thead > tr > th {
            white-space: nowrap;
            background: #f9fafb;
            color: #374151;
            font-size: 12px;
            border-bottom-width: 1px !important;
        }
        #customer-conversion-table > tbody > tr > td {
            vertical-align: middle !important;
        }
        .cc-company-name {
            font-weight: 600;
            color: #111827;
        }
        .cc-contact {
            font-size: 12px;
            color: #6b7280;
            margin-top: 3px;
        }
        .cc-first-pay-date {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 3px;
        }
        .cc-first-pay-amount {
            display: inline-block;
            font-weight: 700;
            font-size: 14px;
            color: #047857;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            border-radius: 999px;
            padding: 2px 10px;
            line-height: 1.4;
        }
        .cc-invoice-price-list {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 4px;
        }
        .cc-invoice-price {
            display: inline-block;
            font-weight: 700;
            font-size: 14px;
            color: #1e3a8a;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 999px;
            padding: 2px 10px;
            line-height: 1.4;
            white-space: nowrap;
        }
        .cc-tabs {
            display: flex;
            gap: 0;
            margin: 0 0 16px;
            border-bottom: 1px solid #e5e7eb;
        }
        .cc-tabs .cc-tab {
            appearance: none;
            background: transparent;
            border: none;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #6b7280;
            cursor: pointer;
        }
        .cc-tabs .cc-tab:hover { color: #111827; }
        .cc-tabs .cc-tab.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
        }
        .cc-tab-pane { display: none; }
        .cc-tab-pane.active { display: block; }
        .cc-badge-bd {
            background: #eff6ff;
            color: #1d4ed8;
        }
        .cc-badge-assignee {
            background: #ecfdf5;
            color: #047857;
        }
        #customer-conversion-previous-table > thead > tr > th {
            white-space: nowrap;
            background: #f9fafb;
            color: #374151;
            font-size: 12px;
            border-bottom-width: 1px !important;
        }
        #customer-conversion-previous-table > tbody > tr > td {
            vertical-align: middle !important;
        }
        @media (max-width: 991px) {
            .cc-toolbar {
                flex-wrap: wrap;
            }
            .cc-toolbar .form-control {
                width: 100%;
                min-width: 0;
            }
            .cc-toolbar-spacer { display: none; }
        }
    </style>

    <div class="page-content browse container-fluid cc-page">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered cc-panel">
                    <div class="panel-body">

                        <div class="cc-tabs" role="tablist">
                            <button type="button" class="cc-tab active" data-cc-tab="ready">Ready to convert</button>
                            <button type="button" class="cc-tab" data-cc-tab="previous">Previous Assignee</button>
                        </div>

                        <div class="cc-tab-pane active" id="cc-tab-ready">
                            <form method="get" action="{{ route('admin.customer-conversion.index') }}" class="cc-toolbar">
                                <label for="from_date">Payment received from</label>
                                <input type="date" id="from_date" name="from_date" class="form-control" value="{{ $fromDate }}">
                                {{-- <label for="include_sample">Invoice type</label> --}}
                                {{-- <select id="include_sample" name="include_sample" class="form-control cc-sample-select">
                                    <option value="0" @if(empty($includeSample)) selected @endif>Without sample invoices</option>
                                    <option value="1" @if(!empty($includeSample)) selected @endif>With sample invoices</option>
                                </select> --}}
                                <button type="submit" class="btn btn-primary">Update List</button>
                                <span class="cc-toolbar-spacer"></span>
                                {{-- <a href="{{ route('admin.customer-conversion.export-csv', ['from_date' => $fromDate, 'include_sample' => !empty($includeSample) ? 1 : 0]) }}"
                                   class="btn btn-export">
                                    <i class="voyager-download"></i> Download Excel / CSV
                                </a> --}}
                            </form>

                            <div class="table-responsive">
                                <table class="table table-striped table-bordered" id="customer-conversion-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Company</th>
                                            <th>Current owner</th>
                                            <th>First invoice paid</th>
                                            <th class="text-right">Invoice price</th>
                                            <th class="text-right">Total paid</th>
                                            <th class="text-right">Payments</th>
                                            <th>Assign sales agent</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($rows as $i => $row)
                                            <tr>
                                                <td class="text-muted">{{ $i + 1 }}</td>
                                                <td>
                                                    <a class="cc-company-name" href="{{ url('admin/us-customers/' . $row['id']) }}" target="_blank" rel="noopener">
                                                        {{ $row['company_name'] }}
                                                    </a>
                                                    @if ($row['phone'] || $row['email'])
                                                        <div class="cc-contact">
                                                            @if($row['phone'])
                                                                <i class="fa fa-phone"></i> {{ $row['phone'] }}
                                                            @endif
                                                            @if($row['phone'] && $row['email']) &nbsp; @endif
                                                            @if($row['email'])
                                                                <i class="fa fa-envelope-o"></i> {{ $row['email'] }}
                                                            @endif
                                                        </div>
                                                    @endif
                                                </td>
                                                <td>
                                                    {{ $row['sale_rep'] }}
                                                    <div style="margin-top: 4px;">
                                                        <span class="cc-badge cc-badge-ecom">Ecommerce</span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="cc-first-pay-date">
                                                        @if ($row['first_payment_date'])
                                                            {{ \Carbon\Carbon::parse($row['first_payment_date'])->format('M j, Y') }}
                                                        @else
                                                            <span class="cc-badge cc-badge-unverified" title="Payment exists but is not verified yet">Unverified</span>
                                                        @endif
                                                    </div>
                                                    @if ($row['first_payment_amount'] !== null)
                                                        <span class="cc-first-pay-amount">${{ number_format($row['first_payment_amount'], 2) }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-right">
                                                    @if (!empty($row['invoices']))
                                                        <div class="cc-invoice-price-list">
                                                            @foreach ($row['invoices'] as $invoice)
                                                                <span class="cc-invoice-price">${{ number_format($invoice['total'], 2) }}</span>
                                                            @endforeach
                                                        </div>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td class="text-right" style="font-weight: 600; color: #059669;">
                                                    ${{ number_format($row['total_payment'], 2) }}
                                                </td>
                                                <td class="text-right">{{ $row['payment_count'] }}</td>
                                                <td>
                                                    @if (!empty($row['can_assign']))
                                                        <form method="POST"
                                                              action="{{ route('admin.customer-conversion.assign', ['customerId' => $row['id']]) }}"
                                                              class="cc-assign-form"
                                                              data-company="{{ $row['company_name'] }}"
                                                              data-current-rep="{{ $row['sale_rep'] }}"
                                                              data-suggested-id="{{ optional($nextAgent)->id }}">
                                                            {{ csrf_field() }}
                                                            <input type="hidden" name="from_date" value="{{ $fromDate }}">
                                                            <input type="hidden" name="include_sample" value="{{ !empty($includeSample) ? 1 : 0 }}">
                                                            <input type="hidden" name="suggested_sale_representative_id"
                                                                   value="{{ optional($nextAgent)->id }}">
                                                            <div class="cc-assign-wrap">
                                                                <select name="sale_representative_id"
                                                                        class="form-control cc-sale-agent-select"
                                                                        required>
                                                                    <option value="">Choose an agent…</option>
                                                                    @foreach($saleAgents as $agent)
                                                                        @if((int) $agent->id !== (int) $row['sale_rep_id'])
                                                                            <option value="{{ $agent->id }}"
                                                                                @if($nextAgent && (int) $nextAgent->id === (int) $agent->id) selected @endif>
                                                                                {{ $agent->name }}
                                                                                @if($nextAgent && (int) $nextAgent->id === (int) $agent->id)
                                                                                    ★
                                                                                @endif
                                                                            </option>
                                                                        @endif
                                                                    @endforeach
                                                                </select>
                                                                <button type="submit" class="btn btn-primary btn-sm">
                                                                    Assign Agent
                                                                </button>
                                                            </div>
                                                            @if(!$nextAgent)
                                                                <div class="cc-help text-danger">No sales agents are available right now.</div>
                                                            @endif
                                                        </form>
                                                    @else
                                                        <span class="cc-badge cc-badge-hold">Full payment required</span>
                                                        <div class="cc-help">{{ $row['assign_hold_message'] }}</div>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="8">
                                                    <div class="cc-empty">
                                                        No customers are ready for conversion right now.<br>
                                                        <span style="font-size: 12px;">
                                                            Looking for ecommerce customers whose first
                                                            {{ !empty($includeSample) ? 'sample' : 'non-sample' }}
                                                            invoice has a payment received on/after
                                                            {{ \Carbon\Carbon::parse($fromDate)->format('M j, Y') }}.
                                                        </span>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="cc-tab-pane" id="cc-tab-previous">
                            <div class="table-responsive">
                                <table class="table table-striped table-bordered" id="customer-conversion-previous-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Company</th>
                                            <th>BD</th>
                                            <th>New assignee</th>
                                            <th>Assigned</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="cc-previous-placeholder">
                                            <td colspan="5">
                                                <div class="cc-empty">
                                                    Click the <strong>Previous Assignee</strong> tab to load converted customers.
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        $(function () {
            var previousLoaded = false;
            var previousLoading = false;
            var previousUrl = @json(route('admin.customer-conversion.previous-assignees'));
            var customerBaseUrl = @json(url('admin/us-customers'));
            var previousDataTable = null;

            if ($.fn.select2) {
                $('.cc-sale-agent-select').select2({
                    width: '100%',
                    placeholder: 'Choose an agent…',
                    allowClear: false
                });
            }

            if ($.fn.DataTable && $('#customer-conversion-table tbody tr').length && !$('#customer-conversion-table td[colspan]').length) {
                $('#customer-conversion-table').DataTable({
                    pageLength: 50,
                    order: [[3, 'desc']],
                    columnDefs: [
                        { orderable: false, targets: [0, 7] }
                    ]
                });
            }

            function escapeHtml(value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function renderPreviousRows(rows) {
                var $tbody = $('#customer-conversion-previous-table tbody');
                $tbody.empty();

                if (!rows || !rows.length) {
                    $tbody.append(
                        '<tr><td colspan="5"><div class="cc-empty">No previous assignments found yet.</div></td></tr>'
                    );
                    return;
                }

                rows.forEach(function (row, index) {
                    var contact = '';
                    if (row.phone || row.email) {
                        contact = '<div class="cc-contact">';
                        if (row.phone) {
                            contact += '<i class="fa fa-phone"></i> ' + escapeHtml(row.phone);
                        }
                        if (row.phone && row.email) {
                            contact += ' &nbsp; ';
                        }
                        if (row.email) {
                            contact += '<i class="fa fa-envelope-o"></i> ' + escapeHtml(row.email);
                        }
                        contact += '</div>';
                    }

                    $tbody.append(
                        '<tr>' +
                            '<td class="text-muted">' + (index + 1) + '</td>' +
                            '<td>' +
                                '<a class="cc-company-name" href="' + customerBaseUrl + '/' + row.id + '" target="_blank" rel="noopener">' +
                                    escapeHtml(row.company_name) +
                                '</a>' +
                                contact +
                            '</td>' +
                            '<td>' +
                                escapeHtml(row.bd_name) +
                                '<div style="margin-top:4px;"><span class="cc-badge cc-badge-bd">BD</span></div>' +
                            '</td>' +
                            '<td>' +
                                escapeHtml(row.assignee_name) +
                                '<div style="margin-top:4px;"><span class="cc-badge cc-badge-assignee">Sales</span></div>' +
                            '</td>' +
                            '<td data-order="' + escapeHtml(row.assigned_at || '') + '">' +
                                escapeHtml(row.assigned_at_display || '—') +
                            '</td>' +
                        '</tr>'
                    );
                });
            }

            function loadPreviousAssignees() {
                if (previousLoaded || previousLoading) {
                    return;
                }

                previousLoading = true;
                var $tbody = $('#customer-conversion-previous-table tbody');
                $tbody.html(
                    '<tr><td colspan="5"><div class="cc-empty">Loading previous assignments…</div></td></tr>'
                );

                $.getJSON(previousUrl)
                    .done(function (response) {
                        previousLoaded = true;
                        if (previousDataTable) {
                            previousDataTable.destroy();
                            previousDataTable = null;
                        }
                        renderPreviousRows(response.rows || []);
                        if ($.fn.DataTable && response.rows && response.rows.length) {
                            previousDataTable = $('#customer-conversion-previous-table').DataTable({
                                pageLength: 50,
                                order: [[4, 'desc']],
                                columnDefs: [
                                    { orderable: false, targets: [0] }
                                ]
                            });
                        }
                    })
                    .fail(function () {
                        $tbody.html(
                            '<tr><td colspan="5"><div class="cc-empty text-danger">Could not load previous assignments. Try again.</div></td></tr>'
                        );
                    })
                    .always(function () {
                        previousLoading = false;
                    });
            }

            $(document).on('click', '.cc-tab', function () {
                var tab = $(this).data('cc-tab');
                $('.cc-tab').removeClass('active');
                $(this).addClass('active');
                $('.cc-tab-pane').removeClass('active');
                $('#cc-tab-' + tab).addClass('active');

                if (tab === 'previous') {
                    loadPreviousAssignees();
                }
            });

            $(document).on('submit', '.cc-assign-form', function (e) {
                var $form = $(this);
                var $select = $form.find('select[name="sale_representative_id"]');
                var agentName = $.trim($select.find('option:selected').text() || '')
                    .replace(/\s*★\s*$/, '')
                    .replace(/\s*★\s*Suggested\s*$/, '')
                    .trim();
                var company = $form.data('company') || 'this customer';
                var currentRep = $form.data('current-rep') || 'the current ecommerce owner';

                if (!$select.val()) {
                    e.preventDefault();
                    alert('Please choose a sales agent before assigning.');
                    return false;
                }

                var ok = confirm(
                    'Assign sales agent for "' + company + '"?\n\n' +
                    '• ' + currentRep + ' will stay as Business Development\n' +
                    '• ' + agentName + ' will become the Sales Representative\n\n' +
                    'Please confirm to continue.'
                );

                if (!ok) {
                    e.preventDefault();
                    return false;
                }

                $form.find('button[type="submit"]').prop('disabled', true).text('Assigning…');
            });
        });
    </script>
@stop

@else
    @include('voyager::unauthorized')
@endcan
