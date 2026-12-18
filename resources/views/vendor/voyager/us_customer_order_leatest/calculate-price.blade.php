@extends('voyager::master')
@if(checkUserRoles("admin"))
    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop
    @section('css')
        <style>
            .logs-heading {
                display: flex;
                justify-content: space-between;
            }

            .collapse-icon {
                cursor: pointer;
            }

            .heading-tab {
                width: 100%;
                background-color: rgb(222, 222, 222);
                padding: 5px;
                margin-top: 10px;
                display: flex;
                justify-content: space-between;
            }

            .singleContainer {
                width: 100%;
            }

            .product-image-area {
                width: 100%;
                display: flex;
                align-items: center;
            }

            .product-image-area .product-image {
                width: 50%;
                padding: 15px;
            }

            .product-image-area .product-image img {
                width: 100%;
            }

            .project-detail-heading {
                text-align: center;
                background-color: rgb(222, 222, 222);
                border-radius: 20px;
                padding: 5px 0;
                margin: 10px 0;
            }

            .finishes-material-heading {
                background-color: rgb(222, 222, 222);
                border-radius: 20px;
                /*padding: 10px;*/
                margin: 10px 0;
                display: flex;
                flex-direction: column;
            }

            .finishes-material-heading .heading {
                width: 100%;
                padding: 10px 15px;
                display: flex;
                justify-content: space-between;
            }

            .project-detail {
                width: 100%;
                display: flex;
                margin-top: 10px;
                gap: 10px;
            }

            .card {
                display: flex;
                flex-direction: column;
                padding-left: 5px;
                border-radius: 5px;
            }

            .delivery-info, .die-info {
                width: 50%;
            }

            .die-info button {
                padding: 5px 8px !important;
            }

            .project-detail h4 {
                text-align: center;
                padding-top: 5px;
            }

            .project-detail .card {
                height: 110px;

            }

            .tiers-heading {
                width: 100%;
                display: flex;
                justify-content: end;
                background-color: #414040;
                color: white;
            }

            /*.relativeForScrolling {*/
            /*    position: relative;*/
            /*}*/

            .static-tiers-heading {
                position: sticky;
                top: 60px;
            }

            .tiers-heading .single-tier {
                font-weight: bold;
            }

            .single-tier {
                width: 30%;
                text-align: center;
                border: 1px solid;
            }

            .boxArea .skuNameAndQuantity:last-child .single-tier {
                border-bottom: none;
            }

            .shipment-weight {
                width: 100% !important;
                text-align: center;
                border: 1px solid;
            }

            .singleSkuDetail {
                display: flex;
                flex-direction: row;
                width: 100%;
                border: 1px solid;
                margin-top: 5px;
            }

            .singleSkuDetail .skuCount {
                width: 10%;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            .skuNameAndQuantity {
                width: 90%;
                display: flex;
                flex-direction: column;
                /*border: 1px solid;*/
            }

            .skuNameAndQuantity .skuName {
                width: 100%;
                text-align: center;
            }

            .skuNameAndQuantity .skuQuantity {
                width: 100%;
                display: flex;
            }

            .skuName {
                font-weight: bold;

                border: 1px solid;
                border-top: none;
                border-bottom: none;
            }

            .skuQuantity .single-tier {
                width: 33.33% !important;
            }

            .shipmentArea {
                background-color: #ffff9c;
            }

            .productArea {
                background-color: #aef8ae;
            }

            .estimationArea {
                background-color: lightblue;
            }

            .oldArea {
                background-color: #E3BEC6;
            }

            .boxArea {
                display: flex;
                width: 100%;
                border-left: 1px solid;
                border-bottom: 1px solid;
            }

            .boxArea .title {
                width: 10%;
                display: flex;
                justify-content: center;
                align-items: center;
                transform: rotate(-90deg);
                font-weight: bold;
                font-size: 15px;
            }

            .boxArea .boxAreaCalculation {
                width: 90%;
                display: flex;
                flex-direction: column;
            }

            .boxAreaCalculation .skuNameAndQuantity {
                width: 100% !important;
            }

            .single-tier input {
                width: 100%;
                background-color: transparent;
                border: none;
            }

            .shipment-weight input {
                width: 100%;
                background-color: transparent;
                border: none;
            }

            .tier-1, .tier-2 {
                border-right: none;

            }

            .plansArea {
                width: 100%;
                display: flex;
                justify-content: end;
                margin: 10px 0;
            }

            .plansArea .single-tier-plan {
                width: 30%;
                display: flex;
                gap: 10px;
                padding: 0 10px;
                flex-direction: column;
            }

            .plansArea .single-tier-plan select {
                width: 100%;
                height: 28px;
                border-radius: 10px;
            }

            .plansArea .single-tier-plan .planLink {
                width: 100%;
                text-align: center;
            }

            .plansArea .single-tier-plan .planLink a {
                text-decoration: none;
                height: 20px;
                background-color: grey;
                color: white;
                padding: 5px 9px;
                /*border-radius: 10px;*/
            }

            @if(isMobileDevice())

            .container-fluid, .panel-body {
                margin: 0 !important;
                padding: 0 !important;
            }
            .container-fluid{
                width: 100vw !important;
                overflow-x: hidden;
            }

            @endif

            .single-tier input {
                text-align: center;
                color: black;
            }

            .dots_loader {
                width: 13.4px;
                z-index: 3;
                height: 13.4px;
                background: #474bff;
                color: #474bff;
                border-radius: 50%;
                box-shadow: 22.4px 0, -22.4px 0;
                animation: dots_loader-u8fzftmd 1s infinite linear alternate;
            }

            .dots_loader_overlay {
                position: fixed;
                top: 0;
                z-index: 2;
                height: 100vh;
                background-color: rgba(0, 0, 0, 0.4);
                width: 100%;
            }

            @keyframes dots_loader-u8fzftmd {
                0% {
                    box-shadow: 22.4px 0, -22.4px 0;
                    background: ;
                }

                33% {
                    box-shadow: 22.4px 0, -22.4px 0 rgba(71, 75, 255, 0.13);
                    background: rgba(71, 75, 255, 0.13);
                }

                66% {
                    box-shadow: 22.4px 0 rgba(71, 75, 255, 0.13), -22.4px 0;
                    background: rgba(71, 75, 255, 0.13);
                }
            }

            .main_loader_inner {
                position: fixed;
                z-index: 3;
                left: 50%;
                top: 50%;
                transform: translate(-50%, -50%);
            }

            .main_dots_loader {
                display: none;
            }

            input[type="number"]::-webkit-inner-spin-button,
            input[type="number"]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .finishes, .material {
                width: 100%;
            }

            .material .card {
                margin-top: 10px;
                padding: 10px 15px;
            }

            .finishes .card .attribute-heading {
                width: 100%;
            }

            .finishes .card .attribute-heading label {
                background-color: rgb(222, 222, 222);
                font-weight: bold;
                font-size: 14px;
                border-radius: 20px;
                padding: 8px 10px;
            }

            .checkBoxes {
                width: 100%;
                display: flex;
                flex-direction: column;
                padding-left: 20px;
                cursor: pointer;
            }

            .finishes .card .checkBoxes .children {
                padding-left: 30px;
            }

            .material .card label {
                font-weight: bold;
                font-size: 15px;
                width: 100%;
            }

            .material .card label span {
                font-size: 13px;
            }

            .productNameAndCategory {
                width: 50%;
                display: flex;
                justify-content: center;
                align-items: center;
            }

            .productNameAndCategory .table {
                width: 60%;
            }

            .productNameAndCategory .table th {
                font-weight: bold;
            }

            .finishesAndMaterialDetails {
                color: black;
                padding: 0 15px 10px 15px;
            }

            .logsData {
                width: 100%;
                display: flex;
                flex-direction: column;
                border: 1px solid;
            }


            .logsDataHeading {
                background-color: #f8fafc;
            }

            .logsDataContent {
                width: 100%;
                display: flex;
                flex-direction: column;
                border-bottom: 1px solid;
            }

            .singleLogData {
                width: 100%;
                display: flex;
                align-items: center;
                border: 1px solid;
            }

            .singleLogData .profile {
                width: 20%;
            }

            .singleLogData .to, .singleLogData .from {
                width: 25%;
            }

            .singleLogData .time {
                width: 30%;
            }

            .singleLogColumn {
                border-right: 1px solid;
                padding-left: 5px;
                font-size: 10px;
            }

            .singleLogColumnNotProfile {
                height: 70px;
                display: flex;
                align-items: center;
            }

            .singleLogHead {
                padding: 10px;
                font-weight: bold;
                font-size: 12px !important;
            }

            .dieLineArea {
                display: flex;
                justify-content: space-between;
                align-items: center;
            }

            .area {
                display: flex;
                flex-direction: column;
            }

            @media (max-width: 450px) {
                .calculationArea {
                    width: 95% !important;
                    /* Adjust other styles as needed */
                }
            }

            .toolTipArea{
                position: relative;
            }

            .tooltip {
                position: absolute;
                top: -20px;
                left: 50%;
                transform: translateX(-50%);
                background-color: #333;
                color: #fff;
                padding: 4px;
                border-radius: 5px;
                font-size: 9px;
                visibility: hidden;
                opacity: 0;
                transition: opacity 0.3s, visibility 0.3s;
                z-index: 100;
            }
            .tooltip.visible {
                visibility: visible;
                opacity: 1;
            }
        </style>
    @stop

    @section('content')
        @php $isQuoteCreated = $order_taking->status_order > 3; @endphp
        <div class="main_dots_loader">
            <div class="main_loader_inner">
                <div class="dots_loader"></div>
            </div>
            <div class="dots_loader_overlay"></div>
        </div>

        <div class="page-content edit-add container-fluid container-100vh container-main">
            <div class="panel panel-bordered">

                @if(!$isQuoteCreated)
                    <form action="{{ url("admin/us-customer-order-latests/calculate_price/{$order_taking->id}") }}"
                          method="POST" enctype="multipart/form-data">

                        {{ csrf_field() }}
                        {{ method_field('put') }}
                        @endif
                        <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                            <div style="margin-bottom: 10px;">
                                <div
                                    style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                    <div style="margin-right: 1rem;">
                                        <h4 style="height:0;margin:0;font-weight: bolder;">Query # <span
                                                style="font-weight: bold">{{$order_taking->order_ref}}</span>
                                            @if($order_taking->parent)
                                                (Duplicate from <a target="_blank"
                                                                   href="{{url("admin/us-customer-order-latests")}}/{{$order_taking->id}}"
                                                                   style="font-weight: bold">{{$order_taking->parent->order_ref}}</a>
                                                )
                                            @endif
                                        </h4>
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
                            <hr style="margin-top: 0;">
                            <div class="singleContainer">
{{--                                <div class="logs-heading">--}}
{{--                                    <h4>Logs Detail--}}
{{--                                        ({{timeDifferenceForLogs($order_taking->created_at,date("Y-m-d H:i:s"))}})</h4>--}}
{{--                                    <div class="collapse-icons">--}}
{{--                                        <i class="fa-solid fa-chevron-right collapse-open collapse-icon"--}}
{{--                                           style="display: none"></i>--}}
{{--                                        <i class="fa-solid fa-chevron-down collapse-close collapse-icon"></i>--}}
{{--                                    </div>--}}
{{--                                </div>--}}
{{--                                <div class="collapse-area">--}}
{{--                                    <div class="logsData">--}}
{{--                                        <div class="logsDataContent logsDataHeading">--}}
{{--                                            <div class="singleLogData">--}}
{{--                                                @foreach(["profile"=>"User","to"=>"To","from"=>"From","time"=>"Time Consumed"] as $logKey => $logDataHead)--}}
{{--                                                    <div class="{{$logKey}} singleLogColumnP">--}}
{{--                                                        <div class=" singleLogColumn singleLogHead">--}}
{{--                                                            {{$logDataHead}}--}}
{{--                                                        </div>--}}
{{--                                                    </div>--}}
{{--                                                @endforeach--}}
{{--                                            </div>--}}
{{--                                        </div>--}}
{{--                                        <div class="logsDataContent">--}}
{{--                                            @foreach($order_taking->logs_time as  $log)--}}
{{--                                                <div class="singleLogData">--}}
{{--                                                    <div class="singleLogColumn profile" style="display: flex;flex-direction: column;align-items: center">--}}
{{--                                                        <div class="profile-name-icon"--}}
{{--                                                             style="background-color: {{@$log["color"]}};">{{@$log["user"]}}</div>--}}
{{--                                                        <div style="font-size: 12px">--}}
{{--                                                            {{@$log["complete_name"]}}--}}
{{--                                                        </div>--}}
{{--                                                    </div>--}}
{{--                                                    <div--}}
{{--                                                        class="singleLogColumnNotProfile singleLogColumn from">{{$log["old_values"]}}</div>--}}
{{--                                                    <div--}}
{{--                                                        class="singleLogColumnNotProfile singleLogColumn to">{{$log["new_values"]}}</div>--}}
{{--                                                    <div--}}
{{--                                                        class="singleLogColumnNotProfile singleLogColumn time">{{$log["actual_dif"]}}</div>--}}
{{--                                                </div>--}}
{{--                                            @endforeach--}}
{{--                                        </div>--}}
{{--                                    </div>--}}
{{--                                </div>--}}

                            </div>
                            <div class="card">
                                <label>Date: <span>{{date("m/d/Y",strtotime($order_taking->job_date))}}</span></label>
                                <label>Customer: <span>{{$order_taking->customer->company_name}}</span></label>
                                <label>Sale Person: <span>{{$order_taking->sale_represent->name}}</span></label>
                                @if(!$isQuoteCreated)
                                    <input type="hidden" value="1" name="isMobile">
                                @endif
                            </div>


                            <table style="width: 100%">
                                <tbody id="acc_table" style="width: 100%">
                                @foreach($order_taking->order_Detail as $key => $detail)
                                    <input type="hidden" name="editid[]" value="{{$detail->id}}">
                                    <tr class="count" style="width: 100%" data-key="{{$key}}" data-id="{{$detail->id}}">
                                        <td style="width: 100%">
                                            <div class="singleContainer">
                                                <div class="heading-tab">
                                                    <h2>Project {{$key+1}}</h2>
                                                    <div class="collapse-icons">
                                                        <i class="fa-solid fa-chevron-right collapse-open collapse-icon"
                                                           style="display: none"></i>
                                                        <i class="fa-solid fa-chevron-down collapse-close collapse-icon"></i>
                                                    </div>
                                                </div>

                                                <div class="collapse-area">
                                                    <div class="product-image-area">
                                                        <div class="product-image">
                                                            <img
                                                                src="{{url("storage")}}/{{$detail->usOrderdelImg->name}}"
                                                                {{--                                                            src="https://erp.print247.us/img/box2.png"--}}
                                                                alt="">

                                                            <h5>{{$typesNames[$detail->type]}}</h5>
                                                            <h6>{{$detail->usOrderdelImg->img_name}}</h6>
                                                        </div>
                                                        <div class="productNameAndCategory">
                                                            <table class="table table-bordered">
                                                                @php
                                                                    $oldDimensions = array_column($detail->dimensions_as_array,"old");
                                                                    $new = array_column($detail->dimensions_as_array,"inch");
                                                                    $isChanged = !empty(array_diff_assoc($oldDimensions, $new)) || !empty(array_diff_assoc($new, $oldDimensions));
                                                                @endphp
                                                                <tr>
                                                                    <th></th>
                                                                    <th @if($isChanged) colspan="2" @endif>Inches</th>
                                                                    <th>MM</th>
                                                                </tr>
                                                                @foreach($detail->dimensions_as_array as $dimKey => $dimension)
                                                                    <tr>
                                                                        <th>{{$dimension["name"]}}</th>
                                                                        @if($isChanged)
                                                                            <td style="color: red">
                                                                                @if($dimension["old"] != $dimension["inch"])
                                                                                    {{$dimension["old"]}}
                                                                                @endif
                                                                            </td>
                                                                        @endif
                                                                        <td @if($isChanged && $dimension["old"] != $dimension["inch"]) style="color: green" @endif>{{$dimension["inch"]}}</td>
                                                                        <td>{{$dimension["mm"]}}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </table>
                                                        </div>
                                                    </div>
                                                    <div class="project-detail-heading">
                                                        <h3>Project Detail</h3>
                                                    </div>
                                                    <div class="project-info">
                                                        <div class="card">
                                                            <label>Project Name:
                                                                <span>{{$detail->job_name}}</span></label>
                                                            <label>No of Sku:
                                                                <span>{{$detail->no_of_qty}}</span></label>
                                                        </div>
                                                    </div>
                                                    <div class="project-detail">
                                                        <div class="delivery-info">
                                                            <div class="card">
                                                                <h4>Delivery Info</h4>
                                                                <span>{{$detail->shipmentService->service}}</span>
                                                                <span>{{$detail->shipmentService->time}}</span>
                                                            </div>
                                                        </div>

                                                        @php

                                                            $area = $detail->area;
                                                            $oldArea = $detail->old_area;
                                                            if($detail->type == 1){
                                                                $calculatedArea = $detail->area_calculate_check;
                                                                $snapArea = $calculatedArea["sa"];
                                                                $flapArea = $calculatedArea["sas"];
                                                            }
                                                        @endphp

                                                        <div class="die-info">
                                                            <div class="card" style="padding: 10px">
                                                                <h4>Dile Info</h4>
                                                                <div class="dieLineArea">
                                                                    <div class="area">
                                                                        <span>Area: {{$area}}
                                                                            @if(round($area) != round($oldArea)) (<span style="color:red;"></span>)@endif
                                                                        </span>
                                                                        @if($detail->type == 1)
                                                                            <span><span
                                                                                    style="@if(!checkIfAreaIsUnderSpecificPercentage($area, $snapArea)) color:red; @endif font-weight: bold;">Snap Area:</span> {{$snapArea}}</span>
                                                                            <span><span
                                                                                    style="@if(!checkIfAreaIsUnderSpecificPercentage($area, $flapArea)) color:red; @endif font-weight: bold;">Short Flap Area:</span> {{$flapArea}}</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="dieImage">
                                                                    <span><button type="button"
                                                                                  class="btn btn-primary view_image"
                                                                                  data-src="{{$detail->file}}">Area File</button></span>
                                                                    </div>
                                                                </div>

                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="project-detail-heading">
                                                        <h3>Sku Detail</h3>
                                                    </div>
                                                    <div class="calculationArea">
                                                        @php $isFirstDetail = $key == 0;@endphp
                                                        @include("vendor.voyager.us_customer_order_leatest.calculate-price-calculation",compact("order_taking","detail",'isFirstDetail'))
                                                    </div>
                                                </div>

                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            @php
                                $enable=0;
                            @endphp



                            @if(Auth::user()->hasRole('manager'))
                                <input type="hidden" name="savestatus" value="1">
                            @endif
                            @if(!$isQuoteCreated)
                                <div class="col-md-12">
                                    <button type="submit" class="btn btn-primary save">{{ "Update" }}</button>
                                </div>
                            @endif
                        </div>
                        @if(!$isQuoteCreated) </form>
                @endif

            </div>
        </div>

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endif

@section('javascript')
    <script>
        const queryId = '{{$order_taking->id}}'
        const queryStatus = '{{$order_taking->status_order}}'


        $(document).on("click",".toolTipArea",function(e){
            const toolTipArea = e.target.matches(".toolTipArea") ? e.target : e.target.closest(".toolTipArea")
            const tooltip = toolTipArea.querySelector(".tooltip")
            hideToolTips(tooltip)
        })

        function hideToolTips(except = null){
            const tooltips = document.querySelectorAll(".tooltip")
            tooltips.forEach((tooltip) => {
                if(tooltip === except){
                    tooltip.classList.add("visible")
                }else{
                    tooltip.classList.remove("visible")
                }
            })
        }

        document.addEventListener("DOMContentLoaded", function () {
            let startX, endX;

            const inputs = document.querySelectorAll('.suggested_price');

            inputs.forEach(function (input) {
                input.addEventListener('touchstart', function (e) {
                    startX = e.touches[0].clientX; // Record the starting touch position
                });

                input.addEventListener('touchmove', function (e) {
                    endX = e.touches[0].clientX; // Record the current touch position during movement
                });

                input.addEventListener('touchend', function (e) {
                    const swipeDistance = Math.abs(endX - startX); // Calculate the swipe distance

                    if (swipeDistance > 50) {
                        if (startX < endX) {
                            handleSuggestions(e);
                        } else if (startX > endX) {
                            hideSuggestions(e.target);
                        }
                    }
                });
            });

            document.addEventListener("click",function(e){
                if(!e.target.matches(".toolTipArea") && !e.target.closest("div").matches(".toolTipArea")){
                    hideToolTips()
                }
            })

        });

        $(document).on("click", ".collapse-icon", function (e) {
            const icon = e.target
            const singleContainer = icon.closest(".singleContainer")
            const collapseIcons = singleContainer.querySelector(".collapse-icons")
            const hideShortDetails = singleContainer.querySelector(".hideShortDetails")
            const icons = collapseIcons.querySelectorAll("i")
            const collapseArea = singleContainer.querySelector(".collapse-area")
            if (icon.classList.contains("collapse-close")) {
                collapseArea.style.display = "none"
                if (hideShortDetails) {
                    hideShortDetails.style.display = "block"
                }
            } else {
                collapseArea.style.display = "block"
                if (hideShortDetails) {
                    hideShortDetails.style.display = "none"
                }
            }
            icons.forEach((singleIcon) => {
                if (icon === singleIcon) {
                    singleIcon.style.display = "none"
                } else {
                    singleIcon.style.display = "block"
                }
            })

        })

        function checkPlanType(name) {
            const gang = name.includes("_gang")
            const individual = name.includes("_individual")
            return gang ? "gang" : (individual ? "individual" : "all")
        }

        $(document).on("change", ".plan", function (e) {
            showDotsLoader()
            const plan = e.target
            const name = plan.value
            const tier = plan.getAttribute("data-tier")
            const planType = checkPlanType(name)


            const plans = document.querySelectorAll(`.plan-${tier}`)
            if (["gang", "all"].includes(planType)) {
                plans.forEach((singlePlan) => {
                    singlePlan.value = name
                })
            } else {
                let previousIsGangOrAll = false
                plans.forEach((singlePlan) => {
                    if (["gang", "all"].includes(checkPlanType(singlePlan.value))) {
                        previousIsGangOrAll = true
                        return false;
                    }
                })
                if (previousIsGangOrAll) {
                    plans.forEach((singlePlan) => {
                        if (singlePlan !== plan) {
                            const moveOption = singlePlan.querySelector(".move")
                            moveOption.classList.remove("hide")
                            singlePlan.value = "best"
                        }
                    })
                }
            }
            setTimeout(updateCalculation, 1000);

        })

        function checkUnCheckInputCheckBox(element) {
            element.checked = !element.checked
        }

        function handleSuggestions(e) {
            const element = e.target;
            if (parseInt(queryStatus) > 3) {
                toastr.info('Quote Created Please Reverse to make changes');
            } else {
                const TR = element.closest("tr.count");
                const suggestions = TR.querySelectorAll(`.suggestion`);

                suggestions.forEach((suggestion) => {
                    suggestion.classList.remove("hide");
                });

                const tier = parseInt(element.getAttribute("data-tier"));

                for (let i = 1; i <= 3; i++) {
                    if (i !== tier) {
                        const tierSuggestions = TR.querySelectorAll(`.suggestion-${i}`);
                        tierSuggestions.forEach((suggestion_T) => {
                            suggestion_T.classList.add("hide");
                        });
                    }
                }

                const suggestedPrices = TR.querySelectorAll(`.suggested_price`)
                suggestedPrices.forEach((suggestedPrice) => {
                    const dataTier = parseInt(suggestedPrice.getAttribute("data-tier"))
                    if (dataTier === tier) {
                        suggestedPrice.style.backgroundColor = "#5fcfaa"
                    } else {
                        suggestedPrice.style.backgroundColor = "aquamarine"
                    }
                })
            }
        }

        $(document).on("dblclick", ".suggested_price", handleSuggestions);

        $(document).on("click", ".unit_price_from_suggestion", async function (e) {
            const element = e.target;
            const TR = element.closest("tr.count");
            const tier = element.getAttribute("data-tier")
            const suggestedPrice = TR.querySelector(`.suggested_price${tier}`)
            suggestedPrice.value = element.value
            handleSuggestedPrice(suggestedPrice)
        });

        function hideSuggestions(element) {
            const TR = element.closest("tr.count")
            const suggestions = TR.querySelectorAll(`.suggestion`)
            suggestions.forEach((suggestion) => {
                suggestion.classList.add("hide")
            })

            const suggestedPrices = TR.querySelectorAll(`.suggested_price`)
            suggestedPrices.forEach((suggestedPrice) => {
                suggestedPrice.style.backgroundColor = "aquamarine"
            })

        }


        async function updateCalculation() {
            const data = [];
            const allTrs = document.querySelectorAll("tr.count")
            allTrs.forEach((TR) => {
                const id = TR.getAttribute("data-id")
                const plans = TR.querySelectorAll(".plan")
                const planNames = []
                plans.forEach((plan) => {
                    planNames.push(plan.value)
                })
                const rowData = {id: id, planNames: planNames}
                data.push(rowData)
            })
            await getHTMLOfProjects(data)
        }


        async function getHTMLOfProjects(data) {
            console.log("data", data)
            await $.ajax({
                url: `${baseURL}/admin/us-customer-order-latests/${queryId}/price-calculation`,
                type: 'GET',
                data: {
                    data: data
                },
                success: function (response) {
                    const allTrs = document.querySelectorAll("tr.count")
                    allTrs.forEach((TR) => {
                        const id = TR.getAttribute("data-id")
                        const calculationArea = TR.querySelector(".calculationArea")
                        calculationArea.innerHTML = response[id]
                    })
                    hideDotsLoader()
                },
                error: function (error) {
                    console.error('Error sending data:', error);
                }
            });
        }

        function showDotsLoader() {
            const dotsLoader = document.querySelector(".main_dots_loader");
            if (dotsLoader) {
                dotsLoader.style.display = "block";
                document.body.style.pointerEvents = "none";
            }
        }

        function hideDotsLoader() {
            const dotsLoader = document.querySelector(".main_dots_loader");
            if (dotsLoader) {
                dotsLoader.style.display = "none";
                document.body.style.pointerEvents = "";
            }
        }

        function handleSuggestedPrice(input) {
            if (parseInt(queryStatus) > 3) {
                toastr.info('Quote Created Please Reverse to make changes');
                return
            }
            const TR = input.closest("tr.count")
            const tier = input.getAttribute("data-tier")
            const suggestedPrice = input.value
            const finalCostInput = TR.querySelector(`.final_cost${tier}`)
            const totalPriceInput = TR.querySelector(`.total_price${tier}`)
            const WPS = TR.querySelector(`.wps${tier}`).value
            const QTY = TR.querySelector(`.total_qty${tier}`).value
            const totalPrice = (suggestedPrice * QTY).toFixed(3)
            totalPriceInput.value = totalPrice
            finalCostInput.value = (totalPrice / WPS).toFixed(3)
        }

        $('form').submit(async function (event) {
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
            const allTrs = document.querySelectorAll("tr.count")
            allTrs.forEach((TR, index) => {
                console.log(index)

                $(TR).find(".shipment_weight").attr('name', 'wps[' + index + '][]');
                $(TR).find(".weight_single").attr('name', 'weight[' + index + '][]');
                $(TR).find(".shipment_cost_unit").attr('name', 'shipment_cost_unit[' + index + '][]');
                $(TR).find(".shipment_cost_per_kg").attr('name', 'shipment_cost_per_kg[' + index + '][]');
                $(TR).find(".total_shipment_cost").attr('name', 'total_shipment_cost[' + index + '][]');
                $(TR).find(".product_cost_new").attr('name', 'product_cost_new[' + index + '][]');
                $(TR).find(".product_cost_per_kg").attr('name', 'product_cost_per_kg[' + index + '][]');
                $(TR).find(".total_product_cost").attr('name', 'total_product_cost[' + index + '][]');
                $(TR).find(".total_unit_price").attr('name', 'total_unit_price[' + index + '][]');
                $(TR).find(".extra_price").attr('name', 'extra_price[' + index + '][]');
                $(TR).find(".premium_percentage").attr('name', 'premium_percentage[' + index + '][]');
                $(TR).find(".premium_amount").attr('name', 'premium_amount[' + index + '][]');
                $(TR).find(".calculated_price").attr('name', 'calculate_price[' + index + '][]');
                $(TR).find(".suggested_price").attr('name', 'suggested_price[' + index + '][]');
                $(TR).find(".final_cost").attr('name', 'final_cost[' + index + '][]');
                $(TR).find(".total_price").attr('name', 'price[' + index + '][]');
                $(TR).find(".old_suggested_price").attr('name', 'old_suggested[' + index + '][]');
                $(TR).find(".old_final_cost").attr('name', 'old_final_cost[' + index + '][]');
                $(TR).find(".old_total_price").attr('name', 'old_total[' + index + '][]');
                $(TR).find(".extra_prices").attr('name', 'extra_price[' + index + '][]');
                $(TR).find(".plan").attr('name', 'plan[' + index + '][]');


            })

            $.each($('.plan'), function (index, plan) {
                plan.removeAttribute("disabled");
            });
            $(form).unbind('submit').submit();
            // $('.error').empty();
        }

        function handelExtraPriceChange(input) {

            const TR = input.closest('tr.count');
            const tier = input.getAttribute("data-tier")
            const oldExtraPrice = parseFloat(input.getAttribute("data-old_extra_price"))

            const calculatedUnitPrice = TR.querySelector(`.calculated_price${tier}`)
            const suggestedUnitPrice = TR.querySelector(`.suggested_price${tier}`)
            const finalCost = TR.querySelector(`.final_cost${tier}`)
            const totalPrice = TR.querySelector(`.total_price${tier}`)
            const shipment_weight = TR.querySelector(`.wps${tier}`)
            const qty_main = TR.querySelector(`.total_qty${tier}`)
            let extraPrice = parseFloat(input.value)
            const qty = parseInt(qty_main.value)
            if (isZeroPrice(extraPrice)) {
                extraPrice = 0
            }
            if (oldExtraPrice > extraPrice) {
                let margin = oldExtraPrice - extraPrice
                calculatedUnitPrice.value = (parseFloat(calculatedUnitPrice.value) - margin).toFixed(3)
                suggestedUnitPrice.value = (parseFloat(suggestedUnitPrice.value) - margin).toFixed(3)
            } else {
                let margin = extraPrice - oldExtraPrice
                calculatedUnitPrice.value = (parseFloat(calculatedUnitPrice.value) + margin).toFixed(3)
                suggestedUnitPrice.value = (parseFloat(suggestedUnitPrice.value) + margin).toFixed(3)
            }
            const totalPriceOverAll = parseFloat(suggestedUnitPrice.value) * qty
            finalCost.value = parseInt(totalPriceOverAll / parseFloat(shipment_weight.value))
            totalPrice.value = totalPriceOverAll.toFixed(3)

            input.setAttribute("data-old_extra_price", extraPrice)
            updateCalculatedPriceColors(calculatedUnitPrice)

        }

        function updateCalculatedPriceColors(calculatedPriceInput) {
            const actualValue = parseFloat(calculatedPriceInput.value)
            let oldValue = parseFloat(calculatedPriceInput.getAttribute("title"))

            let color = "black";
            if (oldValue !== actualValue) {
                if (oldValue > actualValue) {
                    color = "green"
                } else {
                    color = "red"
                }
            }
            calculatedPriceInput.style.color = color
            calculatedPriceInput.style.fontWeight = 'bold'

        }

        function isZeroPrice(price) {
            if (isNaN(price)) {
                return true;
            }
            return /^0(\.0+)?$/.test(price);
        }
    </script>
    //

@stop
