@php
    $enable = 0;
    $priceCalculate = App\Models\UsCustomerOrderLastest::first();
@endphp

@extends('voyager::master')

@can('edit', $priceCalculate)
    @section('page_header')
        <style>

            .shipmentArea {
                background-color: #ffff9c !important;
            }

            .productArea {
                background-color: #aef8ae !important;;
            }

            .pricingArea {
                background-color: lightblue !important;;
            }

            .oldArea {
                background-color: #E3BEC6 !important;;
            }

            table.asad tr td {
                background-color: transparent !important;
            }
        </style>
        <p class="page-title"><i class=""></i>Price Calculator New</p>
    @stop

    @section('css')
        @include('vendor.voyager.query_pricing.include.style_price_calculation')
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')

        @php

        if($order_taking->status_order > 3){
                $isReferral = $order_taking->referral_charge;
                $isCreditCharge = $order_taking->credit_charge;
            }else{
                $isReferral = @$order_taking->customer->referral_id != null ? 1 : 0;
                $isCreditCharge = @$order_taking->customer->credit_charge;
            }
        @endphp

        <div class="page-content edit-add container-fluid container-100vh container-main">
            <div class="listing-container p-3">
                <div class="col-md-1 "></div>
                <div class="col-md-10 ">
                    <div class="panel panel-bordered">
                        <form id="myForm"
                              action="{{ url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id) }}"
                              method="POST" enctype="multipart/form-data">
                            @csrf
                            @method('PUT')

                            <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                                <div
                                    style="margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center;">
                                    <h4 style="font-weight: bolder;">Query #{{ $order_taking->order_ref }}</h4>
                                    <img src="/img/qr.png" alt="QR code" style="height:50px;">
                                </div>
                                <hr style="margin-top: 0;">

                                @include('vendor.voyager.query_pricing.include.query_logs')
                                @php
                                    $enable = 1;
                                       $pricesplit = 1;
                                @endphp
                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @php $enable = 0; @endphp
                                <table class="table table-striped fulltable" id="myTable">
                                    <tbody id="acc_table">
                                    @foreach($order_taking->order_Detail as $key11 => $order_detail)
                                        <tr class="count" data="{{ $key11 }}">
                                            <td>
                                                @include('vendor.voyager.query_pricing.include.quote_button_html')
                                                @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                                @include('vendor.voyager.query_pricing.include.price_calulate_sku_via_mylor_plan')
                                                @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                <input type="hidden" name="mylar_new_process" value="1">

                                @if(Auth::user()->hasRole('manager'))
                                    <input type="hidden" name="savestatus" value="1">
                                @endif

                                <div class="col-md-12">
                                    <button value="4" name="thisstatus" type="submit" class="btn btn-primary save">
                                        Create Quote
                                    </button>
                                    @if(checkUserRoles('it_department') && $order_taking->status_order == 2)
                                        <button value="3" name="thisstatus" type="submit" class="btn btn-primary save">
                                            Send to Ceo
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <input type="hidden" id="isQuoteCreated" value="{{$order_taking->status_order > 3}}">
            <input type="hidden" id="isQuoteReversed" value="{{$isQuoteReversed}}">

            @include('vendor.voyager.query_pricing.include.view_quote_on_price_calculate')
        </div>

        @include('vendor.voyager.us_customer_order_leatest.dielinemodal')
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    @include('vendor.voyager.query_pricing.js.view_quote_html_js')
    <script src="{{asset('assets/custom/js/premium-pricing.js')}}"></script>
    <script>
        const isQuoteCreated = document.getElementById("isQuoteCreated").value === "1"
        const isQuoteReversed = document.getElementById("isQuoteReversed").value === "1"

        console.log("isQuoteCreated", isQuoteCreated)
        $(document).ready(function () {
            $('.plan1, .plan2, .plan3')
                .each(function () {
                    // if (!isQuoteCreated) {
                    handlePlanChange(this);
                    // }
                })
                .on('change', function () {
                    // if (!isQuoteCreated) {
                    handlePlanChange(this);
                    // }
                });

        })
        ;

        function handlePlanChange(element) {
            let selectedOption = $(element).find('option:selected');
            let mainVal = selectedOption.data('mainval');
            let planNumber = $(element).hasClass('plan1') ? 1 : $(element).hasClass('plan2') ? 2 : 3;
            planCalculation(mainVal, planNumber, $(element));
        }


        function planCalculation(mainVal, tier, thiss) {
            const TR = thiss.closest('.count')

            let data = mainVal;
            const shipmentCostArray = data.shipment_cost;
            const productCostArray = data.product_cost;
            console.log("data",data)
            console.log("productCostArray",productCostArray)
            const planid = data.plan_id;
            let sku = tier - 1;
            console.log(planid,'asss');
            var planidsingle = planid[sku];
            let qtyname = "qty" + tier + "_main";
            TR.find(`.plan-link${tier}`).attr("href", `/admin/show-mylar-plan/${planidsingle}`);


            let qty = parseFloat(TR.find('.' + qtyname).val());
            let shipment_weight_per_kg = parseFloat(TR.find('.shipment_weight_per_kg' + tier).val()) || 0;
            let weight = parseFloat(TR.find('.weight_single').val());
            console.log("shipmentCostArray",shipmentCostArray)

            const totalShipmentCost = shipmentCostArray[sku]
            const shipmentCostPerUnit = totalShipmentCost / qty
            const shipmentCostPerKG = shipment_weight_per_kg ? totalShipmentCost / shipment_weight_per_kg : 0

            const totalProductCost = productCostArray[sku]
            const productCostPerUnit = totalProductCost / qty
            const productCostPerKG = shipment_weight_per_kg ? totalProductCost / shipment_weight_per_kg : 0

            const totalUnitPrice = (totalShipmentCost + totalProductCost) / qty

            let calculatedUnitPrice = totalUnitPrice
            console.log("calculatedUnitPrice", calculatedUnitPrice)

            TR.find(`.shipment_cost_per_unit${tier}`).val(shipmentCostPerUnit.toFixed(3))
            TR.find(`.shipment_cost_per_kg${tier}`).val(shipmentCostPerKG.toFixed(3))
            TR.find(`.total_shipment_cost${tier}`).val(totalShipmentCost.toFixed(3))
            TR.find(`.product_cost_per_unit${tier}`).val(productCostPerUnit.toFixed(3))
            TR.find(`.product_cost_per_kg${tier}`).val(productCostPerKG.toFixed(3))
            TR.find(`.total_product_cost${tier}`).val(totalProductCost.toFixed(3))
            TR.find(`.total_unit_price${tier}`).val(totalUnitPrice.toFixed(3))

            calculatedUnitPrice = applyPremium(TR, tier, calculatedUnitPrice, qty)
            calculatedUnitPrice = calculatedUnitPrice.toFixed(3)

            const total_price = calculatedUnitPrice * qty;
            const finalCost = ((calculatedUnitPrice / weight) * 1000).toFixed(3)
            console.log("finalCost", finalCost)
            TR.find(`.calculated_unit_price${tier}`).val(calculatedUnitPrice)
            if (!isQuoteReversed) {
                TR.find(`.suggested_unit_price${tier}`).val(calculatedUnitPrice)
                TR.find(`.final_cost${tier}`).val(Math.round(finalCost))
                TR.find(`.total_price${tier}`).val(Math.round(total_price))
                handleComparison(TR, tier)
            }
        }
    </script>
    <script>
        $(document).on("click", ".calculated-unit-price", function (e) {
            const title = e.target.getAttribute("title")
            if (title && title !== "") {
                const div = e.target.closest("div")
                const tooltip = div.querySelector(".tooltip")
                if (tooltip) {
                    tooltip.classList.remove("hide");
                }
            }
        })
        $(document).on("click", "body", function (e) {
            const calculatedMainDivs = document.querySelectorAll(".calculated-main-div")
            calculatedMainDivs.forEach((calculatedMainDiv) => {
                if (!calculatedMainDiv.contains(e.target)) {
                    const tooltips = calculatedMainDiv.querySelectorAll(".tooltip");
                    tooltips.forEach((tooltip) => {
                        if (tooltip) {
                            tooltip.classList.add("hide");
                        }
                    });
                }
            })
        });

        $('#myForm').submit(async function (event) {
            event.preventDefault();
            const isConfirm = confirm("Are you sure to want to submit?")
            if (isConfirm) {
                submitForm(this)
            }
        });

        function submitForm(form) {
            $(".fulltable").find(".count").each(function (index) {
                $(this).find(".shipment_weight").attr('name', 'wps[' + index + '][]');
                $(this).find(".weight_single").attr('name', 'weight[' + index + '][]');
                $(this).find(".shipment-cost-unit").attr('name', 'shipment_cost_unit[' + index + '][]');
                $(this).find(".shipment_cost_per_kg").attr('name', 'shipment_cost_per_kg[' + index + '][]');
                $(this).find(".total_shipment_cost").attr('name', 'total_shipment_cost[' + index + '][]');
                $(this).find(".product_cost_per_unit").attr('name', 'product_cost_new[' + index + '][]');
                $(this).find(".product_cost_per_kg").attr('name', 'product_cost_per_kg[' + index + '][]');
                $(this).find(".total_product_cost").attr('name', 'total_product_cost[' + index + '][]');
                $(this).find(".total_unit_price").attr('name', 'total_unit_price[' + index + '][]');
                $(this).find(".extra_price").attr('name', 'extra_price[' + index + '][]');
                $(this).find(".premium_percentage").attr('name', 'premium_percentage[' + index + '][]');
                $(this).find(".premium_amount").attr('name', 'premium_amount[' + index + '][]');
                $(this).find(".calculated_unit_price").attr('name', 'calculate_price[' + index + '][]');
                $(this).find(".suggested_unit_price").attr('name', 'suggested_price[' + index + '][]');
                $(this).find(".final_cost").attr('name', 'final_cost[' + index + '][]');
                $(this).find(".total_price").attr('name', 'price[' + index + '][]');
                $(this).find(".old_suggested").attr('name', 'old_suggested[' + index + '][]');
                $(this).find(".old_final_cost").attr('name', 'old_final_cost[' + index + '][]');
                $(this).find(".old_total").attr('name', 'old_total[' + index + '][]');
                $(this).find(".plan").attr('name', 'plan[' + index + '][]');
                $(this).find(".startup_charges_overall").attr('name', 'startup_charges_overall[' + index + '][]');
            });
            $(form).unbind('submit').submit();
        }

        function applyPremium(TR, tier, calculatedUnitPrice, qty) {
            const totalPrice = calculatedUnitPrice * qty
            const percentage = getPercentageOfPrice(totalPrice)
            const total = getPercentagePrice(totalPrice, percentage)
            TR.find(`.premium_percentage${tier}`).val(`${percentage}%`)
            TR.find(`.premium_amount${tier}`).val((total - totalPrice).toFixed(3))
            return total / qty;
        }

        function handleComparison(TR, tier) {
            const suggestedUnitPrice = TR.find(`.suggested_unit_price${tier}`).val()
            const oldSuggested = TR.find(`.old_suggested${tier}`).val()
            const comparisonElement = TR.find(`.comparison${tier}`)[0]
            const comparison = getComparisonAttributes(oldSuggested, suggestedUnitPrice)
            comparisonElement.style.color = comparison.color
            comparisonElement.innerHTML = comparison.icon
        }

        $(document).on("keyup change", ".suggested_unit_price", function () {
            const cost = $(this).val();
            const tier = $(this).attr("data-tier")
            const TR = this.closest('tr.count');
            const qty = $(TR).find(`.qty${tier}`).val();
            const weight = $(TR).find('.weight_single').val();
            $(TR).find(`.total_price${tier}`).val(Math.round(cost * qty));
            $(TR).find(`.final_cost${tier}`).val(Math.round((cost / weight) * 1000));
            handleComparison($(TR), tier)
        })

    </script>
@stop
