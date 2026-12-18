@php
    $permission = new App\PortalCompleteOrder();
    $enable=0;
@endphp
@extends('voyager::master')

@can('edit', $permission)
    @section('page_header')
        <p class="page-title"><i class="voyager-location"></i>Order Form Changing</p>
        {!! showColorWingTag($estimateInvoice->customer->company_id ?? null) !!}
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                            @include('vendor.voyager.us_customer_order_leatest.company_detail')


                            @php
                                $enable=1;
                            @endphp

                            <form action="{{ url("admin/commercial-invoice/changing/{$estimateInvoice->id}") }}" id="edit_form"
                                  method="post" class="shipment-address-form">
                                @csrf
                                <table class="table table-striped fulltable" id="myTable">
                                    <tbody id="acc_table">
{{--                                    @dd($order_taking)--}}

                                @foreach ($estimateInvoice->estimate_detail as $key11 => $detail)
                                    @php
                                    $order_detail = $detail->mainRfqQueryDetail;
//                                    dd($order_detail);
                                  if (!isset($order_detail->usOrderdelImg) || empty($order_detail->usOrderdelImg)) {
                                               $order_detail->usOrderdelImg = $order_detail->us_orderdel_img ?? null;
                                    }
//                                  dd($order_detail);
                            $cadsInOtherQueries = [];
                           $detail=$order_detail;
                           $cadsInOtherQueries[$detail->id] = \App\Models\UsCustomerOrderLatestDetails::where("pdf_id", $detail->pdf_id)->where("id", "!=", $detail->id)->count();
                           $detail->previous_orders = getPreviousOrders($order_taking->customer_id, $detail->image);
                                        $isShowCadOption=
                                            dieLineAccessForQuery() &&
                                            $detail->type <= 4 &&
                                            $order_taking->id > 4760;
                                    @endphp
                                    @if ($isShowCadOption)
                                        <input type="hidden" id="cads" value="{{ json_encode($cads) }}">
                                    @endif
                                    <input type="hidden" class="delete_names" name="delete" value="">
                                    <input type="hidden" name="order_detail_ids[]" value="{{ @$order_detail->id }}">
                                    <input type="hidden" class="saved_reprint_order_id" data-index="{{ $key11 }}" value="{{ @$order_detail->reprint_order_id }}">
                                    <tr class="count" data="{{ $key11 }}">
                                    <td>




                                    <div class="estimate-detail-block" style="margin-bottom: 20px;">
                                        <div class="row">
                                            <p class="simplefont"
                                               style="color: #fff !important; padding: 10px; font-weight: bolder; background: black; text-align: center;">
                                                Project {{ $key11 + 1 }}
                                            </p>
                                        </div>

                                        @include('vendor.voyager.us_customer_order_leatest.viewcontent')

                                        <div class="row">
                                            @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                                        </div>

                                        <div class="shipment-address-block">
                                            @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                            <div class="row">

                                            </div>




                                        </div>
                                    </td>
                                </tr>
                                        @endforeach
                                    </tbody>
                                </table>

                                        <div class="row"
                                             style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #ddd;">
                                            <div class="col-md-12 col-xs-12 col-sm-12">
                                                <button type="submit" class="btn btn-success">Update</button>
                                            </div>
                                        </div>
                                    </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

        <div id="sku" class="hidden">
            @include('vendor.voyager.invoice_changing.singlesku')
        </div>
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    @include('vendor.voyager.customJs-query')

    <script>
        $('#edit_form').submit(function(event) {
            event.preventDefault();

            let error = false;
            const tag = parseInt($('#tags').val());

            // Validate reprint info if tags == 1
            if (tag == 1) {
                const reprintReason = $('#reprint_reason').val().trim();
                const faults = [];

                // Get all checked fault checkboxes
                $('.reprint-fault-checkbox:checked').each(function() {
                    faults.push($(this).val());
                });

                // Validate reason
                if (!reprintReason) {
                    toastr.error("Please provide a reason for reprint");
                    $('#reprint_reason').focus();
                    error = true;
                }

                // Validate at least one fault is selected
                if (faults.length === 0) {
                    $('#faults-error').show();
                    toastr.error("Please select at least one fault option");
                    error = true;
                } else {
                    // Hide error message if validation passes
                    $('#faults-error').hide();
                }
            }

            $(".fulltable").find(".count").each(function (index, element) {
                const dimensions = element.querySelectorAll(".dimensionall");
                dimensions.forEach((dimension) => {
                    console.log('Dimension value:', dimension.value);
                    const dimnesionValue = parseFloat(dimension.value);
                    if (dimnesionValue <= 0 || isNaN(dimnesionValue)) {
                        toastr.error("Dimensions must be greater than 0");
                        error = true;
                        return false; // Exit the forEach loop
                    }
                })
            });
            if (error) {
                return false; // Prevent form submission
            }


            if (confirm("Are you sure you want to proceed?")) {

                const submitter = event.originalEvent.submitter;
                const buttonValue = submitter ? submitter.value : null;
                const buttonName = submitter ? submitter.name : null;

                console.log('Button clicked:', buttonName, buttonValue);

                $('.error').empty();
                error = false;
                const response = handleShipmentService(event.target)
                if (!response.status) {
                    toastr.error(response.message)
                    return
                }
                let errorCMYK = false


                $(".fulltable").find(".count").each(function(index, element) {

                    const cmyk = element.querySelector("input[type='checkbox'].cmyk:checked") //checked
                    if (!cmyk) {
                        errorCMYK = true
                    }

                    const no_of_skus = parseInt(element.querySelector(".no_of_sku").value)
                    if (!Number.isInteger(no_of_skus) || no_of_skus <= 0) {
                        toastr.error("No of Skus should be greater than 0")
                        error = true
                        return
                    }
                    const appendsku = element.querySelector(".appendsku")
                    const trs = appendsku.querySelectorAll("tr")
                    trs.forEach((tr) => {

                        const input1 = tr.querySelector(".sku_qty1");
                        const input2 = tr.querySelector(".sku_qty2");
                        const input3 = tr.querySelector(".sku_qty3");

                        // Agar kisi row me required inputs nahi milte to skip karo
                        if (!input1 || !input2 || !input3) {
                            return;
                        }

                        const t1 = parseInt(input1.value) || 0;
                        const t2 = parseInt(input2.value) || 0;
                        const t3 = parseInt(input3.value) || 0;

                        if (t1 >= t2) {
                            toastr.error("Tier 2 should be greater than Tier 1");
                            error = true;
                            return;
                        }

                        if (t2 >= t3) {
                            toastr.error("Tier 3 should be greater than Tier 2");
                            error = true;
                            return;
                        }

                    });

                    var s = index;
                    $(this).find(".findid").html(s);
                    $(this).find(".design_id").attr('name', 'design_id[' + index + ']');
                    $(this).find(".all_finishing").attr('name', 'all_finishing[' + index + '][]');
                    $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                    $(this).find(".label_type").attr('name', 'label_type[' + index + '][]');
                    $(this).find(".no_of_label_per_roll").attr('name', 'no_of_label_per_roll[' + index +
                        '][]');
                    $(this).find(".maximum_roll_dia").attr('name', 'maximum_roll_dia[' + index + '][]');
                    $(this).find(".micro").attr('name', 'micro[' + index + '][]');
                    $(this).find(".mil").attr('name', 'mil[' + index + '][]');
                    $(this).find(".zipper").attr('name', 'zipper[' + index + '][]');
                    $(this).find(".dimensionall").attr('name', 'dimensionall[' + index + '][]');
                    $(this).find(".sku_name").attr('name', 'sku_name[' + index + '][]');
                    $(this).find(".sku_qty1").attr('name', 'sku_qty1[' + index + '][]');
                    $(this).find(".sku_qty2").attr('name', 'sku_qty2[' + index + '][]');
                    $(this).find(".sku_qty3").attr('name', 'sku_qty3[' + index + '][]');
                    $(this).find(".color").attr('name', 'color[' + index + '][]');
                    $(this).find(".core_dia").attr('name', 'core_dia[' + index + '][]');
                    $(this).find(".direction").attr('name', 'direction[' + index + '][]');
                    $(this).find(".barrier_material").attr('name', 'barrier_material[' + index + '][]');
                    $(this).find(".printing_option_check").attr('name', 'printing_option_check[' + index +
                        '][]');
                    $(this).find(".board_id").attr('name', 'board_id[' + index + ']');
                    $(this).find(".checkbox1").attr('name', 'checkbox' + index);

                });



                if (!error) {
                    $(".fulltable").find(".count").each(function(index, element) {
                        const finishes = element.querySelectorAll("input[type='checkbox'].all_finishing:checked")
                        finishes.forEach((finish) => {
                            if (finish.classList.contains("in-active")) {
                                alert("Finish is disabled\n Please select alternate finish");
                                error = true;
                                return false;
                            }
                        })
                    })
                }

                if (!error) {
                    let saveTypeInput = this.querySelector('input[name="save_type"]');
                    if (!saveTypeInput) {
                        saveTypeInput = document.createElement('input');
                        saveTypeInput.type = 'hidden';
                        saveTypeInput.name = 'save_type';
                        this.appendChild(saveTypeInput);
                    }
                    saveTypeInput.value = buttonValue;
                    if (errorCMYK) {
                        if (confirm("Are you sure you want to proceed without CMYK?")) {
                            $(this).unbind('submit').submit();
                        }
                    } else {
                        $(this).unbind('submit').submit();
                    }
                }
            }

        });

    </script>
@stop
