@extends('voyager::master')
@php
    $jobcardss = \App\Models\UsEstimateInvoice::first();
    if ($jobcardss == null) {
        $jobcardss = App\Models\ExpenseHead::first();
    }
@endphp

@can('add',$jobcardss)
    @section('css')
        <style>
            /* Base Styles */
            .color { color: red; }
            .product-history-panel{
                display: none !important;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid #ddd;
                border-radius: 4px;
            }
            label { color: black; font-weight: 500; }
            .chk { width: 12%; font-size: 9px; }
            .form-control {
                color: #76838f;
                background-color: #fff;
                border: 1px solid #ddd;
                border-radius: 4px;
                font-size: 14px;
            }
            .btn_set {
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px;
            }
            .qtyss { color: green; }
            .table-striped { background: #f7f7f7 !important; }

            /* Table Responsive Container */
            .table-container {
                overflow-x: hidden;
                -webkit-overflow-scrolling: touch;
                margin: 15px 0;
            }

            /* Table Styles */
            table {
                min-width: 800px;
                width: 100%;
            }
            th, td {
                padding: 12px 8px !important;
                vertical-align: middle !important;
                font-size: 13px;
            }
            th { background: #f8f9fa !important; }

            /* Shipping Cost Groups */
            .cost-group {
                background: #fff;
                border: 1px solid #eee;
                border-radius: 4px;
                padding: 8px;
                margin: 4px 0;
            }
            .cost-group span {
                display: block;
                font-size: 12px;
                color: #666;
                margin-bottom: 4px;
            }

            /* Mobile Styles */
            @media (max-width: 768px) {
                .panel-body { padding: 15px; }

                .form-control { font-size: 16px !important; }

                .table-container {
                    margin: 10px -15px;
                    width: calc(100% + 30px);
                }

                td:nth-child(6),
                td:nth-child(7),
                td:nth-child(8),
                td:nth-child(9) {
                    min-width: 180px;
                }

                .percentage-group {
                    display: flex;
                    gap: 8px;
                }
                .air-percentage,
                .ocean-percentage {
                    flex: 1;
                }

                .btn { width: 100%; margin: 10px 0; }

                .cost-group {
                    padding: 6px;
                    margin: 3px 0;
                }
                .cost-group span {
                    font-size: 11px;
                    margin-bottom: 2px;
                }
            }

            @media (max-width: 480px) {
                td:nth-child(5),
                th:nth-child(5) {
                    display: none;
                }

                .flatship { font-size: 12px; }

                table { font-size: 12px; }

                .form-control { padding: 6px 8px; }
            }

            /* Print Styles */
            @media print {
                .hidden-print {
                    display: none !important;
                }

                table {
                    min-width: auto;
                    width: 100%;
                }

                th, td {
                    padding: 8px !important;
                    font-size: 12px;
                }
            }
            .product-history-panel{
                display: none !important;
            }


        </style>
    @stop

    @section('page_header')
        <div class="container-fluid">
            <div class="row" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px;">
                <h1 class="page-title" style="margin:0;">
                    <i class="voyager-documentation"></i> Ship Rate
                </h1>
                <div class="hidden-print">
                    @include('vendor.voyager.us-estimate-invoice.include.shipping-cancel-modal')
                </div>
            </div>
        </div>
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered" style="
    width: 116%;
    margin-left: -10%;
">
                        <form action="{{url('admin/us-estimate-invoice/'.$estimate->id.'/shipping-update')}}" method="POST" enctype="multipart/form-data" id="estimate-form">
                            {{ csrf_field() }}
                            @if(request('return_to_order'))
                                <input type="hidden" name="return_to_order" value="1">
                            @endif
                            <div class="panel-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Customer Invoice#: <span class="color">*</span></label>
                                            <h4>{{$estimate->inv_ref}}</h4>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Tracking ID: <span class="color">*</span></label>
                                            <div class="barcode">
                                                @php
                                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$estimate->id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode" />';
                                                @endphp
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold">Customer: <span class="color">*</span></label>
                                            <input type="text" class="form-control" readonly value="{{$estimate->customer->company_name}}">
                                        </div>
                                    </div>
                                </div>

                                <div class="table-container">
                                    <table class="table table-striped table-bordered">
                                        <tbody id="acc_table">
                                        @foreach($estimate->estimate_detail as $key34=>$singledetail)
                                            <tr class="ok">
                                                <td>
                                            <div style="width: 46%;border-radius: 14px;border: 2px solid grey;padding: 12px;" >
                                                <input type="hidden" name="editid[]" value="{{$singledetail->id}}">
                                                <input type="text" required readonly class="form-control" value="{{$singledetail->heading}}">
                                                <textarea rows="6" class="form-control mt-2" readonly>{{$singledetail->detail}}</textarea>
                                                @php
                                                    $actualWeight = $singledetail->simple_weight;
                                                    $volumetricWeight = $singledetail->volumatic_weight;
                                                    $volumatic=0;
                                                    $actual=0;
                                                    if($actualWeight > $volumetricWeight){
                                                        $volumatic=1;
                                                        $actual=1;
                                                    }else{
                                                        $volumatic=0;
                                                        $actual=0;
                                                    }
//                                                    dd($singledetail->cal_per_kg_cost_occean,$volumatic,$actual);

                                                    $useVolumetric = $singledetail->cal_per_kg_cost_occean === 0.0
                                                        ? $volumatic
                                                        : $singledetail->flat_ship;

                                                    $useActual =$singledetail->cal_per_kg_cost_occean === 0.0
                                                        ? $actual
                                                        : $singledetail->flat_ship;
                                                @endphp
                                                <div style="display: flex;margin-top: 5px;">
                                                    <div style="display: block;width: 45%;margin-right: 5%;">
                                                        <label >Price</label>
                                                        <input type="number" min="0" readonly step="any" required
                                                               class="form-control unit_price"
                                                               value="{{ $singledetail->unit_price }}">
                                                        @if(hasLinkedQuote($singledetail->query_detail_id))
                                                            <small class="text-muted">(Set Price)</small>
                                                        @endif
                                                    </div>
                                                    <div style="display: block;width: 45%;margin-right: 5%;">
                                                        <label >Qty</label>
                                                        <input type="number" readonly step="any" required readonly
                                                               class="form-control qty"
                                                               value="{{$singledetail->unit_quantity}}">
                                                    </div>
                                                </div>
                                                <div style="display: flex">
                                                    <div style="display: block;width: 50%;margin-right: 5%;">
                                                    <label>Shipping Type</label>
                                                    <select class="form-control flatship" name="flat_ship[]">
                                                        @if($singledetail->type == 4)
                                                            <option value="0" @if($useVolumetric==0) selected @endif>Volumatic Weight</option>
                                                            <option value="1" @if($useActual==1) selected @endif>Actual Weight</option>
                                                        @else
                                                            <option selected value="1">Actual Weight</option>
                                                        @endif
                                                    </select>
                                                    </div>
                                                    <div style="display: block;width: 20%;margin-right: 5%;">
                                                <label>Weight/Unit</label>
                                                    @if($singledetail->type == 4)
                                                        <input type="number" step="any" required readonly class="form-control weight" name="weight[]"
                                                               value="{{ $useVolumetric==0 ? $singledetail->volumatic_weight : $singledetail->simple_weight }}"
                                                               data-actual="{{ $singledetail->simple_weight }}"
                                                               data-volumetric="{{ $singledetail->volumatic_weight }}">
                                                    @else
                                                        @php $weight = $singledetail->weight; $usOnlyWeight = (int)$singledetail->simple_weight == 0;@endphp
                                                        <input type="number" step="any" required readonly class="form-control weight" name="weight[]"
                                                               value="{{ $usOnlyWeight ? $weight : $singledetail->simple_weight }}"
                                                               data-actual="{{ $singledetail->simple_weight }}"
                                                               data-volumetric="{{ $singledetail->simple_weight }}">
                                                        @if($usOnlyWeight)
                                                            <input class="form-control" type="text" value="{{ number_format(($weight * $singledetail->unit_quantity) / 1000, 3) }} kg" readonly>

                                                        @endif
                                                    @endif
                                                    </div>
                                                    <div style="display: block;width: 20%;margin-right: 5%;">
                                                    <label>Ship Cost</label>
                                                    <input type="text" readonly class="form-control shipping" name="shipping[]" value="{{$singledetail->shipping}}">
                                                    </div>
                                                </div>
                                                <div style="margin-top: 8px;">
                                                    @include('vendor.voyager.us-estimate-invoice.include.turnaround-time-select', [
                                                        'estimate_detail' => $singledetail,
                                                        'estimate' => $estimate,
                                                    ])
                                                </div>
                                                <label>Ship Via</label>
                                                    <div class="percentage-group">
                                                        @if($singledetail->air>0 || $singledetail->occean>0)
                                                            <div class="air-percentage">
                                                                <label>Air %</label>
                                                                <input type="number" step="any" min="0" max="100" required name="air[]"
                                                                       class="form-control air_percentage" value="{{$singledetail->air}}"
                                                                       oninput="validatePercentages(this)">
                                                            </div>
                                                            <div class="ocean-percentage">
                                                                <label>Ocean %</label>
                                                                <input type="number" step="any" min="0" max="100" required name="occean[]"
                                                                       class="form-control ocean_percentage" value="{{$singledetail->occean}}"
                                                                       oninput="validatePercentages(this)">
                                                            </div>
                                                        @endif
                                                    </div>

                                                <label>Per Kg Cost Ocean</label>
                                                    <div class="cost-group" style=" display: flex; ">
                                                        <span style="width: 12%;font-size: 12px;font-weight: 700;margin-top: 7px;margin-left: 1%;">Cal :</span>
                                                        <input readonly
                                                        type="number" step="any"
                                                               class="form-control cal_per_kg_cost_occean" name="cal_per_kg_cost_occean[]" style="width: 20%;"

                                                               value="{{$singledetail->cal_per_kg_cost_occean ?? 0}}">

                                                        <span style="width: 12%;font-size: 12px;font-weight: 700;margin-top: 7px;margin-left: 1%;">Sugg :</span>
                                                        <input @if(!auth()->user()->hasRole('admin')) readonly @endif
                                                        type="number" step="any"
                                                               class="form-control per_kg_cost_occean" name="per_kg_cost_occean[]"  style="width: 20%;"
                                                               value="{{$singledetail->per_kg_cost_occean ?? 0}}">

                                                        <span style="width: 12%;font-size: 12px;font-weight: 700;margin-top: 7px;margin-left: 1%;">Total </span>
                                                        <input type="number" step="any" readonly
                                                               class="form-control occeansingle" name="occeansingle[]" style="width: 20%;"
                                                               value="{{$singledetail->occean_shipment_price}}">
                                                    </div>
                                                <label>Per Kg Cost Air</label>
                                                    <div class="cost-group" style=" display: flex; ">
                                                        <span style="width: 12%;font-size: 12px;font-weight: 700;margin-top: 7px;margin-left: 1%;">Cal :</span>
                                                        <input readonly
                                                        type="number" step="any"
                                                               class="form-control cal_per_kg_cost_air" name="cal_per_kg_cost_air[]" style="width: 20%;"
                                                               value="{{$singledetail->cal_per_kg_cost_air ?? 0}}">

                                                        <span style="width: 12%;font-size: 12px;font-weight: 700;margin-top: 7px;margin-left: 1%;">Sugg.:</span>
                                                        <input @if(!auth()->user()->hasRole('admin')) readonly @endif
                                                        type="number" step="any"
                                                               class="form-control per_kg_cost_air" name="per_kg_cost_air[]" style="width: 20%;"
                                                               value="{{$singledetail->per_kg_cost_air ?? 0}}">

                                                        <span style="width: 12%;font-size: 12px;font-weight: 700;margin-top: 7px;margin-left: 1%;">Total:</span>
                                                        <input type="number" step="any" readonly
                                                               class="form-control airsingle" name="airsingle[]" style="width: 20%;"
                                                               value="{{$singledetail->air_shipment_price}}">
                                                    </div>
                                                <label>Line Total</label>
                                                    <input type="number" step="any" required readonly
                                                           class="form-control line_total"
                                                           value="{{$singledetail->line_total}}">
                                            </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                        <tfoot>
                                        <tr>
                                            <td colspan="1">
                                                <label>Sub Total</label>
                                                <input readonly class="form-control" name="sub_total" id="sub_total" value="{{$estimate->estimate_detail->sum('line_total')}}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="1">
                                                <label>Shipping</label>
                                                <input class="form-control" readonly name="shipping_total" id="shipping" value="{{@$estimate->shipping}}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td colspan="1">
                                                <label>Total</label>
                                                <input class="form-control" readonly name="total" id="total" value="{{@$estimate->total}}">
                                            </td>
                                        </tr>
                                        </tfoot>
                                    </table>
                                </div>

                                {{--                                @if($estimate->exwork==1)--}}
                                <div class="text-right mt-4">
                                    <button disabled type="submit" class="btn btn-primary btn-lg hidden-print" id="saveandclose">
                                        <i class="voyager-check"></i> Submit
                                    </button>
                                </div>
                                {{--                                @endif--}}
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
        // Validate air and ocean percentages

        function static(){
            $('.air_percentage').each(function() {
                validatePercentagesstatic(this); // Trigger the function for the specific input field
                calculateTotals();
            });
        }
        document.addEventListener('keyup', function(event) {
            // Check if the event target matches either of the classes
            if (event.target.classList.contains('per_kg_cost_occean') || event.target.classList.contains('per_kg_cost_air')) {
                static(event); // Call your static function or desired logic
            }
        });











        $(document).ready(function() {
            // Iterate over each .air_percentage input and trigger validation
            @if($estimate->exwork==1)

            $('.air_percentage').each(function() {
                validatePercentages(this); // Trigger the function for the specific input field
            });
            calculateTotals();
            @endif

        });
        function validatePercentages(input) {
            const row = input.closest('tr');
            const airInput1 = row.querySelector('.air_percentage');
            const per_kg_cost_occean = row.querySelector('.per_kg_cost_occean');
            const per_kg_cost_air = row.querySelector('.per_kg_cost_air');
            const qty = row.querySelector('.qty');
            const weightsingle = row.querySelector('.weight');
            const oceanInput1 = row.querySelector('.ocean_percentage');
            const shippingInput = row.querySelector('.shipping'); // Ensure you're targeting the correct input
            const airsingleInput = row.querySelector('.airsingle'); // Ensure you're targeting the correct input
            const occeansingleInput = row.querySelector('.occeansingle'); // Ensure you're targeting the correct input
            const cal_per_kg_cost_occean=row.querySelector('.cal_per_kg_cost_occean');
            const cal_per_kg_cost_air=row.querySelector('.cal_per_kg_cost_air');

            let airValue1 = parseFloat(airInput1.value) || 0;
            let oceanValue1 = parseFloat(oceanInput1.value) || 0;
            let weightsinglevalue = parseFloat(weightsingle.value) || 0;
            let qtyValue = parseFloat(qty.value) || 0;
            const weight=(weightsinglevalue*qtyValue)/1000;
            console.log(qtyValue,weightsinglevalue,weight);
            // Validate if percentages exceed 100 before making the AJAX request
            // if ((airValue + oceanValue) > 100) {
            console.log(input.classList);
            if(input.classList.contains('ocean_percentage')){
                if(oceanValue1>100){
                    input.value = input.value.slice(0, -1);
                    return; // Stop further execution if the limit is exceeded

                }else{
                    airInput1.value=100-oceanValue1;
                }
            }else if(input.classList.contains('air_percentage')){
                if(airValue1>100){
                    input.value = input.value.slice(0, -1);
                    return; // Stop further execution if the limit is exceeded

                }else{
                    oceanInput1.value=100-airValue1;
                }
            }
            const airInput = row.querySelector('.air_percentage');

            const oceanInput = row.querySelector('.ocean_percentage');

            let airValue = parseFloat(airInput.value) || 0;
            let oceanValue = parseFloat(oceanInput.value) || 0;

            // }

            // Check if the shipping input exists before trying to set its value
            if (shippingInput) {
                $('#saveandclose').prop('disabled', true);

                // AJAX request to calculate shipping rate
                $.ajax({
                    url: '/admin/us-estimate-invoice/shipping/rate',
                    method: 'GET',
                    data: {
                        weight: weight, // Adjust this if weight is dynamic
                        air: airValue,
                        occean: oceanValue
                    },
                    success: function(response) {
                        console.log(response);
                        const parsedResponse = JSON.parse(response);
                        var percentageair=(weight/100)*airValue;
                        var percentageoccean=(weight/100)*oceanValue;
                        var kgvaloccean=(parsedResponse.occean/oceanValue)*100;
                        kgvaloccean=kgvaloccean/weight;
                        var kgvalair=(parsedResponse.air/airValue)*100;
                        kgvalair=kgvalair/weight;
                        if(airValue==0){
                            kgvalair=0;
                        }
                        if(oceanValue==0){
                            kgvaloccean=0;
                        }
                        console.log(kgvalair,kgvaloccean,'new val');


                        console.log(parsedResponse.total);
                        shippingInput.value  = parseFloat(parsedResponse.total); // Extract and convert 'total' to a number
                        airsingleInput.value  = parseFloat(parsedResponse.air); // Extract and convert 'total' to a number
                        occeansingleInput.value  = parseFloat(parsedResponse.occean); // Extract and convert 'total' to a number
                        per_kg_cost_occean.value =kgvaloccean.toFixed(2); // Round to 2 decimal places
                        per_kg_cost_air.value =kgvalair.toFixed(2); // Round to 2 decimal places
                        cal_per_kg_cost_occean.value =kgvaloccean.toFixed(2); // Round to 2 decimal places
                        cal_per_kg_cost_air.value =kgvalair.toFixed(2); // Round to 2 decimal places

                        calculateTotals();
                        $('#saveandclose').prop('disabled', false);


                    },
                    error: function(xhr, status, error) {
                        console.error(error);
                        alert('Error: ' + error);
                    }
                });

            } else {
                console.error('Shipping input not found in row!');
            }
        }
        function validatePercentagesstatic(input) {
            const row = input.closest('tr');
            const airInput = row.querySelector('.air_percentage');
            const per_kg_cost_occean = row.querySelector('.per_kg_cost_occean');
            const per_kg_cost_air = row.querySelector('.per_kg_cost_air');
            const qty = row.querySelector('.qty');
            const weightsingle = row.querySelector('.weight');
            const oceanInput = row.querySelector('.ocean_percentage');
            const shippingInput = row.querySelector('.shipping'); // Ensure you're targeting the correct input
            const airsingleInput = row.querySelector('.airsingle'); // Ensure you're targeting the correct input
            const occeansingleInput = row.querySelector('.occeansingle'); // Ensure you're targeting the correct input

            let airValue = parseFloat(airInput.value) || 0;
            let oceanValue = parseFloat(oceanInput.value) || 0;
            let weightsinglevalue = parseFloat(weightsingle.value) || 0;
            let qtyValue = parseFloat(qty.value) || 0;
            let per_kg_cost_occean_val=parseFloat(per_kg_cost_occean.value) || 0;
            let per_kg_cost_air_val=parseFloat(per_kg_cost_air.value) || 0;
            const weight=(weightsinglevalue*qtyValue)/1000;
            console.log(qtyValue,weightsinglevalue,weight);
            // Validate if percentages exceed 100 before making the AJAX request
            if ((airValue + oceanValue) > 100) {
                input.value = input.value.slice(0, -1);
                return; // Stop further execution if the limit is exceeded
            }
            var percentageair=(weight/100)*airValue;
            var percentageoccean=(weight/100)*oceanValue;
            var occasiontotal=per_kg_cost_occean_val*percentageoccean;
            var airtotal=per_kg_cost_air_val*percentageair;
            console.log(per_kg_cost_occean_val,percentageoccean,weight);
            shippingInput.value = parseFloat(occasiontotal + airtotal).toFixed(2); // Extract and convert 'total' to a number
            airsingleInput.value = parseFloat(airtotal).toFixed(2); // Extract and convert 'total' to a number
            occeansingleInput.value = parseFloat(occasiontotal).toFixed(2); // Extract and convert 'total' to a number


        }


        document.querySelector('#estimate-form').addEventListener('submit', function(event) {
            const rows = document.querySelectorAll('tr');
            let allValid = true;

            rows.forEach(row => {
                const airInput = row.querySelector('.air_percentage');
                const oceanInput = row.querySelector('.ocean_percentage');
                if (!airInput || !oceanInput) return;

                let airValue = parseFloat(airInput.value) || 0;
                let oceanValue = parseFloat(oceanInput.value) || 0;

                if ((airValue + oceanValue) !== 100) {
                    allValid = false;
                }
            });

            if (!allValid) {
                alert('Percentages must add up to 100% for each row.');
                event.preventDefault();
            }
        });


        function calculateTotals() {
            let sub_total = 0;
            let shippingtotal=0;
            $('.ok').each(function () {
                let qty = parseFloat($(this).find('.qty').val()) || 0;
                let shipping = parseFloat($(this).find('.shipping').val()) || 0;
                let price = parseFloat($(this).find('.unit_price').val()) || 0;
                let lineTotal = qty * price;

                $(this).find('.line_total').val(lineTotal.toFixed(2));
                sub_total += lineTotal;
                shippingtotal+=shipping;
                console.log(shippingtotal);
            });

            $('#sub_total').val(sub_total.toFixed(2));
            $('#shipping').val(shippingtotal.toFixed(2));
            // alert(shippingtotal);
            calculateFinalTotal(sub_total);
        }

        function calculateFinalTotal(sub_total) {
            let tax = parseFloat($('#tax').val()) || 0;
            let discount_val = parseFloat($('#discount_val').val()) || 0;
            let shipping = parseFloat($('#shipping').val()) || 0;

            $('#discount_amount').val(discount_val.toFixed(2));

            let total = sub_total + tax + shipping - discount_val;
            $('#total').val(total.toFixed(2));
        }

        // Recalculate totals on input changes
        $(document).on('input', '.qty, .unit_price, #tax, #discount_val, #shipping', function() {
            calculateTotals();
        });

    </script>
    <script>
        // Handle shipping type change
        $(document).on('change', '.flatship', function() {
            const row = $(this).closest('tr');
            const selectedValue = $(this).val();
            const weightInput = row.find('.weight');
            const actual = parseFloat(weightInput.data('actual'));
            const volumetric = parseFloat(weightInput.data('volumetric'));

            // Update weight based on selected shipping type
            if (selectedValue === '1') { // Actual weight
                weightInput.val(actual);
            } else { // Volumetric weight
                weightInput.val(volumetric);
            }

            // Update total weight display
            updateTotalWeight(row);

            // Trigger shipping cost recalculation
            validatePercentages(row.find('.air_percentage')[0]);
        });

        // Function to update total weight display
        function updateTotalWeight(row) {
            const qty = parseFloat(row.find('.qty').val()) || 0;
            const weight = parseFloat(row.find('.weight').val()) || 0;
            const totalWeight = (qty * weight) / 1000; // Convert to kilograms
            row.find('.total-weight').val(totalWeight.toFixed(2));
        }

        // Update total weight when quantity changes
        $(document).on('input', '.qty', function() {
            const row = $(this).closest('tr');
            updateTotalWeight(row);
            validatePercentages(row.find('.air_percentage')[0]);
        });

        // Update total weight when weight changes (if editable)
        $(document).on('input', '.weight', function() {
            const row = $(this).closest('tr');
            updateTotalWeight(row);
            validatePercentages(row.find('.air_percentage')[0]);
        });
    </script>
@stop
