@php
    $enable = 0;
    $jobcardss = App\Models\UsCustomerOrderLastest::first();
@endphp
@extends('voyager::master')
@can('edit', $jobcardss)
    @php $isBlur = checkAdminSettings("blur_prices_on_price_calculation"); @endphp
    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop
    @section('content')
        <style>
            .quotenew {
                margin: 20% !important;
            }
            p.text-black{
                color: black !important;
            }
        </style>
        @if (@$_REQUEST['iframe'] == 1)
            <style>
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
            </style>
        @endif
        <style>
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

            .listing-container,
            .detail-container {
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
                line-height: 0px !important;
                ;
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
                width: 100%;
            }

            .container-expanded .detail-container {
                width: 35%;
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

            .blur-input {
                filter: blur(3px);
                transition: filter 0.3s ease;
            }

            .blur-input:hover {
                filter: blur(0);
            }
        </style>
        @include('vendor.voyager.us_customer_order_leatest.include.share-pricing-ui-styles')

        {!! payStatus($order_taking->id) !!}
        {!! alertCarrugated($order_taking->id) !!}
        {!! alertSpout(@$order_taking->order_Detail->pluck('id')->toArray()) !!}
        {!! alertEmbosoing(@$order_taking->order_Detail->pluck('id')->toArray()) !!}
        {!! alertPMold(@$order_taking->order_Detail->pluck('id')->toArray()) !!}
        {!! showColorWingTag(@$order_taking->customer->company_id) !!}

        @include('vendor.voyager.us_customer_order_leatest.head')
        @if ($order_taking->customer->payments->isEmpty() || @$_REQUEST['show_all_tag']==1)
            @include('vendor.voyager.blinking-alert', [
                'title' => 'New Customer!',
                'message' => '',
                'color' => '#5cb35c',
            ])
        @endif
        {{--        @dd($order_taking); --}}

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
                                <h4 class="modal-title alert alert-danger" style="text-align: center; margin-bottom: 0px;">
                                    <strong style="font-weight: bold;">Note!</strong> Check Dieline</h4>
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


        @php
            $queryType = $order_taking->order_Detail->first()->type;

            if ($order_taking->status_order > 3) {
                $isReferral = $order_taking->referral_charge;
                $isCreditCharge = $order_taking->credit_charge;
            } else {
                $isReferral = @$order_taking->customer->referral_id != null ? 1 : 0;
                $isCreditCharge = @$order_taking->customer->credit_charge;
            }
        @endphp
        <div class="page-content edit-add container-fluid container-100vh container-main">
            <div class="listing-container p-3">
                <div class="col-md-1">
                </div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <form id="myForm" class="pricingForm"
                            action="{{ url('admin/us-customer-order-latests/calculate_price/' . $order_taking->id) }}"
                            method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            {{ method_field('put') }}
                            <input type="hidden" name="pricing_viewed_attachment_ids" id="pricing_viewed_attachment_ids" value="[]">
                            <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                                <div style="margin-bottom: 10px;">
                                    @php
                                        $lastQuoteMatchesRef = false;
                                        // if (checkUserRoles('developer')) {
                                        //     $lastCustomerQuote = \App\Models\UsCustomerOrderLastest::query()
                                        //         ->where('customer_id', @$order_taking->customer_id)
                                        //         ->whereIn('status_order', [4, 5])
                                        //         ->where('id', '!=', @$order_taking->id)
                                        //         ->orderByDesc('id')
                                        //         ->first(['id', 'ref_order_id', 'job_date', 'status_order']);
                                        //     $lastQuoteMatchesRef = $lastCustomerQuote
                                        //         && (int) @$order_taking->quote_ref_id === (int) $lastCustomerQuote->id;
                                        // }
                                    @endphp
                                    <div
                                        style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                        <div style="margin-right: 1rem;">
                                            <h4 style="height:0;margin:0;font-weight: bolder;">Query #
                                                {{ $order_taking->order_ref }}
                                                @if (checkUserRoles('admin'))
                                                    &nbsp;&nbsp;&nbsp;
                                                    <button type="button" class="btn btn-primary history-button"
                                                        onclick="toggleHistoryPanel(this)"
                                                        data-id="{{ $order_taking->id }}">History
                                                    </button>
                                                @endif
                                                &nbsp;&nbsp;&nbsp;
                                                {{-- Revision Comments Button --}}
                                                <button type="button" class="btn btn-warning "
                                                    onclick="toggleRevisionPanel(this)"
                                                    data-id="{{ $order_taking->id }}">Revision Comments
                                                </button>
                                                @if (checkUserRoles('it_department') && request('update_quote') != 2 && (int) $order_taking->status_order > 3 && (int) $order_taking->status_order !== 6)
                                                    <a class="btn btn-success"
                                                        href="{{ url('admin/us-customer-order-latests/calculate_price/web/' . $order_taking->id . '/edit?update_quote=2') }}"
                                                        onclick="return confirm('Are you sure you want to update quote prices?');">
                                                        Update Quote Prices
                                                    </a>
                                                @endif
                                                @if (auth()->user()->id == 54)
                                                    &nbsp;&nbsp;&nbsp;
                                                    <button type="button" class="btn btn-info" id="openProjectMaterialsModal"
                                                        title="View and change materials per project">
                                                        Project Materials
                                                    </button>
                                                @endif
                                                @if ($order_taking->quoteRef)
                                                    <span>(Reference <a class="query-modal-button{{ checkUserRoles('developer') && $lastQuoteMatchesRef ? ' quote-ref-match' : '' }}" href="javascript:void(0);"
                                                            style="text-decoration: underline; cursor: pointer;"
                                                            onclick="openModalWithID('{{ $order_taking->quote_ref_id }}');">{{ $order_taking->quoteRef->order_ref }}</a>)</span>
                                                @endif
                                            </h4>

                                        </div>
                                        {{-- @include('vendor.voyager.us_customer_order_leatest.include.rfq-report-button')
                                        @include('vendor.voyager.us_customer_order_leatest.include.last-quote-button') --}}
                                        <img src="/img/qr.png" alt="QR code" style="height:50px;">
                                    </div>
                                    @include('vendor.voyager.us_customer_order_leatest.include.revision-comments-panel')
                                </div>
                                <input type="hidden" id="query_id" value="{{ $order_taking->id }}">
                                <hr style="margin-top: 0;">
                                @include('vendor.voyager.us_customer_order_leatest.include.logs-detail-table', ['showLogsTotal' => true])

                                @php
                                    $isQuote = $order_taking->status_order > 3;

                                    $plans = [];
                                    if ($order_taking->plans->count() > 0) {
                                        foreach ($order_taking->plans as $plan) {
                                            $plans[] = [
                                                'id' => $plan->id,
                                                'tier' => $plan->tier,
                                                'plan_method' => $plan->plan_method,
                                            ];
                                        }
                                    }

                                    $pricesplit = 1;
                                    $enable = 1;
                                    $priceCalculation = $order_taking->calculate;

                                    $planNames = array_keys($priceCalculation);
                                    $resultArray = array_map(function ($element) {
                                        return strpos($element, '_gang') !== false;
                                    }, $planNames);
                                    $isGang = in_array(true, $resultArray);
                                    $updatedCalculation = [];
                                    if (in_array(true, $resultArray)) {
                                        foreach ($priceCalculation as $machineName => $calculation) {
                                            $updatedCalculation[$machineName] = $calculation;
                                            if (strpos($machineName, '_individual') !== false) {
                                                $machineName = str_replace('_individual', '', $machineName);
                                                $updatedCalculation[$machineName] = $calculation;
                                            }
                                        }
                                        $priceCalculation = $updatedCalculation;
                                    }
                                    $user = auth()->user();
                                    //                                           if($user->id==54){
                                    //                                               dd($priceCalculation);
                                    //                                           }

                                    $savedPlans = $order_taking->plan ?? '[]';
                                @endphp
                                {{--                                @dd($priceCalculation) --}}
                                <input type="hidden" id="plans" value="{{ json_encode($plans) }}">
                                <input type="hidden" id="planCalculation" value="{{ json_encode(@$priceCalculation) }}">
                                <input type="hidden" id="bestPlan" value="{{ json_encode(@$order_taking->best) }}">
                                <input type="hidden" id="userId" value="{{ $user->id }}">
                                <input type="hidden" id="savedPlans" value="{{ @$savedPlans }}">

                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-page-alert')
                                <input type="hidden" name="split" value="0">

                                @php
                                    $enable = 0;
                                @endphp
                                <div id="query-data">
                                    @include('vendor.voyager.us_customer_order_leatest.query.query-data')
                                </div>
                                @if ($user->id == 54 || $user->id == 17)
                                    <div class="col-md-12" style=" margin-bottom: 5%; ">
                                        <label>Quote Manager Comment </label>
                                        <input type="text" class="form-control" name="manager_comment"
                                            value="{{ $order_taking->manager_comments }}">
                                    </div>
                                @endif

                                @if ($user->hasRole('manager'))
                                    <input type="hidden" name="savestatus" value="1">
                                @endif



                                {{-- Tag Input Feature --}}
                                @include('vendor.voyager.us_customer_order_leatest.include.tag-input')
                                @include('vendor.voyager.projects.reprint-fields')
                                @include('vendor.voyager.us_customer_order_leatest.include.share-pricing-button')
                                @include('vendor.voyager.us_customer_order_leatest.include.special-requirement-read-checkbox')
                                @include('vendor.voyager.us_customer_order_leatest.include.submit-buttons')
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

                        td,
                        th {
                            padding: 5px;
                        }
                    </style>


                </div>
            </div>
            @include('vendor.voyager.us_customer_order_leatest.include.sidebarchat')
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
                        {{--                    <button type="button" class="btn btn-primary">Save</button> --}}
                    </div>
                </div>
            </div>
        </div>

        <!-- Project Materials Modal -->
        <div class="modal fade" id="projectMaterialsModal" tabindex="-1" role="dialog"
            aria-labelledby="projectMaterialsModalLabel">
            <div class="modal-dialog modal-lg" role="document" style="max-width: 800px;margin-left: 0% !important;">
                <div class="modal-content">
                    <div class="modal-header"
                        style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff;">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close"
                            style="color: #fff; opacity: 1;">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="projectMaterialsModalLabel">Project-wise Materials</h4>
                    </div>
                    <div class="modal-body">
                        <p class="text-muted" style="margin-bottom: 15px;">Current material per project. Select new
                            material from dropdown to change.</p>
                        <div id="processingRequiredPrecheck" class="alert alert-info" style="margin-bottom: 12px;">
                            Processing required: <strong id="processingRequiredPrecheckValue">—</strong>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th style="width: 80px;">Project #</th>
                                        <th>Project Name</th>
                                        <th>Current Material</th>
                                        <th>New Material</th>
                                        <th>Group</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($order_taking->order_Detail as $key11 => $order_detail)
                                        @php
                                            $subcategory = \App\Models\UsCustomerOrderImg::find($order_detail->image);
                                            $materialList = collect();
                                            $specialFinish = $order_detail->all_finishing ? $order_detail->all_finishing->whereIn('finishing_id', [25, 27, 99])->first() : null;
                                            $specialFinishId = $specialFinish ? $specialFinish->finishing_id : null;
                                            $currentMaterialName = $order_detail->material ? $order_detail->material->product_name : '—';
                                            if ($order_detail->type == 5 && $order_detail->sanalite_category && $order_detail->sanalite_category->detail) {
                                                $materialList = $order_detail->sanalite_category->detail;
                                                $curr = collect($order_detail->sanalite_category->detail)->firstWhere('sinalite_id', $order_detail->board_id);
                                                $currentMaterialName = $curr ? $curr->name : '—';
                                            } elseif ($subcategory) {
                                                $materialList = \App\Models\UsOrderMaterial::where('active', 1)->where('type', $subcategory->type)->orderBy('product_name')->get();
                                            }
                                        @endphp
                                        <tr>
                                            <td><strong>{{ $key11 + 1 }}</strong></td>
                                            <td>{{ $order_detail->job_name ?: '—' }}</td>
                                            <td>{{ $currentMaterialName }}</td>
                                            <td>
                                                <select class="form-control project-material-select"
                                                    data-detail-id="{{ $order_detail->id }}"
                                                    data-original-group="{{ $order_detail->groupcheck }}"
                                                    data-no-of-color="{{ $order_detail->no_of_color }}"
                                                    data-special-finish="{{ $specialFinishId }}">
                                                    @if ($order_detail->type == 5 && $order_detail->sanalite_category && $order_detail->sanalite_category->detail)
                                                        @foreach ($order_detail->sanalite_category->detail as $dt)
                                                            <option value="{{ $dt->sinalite_id }}"
                                                                @if ($order_detail->board_id == $dt->sinalite_id) selected @endif>
                                                                {{ $dt->name }}</option>
                                                        @endforeach
                                                    @else
                                                        @foreach ($materialList as $rec)
                                                            <option value="{{ $rec->id }}"
                                                                @if ($order_detail->board_id == $rec->id) selected @endif>
                                                                {{ $rec->product_name }}</option>
                                                        @endforeach
                                                    @endif
                                                </select>
                                            </td>
                                            <td>{{$order_detail->groupcheck}}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        <button type="button" class="btn btn-primary" id="applyProjectMaterials">Save to DB & Reload</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="disable-body"
            style="display: none;position: fixed; width: 100%; height: 100vh; background-color: black;top: 0; left: 0; opacity: 0.7;">
        </div>
        <input type="hidden" id="queryStatus" value="{{ $order_taking->status_order }}">
        <input type="hidden" id="queryStatusCheckUrl"
            value="{{ url("admin/us-customer-order-latests/check-query-status/{$order_taking->id}") }}">
        <input type="hidden" id="isAdmin" value="{{ checkUserRoles('admin') ? 1 : 0 }}">
        <input type="hidden" id="isManager" value="{{ @$manager ? 1 : 0 }}">
        <input type="hidden" id="isBlur" value="{{ $isBlur }}">


        <input type="hidden" id="credit_charge" value="{{ $isCreditCharge }}">
        <input type="hidden" id="is_referral" value="{{ $isReferral }}">
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    @include('vendor.voyager.partials.customer-summary-modal-price-calculator-fix')
    @if (checkUserRoles('developer'))
        @include('vendor.voyager.partials.customer-history-modal-price-calculator-fix')
    @endif

    <script src="{{ asset('assets/custom/js/premium-pricing.js') }}"></script>
    @include('vendor.voyager.us_customer_order_leatest.query.project-attachments-assets')
    @include('vendor.voyager.us_customer_order_leatest.include.unique-for-pricing')
    @include('vendor.voyager.us_customer_order_leatest.include.share-pricing')
    @include('vendor.voyager.us_customer_order_leatest.include.linked-quote-widgets-js')
    @include('vendor.voyager.us_customer_order_leatest.query.shipment-change-ajax')
    @if (checkUserRoles('developer'))
        @include('vendor.voyager.us_customer_order_leatest.include.suggest-qty-modal')
    @endif

    <script>
        const wpsAll = JSON.parse(document.getElementById("wpsAll").value)
        const bestPlan = JSON.parse(document.getElementById("bestPlan").value)
        const plans_All = JSON.parse(document.getElementById("plans").value)
        const planCalculation = JSON.parse(document.getElementById("planCalculation").value)
        const queryStatus = parseInt(document.getElementById("queryStatus").value)
        try {
            window.__pricingAutocloseTab = (new URLSearchParams(window.location.search).get('autoclose') === '1');
        } catch (e) {
            window.__pricingAutocloseTab = false;
        }
        const isManager = parseInt(document.getElementById("isManager").value)
        const isBlur = parseInt(document.getElementById("isBlur").value)
        const queryStatusCheckUrl = document.getElementById("queryStatusCheckUrl").value
        const userId = document.getElementById("userId").value
        console.log("bestPlan", bestPlan)
        let savedPlans = JSON.parse(document.getElementById("savedPlans").value)
        console.log("savedPlans", savedPlans)

        document.addEventListener("DOMContentLoaded", function() {
            setTimeout(() => {
                const selectElements = document.querySelectorAll("select.plan");

                selectElements.forEach(select => {
                    if (select.getAttribute("data-old_name")?.includes("US_Komori")) {
                        select.style.backgroundColor = "red";
                    }
                });
            }, 1000); // Delay execution by 1 second (1000ms)
        });


        $(document).on("click", ".collapse-action", function(e) {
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


        function blurCalculatedUnitPrice() {
            if (isBlur) {
                const allTRs = document.querySelectorAll("tr.count")
                allTRs.forEach((TR) => {
                    const calculatedUnitPrices = TR.querySelectorAll(".calculated-unit-price")
                    calculatedUnitPrices.forEach((calculatedUnitPrice) => {
                        const dataNumber = calculatedUnitPrice.getAttribute("data-number")
                        const suggestedUnitPrice = TR.querySelector(
                            `.suggested-unit-price[data-number='${dataNumber}']`)
                        if (calculatedUnitPrice.value === suggestedUnitPrice.value) {
                            suggestedUnitPrice.classList.add("blur-input")
                        } else {
                            suggestedUnitPrice.classList.remove("blur-input")
                        }
                    })
                })
            }
        }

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

        /** RFQ browse tab opened us in a new tab — tell parent to close Line changes modal after successful quote submit */
        function notifyOpenerLineChangesModal() {
            try {
                if (window.self === window.top && window.opener && !window.opener.closed) {
                    window.opener.postMessage({
                        type: 'queryPricingQuoteSubmitted',
                        source: 'us-pricing'
                    }, window.location.origin);
                    window.opener.focus();
                }
            } catch (e) {}
        }

        $('#myForm').submit(async function(event) {
            event.preventDefault();
            const submitter = (event.originalEvent && event.originalEvent.submitter) || window.__pricingAutosubmitButtonEl || null;
            const preButtonValue = submitter ? submitter.value : null;
            const preButtonName = submitter ? submitter.name : null;
            if (preButtonName === 'thisstatus' && preButtonValue === '4') {
                const ackSpecial = document.getElementById('ack_special_requirements_read');
                if (!ackSpecial || !ackSpecial.checked) {
                    toastr.error('Please confirm that you have read the special requirement(s) before submitting the quote.');
                    return;
                }
            }
            if (typeof window.hasUnviewedPricingAttachments === 'function' && window.hasUnviewedPricingAttachments()) {
                toastr.error('Please view all newly added project attachment(s) before submitting the quote.');
                const $firstNew = $('.project-attachment-item.is-new').not('.is-viewed').first();
                if ($firstNew.length) {
                    const $wrap = $firstNew.closest('.project-attachments-wrap');
                    if ($wrap.hasClass('is-collapsed')) {
                        $wrap.find('.project-attachments-toggle').trigger('click');
                    }
                    $('html, body').animate({ scrollTop: $firstNew.offset().top - 120 }, 300);
                }
                return;
            }
            let skipCommentsPrompt = false;
            try {
                if (window.__pricingAutosubmitPending) {
                    window.__pricingAutosubmitPending = false;
                    skipCommentsPrompt = true;
                } else if (new URLSearchParams(window.location.search).get('autosubmit') === '1') {
                    skipCommentsPrompt = true;
                }
            } catch (e) {}
            let comments = null;
            if (!skipCommentsPrompt) {
                comments = prompt("Please enter the comments");
                if (comments === null) {
                    return
                }
                comments = comments?.trim() == "" ? null : comments;
                if(comments){
                    const phoneNumber = document.getElementById("UserPhoneNumber").value;
                    const quoteRef = document.getElementById("QuoteRef").value;
                    const message = `Quote : *${quoteRef}*\n${comments}`;
                    openWhatsapp(phoneNumber, message);
                }
            }
            const commentsInput = document.getElementById("_comments");
            commentsInput.value = comments ?? "";
            submitForm(this, submitter)
            if (window.__pricingAutosubmitButtonEl) {
                window.__pricingAutosubmitButtonEl = null;
            }
        });

        function submitForm(form, submitter = null) {
            let sameMachines = true
            let previousCountry = false;
            let planTiers = {}
            $(".fulltable").find(".count").each(function(index) {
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
                $(this).find(".plan").each(function(index, plan) {
                    const tier = plan.getAttribute("data-tier")
                    if (!(tier in planTiers)) {
                        planTiers[tier] = []
                    }
                    planTiers[tier].push(plan.value.includes("PK") ? "pak" : plan.value.includes("US") ?
                        "usa" : "")
                })
            });
            let confirmMessages = []
            $.each(planTiers, function(tier, arr) {
                console.log("arr", arr)
                arr = [...new Set(arr)]
                if (arr.length > 1) {
                    confirmMessages.push(`You have selected different machines for tier ${tier},`)
                }
            })
            let goOn = true
            console.log("confirmMessages", confirmMessages)
            const submitterResolved = submitter || window.__pricingAutosubmitButtonEl || null;
            const automatedPricingSubmit = window.__pricingAutomatedSubmit === true || window.__pricingAutocloseTab === true;
            if (confirmMessages.length && !automatedPricingSubmit) {
                confirmMessages.push(`Do you want to continue?`)
                const isConfirm = confirm(confirmMessages.join("\n"))
                if (!isConfirm) {
                    goOn = false
                }
            }

            if (!goOn) {
                window.__pricingAutomatedSubmit = false;
                window.__pricingAutosubmitPending = false;
                window.__pricingAutosubmitButtonEl = null;
                return;
            }

            if (goOn) {
                const submitterBtn = submitterResolved;
                const btnValue = submitterBtn ? submitterBtn.value : null;
                const btnName = submitterBtn ? submitterBtn.name : null;
                if (btnName === 'thisstatus' && btnValue === '4') {
                    const ackSpecial = document.getElementById('ack_special_requirements_read');
                    if (!ackSpecial || !ackSpecial.checked) {
                        toastr.error('Please confirm that you have read the special requirement(s) before submitting the quote.');
                        window.__pricingAutomatedSubmit = false;
                        window.__pricingAutosubmitPending = false;
                        window.__pricingAutosubmitButtonEl = null;
                        return;
                    }
                }

                if (typeof window.hasUnviewedPricingAttachments === 'function' && window.hasUnviewedPricingAttachments()) {
                    toastr.error('Please view all newly added project attachment(s) before submitting the quote.');
                    window.__pricingAutomatedSubmit = false;
                    window.__pricingAutosubmitPending = false;
                    window.__pricingAutosubmitButtonEl = null;
                    const $firstNew = $('.project-attachment-item.is-new').not('.is-viewed').first();
                    if ($firstNew.length) {
                        const $wrap = $firstNew.closest('.project-attachments-wrap');
                        if ($wrap.hasClass('is-collapsed')) {
                            $wrap.find('.project-attachments-toggle').trigger('click');
                        }
                        $('html, body').animate({ scrollTop: $firstNew.offset().top - 120 }, 300);
                    }
                    return;
                }

                $.each($('.plan'), function(index, plan) {
                    plan.removeAttribute("disabled");
                });


                let formData = $(form).serialize();
                console.log("url", $(form).attr('action'))

                const buttonValue = submitterResolved ? submitterResolved.value : null;
                const buttonName = submitterResolved ? submitterResolved.name : null;
                const shouldCloseWindow = submitterResolved ? submitterResolved.getAttribute('data-close-window') === 'true' : false;
                const shouldCloseAfterSubmit = shouldCloseWindow || (typeof window !== 'undefined' && window.__pricingAutocloseTab);

                if (buttonName && buttonValue) {
                    formData += '&' + encodeURIComponent(buttonName) + '=' + encodeURIComponent(buttonValue);
                }

                //submit form through ajax
                $.ajax({
                    url: $(form).attr('action'),
                    type: 'POST',
                    data: formData,
                    dataType: 'json',
                    success: function(response) {
                        if (response && (response.status == "success" || response.status === 'success')) {
                            toastr.success(response.message);
                            notifyOpenerLineChangesModal();

                            // Create & Close button, or modal flow (?autoclose=1): close tab when opened from target=_blank
                            if (shouldCloseAfterSubmit) {
                                if (window.self !== window.top) {
                                    window.parent.postMessage({
                                        type: 'closeWindow',
                                        message: response.message
                                    }, '*');
                                    return;
                                } else {
                                    // Regular window (e.g. opened from Line changes link with target=_blank)
                                    setTimeout(function() {
                                        try {
                                            if (window.__pricingAutocloseTab) {
                                                window.close();
                                                return;
                                            }
                                            if (window.opener !== null || window.history.length <= 1) {
                                                window.close();
                                            } else {
                                                window.location.href =
                                                    "/admin/us-customer-order-latests";
                                            }
                                        } catch (e) {
                                            if (!window.__pricingAutocloseTab) {
                                                window.location.href = "/admin/us-customer-order-latests";
                                            }
                                        }
                                    }, 500);
                                }
                            } else {
                                // Check if form is submitted in an iframe
                                if (window.self !== window.top) {
                                    console.log("iframe found")

                                    // Pricing modal is in parent node, so communicate with parent
                                    window.parent.postMessage({
                                        type: 'formSuccess',
                                        message: response.message,
                                        data: response.data || null
                                    }, '*');
                                } else {
                                    window.location.href = "/admin/us-customer-order-latests"
                                }
                            }
                        } else {
                            var failMsg = (response && response.message) ? response.message : 'Submit failed';
                            if (window.self !== window.top) {
                                try {
                                    window.parent.postMessage({
                                        type: 'pricingSubmitError',
                                        message: failMsg
                                    }, window.location.origin);
                                } catch (e) {}
                            } else {
                                toastr.error(failMsg);
                            }
                        }
                        window.__pricingAutomatedSubmit = false;
                        window.__pricingAutosubmitPending = false;
                    },
                    error: function(xhr, status, error) {
                        console.error(error);
                        var errMsg = "An error occurred while submitting the form.";
                        try {
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errMsg = xhr.responseJSON.message;
                            }
                        } catch (e) {}
                        if (window.self !== window.top) {
                            try {
                                window.parent.postMessage({
                                    type: 'pricingSubmitError',
                                    message: errMsg
                                }, window.location.origin);
                            } catch (e2) {}
                        } else {
                            toastr.error(errMsg);
                        }
                        window.__pricingAutomatedSubmit = false;
                        window.__pricingAutosubmitPending = false;
                        window.__pricingAutosubmitButtonEl = null;
                    },
                    complete: function() {
                        window.__pricingAutosubmitButtonEl = null;
                    }
                });
                // $(form).unbind('submit').submit();
                $('.error').empty();
            }
        }

        $(document).on('change', '.shipping_charges_select', function() {
            // alert('as')
            var name = $(this).val();
            if (name == 'The shipping charge will be applied separately.') {
                $(this).closest('tr').find('.shipping_charges').prop('readonly', false);
            } else {
                $(this).closest('tr').find('.shipping_charges').prop('readonly', true);
                $(this).closest('tr').find('.shipping_charges').val(0);
            }
        });
        $('#dieline').on('shown.bs.modal', function(event) {
            var button = $(event.relatedTarget); // Button that triggered the modal
            var id = button.data('id'); // Extract info from data-* attributes
            var val = button.data('img'); // Extract info from data-* attributes
            let img =
                '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';
            img = img + '<a  href="' + val.file +
                '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + val
                .file + '" ><div class="carousel-caption" > <h3 style="color: black">' + val.job_name +
                '</h3> <h3 style="color: black">Area: ' + val.area + '</h3> </a></div> </div>';
            img = img +
                '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            $("#asslide").html(img);
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);
        });

        $(document).ready(function() {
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


        $(document).on('keyup', '.no_of_sku', function() {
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


        $(document).ready(function() {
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

        $(document).on('dblclick', '.suggested-unit-price', function(e) {
            const parent = e.target.closest(".parentSingle")
            const showDiv = parent.querySelector(".showDiv")
            showDiv.classList.remove("hide")
        });

        $(document).on('click', '.removeShowDiv', function(e) {
            const parent = e.target.parentElement
            const showDivs = parent.querySelectorAll(".showDiv")
            showDivs.forEach((showDiv) => {
                showDiv.classList.add("hide")
            })
        });

        $(document).on("keyup change", ".suggested-unit-price", function() {
            // const cost
            const cost = $(this).val();
            const number = $(this).data("number")
            const TR = this.closest('tr.count');
            const weight = $(TR).find('.weight_single').val();
            const price = $(TR).find(`.qty${number}_main`).val();
            $(TR).find(`.price${number}_main`).val((cost * price).toFixed(3));
            $(TR).find(`.shipment_cost${number}`).val(((cost / weight) * 1000).toFixed(3));
        })

        $(document).on("keyup change", ".extra_price", function(e) {
            const TR = e.target.closest('tr.count');
            const tier = e.target.getAttribute("data-number")
            const oldExtraPrice = e.target.getAttribute("data-old_extra_price")
            handelExtraPriceChange(TR, tier, oldExtraPrice)
            e.target.setAttribute("data-old_extra_price", e.target.value)
        })

        $(document).on("click", ".new_rate", function() {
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

        $(document).on('keyup change', '.final-cost', function() {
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
            console.log("prices", prices)
            prices = prices.split(',')
            const total_product_cost = TR.querySelectorAll(".total_product_cost ")
            const shipmentCostUnit = TR.querySelectorAll(".shipment-cost-unit")
            const shipmentCostKG = TR.querySelectorAll(".shipment-cost-per-kg")
            const shipmentCost = TR.querySelectorAll(".total_shipment_cost")
            const qty = TR.querySelectorAll(".qty_main")
            const wps = TR.querySelectorAll(".shipment_weight")
            console.log("wps....",wps)
            prices.forEach(function(price, index) {
                var single_product_cost = total_product_cost[index].value;
                var total_single_cost = parseFloat(single_product_cost) / 10;
                if (shipid == 7) {
                    shipmentCostUnit[index].value = (parseFloat(total_single_cost) / parseInt(qty[index].value))
                        .toFixed(3)
                    shipmentCostKG[index].value = (parseFloat(total_single_cost) / parseFloat(wps[index].value))
                        .toFixed(3)
                    shipmentCost[index].value = parseFloat(total_single_cost).toFixed(2)
                } else {
                    shipmentCostUnit[index].value = (parseFloat(price) / parseInt(qty[index].value)).toFixed(3)
                    shipmentCostKG[index].value = (parseFloat(price) / parseFloat(wps[index].value)).toFixed(3)
                    shipmentCost[index].value = parseFloat(price).toFixed(3)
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
            const imageidthis = TR.querySelector(".imageidthis")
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
            shipmentCostUnit.forEach(function(element, index) {
                if (!tier || parseInt(tier) === (index + 1)) {
                    const startUp = startUpCharges[index]?.value ? parseFloat(startUpCharges[index].value) : 0
                    const shipmentCost = element?.value ? parseFloat(element.value) : 0
                    const productCost = parseFloat(productCostNew[index].value)
                    const extraPrice = (extraPrices.length && extraPrices[index].value) ? parseFloat(extraPrices[
                        index].value) : 0
                    const calculatedPrice = shipmentCost + productCost


                    const qty = qty_main[index]?.value ? parseInt(qty_main[index].value) : 0
                    totalUnitPrice[index].value = calculatedPrice.toFixed(3)
                    const totalCost = calculatedPrice * qty
                    const percentage = getPercentageOfPrice(totalCost)
                    const total = getPercentagePrice(totalCost, percentage)
                    // alert(total)
                    let updatedCalculatedPrice = (total / qty) + extraPrice

                    premiumPercentage[index].value = `${percentage} %`
                    console.log("updatedCalculatedPrice", updatedCalculatedPrice)
                    const calculatedPriceShowValue = parseFloat(updatedCalculatedPrice.toFixed(3))
                    calculatedUnitPrice[index].value = calculatedPriceShowValue


                    let calculatedToolTipPrice = calculatedUnitPrice[index].getAttribute("title")
                    if (calculatedToolTipPrice) {
                        calculatedToolTipPrice = parseFloat(calculatedToolTipPrice)
                        console.log("compare333", calculatedToolTipPrice, calculatedPriceShowValue)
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

                    updatedCalculatedPrice = roundIfMoreThanThreeDecimals(updatedCalculatedPrice)
                    console.log("compare new", updatedCalculatedPrice)
                    console.log("total", total)
                    console.log("imageidthisimageidthis", imageidthis.value)

                    if (imageidthis.value == 166) {
                        suggestedUnitPrice[index].value = parseFloat(updatedCalculatedPrice);
                    } else {
                        suggestedUnitPrice[index].value = parseFloat(updatedCalculatedPrice);
                    }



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

            blurCalculatedUnitPrice()

        }

        function handelExtraPriceChange(TR, tier, oldExtraPrice) {
            const calculatedUnitPrice = TR.querySelectorAll(".calculated-unit-price")
            const suggestedUnitPrice = TR.querySelectorAll(".suggested-unit-price")
            const finalCost = TR.querySelectorAll(".final-cost")
            const totalPrice = TR.querySelectorAll(".total-price")
            const shipment_weight = TR.querySelectorAll(".shipment_weight")
            const qty_main = TR.querySelectorAll(".qty_main")
            const extraPrices = TR.querySelectorAll(".extra_price")
            extraPrices.forEach(function(element, index) {
                if (parseInt(tier) === (index + 1)) {
                    oldExtraPrice = oldExtraPrice !== "" ? parseFloat(oldExtraPrice) : 0
                    const extraPrice = (extraPrices.length && extraPrices[index].value) ? parseFloat(extraPrices[
                        index].value) : 0
                    const qty = qty_main[index]?.value ? parseInt(qty_main[index].value) : 0
                    if (oldExtraPrice > extraPrice) {
                        let margin = oldExtraPrice - extraPrice
                        calculatedUnitPrice[index].value = (parseFloat(calculatedUnitPrice[index].value) - margin)
                            .toFixed(3)
                        suggestedUnitPrice[index].value = (parseFloat(suggestedUnitPrice[index].value) - margin)
                            .toFixed(3)
                    } else {
                        let margin = extraPrice - oldExtraPrice
                        calculatedUnitPrice[index].value = (parseFloat(calculatedUnitPrice[index].value) + margin)
                            .toFixed(3)
                        suggestedUnitPrice[index].value = (parseFloat(suggestedUnitPrice[index].value) + margin)
                            .toFixed(3)
                    }
                    const totalPriceOverAll = parseFloat(suggestedUnitPrice[index].value) * qty
                    finalCost[index].value = parseInt(totalPriceOverAll / parseFloat(shipment_weight[index].value))
                    totalPrice[index].value = totalPriceOverAll.toFixed(3)

                }

            })

        }


        function getCountryName(name) {
            const namesArr = ['pak', "china", "usa"];
            const lowerCaseName = name.toLowerCase();
            namesArr.forEach(function(countryName) {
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
                success: function(response) {
                    // location.reload();
                    // $('.single-country').attr('data-order_detail', response);

                },
                error: function(xhr, status, error) {
                    console.log("Error fetching data:", error);
                }
            });
        }

        // Bind a function to the change event of all checkboxes
        $(document).on('change', 'input[type="checkbox"]', function() {
            if (!this.classList.contains("product-history-customer-check")) {
                var checkedValues = [];
                var current_row = $(this).closest('tr');
                current_row.find('input[type="checkbox"]:checked').each(function() {
                    checkedValues.push($(this).val());
                });
                var editid = current_row.find('.editid').val();

                var checkedValuesString = checkedValues.join(',');
                // console.log(checkedValuesString)
                var mainid = "{{ $order_taking->id }}"
                check(checkedValuesString, mainid, current_row, editid);

                // console.log(current_row, "checkbox current row");
            }
        });



        $(document).on("change", ".plan", function(e) {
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

            updateCountryFlag()
            updateTotalCostAndPrice()

        })


        function getCountryFromMachineName(machineName) {
            if (machineName == null || typeof machineName !== 'string') {
                return null;
            }
            const m = machineName;
            if (m.toLowerCase().includes('colorwing')) {
                return 'usa';
            }
            if (m.includes('PK') || m.includes('SM')) {
                return 'china';
            } else if (m.includes('US')) {
                return 'usa';
            } else {
                return null;
            }
        }

        function getCountryLetterFromMachineName(machineName) {
            const c = getCountryFromMachineName(machineName);
            if (c === 'china') {
                return 'C';
            }
            if (c === 'usa') {
                return 'U';
            }
            return '?';
        }


        function updatePrices(TR, tier, details) {
            console.log(TR);
            console.log(details);
            const orderNo = TR.id
            const singleDetail = details[orderNo]
            let sumMainTotal = 0;
            $.each(details, function(key, value) {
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

        function updateCountryFlag() {
            const allTRs = document.querySelectorAll("tr.count")
            allTRs.forEach((TR) => {
                const tierCheckboxContainer = TR.querySelectorAll(`.suggested-parent-div`)
                console.log("tierCheckboxContainer", tierCheckboxContainer)
                tierCheckboxContainer.forEach((container, index) => {
                    const planTier = TR.querySelector(`select.plan${index+1}`)
                    console.log("planTier", planTier, planTier.value)
                    const selectedOption = planTier.options[planTier.selectedIndex];
                    const planName = selectedOption.textContent
                    const country = getCountryFromMachineName(planName)
                    console.log("country", country, planName)
                    let row = container.querySelector('.plan-flag')
                    if (!country) {
                        if (row) {
                            row.remove()
                        }
                        return
                    }
                    if (!row) {
                        row = document.createElement('div')
                        row.className = 'plan-flag'
                        row.style.cssText = 'display:flex;align-items:center;gap:4px;margin-top:2px;'
                        container.appendChild(row)
                    }
                    let img = row.querySelector('img')
                    if (!img) {
                        img = document.createElement('img')
                        img.style.cssText = 'width:28px;height:18px;object-fit:cover;'
                        row.appendChild(img)
                    }
                    img.src = `/images/${country}.png`
                    img.alt = country.toUpperCase()
                    img.className = country
                    @if(checkUserRoles('admin'))
                    const canSetSecondary = country === 'china' || country === 'usa'
                    img.title = canSetSecondary ? 'Double-click to set ColorWing' : ''
                    img.style.cursor = canSetSecondary ? 'pointer' : ''
                    @else
                    img.title = ''
                    img.style.cursor = ''
                    @endif
                    let label = row.querySelector('.colorwing-flag-label')
                    if (planName.toLowerCase().includes('colorwing')) {
                        if (!label) {
                            label = document.createElement('span')
                            label.className = 'colorwing-flag-label'
                            label.textContent = 'ColorWing'
                            label.style.cssText = 'font-size:10px;font-weight:700;color:#0f766e;line-height:1;'
                            row.appendChild(label)
                        }
                    } else if (label) {
                        label.remove()
                    }
                })
            })
            syncColorWingAutoTag()
        }

        function setColorWingTag(tierBox, value) {
            const hidden = tierBox.querySelector('.secondary-facility-input')
            if (hidden) {
                hidden.value = value
            }
            tierBox.setAttribute('data-secondary', value)
            const wrap = tierBox.querySelector('.plan-flag')
            if (!wrap) {
                return
            }
            const select = wrap.querySelector('.secondary-facility-select')
            if (select) {
                select.value = value
            }
            let label = wrap.querySelector('.secondary-facility-label')
            if (value === 'colorwing') {
                if (!label) {
                    label = document.createElement('span')
                    label.className = 'secondary-facility-label'
                    label.style.cssText = 'font-size:10px;font-weight:700;color:#0f766e;line-height:1;'
                    label.textContent = 'ColorWing'
                    wrap.appendChild(label)
                }
            } else if (label) {
                label.remove()
            }
        }

        function syncColorWingAutoTag() {
            document.querySelectorAll("tr.count").forEach((TR) => {
                TR.querySelectorAll('.suggested-parent-div').forEach((tierBox) => {
                    if (tierBox.getAttribute('data-secondary-manual') === '1') {
                        return
                    }
                    const tier = tierBox.getAttribute('data-tier')
                    const colorwing = TR.querySelector(`.colorwing-folding-unit[data-tier="${tier}"]`)
                    const calc = TR.querySelector(`.calculated-unit-price[data-number="${tier}"]`)
                    const colorwingVal = colorwing ? parseFloat(colorwing.value) : NaN
                    const calcVal = calc ? parseFloat(calc.value) : NaN
                    const cheaper = colorwingVal > 0 && calcVal > 0 && colorwingVal < calcVal
                    const wrap = tierBox.querySelector('.plan-flag')
                    const shouldTag = cheaper
                        && !!wrap
                        && !!wrap.querySelector('img.china, img.usa')
                        && !wrap.querySelector('.colorwing-flag-label')
                    if (shouldTag) {
                        if (tierBox.getAttribute('data-secondary') !== 'colorwing') {
                            tierBox.setAttribute('data-secondary-auto', '1')
                        }
                        setColorWingTag(tierBox, 'colorwing')
                    } else if (tierBox.getAttribute('data-secondary-auto') === '1') {
                        tierBox.removeAttribute('data-secondary-auto')
                        setColorWingTag(tierBox, '')
                    }
                })
            })
        }

        function checkPlanType(name) {
            const gang = name?.includes("_gang")
            const individual = name?.includes("_individual")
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
                if (bestPlan && bestPlan.bestPlans) {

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
                                console.log(planName, orderNo, '034152888', planName[orderNo])

                                let planName2 = typeof planName === "string" ? planName : planName[orderNo]
                                console.log(planCalculation, planName2, tier, '03330000')
                                let details = planCalculation[planName2][tier]["individual"]

                                calculatePrices(TR, tier, details, planName2, "individual")
                                updatePlanId(TR, tier, planName2)
                            })
                        }

                    })
                } else {
                    console.warn("bestPlan ya bestPlan.bestPlans available nahi hai", bestPlan);

                }
            }
            updateCountryFlag()
            updateTotalCostAndPrice()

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

        /** Must live in this script: applyBest() runs on load before later <script> tags execute. */
        function updateTotalCostAndPrice() {

            const table = document.querySelector('table.fulltable');
            if (!table) {
                return;
            }

            const TRs = table.querySelectorAll('tr.count');
            const perTierTotals = {};

            for (let tier = 1; tier <= 3; tier++) {
                perTierTotals[tier] = {
                    productCost: 0,
                    calculatedCost: 0,
                    suggestedCost: 0,
                    projects: [],
                };
            }

            const fmtSharePricingTotal = function(n) {
                const x = Number(n);
                if (!Number.isFinite(x)) {
                    return '-';
                }
                return Math.round(x).toLocaleString('en-US');
            };

            const buildBreakdown = function(projects, field) {
                if (!projects || projects.length === 0) {
                    return '';
                }
                const parts = projects.map(function(p) {
                    const v = fmtSharePricingTotal(p[field]);
                    const letter = (p && p.letter != null) ? String(p.letter) : '';
                    const color = letter === 'C' ? '#d32f2f' : '#1565c0';
                    return '<span style="color:' + color + ';font-weight:900;">' + v + '</span>';
                });
                return ' (' + parts.join(' + ') + ')';
            };

            TRs.forEach((TR, trIndex) => {
                const projectNum = trIndex + 1;
                for (let tier = 1; tier <= 3; tier++) {
                    const planSelect = TR.querySelector('select.plan' + tier);
                    let planName = '';
                    if (planSelect && planSelect.options && planSelect.selectedIndex >= 0) {
                        const opt = planSelect.options[planSelect.selectedIndex];
                        planName = (opt && opt.textContent) ? opt.textContent.trim() : '';
                    }
                    const letter = getCountryLetterFromMachineName(planName);

                    const pcEl = TR.querySelector(`.product_cost_new${tier}`);
                    const calcEl = TR.querySelector(`.calculated-unit-price[data-number="${tier}"]`);
                    const sugEl = TR.querySelector(`.unit_cost${tier}`);
                    const qtyEl = TR.querySelector(`.qty${tier}_main`);
                    if (!pcEl || !calcEl || !sugEl || !qtyEl) {
                        continue;
                    }

                    const qty = parseFloat(qtyEl.value) || 0;
                    const productCostUnit = parseFloat(pcEl.value) || 0;
                    const calculatedCostUnit = parseFloat(calcEl.value) || 0;
                    const suggestedCostUnit = parseFloat(sugEl.value) || 0;

                    const productLine = productCostUnit * qty;
                    const calculatedLine = calculatedCostUnit * qty;
                    const suggestedLine = suggestedCostUnit * qty;

                    perTierTotals[tier].productCost += productLine;
                    perTierTotals[tier].calculatedCost += calculatedLine;
                    perTierTotals[tier].suggestedCost += suggestedLine;
                    perTierTotals[tier].projects.push({
                        projectNum: projectNum,
                        letter: letter,
                        planName: planName,
                        product: productLine,
                        calculated: calculatedLine,
                        suggested: suggestedLine,
                        combined: productLine + calculatedLine + suggestedLine,
                    });
                }
            });

            for (let tier = 1; tier <= 3; tier++) {
                const t = perTierTotals[tier];
                const elP = document.querySelector('.project_product_cost' + tier);
                const elC = document.querySelector('.project_calculated_cost' + tier);
                const elS = document.querySelector('.project_suggested_cost' + tier);
                // const elT = document.querySelector('.plan_total_cost' + tier);
                const bP = buildBreakdown(t.projects, 'product');
                const bC = buildBreakdown(t.projects, 'calculated');
                const bS = buildBreakdown(t.projects, 'suggested');

                const combinedTotal =
                    (Number(t.productCost) || 0) +
                    (Number(t.calculatedCost) || 0) +
                    (Number(t.suggestedCost) || 0);
                const bCombined = buildBreakdown(t.projects, 'combined');

                if (elP) {
                    elP.innerHTML =
                        'Product Price: ' + fmtSharePricingTotal(t.productCost) + bP;
                }
                if (elC) {
                    elC.innerHTML =
                        'Calculated Price: ' + fmtSharePricingTotal(t.calculatedCost) + bC;
                }
                if (elS) {
                    elS.innerHTML =
                        'Suggested Price: ' + fmtSharePricingTotal(t.suggestedCost) + bS;
                }
                // if (elT) {
                //     elT.innerHTML =
                //         'Total (P+C+S): ' + fmtSharePricingTotal(combinedTotal) + bCombined;
                // }
            }

            window.__sharePricingDetail = {
                tiers: [1, 2, 3].map(function(ti) {
                    const x = perTierTotals[ti];
                    return {
                        tier: ti,
                        productCost: x.productCost,
                        calculatedCost: x.calculatedCost,
                        suggestedCost: x.suggestedCost,
                        combinedTotal:
                            x.productCost + x.calculatedCost + x.suggestedCost,
                        projects: x.projects.slice(),
                    };
                }),
            };

            console.log('share_pricing totals per tier', perTierTotals);
        }

        function renderSharePricingTotalsModal() {
            const body = document.getElementById('sharePricingTotalsModalBody');
            if (!body || !window.__sharePricingDetail || !window.__sharePricingDetail.tiers) {
                return;
            }
            const data = window.__sharePricingDetail;
            const fmt = function(n) {
                const x = Number(n);
                if (!Number.isFinite(x)) {
                    return '-';
                }
                return Math.round(x).toLocaleString('en-US');
            };
            let html = '';
            data.tiers.forEach(function(row) {
                html +=
                    '<div style="background:#fff;border-radius:10px;padding:14px 16px;margin-bottom:12px;border:1px solid #e2e8f0;box-shadow:0 1px 2px rgba(15,23,42,.06);">';
                html +=
                    '<div style="font-weight:700;font-size:15px;color:#0f172a;margin-bottom:10px;border-bottom:1px solid #f1f5f9;padding-bottom:8px;">Tier ' +
                    row.tier +
                    '</div>';
                html +=
                    '<div style="overflow-x:auto;"><table class="table table-condensed" style="margin:0;font-size:13px;">';
                html +=
                    '<thead><tr style="background:#f8fafc;"><th style="border:none;">Project</th><th style="border:none;">C/U</th><th class="text-right" style="border:none;">Product</th><th class="text-right" style="border:none;">Calc.</th><th class="text-right" style="border:none;">Sugg.</th></tr></thead><tbody>';
                row.projects.forEach(function(p) {
                    html += '<tr>';
                    html += '<td style="vertical-align:middle;">P' + p.projectNum + '</td>';
                    html += '<td style="vertical-align:middle;"><strong>' + p.letter + '</strong></td>';
                    html += '<td class="text-right" style="vertical-align:middle;">' + fmt(p.product) + '</td>';
                    html += '<td class="text-right" style="vertical-align:middle;">' + fmt(p.calculated) + '</td>';
                    html += '<td class="text-right" style="vertical-align:middle;">' + fmt(p.suggested) + '</td>';
                    html += '</tr>';
                });
                html += '<tr>';
                html += '<td></td>';
                html += '<td></td>';
                html += '<td class="text-right" style="vertical-align:middle;">'+fmt(row.productCost)+'</td>';
                html += '<td class="text-right" style="vertical-align:middle;">'+fmt(row.calculatedCost)+'</td>';
                html += '<td class="text-right" style="vertical-align:middle;">'+fmt(row.suggestedCost)+'</td>';
                html += '</tr>';
                html += '</tbody></table></div></div>';
            });
            body.innerHTML = html;
        }

        $(document).on('show.bs.modal', '#sharePricingTotalsModal', function() {
            renderSharePricingTotalsModal();
        });

        if (queryStatus < 4) {
            console.log("here")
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
        $(document).ready(function() {
            // Loop through each <tr> with the class 'count'
            $('tr.count').each(function() {

                var row = $(this);
                var totalShipmentCost = $(this).find('.total_shipment_cost');
                var x = 1;
                totalShipmentCost.each(function() {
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

            (function schedulePricingUrlAutosubmit() {
                var qsEl = document.getElementById('queryStatus');
                var delayMs = (qsEl && parseInt(qsEl.value, 10) < 4) ? 2800 : 1000;
                var ran = false;
                setTimeout(function() {
                    try {
                        var sp = new URLSearchParams(window.location.search);
                        if (sp.get('autosubmit') !== '1' || ran) {
                            return;
                        }
                        ran = true;
                        var form = document.getElementById('myForm');
                        if (!form) {
                            return;
                        }
                        var area = document.getElementById('pricing-submit-area');
                        var btn = area ? area.querySelector('button[type="submit"].save[name="thisstatus"]') : null;
                        if (!btn) {
                            btn = form.querySelector('button[type="submit"].save[name="thisstatus"][value="4"]');
                        }
                        if (!btn) {
                            return;
                        }
                        var ack = document.getElementById('ack_special_requirements_read');
                        if (ack) {
                            ack.checked = true;
                        }
                        sp.delete('autosubmit');
                        sp.delete('autoclose');
                        var qs = sp.toString();
                        window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
                        window.__pricingAutomatedSubmit = true;
                        window.__pricingAutosubmitPending = true;
                        window.__pricingAutosubmitButtonEl = btn;
                        if (form.requestSubmit) {
                            form.requestSubmit(btn);
                        } else {
                            btn.click();
                        }
                    } catch (e) {
                        console.error(e);
                    }
                }, delayMs);
            })();
        });


        $('[id^="editProcessingCollapse"]').on('show.bs.collapse', function() {
            var collapseId = $(this).attr('id');
            var orderId = collapseId.replace('editProcessingCollapse', '');
            $('.collapse-icon-' + orderId).removeClass('voyager-angle-down').addClass('voyager-angle-up');
        });
        $('[id^="editProcessingCollapse"]').on('hide.bs.collapse', function() {
            var collapseId = $(this).attr('id');
            var orderId = collapseId.replace('editProcessingCollapse', '');
            $('.collapse-icon-' + orderId).removeClass('voyager-angle-up').addClass('voyager-angle-down');
        });
    </script>

    <script>
        // Project Materials Modal: open
        $('#openProjectMaterialsModal').on('click', function() {
            $('#projectMaterialsModal').modal('show');
        });

            function computeGroupAssignments(items) {
                let x = 1;
                const seeds = [];
                const detailToGroup = {};

                items.forEach((dt, idx) => {
                    if (idx === 0) {
                        const g = "G" + x;
                        x++;
                        seeds.push({
                            boardId: dt.boardId,
                            noOfColor: dt.noOfColor,
                            specialFinish: dt.specialFinish,
                            group: g,
                        });
                        detailToGroup[dt.detailId] = g;
                        return;
                    }

                    let foundGroup = null;
                    for (let i = 0; i < seeds.length; i++) {
                        const check = seeds[i];

                        const gang1 = (check.boardId === dt.boardId) ? 1 : 0;
                        const gang3 = (check.noOfColor === dt.noOfColor) ? 1 : 0;
                        const gang4 = ((check.specialFinish == null && dt.specialFinish == null) ||
                            (check.specialFinish != null && dt.specialFinish != null &&
                                String(check.specialFinish) === String(dt.specialFinish))) ? 1 : 0;

                        if (gang1 === 1 && gang3 === 1 && gang4 === 1) {
                            foundGroup = check.group;
                            break;
                        }
                    }

                    if (!foundGroup) {
                        foundGroup = "G" + x;
                        x++;
                        seeds.push({
                            boardId: dt.boardId,
                            noOfColor: dt.noOfColor,
                            specialFinish: dt.specialFinish,
                            group: foundGroup,
                        });
                    }

                    detailToGroup[dt.detailId] = foundGroup;
                });

                return detailToGroup;
            }

            function updateProcessingRequiredPrecheck() {
                const items = [];
                $('#projectMaterialsModal .project-material-select').each(function() {
                    const $sel = $(this);
                    items.push({
                        detailId: String($sel.data('detail-id')),
                        boardId: String($sel.val() || ''),
                        noOfColor: String($sel.data('no-of-color') ?? ''),
                        specialFinish: ($sel.data('special-finish') === '' || $sel.data('special-finish') == null) ? null :
                            String($sel.data('special-finish')),
                        originalGroup: String($sel.data('original-group') || ''),
                    });
                });

                if (!items.length) return;

                const newGroups = computeGroupAssignments(items);
                let changed = false;
                items.forEach((it) => {
                    const ng = newGroups[it.detailId];
                    if (ng && it.originalGroup && String(ng) !== String(it.originalGroup)) {
                        changed = true;
                    }
                });

                const $box = $('#processingRequiredPrecheck');
                const $val = $('#processingRequiredPrecheckValue');
                if (changed) {
                    $box.removeClass('alert-info alert-success').addClass('alert-warning');
                    $val.text('YES (grouping will change)');
                } else {
                    $box.removeClass('alert-info alert-warning').addClass('alert-success');
                    $val.text('NO');
                }

                return changed;
            }

            // Run precheck whenever modal opens or selection changes
            $('#projectMaterialsModal').on('shown.bs.modal', function() {
                updateProcessingRequiredPrecheck();
            });
            $(document).on('change', '#projectMaterialsModal .project-material-select', function() {
                updateProcessingRequiredPrecheck();
            });

        // Project Materials Modal: save to DB and reload page
        $('#applyProjectMaterials').on('click', function() {
            var $btn = $(this);
            var materials = {};
            var processingRequired = updateProcessingRequiredPrecheck() ? 1 : 0;

            $('#projectMaterialsModal .project-material-select').each(function() {
                var detailId = $(this).data('detail-id');
                var boardId = $(this).val();
                if (detailId && boardId) {
                    materials[detailId] = boardId;
                }
            });

            if (Object.keys(materials).length === 0) {
                if (typeof toastr !== 'undefined') toastr.warning('No materials to save.');
                return;
            }

            var queryId = $('#_query_id').val() || $('#query_id').val();
            var device = $('#_price_calc_device').val() || 'web';
            var url = baseURL + '/admin/us-customer-order-latests/' + queryId + '/update-project-materials';

            $btn.prop('disabled', true).text('Saving...');

            $.ajax({
                url: url,
                type: 'POST',
                data: {
                    _token: $('input[name="_token"]').val(),
                    materials: materials,
                    device: device,
                    processing_required: processingRequired
                },
                success: function(res) {
                    if (res.success && res.redirect) {
                        if (typeof toastr !== 'undefined') toastr.success(res.message || 'Materials saved.');
                        window.location.href = res.redirect;
                    } else {
                        $btn.prop('disabled', false).text('Save to DB & Reload');
                        if (typeof toastr !== 'undefined') toastr.error(res.message || 'Failed to save.');
                    }
                },
                error: function(xhr) {
                    $btn.prop('disabled', false).text('Save to DB & Reload');
                    var msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message :
                        'Error saving materials.';
                    if (typeof toastr !== 'undefined') toastr.error(msg);
                }

            });
        });

    </script>
@stop
