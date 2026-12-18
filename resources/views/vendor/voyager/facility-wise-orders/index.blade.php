@extends('voyager::master')

@section('page_title', 'Facility Wise Orders')

@section('css')
    <style>
        .filter-title {
            margin: 10px 0 8px;
            font-weight: 600;
            color: #2f3d4a;
        }
        .pretty-tabs {
            margin-bottom: 14px !important;
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 10px;
            border: 1px solid #edf1f5;
            border-radius: 10px;
            background: #fbfdff;
        }
        .pretty-tabs > li {
            float: none !important;
            margin: 0 !important;
        }
        .pretty-tabs > li > a {
            border-radius: 16px !important;
            padding: 6px 12px !important;
            border: 1px solid #dfe3e8;
            background: #fff;
            color: #34495e !important;
            font-size: 12px;
            line-height: 1.4;
        }
        .pretty-tabs > li.active > a,
        .pretty-tabs > li.active > a:hover,
        .pretty-tabs > li.active > a:focus {
            border-color: #5d9cec !important;
            background: #5d9cec !important;
            color: #fff !important;
            box-shadow: 0 2px 6px rgba(93, 156, 236, 0.35);
        }
        .tab-count {
            margin-left: 6px;
            padding: 1px 7px;
            border-radius: 10px;
            background: rgba(0, 0, 0, 0.08);
            font-size: 11px;
            font-weight: 600;
        }
        .pretty-tabs > li.active .tab-count {
            background: rgba(255, 255, 255, 0.25);
        }
    </style>
@endsection

