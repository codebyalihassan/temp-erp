@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
@can('add',$jobcardss)
    @section('css')
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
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
            Create Estimate Invoice
        </p>

        {!! showColorWingTag(@$quotation->customer->company_id) !!}
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{url('admin/us-estimate-invoice/create_form')}}" method="POST"
                              enctype="multipart/form-data" id="estimate-form">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            {{method_field('post')}}
                            <div class="panel-body " id="main_body">
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style=""> Create Estimate Invoice

                                </legend>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Customer Invoice#:<span
                                                    class="color">*</span></label>
                                            <h4>{{sprintf('%04d',$maxId+1)}}{{'-'}}{{date('Y-m')}}</h4>
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Tracking iD:<span
                                                    class="color">*</span></label>
                                            <div>
                                                @php
                                                    echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($quotation->order_ref  , "C128",2,50) . '" alt="barcode"   />';
                                                @endphp
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{--                            @dd($customers[0]);--}}
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Select Customer:<span
                                                    class="color">*</span></label>
                                            <select class="form-control select2" required name="customer_id" disabled>
                                                <option readonly value="">Select One</option>
                                                @foreach($customers as $customer)
                                                    <option style="white-space: pre;"
                                                            @if(@$quotation->customer_id == $customer->id ) selected
                                                            @endif  value="{{$customer->id}}">{{$customer->company_name}}
                                                        &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$customer->address}}
                                                        , {{$customer->city}}, {{$customer->state}}
                                                        , {{$customer->zipcode}} )
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <input type="hidden" name="customer_id" value="{{$quotation->customer_id}}">
                                    <input type="hidden" name="id" value="{{$id}}">

                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Select Ship Tos:<span
                                                    class="color">*</span></label>
                                            &nbsp;&nbsp; <label style="margin-bottom: 0px"></label>
                                            <select class="form-control select2 " required name="ship_to">
                                                <option value="">Select One</option>
                                                @foreach(@$ship_tos as $ship_to)
                                                    <option @if(@$quotation->ship_to == $ship_to->id ) selected
                                                            @endif  value="{{$ship_to->id}}">{{$ship_to->company_name}}
                                                        &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$ship_to->address}}
                                                        , {{$ship_to->city}}, {{$ship_to->state}}, {{$ship_to->zipcode}}
                                                        )
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>


                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="name"> Date:<span class="color">*</span></label>
                                            <input type="date" value="{{$quotation->job_date}}" class="form-control"
                                                   readonly name="date">
                                        </div>
                                    </div>

                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Sale Person:<span
                                                    class="color">*</span></label>
                                            <input type="text" class="form-control"
                                                   value="{{$quotation->sale_represent->name}}" readonly
                                                   name="sale_person">
                                            <input type="hidden" class="form-control"
                                                   value="{{$quotation->sale_representative_id}}"
                                                   name="sale_representative_id">
                                        </div>
                                    </div>


                                    @php
                                    $dept = checkUserRoles('e_com_user') ? 'e-com' : 'sales';

                                            $banks=\App\Bank::where("active",1)->where("company_id",$quotation->customer->company_id)
                                            ->when(checkUserRoles('sales'), function ($query) use ($dept) {
                                                $query->where('department', 'like', '%'.$dept.'%');
                                            })->get();



                                    @endphp
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Banks:<span
                                                    class="color">*</span></label>
                                            &nbsp;&nbsp; <label style="margin-bottom: 0px"></label>
                                            <select class="form-control select2 " required name="bank">
                                                @if(checkUserRoles('admin') && $banks->count() > 0)
                                                    <option value="">Select One</option>
                                                @endif
                                                @foreach(@$banks as $bank)
                                                    <option value="{{$bank->id}}"
                                                        >{{$bank->name}} - {{$bank->account_title}}  </option>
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
                                                      name="payment_terms">{{@$quotation->payment_terms}}</textarea>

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
                                                <th>Price {{$quotation->customer->currency->symbol}}</th>
                                                <th>Shipment</th>

                                                <th>Line Total</th>
                                                <th>Action</th>

                                            </tr>
                                            </thead>
                                            <tbody id="acc_table">
                                            @foreach($quotation3 as $key => $detail)
                                                @php



                                                    $text = getDetailedFinishesForInv($detail);

                                                    $tier = $checkboxtier[$key];
                                                    $qtyColumn = "sku_qty$tier";
                                                    $priceColumn = "final_unit_price$tier";
