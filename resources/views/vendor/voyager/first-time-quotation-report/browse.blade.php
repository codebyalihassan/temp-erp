@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-file-text"></i>
                    First-Time Quotations Report — E-comm Only
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    Only e-comm sale reps from <code>user_ecom_role_periods</code> history.
                    Customer must also be <strong>created in the same month</strong>.
                    Invoices (paid / production) count only when <strong>invoice date or created_at</strong> is in the selected month.
                    (<a href="{{ route('admin.ecom-role-conversion.index') }}">manage conversions</a>).
                    First-time quotations per customer — grouped by sale rep or customer. Quote number opens Calculate Price.
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <form method="get" action="{{ route('admin.first-time-quotation-report.index') }}" class="form-inline" style="margin-bottom: 16px;">
                            <label class="mr-2">Month</label>
                            <select name="month" class="form-control mr-3" style="min-width: 140px;">
                                @foreach ([1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'] as $num => $label)
                                    <option value="{{ $num }}" @if ((int) $month === $num) selected @endif>{{ $label }}</option>
                                @endforeach
                            </select>

                            <label class="mr-2">Year</label>
                            <select name="year" class="form-control mr-3" style="min-width: 100px;">
                                @for ($y = (int) date('Y'); $y >= 2020; $y--)
                                    <option value="{{ $y }}" @if ((int) $year === $y) selected @endif>{{ $y }}</option>
                                @endfor
                            </select>

                            <label class="mr-2">Group By</label>
                            <select name="group_by" class="form-control mr-3" style="min-width: 140px;">
                                <option value="sale_rep" @if ($groupBy === 'sale_rep') selected @endif>Sale Rep</option>
                                <option value="customer" @if ($groupBy === 'customer') selected @endif>Customer</option>
                            </select>

                            <label class="mr-2" style="font-weight:normal;">
                                <input type="checkbox" name="ai_price" value="1" @if (!empty($includeAi)) checked @endif>
                                Include AI prices
                            </label>

                            <button type="submit" class="btn btn-primary mr-2">Apply</button>
                            <button type="button" class="btn btn-success" id="exportFirstTimeQuotesCsv">
                                <i class="voyager-download"></i> Export CSV (with amounts)
                            </button>
                        </form>

                        @if (empty($includeAi))
                            <p class="text-muted" style="margin-top:-8px; margin-bottom:12px; font-size:12px;">
                                Fast mode — AI prices skipped. Add <code>ai_price=1</code> or tick <strong>Include AI prices</strong> for China / Sale AI.
                            </p>
                        @endif

                        <div class="row" style="margin-bottom: 12px;">
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #2c7be5;">{{ number_format($report['total_quotations']) }}</h2>
                                        <small class="text-muted">E-comm Quotes — new customers ({{ $report['period_label'] }})</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #276749;">${{ number_format($report['total_amount'], 2) }}</h2>
                                        <small class="text-muted">Total Quotation Amount</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #c05621;">${{ number_format($report['aov'], 2) }}</h2>
                                        <small class="text-muted">Average Order Value (AOV)</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row" style="margin-bottom: 20px;">
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #2b6cb0;">
                                            {{ number_format($report['converted_count']) }}
                                            <small style="font-size:14px; color:#718096;">/ {{ number_format($report['total_quotations']) }}</small>
                                        </h2>
                                        <small class="text-muted">Converted ({{ number_format($report['conversion_rate'], 2) }}%)</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #276749;">{{ number_format($report['paid_invoice_count']) }}</h2>
                                        <small class="text-muted">Paid Invoices — ${{ number_format($report['paid_invoice_value'], 2) }}</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #6b46c1;">{{ number_format($report['production_count']) }}</h2>
                                        <small class="text-muted">Production Orders — ${{ number_format($report['production_value'], 2) }}</small>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="panel panel-default" style="margin-bottom: 0;">
                                    <div class="panel-body text-center">
                                        <h2 style="margin: 0; color: #c05621;">
                                            ${{ number_format(($report['paid_invoice_value'] ?? 0) + ($report['production_value'] ?? 0), 2) }}
                                        </h2>
                                        <small class="text-muted">Paid + Production Value</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <p class="text-muted" style="margin-bottom: 12px; font-size: 12px;">
                            <strong>E-comm only</strong> — all quotes in period where customer was also created in <strong>{{ $report['period_label'] }}</strong>.
                            Paid / production use invoices dated or created in <strong>{{ $report['period_label'] }}</strong> only.
                            Grouped by <strong>{{ $report['group_by_label'] }}</strong>.
                        </p>

                        @if (count($report['groups']))
                            @foreach ($report['groups'] as $group)
                                <div class="panel panel-default" style="margin-bottom: 18px;">
                                    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                                        <strong>
                                            @if ($groupBy === 'sale_rep')
                                                <i class="voyager-person"></i> Sale Rep:
                                            @else
                                                <i class="voyager-company"></i> Customer:
                                            @endif
                                            {{ $group['label'] }}
                                        </strong>
                                        <span class="text-muted">
                                            {{ number_format($group['count']) }} quotes
                                            &nbsp;|&nbsp;
                                            Converted {{ number_format($group['converted_count']) }}
                                            &nbsp;|&nbsp;
                                            Paid {{ number_format($group['paid_invoice_count']) }} (${{ number_format($group['paid_invoice_value'], 2) }})
                                            &nbsp;|&nbsp;
                                            Prod {{ number_format($group['production_count']) }} (${{ number_format($group['production_value'], 2) }})
                                        </span>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-striped table-bordered first-time-quote-group-table" style="margin-bottom: 0;">
                                            <thead>
                                                <tr>
                                                    <th>#</th>
                                                    <th>Quote Number</th>
                                                    <th>Customer</th>
                                                    <th>Customer Created</th>
                                                    <th>Agent</th>
                                                    <th>Quote Date</th>
                                                    <th class="text-right">Quote $</th>
                                                    <th>Converted</th>
                                                    <th class="text-right">Paid Inv</th>
                                                    <th class="text-right">Paid $</th>
                                                    <th class="text-right">Prod #</th>
                                                    <th class="text-right">Prod $</th>
                                                    <th>Calculate Price</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($group['rows'] as $index => $row)
                                                    @php $detailId = 'ftq-detail-' . $row['quote_id'] . '-' . $index; @endphp
                                                    <tr>
                                                        <td>{{ $index + 1 }}</td>
                                                        <td>
                                                            <button type="button"
                                                                    class="btn btn-xs btn-default ftq-toggle-detail"
                                                                    data-target="#{{ $detailId }}"
                                                                    aria-expanded="false"
                                                                    title="Show / hide project details"
                                                                    style="margin-right:4px;">
                                                                <i class="voyager-plus"></i>
                                                            </button>
                                                            <a href="{{ $row['calculate_price_url'] }}"
                                                               target="_blank"
                                                               rel="noopener noreferrer"
                                                               onclick="window.open(this.href, '_blank', 'noopener,noreferrer'); return false;"
                                                               style="font-weight: 700; color: #2c7be5;">
                                                                {{ $row['job_number'] }}
                                                            </a>
                                                        </td>
                                                        <td>
                                                            @if ($row['customer_id'])
                                                                <a href="{{ url('admin/us-customers/' . $row['customer_id']) }}" target="_blank" rel="noopener">
                                                                    {{ $row['customer_name'] }}
                                                                </a>
                                                                <br><small class="text-muted">{{ $row['company_name'] }}</small>
                                                            @else
                                                                {{ $row['customer_name'] }}
                                                            @endif
                                                        </td>
                                                        <td>{{ $row['customer_created_at'] ?? 'N/A' }}</td>
                                                        <td>{{ $row['agent_name'] }}</td>
                                                        <td>{{ $row['quote_date'] }}</td>
                                                        <td class="text-right">${{ number_format($row['quotation_amount'], 2) }}</td>
                                                        <td>
                                                            @if ($row['converted'])
                                                                <span class="label label-success">Yes</span>
                                                            @else
                                                                <span class="label label-default">No</span>
                                                            @endif
                                                        </td>
                                                        <td class="text-right">{{ number_format($row['paid_invoice_count']) }}</td>
                                                        <td class="text-right">${{ number_format($row['paid_invoice_value'], 2) }}</td>
                                                        <td class="text-right">{{ number_format($row['production_count']) }}</td>
                                                        <td class="text-right">${{ number_format($row['production_value'], 2) }}</td>
                                                        <td>
                                                            <a href="{{ $row['calculate_price_url'] }}"
                                                               target="_blank"
                                                               rel="noopener noreferrer"
                                                               onclick="window.open(this.href, '_blank', 'noopener,noreferrer'); return false;"
                                                               style="color: #28a745; text-decoration: none; font-weight: 600; padding: 4px 10px; background: #e8f5e9; border-radius: 4px; display: inline-block; border: 1px solid #28a745;">
                                                                <i class="voyager-calculator"></i> Calculate Price
                                                            </a>
                                                        </td>
                                                    </tr>
                                                    <tr id="{{ $detailId }}" class="ftq-detail-row" style="display:none;">
                                                        @php
                                                            $detailIncludeAi = !empty($includeAi);
                                                            $showChinaCols = $detailIncludeAi && collect($row['projects'] ?? [])->contains(function ($p) {
                                                                return !empty($p['show_china_ai']);
                                                            });
                                                            $showSaleAiCols = $detailIncludeAi;
                                                            $projectColspan = 3 + ($showChinaCols ? 2 : 0) + ($showSaleAiCols ? 2 : 0) + 1;
                                                        @endphp
                                                        <td colspan="13" style="background:#faf5ff; padding: 8px 12px;">
                                                            <strong style="font-size:12px;">
                                                                @if ($showChinaCols)
                                                                    Projects — China AI Final Unit Cost / AI Suggestion (Sale AI) / Sale Price
                                                                @elseif ($showSaleAiCols)
                                                                    Projects — AI Suggestion (Sale AI) / Sale Price
                                                                @else
                                                                    Projects — Sale Price
                                                                @endif
                                                            </strong>
                                                            <div class="table-responsive" style="margin-top:6px;">
                                                                <table class="table table-condensed table-bordered" style="margin:0; background:#fff; font-size:12px;">
                                                                    <thead>
                                                                    <tr style="background:#edf2f7;">
                                                                        <th>Project</th>
                                                                        <th>Tier</th>
                                                                        <th class="text-right">Qty</th>
                                                                        @if ($showChinaCols)
                                                                            <th class="text-right">China AI Final Unit Cost</th>
                                                                            <th class="text-right">China Cost (× qty)</th>
                                                                        @endif
                                                                        @if ($showSaleAiCols)
                                                                            <th class="text-right">AI Suggestion (Sale AI)</th>
                                                                            <th class="text-right">Sale AI (× qty)</th>
                                                                        @endif
                                                                        <th class="text-right">Sale Price</th>
                                                                    </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                    @forelse (($row['projects'] ?? []) as $project)
                                                                        <tr>
                                                                            <td>{{ $project['project_name'] }}</td>
                                                                            <td>T{{ $project['tier'] }}</td>
                                                                            <td class="text-right">{{ number_format($project['qty']) }}</td>
                                                                            @if ($showChinaCols)
                                                                                <td class="text-right" style="color:#6b46c1;">
                                                                                    @if (!empty($project['show_china_ai']))
                                                                                        ${{ number_format($project['china_ai_unit'] ?? 0, 4) }}
                                                                                    @else
                                                                                        <span class="text-muted">—</span>
                                                                                    @endif
                                                                                </td>
                                                                                <td class="text-right" style="color:#6b46c1;">
                                                                                    @if (!empty($project['show_china_ai']))
                                                                                        ${{ number_format($project['china_ai_cost'] ?? 0, 2) }}
                                                                                    @else
                                                                                        <span class="text-muted">—</span>
                                                                                    @endif
                                                                                </td>
                                                                            @endif
                                                                            @if ($showSaleAiCols)
                                                                                <td class="text-right" style="color:#2b6cb0;">
                                                                                    ${{ number_format($project['sale_ai_unit'] ?? 0, 4) }}
                                                                                </td>
                                                                                <td class="text-right" style="color:#2b6cb0;">
                                                                                    ${{ number_format($project['sale_ai_cost'], 2) }}
                                                                                </td>
                                                                            @endif
                                                                            <td class="text-right" style="color:#276749; font-weight:700;">
                                                                                ${{ number_format($project['sale_price'], 2) }}
                                                                            </td>
                                                                        </tr>
                                                                    @empty
                                                                        <tr>
                                                                            <td colspan="{{ $projectColspan }}" class="text-muted text-center">No projects / details found.</td>
                                                                        </tr>
                                                                    @endforelse
                                                                    </tbody>
                                                                    @if (!empty($row['projects']))
                                                                        <tfoot>
                                                                        <tr style="background:#f7fafc; font-weight:700;">
                                                                            <td colspan="3" class="text-right">Quote total</td>
                                                                            @if ($showChinaCols)
                                                                                <td></td>
                                                                                <td class="text-right">${{ number_format($row['china_ai_cost'] ?? 0, 2) }}</td>
                                                                            @endif
                                                                            @if ($showSaleAiCols)
                                                                                <td></td>
                                                                                <td class="text-right">${{ number_format($row['sale_ai_cost'] ?? 0, 2) }}</td>
                                                                            @endif
                                                                            <td class="text-right">${{ number_format($row['sale_price'] ?? 0, 2) }}</td>
                                                                        </tr>
                                                                        </tfoot>
                                                                    @endif
                                                                </table>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="alert alert-info" style="margin-bottom: 0;">
                                No quotations found for {{ $report['period_label'] }} (customer created in same month).
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@section('javascript')
    @parent
    <script>
        const exportCsvUrl = @json(route('admin.first-time-quotation-report.export-csv'));

        $(function () {
            $('#exportFirstTimeQuotesCsv').on('click', function () {
                const params = new URLSearchParams({
                    month: $('select[name="month"]').val(),
                    year: $('select[name="year"]').val(),
                    group_by: $('select[name="group_by"]').val()
                });
                if ($('input[name="ai_price"]').is(':checked')) {
                    params.set('ai_price', '1');
                } else {
                    params.set('ai_price', '0');
                }
                window.location = exportCsvUrl + '?' + params.toString();
            });

            $(document).on('click', '.ftq-toggle-detail', function () {
                const btn = $(this);
                const target = $(btn.data('target'));
                const open = target.is(':visible');
                target.toggle(!open);
                btn.attr('aria-expanded', open ? 'false' : 'true');
                btn.find('i').toggleClass('voyager-plus', open).toggleClass('voyager-minus', !open);
            });
        });
    </script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
