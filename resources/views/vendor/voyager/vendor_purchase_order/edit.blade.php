@extends('voyager::master')
@php  $role_check=App\VendorPo::first(); @endphp
@if($role_check==null)
    @php  $role_check=App\Vendor::first(); @endphp
@endif
@can('add',$role_check)
    @section('css')
        <style>
            .color{
                color: red;
            }
            .mb_7{
                margin-bottom: 7px;
            }
            .pl_4{
                padding-left: 4px;
            }
            .pl_0{
                padding-left: 0px;
            }
            .pr_4{
                padding-right: 4px;
            }
            .pr_0{
                padding-right: 0px;
            }
            .p_0{
                padding: 0px;
            }
            .form-control{
                border: 1px solid black !important;
            }
            .panel-body .select2-selection {
                border: 1px solid black;
                border-radius: 2px;
            }.form-group {
                 margin-bottom: 12px;
             }
            input[type=number]::-webkit-inner-spin-button,
            input[type=number]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }.set_input{
                 background: none !important;
                 border: 1px solid black;
                 font-size: 16px;
                 font-weight: bold;
             }.form-control {

                  border:  1px solid  !important
              }.table>tbody>tr>td, .table>tbody>tr>th, .table>tfoot>tr>td, .table>tfoot>tr>th {
                   padding: 3px;
                   line-height: 1.42857143;
                   vertical-align: top;
                   /*width: 185px;*/
               }
            /* .product{*/
            /*    width: 500px !important;*/
            /*}*/
            /*.select2-container--default .select2-selection--single .select2-selection__arrow {*/
            /*    height: 28px;*/
            /*    right: 3px;*/
            /*    display: none;*/
            /*}*/
            /*.panel-body .select2-selection {*/
            /*     border: none;*/
            /* }*/
            th {
                background-color: black!important;
                color: white !important;
            }
            .form-control[disabled], .form-control[readonly], fieldset[disabled] .form-control {
                /*background-color: #cbe3ea9e;*/
                opacity: 1;
            }.form-control {
                 color: #76838f;
                 /*border: 1px solid black;*/
                 /*background-color: #cbe3ea9e!important;*/
                 /*background-image: none;*/
                 border: 1px solid black;
                 font-weight: bolder;
             }
            .row {
                margin-right: 0px;
                margin-left: 0px;
            }
            .row>[class*=col-] {
                margin-bottom: 0px;
            }

        </style>
    @stop



    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit Vendor Purchase Order
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-lg-1 "></div>
                <div class="col-lg-10 col-md-12">

                    <div class="panel panel-bordered" >
                        <!-- form start -->
                        <form action="{{url('admin/vendor-pos/'.$vendorpo->id)}}" method="POST" enctype="multipart/form-data" id="productForm">
                            <!-- PUT Method if we are editing -->
                            <!-- CSRF TOKEN -->
                            {{ csrf_field() }}
                            @method('put')
                            <div class="panel-body " id="main_body" >
                                <!-- Adding / Editing -->
                                <!-- GET THE DISPLAY OPTIONS -->
                                <legend class="" style=""> Edit Vendor Purchase Order</legend>
                                {{--<div class="row">--}}
                                <div class="col-md-6">
                                    <div class="form-group" >
                                        <label class="font-weight-bold" for="name"> Vendor ID#:<span class="color">*</span></label>


                                        <h4>PO-{{ sprintf('%04d', $vendorpo->id) }}-{{ date('Y-m') }}</h4>

                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Tracking iD:<span class="color">*</span></label>
                                        <div>
                                            @php
                                                echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG(sprintf("%04d",$vendorpo->id)."-".date('Y-m')  , "C128",2,50) . '" alt="barcode"   />';
                                            @endphp
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Vendor Name:<span class="color">*</span></label>
                                            {{--                                    @dd($vendor);--}}

                                            <select class="form-control select2 vendor" required name="vendor">
                                                <option readonly value="">Select One</option>

                                                @foreach($vendor as $itemvendor)

                                                    <option  @if($itemvendor->id==$vendorpo->vendor_id) selected @endif  value="{{$itemvendor->id}}">{{$itemvendor->vendor_company}}</option>

                                                @endforeach
                                            </select>
                                        </div>
                                    </div>