//                                                    $priceColumn = "unit_cost$tier";

                                                    $quantity = array_sum(json_decode($detail->$qtyColumn));
                                                    $unitPrice = $detail->$priceColumn;
                                                @endphp

                                                <tr>
                                                    <td>
                                                        <input type="hidden" name="quotation_detail_id[]"
                                                               value="{{$detail->id}}">
                                                        <input type="text" id="heading" readonly required
                                                               class="form-control" value="{{$detail->job_name}}"
                                                               name="heading[]" autocomplete="off"
                                                               placeholder="Enter heading">
                                                        <textarea readonly rows="4" class="form-control" name="detail[]"
                                                                  placeholder="Enter Detail">{{@$text}}</textarea>
                                                    </td>
                                                    <td>
                                                        <input readonly type="number" step="any" required
                                                               class="form-control qty" value="{{$quantity}}"
                                                               name="unit_quantity[]" id="unit_quantity"
                                                               placeholder="Enter Quantity">
                                                    </td>
                                                    <td>
                                                        <input type="number" readonly min="0" step="any" required
                                                               class="form-control unit_price"
                                                               value="{{$unitPrice}}"
                                                               name="unit_price[]" id="unit_price"
                                                               placeholder="Enter Unit Price">
                                                        <input type="hidden" name="selectedtier[]"
                                                               value="{{$tier}}">
                                                    </td>

                                                    @if($detail->ups_service==5)
                                                        <td>
                                                            <label>Air Percentage:</label>
                                                            <input type="number" step="any" min="0" max="100" required
                                                                   class="form-control air_percentage"
                                                                   placeholder="Enter Air Percentage (%)"
                                                                   name="air{{$key}}"
                                                                   oninput="validatePercentages(this)">

                                                            <label>Ocean Percentage:</label>
                                                            <input type="number" step="any" min="0" max="100" required
                                                                   class="form-control ocean_percentage"
                                                                   placeholder="Enter Ocean Percentage (%)"
                                                                   name="occean{{$key}}"
                                                                   oninput="validatePercentages(this)">
                                                        </td>
                                                    @else
                                                        <td></td>

                                                    @endif


                                                    <td>
                                                        <input type="number" step="any" readonly
                                                               class="form-control line_total"
                                                               value="{{$detail->price1}}" name="line_total[]"
                                                               id="line_total" placeholder="Line Total">
                                                        <input type="hidden" step="any" readonly class="form-control"
                                                               value="{{$detail->id}}" name="detailid[]">
                                                    </td>
                                                    <td>
                                                        {{--                                                    @if($key==0)--}}
                                                        {{--                                                        <button type="button" id="btn1" value="1" class="btn btn-success pull-right"><i class="voyager-plus"></i></button>--}}
                                                        {{--                                                    @else--}}
                                                        {{--                                                        <button type="button" value="1" class="btn btn-danger pull-right btnDelete"><i class="voyager-trash"></i> </button>--}}
                                                        {{--                                                    @endif--}}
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
                                                           value="{{$quotation->sub_total}}" name="sub_total"
                                                           id="sub_total"></td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Shipping Rate</h4></td>
                                                <td><input style="display: none" type="number" readonly
                                                           class="form-control" id="tax_per" value="" name="tax_per"
                                                           placeholder="0.00%"></td>
                                                <td></td>
                                                <td></td>

                                                <td><input class="form-control" readonly name="tax"
                                                           value="{{$quotation3->sum('shipping_charges')}}" id="tax">
                                                </td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Discount</h4></td>
                                                <td><input type="number" readonly class="form-control" id="discount_val"
                                                           value="{{$quotation->discount_amount}}" placeholder="0.00">
                                                </td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control" readonly name="discount_amount"
                                                           value="{{$quotation->discount_amount}}" id="discount_amount">
                                                </td>
                                                <td></td>
                                            </tr>
                                            <tr>
                                                <td><h4 class="float-right">Total</h4></td>
                                                <td></td>
                                                <td></td>
                                                <td></td>
                                                <td><input class="form-control" value="0" readonly name="total"
                                                           id="total" value="0.00"></td>
                                                <td>$</td>
                                            </tr>

                                        </table>
                                    </div>
                                </div>


                                <div class="modal fade" id="correction" style="display: none;">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <button type="button" class="close" data-dismiss="modal"
                                                        aria-label="Close">
                                                    <span aria-hidden="true"></span></button>
                                                <h4 class="modal-title alert alert-warning"
                                                    style="text-align: center;margin-bottom: 0px">

                                                    <strong style="font-weight: bold">Note!</strong> Are you sure you
                                                    want to Approve This Bill.

                                                </h4>
                                            </div>
                                            <div class="modal-body" style="padding-top: 0px">
                                                <form action="{{url('admin/us-customer-invoice')}}" method="post"
                                                      enctype="multipart/form-data">
                                                    {{csrf_field()}}

                                                    <input type="hidden" id="lb_id" name="labour_advance_id" value="">
                                                    <input type="hidden" name="status" value="3">

                                                    <div class="row">
                                                        <div class="col-md-12">
                                                            <table class="table table-hover">
                                                                <thead id="modal_header">
                                                                </thead>
                                                                <tbody id="modal_body">

                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-default pull-left"
                                                                data-dismiss="modal">Close
                                                        </button>
                                                        <input type="submit" id="save_approval" name="close"
                                                               value="Yes I'm Sure!" class="btn btn-primary">
                                                    </div>
                                                </form>
                                            </div>

                                        </div>
                                        <!-- /.modal-content -->
                                    </div>
                                    <!-- /.modal-dialog -->
                                </div>

                                <div class="col-md-12">
                                    <input type="hidden" id="check" name="order_query_quote" value="">
                                    <button type="submit" id="estimate-submit"
                                            class="btn btn-success">{{ __('Create Estimate Invooice') }}</button>

                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>
        <div class="modal fade" id="correction" style="display: none;">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true"></span></button>
                        <h4 class="modal-title alert alert-warning" style="text-align: center;margin-bottom: 0px">

                            <strong style="font-weight: bold">Note!</strong> Are you sure you want to Approve This Bill.

                        </h4>
                    </div>
                    <div class="modal-body" style="padding-top: 0px">
                        <form action="{{url('admin/us-customer-invoice')}}" method="post" enctype="multipart/form-data">
                            {{csrf_field()}}

                            <input type="hidden" id="lb_id" name="labour_advance_id" value="">
                            <input type="hidden" name="status" value="3">

                            <div class="row">
                                <div class="col-md-12">
                                    <table class="table table-hover">
                                        <thead id="modal_header">
                                        </thead>
                                        <tbody id="modal_body">

                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                                <input type="submit" id="save_approval" name="close" value="Yes I'm Sure!"
                                       class="btn btn-success">
                            </div>
                        </form>
                    </div>

                </div>
                <!-- /.modal-content -->
            </div>
            <!-- /.modal-dialog -->
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')






    <script>



        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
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
        }
        $(document).on('submit', '#estimate-form', function(event) {
            // event.preventDefault();
            const form = event.target;
            const rows = document.querySelectorAll('tr');
            let allValid = true;

            rows.forEach(row => {
                const airInput = row.querySelector('.air_percentage');
                const oceanInput = row.querySelector('.ocean_percentage');
                if (!airInput || !oceanInput) return;

                let airValue = parseFloat(airInput.value) || 0;
                let oceanValue = parseFloat(oceanInput.value) || 0;

                if (airValue + oceanValue !== 100) {
                    allValid = false;
                }
            });

            if (!allValid) {
                event.preventDefault();
                alert('Percentages must add up to 100% for each row.');
                return;  // stop further execution
            }

            const submitBtn = document.getElementById('estimate-submit');
            console.log(submitBtn);
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = "Creating...";
            }

        });

        $(document).ready(function() {


            var total = 0;
            $('tr').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop

                var qty = 0;
                var price = 0;
                var ans = 0;

                //     find the combat elements in the current row and sum it
                $(this).find('.qty').each(function () {
                    qty = $(this).val();
                    // alert(qty)

                });
                $(this).find('.unit_price').each(function () {
                    price = $(this).val();


                });

                ans = qty * price;


                $(this).find('.line_total').each(function () {
                    $(this).val(ans.toFixed(2));

                });
            });
            linetotal();
        });
        function linetotal() {
            var sub_total = 0;
            var val = 0;

            $('.line_total').each(function () {
                //the value of sum needs to be reset for each row, so it has to be set inside the row loop
                val = $(this).val();
                sub_total = sub_total + parseFloat(val);
            });
            $('#sub_total').val(sub_total.toFixed(2));
            var tax = $('#tax').val();
            var discount_val= $('#discount_val').val();
            $('#discount_amount').val(discount_val);
            // var tax_per1=tax_per/100*sub_total;
            // $('#tax').val(tax_per1.toFixed(2));
            if (tax > 0)
            {
                var total=parseFloat(sub_total)+ parseFloat(tax);
                console.log("total",total)
                total=total - discount_val;
            }else {
                var total = sub_total;
                total = total - discount_val;
            }

            console.log("total",total)
            $('#total').val(total.toFixed(2));
        }

    </script>

@stop

