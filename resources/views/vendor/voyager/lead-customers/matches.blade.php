@extends('voyager::master')

@section('css')
    <style>
        .lead-match-wrap .panel-body {
            padding: 20px 22px 28px;
        }
        .lead-match-filters {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 18px;
        }
        .lead-match-filters label {
            margin: 0 4px 0 0;
            font-weight: 600;
        }
        .lead-match-filters .select2-container {
            min-width: 280px;
        }
        .source-stats {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 0 0 18px;
        }
        .source-stat-card {
            min-width: 180px;
            flex: 1 1 180px;
            max-width: 240px;
            border: 1px solid #e2e6ea;
            border-radius: 8px;
            padding: 10px 12px;
            background: #fafbfc;
            text-decoration: none;
            color: inherit;
        }
        .source-stat-card:hover {
            border-color: #22a7f0;
            background: #f3fbff;
        }
        .source-stat-card.is-active {
            border-color: #0b74b8;
            background: #e8f6ff;
        }
        .source-stat-card .src-name {
            font-weight: 700;
            font-size: 13px;
            margin-bottom: 6px;
        }
        .source-stat-card .src-meta {
            font-size: 12px;
            color: #556;
        }
        #lead-match-table {
            width: 100% !important;
            background: #fff;
        }
        #lead-match-table thead th {
            background: #f7f8fa;
            font-weight: 700;
            white-space: nowrap;
            vertical-align: middle;
            border-bottom: 2px solid #dbe0e6 !important;
        }
        #lead-match-table tbody td {
            vertical-align: middle;
            font-size: 13px;
        }
        #lead-match-table .customer-name {
            font-weight: 600;
            color: #22a7f0;
        }
        #lead-match-table .customer-id {
            color: #889;
            font-size: 12px;
            margin-top: 2px;
        }
        .assign-ex-form {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            align-items: center;
            min-width: 220px;
        }
        .assign-ex-form .select2-container {
            min-width: 220px;
            max-width: 260px;
        }
        .count-badge {
            display: inline-block;
            min-width: 34px;
            padding: 4px 10px;
            border-radius: 20px;
            background: #e8f6ff;
            color: #0b74b8;
            font-weight: 700;
            text-align: center;
        }
        .chip-list {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            max-width: 420px;
        }
        .lead-id-row {
            display: block;
            margin: 0 0 6px;
            padding: 5px 8px;
            background: #f4f1ff;
            border-radius: 4px;
            font-size: 12px;
            line-height: 1.35;
        }
        .lead-id-row .lid {
            font-family: Consolas, Monaco, monospace;
            color: #5b4bb7;
            word-break: break-all;
        }
        .lead-id-row .lsrc {
            display: block;
            margin-top: 2px;
            color: #1b4f72;
            font-weight: 700;
            font-family: inherit;
        }
        .lead-id-row .ltags {
            display: block;
            margin-top: 2px;
            color: #1b7a4a;
            font-weight: 600;
            font-family: inherit;
        }
        .lead-id-row .ctags {
            display: block;
            margin-top: 2px;
            color: #8a5a00;
            font-weight: 600;
            font-family: inherit;
        }
        .chip {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 4px;
            background: #eef1f5;
            color: #334;
            font-size: 11px;
            line-height: 1.4;
            word-break: break-all;
        }
        .chip-lead {
            background: #f4f1ff;
            color: #5b4bb7;
            font-family: Consolas, Monaco, monospace;
        }
        .chip-tag {
            background: #e6f7ef;
            color: #1b7a4a;
            text-decoration: none;
        }
        .chip-tag:hover {
            background: #cfeedd;
            color: #14633c;
        }
        .chip-tag.is-active {
            background: #1b7a4a;
            color: #fff;
        }
        .contact-cell div {
            white-space: nowrap;
        }
        .contact-cell .muted {
            color: #889;
        }
        #lead-match-table_wrapper .dataTables_filter input {
            border: 1px solid #d3d8de;
            border-radius: 4px;
            padding: 4px 8px;
        }
    </style>