{{--                                    <div class="col-md-6">--}}
{{--                                        <div class="form-group" >--}}
{{--                                            <label class="font-weight-bold" for="name">Date:<span class="color">*</span></label>--}}
{{--                                            <input id="today" type="date" class="form-control" value="{{$vendorpo->date}}" name="date">--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Select Customer:<span class="color">*</span></label>
                                            <select class="form-control select2 customer" required name="customer_id" >
                                                <option readonly value="">Select One</option>
                                                @foreach($customers as $customer)
                                                    <option style="white-space: pre;" @if($customer->id==$vendorpo->customer_id) selected @endif   data-customer_ship_to="{{$customer->customer_ship_to}}" value="{{$customer->id}}">{{$customer->company_name}}  &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$customer->address}}, {{$customer->city}}, {{$customer->state}}, {{$customer->zipcode}} )</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
{{--                                    @dd($customer_shipto)--}}
                                    <div class="col-md-6">
                                        <div class="form-group" >
                                            <label class="font-weight-bold" for="name">Select Ship Tos:<span class="color">*</span></label>
                                            &nbsp;&nbsp; <label style="margin-bottom: 0px"></label>
                                            <select class="form-control select2 ship_to" required name="ship_to">
                                                <option  value="">Select One</option>
                                                @foreach($customer_shipto as $shipto)
                                                    <option style="white-space: pre;" @if($shipto->id==$vendorpo->ship_to) selected @endif   data-customer_ship_to="{{$shipto->customer_ship_to}}" value="{{$shipto->id}}">{{$shipto->company_name}}  &nbsp&nbsp&nbsp&nbsp&nbsp&nbsp&nbsp ({{$shipto->address}}, {{$shipto->city}}, {{$shipto->state}}, {{$shipto->zipcode}} )</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <table class="table table-striped bg-dark" id="myTable">
                                    <thead>
                                    <tr>

                                        <th style="width: 40px;text-align: center">No#</th>
                                        <th style="width: 200px;text-align: center">Products</th>
                                        <th style="width: 200px;text-align: center">Description</th>
                                        <th style="width: 80px;text-align: center">Qty</th>
                                        <th style="width: 30px;text-align: center">Rate</th>
                                        <th style="width: 80px;text-align: center" >Line Total</th>
                                        <th style="width: 50px;text-align: center">Action</th>
                                    </tr>
                                    </thead>
                                    <tbody id="acc_table">
                                    @foreach($vendorpo->details as $key1=>$singledetail)
                                        <tr>
                                         <input type="hidden" name="editid[]" value="{{$singledetail->id}}">
                                            <td>
                                                <input type="number" readonly value="{{$key1+1}}"  name="" placeholder=""  class="form-control serial">
                                            </td>
                                            <td class="productwidth">
                                                <select class="form-control select2 product"   name="product[]" placeholder="Please Select" >
                                                    <option value="">Please Select</option>
                                                    @foreach($vendor_product as $singleproduct)
                                                        <option @if($singledetail->item_id==$singleproduct->id) selected @endif  value="{{$singleproduct->id}}">{{$singleproduct->name}}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                            <td>
                                                <input type="text" step="any" value="{{$singledetail->description}}" name="description[]" placeholder=""  class="form-control description">
                                            </td>
                                            <td>
                                                <input type="number" step="any" value="{{$singledetail->qty}}" name="qty[]"  placeholder=""  class="form-control qty">
                                            </td>
                                            <td>
                                                <input type="number" step="any" value="{{$singledetail->rate}}" name="rate[]"  placeholder=""  class="form-control rate">
                                            </td>
                                            <td>
                                                <input type="number" step="any" value="{{$singledetail->line_total}}" name="line_total[]" placeholder="" readonly  class="form-control line_total">
                                            </td>
                                            <td><button style="margin-top: 0px"  type="button" class="active btn btn-danger btn3" > <i class="voyager-trash"></i>  </button></td>



                                        </tr>
                                    @endforeach




                                    </tbody>
                                </table>
                                <div class="row">

                                <div class="col-md-12">
                                    <button type="button" id="btn1" value="1" class="btn btn-success pull-right">Add Further lines</button>
                                </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-8">
                                    </div>
                                    <div class="col-md-4">
                                        <table class="table table-bordered">
                                            <tr>
                                                <td>Total Amount</td>
                                                <td><span id="total_amount"></span></td>
                                            </tr>
                                        </table>


                                    </div>
                                </div>



                                <div class="col-md-12">
                                    <button type="submit" id="save" {{--onClick="valthis()"--}} class="btn btn-primary generate save">{{ __('Generate') }}</button>
                                </div>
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


        $(document).on('click', '.btn3', function () {
            // alert('as');
            $(this).closest('tr').remove();
            serial();


            // $('.btnDelete').click(function() {
            //     $(this).parent('div').remove();
        });
        // jQuery('form').submit(function(){
        //     $(this).find(':submit').attr( 'disabled','disabled' );
        // });


        document.addEventListener("mousewheel", function(event){
            if(document.activeElement.type === "number"){
                document.activeElement.blur();
            }
        });

        function serial(){
            var i=0;
            $('tr').each(function () {
                $(this).find(".serial").val(i);
                i++;

            })
        }

        $('.customer').on('change',function (){
            var selection = $(this).find('option:selected');
            var customer_ship_to = selection.data('customer_ship_to');
            console.log(customer_ship_to)
            var div=$('.ship_to');
            div.empty();
            div.append('<option value="">Select One</option>');
            $.each(customer_ship_to, function( index, value ) {

                div.append('<option value='+value.id+'>'+value.company_name+'</option>');
            });
        });

        $("#myTable").on('click', '.btnDelete', function () {
            $(this).closest('tr').remove();
        });
        $(document).on('keyup','.qty',function () {
           var thiss=$(this);
           sum(thiss);
        });
        $(document).on('keyup','.rate',function () {
            var thiss=$(this);
            sum(thiss);
        });
            function sum(thiss){
            var qty = thiss.closest('tr').find('.qty').val();
            var rate =thiss.closest('tr').find('.rate').val();
            thiss.closest('tr').find('.line_total').val((rate * qty).toFixed(2));
            var total= 0;
            $('.line_total').each(function() {
                var lineTotal =$(this).val();
                if(lineTotal == "")
                {
                    lineTotal = 0;
                }
                total =parseInt(total)+parseInt(lineTotal);
            });
            $('#total_amount').text(total);
        }
    </script>
    <script>
        $("#btn1").click(function () {
            // Clone the first row
            let newRow = $("#acc_table tr:first").clone();

            // Reset input values and dropdowns in the cloned row
            newRow.find("input").val("");
            newRow.find(".line_total").val(0); // Reset line total to 0
            newRow.find("select").val("").trigger("change"); // Reset dropdowns

            // Remove old Select2 containers
            newRow.find(".select2-container").remove();

            // Remove any existing Select2 initialization
            newRow.find("select").removeAttr("data-select2-id").removeAttr("aria-hidden").removeAttr("tabindex");

            // Append the cleaned-up cloned row to the table
            $("#acc_table").append(newRow);

            // Reinitialize Select2 for the new dropdowns
            newRow.find(".select2").select2({
                tags: true,
                placeholder: "Select an Option",
                allowClear: true,
                width: '100%'
            });

            // Update serial numbers (if necessary)
            serial();
        });

    </script>
    <script>
        $("#productForm").on("submit", function (e) {
            let isValid = true;

            // Loop through each row to validate only selected products
            $(".product").each(function () {
                let row = $(this).closest("tr");
                let product = $(this).val(); // Selected product
                let price = row.find(".rate").val();
                let quantity = row.find(".qty").val();
                let lineTotal = row.find(".line_total").val();

                // Check fields only if a product is selected
                if (product) {
                    console.log(price,quantity,lineTotal);
                    if (!price || !quantity || !lineTotal) {
                        isValid = false;
                        row.css("background-color", "#f8d7da"); // Highlight the invalid row
                        row.find("input").addClass("is-invalid"); // Add error class for fields
                    } else {
                        row.css("background-color", ""); // Remove highlight
                        row.find("input").removeClass("is-invalid");
                    }
                }
            });

            // Prevent form submission if invalid
            if (!isValid) {
                e.preventDefault();
                alert("Please fill all fields for selected products.");
            }
        });

    </script>
@stop
