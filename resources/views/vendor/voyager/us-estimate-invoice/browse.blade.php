@extends('voyager::master')

@php  $Permission=new App\Models\UsEstimateInvoice(); @endphp

@can('browse',@$Permission)

    @section('page_title','Estimates')
    @section('page_header')

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-7" style="margin-bottom: 0px">

                    <p class="page-title">
                        <i class="voyager-news"></i>
                        USA Estimate Invoice
                    </p>

                    <a href="{{url('admin/us-estimate-invoice/create')}}" class="btn btn-success btn-add-new">
                        <i class="voyager-plus"></i> <span>Create Manual Invoice</span>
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


        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            {{--@include('voyager::alerts')--}}
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body" style="padding-top: 5px; padding-bottom: 5px;">
                            @include('vendor.voyager.filters')
                        </div>
                        <div class="panel-body">
                            <ul class="nav nav-tabs" id="myTab"
                                style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                                @foreach($tabs as $tabKey => $tabLabel)
                                    <li class="browse-heading-tab" data-tabname="{{ $tabKey }}"
                                        style="margin-right: 10px; cursor: pointer;">
                                        <a href="#" style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                            {{ $tabLabel }}
                                            <span class="counter" id="{{ $tabKey }}_count"
                                                style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"></span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="table-responsive" style="margin-top: 10px;">
                                <table id="estimateTable" class="table table-hover" style="width: 100%;">
                                    <thead>
                                        @include('vendor.voyager.us-estimate-invoice.headertable')
                                    </thead>
                                    <tbody id="estimateTableBody">
                                        <tr>
                                            <td colspan="11" class="text-center" style="padding: 24px;">
                                                <i class="fa fa-spinner fa-spin"></i> Loading estimates...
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

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('css')
    <style>
        .estimate-status-page-loader {
            position: fixed;
            inset: 0;
            z-index: 10050;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.55);
            pointer-events: all;
        }

        .estimate-status-page-loader__box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 18px;
            border-radius: 10px;
            background: #fff;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.15);
            color: #0f172a;
            font-weight: 600;
            font-size: 14px;
        }

        select.changestatus.is-updating {
            opacity: 0.7;
            pointer-events: none;
            cursor: wait;
        }

        #myTab {
            flex-wrap: wrap;
            gap: 6px;
        }

        #myTab > li {
            margin-right: 0 !important;
        }
    </style>
@stop

