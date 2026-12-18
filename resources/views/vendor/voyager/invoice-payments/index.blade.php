@extends('voyager::master')

@php  $queryaccount=new App\InvoicePayment(); @endphp
@can('browse', $queryaccount)
    @section('page_header')
        <style>
            @media print {
                @page {
                    margin: 0;
                    size: auto;
                }

                #page-header {
                    display: none;
                }

                #status-message {
                    display: none;
                }

                #example_wrapper .row:first-child,
                #example_wrapper .row:last-child {
                    display: none;
                }

                .sorting::after {
                    display: none !important;
                }

                #example {
                    border-collapse: collapse;
                }

                #example td,
                #example th {
                    border: 1px solid black;
                    padding: 8px;
                }

                .app-footer {
                    display: none;
                }
            }

            .controls {
                padding: 0.5rem 2.5rem;
                display: flex;
                align-items: center;
                gap: 1rem;
                /* border-bottom: 1px solid #e2e8f0; */
                flex-wrap: wrap;
            }

            .filter-label {
                font-size: 0.875rem;
                color: #475569;
                font-weight: bold;
                font-family: 'Poppins', sans-serif;
                min-width: 80px;
            }

            .select-wrapper {
                min-width: 140px;
                width: 300px !important;
            }

            .month-selector {
                display: flex;
                align-items: center;
                gap: 1rem;
                flex-wrap: wrap;
            }

            .month-btn {
                padding: 0.75rem;
                width: 50px;
                text-align: center;
                border-radius: 8px;
                font-size: 0.9rem;
                font-weight: 500;
                cursor: pointer;
                transition: all 0.2s;
                color: #4a5568;
                background: #dbebf6;
                border: none;

                font-family: 'Poppins', sans-serif;
                font-weight: bold;
            }

            .month-btn:hover {
                background: #edf2f7;
                color: #4a5568;
            }

            .month-btn.active {
                background: #4299e1;
                color: white;
            }


            @media (max-width: 768px) {
                .controls {
                    padding: 1.5rem;
                }
            }
        </style>
        <div class="row" style="padding-bottom: 0; display: flex;justify-content: center;align-items: center">
            <div id="page-header" class="col-md-3" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Invoice Payments
                </p>
            </div>
            <div class="col-md-4" style="text-align: center">
                <h3 style="font-weight: bold">Total:
                    $<span id="total-paid">0</span>
                </h3>
            </div>
            <div id="status-message" class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
    @endsection
    @section('content')
        <div class="container-fluid">
            <div id="data-table" class="page-content browse container-fluid">
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered" style="margin-bottom:0px;">
                            <div class="panel-body" style="padding-top: 15px; padding-bottom:0px;">
                                <div class="row" style="display: flex;align-items: center;">
                                    <div class="col-md-10">
                                        <div class="controls">
                                            <span class="filter-label">Department</span>
                                            <div class="select-wrapper">
                                                <select class="form-control select2" id="department"
                                                    onchange="handleDepartmentChange(this)">
                                                    @php $selectedDept = request()->department ?? 'all'; @endphp
                                                    @foreach ($departments as $department)
                                                        <option value="{{ $department['value'] }}"
                                                            data-users="{{ json_encode($department['users']) }}"
                                                            @if ($selectedDept == $department['value']) selected @endif>
                                                            {{ $department['name'] }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @php $index = array_search($selectedDept, array_column($departments, 'value')); @endphp

                                            <div class="select-wrapper">
                                                <select class="form-control select2" id="userFilter">
                                                    <option value="">Please Select</option>
                                                    @foreach ($departments[$index]['users'] as $id => $name)
                                                        <option value="{{ $id }}"
                                                            @if (request()->user_id == $id) selected @endif>
                                                            {{ $name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="select-wrapper">
                                                <select class="form-control select2" id="customerFilter">
                                                    {{-- <option value="">Please Select</option> --}}
                                                    <option value="all" @if (request()->customer == 'all') selected @endif>All</option>
                                                    @foreach ($customers as $customer)
                                                        <option value="{{ $customer->id }}" @if (request()->customer == $customer->id) selected @endif>{{ $customer->company_name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="controls">
                                            <span class="filter-label">Date</span>
                                            <div style="display: flex; gap: 15px; margin-right: 15px;">
                                                <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                                                    <input type="radio" name="dateFilterType" value="created_at" checked>
                                                    <span style="font-size: 0.875rem; font-weight: 500;">By Created At</span>
                                                </label>
                                                <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                                                    <input type="radio" name="dateFilterType" value="payment_date">
                                                    <span style="font-size: 0.875rem; font-weight: 500;">By Payment Date</span>
                                                </label>
                                                <label style="display: flex; align-items: center; gap: 5px; cursor: pointer;">
                                                    <input type="radio" name="dateFilterType" value="commision_month">
                                                    <span style="font-size: 0.875rem; font-weight: 500;">By Commision Month</span>
                                                </label>
                                            </div>
                                            <div class="select-wrapper" style="max-width: 60px;">
                                                <select class="form-control select2" id="year"
                                                    onchange="inActiveAllMonths()">
                                                    @php $currentYear = date("Y"); @endphp
                                                    @foreach (range($currentYear, 2019, -1) as $year)
                                                        <option value="{{ $year }}"
                                                            @if (request()->year == $year) selected @endif>
                                                            {{ $year }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            @php $selectedMonth = request()->month ?? date("m"); @endphp
                                            @php $months = ['','Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']; @endphp
                                            <div class="month-selector">
                                                @foreach ($months as $key => $val)
                                                    @if ($key != 0)
                                                        <button data-value="{{ $key }}"
                                                            class="month-btn @if ($selectedMonth == $key) active @endif">{{ $val }}</button>
                                                    @endif
                                                @endforeach
                                            </div>

                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="controls">
                                            <div class="action-buttons">
                                                <button class="btn btn-primary"
                                                    onclick="reloadInvoicePayments()">Filter</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="panel panel-bordered">
                            <div class="panel-body">
                                <div class="table-responsive refresh-table">
                                    <div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@endcan
@section('javascript')
    <script>
        function handleDepartmentChange(element) {
            const users = $(element).find("option:selected").data("users");
            let options = "<option value=''>Please Select</option>";
            $.each(users, function(id, name) {
                options += `<option value="${id}">${name}</option>`;
            });
            $("#userFilter").select2('destroy');
            $("#userFilter").html(options);
            $("#userFilter").select2();
        }
        $(document).on("click", ".month-btn", function(e) {
            inActiveAllMonths();
            e.target.classList.add("active");
        })

        // Auto reload when date filter type changes
        $(document).on("change", "input[name='dateFilterType']", function() {
            reloadInvoicePayments();
        });

        function inActiveAllMonths() {
            const allMonths = document.querySelectorAll(".month-btn");
            allMonths.forEach(function(month) {
                month.classList.remove("active");
            });
        }

        function reloadInvoicePayments() {
            $(".refresh-table").html('<div class="text-center"><i class="fa fa-spinner fa-spin"></i> Loading...</div>');
            const user = $("#userFilter").val();
            const month = $(".month-btn.active").data("value");
            const department = $("#department").val();
            const customer = $("#customerFilter").val();
            const year = $("#year").val();
            const dateFilterType = $("input[name='dateFilterType']:checked").val();
            const data = {
                user: user,
                month: month,
                department: department,
                year: year,
                customer: customer,
                date_filter_type: dateFilterType,
                _token: "{{ csrf_token() }}"
            }
            const url = '/admin/invoice-payments';
            $.ajax({
                url: url,
                method: "POST",
                data: data,
                success: function(response) {
                    if (response.status == "success") {
                        $(".refresh-table").html(response.html);
                        $(document).find("#example").DataTable({
                            // order: [[0, 'desc']],
                            "pageLength": 100
                        });
                        $("#total-paid").text(response.total);
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON.message);
                }
            })
        }
        reloadInvoicePayments()

        // Month edit functionality
        $(document).on('click', '.month-display', function(e) {
            e.stopPropagation(); // Prevent body click from triggering
            const cell = $(this).closest('.month-cell');
            
            // Close any other open editors first
            $('.month-cell').not(cell).each(function() {
                $(this).find('.month-edit').hide();
                $(this).find('.month-display').show();
            });
            
            cell.find('.month-display').hide();
            cell.find('.month-edit').show();
        });

        // Prevent clicks inside the edit area from closing it
        $(document).on('click', '.month-edit', function(e) {
            e.stopPropagation();
        });

        $(document).on('click', '.cancel-month-btn', function(e) {
            e.stopPropagation();
            const cell = $(this).closest('.month-cell');
            cell.find('.month-edit').hide();
            cell.find('.month-display').show();
        });

        // Close date input when clicking anywhere else on the page
        $(document).on('click', function(e) {
            // Check if click is outside month-cell
            if (!$(e.target).closest('.month-cell').length) {
                $('.month-cell').each(function() {
                    $(this).find('.month-edit').hide();
                    $(this).find('.month-display').show();
                });
            }
        });

        $(document).on('click', '.save-month-btn', function() {
            const btn = $(this);
            const cell = btn.closest('.month-cell');
            const paymentId = cell.data('payment-id');
            const monthInput = cell.find('.month-input').val();
            
            if (!monthInput) {
                toastr.error('Please select a month');
                return;
            }

            // Disable button and show loading
            btn.prop('disabled', true);
            btn.html('<i class="fa fa-spinner fa-spin"></i>');

            $.ajax({
                url: '/admin/invoice-payments/update/month',
                method: 'POST',
                data: {
                    payment_id: paymentId,
                    month: monthInput,
                    _token: "{{ csrf_token() }}"
                },
                success: function(response) {
                    if (response.status === 'success') {
                        toastr.success(response.message);
                        // Update the display text
                        cell.find('.month-display').text(response.formatted_date);
                        cell.find('.month-edit').hide();
                        cell.find('.month-display').show();
                    } else {
                        toastr.error(response.message);
                    }
                },
                error: function(xhr) {
                    toastr.error(xhr.responseJSON?.message || 'Failed to update month');
                },
                complete: function() {
                    // Re-enable button
                    btn.prop('disabled', false);
                    btn.html('<i class="fa fa-save"></i>');
                }
            });
        });
    </script>

@stop
