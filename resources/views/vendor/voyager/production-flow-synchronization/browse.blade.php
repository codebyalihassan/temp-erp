@extends('voyager::master')

@php  $access = new App\Production(); @endphp
@can('browse', $access)
    @section('page_header')
        <style>
            .table {
                min-height: 20vh;
            }

            .tooltips {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
                color: red;
                font-weight: bold;
                font-style: italic;
            }

            .tooltips-no {
                position: relative;
                /*display: inline-block;*/
                /*border-bottom: 1px dotted black;*/
                color: #3e8a0d;
                font-weight: bold;
                font-style: italic;
            }

            .tooltips .tooltiptext {
                visibility: hidden;
                width: 400px;
                background-color: #555;
                color: #fff;
                text-align: center;
                border-radius: 6px;
                padding: 5px;

                /* Position the tooltip */
                position: absolute;
                z-index: 1;
                top: 100%;
                right: 50%;
                margin-left: -60px;
            }

            .tooltips:hover .tooltiptext {
                visibility: visible;
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }

                100% {
                    transform: rotate(360deg);
                }
            }

            .loading-spinner {
                display: inline-block;
                animation: spin 1s linear infinite;
            }

            .loading-spinner i {
                font-size: 24px;
                color: #007bff;
            }

            .task-status {
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .task-status i {
                font-size: 27px;
                font-weight: bold;

            }

            .task-status .task-completed {
                color: #2ecc71;
                cursor: default;

            }

            .task-action {
                transition: transform 0.25s ease, color 0.25s ease;
                color: red;
                cursor: pointer;
            }

            /* Hover */
            .task-action:hover {
                transform: scale(1.15);
            }

            /* Loading spinner */
            .task-loading {
                animation: spin 0.8s linear infinite;
                color: #0d6efd;
            }

            /* Animations */
            @keyframes spin {
                from {
                    transform: rotate(0deg);
                }

                to {
                    transform: rotate(360deg);
                }
            }
        </style>

        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-6" style="margin-bottom: 0px">
                    <p class="page-title" style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <i class="voyager-upload"></i>
                        Production Flow Synchronization
                    </p>
                </div>
            </div>


        </div>
    @stop

    @section('content')
        <div class="page-content browse container-fluid">
            <div class="row">
                <div class="col-md-12">

                    @php
                        $moduleLabels = [
                            'companies'             => ['label' => 'Companies',             'icon' => 'voyager-company'],
                            'customers'             => ['label' => 'Customers',             'icon' => 'voyager-users'],
                            'shipping_addresses'    => ['label' => 'Shipping Addresses',    'icon' => 'voyager-shipping'],
                            'categories'            => ['label' => 'Categories',            'icon' => 'voyager-file-text'],
                            'product'               => ['label' => 'Products',              'icon' => 'voyager-images'],
                            'materials'             => ['label' => 'Materials',             'icon' => 'voyager-box'],
                            'attributes'            => ['label' => 'Attributes',            'icon' => 'voyager-settings'],
                            'finishes'             => ['label' => 'Finishing',             'icon' => 'voyager-check'],
                            'directions'             => ['label' => 'Direction',             'icon' => 'voyager-compass'],
                            'label_types'           => ['label' => 'Label Types',           'icon' => 'voyager-tag'],
                            'shipment_services' => ['label' => 'UPS Shipment Services', 'icon' => 'voyager-ship'],
                            'users'                 => ['label' => 'Users',                 'icon' => 'voyager-people'],
                            'countries'             => ['label' => 'Countries',             'icon' => 'voyager-flag'],
                            'facilities'            => ['label' => 'Facilities',            'icon' => 'voyager-building'],
                            'die_boards'            => ['label' => 'Die Boards',            'icon' => 'voyager-building'],
                            'die_products'            => ['label' => 'Die Products',            'icon' => 'voyager-building'],
                        ];
                    @endphp

                    @foreach ($modules as $moduleName => $records)
                        @php
                            $meta    = $moduleLabels[$moduleName] ?? ['label' => ucwords(str_replace('_', ' ', $moduleName)), 'icon' => 'voyager-list'];
                            $collapseId = 'collapse-' . $moduleName;
                            $count   = count($records);
                            $cols    = $count > 0 ? array_keys((array) $records[0]) : [];
                        @endphp

                        <div class="panel panel-bordered" style="margin-bottom: 12px;">
                            {{-- Collapsible Header --}}
                            <div class="panel-heading"
                                 style="cursor:pointer; display:flex; align-items:center; justify-content:space-between; padding: 12px 18px; background:#f7f8fa; border-radius:4px;"
                                 data-toggle="collapse"
                                 data-target="#{{ $collapseId }}"
                                 aria-expanded="false">
                                <span style="font-size:15px; font-weight:600; color:#333;">
                                    <i class="{{ $meta['icon'] }}" style="margin-right:8px; color:#007bff;"></i>
                                    {{ $meta['label'] }}
                                    <span class="badge" style="background:#007bff; color:#fff; margin-left:8px; font-size:12px; border-radius:10px; padding:2px 9px;">
                                        {{ $count }} pending
                                    </span>
                                </span>
                                <div style="display: flex; align-items: center; gap: 15px;">
                                    @if ($count > 0)
                                        <button class="btn btn-xs btn-success sync-all-btn"
                                                data-module="{{ $moduleName }}"
                                                style="border-radius: 4px; font-weight: 700; padding: 4px 10px;">
                                            <i class="fa fa-refresh"></i> Sync All ({{ $count }})
                                        </button>
                                    @endif
                                    <i class="collapse-arrow fa fa-chevron-down" style="color:#888; transition:transform .25s;"></i>
                                </div>
                            </div>

                            {{-- Collapsible Body --}}
                            <div id="{{ $collapseId }}" class="collapse">
                                <div class="panel-body" style="padding:0;">
                                    @if ($count === 0)
                                        <div style="padding:18px 20px; color:#888; font-style:italic;">
                                            <i class="fa fa-check-circle" style="color:#2ecc71;"></i>
                                            All records are already synced.
                                        </div>
                                    @else
                                        <div class="table-responsive">
                                            <table class="table table-bordered table-striped table-hover" style="margin-bottom:0; font-size:13px;">
                                                <thead style="background:#eef2f7;">
                                                    <tr>
                                                        @foreach ($cols as $col)
                                                            <th style="white-space:nowrap; padding:8px 12px; text-transform:uppercase; font-size:11px; color:#555; letter-spacing:.5px;">
                                                                {{ str_replace('_', ' ', $col) }}
                                                            </th>
                                                        @endforeach
                                                        <th style="padding:8px 12px; font-size:11px; color:#555;">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($records as $row)
                                                        <tr>
                                                            @foreach ($cols as $col)
                                                                <td style="padding:7px 12px; vertical-align:middle;">
                                                                    @php $val = is_object($row) ? $row->$col : ($row[$col] ?? ''); @endphp
                                                                    @if ($col === 'image' && $val)
                                                                        <img src="https://erp.print247.us/storage/{{ $val }}"
                                                                             alt="img"
                                                                             style="height:40px; width:40px; object-fit:cover; border-radius:4px; border:1px solid #ddd;">
                                                                    @elseif (is_null($val) || $val === '')
                                                                        <span style="color:#bbb;">—</span>
                                                                    @else
                                                                        {{ $val }}
                                                                    @endif
                                                                </td>
                                                            @endforeach
                                                            <td style="padding:7px 12px; vertical-align:middle;">
                                                                <button class="btn btn-xs btn-primary sync-single-btn"
                                                                        data-module="{{ $moduleName }}"
                                                                        data-id="{{ is_object($row) ? $row->id : $row['id'] }}"
                                                                        title="Sync this record">
                                                                    <i class="fa fa-refresh"></i> Sync
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach

                </div>
            </div>
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
<script>
    $(document).ready(function () {

        // Rotate chevron on collapse toggle
        $(document).on('click', '[data-toggle="collapse"]', function () {
            var $arrow = $(this).find('.collapse-arrow');
            var target = $(this).data('target');
            var isOpen = $(target).hasClass('in');
            $arrow.css('transform', isOpen ? 'rotate(0deg)' : 'rotate(180deg)');
        });

        // Sync All (per-module panel header) button
        $(document).on('click', '.sync-all-btn', function (e) {
            e.stopPropagation(); // Prevent panel collapse
            var $btn   = $(this);
            var module = $btn.data('module');
            syncModule(module, $btn);
        });

        // Sync single row button
        $(document).on('click', '.sync-single-btn', function () {
            var $btn   = $(this);
            var module = $btn.data('module');
            var id     = $btn.data('id');
            syncModule(module, $btn, id);
        });

        function syncModule(module, $btn, id) {
            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Syncing...');

            $.ajax({
                url: '/admin/production-flow-synchronization',
                type: 'POST',
                data: {
                    _token: '{{ csrf_token() }}',
                    action: 'sync',
                    module: module,
                    id: id || null
                },
                success: function (res) {
                    if (res && res.success) {
                        toastr.success(res.message || 'Synced successfully!');
                        setTimeout(function () { location.reload(); }, 800);
                    } else {
                        toastr.error(res.message || 'Sync failed.');
                        $btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Sync');
                    }
                },
                error: function (xhr) {
                    var msg = xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Server error.';
                    toastr.error(msg);
                    $btn.prop('disabled', false).html('<i class="fa fa-refresh"></i> Sync');
                }
            });
        }

    });
</script>
@stop
