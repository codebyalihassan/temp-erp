@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first(); @endphp
@can('browse', $customerset)
    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0;">
                <div class="col-md-8" style="margin-bottom: 0;">
                    <p class="page-title">
                        <i class="voyager-people"></i>
                        Biotech Sync Employee
                    </p>
                </div>
                <div class="col-md-4" style="margin-bottom: 0; text-align: right;">
                    <a href="{{ url('admin/department-users-print') }}"
                       class="btn btn-primary"
                       style="margin-top: 4px;">
                        <i class="voyager-receipt"></i> Print View
                    </a>
                    @if ($message = Session::get('info'))
                        <div class="alert alert-success alert-block" style="opacity: 0.7; margin-top: 8px;">
                            <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×</button>
                            <strong>{{ $message }}</strong>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <style>
            .bse-shell {
                background: linear-gradient(180deg, #f8fafc 0%, #ffffff 42%);
                border: 1px solid #e2e8f0;
                border-radius: 14px;
                padding: 18px;
                box-shadow: 0 10px 30px rgba(15, 23, 42, 0.05);
            }
            .bse-alert {
                display: flex;
                align-items: center;
                gap: 10px;
                margin-bottom: 16px;
                padding: 10px 14px;
                border-radius: 10px;
                background: #fff7ed;
                border: 1px solid #fdba74;
                color: #9a3412;
                font-weight: 600;
                font-size: 13px;
            }
            .bse-summary {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 12px;
                margin-bottom: 16px;
            }
            @media (max-width: 900px) {
                .bse-summary { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            }
            .bse-stat {
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 14px 16px;
            }
            .bse-stat-label {
                display: block;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.05em;
                color: #64748b;
                font-weight: 700;
                margin-bottom: 4px;
            }
            .bse-stat-value {
                font-size: 24px;
                font-weight: 800;
                color: #0f172a;
                line-height: 1;
            }
            .bse-stat-ok { color: #047857; }
            .bse-stat-warn { color: #b45309; }
            .bse-tabs {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                border-bottom: none !important;
                margin-bottom: 14px;
            }
            .bse-tabs > li {
                float: none !important;
                margin: 0 !important;
            }
            .bse-tabs > li > a {
                display: inline-flex !important;
                align-items: center;
                gap: 8px;
                margin: 0 !important;
                padding: 9px 14px !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 999px !important;
                background: #fff !important;
                color: #334155 !important;
                font-weight: 700 !important;
                text-decoration: none !important;
            }
            .bse-tabs > li.active > a,
            .bse-tabs > li > a:hover {
                background: color-mix(in srgb, var(--bse-tone, #0f766e) 12%, #fff) !important;
                border-color: color-mix(in srgb, var(--bse-tone, #0f766e) 35%, #e2e8f0) !important;
                color: var(--bse-tone, #0f766e) !important;
            }
            .bse-tab-count,
            .bse-tab-synced {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 24px;
                height: 22px;
                padding: 0 7px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 800;
            }
            .bse-tab-count {
                background: #e2e8f0;
                color: #334155;
            }
            .bse-tab-synced {
                background: #d1fae5;
                color: #065f46;
            }
            .bse-tab-content {
                background: #fff;
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                overflow: hidden;
            }
            .bse-pane-head {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 16px 18px;
                border-bottom: 1px solid #e2e8f0;
                background: linear-gradient(90deg, color-mix(in srgb, var(--bse-tone, #0f766e) 10%, #fff), #fff);
            }
            .bse-pane-head h3 {
                margin: 0 0 4px;
                font-size: 18px;
                font-weight: 800;
                color: #0f172a;
            }
            .bse-pane-head p {
                margin: 0;
                color: #64748b;
                font-size: 13px;
            }
            .bse-table {
                margin: 0 !important;
            }
            .bse-table > thead > tr > th {
                background: #f8fafc;
                border-bottom: 1px solid #e2e8f0 !important;
                color: #475569;
                font-size: 11px;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                font-weight: 800;
                padding: 12px 14px !important;
            }
            .bse-table > tbody > tr > td {
                padding: 12px 14px !important;
                vertical-align: middle !important;
                border-top: 1px solid #f1f5f9 !important;
            }
            .bse-row-head {
                background: #f8fafc;
            }
            .bse-user-name {
                font-weight: 700;
                color: #0f172a;
            }
            .bse-user-real {
                font-size: 12px;
                color: #0f766e;
                font-weight: 600;
                margin-top: 2px;
            }
            .bse-user-email {
                font-size: 12px;
                color: #64748b;
                margin-top: 2px;
            }
            .bse-tag {
                display: inline-block;
                margin-left: 6px;
                padding: 1px 7px;
                border-radius: 999px;
                border: 1px solid #cbd5e1;
                font-size: 10px;
                font-weight: 800;
                text-transform: uppercase;
                letter-spacing: 0.04em;
                color: #64748b;
                vertical-align: middle;
            }
            .bse-code {
                display: inline-block;
                padding: 3px 8px;
                border-radius: 6px;
                background: #eff6ff;
                color: #1d4ed8;
                font-weight: 700;
                font-size: 12px;
            }
            .bse-emp-linked {
                color: #047857;
                font-weight: 700;
            }
            .bse-muted,
            .bse-empty {
                color: #94a3b8;
                font-style: italic;
            }
            .bse-table .select2-container {
                width: 100% !important;
            }
            .bse-saving {
                opacity: 0.65;
                pointer-events: none;
            }
        </style>

        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="bse-shell">
                        <div class="bse-alert">
                            <i class="voyager-warning"></i>
                            Alert: this screen syncs with the Biotech ERP employee directory.
                        </div>
                        <div id="bse-tabs-root">
                            @include('vendor.voyager.biotech_sync_employee.tabs')
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <meta name="csrf-token" content="{{ csrf_token() }}">
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>
        var bseSaving = false;

        function initBiotechSelect2(scope) {
            var $root = scope ? $(scope) : $(document);
            $root.find('select.changestatus').each(function () {
                var $el = $(this);
                if ($el.hasClass('select2-hidden-accessible')) {
                    try { $el.select2('destroy'); } catch (e) {}
                }
                $el.select2({
                    width: '100%',
                    dropdownParent: $(document.body)
                });
                $el.data('prev-value', $el.val());
            });
        }

        function parseEmployeeOptionText(text) {
            text = $.trim(text || '');
            if (!text || text === 'Please Select' || text === 'Not Confirm') {
                return { code: '', name: '' };
            }
            var parts = text.split('||');
            return {
                code: $.trim(parts[0] || ''),
                name: $.trim(parts.slice(1).join('||') || '')
            };
        }

        function updateRowDisplay($row, empId, optionText) {
            var $codeCell = $row.find('td').eq(2);
            var $nameCell = $row.find('td').eq(3);
            var parsed = parseEmployeeOptionText(optionText);

            if (!empId || empId === '0' || empId === 0) {
                $codeCell.html('<span class="bse-muted">Not linked</span>');
                $nameCell.html('<span class="bse-muted">Waiting for Biotech link…</span>');
            } else {
                $codeCell.html('<span class="bse-code">' + (parsed.code || '—') + '</span>');
                $nameCell.html('<span class="bse-emp-linked">' + (parsed.name || 'Linked') + '</span>');
            }
        }

        function recountSynced() {
            var grandTotal = 0;
            var linkedTotal = 0;

            $('.bse-tabs > li').each(function () {
                var href = $(this).find('a').attr('href');
                if (!href) return;
                var $pane = $(href);
                var total = $pane.find('tbody tr[data-user-id]').length;
                var synced = $pane.find('tbody tr[data-user-id] .bse-emp-linked').length;
                grandTotal += total;
                linkedTotal += synced;
                $(this).find('.bse-tab-count').text(total);
                $(this).find('.bse-tab-synced').text(synced);
                $pane.find('.bse-pane-head p').text(total + ' users · ' + synced + ' linked to Biotech');
            });

            var $stats = $('.bse-summary .bse-stat-value');
            if ($stats.length >= 4) {
                $stats.eq(1).text(grandTotal);
                $stats.eq(2).text(linkedTotal);
                $stats.eq(3).text(Math.max(0, grandTotal - linkedTotal));
            }
        }

        $(document).ready(function () {
            initBiotechSelect2('#bse-tabs-root');

            $(document).on('change', '.changestatus', function () {
                if (bseSaving) {
                    return;
                }

                var $select = $(this);
                var $row = $select.closest('tr');
                var selectedVal = $.trim($select.val() || '');
                var $option = $select.find('option:selected');
                var userId = $select.data('user-id') || $row.data('user-id') || $option.data('id');
                var empId = $option.data('code');
                var csrfToken = $('meta[name="csrf-token"]').attr('content');
                var prevValue = $select.data('prev-value');

                // Placeholder — do nothing
                if (selectedVal === '' || selectedVal === ' ') {
                    return;
                }

                if (!userId) {
                    toastr.error('User ID missing');
                    return;
                }

                // "Not Confirm" unlinks
                if (selectedVal === '0') {
                    empId = 0;
                }

                bseSaving = true;
                $row.addClass('bse-saving');

                $.ajax({
                    url: "{{ url('admin/biotech-sync-employees') }}",
                    type: 'POST',
                    data: {
                        id: userId,
                        emp_id: empId,
                        _token: csrfToken
                    },
                    dataType: 'json',
                    success: function (response) {
                        if (response.message === 'success') {
                            $select.data('prev-value', selectedVal);
                            updateRowDisplay($row, empId, $option.text());
                            recountSynced();
                            toastr.success('Successfully updated');
                        } else if (response.message === 'Duplicate Employee') {
                            toastr.error('Duplicate Employee');
                            bseSaving = true;
                            $select.val(prevValue).trigger('change.select2');
                            setTimeout(function () { bseSaving = false; }, 50);
                        } else {
                            toastr.error(response.message || 'Error');
                            bseSaving = true;
                            $select.val(prevValue).trigger('change.select2');
                            setTimeout(function () { bseSaving = false; }, 50);
                        }
                    },
                    error: function (xhr, status, error) {
                        console.error('AJAX request failed:', status, error);
                        toastr.error('An error occurred while processing your request.');
                        bseSaving = true;
                        $select.val(prevValue).trigger('change.select2');
                        setTimeout(function () { bseSaving = false; }, 50);
                    },
                    complete: function () {
                        $row.removeClass('bse-saving');
                        bseSaving = false;
                    }
                });
            });
        });
    </script>
@stop
