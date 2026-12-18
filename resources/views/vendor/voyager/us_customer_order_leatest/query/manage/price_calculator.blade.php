@php
    $enable = 0;
    $jobcardss = App\Models\UsCustomerOrderLastest::first();
@endphp
@extends('voyager::master')
@can('edit', $jobcardss)
    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop
    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        @if(!$order_taking->customer->payments->count())
            @include('vendor.voyager.blinking-alert', ['title' => "New Customer!","message" => "","color"=>"#5cb35c"])
        @endif
        {{--        @dd($order_taking);--}}

        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <form id="myForm"
                              action="{{ url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id) }}"
                              method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            {{ method_field('put') }}
                            <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                                <div style="margin-bottom: 10px;">
                                    <div
                                        style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                        <div style="margin-right: 1rem;">
                                            <h4 style="height:0;margin:0;font-weight: bolder;">Order #
                                                {{ $order_taking->order_ref }}</h4>
                                        </div>
                                        <img src="/img/qr.png" alt="QR code" style="height:50px;">
                                    </div>
                                </div>
                                <input type="hidden" id="query_id" value="{{$order_taking->id}}">
                                <hr style="margin-top: 0;">
                                @include('vendor.voyager.us_customer_order_leatest.include.logs-detail-table')
                                @php
                                    $isQuote = $order_taking->status_order > 3;

                                        $plans = [];
                                        foreach($order_taking->plans as $plan){
                                            $plans[] = [
                                                "id"=>$plan->id,
                                                "tier"=>$plan->tier,
                                                "plan_method"=>$plan->plan_method,
                                                ];
                                        }
                                            $pricesplit = 1;
                                            $enable=1;
                                        $priceCalculation = $order_taking->calculate;
                                        $planNames = array_keys($priceCalculation);
                                        $resultArray = array_map(function($element) {
                                            return strpos($element, '_gang') !== false;
                                        }, $planNames);
                                        $isGang = in_array(true, $resultArray);
                                        $updatedCalculation = [];
                                        if(in_array(true, $resultArray)){
                                            foreach($priceCalculation as $machineName => $calculation){
                                                $updatedCalculation[$machineName] = $calculation;
                                                if(strpos($machineName,"_individual") !== false){
                                                    $machineName = str_replace("_individual","",$machineName);
                                                    $updatedCalculation[$machineName] = $calculation;
                                                }
                                            }
                                            $priceCalculation = $updatedCalculation;
                                        }
                                @endphp
                                {{--                                @dd($priceCalculation)--}}
                                <input type="hidden" id="plans" value="{{json_encode($plans)}}">
                                <input type="hidden" id="planCalculation" value="{{json_encode($priceCalculation)}}">
                                <input type="hidden" id="bestPlan" value="{{json_encode($order_taking->best)}}">

                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-page-alert')
                                <input type="hidden" name="split" value="0">

                                @php
                                    $enable=0;
                                @endphp
                                <div id="query-data">
                                    @include("vendor.voyager.us_customer_order_leatest.query.query-data")
                                </div>


                                @if(Auth::user()->hasRole('manager'))
                                    <input type="hidden" name="savestatus" value="1">
                                @endif
                                @if(!$isQuote)
                                    <div class="col-md-12">
                                        <button type="button" data-status="3"
                                                data-url="{{ url("admin/us-customer-order-latests/calculate_price/{$order_taking->id}/manage") }}"
                                                class="btn btn-primary saveForm">{{ "Proceed to Pending Supervisor" }}</button>
{{--                                        <button type="button" data-status="4"--}}
{{--                                                data-url="{{ url('admin/us-customer-order-latests/calculate_price/'.$order_taking->id) }}"--}}
{{--                                                class="btn btn-success saveForm">{{ "Create Quote" }}</button>--}}
                                    </div>
                                @endif
                            </div>
                        </form>

                    </div>
                </div>
            </div>
        </div>

        <div class="disable-body"
             style="display: none;position: fixed; width: 100%; height: 100vh; background-color: black;top: 0; left: 0; opacity: 0.7;"></div>
        <input type="hidden" id="queryStatus" value="{{$order_taking->status_order}}">
        <input type="hidden" id="queryStatusCheckUrl"
               value="{{url("admin/us-customer-order-latests/check-query-status/{$order_taking->id}")}}">
        <input type="hidden" id="isAdmin" value="{{checkUserRoles("admin") ? 1 : 0}}">
        <input type="hidden" id="isManager" value="{{@$manager ? 1 : 0}}">
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-widgets-js')
    <script>

        const wpsAll = JSON.parse(document.getElementById("wpsAll").value)
        const bestPlan = JSON.parse(document.getElementById("bestPlan").value)
        const plans_All = JSON.parse(document.getElementById("plans").value)
        const planCalculation = JSON.parse(document.getElementById("planCalculation").value)
        const queryStatus = parseInt(document.getElementById("queryStatus").value)
        const isManager = parseInt(document.getElementById("isManager").value)
        const isAdmin = parseInt(document.getElementById("isAdmin").value)
        const queryStatusCheckUrl = document.getElementById("queryStatusCheckUrl").value
        $(document).on("click", ".collapse-action", function (e) {
            // alert("ererereere")
            const action = $(this).data("action");
            const other = $(this).data("other");
            const style = $(this).data("style");
            const TR = e.target.closest("tr.count")
            // const hideIcon = TR.querySelector(`.collapse-${action}`)
            // const showIcon = TR.querySelector(`.collapse-${other}`)
            // console.log(hideIcon,showIcon)
            TR.querySelector(`.collapse-${action}`).style.display = "none"
            TR.querySelector(`.collapse-${other}`).style.display = "block"
            hideShowProjectDetail(TR, style)

        })

        function hideShowProjectDetail(TR, action) {
            const allRows = TR.querySelectorAll(".hide-on-collapse")
            allRows.forEach((row) => {
                if (action === "hide") {
                    row.classList.add(action)
                } else {
                    row.classList.remove("hide")
                }
            })
        }

        $(document).on("click", ".saveForm", async function (e) {
            e.preventDefault()

            if (isManager) {
                if(suggestedPriceLessThan20Percent()){
                    return false
                }
            }
            const form = $('#myForm')
            form.attr("action", $(this).data("url"))
            const status = parseInt($(this).data("status"))
            const response = await $.get(queryStatusCheckUrl)
            if (parseInt(response) === 4) {
                if (isAdmin) {
                    const isConfirm = confirm("Some one is already make the Quote, Do you want to replace Prices")
                    if (isConfirm) {
                        submitForm(form)
                    }
                } else {
                    alert("Your Quote is already in Quote Created")
                }
            } else if (parseInt(response) === 3) {
                if (isAdmin) {
                    const isConfirm = confirm("Are you sure to want to submit?")
                    if (isConfirm) {
                        submitForm(form)
                    }
                } else {
                    if (status === 3) {
                        alert("Your Quote is already in Pending Supervisor")
                    } else {
                        const isConfirm = confirm("Quote has been sent in Pending Supervisor from CEO\nDo you want to send it in Quote Created?")
                        if (isConfirm) {
                            submitForm(form)
                        }
                    }
                }
            } else {
                const isConfirm = confirm("Are you sure to want to submit?")
                if (isConfirm) {
                    submitForm(form)
                }
            }
        })

        function submitForm(form) {
            $(".fulltable").find(".count").each(function (index) {
                const tr = $(this);
                tr.find(".shipment_weight").attr('name', 'wps[' + index + '][]');
                tr.find(".weight_single").attr('name', 'weight[' + index + '][]');
                tr.find(".shipment-cost-unit").attr('name', 'shipment_cost_unit[' + index + '][]');
                tr.find(".shipment-cost-per-kg").attr('name', 'shipment_cost_per_kg[' + index + '][]');
                tr.find(".total_shipment_cost").attr('name', 'total_shipment_cost[' + index + '][]');
                tr.find(".product_cost_new").attr('name', 'product_cost_new[' + index + '][]');
                tr.find(".product_cost_per_kg").attr('name', 'product_cost_per_kg[' + index + '][]');
                tr.find(".total_product_cost").attr('name', 'total_product_cost[' + index + '][]');
                tr.find(".total-unit-price").attr('name', 'total_unit_price[' + index + '][]');
                tr.find(".extra_price").attr('name', 'extra_price[' + index + '][]');
                tr.find(".premium_percentage").attr('name', 'premium_percentage[' + index + '][]');
                tr.find(".premium_amount").attr('name', 'premium_amount[' + index + '][]');
                tr.find(".calculated-unit-price").attr('name', 'calculate_price[' + index + '][]');
                tr.find(".suggested-unit-price").attr('name', 'suggested_price[' + index + '][]');
                tr.find(".final-cost").attr('name', 'final_cost[' + index + '][]');
                tr.find(".total-price").attr('name', 'price[' + index + '][]');
                tr.find(".old-suggested-unit-price").attr('name', 'old_suggested[' + index + '][]');
                tr.find(".old-final-cost").attr('name', 'old_final_cost[' + index + '][]');
                tr.find(".old-total-price").attr('name', 'old_total[' + index + '][]');
                tr.find(".plan").attr('name', 'plan[' + index + '][]');

            });
            $.each($('.plan'), function (index, plan) {
                plan.removeAttribute("disabled");
            });
            form.submit();
            $('.error').empty();
        }

        function suggestedPriceLessThan20Percent() {
            let project = 0;
            let projectCountArr = [];
            for (let i = 0; i <= 99; i += 3) {
                projectCountArr.push(i);
            }
            let tierNo = 0
            let isMinimum = false;
            $(".suggested-unit-price").each(function (index) {
                if (projectCountArr.includes(index)) {
                    project++
                    tierNo = 1
                } else {
                    tierNo++;
                }


                const cost = $(this).val()
                const tier = $(this).data("number")
                const calculatedPrice = $(this).closest("tr.count").find(`.calculated-unit-price${tier}`).val()
                const minimum = calculatedPrice - (calculatedPrice * 0.2)
                if (cost < minimum) {
                    alert(`Project ${project}, Tier ${tierNo}\nPrice Can't be less than 20%`)
                    isMinimum = true
                    return false
                }
            });
            return isMinimum
        }

        $(document).on('change', '.shipping_charges_select', function () {
            // alert('as')
            var name = $(this).val();
            if (name == 'The shipping charge will be applied separately.') {
                $(this).closest('tr').find('.shipping_charges').prop('readonly', false);
            } else {
                $(this).closest('tr').find('.shipping_charges').prop('readonly', true);
                $(this).closest('tr').find('.shipping_charges').val(0);
            }
        });
        $(document).on('change', '.shipping_service_select', function () {
            var time = $(this).find(":selected").attr('data-browse');
            var turnaroundtime_input = $(this).closest('div.row').find('.turnaroundtime').val(time);

        });
        $('#dieline').on('shown.bs.modal', function (event) {
            var button = $(event.relatedTarget);// Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var val = button.data('img'); // Extract info from data-* attributes
            let img = '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';
            img = img + '<a  href="' + val.file + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + val.file + '" ><div class="carousel-caption" > <h3 style="color: black">' + val.job_name + '</h3> <h3 style="color: black">Area: ' + val.area + '</h3> </a></div> </div>';
            img = img + '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            $("#asslide").html(img);
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);
        });

        const allPremiumPrices = getAllPremiumPercentage()
        $(document).ready(function () {
            // $('.total_product_cost1').each(function (){
            //     var cost=$(this).val();
            //     var shipid=$(this).closest('tr').find('.shipping_service_select').val();
            //     if(shipid==7){
            //         $(this).closest('tr').find('.total_shipment_cost1').val(cost/10);
            //     }
            // });


            // const selectElement = document.getElementById('plan');
            // const selectedValue = selectElement.value;
            // const planOption = selectElement.options[selectElement.selectedIndex];
            // const details = planOption.getAttribute("data-details")
            //
            // console.log("here",details,JSON.parse(JSON.stringify(details)))
            //
            //
            // var checkboxes = document.querySelectorAll('input[type="checkbox"]');
            // checkboxes.forEach(function (checkbox) {
            //     if (checkbox.checked) {
            //         console.log('ok');
            //         var label = checkbox.closest('label');
            //         if (label) {
            //             label.classList.add('selected-checkbox');
            //         }
            //     }
            // });
        });
        $(document).on('keyup', '.no_of_sku', function () {
            $(this).closest('tr').find('.countsku').remove();
            var number = $(this).val();
            var text = $('#sku').html();
            var x = 1;
            while (x < number) {
                $(this).closest('tr').find('.appendsku').append('<tr class="countsku"><td>' + text + '</td></tr>');
                x = x + 1;
            }
            var text = $(this).closest('tr').find('.project_name').val();
            $(this).closest('tr').find('.sku_name').val(text);

        });


        $(document).ready(function () {
            const allTRs = document.querySelectorAll('tr.count');
            allTRs.forEach(TR => {
                const countries = TR.querySelectorAll('.country')
                countries.forEach(country => {
                    if (country.checked) {
                        const label = country.closest('label');
                        handleCountryClick(label)
                    }
                });
            });
            // const premiumPrices  = getPremiumPercentage();
        })

        $(document).on("click", ".removeShowDiv", function () {
            const TR = $(this).closest('tr');
            TR.find('.showDiv').addClass('hide');
        });

        $(document).on("dblclick", ".suggested-unit-price", function () {
            const number = $(this).data("number")
            const TR = $(this).closest('tr');
            TR.find(`.showDiv${number}`).removeClass('hide');
        })

        $(document).on("keyup change", ".suggested-unit-price", function (e) {
            const cost = $(this).val();
            // if(isManager){
            //     const tier = $(this).data("number")
            //     const calculatedPrice = $(this).closest("tr.count").find(`.calculated-unit-price${tier}`).val()
            //     const minimum = calculatedPrice - (calculatedPrice * 0.2)
            //     if(cost < minimum){
            //         alert("Price Can't be less than 20%")
            //         $(this).val(minimum.toFixed(3))
            //     }
            // }
            const number = $(this).data("number")
            const TR = this.closest('tr.count');
            const weight = $(TR).find('.weight_single').val();
            const price = $(TR).find(`.qty${number}_main`).val();
            $(TR).find(`.price${number}_main`).val((cost * price).toFixed(1));
            $(TR).find(`.shipment_cost${number}`).val(((cost / weight) * 1000).toFixed(0));
        })

        $(document).on("keyup change", ".extra_price", function () {
            const TR = this.closest('tr.count');
            updateCalculatedPrice(TR)
        })

        $(document).on("click", ".new_rate", function () {
            const TR = $(this).closest('tr.count ');
            const number = $(this).data("number")
            const kg_rate = parseFloat($(this).text());
            const weight = TR.find('.weight_single').val();
            const cost = (kg_rate / 1000) * weight;
            const price = TR.find(`.qty${number}_main`).val();
            TR.find(`.unit_cost${number}`).val((cost).toFixed(3));
            TR.find(`.price${number}_main`).val((cost * price).toFixed(3));
            TR.find(`.shipment_cost${number}`).val(((cost / weight) * 1000).toFixed(0));
        })

        $(document).on('keyup change', '.final-cost', function () {
            const TR = $(this).closest('tr.count ');
            const number = $(this).data("number")
            const kg_rate = parseFloat($(this).val());
            const weight = TR.find('.weight_single').val();
            const cost = (kg_rate / 1000) * weight;
            const price = TR.find(`.qty${number}_main`).val();
            TR.find(`.unit_cost${number}`).val((cost).toFixed(3));
            TR.find(`.price${number}_main`).val((cost * price).toFixed(3));
        });

        function handleShipmentChange(shipmentService) {
            var shipid = shipmentService.value;
            // alert(shipid);
            const TR = shipmentService.closest('tr.count ');
            const selectedShipment = shipmentService.options[shipmentService.selectedIndex];
            let prices = selectedShipment.getAttribute("data-prices")
            prices = prices.split(',')


            const total_product_cost = TR.querySelectorAll(".total_product_cost ")

            const shipmentCostUnit = TR.querySelectorAll(".shipment-cost-unit")
            const shipmentCostKG = TR.querySelectorAll(".shipment-cost-per-kg")
            const shipmentCost = TR.querySelectorAll(".total_shipment_cost")
            const qty = TR.querySelectorAll(".qty_main")
            const wps = TR.querySelectorAll(".shipment_weight")
            prices.forEach(function (price, index) {
                var single_product_cost = total_product_cost[index].value;
                var total_single_cost = parseFloat(single_product_cost) / 10;
                if (shipid == 7) {
                    shipmentCostUnit[index].value = (parseFloat(total_single_cost) / parseInt(qty[index].value)).toFixed(2)
                    shipmentCostKG[index].value = (parseFloat(total_single_cost) / parseFloat(wps[index].value)).toFixed(2)
                    shipmentCost[index].value = parseFloat(total_single_cost).toFixed(2)
                } else {
                    shipmentCostUnit[index].value = (parseFloat(price) / parseInt(qty[index].value)).toFixed(2)
                    shipmentCostKG[index].value = (parseFloat(price) / parseFloat(wps[index].value)).toFixed(2)
                    shipmentCost[index].value = parseFloat(price).toFixed(2)
                }


            })
            updateCalculatedPrice(TR);
        }

        // function handleCountryClick(country) {
        //     const countryName = country.getAttribute('data-name')
        //     const name = getCountryName(countryName);
        //     const countryIndex = name === "pak" ? "0" : (name === "china" ? "1" : "2")
        //     const TR = country.closest('tr.count');
        //     const displayShip = $(TR).find('.displayShip');
        //     const order_detail = $(country).data('order_detail');
        //     console.log("order_detail___check", order_detail.country[countryIndex]);
        //     const id = $(TR).find('.shipping_service_select').val();
        //     name !== "usa" ? displayShip.addClass('hide') : displayShip.removeClass('hide');
        //
        //     for (let i = 1; i <= 3; i++) {
        //         console.log("index", order_detail.country[countryIndex])
        //         const productPrice = order_detail.country[countryIndex][`total_product_price${i}`];
        //         const idInteger = parseInt(id);
        //         let shipmentRate = idInteger === 5 ? 0 : (idInteger === 7 ? productPrice / 10 : parseFloat(order_detail[`shipment_rate${i}`][id][`rate_new_${name}`]));
        //         console.log('country', order_detail['sku_qty_all'][i], shipmentRate)
        //
        //         // shipmentRate=shipmentRate/order_detail['sku_qty_all'][i];
        //         var qty = $(TR).find('.qty_main');
        //
        //         $(TR).find(`.shipment-cost-unit${i}`).val(shipmentRate.toFixed(3));
        //         $(TR).find(`.product_cost_new${i}`).val(productPrice.toFixed(3));
        //
        //         var shipment_weight = $(TR).find(`.shipment_weight_per_kg${i}`).val();
        //         var shipment_cost_unit = $(TR).find(`.shipment-cost-unit${i}`).val();
        //         var qty_main = $(TR).find(`.qty_main${i}`).val();
        //         var product_cost = $(TR).find(`.product_cost_new${i}`).val();
        //         console.log(qty_main, shipment_weight, shipment_cost_unit);
        //         // console.log(shipment_weight[i],shipment_cost_unit[i],qty[i],"aaaaaaaaaaaaa")
        //         var shipment_per_kg = (order_detail[`shipment_rate${i}`][id][`overall_rate_${name}`]) / shipment_weight;
        //         var product_per_kg = (product_cost * qty_main) / shipment_weight;
        //         var total_shipment_cost = shipment_cost_unit * qty_main;
        //         var total_product_cost = product_cost * qty_main;
        //
        //         $(TR).find(`.shipment-cost-per-kg${i}`).val(shipment_per_kg.toFixed(3));
        //         $(TR).find(`.product_cost_per_kg${i}`).val(product_per_kg.toFixed(3));
        //         var shipment_cost_overall = order_detail[`shipment_rate${i}`][id][`overall_rate_${name}`];
        //
        //         $(TR).find(`.total_shipment_cost${i}`).val(shipment_cost_overall.toFixed(3));
        //         $(TR).find(`.total_product_cost${i}`).val(total_product_cost.toFixed(3));
        //
        //     }
        //     updateCalculatedPrice(TR);
        // }

        function updateCalculatedPrice(TR, tier = false) {
            const startUpCharges = TR.querySelectorAll(".startup_charges")
            const shipmentCostUnit = TR.querySelectorAll(".shipment-cost-unit")
            const productCostNew = TR.querySelectorAll(".product_cost_new")
            const totalUnitPrice = TR.querySelectorAll(".total-unit-price")
            const premiumPercentage = TR.querySelectorAll(".premium_percentage")
            const calculatedUnitPrice = TR.querySelectorAll(".calculated-unit-price")
            const suggestedUnitPrice = TR.querySelectorAll(".suggested-unit-price")
            const finalCost = TR.querySelectorAll(".final-cost")
            const totalPrice = TR.querySelectorAll(".total-price")
            const shipment_weight = TR.querySelectorAll(".shipment_weight")
            const qty_main = TR.querySelectorAll(".qty_main")
            const extraPrices = TR.querySelectorAll(".extra_price")
            const premiumAmount = TR.querySelectorAll(".premium_amount")
            const comparison = TR.querySelectorAll(".comparison")
            const oldSuggestedPrice = TR.querySelectorAll(".old-suggested-unit-price")
            let previousSuggested = TR.querySelector(".previous_suggested").value
            console.log("previousSuggestedfirst", previousSuggested)
            previousSuggested = previousSuggested ? JSON.parse(previousSuggested) : null
            console.log("previousSuggested", previousSuggested)
            shipmentCostUnit.forEach(function (element, index) {
                if (!tier || parseInt(tier) === (index + 1)) {
                    const startUp = startUpCharges[index]?.value ? parseFloat(startUpCharges[index].value) : 0
                    const shipmentCost = element?.value ? parseFloat(element.value) : 0
                    const productCost = parseFloat(productCostNew[index].value)
                    const extraPrice = (extraPrices.length && extraPrices[index].value) ? parseFloat(extraPrices[index].value) : 0
                    const calculatedPrice = shipmentCost + productCost + startUp + extraPrice

                    const qty = qty_main[index]?.value ? parseInt(qty_main[index].value) : 0
                    totalUnitPrice[index].value = calculatedPrice.toFixed(2)
                    const totalCost = calculatedPrice * qty
                    const percentage = getPercentageOfPrice(totalCost)
                    const total = getPercentagePrice(totalCost, percentage)
                    // alert(total)
                    let updatedCalculatedPrice = total / qty

                    premiumPercentage[index].value = `${percentage} %`
                    console.log("updatedCalculatedPrice", updatedCalculatedPrice)
                    calculatedUnitPrice[index].value = updatedCalculatedPrice.toFixed(3)
                    premiumAmount[index].value = (total - totalCost).toFixed(2)
                    if (previousSuggested) {
                        updatedCalculatedPrice = previousSuggested[index]
                    }

                    updatedCalculatedPrice = roundIfMoreThanThreeDecimals(updatedCalculatedPrice)
                    console.log("compare new", updatedCalculatedPrice)
                    suggestedUnitPrice[index].value = updatedCalculatedPrice;
                    finalCost[index].value = parseInt(total / parseFloat(shipment_weight[index].value))
                    // totalPrice[index].value = total.toFixed(2)
                    totalPrice[index].value = (updatedCalculatedPrice * qty).toFixed(3)
                    if (isAdmin) {
                        const oldSuggested = parseFloat(oldSuggestedPrice[index].value)

                        const oldVal = oldSuggested.toFixed(3)
                        console.log("compare old", oldVal)
                        const newVal = updatedCalculatedPrice
                        const currentComparison = comparison[index]

                        if (newVal === oldVal) {
                            currentComparison.textContent = "="
                            currentComparison.style.color = "yellow"
                        } else if (newVal > oldVal) {
                            currentComparison.innerHTML = '<i class="fa-solid fa-arrow-up"></i>'
                            currentComparison.style.color = "green"
                        } else {
                            currentComparison.innerHTML = '<i class="fa-solid fa-arrow-down"></i>'
                            currentComparison.style.color = "red"
                        }
                    }
                }

            })

        }


        function getCountryName(name) {
            const namesArr = ['pak', "china", "usa"];
            const lowerCaseName = name.toLowerCase();
            namesArr.forEach(function (countryName) {
                if (lowerCaseName.includes(countryName)) {
                    name = countryName;
                    return false;
                }
            })
            return name
        }


        function handelRateLogsView(button) {
            const TR = button.closest('tr.count')
            const countries = TR.querySelectorAll('.country')
            countries.forEach(country => {
                if (country.checked) {
                    const text = country.closest('label').getAttribute('data-text')
                    const rateLogsModal = document.getElementById(rate - logs - model)
                    rateLogsModal.querySelector(".modal-body").innerHTML = text
                }
            });
        }


        function check(checkedValuesString, id, current_row, editid) {
            // console.log(current_row, "current row");
            var finishing = checkedValuesString;
            var url = "/get_ajax_finish/" + id + "?finishes=" + finishing + "&detailid=" + editid;
            $.ajax({
                url: url,
                type: "GET",
                dataType: "html",
                success: function (response) {
                    // location.reload();
                    // $('.single-country').attr('data-order_detail', response);

                },
                error: function (xhr, status, error) {
                    console.log("Error fetching data:", error);
                }
            });
        }

        // Bind a function to the change event of all checkboxes
        $(document).on('change', 'input[type="checkbox"]', function () {
            var checkedValues = [];
            var current_row = $(this).closest('tr');
            current_row.find('input[type="checkbox"]:checked').each(function () {
                checkedValues.push($(this).val());
            });
            var editid = current_row.find('.editid').val();

            var checkedValuesString = checkedValues.join(',');
            // console.log(checkedValuesString)
            var mainid = "{{$order_taking->id}}"
            check(checkedValuesString, mainid, current_row, editid);

            // console.log(current_row, "checkbox current row");
        });


        function getPercentagePrice(amount, percent) {
            return amount + (amount * (percent / 100))
        }


        function getPercentageOfPrice(amount) {

            const filtered = allPremiumPrices.filter((item) => amount <= item.to && amount >= item.from)
            console.log("allPremiumPrices", allPremiumPrices)
            return filtered?.[0]?.percentage
        }


        function getAllPremiumPercentage() {
            const data = [];
            let percentage = 90;
            let value = 0;
            while (value < 3000) {
                const from = value;
                value += 75;
                const to = value;
                data.push({from: from, to: to, percentage: percentage});
                percentage--;
            }
            while (value < 9990) {
                const from = value;
                value += 233;
                const to = value;
                data.push({from: from, to: to, percentage: percentage});
                percentage--;
            }

            data.push({from: 9990, to: 10000000, percentage: percentage});
            return data
        }

        $(document).on("change", ".plan", function (e) {
            const name = $(this).val()
            const oldName = $(this).attr("data-old_name")
            const tier = $(this).data("tier")
            let data = planCalculation[name][tier]
            const planType = checkPlanType(name)

            const mainTable = document.getElementById("acc_table")
            const allTRs = mainTable.querySelectorAll("tr.count")
            const plans = document.querySelectorAll(`.plan${tier}`)
            const firstTR = document.querySelector(`.plan${tier}`)

            $(this).attr("data-old_name", name)
            let details;
            const TR = e.target.closest("tr.count")
            updatePlanId(TR, tier, name)
            switch (planType) {
                case "gang":
                    details = data.all.details
                    console.log(details)
                    allTRs.forEach((TR) => {
                        updatePrices(TR, tier, details)
                    })
                    plans.forEach((plan) => {
                        plan.value = name
                        plan.disabled = true;
                        plan.setAttribute("data-old_name", name)
                    })
                    firstTR.removeAttribute("disabled");
                    break;
                case "individual":
                    details = data.individual
                    updatePrices(TR, tier, details)
                    // console.log("ererererere")
                    plans.forEach((plan) => {
                        plan.removeAttribute("disabled");
                    })
                    // console.log(oldName)
                    if (checkPlanType(oldName) !== "individual") {
                        applyBest([tier], TR)
                    }
                    break;
                case "all":
                    details = data.individual
                    allTRs.forEach((TR) => {
                        updatePrices(TR, tier, details)
                    })
                    plans.forEach((plan) => {
                        plan.value = name
                        plan.setAttribute("data-old_name", name)
                    })
                    break;
            }

        })


        function updatePrices(TR, tier, details) {
            // alert('as');
            console.log(details);
            const orderNo = TR.id
            const singleDetail = details[orderNo]
            console.log(singleDetail);
            console.log("singleDetail", singleDetail)
            const productCost = singleDetail.total
            const qty = singleDetail.qty
            const wps = wpsAll[orderNo][tier - 1]
            const shipment = singleDetail.shipment


            TR.querySelector(`.total_product_cost${tier}`).value = productCost.toFixed(2)
            TR.querySelector(`.product_cost_new${tier}`).value = (productCost / qty).toFixed(2)
            TR.querySelector(`.product_cost_per_kg${tier}`).value = (productCost / wps).toFixed(2)

            TR.querySelector(`.total_shipment_cost${tier}`).value = shipment.toFixed(2)
            TR.querySelector(`.shipment-cost-unit${tier}`).value = (shipment / qty).toFixed(2)
            TR.querySelector(`.shipment-cost-per-kg${tier}`).value = (shipment / wps).toFixed(2)
            updateCalculatedPrice(TR, tier)
            var suggestedval1 = $(TR).closest('tr').find('.unit_cost1').val();
            var suggestedval2 = $(TR).closest('tr').find('.unit_cost2').val();
            var suggestedval3 = $(TR).closest('tr').find('.unit_cost3').val();
            var qty1 = $(TR).closest('tr').find('.qty1_main').val();
            var qty2 = $(TR).closest('tr').find('.qty1_main').val();
            var qty3 = $(TR).closest('tr').find('.qty1_main').val();
            var total_suggested1 = suggestedval1 * qty1;
            var total_suggested2 = suggestedval2 * qty2;
            var total_suggested3 = suggestedval3 * qty3;
            // $(TR).closest('tr').find('.price1_main').val(total_suggested1);
            // $(TR).closest('tr').find('.price2_main').val(total_suggested2);
            // $(TR).closest('tr').find('.price3_main').val(total_suggested3);
        }

        function checkPlanType(name) {
            const gang = name.includes("_gang")
            const individual = name.includes("_individual")
            return gang ? "gang" : (individual ? "individual" : "all")
        }

        function applyBest(tiers = [1, 2, 3], exceptTR = false) {
            const mainTable = document.getElementById("acc_table")
            const allTRs = mainTable.querySelectorAll("tr.count")
            if (exceptTR) {
                const planNames = bestPlan.indBest
                tiers.forEach((tier) => {
                    allTRs.forEach((TR) => {
                        const planName = planNames[tier][TR.id]
                        let planType = checkPlanType(planName)
                        // console.log("planName", planName)
                        if (TR.id !== exceptTR?.id) {
                            let details = planCalculation[planName][tier][planType]
                            calculatePrices(TR, tier, details, planName, planType)
                        }
                    })
                })
            } else {
                const planNames = bestPlan.bestPlans
                tiers.forEach((tier) => {
                    let planName = planNames[tier]
                    const isAll = typeof planName === "string";
                    if (isAll) {
                        const data = planCalculation[planName][tier]
                        allTRs.forEach((TR) => {
                            let details = data["all"]
                            calculatePrices(TR, tier, details, planName, "all")
                            updatePlanId(TR, tier, planName)
                        })
                    } else {
                        // const data = planCalculation[planName][tier]

                        allTRs.forEach((TR) => {
                            const orderNo = TR.id
                            console.log(planName)
                            planName = typeof planName === "string" ? planName : planName[orderNo]
                            console.log(planCalculation, planName, tier)
                            let details = planCalculation[planName][tier]["individual"]
                            calculatePrices(TR, tier, details, planName, "individual")
                            updatePlanId(TR, tier, planName)
                        })
                    }

                })
            }
        }

        function disableGangPlans() {
            for (let i = 1; i <= 3; i++) {
                const plans = document.querySelectorAll(`.plan${i}`)
                plans.forEach((plan, index) => {

                    const planName = plan.value
                    if (planName.includes("_gang") && index != 0) {
                        plan.disabled = true
                    }
                })
            }
        }

        function calculatePrices(TR, tier, details, planName, planType) {
            details = planType === "all" ? details.details : details
            updatePrices(TR, tier, details)
            const planSelect = TR.querySelector(`.plan${tier}`)
            planSelect.value = planName
            planSelect.setAttribute("data-old_name", planName)
        }

        function updatePlanId(TR, tier, planMethod) {
            const plan = TR.querySelector(`.plan-link${tier}`)
            console.log(plan)
            const id = planCalculation[planMethod][tier].id
            plan.href = `${baseURL}/admin/show_plan/${id}`

        }

        if (queryStatus < 4) {
            applyBest()
            disableGangPlans()
        }


        function roundIfMoreThanThreeDecimals(number) {
            const floatValue = parseFloat(number);
            return floatValue.toFixed(3);
            // const numberStr = number.toString();
            // if (numberStr.includes('.') && numberStr.split('.')[1].length > 4) {
            //     return Number(number.toFixed(3));
            // }
            // return number;
        }

    </script>
    <script>
        $(document).ready(function () {
            // Loop through each <tr> with the class 'count'
            $('tr.count').each(function () {

                var row = $(this);
                var totalShipmentCost = $(this).find('.total_shipment_cost');
                var x = 1;
                totalShipmentCost.each(function () {
                    var y = x - 1;
                    var shipcost = $(this).val();
                    var name = ".shipment-cost-per-kg" + x;
                    var kgname = ".shipment_weight_per_kg" + y;
                    var kgtotal = row.closest('tr').find(kgname).val();
                    console.log(kgtotal, shipcost, kgname);

                    var total = shipcost / kgtotal;
                    $(name).val(total.toFixed(2));

                    x++;
                    console.log(name + "ship" + total);
                });

            });
        });

        $(document)
            .off('change.linkedSupervisorQuote', '.linked-supervisor-quote-select')
            .on('change.linkedSupervisorQuote', '.linked-supervisor-quote-select', function () {
                var $select = $(this);
                if ($select.data('skip-ajax') || $select.data('ajax-in-progress')) {
                    return;
                }

                var quoteId = $select.attr('data-quote-id') || $select.data('quote-id');
                var linkedQuoteId = $select.val() || '';
                var previousValue = $select.attr('data-previous-value') || '';
                var $status = $('#linked_supervisor_quote_status_' + quoteId);
                var csrftoken = $('meta[name="csrf-token"]').attr('content');
                var linkUrl = @json(url('admin/us-customer-order-latests'));

                if (!quoteId || String(linkedQuoteId) === String(previousValue)) {
                    return;
                }

                $select.data('ajax-in-progress', true);
                if ($status.length) {
                    $status.text('Saving link...');
                }

                $.ajax({
                    url: linkUrl + '/' + quoteId + '/link-supervisor-quote',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        _token: csrftoken,
                        linked_supervisor_quote_id: linkedQuoteId
                    },
                    headers: {
                        'X-CSRF-TOKEN': csrftoken
                    },
                    success: function (response) {
                        $select.attr('data-previous-value', linkedQuoteId || '');
                        if (response.linked_quote_id && response.linked_quote_ref) {
                            $status.html(
                                'Currently linked with <a target="_blank" href="' + linkUrl + '/' +
                                response.linked_quote_id + '">' + response.linked_quote_ref + '</a>'
                            );
                        } else {
                            $status.text('Select a quote to link instantly (AJAX)');
                        }
                        if (typeof toastr !== 'undefined') {
                            toastr.success(response.message || 'Linked successfully');
                        } else {
                            alert(response.message || 'Linked successfully');
                        }
                    },
                    error: function (xhr) {
                        var message = (xhr.responseJSON && xhr.responseJSON.message)
                            ? xhr.responseJSON.message
                            : 'Failed to link quote';
                        $select.data('skip-ajax', true);
                        $select.val(previousValue).trigger('change');
                        $select.data('skip-ajax', false);
                        if ($status.length) {
                            $status.text(message);
                        }
                        if (typeof toastr !== 'undefined') {
                            toastr.error(message);
                        } else {
                            alert(message);
                        }
                    },
                    complete: function () {
                        $select.data('ajax-in-progress', false);
                    }
                });
            });

    </script>

@stop

