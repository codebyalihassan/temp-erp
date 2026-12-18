@extends('voyager::master')
@php  $access = new App\Models\Invoice(); @endphp
@can('browse',$access)
    @section('css')
        <style>
            .color {
                color: red;
            }

            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;
            }

            label {
                color: black;
            }

            .chk {
                width: 12%;
                font-size: 9px;
            }

            .panel-body .select2-selection {
                border: 1px solid black;
            }

            .form-control {
                color: #76838f;
                background-color: #fff;
                background-image: none;
                border: 1px solid black;
                border-radius: 0px;
            }

            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px 6px 7px;
            }

            #errmsg {
                color: red;
                position: absolute;
            }

            input[type="number"]::-webkit-outer-spin-button, input[type="number"]::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .table-striped {
                background: #f7f7f7 !important;
            }

            .row > [class*=col-] {
                margin-bottom: 0px !important;
            }

            .row {
                margin-right: 0px !important;
                margin-left: 0px !important;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Request Change Shipment @if(@$requestChangeShipment)<span class="text-{{$statusColor}}"> / {{$status}}</span>@endif
        </p>
        @if(@$requestChangeShipment && $requestChangeShipment->status == 0)
            <button class="btn btn-danger " onclick="handleRejectRequestChangeShipment('{{$requestChangeShipment->id}}')">
                <span>Reject</span>
            </button>
            @if(checkUserRoles("admin"))
            <a href="{{url("admin/request-change-shipments/{$requestChangeShipment->id}/edit")}}" class="btn btn-success " >
                <span>Edit</span>
            </a>
            @endif
        @endif
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form id="estimate-form"
                              action="{{url("admin/invoices/{$invoice->id}/request-change-shipment-store")}}"
                              method="POST">
                            @csrf
                            <div class="panel-body">
                                <legend>Request Change Shipment</legend>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Customer Invoice#:<span
                                                    class="color">*</span></label>
                                            <h4>{{$invoice->inv_ref}}</h4>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking iD:<span
                                                    class="color">*</span></label>
                                            <div>
                                                @php
                                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($invoice->querymain->order_ref  , "C128",2,50) . '" alt="barcode"   />';
                                                @endphp
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Select Customer:<span
                                                    class="color">*</span></label>
                                            <select class="form-control select2" disabled>
                                                <option style="white-space: pre;">{{$invoice->customer->company_name}}
                                                    &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$invoice->customer->address}}
                                                    , {{$invoice->customer->city}}, {{$invoice->customer->state}}
                                                    , {{$invoice->customer->zipcode}} )
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Select Ship Tos:<span
                                                    class="color">*</span></label>
                                            &nbsp;&nbsp; <label style="margin-bottom: 0px"></label>
                                            <select class="form-control select2 " required name="ship_to" disabled>
                                                <option>{{$invoice->customer_ship_to->company_name}}
                                                    &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp
                                                    ({{$invoice->customer_ship_to->address}}
                                                    , {{$invoice->customer_ship_to->city}}
                                                    , {{$invoice->customer_ship_to->state}}
                                                    , {{$invoice->customer_ship_to->zipcode}} )
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

