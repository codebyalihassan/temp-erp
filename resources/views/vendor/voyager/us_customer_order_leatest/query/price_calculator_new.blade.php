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
        <style>
            @if(@$_REQUEST['iframe']==1)

            .side-menu {
                display: none !important;
            }

            .side-body {
                margin-left: -5% !important;

            }

            .asad {
                width: 100% !important;
            }

            .navbar {
                display: none !important;
            }

            img {
                width: 70px !important;
                height: 50px !important;
            }

            @endif

            .form {
                margin-top: -51px !important;
            }

            body {
                overflow-x: hidden;
            }

            .para {
                font-size: 10px !important;
            }

            .paras {
                margin-top: -25px !important;
            }

            .paras p {
                width: 116px !important;
            }

            .headlink h2 {
                margin-left: 34px !important;
            }

            .header {
                margin-top: 330px !important;
                margin-left: -30px !important;
            }

            .headlink img {
                width: 80px !important;
                margin-left: -27px !important;
            }

            .line p {
                margin-bottom: -3px !important;
                width: 100% !important;
            }

            .line {
                margin-bottom: 10px !important;
            }

            .tables {
                width: 75% !important;
                line-height: 2px !important;
                margin-top: -3px !important;
            }

            .headlink {
                margin-top: -17px !important;
                width: 65% !important;
            }

            .line-a {
                display: none !important;
            }

            .container-100vh {
                /*min-height: 50vh;*/
                /*max-height: 100vh;*/
                /*height: 100vh;*/
                display: flex;
                /*overflow: hidden;*/
            }

            .listing-container, .detail-container {
                transition: width 0.5s ease;
            }

            .listing-container {
                height: auto;
                width: 100%;
                overflow-y: auto;
            }

            .header h1 {
                margin-left: -82px !important;
                font-size: 73px !important;
            }

            tbody {
                line-height: 0px !important;;
            }

            .detail-container {
                width: 0;
                overflow-y: auto;
                background-color: white;
                padding: 10px 20px;
                margin: 5px 10px;
                display: none;
                position: relative;
            }

            .container-expanded .listing-container {
                width: 58%;
            }

            .container-expanded .detail-container {
                width: 42%;
                display: block;
            }

            .close-icon {
                position: absolute;
                top: 3px;
                width: 30px;
                height: 30px;
                right: 19px;
                font-size: 30px;
                font-weight: 400;
                border: 1px solid red;
                border-radius: 5px;
                cursor: pointer;
                color: red;
                z-index: 2;
                text-align: center;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            object {
                width: 100%;
                height: 100vh
            }

            .dataTables_scrollBody {
                /*min-height: 30vh;*/
                max-height: 60vh;
            }

            span.status {
                font-weight: bold;
            }

            .listing-container::-webkit-scrollbar {
                display: none;
            }
        </style>
        @include('vendor.voyager.us_customer_order_leatest.head')
        @if($order_taking->customer->payments->isEmpty())
            @include('vendor.voyager.blinking-alert', ['title' => "New Customer!","message" => "","color"=>"#5cb35c"])
        @endif
        {{--        @dd($order_taking);--}}

        <div class="modal fade" id="dieline" style="display: none; width: 80%">
            <div class="modal-dialog modal-md">
                <div class="modal-content" style="width: 50%;">
                    <div class="modal-body">
                        <form action="{{ url('admin/us-customer-order-latests/create_order') }}" method="post"
                              enctype="multipart/form-data">
                            {{ csrf_field() }}
                            <div class="modal-header">
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                                <h4 class="modal-title alert alert-danger"
                                    style="text-align: center; margin-bottom: 0px;"><strong
                                        style="font-weight: bold;">Note!</strong> Check Dieline</h4>
                            </div>
                            <div id="asslide">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-default pull-left" data-dismiss="modal">Close
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="page-content edit-add container-fluid container-100vh container-main">
            <div class="listing-container p-3">
                <div class="col-md-1">
                </div>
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
                                            <h4 style="height:0;margin:0;font-weight: bolder;">Query #
                                                {{ $order_taking->order_ref }}</h4>
                                        </div>
                                        @php
                                            $isCanada = !empty($order_taking->customer->address) && Str::contains(strtolower($order_taking->customer->address), 'canada');
                                        @endphp

                                        @if($isCanada)
                                            <span>&#127464;&#127462;</span>
                                        @endif

                                        <img src="/img/qr.png" alt="QR code" style="height:50px;">
                                    </div>
                                </div>
                                <input type="hidden" id="query_id" value="{{$order_taking->id}}">
                                <hr style="margin-top: 0;">
                                @include('vendor.voyager.us_customer_order_leatest.include.logs-detail-table', ['showLogsTotal' => true])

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
                                        <button value="4" name="thisstatus" type="submit" class="btn btn-primary save">
                                            Create Quote
                                        </button>
                                        @if(checkUserRoles("it_department") && $order_taking->status_order==2)
                                            <button value="3" name="thisstatus" type="submit"
                                                    class="btn btn-primary save">Send to Pending Ceo
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </form>

                    </div>
                </div>

            </div>
            <div class="detail-container p-3" style="position: fixed;right: 0;top: 68px;">
                <span class="close-icon" onclick="hideDetails(this)">×</span>
                <div class="detail-content" style="margin-top: -35px">
                    <style>
                        * {
                            padding: 0px;
                            margin: 0px;
                            box-sizing: border-box;

                        }

                        .form {
                            width: 235mm;
                            margin: auto;
                            height: 297mm;
                            color: black;
                        }

                        .headlink {
                            display: flex;
                            justify-content: space-between;

                        }

                        .header h1 {
                            transform: rotate(-90deg);
                            float: left;
                            margin-top: -671px;
                            margin-left: -147px;
                            font-size: 130px;


                        }

                        .para {
                            margin-left: 37px;
                            text-align: justify;
                            font-size: larger;
                            color: #000000;

                        }

                        .line {
                            border-bottom: 1px solid black;
                            width: 80%;
                            font-weight: bold;
                            margin-top: 15px;

                        }

                        .info {
                            display: flex;
                            font-size: larger;

                        }

                        .paras p {
                            padding-left: 10px;
                            padding-top: 10px;
                        }

                        .tables {
                            width: 670px;
                            margin-top: 15px;
                            margin-left: 67px;
                            font-size: larger;
                            font-weight: bold;

                        }

                        .line-a {
                            display: flex;
                            width: 636px;
                            justify-content: space-between;
                            margin-top: 25px;
                        }

                        @media print {
                            body {
                                width: 210mm;
                            }

                            @page :blank {
                                display: none;
                            }
                        }

                        td, th {
                            padding: 5px;
                        }

                    </style>


                </div>
            </div>
        </div>

        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>


        <div id="rate-logs-model" class="modal fade" tabindex="-1" style="margin: 0px !important;">
            <div class="modal-dialog" style="margin: 0px !important;">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Rate Report</h5>
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                    </div>
                    <div class="modal-body">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                        {{--                    <button type="button" class="btn btn-primary">Save</button>--}}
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


    <script>
        const allPremiumPrices = getAllPremiumPercentage()
        const wpsAll = JSON.parse(document.getElementById("wpsAll").value)
        const bestPlan = JSON.parse(document.getElementById("bestPlan").value)
        const plans_All = JSON.parse(document.getElementById("plans").value)
        const planCalculation = JSON.parse(document.getElementById("planCalculation").value)
        const queryStatus = parseInt(document.getElementById("queryStatus").value)
        const isManager = parseInt(document.getElementById("isManager").value)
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

        $('#myForm').submit(async function (event) {

            console.log(event.target)
            // if()
            event.preventDefault();
            // const response = await $.get(queryStatusCheckUrl)
            // if (parseInt(response) === 4) {
            //     if (isAdmin) {
            //         const isConfirm = confirm("Some one is already make the Quote, Do you want to replace Prices")
            //         if (isConfirm) {
            //             submitForm()
            //         }
            //     } else {
            //         alert("Prices has been Changed from CEO.")
            //     }
            // } else {
            const isConfirm = confirm("Are you sure to want to submit?")
            if (isConfirm) {
                submitForm(this)
            }
            // }

        });

        function submitForm(form) {
            $(".fulltable").find(".count").each(function (index) {
                $(this).find(".shipment_weight").attr('name', 'wps[' + index + '][]');
                $(this).find(".weight_single").attr('name', 'weight[' + index + '][]');
                $(this).find(".shipment-cost-unit").attr('name', 'shipment_cost_unit[' + index + '][]');
                $(this).find(".shipment-cost-per-kg").attr('name', 'shipment_cost_per_kg[' + index + '][]');
                $(this).find(".total_shipment_cost").attr('name', 'total_shipment_cost[' + index + '][]');
                $(this).find(".product_cost_new").attr('name', 'product_cost_new[' + index + '][]');
                $(this).find(".product_cost_per_kg").attr('name', 'product_cost_per_kg[' + index + '][]');
                $(this).find(".total_product_cost").attr('name', 'total_product_cost[' + index + '][]');
                $(this).find(".total-unit-price").attr('name', 'total_unit_price[' + index + '][]');
                $(this).find(".extra_price").attr('name', 'extra_price[' + index + '][]');
                $(this).find(".premium_percentage").attr('name', 'premium_percentage[' + index + '][]');
                $(this).find(".premium_amount").attr('name', 'premium_amount[' + index + '][]');
                $(this).find(".calculated-unit-price").attr('name', 'calculate_price[' + index + '][]');
                $(this).find(".suggested-unit-price").attr('name', 'suggested_price[' + index + '][]');
                $(this).find(".final-cost").attr('name', 'final_cost[' + index + '][]');
                $(this).find(".total-price").attr('name', 'price[' + index + '][]');
                $(this).find(".old-suggested-unit-price").attr('name', 'old_suggested[' + index + '][]');
                $(this).find(".old-final-cost").attr('name', 'old_final_cost[' + index + '][]');
                $(this).find(".old-total-price").attr('name', 'old_total[' + index + '][]');
                $(this).find(".plan").attr('name', 'plan[' + index + '][]');

            });
            $.each($('.plan'), function (index, plan) {
                plan.removeAttribute("disabled");
            });
            $(form).unbind('submit').submit();
            $('.error').empty();
        }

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

        $(document).on('dblclick', '.suggested-unit-price', function (e) {
            const parent = e.target.closest(".parentSingle")
            const showDiv = parent.querySelector(".showDiv")
            showDiv.classList.remove("hide")
        });

        $(document).on('click', '.removeShowDiv', function (e) {
            const parent = e.target.parentElement
            const showDivs = parent.querySelectorAll(".showDiv")
            showDivs.forEach((showDiv) => {
                showDiv.classList.add("hide")
            })
        });

        $(document).on("keyup change", ".suggested-unit-price", function () {
            const cost = $(this).val();
            const number = $(this).data("number")
            const TR = this.closest('tr.count');
            const weight = $(TR).find('.weight_single').val();
            const price = $(TR).find(`.qty${number}_main`).val();
            $(TR).find(`.price${number}_main`).val((cost * price).toFixed(3));
            $(TR).find(`.shipment_cost${number}`).val(((cost / weight) * 1000).toFixed(3));
        })

        $(document).on("keyup change", ".extra_price", function (e) {
            const TR = e.target.closest('tr.count');
            const tier = e.target.getAttribute("data-number")
            const oldExtraPrice = e.target.getAttribute("data-old_extra_price")
            handelExtraPriceChange(TR, tier, oldExtraPrice)
            e.target.setAttribute("data-old_extra_price", e.target.value)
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

        function updateCalculatedPrice(TR, tier = false) {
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
            previousSuggested = previousSuggested ? JSON.parse(previousSuggested) : null
            shipmentCostUnit.forEach(function (element, index) {
                if (!tier || parseInt(tier) === (index + 1)) {
                    const shipmentCost = element?.value ? parseFloat(element.value) : 0
                    const productCost = parseFloat(productCostNew[index].value)
                    const extraPrice = (extraPrices.length && extraPrices[index].value) ? parseFloat(extraPrices[index].value) : 0
                    const calculatedPrice = shipmentCost + productCost
                    // const calculatedPrice = productCost


                    const qty = qty_main[index]?.value ? parseInt(qty_main[index].value) : 0
                    totalUnitPrice[index].value = calculatedPrice.toFixed(3)
                    const totalCost = calculatedPrice * qty
                    const percentage = getPercentageOfPrice(totalCost)
                    const total = getPercentagePrice(totalCost, percentage)
                    let updatedCalculatedPrice = (total / qty) + extraPrice

                    premiumPercentage[index].value = `${percentage} %`
                    console.log("updatedCalculatedPrice", updatedCalculatedPrice)
                    const calculatedPriceShowValue = parseFloat(updatedCalculatedPrice.toFixed(3))
                    calculatedUnitPrice[index].value = calculatedPriceShowValue


                    let calculatedToolTipPrice = calculatedUnitPrice[index].getAttribute("title")
                    if (calculatedToolTipPrice) {
                        calculatedToolTipPrice = parseFloat(calculatedToolTipPrice)
                        if (calculatedToolTipPrice !== calculatedPriceShowValue) {
                            let color;
                            if (calculatedToolTipPrice > calculatedPriceShowValue) {
                                color = "green"
                            } else {
                                color = "red"
                            }
                            calculatedUnitPrice[index].style.color = color
                            calculatedUnitPrice[index].style.fontWeight = 'bold'
                        }
                    }

                    premiumAmount[index].value = (total - totalCost).toFixed(3)
                    if (previousSuggested) {
                        updatedCalculatedPrice = parseFloat(previousSuggested[index]) + extraPrice
                    }
                    console.log("totalaaaaa", previousSuggested,updatedCalculatedPrice)

                    updatedCalculatedPrice = roundIfMoreThanThreeDecimals(updatedCalculatedPrice)
                    console.log("compare new", updatedCalculatedPrice)
                    console.log("total", total)
                    suggestedUnitPrice[index].value = parseFloat(updatedCalculatedPrice);

                    const totalPriceOverAll = parseFloat(updatedCalculatedPrice) * qty
                    finalCost[index].value = parseInt(totalPriceOverAll / parseFloat(shipment_weight[index].value))
                    // totalPrice[index].value = total.toFixed(2)
                    totalPrice[index].value = totalPriceOverAll.toFixed(3)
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

            })

        }

        function handelExtraPriceChange(TR, tier, oldExtraPrice) {
            const calculatedUnitPrice = TR.querySelectorAll(".calculated-unit-price")
            const suggestedUnitPrice = TR.querySelectorAll(".suggested-unit-price")
            const finalCost = TR.querySelectorAll(".final-cost")
            const totalPrice = TR.querySelectorAll(".total-price")
            const shipment_weight = TR.querySelectorAll(".shipment_weight")
            const qty_main = TR.querySelectorAll(".qty_main")
            const extraPrices = TR.querySelectorAll(".extra_price")
            extraPrices.forEach(function (element, index) {
                if (parseInt(tier) === (index + 1)) {
                    oldExtraPrice = oldExtraPrice !== "" ? parseFloat(oldExtraPrice) : 0
                    const extraPrice = (extraPrices.length && extraPrices[index].value) ? parseFloat(extraPrices[index].value) : 0
                    const qty = qty_main[index]?.value ? parseInt(qty_main[index].value) : 0
                    if (oldExtraPrice > extraPrice) {
                        let margin = oldExtraPrice - extraPrice
                        calculatedUnitPrice[index].value = (parseFloat(calculatedUnitPrice[index].value) - margin).toFixed(3)
                        suggestedUnitPrice[index].value = (parseFloat(suggestedUnitPrice[index].value) - margin).toFixed(3)
                    } else {
                        let margin = extraPrice - oldExtraPrice
                        calculatedUnitPrice[index].value = (parseFloat(calculatedUnitPrice[index].value) + margin).toFixed(3)
                        suggestedUnitPrice[index].value = (parseFloat(suggestedUnitPrice[index].value) + margin).toFixed(3)
                    }
                    const totalPriceOverAll = parseFloat(suggestedUnitPrice[index].value) * qty
                    finalCost[index].value = parseInt(totalPriceOverAll / parseFloat(shipment_weight[index].value))
                    totalPrice[index].value = totalPriceOverAll.toFixed(3)

                }

            })

        }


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
            const params = new URLSearchParams(window.location.search);

            if (params.get('percentageadd')) {
                const percentageAdd = parseInt(params.get('percentageadd'), 10);
                percentage += percentageAdd;
            }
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
            console.log(data, 'range');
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
            console.log(TR);
            console.log(details);
            const orderNo = TR.id
            const singleDetail = details[orderNo]
            let sumMainTotal = 0;
            $.each(details, function (key, value) {
                sumMainTotal += value.main_total;
            });

            const planTotalCostElement = TR.querySelector(`.plan_total_cost${tier}`);
            if (planTotalCostElement) {
                planTotalCostElement.textContent = `Total Cost This Project: ${sumMainTotal.toFixed(0)}`;
            }

            console.log("singleDetail", singleDetail)
            const productCost = singleDetail.total
            const qty = singleDetail.qty
            const wps = wpsAll[orderNo][tier - 1]
            const shipment = singleDetail.shipment


            TR.querySelector(`.total_product_cost${tier}`).value = productCost.toFixed(3)
            TR.querySelector(`.product_cost_new${tier}`).value = (productCost / qty).toFixed(3)
            TR.querySelector(`.product_cost_per_kg${tier}`).value = (productCost / wps).toFixed(3)

            TR.querySelector(`.total_shipment_cost${tier}`).value = shipment.toFixed(3)
            TR.querySelector(`.shipment-cost-unit${tier}`).value = (shipment / qty).toFixed(3)
            TR.querySelector(`.shipment-cost-per-kg${tier}`).value = (shipment / wps).toFixed(3)
            updateCalculatedPrice(TR, tier)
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
                    const planNames = bestPlan.bestPlans

                    let planName = planNames[tier]
                    // console.log(planNames,planName,'planarrayd');

                    const isAll = typeof planName === "string";
                    if (isAll) {
                        console.log('planNames')
                        console.log(planNames)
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
                            console.log(planName, '034152888')

                            let planName2 = typeof planName === "string" ? planName : planName[orderNo]
                            console.log(planCalculation, planName2, tier, '03330000')
                            let details = planCalculation[planName2][tier]["individual"]

                            calculatePrices(TR, tier, details, planName2, "individual")
                            updatePlanId(TR, tier, planName2)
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
            console.log(planName, 'testtttt', details, tier, TR)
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
            console.log("here")
            applyBest()
            disableGangPlans()
        }


        function roundIfMoreThanThreeDecimals(number) {
            const floatValue = parseFloat(number);
            return floatValue.toFixed(3);
        }

        $(document).ready(function () {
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
                    $(name).val(total.toFixed(3));

                    x++;
                    console.log(name + "ship" + total);
                });

            });
        });

        function handelTabs(selectElement) {
            const selectedOption = selectElement.options[selectElement.selectedIndex]
            const tab_id = selectedOption.getAttribute("data-id")
            const container = selectElement.closest(".container-main")
            const tabContent = container.querySelector(".tab-content")
            const tabs = tabContent.querySelectorAll(".tab-pane")
            tabs.forEach((tab) => {
                if (tab.id === tab_id) {
                    if (!tab.classList.contains("active")) {
                        tab.classList.add("active")
                    }
                } else {
                    if (tab.classList.contains("active")) {
                        tab.classList.remove("active")
                    }
                }
            })
        }


        async function showDetails(button, linkType = null) {
            const url = button.getAttribute("data-action")
            if (url) {
                let html;
                if (linkType === "pdf") {
                    html = makePdfViewHTML(url)
                } else {
                    html = await getHTMLOfDetail(url)
                }
                const container = button.closest(".container-main")
                const detailContent = container.querySelector('.detail-content');
                container.classList.add('container-expanded');
                detailContent.innerHTML = html;
                updateSelectBoxes(detailContent)
            }

        }

        function hideDetails(button) {
            const container = button.closest(".container-main")
            container.classList.remove('container-expanded');
        }

        async function getHTMLOfDetail(url) {
            try {
                return await $.get(url);
            } catch (error) {
                console.error("Error fetching data:", error);
                return null;
            }
        }

        function updateSelectBoxes(container) {
            const selectBoxes = container.querySelectorAll("select")
            selectBoxes.forEach((select) => {
                $(select).select2()
            })
        }

        function makePdfViewHTML(url) {
            return `<div style="width: 100%"><object data="${url}" type="application/pdf"><p>Unable to display PDF file. <a href="${url}">Download</a> instead.</p></object></div>`

        }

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


    </script>
@stop

