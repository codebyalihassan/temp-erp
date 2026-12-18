@extends('voyager::master')

@php
    $jobcardss = new App\PortalCompleteOrder();
@endphp

@can('edit', $jobcardss)

@section('page_header')
    <h1 class="page-title">
        <i class="voyager-refresh"></i>
        Reprint Orders Report
    </h1>
@stop

@section('content')
<div class="page-content edit-add container-fluid">
    <div class="row">
        <div class="col-md-12">

            {{-- ================= DATE FILTER AND REFRESH BUTTON ================= --}}
            <div class="panel panel-bordered" style="margin-bottom: 20px;">
                <div class="panel-body">
                    <div class="row">
                        <div class="col-md-3">
                            <label><i class="voyager-calendar"></i> From Date</label>
                            <input type="date" class="form-control" id="from_date" name="from_date" value="{{ request('from_date', date('Y-m-01')) }}">
                        </div>
                        <div class="col-md-3">
                            <label><i class="voyager-calendar"></i> To Date</label>
                            <input type="date" class="form-control" id="to_date" name="to_date" value="{{ request('to_date', date('Y-m-d')) }}">
                        </div>
                        <div class="col-md-3">
                            <label>&nbsp;</label>
                            <div>
                                <button type="button" class="btn btn-primary" id="refreshBtn" onclick="loadReportData()">
                                    <i class="voyager-refresh"></i> Refresh
                                </button>
                                <button type="button" class="btn btn-default" id="clearFilterBtn" onclick="clearFilters()">
                                    <i class="voyager-x"></i> Clear
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================= SUMMARY CARDS ================= --}}
            <div class="row" id="summaryCards">

                <div class="col-md-3">
                    <div class="panel panel-bordered text-center">
                        <div class="panel-body">
                            <h5>Reprint Orders</h5>
                            <h2 class="text-danger">{{ $data['ordersCount'] ?? 0 }}</h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="panel panel-bordered text-center">
                        <div class="panel-body">
                            <h5>Reprint Quantity</h5>
                            <h2 class="text-warning">{{ number_format($data['quantity'] ?? 0) }}</h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="panel panel-bordered text-center">
                        <div class="panel-body">
                            <h5>Total Reprint Cost</h5>
                            <h2 class="text-danger">
                                ${{ number_format($data['totalCost'] ?? 0, 2) }}
                            </h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="panel panel-bordered text-center">
                        <div class="panel-body">
                            <h5>Cost Factor</h5>
                            <h2 class="text-success">{{ $data['costFactor'] ?? 0 }}%</h2>
                        </div>
                    </div>
                </div>

            </div>

            {{-- ================= TABLE ================= --}}
            <div class="panel panel-bordered">
                <div class="panel-heading">
                    <h3 class="panel-title">Reprint Orders Detail</h3>
                </div>

                <div class="panel-body">
                    <div id="tableLoading" style="display: none; text-align: center; padding: 20px;">
                        <i class="fa fa-spinner fa-spin"></i> Loading data...
                    </div>
                    <div id="tableContent">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Reprint From Order #</th>
                                    <th>Company</th>
                                    <th>Representative</th>
                                    <th>Quantity</th>
                                    <th>Unit Cost</th>
                                    <th>Total Cost</th>
                                </tr>
                            </thead>
                            <tbody id="tableBody">
                                @forelse($data['rows'] as $row)
                                    <tr>
                                        <td>#{{ $row['order_no'] }}</td>
                                        <td>
                                            @if(!empty($row['reprint_from_order_no']))
                                                #{{ $row['reprint_from_order_no'] }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>{{ $row['company'] ?? '-' }}</td>
                                        <td>{{ $row['representative'] ?? '-' }}</td>
                                        <td>{{ $row['quantity'] }}</td>
                                        <td>${{ number_format($row['unit_cost'], 2) }}</td>
                                        <td>${{ number_format($row['cost'], 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center">
                                            No reprint orders found
                                        </td>
                                    </tr>
                                @endforelse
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

<script>
    function setDefaultDates() {
        const fromDateInput = $('#from_date');
        const toDateInput = $('#to_date');
        
        if (!fromDateInput.val()) {
            const firstDay = new Date();
            firstDay.setDate(1);
            fromDateInput.val(firstDay.toISOString().split('T')[0]);
        }
        
        if (!toDateInput.val()) {
            const today = new Date();
            toDateInput.val(today.toISOString().split('T')[0]);
        }
    }
    
    // Initialize default dates
    
    
    function loadReportData() {
        // Ensure dates are set before loading
        setDefaultDates();
        
        const fromDate = $('#from_date').val();
        const toDate = $('#to_date').val();
        const $refreshBtn = $('#refreshBtn');
        const originalText = $refreshBtn.html();
        
        // Disable button and show loading
        $refreshBtn.prop('disabled', true);
        $refreshBtn.html('<i class="fa fa-spinner fa-spin"></i> Loading...');
        
        // Show loading indicator
        $('#tableLoading').show();
        $('#tableContent').hide();
        
        $.ajax({
            url: window.location.href.split('?')[0],
            type: 'GET',
            data: {
                from_date: fromDate,
                to_date: toDate,
                _token: csrfToken
            },
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            },
            success: function(response) {
                if (response.status === 'success' && response.data) {
                    const data = response.data;
                    
                    // Update summary cards
                    $('#summaryCards').html(`
                        <div class="col-md-3">
                            <div class="panel panel-bordered text-center">
                                <div class="panel-body">
                                    <h5>Reprint Orders</h5>
                                    <h2 class="text-danger">${data.ordersCount || 0}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="panel panel-bordered text-center">
                                <div class="panel-body">
                                    <h5>Reprint Quantity</h5>
                                    <h2 class="text-warning">${formatNumber(data.quantity || 0)}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="panel panel-bordered text-center">
                                <div class="panel-body">
                                    <h5>Total Reprint Cost</h5>
                                    <h2 class="text-danger">$${formatNumber(data.totalCost || 0, 2)}</h2>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="panel panel-bordered text-center">
                                <div class="panel-body">
                                    <h5>Cost Factor</h5>
                                    <h2 class="text-success">${data.costFactor || 0}%</h2>
                                </div>
                            </div>
                        </div>
                    `);
                    
                    // Update table
                    let tableRows = '';
                    if (data.rows && data.rows.length > 0) {
                        data.rows.forEach(function(row) {
                            const reprintFromOrderNo = row.reprint_from_order_no 
                                ? `#${row.reprint_from_order_no}` 
                                : '<span class="text-muted">-</span>';
                            
                            tableRows += `
                                <tr>
                                    <td>#${row.order_no}</td>
                                    <td>${reprintFromOrderNo}</td>
                                    <td>${row.company || '-'}</td>
                                    <td>${row.representative || '-'}</td>
                                    <td>${row.quantity}</td>
                                    <td>$${formatNumber(row.unit_cost, 2)}</td>
                                    <td>$${formatNumber(row.cost, 2)}</td>
                                </tr>
                            `;
                        });
                    } else {
                        tableRows = '<tr><td colspan="7" class="text-center">No reprint orders found</td></tr>';
                    }
                    
                    $('#tableBody').html(tableRows);
                } else {
                    toastr.error('Error loading data');
                }
            },
            error: function(xhr, status, error) {
                console.error('Error:', error);
                toastr.error('An error occurred while loading data');
            },
            complete: function() {
                // Re-enable button
                $refreshBtn.prop('disabled', false);
                $refreshBtn.html(originalText);
                
                // Hide loading indicator
                $('#tableLoading').hide();
                $('#tableContent').show();
            }
        });
    }
    
    function formatNumber(num, decimals = 0) {
        return parseFloat(num).toLocaleString('en-US', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }
    
    
    // Clear filter button - reset to current month
    function clearFilters() {
        const firstDay = new Date();
        firstDay.setDate(1);
        const today = new Date();
        
        $('#from_date').val(firstDay.toISOString().split('T')[0]);
        $('#to_date').val(today.toISOString().split('T')[0]);
        loadReportData();
    }


    
$(document).ready(function() {
    
    // Set default dates if empty (first day of current month to today)
    
    setDefaultDates();
    // Auto-refresh on date change
    $('#from_date, #to_date').on('change', function() {
        // Optional: auto-refresh when dates change
        // loadReportData();
    });
});
</script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
