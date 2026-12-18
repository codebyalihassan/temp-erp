@extends('voyager::master')

@php  @$UsShipmentTracking=App\Models\UsShipmentTracking::first(); @endphp
@can('browse',@$UsShipmentTracking)

    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="padding-bottom: 0px">
                <div class="col-md-9" style="margin-bottom: 0px">
                    <p class="page-title">
                        <i class="voyager-news"></i>
                        SHIPMENT TRACKING
                    </p>
                    @can('add',@$UsShipmentTracking)
                        <a href="{{url('/admin/us-shipment-tracking/create')}}" class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>Add Shipment Detail</span>
                        </a>


                        <a href="{{ url('/admin/us-shipment-tracking?' . http_build_query(array_filter(array_merge(request()->except('reload'), ['reload' => 1])))) }}"
                           class="btn btn-success btn-add-new">
                            <i class="voyager-plus"></i> <span>Refresh</span>
                        </a>

                    @endcan


                </div>
                <div class="col-md-3" style="margin-bottom: 0px">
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
        <div class="modal fade" id="createModal" role="dialog">
            <div class="modal-dialog">

                <!-- Modal content-->
                <div class="modal-content">
                    <div class="modal-header" style="background-color:#62cd71;color:#fff;">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title"><i class="voyager-person"></i>&nbsp;Select Customer</h4>
                    </div>
                    <div class="modal-footer" style="text-align: left;">

                        <form action="{{url('admin/job-cards/create')}}" method="get">

                            <div class="row" style="margin-bottom: 10px" id="">
                                <div class="col-md-12">
                                    <label for="customer_id" class="font-weight-bold">Customers: <span
                                            class="color">*</span></label>
                                    <select name="customer_id" required id="customer_id" class="form-control select2">
                                        <option value="">Select One:</option>
                                        {{--                                    @foreach($customers as $customer)--}}
                                        {{--                                        <option value="{{$customer->id}}">{{$customer->company_name}}</option>--}}
                                        {{--                                    @endforeach--}}
                                    </select>
                                </div>
                            </div>
                            <div class="row" style="margin-bottom: 20px">
                                <div class="col-md-12">
                                    <label for="combination_id">Combinations</label>
                                    <select name="combination_id" required id="combination_id"
                                            class="form-control select2">
                                        <option value="">Select Customer</option>
                                    </select>
                                </div>
                            </div>


                            <button type="submit" class="btn btn-default pull-right"
                                    style="background-color:#62cd71 ; color:#fff; ">Go!
                            </button>
                            <button type="button" class="btn btn-default pull-right" data-dismiss="modal">Close</button>

                        </form>
                    </div>
                </div>

            </div>
        </div>
    @stop


    @section('content')
        <style>
            body {
                font-family: Arial;
            }

            /* Style the tab */
            .tab {
                overflow: hidden;
                border: 1px solid #ccc;
                background-color: #f1f1f1;
            }

            /* Style the buttons inside the tab */
            .tab button {
                background-color: inherit;
                float: left;
                border: none;
                outline: none;
                cursor: pointer;
                padding: 14px 16px;
                transition: 0.3s;
                font-size: 17px;
            }

            /* Change background color of buttons on hover */
            .tab button:hover {
                background-color: #ddd;
            }

            /* Create an active/current tablink class */
            .tab button.active {
                background-color: #ccc;
            }

            /* Style the tab content */
            .tabcontent {
                display: none;
                padding: 6px 12px;
                border: 1px solid #ccc;
                border-top: none;
            }

            /* Style the close button */
            .topright {
                float: right;
                cursor: pointer;
                font-size: 28px;
            }

            .topright:hover {
                color: red;
            }

            .row > [class*=col-] {
                margin-bottom: 0px;
            }

            .voyager .nav-tabs > li.active > a:hover {
                background-color: #f4f4f4;
                color: #62a8ea;
            }
        </style>
        <div class="page-content browse container-fluid">


            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <div class="panel-body">

                            <form method="get" action="{{ url('admin/us-shipment-tracking') }}" id="shipment-tracking-filters"
                                  style="margin-bottom: 15px; padding: 12px 10px; background: #f7f9fb; border: 1px solid #e5e9ef; border-radius: 4px;">
                                <div class="row" style="display: flex; flex-wrap: wrap; align-items: flex-end;">
                                    <div class="col-md-3" style="margin-bottom: 8px;">
                                        <label for="customer_id" style="font-weight: 600;">Customer</label>
                                        <select name="customer_id" id="customer_id" class="form-control select2">
                                            <option value="">All Customers</option>
                                            @foreach($customers ?? [] as $customer)
                                                <option value="{{ $customer->id }}" @if((string)($customerId ?? '') === (string)$customer->id) selected @endif>
                                                    {{ $customer->company_name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2" style="margin-bottom: 8px;">
                                        <label for="date_filter" style="font-weight: 600;">Date Range</label>
                                        <select name="date_filter" id="date_filter" class="form-control"
                                                onchange="toggleShipmentCustomDates()">
                                            @php $namedMonthKeys = array_keys(dateFilterNamedMonths()); @endphp
                                            @foreach(array_keys(dateFilters()) as $filter)
                                                @continue(in_array($filter, $namedMonthKeys, true))
                                                <option value="{{ $filter }}" @if(($dateFilter ?? 'last_3_month') === $filter) selected @endif>
                                                    {{ ucwords(str_replace('_', ' ', $filter)) }}
                                                </option>
                                            @endforeach
                                            <option value="custom" @if(($dateFilter ?? '') === 'custom') selected @endif>Custom</option>
                                            @foreach($namedMonthKeys as $filter)
                                                <option value="{{ $filter }}" @if(($dateFilter ?? '') === $filter) selected @endif>
                                                    {{ ucwords(str_replace('_', ' ', $filter)) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-2 shipment-custom-dates" style="margin-bottom: 8px; {{ ($dateFilter ?? '') === 'custom' ? '' : 'display:none;' }}">
                                        <label for="date_from" style="font-weight: 600;">From</label>
                                        <input type="date" name="date_from" id="date_from" class="form-control"
                                               value="{{ ($dateFilter ?? '') === 'custom' ? request('date_from', isset($dateFrom) ? \Carbon\Carbon::parse($dateFrom)->format('Y-m-d') : '') : '' }}">
                                    </div>
                                    <div class="col-md-2 shipment-custom-dates" style="margin-bottom: 8px; {{ ($dateFilter ?? '') === 'custom' ? '' : 'display:none;' }}">
                                        <label for="date_to" style="font-weight: 600;">To</label>
                                        <input type="date" name="date_to" id="date_to" class="form-control"
                                               value="{{ ($dateFilter ?? '') === 'custom' ? request('date_to', isset($dateTo) ? \Carbon\Carbon::parse($dateTo)->format('Y-m-d') : '') : '' }}">
                                    </div>
                                    <div class="col-md-2" style="margin-bottom: 8px;">
                                        <label for="ship_via" style="font-weight: 600;">Ship Via</label>
                                        <select name="ship_via" id="ship_via" class="form-control">
                                            <option value="">All</option>
                                            @foreach($shipViaOptions ?? [] as $via)
                                                <option value="{{ $via }}" @if(($shipVia ?? '') === $via) selected @endif>
                                                    {{ strtoupper($via) }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3" style="margin-bottom: 8px;">
                                        <label for="search" style="font-weight: 600;">Search</label>
                                        <input type="text" name="search" id="search" class="form-control"
                                               placeholder="Tracking / Packing / Reference"
                                               value="{{ $search ?? '' }}">
                                    </div>
                                    <div class="col-md-2" style="margin-bottom: 8px;">
                                        <button type="submit" class="btn btn-primary" style="margin-top: 22px;">
                                            <i class="voyager-search"></i> Filter
                                        </button>
                                        <a href="{{ url('admin/us-shipment-tracking') }}" class="btn btn-default" style="margin-top: 22px;">
                                            Clear
                                        </a>
                                    </div>
                                </div>
                            </form>

                            <ul class="nav nav-tabs" id="myTab">
                                @foreach($shipmentTabs as $tab => $shipments)
                                    <li class="@if($tab == "all") active @endif">
                                        <a data-toggle="tab" href="#{{$tab}}">{{ucwords(str_replace("_"," ",$tab))}} ({{number_format(count($shipments))}})</a>
                                    </li>
                                @endforeach


                            </ul>
                            <div class="tab-content">
                                @foreach($shipmentTabs as $tab => $shipments)
                                    <div id="{{$tab}}" class="tab-pane fade in @if($tab == "all") active @endif">
                                        <div class="table-responsive">
                                            <table class="table table-hover">
                                                <thead>
                                                <tr>
                                                    <th>Customer Name</th>
                                                    <th>Ship Via</th>
                                                    <th>Service Type</th>
                                                    <th>Tracking Number</th>
                                                    <th>Packing Lists</th>
                                                    <th>Reference</th>
                                                    <th>No of Packages</th>
                                                    <th>Pending Pieces</th>
                                                    <th>Ship Date</th>
                                                    <th>Delivery Date</th>
                                                    <th width="30">Status</th>
                                                    <th class="actions text-right">{{ __('voyager::generic.actions') }}</th>
                                                </tr>
                                                </thead>
                                                <tbody>
                                                @foreach($shipments as $shipment)
                                                    @php
                                                        $id = $shipment->id;
                                                        $ship_via = isset($shipment->ship_via) ? $shipment->ship_via : $shipment->type;
                                                        $type =$shipment->type;
                                                        $status = $shipment->status;
                                                        $tracking_number = $shipment->tracking_number;
                                                        $no_of_packages = $shipment->no_of_packages;
                                                    @endphp
                                                    <tr>
                                                        <td>{{$shipment->company_name}}</td>
                                                        <td>{{strtoupper($ship_via ?? "")}}</td>
                                                        <td>{{ $shipment->service_type ?? '' }}</td>
                                                        <td>
                                                            <span
                                                                style="font-size: 15px; font-weight: bolder">{{$tracking_number}}</span>
                                                        </td>
                                                        <td>
                                                            <span style="font-size: 13px;">{{ $shipment->packing_refs_label ?? '—' }}</span>
                                                        </td>
                                                        <td>
                                                            <span
                                                                style="font-size: 15px; font-weight: bolder">{{$shipment->refrence}}</span>
                                                        </td>
                                                        <td>{{$no_of_packages}}</td>
                                                        <td>{{$shipment->pending_pieces}}</td>
                                                        <td>
                                                            @if(@$shipment->ship_date)
                                                                {{date('m-d-Y', strtotime($shipment->ship_date))}}
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($shipment->delivery_date && $status == 3)
                                                                {{date('m-d-Y', strtotime($shipment->delivery_date))}}
                                                            @endif
                                                        </td>
                                                        <td>{!! $shipment->status_html !!}</td>
                                                        <td class="no-sort no-click text-right" id="bread-actions">
                                                            <div class="btn-toolbar">
                                                                <a href='{{url("admin/us-shipment-tracking/$id/edit")}}'
                                                                   class="btn btn-primary pull-right des"
                                                                   style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                    <i class="voyager-edit"></i> <span></span>
                                                                </a>
                                                                @if($status != -1)
                                                                    @if($type == 'dhl')
                                                                        <a href='{{url("admin/us-shipment-tracking/$tracking_number")}}'
                                                                           class="btn btn-warning pull-right des"
                                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                            <i class="voyager-eye"></i> <span></span>
                                                                            <a target="_blank"
                                                                               href='https://tracking.print247.us/Tracking1/?id=PRT-{{1087544+$id}}-{{$no_of_packages}}'
                                                                               class="btn btn-warning pull-right des"
                                                                               style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                                <i class="fa fa-link"></i> <span></span>
                                                                            </a>
                                                                        </a>
                                                                    @elseif($type == 'ups')
                                                                        <a href='{{url("admin/us-shipment-tracking/$tracking_number")}}'
                                                                           class="btn btn-success pull-right des"
                                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px;">
                                                                            <i class="voyager-eye"></i> <span></span>
                                                                        </a>
                                                                        <a href='{{url("admin/ups-tracking-details/$tracking_number")}}'
                                                                           class="btn btn-info pull-right des"
                                                                           title="View Single"
                                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px;">
                                                                            <i class="voyager-list"></i> <span>View Single</span>
                                                                        </a>

                                                                        <a target="_blank"
                                                                           href='https://tracking.print247.us/Tracking1/?id=PRT-{{1087544+$id}}-{{$no_of_packages}}'
                                                                           class="btn btn-warning pull-right des"
                                                                           style="text-decoration: none; font-size: 12px;padding: 5px 7px">
                                                                            <i class="fa fa-link"></i> <span></span>
                                                                        </a>
                                                                        <button type="button"
                                                                                class="btn btn-dark pull-right "
                                                                                style="text-decoration: none; font-size: 12px;padding: 5px 7px;"
                                                                                onclick="copyText('https://tracking.print247.us/Tracking1/?id=PRT-{{1087544+$id}}-{{$no_of_packages}}')"
                                                                                id="copy"><i
                                                                                class="fa-solid fa-copy"></i></button>
                                                                    @endif
                                                                @endif
                                                                @if(Auth::user()->hasRole('admin'))

                                                                    <form
                                                                        onsubmit="return confirm('Are you sure to want to delete it?')"
                                                                        method="post"
                                                                        action="{{route('voyager.us-shipment-tracking.destroy',$id)}}">
                                                                        @csrf
                                                                        <button type="submit"
                                                                                style="text-decoration: none;padding: 5px 7px; margin-top: 6px;   color: white;background: #f9212a;font-size: 12px;"
                                                                                class=" pull-right">
                                                                            <i class="voyager-trash"></i> <span> </span>
                                                                        </button>
                                                                        @method("DELETE")
                                                                    </form>
                                                                @endif
                                                            </div>

                                                        </td>
                                                    </tr>
                                                @endforeach
                                                </tbody>
                                            </table>
                                        </div>

                                    </div>
                                @endforeach
                            </div>
                        </div>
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
                        $('.table').DataTable({
                            "order": false,
                            "pageLength": 25
                        });
                        if ($('#customer_id').hasClass('select2')) {
                            $('#customer_id').select2({width: '100%'});
                        }
                    });

                    function toggleShipmentCustomDates() {
                        var isCustom = document.getElementById('date_filter').value === 'custom';
                        document.querySelectorAll('.shipment-custom-dates').forEach(function (el) {
                            el.style.display = isCustom ? '' : 'none';
                        });
                    }

                    function copyText(copyText) {
                        navigator.clipboard.writeText(copyText);
                        toastr.success('Copied to clip board')
                    }
                </script>

    @stop
