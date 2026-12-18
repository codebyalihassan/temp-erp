@extends('voyager::master')

@php $customerset = new App\Combination(); @endphp
@can('browse', $customerset)

@section('page_header')
    <style>
        .table {
            width: 100%;
            max-width: 100%;
            margin-bottom: 0px;
        }

        .row {
            margin-right: 0px;
            margin-left: 0px;
        }

        .row>[class*=col-] {
            margin-bottom: 0px;
        }

        table td,
        table th {
            font-size: 10px;
        }

        .panel-body .select2-selection {
            border: 1px solid black;
        }

        /* Tab Styles */
        .combinations-tabs {
            margin-bottom: 15px;
            border-bottom: 2px solid #ddd;
        }

        .combinations-tabs .nav-link {
            padding: 10px 20px;
            color: #555;
            font-size: 14px;
            font-weight: 500;
            border: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s ease;
        }

        .combinations-tabs .nav-link:hover {
            color: #333;
            border-bottom-color: #333;
        }

        .combinations-tabs .nav-link.active {
            color: #007bff;
            border-bottom-color: #007bff;
            font-weight: 600;
        }
    </style>
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">
                <p class="page-title">
                    <i class="voyager-news"></i>
                    Combinations
                </p>
                <a href="{{ url('admin/combinations/create') }}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Add New Combination</span>
                </a>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>
        <div class="row">
            <div class="col-md-12">
                <ul class="nav nav-tabs combinations-tabs" id="combinationsTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="all-tab" data-country="all" type="button" role="tab" aria-controls="all" aria-selected="true">
                            All
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="usa-tab" data-country="usa" type="button" role="tab" aria-controls="usa" aria-selected="false">
                            USA Orders
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="china-tab" data-country="china" type="button" role="tab" aria-controls="china" aria-selected="false">
                            China Orders
                        </button>
                    </li>
                </ul>
            </div>
        </div>
    </div>