@stop

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-people"></i>
                    CRM Multi-Match Customers
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Sales customers created from 2025 onward with 1 or more CRM lead matches. Assign an exhibition to hide the row from this report. E-comm sale reps are excluded.
                    <a href="{{ route('admin.lead-customers.exhibitions') }}">Exhibition report</a>
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid lead-match-wrap">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        @if (session('success'))
                            <div class="alert alert-success">{{ session('success') }}</div>
                        @endif
                        @if (session('error'))
                            <div class="alert alert-danger">{{ session('error') }}</div>
                        @endif
                        @if (!empty($autoAssignedCount))
                            <div class="alert alert-info">{{ $autoAssignedCount }} customers auto-assigned because their email or phone matched exhibition details.</div>
                        @endif
                        <div id="assign-ajax-alert" style="display:none;"></div>
                        <form method="get" action="{{ route('admin.lead-customers.matches') }}" class="lead-match-filters">
                            <label for="tag">Tag</label>
                            <select name="tag" id="tag" class="form-control select2">
                                <option value="">All tags</option>
                                @foreach ($tags as $tag)
                                    <option value="{{ $tag }}" @if ($tagFilter === $tag) selected @endif>{{ $tag }}</option>
                                @endforeach
                            </select>
                            <label for="source">Lead source</label>
                            <select name="source" id="source" class="form-control select2">
                                <option value="">All lead sources</option>
                                @foreach ($sources as $source)
                                    <option value="{{ $source }}" @if ($sourceFilter === $source) selected @endif>{{ $source }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-primary">Filter</button>
                            @if ($tagFilter !== '' || $sourceFilter !== '')
                                <a href="{{ route('admin.lead-customers.matches') }}" class="btn btn-default">Clear</a>
                            @endif
                        </form>

                        @if (!empty($sourceStats))
                            <div class="source-stats">
                                @foreach ($sourceStats as $stat)
                                    <a class="source-stat-card {{ $sourceFilter === $stat['source'] ? 'is-active' : '' }}"
                                       href="{{ route('admin.lead-customers.matches', array_filter(['tag' => $tagFilter, 'source' => $stat['source']])) }}">
                                        <div class="src-name">{{ $stat['source'] }}</div>
                                        <div class="src-meta">{{ $stat['customers'] }} customers</div>
                                        <div class="src-meta">Sales ${{ number_format($stat['sales'], 2) }}</div>
                                        <div class="src-meta">Revenue ${{ number_format($stat['revenue'], 2) }}</div>
                                    </a>
                                @endforeach
                            </div>
                        @endif

                        <p class="lead-match-meta">
                            <strong>{{ $customers->count() }}</strong> customers
                            &nbsp;·&nbsp; Total revenue (since 2023): <strong>${{ number_format($grandRevenue, 2) }}</strong>
                            &nbsp;·&nbsp; Total sales: <strong>${{ number_format($grandSales, 2) }}</strong>
                            @if ($tagFilter !== '')
                                &nbsp;·&nbsp; Tag: <strong>{{ $tagFilter }}</strong>
                            @endif
                            @if ($sourceFilter !== '')
                                &nbsp;·&nbsp; Lead source: <strong>{{ $sourceFilter }}</strong>
                            @endif
                        </p>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover" id="lead-match-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Customer</th>
                                        <th>Created at</th>
                                        <th>Company</th>
                                        <th>Sales Person</th>
                                        <th>Email</th>
                                        <th>Phone</th>
                                        <th class="text-center">Matches</th>
                                        <th class="text-right">Total Revenue</th>
                                        <th class="text-right">Total Sales</th>
                                        <th>Lead IDs / Source</th>
                                        <th>Tags</th>
                                        <th>Assign exhibition</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($customers as $index => $customer)
                                        @php
                                            $leadIds = json_decode($customer->crm_match_lead_ids, true) ?: [];
                                            $matchTags = json_decode($customer->crm_match_tags, true) ?: [];
                                            $contact = $customer->contact_first;
                                            $email = $customer->email ?: optional($contact)->email;
                                            $phone = $customer->phone_no ?: optional($contact)->phone_no ?: optional($contact)->phone;
                                        @endphp
                                        <tr>
                                            <td>{{ $index + 1 }}</td>
                                            <td>
                                                <a class="customer-name" href="{{ url('admin/us-customers/' . $customer->id) }}" target="_blank" rel="noopener">
                                                    {{ $customer->name ?: 'N/A' }}
                                                </a>
                                                <div class="customer-id">ID {{ $customer->id }}</div>
                                            </td>
                                            <td data-order="{{ optional($customer->created_at)->timestamp ?: 0 }}">
                                                {{ optional($customer->created_at)->format('Y-m-d H:i') ?: '-' }}
                                            </td>
                                            <td>{{ $customer->company_name ?: '-' }}</td>
                                            <td>{{ optional($customer->representative_name)->name ?: '-' }}</td>
                                            <td class="contact-cell">{{ $email ?: '-' }}</td>
                                            <td class="contact-cell">{{ $phone ?: '-' }}</td>
                                            <td class="text-center" data-order="{{ (int) $customer->crm_match_count }}">
                                                <span class="count-badge">{{ $customer->crm_match_count }}</span>
                                            </td>
                                            <td class="text-right" data-order="{{ (float) $customer->total_revenue }}">
                                                <strong>${{ number_format($customer->total_revenue, 2) }}</strong>
                                            </td>
                                            <td class="text-right" data-order="{{ (float) $customer->total_sales }}">
                                                ${{ number_format($customer->total_sales, 2) }}
                                            </td>
                                            <td>
                                                @if (count($leadIds))
                                                    @foreach ($leadIds as $lead)
                                                        @php
                                                            $isLeadRow = is_array($lead);
                                                            $leadId = $isLeadRow ? ($lead['id'] ?? '') : $lead;
                                                            $leadSource = $isLeadRow ? trim((string) ($lead['source'] ?? '')) : '';
                                                        @endphp
                                                        <div class="lead-id-row">
                                                            <span class="lid">{{ $leadId }}</span>
                                                            <span class="lsrc">Source: {{ $leadSource !== '' ? $leadSource : '-' }}</span>
                                                            @php
                                                                $leadTags = $isLeadRow ? (array) ($lead['tags'] ?? []) : [];
                                                                $customerTags = $isLeadRow ? (array) ($lead['customer_tags'] ?? []) : [];
                                                            @endphp
                                                            <span class="ltags">
                                                                Lead tags:
                                                                @if (count($leadTags))
                                                                    {{ implode(', ', $leadTags) }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </span>
                                                            <span class="ctags">
                                                                Customer tags:
                                                                @if (count($customerTags))
                                                                    {{ implode(', ', $customerTags) }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                @if (count($matchTags))
                                                    <div class="chip-list">
                                                        @foreach ($matchTags as $matchTag)
                                                            <a class="chip chip-tag {{ $tagFilter === $matchTag ? 'is-active' : '' }}"
                                                               href="{{ route('admin.lead-customers.matches', ['tag' => $matchTag]) }}">
                                                                {{ $matchTag }}
                                                            </a>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    -
                                                @endif
                                            </td>
                                            <td>
                                                <form method="post" action="{{ route('admin.lead-customers.assign-exhibition') }}" class="assign-ex-form">
                                                    @csrf
                                                    <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                                                    <input type="hidden" name="tag" value="{{ $tagFilter }}">
                                                    <input type="hidden" name="source" value="{{ $sourceFilter }}">
                                                    <select name="exhibition_id" class="form-control exhibition-select" required>
                                                        <option value="">Select exhibition</option>
                                                        @foreach ($exhibitions as $exhibition)
                                                            <option value="{{ $exhibition->id }}">{{ $exhibition->name }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-primary">Assign</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    @parent
    <script>
        $(function () {
            function showAssignAlert(type, message) {
                $('#assign-ajax-alert')
                    .attr('class', 'alert alert-' + type)
                    .text(message)
                    .show();
            }

            $(document).on('submit', '.assign-ex-form', function (e) {
                e.preventDefault();
                var $form = $(this);
                var $btn = $form.find('button[type="submit"]');
                if (!$form.find('[name="exhibition_id"]').val()) {
                    showAssignAlert('danger', 'Select an exhibition.');
                    return;
                }
                $btn.prop('disabled', true).text('Saving...');
                $.ajax({
                    url: $form.attr('action'),
                    type: 'POST',
                    data: $form.serialize(),
                    dataType: 'json',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                }).done(function (res) {
                    var $row = $form.closest('tr');
                    if ($.fn.DataTable && $.fn.DataTable.isDataTable('#lead-match-table')) {
                        $('#lead-match-table').DataTable().row($row).remove().draw(false);
                    } else {
                        $row.remove();
                    }
                    showAssignAlert('success', res.message || 'Assigned.');
                }).fail(function (xhr) {
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Assign failed.';
                    showAssignAlert('danger', msg);
                    $btn.prop('disabled', false).text('Assign');
                });
            });

            function initExhibitionSelect2() {
                if (!$.fn.select2) {
                    return;
                }
                $('.exhibition-select').each(function () {
                    var $el = $(this);
                    if ($el.hasClass('select2-hidden-accessible')) {
                        $el.select2('destroy');
                    }
                    $el.select2({
                        width: '220px',
                        placeholder: 'Select exhibition',
                        allowClear: true,
                        dropdownParent: $('body')
                    });
                });
            }

            if ($.fn.select2) {
                $('#tag').select2({ width: '280px', placeholder: 'All tags', allowClear: true });
                $('#source').select2({ width: '280px', placeholder: 'All lead sources', allowClear: true });
            }

            if ($.fn.DataTable && $('#lead-match-table tbody tr').length) {
                $('#lead-match-table').DataTable({
                    order: [[8, 'desc']],
                    pageLength: 25,
                    lengthMenu: [10, 25, 50, 100],
                    searching: true,
                    scrollX: true,
                    autoWidth: false,
                    columnDefs: [
                        { orderable: false, targets: -1 }
                    ],
                    language: {
                        emptyTable: 'No matched sales customers found.'
                    },
                    drawCallback: function () {
                        initExhibitionSelect2();
                    }
                });
            } else {
                initExhibitionSelect2();
            }
        });
    </script>
@stop
