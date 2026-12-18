@extends('voyager::master')
@php  $browse = new \App\QueryShipmentCost(); @endphp
@can('browse',$browse)
    @section("css")
        <style>
            .input-pak {
                background: #ddeedd !important;
            }
            .input-china {
                background: #fcdddd !important;
            }

            .input-usa {
                background: #dff3f9 !important;
            }

            .btn {
                font-size: 12px !important;
                padding: 3px 10px !important;
                margin: 0 !important;
            }
            td, th{
                text-align: center !important;
            }
            td.text{
                font-weight: bold !important;
            }

            input::-webkit-outer-spin-button,
            input::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .rmb-rate {
                display: inline-block;
                min-width: 90px;
                padding: 4px 8px;
                background: #f3f4f6;
                border: 1px solid #d1d5db;
                border-radius: 4px;
                color: #374151;
                font-weight: 600;
            }
        </style>
    @endsection

    @section('page_header')
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Query Shipment Cost
                </p>
                <a href="{{url('admin/ups-shipment-services/create')}}" class="btn btn-success btn-add-new">
                    <i class="voyager-plus"></i> <span>Add New</span>
                </a>
                <button type="button" id="exportCurrentTabExcel" class="btn btn-info btn-add-new" style="margin-left: 6px !important;">
                    <i class="voyager-download"></i> <span>Export Excel</span>
                </button>
            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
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

        <div class="row">
            <div class="col-md-12">
                <div class="panel panel-bordered">
                    <div class="panel-body">
                        <ul class="nav nav-tabs" id="myTab"
                            style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;border-radius: 25px;box-shadow: 0px 2px 4px rgba(0, 0, 0, 0.25)">
                            @foreach($countries as $country)
                                <li class="@if($country=="Pak") active @endif" style="margin-right: 10px;">
                                    <a data-toggle="tab" href="#country-{{$country}}"
                                       style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                        {{$country}}
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="tab-content">
                            @foreach($countries as $country)
                                <div id="country-{{$country}}"
                                     data-country="{{$country}}"
                                     class="tab-pane @if($country=="Pak") active @endif fade in">
                                    <ul class="nav nav-tabs" id="myTab1"
                                        style="display: flex; justify-content: center; background-color: #f1f1f1; padding: 10px;">
                                        @foreach($query_shipments as $key => $query_shipment)
                                            <li class="@if($key == 0) active @endif"
                                                style="margin-right: 10px;">
                                                <a data-toggle="tab" href="#{{$country}}-{{$key}}"
                                                   style="color: #333; font-weight: bold; text-decoration: none; padding: 10px; border-radius: 5px;">
                                                    {{$query_shipment->service}}<span
                                                        style="background-color: #ccc; color: #fff; padding: 2px 5px; margin-left: 5px;"> ({{$query_shipment->shipmentCosts->count()}})</span>
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                    <div class="tab-content">
                                        @foreach($query_shipments as $key => $query_shipment)
                                            <div id="{{$country}}-{{$key}}"
                                                 data-service-id="{{$query_shipment->id}}"
                                                 data-service-name="{{$query_shipment->service}}"
                                                 class="tab-pane @if($key == 0) active @endif fade in">
                                                <table class="table table-hover">
                                                    <thead>
                                                    <tr>
                                                        <th>From</th>
                                                        <th>To</th>
                                                        <th>Rate</th>
                                                        <th>RMB Rate</th>
                                                        <th>Action</th>
                                                    </tr>
                                                    </thead>
                                                    <tbody>
                                                    @foreach($query_shipment->shipmentCosts as $cost)
                                                        @php($rateColumn = strtolower($country)."_total")
                                                        @php($value = round($cost[$rateColumn],3) ?? 0)
                                                        @php($rmbRate = round(((float) $value) * 6.67, 3))
                                                        <tr>
                                                            <td class="text">{{$cost->from}} {{strtoupper($cost->unit_type)}}</td>
                                                            <td class="text">{{$cost->to}} {{strtoupper($cost->unit_type)}}</td>
                                                            <td>
                                                                <input onchange="showSaveBtn(this); updateRmbRate(this);"
                                                                       oninput="updateRmbRate(this)"
                                                                       onwheel="this.blur()" step="any" type="number"
                                                                       name="{{$rateColumn}}"
                                                                       value="{{$value}}"
                                                                       data-actual-value="{{$value}}"
                                                                       class="input-{{strtolower($country)}} rate-input"
                                                                />
                                                            </td>
                                                            <td>
                                                                <span class="rmb-rate">{{$rmbRate}}</span>
                                                            </td>
                                                            <td>
                                                                <button type="button" data-id="{{$cost->id}}"
                                                                        class="saveBtn btn btn-success hide hide hide">
                                                                    Save
                                                                </button>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endsection
@else
    @dd("here")
@endcan
@section('javascript')
    <script>
        $('.table').DataTable({
            "order": false,
            "pageLength": 100
//                "order": [[ 3, "desc" ]]
        });

        $(document).on("click", ".saveBtn", function () {
            const data = {_token: csrfToken};
            const TR = this.closest("tr");
            const inputs = TR.querySelectorAll("input");
            inputs.forEach(input => {
                data[input.name] = input.value;
            })
            $.ajax({
                type: "POST",
                url: `${baseURL}/admin/query-shipment-costs/${this.dataset.id}/update-rate`,
                data: data,
                success: function (response) {
                    if (response.status) {
                        toastr.success(response.message);
                        updateActualValues(TR);
                        TR.querySelector(".saveBtn").classList.add("hide");
                    } else {
                        toastr.error(response.message);
                    }
                }
            })
        })

        const RMB_CONVERSION_RATE = 6.67;

        function updateRmbRate(input) {
            const TR = input.closest("tr");
            const rmbEl = TR.querySelector(".rmb-rate");
            if (!rmbEl) return;
            const rate = parseFloat(input.value);
            rmbEl.textContent = Number.isFinite(rate)
                ? (Math.round(rate * RMB_CONVERSION_RATE * 1000) / 1000).toFixed(3)
                : '0.000';
        }

        function showSaveBtn(input) {
            const TR = input.closest("tr");
            const saveBtn = TR.querySelector(".saveBtn");
            const inputs = TR.querySelectorAll("input.rate-input");
            let show = false;
            inputs.forEach(input => {
                if (input.value !== input.dataset.actualValue) {
                    show = true;
                    return false;
                }
            })
            show ? saveBtn.classList.remove("hide") : saveBtn.classList.add("hide");
        }
        function updateActualValues(TR) {
            const inputs = TR.querySelectorAll("input.rate-input");
            inputs.forEach(input => {
                input.dataset.actualValue = input.value;
            })
        }

        $('#exportCurrentTabExcel').on('click', function () {
            const countryPane = document.querySelector('.panel-body > .tab-content > .tab-pane.active');
            if (!countryPane) {
                toastr.error('No country tab selected.');
                return;
            }

            const servicePane = countryPane.querySelector('.tab-content > .tab-pane.active');
            if (!servicePane) {
                toastr.error('No service tab selected.');
                return;
            }

            const country = countryPane.dataset.country || 'Pak';
            const serviceId = servicePane.dataset.serviceId || '';
            if (!serviceId) {
                toastr.error('Service not found for export.');
                return;
            }

            const url = `${baseURL}/admin/query-shipment-costs-export?country=${encodeURIComponent(country)}&service_id=${encodeURIComponent(serviceId)}`;
            window.location.href = url;
        });
    </script>
@stop
