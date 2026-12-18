@extends('voyager::master')

@section('page_title', 'Follow-up Quotes')

@section('page_header')
    <div class="container-fluid">
        <h1 class="page-title"><i class="voyager-helm"></i> Follow-up Quotes</h1>
    </div>
@stop

@section('css')
    <style>
        .fq-page { background: linear-gradient(180deg, #f4f7fb 0%, #eef2f7 100%); min-height: calc(100vh - 70px); }
        .fq-page .panel-bordered { border: 0; box-shadow: none; background: transparent; }
        .fq-page .panel-body { padding: 0; }
        .fq-card {
            background: #fff;
            border-radius: 18px;
            padding: 20px 22px;
            margin-bottom: 16px;
            box-shadow: 0 10px 40px rgba(15, 23, 42, .06);
            border: 1px solid rgba(226, 232, 240, .9);
        }
        .fq-hint { color: #64748b; font-size: 13px; margin: 0 0 14px; }
        .fq-month-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .fq-year-wrap { max-width: 90px; }
        .fq-year-wrap select {
            height: 42px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            font-weight: 700;
            color: #0f172a;
            width: 100%;
        }
        .fq-month-selector {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .fq-month-btn {
            padding: 0.55rem 0;
            width: 48px;
            text-align: center;
            border-radius: 10px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid transparent;
            color: #475569;
            background: #e2eef8;
        }
        .fq-month-btn:hover { background: #edf2f7; }
        .fq-month-btn.active {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
            color: #fff;
            box-shadow: 0 6px 14px rgba(37, 99, 235, .28);
        }
        .fq-month-btn.fq-other-btn { width: auto; padding: 0.55rem 14px; }
        .fq-date-field { display: none; margin-top: 14px; max-width: 280px; }
        .fq-date-field.is-open { display: block; }
        .fq-date-field label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #64748b;
            margin: 0 0 8px;
        }
        .fq-date-field select {
            display: block;
            width: 100%;
            height: 44px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background: #f8fafc;
            padding: 0 12px;
            font-weight: 600;
        }
        .fq-custom-dates { display: none; gap: 12px; width: 100%; margin-top: 12px; }
        .fq-custom-dates.is-open { display: flex; flex-wrap: wrap; }
        .fq-custom-dates .fq-field { max-width: 220px; }
        .fq-custom-dates label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: .08em;
            text-transform: uppercase;
            color: #64748b;
            margin: 0 0 8px;
        }
        .fq-custom-dates input {
            height: 44px;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 0 14px;
            background: #f8fafc;
            width: 100%;
        }
        .fq-table-card { position: relative; min-height: 180px; }
        .fq-loader {
            display: none;
            position: absolute;
            inset: 0;
            z-index: 8;
            background: rgba(255, 255, 255, .78);
            border-radius: 18px;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 10px;
        }
        .fq-table-card.is-loading .fq-loader { display: flex; }
        .fq-spinner {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            border: 3px solid #dbeafe;
            border-top-color: #2563eb;
            animation: fq-spin .7s linear infinite;
        }
        .fq-loader span { font-weight: 700; color: #334155; font-size: 13px; }
        @keyframes fq-spin { to { transform: rotate(360deg); } }
        .fq-sales {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .fq-sales .profile-name-icon {
            width: 32px;
            height: 32px;
            min-width: 32px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
        }
        .fq-total { font-weight: 800; color: #0f172a; white-space: nowrap; }
        #fq-table { width: 100% !important; }
        #fq-table thead th {
            background: #f8fafc;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .04em;
            color: #64748b;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        #fq-table tbody td { vertical-align: middle; padding: 12px 10px; }
        .fq-ref { font-weight: 700; color: #2563eb; }
        .fq-days {
            display: inline-flex;
            min-width: 42px;
            justify-content: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-weight: 800;
            background: #fff7ed;
            color: #c2410c;
        }
        .fq-days.is-old { background: #fef2f2; color: #be123c; }
        .fq-open {
            display: inline-flex;
            align-items: center;
            height: 32px;
            padding: 0 12px;
            border-radius: 10px;
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 700;
            text-decoration: none;
        }
        .fq-open:hover { background: #dbeafe; text-decoration: none; color: #1e40af; }
        .dataTables_wrapper .dataTables_filter input,
        .dataTables_wrapper .dataTables_length select {
            height: 36px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            padding: 0 10px;
        }
        .fq-page .select2-container { width: 100% !important; }
        .fq-page .select2-container .select2-selection--single {
            height: 44px !important;
            border: 1px solid #e2e8f0 !important;
            border-radius: 12px !important;
            background: #f8fafc !important;
        }
        .fq-page .select2-container .select2-selection--single .select2-selection__rendered {
            line-height: 42px !important;
            padding-left: 14px !important;
            color: #0f172a !important;
            font-weight: 600;
        }
        .fq-page .select2-container .select2-selection--single .select2-selection__arrow {
            height: 42px !important;
            right: 8px;
        }
    </style>
@stop

@section('content')
    <div class="page-content container-fluid fq-page">
        <div class="panel panel-bordered">
            <div class="panel-body">
                <div class="fq-card">
                    <p class="fq-hint">Quoted jobs still waiting for an invoice. Dates apply to <strong>quote created</strong>.</p>
                    <div class="fq-month-row">
                        <div class="fq-year-wrap">
                            <select id="fq-year">
                                @php $currentYear = date('Y'); @endphp
                                @foreach (range($currentYear, 2019, -1) as $year)
                                    <option value="{{ $year }}" @if ($year == $currentYear) selected @endif>{{ $year }}</option>
                                @endforeach
                            </select>
                        </div>
                        @php $selectedMonth = (int) date('n'); @endphp
                        @php $months = ['','Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; @endphp
                        <div class="fq-month-selector" id="fq-month-selector">
                            @foreach ($months as $key => $val)
                                @if ($key != 0)
                                    <button type="button" data-value="{{ $key }}"
                                        class="fq-month-btn @if ($selectedMonth == $key) active @endif">{{ $val }}</button>
                                @endif
                            @endforeach
                            <button type="button" class="fq-month-btn fq-other-btn" id="fq-other-dates">Other</button>
                        </div>
                    </div>
                    <div class="fq-date-field" id="fq-date-field">
                        <label>Dates</label>
                        <select id="fq-filter-date" class="form-control">
                            @foreach(array_keys(dateFilters()) as $filter)
                                @if(in_array($filter, ['last_5_days', 'last_10_days', 'last_15_days'], true))
                                    @continue
                                @endif
                                <option value="{{ $filter }}" @if($filter === 'this_month') selected @endif>
                                    {{ ucwords(str_replace('_', ' ', $filter)) }}
                                </option>
                            @endforeach
                            <option value="custom">Pick my own dates</option>
                        </select>
                    </div>
                    <div class="fq-custom-dates" id="fq-custom-dates">
                        <div class="fq-field">
                            <label>Start date</label>
                            <input type="date" id="fq-from-date">
                        </div>
                        <div class="fq-field">
                            <label>End date</label>
                            <input type="date" id="fq-to-date">
                        </div>
                    </div>
                </div>
                <div class="fq-card fq-table-card">
                    <div class="fq-loader"><div class="fq-spinner"></div><span>Loading quotes…</span></div>
                    <div class="fq-table-wrap">
                        <table id="fq-table" class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Quote</th>
                                    <th>Customer</th>
                                    <th>Sales</th>
                                    <th>Total</th>
                                    <th>Quote created</th>
                                    <th>Days waiting</th>
                                    <th>Quoted by</th>
                                    <th></th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    <script>
        var dataUrl = @json(url('admin/follow-up-quotes/get/data'));
        var table = null;

        function isOtherDates() {
            return $('#fq-other-dates').hasClass('active');
        }
        function filters() {
            var payload = {};
            if (isOtherDates()) {
                payload.date_mode = 'other';
                payload.date_filter = $('#fq-filter-date').val() || 'this_month';
                payload.from_date = $('#fq-from-date').val();
                payload.to_date = $('#fq-to-date').val();
            } else {
                payload.date_mode = 'month';
                payload.year = $('#fq-year').val();
                var monthBtn = $('#fq-month-selector .fq-month-btn.active').not('#fq-other-dates');
                if (monthBtn.length) {
                    payload.month = monthBtn.data('value');
                }
            }
            return payload;
        }
        function toggleCustomDates() {
            $('#fq-custom-dates').toggleClass('is-open', isOtherDates() && $('#fq-filter-date').val() === 'custom');
        }
        function toggleOtherDates(useOther) {
            $('#fq-other-dates').toggleClass('active', useOther);
            if (useOther) {
                $('#fq-month-selector .fq-month-btn').not('#fq-other-dates').removeClass('active');
            }
            $('#fq-date-field').toggleClass('is-open', useOther);
            toggleCustomDates();
        }
        function reloadQuotes() {
            if (!table) {
                return;
            }
            table.order([[4, 'desc']]).ajax.reload();
        }

        $(function () {
            if ($.fn.select2) {
                $('#fq-filter-date').select2({ width: '100%', dropdownParent: $(document.body) });
            }

            table = $('#fq-table').DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                order: [[4, 'desc']],
                autoWidth: false,
                columns: [
                    { data: 'ref', render: function (d, t, row) {
                        return '<a class="fq-ref" href="' + row.url + '" target="_blank" rel="noopener">' + (d || row.id) + '</a>';
                    }},
                    { data: 'customer', defaultContent: '—' },
                    { data: 'sales', orderable: false, render: function (d, t, row) {
                        if (!d && !row.sales_initials) {
                            return '—';
                        }
                        var initials = row.sales_initials || '';
                        var color = row.sales_color || '#64748b';
                        var title = row.sales_full || d || '';
                        return '<span class="fq-sales"><span class="profile-name-icon" title="' + title + '" style="background-color:' + color + ';">' + initials + '</span><span>' + (d || title) + '</span></span>';
                    }},
                    { data: 'quote_total_display', name: 'quote_total', orderable: false, render: function (d) {
                        return '<span class="fq-total">$' + (d || '0.00') + '</span>';
                    }},
                    { data: 'quote_date_display', name: 'quote_date', defaultContent: '—' },
                    { data: 'days', orderable: false, render: function (d) {
                        var cls = Number(d) >= 10 ? ' is-old' : '';
                        return '<span class="fq-days' + cls + '">' + (d || 0) + '</span>';
                    }},
                    { data: 'quoted_by', defaultContent: '—' },
                    { data: 'url', orderable: false, searchable: false, render: function (d) {
                        return '<a class="fq-open" href="' + d + '" target="_blank" rel="noopener">Open</a>';
                    }}
                ],
                language: {
                    processing: 'Loading quotes…',
                    search: 'Search:',
                    lengthMenu: 'Show _MENU_',
                    info: 'Showing _START_ to _END_ of _TOTAL_ quotes',
                    infoEmpty: 'No quotes',
                    zeroRecords: 'No follow-up quotes for this filter',
                    paginate: { previous: 'Previous', next: 'Next' }
                },
                ajax: {
                    url: dataUrl,
                    data: function (d) {
                        $.extend(d, filters());
                    }
                }
            });

            $('#fq-table')
                .on('preXhr.dt', function () {
                    $('.fq-table-card').addClass('is-loading');
                })
                .on('xhr.dt error.dt', function () {
                    $('.fq-table-card').removeClass('is-loading');
                });

            $('#fq-year').on('change', function () {
                $('#fq-month-selector .fq-month-btn').removeClass('active');
                toggleOtherDates(false);
                reloadQuotes();
            });
            $('#fq-month-selector').on('click', '.fq-month-btn', function () {
                if ($(this).is('#fq-other-dates')) {
                    toggleOtherDates(true);
                    reloadQuotes();
                    return;
                }
                $('#fq-month-selector .fq-month-btn').removeClass('active');
                $(this).addClass('active');
                toggleOtherDates(false);
                reloadQuotes();
            });
            $('#fq-filter-date').on('change', function () {
                toggleCustomDates();
                reloadQuotes();
            });
            $('#fq-from-date, #fq-to-date').on('change', reloadQuotes);

            toggleOtherDates(false);
            toggleCustomDates();
        });
    </script>
@stop
