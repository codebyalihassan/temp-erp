@extends('voyager::master')

@php $customerset = App\Models\UsCustomer::first() ?? new App\Models\UsCustomer(); @endphp
@can('browse', $customerset)

@section('page_header')
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0">
            <div class="col-md-12">
                <p class="page-title">
                    <i class="voyager-shop"></i>
                    Ecom Leads — {{ $report['summary']['selected_month_label'] ?? 'January 2025' }} Detail
                </p>
                <p class="text-muted" style="margin-top: -6px;">
                    <a href="{{ route('admin.ecomm-lead-conversion-report.index', ['year' => $year ?? ($report['summary']['year'] ?? 2025)]) }}">&larr; Back to all months table</a>
                </p>
            </div>
        </div>
    </div>
@stop

@section('content')
    @php
        $s = $report['summary'];
        $month = $month ?? ($s['selected_month'] ?? 9);
        $convertedRows = $report['converted_rows'] ?? $report['rows'] ?? [];
        $repeatRows = $report['repeat_rows'] ?? [];
        $unsuccessfulRows = $report['unsuccessful_rows'] ?? [];
        $ecomRows = $report['ecom_rows'] ?? [];
        $otherRepRows = $report['other_rep_rows'] ?? [];
        $monthSaleRows = $report['month_sale_rows'] ?? [];
        $activeTab = 'converted';
        if ($filter === 'repeat') {
            $activeTab = 'repeat';
        } elseif ($filter === 'unsuccessful') {
            $activeTab = 'unsuccessful';
        } elseif ($filter === 'ecom') {
            $activeTab = 'ecom';
        } elseif ($filter === 'other_reps') {
            $activeTab = 'other_reps';
        } elseif ($filter === 'month_sale') {
            $activeTab = 'month_sale';
        }
        $monthFull = [1=>'January',2=>'February',3=>'March',4=>'April',5=>'May',6=>'June',7=>'July',8=>'August',9=>'September',10=>'October',11=>'November',12=>'December'];
        $year = $year ?? ($s['year'] ?? 2025);
    @endphp
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered" style="border-color:#2b6cb0; border-width:2px;">
                    <div class="panel-heading" style="background:#2b6cb0; color:#fff;">
                        <strong>{{ strtoupper($monthFull[(int)$month] ?? 'January') }} {{ $year }} — DETAIL REPORT</strong>
                        <a href="{{ route('admin.ecomm-lead-conversion-report.index', ['year' => $year]) }}" class="btn btn-default btn-xs pull-right">All Months</a>
                    </div>
                    <div class="panel-body">
                        <div class="form-inline" style="margin-bottom: 16px;">
                            <a href="{{ route('admin.ecomm-lead-conversion-report.export-excel', ['filter' => 'converted', 'month' => $month, 'year' => $year]) }}" class="btn btn-success btn-sm mr-2">Export Converted</a>
                            <a href="{{ route('admin.ecomm-lead-conversion-report.export-excel', ['filter' => 'repeat', 'month' => $month, 'year' => $year]) }}" class="btn btn-warning btn-sm mr-2">Export Repeat</a>
                            <a href="{{ route('admin.ecomm-lead-conversion-report.export-excel', ['filter' => 'unsuccessful', 'month' => $month, 'year' => $year]) }}" class="btn btn-danger btn-sm mr-2">Export Unsuccessful</a>
                            <a href="{{ route('admin.ecomm-lead-conversion-report.export-excel', ['filter' => 'ecom', 'month' => $month, 'year' => $year]) }}" class="btn btn-info btn-sm mr-2">Export E-comm</a>
                            <a href="{{ route('admin.ecomm-lead-conversion-report.export-excel', ['filter' => 'other_reps', 'month' => $month, 'year' => $year]) }}" class="btn btn-default btn-sm mr-2">Export Other Reps</a>
                            <a href="{{ route('admin.ecomm-lead-conversion-report.export-excel', ['filter' => 'month_sale', 'month' => $month, 'year' => $year]) }}" class="btn btn-primary btn-sm">Export Month Sale</a>
                        </div>

                        @if(($s['total_leads'] ?? 0) < 1)
                            <div class="alert alert-warning">
                                No Excel leads with <strong>Created Time</strong> in
                                {{ $monthFull[(int)$month] ?? '' }} {{ $year }}.
                                Check <code>ecomm-lead.xlsx</code> dates, or open the correct year from the list.
                            </div>
                        @endif

                        @include('vendor.voyager.ecomm-lead-conversion-report.partials.month-summary-table', ['s' => $s])

                        @include('vendor.voyager.ecomm-lead-conversion-report.partials.lead-conversion-by-month', ['s' => $s])

                        <ul class="nav nav-tabs" role="tablist" style="margin-bottom: 0;">
                            <li role="presentation" class="{{ $activeTab === 'converted' ? 'active' : '' }}">
                                <a href="#tab-converted" role="tab" data-toggle="tab">Converted <span class="badge">{{ number_format(count($convertedRows)) }}</span></a>
                            </li>
                            <li role="presentation" class="{{ $activeTab === 'repeat' ? 'active' : '' }}">
                                <a href="#tab-repeat" role="tab" data-toggle="tab">Repeat <span class="badge" style="background:#dd6b20;">{{ number_format(count($repeatRows)) }}</span></a>
                            </li>
                            <li role="presentation" class="{{ $activeTab === 'unsuccessful' ? 'active' : '' }}">
                                <a href="#tab-unsuccessful" role="tab" data-toggle="tab">Unsuccessful <span class="badge" style="background:#e53e3e;">{{ number_format(count($unsuccessfulRows)) }}</span></a>
                            </li>
                            <li role="presentation" class="{{ $activeTab === 'ecom' ? 'active' : '' }}">
                                <a href="#tab-ecom" role="tab" data-toggle="tab">E-comm New <span class="badge" style="background:#0987a0;">{{ number_format(count($ecomRows)) }}</span></a>
                            </li>
                            <li role="presentation" class="{{ $activeTab === 'other_reps' ? 'active' : '' }}">
                                <a href="#tab-other-reps" role="tab" data-toggle="tab">Other Sale Reps <span class="badge" style="background:#2b6cb0;">{{ number_format(count($otherRepRows)) }}</span></a>
                            </li>
                            <li role="presentation" class="{{ $activeTab === 'month_sale' ? 'active' : '' }}">
                                <a href="#tab-month-sale" role="tab" data-toggle="tab">
                                    Month Sale
                                    <span class="badge" style="background:#6b46c1;">{{ number_format(count($monthSaleRows)) }}</span>
                                </a>
                            </li>
                        </ul>

                        <div class="tab-content" style="border: 1px solid #ddd; border-top: 0; padding: 15px;">
                            <div role="tabpanel" class="tab-pane {{ $activeTab === 'converted' ? 'active' : '' }}" id="tab-converted">
                                @include('vendor.voyager.ecomm-lead-conversion-report.partials.table', [
                                    'rows' => $convertedRows,
                                    'showFinancials' => true,
                                    'monthLabel' => $s['selected_month_label'] ?? 'September',
                                    'emptyMessage' => 'No converted customers for this month.',
                                ])
                            </div>
                            <div role="tabpanel" class="tab-pane {{ $activeTab === 'repeat' ? 'active' : '' }}" id="tab-repeat">
                                @include('vendor.voyager.ecomm-lead-conversion-report.partials.table', [
                                    'rows' => $repeatRows,
                                    'showFinancials' => false,
                                    'monthLabel' => $s['selected_month_label'] ?? 'September',
                                    'emptyMessage' => 'No repeat customers for this month.',
                                ])
                            </div>
                            <div role="tabpanel" class="tab-pane {{ $activeTab === 'unsuccessful' ? 'active' : '' }}" id="tab-unsuccessful">
                                @include('vendor.voyager.ecomm-lead-conversion-report.partials.unsuccessful-table', [
                                    'rows' => $unsuccessfulRows,
                                    'emptyMessage' => 'No unsuccessful leads for this month.',
                                ])
                            </div>
                            <div role="tabpanel" class="tab-pane {{ $activeTab === 'ecom' ? 'active' : '' }}" id="tab-ecom">
                                @include('vendor.voyager.ecomm-lead-conversion-report.partials.ecom-table', [
                                    'rows' => $ecomRows,
                                    'saleRepLabel' => 'E-comm User',
                                    'monthLabel' => $s['selected_month_label'] ?? 'September',
                                    'emptyMessage' => 'No new e-comm customers for this month.',
                                ])
                            </div>
                            <div role="tabpanel" class="tab-pane {{ $activeTab === 'other_reps' ? 'active' : '' }}" id="tab-other-reps">
                                @include('vendor.voyager.ecomm-lead-conversion-report.partials.ecom-table', [
                                    'rows' => $otherRepRows,
                                    'saleRepLabel' => 'Sale Rep',
                                    'monthLabel' => $s['selected_month_label'] ?? 'September',
                                    'emptyMessage' => 'No new customers for other sale reps this month.',
                                ])
                            </div>
                            <div role="tabpanel" class="tab-pane {{ $activeTab === 'month_sale' ? 'active' : '' }}" id="tab-month-sale">
                                @include('vendor.voyager.ecomm-lead-conversion-report.partials.month-sale-table', [
                                    'rows' => $monthSaleRows,
                                    'monthLabel' => $s['selected_month_label'] ?? 'September',
                                    'emptyMessage' => 'No e-comm customers with sale/payment in this month.',
                                ])
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@stop

@else
@section('content')
    <div class="container-fluid">
        <div class="alert alert-danger">You do not have permission to browse this report.</div>
    </div>
@stop
@endcan