@section('content')
    <div class="page-content browse container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <h4 style="margin-top: 0; margin-bottom: 16px;">Facility Wise Orders</h4>

                        <ul class="nav nav-tabs pretty-tabs" id="facility-tabs">
                            <li class="{{ $facilityId === 0 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-facility-id="0" data-label="All Facilities">All Facilities</a>
                            </li>
                            @foreach($facilities as $facility)
                                <li class="{{ $facilityId === (int) $facility->id ? 'active' : '' }}">
                                    <a href="javascript:void(0);" data-facility-id="{{ $facility->id }}" data-label="{{ $facility->name }}">
                                        {{ $facility->name }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <h5 class="filter-title">Production Status</h5>
                        <ul class="nav nav-pills pretty-tabs" id="status-tabs">
                            <li class="{{ (int) $finalStatus === -1 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-final-status="-1" data-label="All Production Status">All Production Status</a>
                            </li>
                            <li class="{{ (int) $finalStatus === 0 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-final-status="0" data-label="In Production">In Production</a>
                            </li>
                            <li class="{{ (int) $finalStatus === 1 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-final-status="1" data-label="Packing List Created">Packing List Created</a>
                            </li>
                            <li class="{{ (int) $finalStatus === 2 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-final-status="2" data-label="In Transit">In Transit</a>
                            </li>
                            <li class="{{ (int) $finalStatus === 4 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-final-status="4" data-label="Partial Delivered">Partial Delivered</a>
                            </li>
                            {{-- <li class="{{ (int) $finalStatus === 3 ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-final-status="3" data-label="Delivered">Delivered</a>
                            </li> --}}
                        </ul>

                        <div id="production-stage-wrap" style="{{ (int) $finalStatus === 0 ? '' : 'display:none;' }}">
                        <h5 class="filter-title">Production Stage</h5>
                        <ul class="nav nav-pills pretty-tabs" id="stage-tabs">
                            <li class="{{ empty($productionStage) ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="" data-label="All Stages">All Stages</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Printing' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Printing" data-label="Printing">Printing</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Lamination' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Lamination" data-label="Lamination">Lamination</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Finishes' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Finishes" data-label="Finishes">Finishes</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Die cutting' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Die cutting" data-label="Die cutting">Die cutting</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Double tape' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Double tape" data-label="Double tape">Double tape</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Machine gluing' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Machine gluing" data-label="Machine gluing">Machine gluing</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Cutting' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Cutting" data-label="Cutting">Cutting</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Pouch making' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Pouch making" data-label="Pouch making">Pouch making</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Die cutting/ On roll' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Die cutting/ On roll" data-label="Die cutting/ On roll">Die cutting/ On roll</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Finishes (UV, Gloss ,Matt etc)' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Finishes (UV, Gloss ,Matt etc)" data-label="Finishes (UV, Gloss ,Matt etc)">Finishes (UV, Gloss ,Matt etc)</a>
                            </li>
                            <li class="{{ ($productionStage ?? '') === 'Packing' ? 'active' : '' }}">
                                <a href="javascript:void(0);" data-production-stage="Packing" data-label="Packing">Packing</a>
                            </li>
                        </ul>
                        </div>

                        <div id="facility-orders-table-wrap"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('javascript')
    <script>
        (function () {
            var currentFacilityId = {{ (int) $facilityId }};
            var currentFinalStatus = {{ isset($finalStatus) ? (int) $finalStatus : -1 }};
            var currentProductionStage = @json($productionStage ?? '');
            var currentPage = 1;
            var tableWrap = $('#facility-orders-table-wrap');
            var responseCache = {};
            var activeRequest = null;
            var currentRequestKey = '';

            function renderTabLabel($el, label, count) {
                var safeLabel = $('<div/>').text(label || '').html();
                var safeCount = isNaN(count) ? 0 : count;
                $el.html(safeLabel + '<span class="tab-count">' + safeCount + '</span>');
            }

            function setActiveTab(facilityId) {
                $('#facility-tabs li').removeClass('active');
                $('#facility-tabs a[data-facility-id="' + facilityId + '"]').closest('li').addClass('active');
            }

            function loadOrders(facilityId, page) {
                var requestStage = currentFinalStatus === 0 ? currentProductionStage : '';
                var requestKey = [facilityId, currentFinalStatus, requestStage, page].join('|');

                if (responseCache[requestKey]) {
                    applyResponse(responseCache[requestKey]);
                    currentRequestKey = requestKey;
                    return;
                }

                if (currentRequestKey === requestKey) {
                    return;
                }

                currentRequestKey = requestKey;
                tableWrap.html('<div class="text-center" style="padding:20px;">Loading...</div>');

                if (activeRequest && activeRequest.readyState !== 4) {
                    activeRequest.abort();
                }

                activeRequest = $.ajax({
                    url: "{{ url('/admin/facility-wise-orders') }}",
                    method: 'POST',
                    data: {
                        _token: "{{ csrf_token() }}",
                        facility_id: facilityId,
                        final_status: currentFinalStatus,
                        production_stage: requestStage,
                        page: page
                    },
                    success: function (response) {
                        if (response && response.status === 'success') {
                            responseCache[requestKey] = response;
                            applyResponse(response);
                        } else {
                            tableWrap.html('<div class="alert alert-danger">Unable to load data.</div>');
                        }
                    },
                    error: function () {
                        tableWrap.html('<div class="alert alert-danger">Unable to load data.</div>');
                    }
                });
            }

            function applyResponse(response) {
                tableWrap.html(response.html || '');
                const table = tableWrap.find(".table");
                const emptyRows = table.find('tbody tr.empty-row').length;
                if(emptyRows === 0) {
                    table.DataTable({
                        "pageLength": 100,
                    });
                }
                updateStatusTabCounts(response.status_counts || {});
                updateFacilityTabCounts(response.facility_counts || {});
                updateStageTabCounts(response.stage_counts || {});
            }

            function toggleStageTabsByStatus() {
                if (currentFinalStatus === 0) {
                    $('#production-stage-wrap').show();
                } else {
                    currentProductionStage = '';
                    $('#stage-tabs li').removeClass('active');
                    $('#stage-tabs a[data-production-stage=""]').closest('li').addClass('active');
                    $('#production-stage-wrap').hide();
                }
            }

            function updateStatusTabCounts(counts) {
                $('#status-tabs a[data-final-status]').each(function () {
                    var $el = $(this);
                    var key = String(parseInt($el.data('final-status'), 10));
                    var label = $el.data('label') || $el.text();
                    var count = parseInt(counts[key], 10);
                    renderTabLabel($el, label, count);
                });
            }

            function updateFacilityTabCounts(counts) {
                $('#facility-tabs a[data-facility-id]').each(function () {
                    var $el = $(this);
                    var key = String(parseInt($el.data('facility-id'), 10));
                    var label = $el.data('label') || $el.text();
                    var count = parseInt(counts[key], 10);
                    renderTabLabel($el, label, count);
                });
            }

            function updateStageTabCounts(counts) {
                $('#stage-tabs a[data-production-stage]').each(function () {
                    var $el = $(this);
                    var key = String($el.data('production-stage') || '');
                    var label = $el.data('label') || $el.text();
                    var rawCount = key === '' ? counts['all'] : counts[key];
                    var count = parseInt(rawCount, 10);
                    renderTabLabel($el, label, count);
                });
            }

            $('#facility-tabs').on('click', 'a[data-facility-id]', function () {
                var facilityId = parseInt($(this).data('facility-id'), 10) || 0;
                if (facilityId === currentFacilityId && currentPage === 1) {
                    return;
                }
                currentFacilityId = facilityId;
                currentPage = 1;
                setActiveTab(currentFacilityId);
                loadOrders(currentFacilityId, currentPage);
            });

            $('#status-tabs').on('click', 'a[data-final-status]', function () {
                var finalStatus = parseInt($(this).data('final-status'), 10);
                if (isNaN(finalStatus)) {
                    finalStatus = -1;
                }
                if (finalStatus === currentFinalStatus && currentPage === 1) {
                    return;
                }
                currentFinalStatus = finalStatus;
                currentPage = 1;
                $('#status-tabs li').removeClass('active');
                $(this).closest('li').addClass('active');
                toggleStageTabsByStatus();
                loadOrders(currentFacilityId, currentPage);
            });

            $('#stage-tabs').on('click', 'a[data-production-stage]', function () {
                var productionStage = ($(this).data('production-stage') || '').toString();
                if (productionStage === currentProductionStage && currentPage === 1) {
                    return;
                }
                currentProductionStage = productionStage;
                currentPage = 1;
                $('#stage-tabs li').removeClass('active');
                $(this).closest('li').addClass('active');
                loadOrders(currentFacilityId, currentPage);
            });

            tableWrap.on('click', '.pagination a', function (e) {
                e.preventDefault();
                var href = $(this).attr('href') || '';
                var urlObj = new URL(href, window.location.origin);
                var page = parseInt(urlObj.searchParams.get('page') || '1', 10);
                currentPage = page;
                loadOrders(currentFacilityId, currentPage);
            });

            tableWrap.on('change', '.js-production-stage', function () {
                if($(this).val() === '') {
                    toastr.error('Please select a production stage.');
                    return;
                }
                var $el = $(this);
                var orderId = parseInt($el.data('order-id'), 10);
                var stage = $el.val();

                if (!orderId || !stage) {
                    return;
                }

                $el.prop('disabled', true);

                $.ajax({
                    url: "{{ url('/admin/facility-wise-orders') }}/" + orderId,
                    method: 'PUT',
                    data: {
                        _token: "{{ csrf_token() }}",
                        production_stage: stage
                    },
                    success: function (response) {
                        if (!response || response.status !== 'success') {
                            if (window.toastr) {
                                toastr.error('Unable to update production stage.');
                            }
                        } else if (window.toastr) {
                            toastr.success('Production stage updated.');
                        }
                    },
                    error: function () {
                        if (window.toastr) {
                            toastr.error('Unable to update production stage.');
                        }
                    },
                    complete: function () {
                        $el.prop('disabled', false);
                    }
                });
            });

            setActiveTab(currentFacilityId);
            toggleStageTabsByStatus();
            loadOrders(currentFacilityId, currentPage);
        })();
    </script>
@endsection