@stop

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body" style="padding-top: 5px;padding-bottom: 5px;">
                        @include('vendor.voyager.filters', ['__product_filter' => false])
                    </div>
                    <div class="panel-body" style="padding-top:0px;">
                        <div id="combinations-table-wrapper">
                            <div class="text-center" style="padding: 48px;">
                                <i class="fa fa-spinner fa-spin"></i> Loading table data...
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
        function getUrlPrefix() {
            var m = window.location.href.match(/admin\/([^/]+)/);
            return m ? m[1] : '';
        }

        const activeTabKey = getUrlPrefix() + '_tab';
        let combinationsTableDataUrl = @json(url('admin/combinations/get/table-data'));
        //add query params from current url
        const urlParams = new URLSearchParams(window.location.search);
        combinationsTableDataUrl += '?' + urlParams.toString();
        
        // Get country from URL or localStorage
        const urlCountry = urlParams.get('country') || '';
        let activeCountry = urlCountry || localStorage.getItem(activeTabKey + '_country') || 'all';
        
        function initCombinationsDataTable() {
            if ($.fn.DataTable && $.fn.DataTable.isDataTable('#combinationTable')) {
                $('#combinationTable').DataTable().destroy();
            }
            $('#combinationTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 25,
                columnDefs: [
                    { targets: 5, orderable: true, searchable: false }
                ]
            });
        }

        function refreshTable(callback) {
            var refEl = document.getElementById('ref_no_search');
            const searchWithRefNo = refEl ? refEl.value : '';

            $('#combinations-table-wrapper').html(
                '<div class="text-center" style="padding: 48px;"><i class="fa fa-spinner fa-spin"></i> Loading table data...</div>'
            );

            var tableDataParams = {
                date_filter: localStorage.getItem(activeTabKey + 'date_filter'),
                customer: localStorage.getItem(activeTabKey + 'customer_filter'),
                sale_rep: localStorage.getItem(activeTabKey + 'representative_filter'),
                country: activeCountry,
                hide_testing: localStorage.getItem(activeTabKey + 'hide_testing_filter') || '0'
            };
            if (tableDataParams.date_filter === 'custom') {
                tableDataParams.from_date = localStorage.getItem(activeTabKey + 'custom_from_date');
                tableDataParams.to_date = localStorage.getItem(activeTabKey + 'custom_to_date');
            }
            if (searchWithRefNo && String(searchWithRefNo).trim() !== '') {
                tableDataParams.searchWithRefNo = String(searchWithRefNo).trim();
            }

            return $.ajax({
                url: combinationsTableDataUrl,
                type: 'GET',
                data: tableDataParams,
                success: function (response) {
                    if (response.status !== 'success' || !response.html) {
                        $('#combinations-table-wrapper').html(
                            '<div class="alert alert-danger">Error loading table data. Please try again.</div>'
                        );
                        return;
                    }
                    $('#combinations-table-wrapper').html(response.html);
                    initCombinationsDataTable();
                    if (typeof callback === 'function') {
                        callback();
                    }
                },
                error: function () {
                    $('#combinations-table-wrapper').html(
                        '<div class="alert alert-danger">Error loading table data. Please try again.</div>'
                    );
                }
            });
        }

        $(document).ready(function () {
            // Set active tab based on country
            $('.nav-link').removeClass('active');
            $('.nav-link[data-country="' + activeCountry + '"]').addClass('active');
            
            refreshTable();

            // Tab click handler
            $(document).on('click', '.nav-link', function (e) {
                e.preventDefault();
                var country = $(this).data('country');
                
                if (country === activeCountry) return;
                
                activeCountry = country;
                localStorage.setItem(activeTabKey + '_country', activeCountry);
                
                // Update URL without page reload
                const newUrl = new URL(window.location.href);
                newUrl.searchParams.set('country', country);
                window.history.pushState({path: newUrl.href}, '', newUrl.href);
                
                // Update active tab styling
                $('.nav-link').removeClass('active');
                $(this).addClass('active');
                
                refreshTable();
            });

            $(document).on('click', '.delete-combination-btn', function (e) {
                e.preventDefault();
                var id = $(this).data('id');
                var $btn = $(this);
                if (!confirm('Are you sure you want to delete this combination?')) {
                    return;
                }
                $btn.prop('disabled', true);
                $.ajax({
                    url: '/admin/combinations/' + id,
                    type: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response.status === 'success') {
                            alert(response.message || 'Combination deleted successfully');
                            refreshTable();
                        } else {
                            alert(response.message || 'Could not delete combination');
                            $btn.prop('disabled', false);
                        }
                    },
                    error: function (xhr) {
                        var msg = 'An error occurred while deleting';
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        alert(msg);
                        $btn.prop('disabled', false);
                    }
                });
            });

            $(document).on('click', '.send-colorwing-btn', function (e) {
                e.preventDefault();
                var url = $(this).data('url');
                var $btn = $(this);
                var targetName = $(this).text().trim().replace('Send to ', '') || 'Production';

                if (!confirm('Are you sure you want to send this combination to ' + targetName + '?')) {
                    return;
                }

                $btn.prop('disabled', true);
                $.ajax({
                    url: url,
                    type: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function (response) {
                        if (response && response.status === 'success') {
                            var pfsId = response.data && (response.data.combination_id || response.data.id) ? (response.data.combination_id || response.data.id) : null;
                            alert((response.message || 'Sent to ' + targetName + ' successfully') + (pfsId ? (' (ID: ' + pfsId + ')') : ''));
                            refreshTable();
                        } else {
                            alert((response && response.message) ? response.message : 'Could not send to ' + targetName);
                            $btn.prop('disabled', false);
                        }
                    },
                    error: function (xhr) {
                        var msg = 'An error occurred while sending to ' + targetName;
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        alert(msg);
                        $btn.prop('disabled', false);
                    }
                });
            });
        });
    </script>
@stop

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