@section('javascript')
    <script>
        function showEstimateStatusLoader(message) {
            hideEstimateStatusLoader();
            $('body').append(
                '<div id="estimate-status-page-loader" class="estimate-status-page-loader">' +
                    '<div class="estimate-status-page-loader__box">' +
                        '<i class="fa fa-spinner fa-spin"></i>' +
                        '<span>' + (message || 'Updating status...') + '</span>' +
                    '</div>' +
                '</div>'
            );
        }

        function hideEstimateStatusLoader() {
            $('#estimate-status-page-loader').remove();
        }

        $(document).on('change', '.changestatus', function () {
            var $select = $(this);
            var resourceId = $select.data('id');
            var newStatus = $select.val();
            var previousStatus = $select.data('previous-status') || '';

            if (newStatus == "") {
                alert("Please Select Status");
            } else {
                if (confirm("Are you sure you want to proceed?")) {
                    showEstimateStatusLoader('Updating status...');
                    $select.addClass('is-updating').prop('disabled', true);

                    $.ajax({
                        url: '/admin/us-estimate-invoice/' + resourceId + '/status',
                        type: 'post',
                        data: {
                            status: newStatus,
                            _token: $('meta[name="csrf-token"]').attr('content'),
                        },
                        success: function (response) {
                            if (response.status === "success") {
                                toastr.success(response.message)
                                refreshTable();
                            } else {
                                toastr.error(response.message)
                                $select.val(previousStatus);
                            }
                        },
                        error: function (xhr, status, error) {
                            console.error("Error: ", error)
                            toastr.error('Failed to update status. Please try again.');
                            $select.val(previousStatus);
                        },
                        complete: function () {
                            hideEstimateStatusLoader();
                            $select.removeClass('is-updating').prop('disabled', false);
                        }
                    });
                } else {
                    $select.val(previousStatus);
                }
            }
        });

        $(document).on('focus', '.changestatus', function () {
            $(this).data('previous-status', $(this).val());
        });

        const estimateFilterStorageKey = 'us-estimate-invoice_tab';
        const estimateTabs = @json(array_keys($tabs));
        let estimateTableRequest = null;
        let estimateRequestSequence = 0;

        function setActiveEstimateTab(tab, persist) {
            if (estimateTabs.indexOf(tab) === -1) {
                tab = 'progress';
            }

            $('.browse-heading-tab').each(function () {
                $(this).toggleClass('active', $(this).data('tabname') === tab);
            });

            if (persist !== false) {
                localStorage.setItem(estimateFilterStorageKey, tab);
            }

            return tab;
        }

        function refreshTable(searchWithRefNo) {
            searchWithRefNo = $.trim(searchWithRefNo || '');
            let activeTab = $('.browse-heading-tab.active').data('tabname')
                || localStorage.getItem(estimateFilterStorageKey)
                || 'progress';

            if (searchWithRefNo) {
                activeTab = setActiveEstimateTab('all', true);
            }

            let previousSearch = '';
            if ($.fn.DataTable.isDataTable('#estimateTable')) {
                previousSearch = $('#estimateTable').DataTable().search();
                $('#estimateTable').DataTable().destroy();
            }

            const $tableBody = $('#estimateTableBody');
            $tableBody.html(
                '<tr><td colspan="11" class="text-center" style="padding: 24px;">' +
                    '<i class="fa fa-spinner fa-spin"></i> Loading estimates...</td></tr>'
            );

            if (estimateTableRequest && estimateTableRequest.readyState !== 4) {
                estimateTableRequest.abort();
            }

            const requestSequence = ++estimateRequestSequence;
            const params = {
                tab: activeTab,
                date_filter: localStorage.getItem(estimateFilterStorageKey + 'date_filter')
                    || ($('#date_filter').val() || ''),
                customer: localStorage.getItem(estimateFilterStorageKey + 'customer_filter') || '',
                sale_rep: localStorage.getItem(estimateFilterStorageKey + 'representative_filter') || '',
                product_filter: localStorage.getItem(estimateFilterStorageKey + 'products_filter') || 'all',
                hide_testing: localStorage.getItem(estimateFilterStorageKey + 'hide_testing_filter') || '0',
                searchWithRefNo: searchWithRefNo
            };

            if (params.date_filter === 'custom') {
                params.from_date = localStorage.getItem(estimateFilterStorageKey + 'custom_from_date') || '';
                params.to_date = localStorage.getItem(estimateFilterStorageKey + 'custom_to_date') || '';
            }

            $('.browse-heading-tab').addClass('disabled').css('pointer-events', 'none');

            estimateTableRequest = $.ajax({
                url: '{{ url('admin/us-estimate-invoice/get/table-data') }}',
                type: 'GET',
                data: params,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                success: function (response) {
                    if (requestSequence !== estimateRequestSequence) {
                        return;
                    }

                    if (!response || response.status !== 'success') {
                        $tableBody.html('<tr><td colspan="11" class="text-center alert alert-danger">Unable to load estimates.</td></tr>');
                        return;
                    }

                    if (response.active_tab) {
                        setActiveEstimateTab(response.active_tab, true);
                    }

                    $tableBody.html(response.html || '');
                    const table = $('#estimateTable').DataTable({
                        order: false,
                        pageLength: 25,
                        language: {
                            emptyTable: 'No estimates found for the selected tab and filters.'
                        }
                    });

                    if (previousSearch) {
                        table.search(previousSearch).draw();
                    }

                    $.each(response.counts || {}, function (key, count) {
                        $('#' + key + '_count').text('(' + count + ')');
                    });
                },
                error: function (xhr, status) {
                    if (status === 'abort' || requestSequence !== estimateRequestSequence) {
                        return;
                    }

                    const message = xhr.responseJSON && xhr.responseJSON.message
                        ? xhr.responseJSON.message
                        : 'Error loading estimates. Please try again.';
                    $tableBody.html('<tr><td colspan="11" class="text-center alert alert-danger"></td></tr>');
                    $tableBody.find('td').text(message);
                },
                complete: function () {
                    if (requestSequence === estimateRequestSequence) {
                        $('.browse-heading-tab').removeClass('disabled').css('pointer-events', 'auto');
                    }
                }
            });

            return estimateTableRequest;
        }

        $(document).on('click', '.browse-heading-tab', function (event) {
            event.preventDefault();
            setActiveEstimateTab($(this).data('tabname'), true);

            const refSearch = document.getElementById('ref_no_search');
            if (refSearch) {
                refSearch.value = '';
            }

            refreshTable();
        });

        $(document).ready(function () {
            setActiveEstimateTab(localStorage.getItem(estimateFilterStorageKey) || 'progress', false);
            refreshTable();
        });

        jQuery('form').submit(function () {
            $(this).find(':submit').attr('disabled', 'disabled');
        });
    </script>

@stop