{{--                                @dd(date("m/d/Y",strtotime($invoice->date)))--}}
                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="name"> Date:<span class="color">*</span></label>
                                            <input type="text" value="{{date("m/d/Y",strtotime($invoice->date))}}"
                                                   class="form-control" readonly>
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Sale Person:<span
                                                    class="color">*</span></label>
                                            <input type="text" class="form-control" value="{{$invoice->sale_person}}"
                                                   readonly>
                                        </div>
                                    </div>


                                    @php
                                        $banks=\App\Bank::where("active",1)->get();
                                    @endphp
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Banks:<span
                                                    class="color">*</span></label>
                                            &nbsp;&nbsp; <label style="margin-bottom: 0px"></label>
                                            <select class="form-control select2 " required name="bank" disabled>
                                                @foreach(@$banks as $bank)
                                                    <option value="{{$bank->id}}">{{$bank->name}}  </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label for="name" class="font-weight-bold"> Add Payment Terms:<span
                                                    class="color">*</span></label>
                                            <textarea type="text" class="form-control form-control-sm" rows="2"
                                                      @if(@$requestChangeShipment) readonly @endif
                                                      name="payment_terms">{{@$invoice->payment_terms}}</textarea>

                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <table class="table table-striped table-bordered" id="myTable">
                                            <thead>
                                            <tr>
                                                <th width="60%">Description</th>
                                                <th>Qty</th>
                                                <th>Price {{$invoice->customer->currency->symbol}}</th>
                                                <th>Shipment</th>

                                                <th>Line Total</th>
                                                <th>Action</th>

                                            </tr>
                                            </thead>
                                            <tbody id="acc_table">
                                            @foreach($invoice->estimate_detail as $detail)
                                                <tr>
                                                    <td>
                                                        <input type="text" readonly class="form-control"
                                                               value="{{$detail->heading}}" autocomplete="off"
                                                               placeholder="Enter heading">
                                                        <textarea readonly rows="4" class="form-control"
                                                                  placeholder="Enter Detail">{{$detail->detail}}</textarea>
                                                    </td>
                                                    <td>
                                                        <input readonly type="number" step="any" required
                                                               class="form-control qty"
                                                               value="{{$detail->unit_quantity}}"
                                                               placeholder="Enter Quantity">
                                                    </td>
                                                    <td>
                                                        <input type="number" readonly min="0" step="any"
                                                               class="form-control unit_price"
                                                               value="{{$detail->unit_price}}"
                                                               placeholder="Enter Unit Price">
                                                    </td>
                                                    <td>

                                                        <label>Air Percentage:</label>
                                                        <input type="number" step="any" min="0" max="100" required
                                                               @if(@$requestChangeShipment) readonly @endif
                                                               class="form-control air_percentage"
                                                               placeholder="Enter Air Percentage (%)"
                                                               name="details[{{$detail->id}}][air]"
                                                               value="{{@$percentage[$detail->id]['air']}}"
                                                               oninput="validatePercentages(this)">

                                                        <label>Ocean Percentage:</label>
                                                        <input type="number" step="any" min="0" max="100" required
                                                               @if(@$requestChangeShipment) readonly @endif
                                                               class="form-control ocean_percentage"
                                                               placeholder="Enter Ocean Percentage (%)"
                                                               name="details[{{$detail->id}}][ocean]"
                                                               value="{{@$percentage[$detail->id]['ocean']}}"
                                                               oninput="validatePercentages(this)">
                                                    </td>
                                                    <td>
                                                        <input type="number" step="any" readonly
                                                               class="form-control line_total"
                                                               value="{{$detail->line_total}}" placeholder="Line Total">
                                                    </td>
                                                    <td>
                                                    </td>

                                                </tr>
                                            @endforeach
                                            </tbody>
                                            <tr>
                                                <td><h4 class="float-right">Sub Total</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td></td>
                                                <td><input readonly class="form-control"
                                                           value="{{$invoice->estimate_detail->sum('line_total')}}">
                                                </td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Shipping Rate</h4></td>
                                                <td><input style="display: none" type="number" readonly
                                                           class="form-control" placeholder="0.00%"></td>
                                                <td></td>
                                                <td></td>

                                                <td><input class="form-control" readonly name="tax" value=""></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Discount</h4></td>
                                                <td><input type="number" readonly class="form-control" value=""
                                                           placeholder="0.00"></td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control" readonly value=""></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Total</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control" readonly
                                                           value="{{$invoice->estimate_detail->sum('line_total')}}">
                                                </td>
                                                <td>$</td>
                                            </tr>

                                        </table>
                                    </div>
                                </div>
                                @if(!@$requestChangeShipment)

                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-success">Submit</button>

                                </div>
                                @endif
                            </div>
                        </form>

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


        document.addEventListener("mousewheel", function (event) {
            if (document.activeElement.type === "number") {
                document.activeElement.blur();
            }
        });



    </script>
    <script>
        function validatePercentages(input) {
            const row = input.closest('tr'); // Get the parent row
            const airInput1 = row.querySelector('.air_percentage');
            const oceanInput1 = row.querySelector('.ocean_percentage');

            let airValue1 = parseFloat(airInput1.value) || 0;
            let oceanValue1 = parseFloat(oceanInput1.value) || 0;

            if (input.classList.contains('ocean_percentage')) {
                if (oceanValue1 > 100) {
                    input.value = input.value.slice(0, -1);
                    return; // Stop further execution if the limit is exceeded

                } else {
                    airInput1.value = 100 - oceanValue1;
                }
            } else if (input.classList.contains('air_percentage')) {
                if (airValue1 > 100) {
                    input.value = input.value.slice(0, -1);
                    return; // Stop further execution if the limit is exceeded

                } else {
                    oceanInput1.value = 100 - airValue1;
                }
            }
        }

        document.querySelector('#estimate-form').addEventListener('submit', function (event) {
            const rows = document.querySelectorAll('tr');
            let allValid = true;

            // Check each row
            rows.forEach(row => {
                const airInput = row.querySelector('.air_percentage');
                const oceanInput = row.querySelector('.ocean_percentage');
                if (!airInput || !oceanInput) return;

                let airValue = parseFloat(airInput.value) || 0;
                let oceanValue = parseFloat(oceanInput.value) || 0;

                // If any row doesn't add up to 100, set allValid to false
                if (airValue + oceanValue !== 100) {
                    allValid = false;
                }
            });

            // Prevent form submission if any row doesn't add up to 100
            if (!allValid) {
                alert('Percentages must add up to 100% for each row.');
                event.preventDefault(); // Prevent form submission
            }
        });


    </script>

@stop

