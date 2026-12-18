@extends('voyager::master')
@php  $access= new \App\RequestChangeShipment();
@endphp
@can('edit',$access)
    @section('css')
        <style>
            .color{
                color: red;
            }
            output {
                width: 100%;
                height: 34px;
                padding: 6px 12px;
                border: 1px solid;
                border-radius: 4px;}
            label{
                color: black;
            }
            .chk{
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
            .btn_set{
                margin-top: 25%;
                font-size: 12px;
                padding: 6px 7px 6px 7px;
            }
            #errmsg
            {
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
            .qtyss{
                color: green;
            }
            .table-striped{
                background: #f7f7f7!important;
            }.row>[class*=col-] {
                 margin-bottom: 0px!important;
             }.row {
                  margin-right: 0px!important;
                  margin-left:0px!important;
              }
        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Ship Rate
        </p>

    @stop

    @section('content')
        {{--    @dd('as');--}}
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">
                    <div class="panel panel-bordered" >
                        <form action="{{url('admin/request-change-shipments/'.$requestChangeShipment->id)}}" method="POST">
                            @csrf
                            @method('put')
                            <div class="panel-body " id="main_body" >
                                <legend>Edit Shipment Prices</legend>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Customer Invoice#:<span class="color">*</span></label>
                                            <h4>{{$invoice->inv_ref}}</h4>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                            <div>
                                                @php
                                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$invoice->id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                                @endphp
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    {{--                                @dd($customers);--}}

                                    <div class="col-md-12">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Customer:<span class="color">*</span></label>
                                            <input type="text" class="form-control" readonly value="{{$invoice->customer->company_name}}">
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-12">
                                            <table class="table table-striped table-bordered" id="myTable">
                                                <thead>
                                                <tr>
                                                    <th width="30%">Description</th>
                                                    <th>Qty</th>
                                                    <th class="price">Price </th>
                                                    <th >Weight/Unit </th>
                                                    <th >Ship Via </th>
                                                    <th >Ship Cost </th>
                                                    <th style="width: 15%">Per Kg Cost Occean</th>
                                                    <th style="width: 15%">Per Kg Cost Air</th>
                                                    <th>Line Total</th>

                                                </tr>
                                                </thead>
                                                <tbody id="acc_table">
                                                @foreach($invoice->estimate_detail as $key34=>$singledetail)
                                                    @php
                                                        $json=json_decode($singledetail->json);
                                                        $wps=json_decode($json->wps);
                                                        $qty=0;
                                                        $index=null;
                                                        $flat_ship=0;
                    //                                                                        dd($wps,@$_REQUEST['flat_ship']);

                                                        if(@$_REQUEST['flat_ship']==1){

                                                             $weight=json_decode($json->single_unit_weight);
                                                        $weight=$weight[0];
                                                        $flat_ship=0;

                                                        }else{

                    //                                    dd($wps);
                                                        if(@$wps[0]){
                                                        if($singledetail->unit_quantity==array_sum(json_decode($json->sku_qty1))){
                                                            $index=0;
                                                        }if($singledetail->unit_quantity==array_sum(json_decode($json->sku_qty2))){
                                                            $index=1;
                                                        }if($singledetail->unit_quantity==array_sum(json_decode($json->sku_qty3))){
                                                            $index=2;
                                                        }
                    //                                    dd($index,array_sum(json_decode($json->sku_qty1)),$singledetail->unit_quantity);
                                                        $weight=($wps[$index]/$singledetail->unit_quantity)*1000;
                    //                                    dd($weight);
                                                        $weight=round($weight,2);
                                                         $flat_ship=1;
                                                        }else{
                                                             $weight=json_decode($json->single_unit_weight);
                                                        $weight=$weight[0];
                                                        }
                                                        }


                                                    @endphp



                                                    <tr class="ok" >
                                                        <td>
                                                            <input type="hidden" name="editid[]" value="{{$singledetail->id}}">
                                                            <input type="hidden" name="flat_ship[]" value="{{$flat_ship}}">
                                                            <input type="text" required readonly class="form-control" value="{{$singledetail->heading}}">
                                                            <textarea rows="6" class="form-control" readonly >{{$singledetail->detail}}</textarea>
                                                            {{--                                            @if(auth()->user()->hasRole('admin'))--}}
                                                            {{--                                            Qty  <input type="number" step="any" required class="form-control qty" value="{{$singledetail->unit_quantity}}" >--}}
                                                            {{--                                            Qty  <input type="number" step="any" required class="form-control qty" value="{{$singledetail->unit_quantity}}" >--}}
                                                            {{--                                            @endif--}}
                                                        </td>
                                                        <td>
                                                            <input type="number" step="any" required class="form-control qty" value="{{$singledetail->unit_quantity}}" >
                                                        </td>
                                                        <td>
                                                            <input type="number" min="0" step="any" required class="form-control unit_price" value="{{$singledetail->unit_price}}">
                                                        </td>
                                                        <td>
                                                            <input type="number" step="any" required readonly class="form-control weight" name="weight[]"  value="{{$weight}}" >
                                                            <input class="form-control" type="text" value="{{ number_format(($weight * $singledetail->unit_quantity) / 1000, 3) }} kg" readonly>
                                                        </td>
                                                        <td>
                                                            {{--                                            @if($singledetail->air>0 || $singledetail->occean>0)--}}
                                                            <label>Air Percentage:</label>
                                                            <input type="number" step="any" min="0" max="100" required class="form-control air_percentage"
                                                                   placeholder="Enter Air Percentage (%)" value="{{$singledetail->air}}" name="air[]" oninput="validatePercentages(this)">

                                                            <label>Ocean Percentage:</label>
                                                            <input type="number" step="any" min="0" max="100" required class="form-control ocean_percentage"
                                                                   placeholder="Enter Ocean Percentage (%)" value="{{$singledetail->occean}}" name="occean[]" oninput="validatePercentages(this)">
                                                            {{--                                            @else--}}
                                                            {{--                                                <input type="hidden" value="0" name="air[]">--}}
                                                            {{--                                                <input type="hidden" value="0" name="occean[]">--}}

                                                            {{--                                            @endif--}}
                                                        </td>
                                                        <td><input type="text" readonly class="form-control shipping" name="shipping[]" value="0">

                                                        <td>
                                                            <span>Cal Cost Per KG:</span>
                                                            <input @if(auth()->user()->hasRole('admin')) @else readonly @endif
                                                            type="number" step="any" readonly class="form-control cal_per_kg_cost_occean"
                                                                   name="cal_per_kg_cost_occean[]" value="{{$singledetail->cal_per_kg_cost_occean}}">

                                                            <span>Sugg Ocean Cost Per KG:</span>
                                                            <input @if(auth()->user()->hasRole('admin')) @else readonly @endif
                                                            type="number" step="any" class="form-control per_kg_cost_occean"
                                                                   name="per_kg_cost_occean[]" value="{{$singledetail->per_kg_cost_occean}}">

                                                            <span>Total Ocean Cost:</span>
                                                            <input type="number" step="any" readonly class="form-control occeansingle"
                                                                   name="occeansingle[]" value="{{$singledetail->occean_shipment_price}}">
                                                        </td>

                                                        <td>
                                                            <span>Cal Air Cost Per KG:</span>
                                                            <input @if(auth()->user()->hasRole('admin')) @else readonly @endif
                                                            readonly
                                                                   type="number" step="any" class="form-control cal_per_kg_cost_air"
                                                                   name="cal_per_kg_cost_air[]" value="{{$singledetail->cal_per_kg_cost_air}}">
                                                            <span>Sugg Air Cost Per KG:</span>
                                                            <input @if(auth()->user()->hasRole('admin')) @else readonly @endif
                                                            type="number" step="any" class="form-control per_kg_cost_air"
                                                                   name="per_kg_cost_air[]" value="{{$singledetail->per_kg_cost_air}}">

                                                            <span>Total Air Cost:</span>
                                                            <input type="number" step="any" readonly class="form-control airsingle"
                                                                   name="airsingle[]" value="{{$singledetail->air_shipment_price}}">
                                                        </td>

                                                        <td>
                                                            <input type="number" step="any" required readonly class="form-control line_total" value="{{$singledetail->line_total}}">
                                                        </td>
                                                    </tr>
                                                @endforeach


                                                </tbody>
                                                <tr>
                                                    <td><h4 class="float-right">Sub Total</h4></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td><input readonly class="form-control" name="sub_total" id="sub_total" value="0.00"></td>
                                                </tr>
                                                <tr>
                                                    <td><h4 class="float-right">Tax Rate</h4></td>
                                                    <td><input type="number" class="form-control" id="tax_per" name="tax_per" readonly value="" placeholder="0.00%"></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td><input class="form-control" readonly name="tax" id="tax" value="0.00"></td>
                                                </tr>
                                                <tr>
                                                    <td><h4 class="float-right">Discount</h4></td>
                                                    <td><input type="number" class="form-control" readonly id="discount_val" autocomplete="off" value="" placeholder="0.00"></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td><input class="form-control" readonly name="discount_amount" id="discount_amount" value="0.00"></td>
                                                </tr>
                                                <tr>
                                                    <td><h4 class="float-right">Shipping</h4></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td><input class="form-control" readonly name="shipping_total" id="shipping" value="{{@$invoice->shipping}}"></td>
                                                </tr>
                                                <tr>
                                                    <td><h4 class="float-right">Total</h4></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td></td>
                                                    <td><input class="form-control" readonly name="total" id="total" value="{{@$invoice->total}}"></td>
                                                </tr>

                                            </table>
                                        </div>
                                    </div>




                                    @if($invoice->exwork==1)
                                        <button disabled type="submit" class="btn btn-info" id="saveandclose"  >
                                            <span>Submit</span>
                                        </button>
                                    @endif
                                    {{--                            <div class="col-md-12">--}}
                                    {{--                                <input type="hidden" id="check" name="order_query_quote" value="">--}}
                                    {{--                                <button type="submit" id="save" --}}{{--onClick="valthis()"--}}{{-- class="btn btn-primary generate save">{{ __('Generate') }}</button>--}}

                                    {{--                            </div>--}}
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
            @if($invoice->exwork==1)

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
                    url: '/shipratecalculate',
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

@stop
