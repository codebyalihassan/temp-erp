@php
    $enable = 0;
    $jobcardss = App\Models\UsCustomerOrderLastest::first();
@endphp

@extends('voyager::master')

@can('edit', $jobcardss)

    @section('page_header')
        <p class="page-title"><i class=""></i>Price Calculator</p>
    @stop
    @section('css')
        <style>
            .quotenew {
                margin: 20% !important;
            }
        </style>
        <style>
            /* Styled Revision Comments button */
            .revision-btn {
                --bg1: #6EE7B7; /* green */
                --bg2: #3B82F6; /* blue */
                background: linear-gradient(90deg,var(--bg2),var(--bg1));
                color: #fff;
                border: 0;
                padding: 8px 14px;
                border-radius: 999px;
                box-shadow: 0 6px 12px rgba(59,130,246,0.18);
                display: inline-flex;
                align-items: center;
                gap: 8px;
                transition: transform .12s ease, box-shadow .12s ease, opacity .12s ease;
                font-weight: 600;
            }

            .revision-btn i {
                font-size: 14px;
                opacity: 0.95;
            }

            .revision-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 10px 22px rgba(59,130,246,0.22);
            }

            .revision-btn.active {
                opacity: 0.95;
                box-shadow: inset 0 -2px 6px rgba(0,0,0,0.06);
            }

            .revision-btn .btn-label { font-size: 13px; color: #fff; }
        </style>
        @if(@$_REQUEST['iframe']==1)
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
        {{--<meta name="csrf-token" content="{{ csrf_token() }}">--}}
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
                margin-top: -30px !important;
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
        </style>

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

            label2 {
                color: black;
            }

            .chk {
                width: 12%;
            }

            .panel-body .select2-selection {
                border: 1px solid black;
                background: #F7F7F9;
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

            .input[type="number"] {
                -moz-appearance: textfield;
            }

            .qtyss {
                color: green;
            }

            .font-weight-bold {
                font-weight: 500 !important;
                display: block;
                /* font-size: 14px; */
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .check_img > ul {
                list-style-type: none;
            }

            .check_img > ul > li {
                display: inline-block;
            }

            .check_img > ul > li > input[type="radio"][id^="cb"] {
            }

            .check_img > ul > li > label2 {
                border: 1px solid #fff;
                padding: 8px;
                display: block;
                position: relative;
                margin: 5px 20px;
                cursor: pointer;
            }

            label2:before {
                background-color: white;
                color: white;
                content: " ";
                display: block;
                border-radius: 50%;
                border: 1px solid grey;
                position: absolute;
                top: -5px;
                left: -5px;
                width: 25px;
                height: 25px;
                text-align: center;
                line-height: 28px;
                transition-duration: 0.4s;
                transform: scale(0);
            }

            label2 img {
                height: 125px;
                width: 175px;
                transition-duration: 0.2s;
                transform-origin: 50% 50%;
            }

            :checked + label2 {
                border-color: #ddd;
            }

            :checked + label2:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked + label2 img {
                transform: scale(0.9);
                box-shadow: 0 0 5px #333;
                z-index: -1;
            }

            .pms_input {
                width: 75%;
                display: inline;
                height: 28px;
                border-radius: 5px;
            }

            .pms_chk {
                width: 12%;
                display: inline;
            }

            .select2-container--default .select2-results__option[aria-disabled=true] {
                color: white;
                background-color: #ccc;
            }

            .table {
                width: 100%;
                max-width: 100%;
                margin-bottom: 0px;
            }

            .row {
                margin-right: 0px;
                margin-left: 0px;
            }

            .row > [class*=col-] {
                margin-bottom: 0px;
            }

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

            label2 {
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

            label2 {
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

            /*.col-md-1 {*/
            /*    width: 12%;*/
            /*}*/
            .form-control {
                background-color: #F7F7F9 !important;
            }

            .select2 {
                background-color: #F7F7F9 !important;
            }

            td {
                background: #F7F7F9 !important;
            }

            .selected-checkbox {
                /*background-color: yellow !important;*/
                /*opacity: 0.5;*/
                color: #0400ff !important;
                font-weight: bolder !important;
            }

            .g-blinking {
                animation: g-blink-animation 2s ease-in-out infinite;
                font-weight: 900;
                position: absolute;
                top: -13px;
                left: 50%;
                color: green;
            }

            @keyframes g-blink-animation {
                0% {
                    opacity: 1;
                }
                50% {
                    opacity: 0;
                }
                100% {
                    opacity: 1;
                }
            }
        </style>
    @stop

    @section('content')
            {!! payStatus($order_taking->id) !!}
            {!! aluFoilAlert($order_taking->id) !!}
            {{-- {!! alertCarrugated($order_taking->id) !!} --}}
        @include('vendor.voyager.us_customer_order_leatest.head')
        @php

            $queryType = $order_taking->order_Detail->first()->type;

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
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    <div class="panel panel-bordered">
                        <form id="price-calculate"
                              action="{{ url('admin/us-customer-order-latests/'.$order_taking->id.'/other-prices') }}"
                              method="POST" enctype="multipart/form-data">
                              <input type="hidden" id="_query_id" value="{{$order_taking->id}}">
                            {{ csrf_field() }}
                            <div class="panel-body" id="main_body" style="background-color: #F7F7F9;">
                                <div style="margin-bottom: 10px;">
                                    <div
                                        style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
                                        <div style="margin-right: 1rem;">
                                            <h4 style="height:0;margin:0;font-weight: bolder;">Query #
                                                {{ $order_taking->order_ref }}
                                                @if(checkUserRoles("admin"))
                                                    &nbsp;&nbsp;&nbsp;
                                                    <button type="button" class="btn btn-primary "
                                                            onclick="toggleHistoryPanel(this)"
                                                            data-id="{{$order_taking->id}}">History
                                                    </button>
                                                &nbsp;&nbsp;&nbsp;
                                                    <button type="button" class="btn btn-warning "
                                                                onclick="toggleRevisionPanel(this)">Revision Comments
                                                        </button>
                                                    @if($order_taking->quoteRef)
                                                        <span>(Reference <a class="query-modal-button" href="javascript:void(0);"
                                                                            style="text-decoration: underline; cursor: pointer;"
                                                                            onclick="openModalWithID('{{$order_taking->quote_ref_id}}');">{{$order_taking->quoteRef->order_ref}}</a>)</span>
                                                    @endif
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
                                    
                                    @if(checkUserRoles("admin"))
                                        <div id="revisionCommentsPanel" style="display:none;margin-top:10px;padding:10px;border-radius:6px;background:#fff;border:1px solid #e5e7eb;">
                                            @if($order_taking->revision_comments->count() > 0)
                                                <div style="overflow:auto;">
                                                    <table class="table table-sm" style="margin:0;">
                                                        <tbody>
                                                            @foreach($order_taking->revision_comments as $comment)
                                                            {{-- @php ddWithUserId(43,$comment); @endphp --}}
                                                                <tr>
                                                                    <td style="font-size:17px;white-space:pre-wrap;">{{ $comment->comments }}</td>
                                                                    <td style="font-size:17px;color:#6b7280;">{{ date('M d, Y H:i',strtotime($comment->created_at)) }}</td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @else
                                                <div style="color:#6b7280;">No revision comments.</div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                                <hr style="margin-top: 0;">
                                @if(checkUserRoles("admin"))
                                    @include('vendor.voyager.us_customer_order_leatest.include.logs-detail-table')
                                @endif
                                @php
                                    $pricesplit = 1;
                                    $enable=1
                                @endphp
                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @if(checkUserRoles("admin"))
                                    @if(@$order_taking->customer && @$order_taking->customer->payments->isEmpty())
                                        @include('vendor.voyager.blinking-alert', ['title' => "New Customer!","message" => "","color"=>"#5cb35c"])
                                    @endif
                                @endif
                                @php
                                    $enable=0;
                                @endphp
                                <input type="hidden" id="orderType"
                                       value="{{$order_taking->order_Detail->first()->type}}">
                                <table class="table table-striped fulltable" id="myTable">

                                    <tbody id="acc_table">
                                    @foreach(($order_taking->order_Detail) as $key11=>$order_detail)
                                        <tr class="count " data="{{$key11}}" data-id="{{$order_detail->id}}">
                                            <td>
                                                <div class="MuiBox-root css-1opm0co"
                                                     style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                    <div class="MuiBox-root css-70qvj9"
                                                         style="height: 50px;">
                                                        <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                            Projects {{$key11+1}}
                                                            @if(checkUserRoles("admin"))
                                                                @include('vendor.voyager.us_customer_order_leatest.include.chatmodule')
                                                                @if(@$order_detail->old_detail_id!=null)
                                                                    @include('vendor.voyager.us_customer_order_leatest.include.oldquotebutton')

                                                                @endif
                                                                @foreach($order_detail->priceversion() as $keyversion=>$singleversion)
                                                                    @if(checkUserRoles("it_department") || in_array(auth()->user()->id,[18]))
                                                                        <a onclick="showDetails(this)"
                                                                            data-action="{{ url('admin/projects/detail-quote-view-HTML/' . $order_detail->id . '?version=' . $keyversion) }}"
                                                                            class="btn btn-primary btn-sm version-btn @if ($loop->last) last-version @endif"
                                                                            style="margin-right: 0;">
                                                                            <span class="voyager-eye"></span> Quote
                                                                            V{{$keyversion+1}}
                                                                        </a>
                                                                    @endif
                                                                @endforeach
                                                            @endif
{{--                                                            @foreach($order_detail->file_count as $keyversion=>$singleversion)--}}
{{--                                                                @if(checkUserRoles("it_department") || in_array(auth()->user()->id,[18]))--}}
{{--                                                                    <a onclick="showDetails(this)"--}}
{{--                                                                       data-action="https://erp.print247.us/admin/quote-version/{{$singleversion}}"--}}
{{--                                                                       class="btn btn-primary btn-sm"--}}
{{--                                                                       style="margin-right: 0;">--}}
{{--                                                                        <span class="voyager-eye"></span> Quote--}}
{{--                                                                        V{{$keyversion+1}}--}}
{{--                                                                    </a>--}}
{{--                                                                @endif--}}
{{--                                                            @endforeach--}}

                                                        </h5>
                                                    </div>

                                                </div>
                                                @php
                                                    $response=$order_detail->sinalite_detail;
                                                    // dd($response);
                                                @endphp
                                                @include('vendor.voyager.us_customer_order_leatest.viewcontent')
                                                @if(array_key_exists('v2', $_REQUEST) && $_REQUEST['v2'] == 1)
                                                    @include('vendor.voyager.us_customer_order_leatest.other-price-single-v2')
                                                @else
                                                    @include('vendor.voyager.us_customer_order_leatest.other-price-single')
                                                @endif
                                                @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')

                                            </td>
                                        </tr>

                                    @endforeach

                                    </tbody>
                                </table>

                                @if(@$order_taking->status_order < 4)
                                    <div class="col-md-12">
                                        <button type="submit" class="btn btn-primary save">
                                            Save Prices
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </form>

                    </div>
                </div>

            </div>
        </div>
        <!-- Bootstrap Modal -->
        <div id="iframeModal" class="modal fade" tabindex="-1" role="dialog">
            <div class="modal-dialog"
                 style="width: auto; min-width: 30%; height: 95%; margin: 0; position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);">
                <div class="modal-content" style="height: 80%;">

                    <div class="modal-header" style="width: 100%">
                        <button type="button" class="close" data-dismiss="modal">&times;</button>
                        <h4 class="modal-title">Preview</h4>
                    </div>

                    <div class="modal-body" style="height: 90%; position: relative;">
                        <!-- Loader -->
                        <div id="iframeLoader"
                             style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); z-index: 10;">
                    <span class="text-center">
                        <i class="glyphicon glyphicon-refresh glyphicon-spin"></i> Loading...
                    </span>
                        </div>

                        <!-- Iframe -->
                        <iframe id="previewFrame" src="" width="100%" height="100%" frameborder="0"
                                style="display: none;"></iframe>
                    </div>

                </div>
            </div>
        </div>


        <input type="hidden" id="credit_charge" value="{{$isCreditCharge}}">
        <input type="hidden" id="is_referral" value="{{$isReferral}}">
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')

    <script>
        const orderType = parseInt(document.getElementById("orderType").value)

                // Toggle revision comments panel (only update the label text so icon remains)
                function toggleRevisionPanel(button) {
                    var panel = document.getElementById('revisionCommentsPanel');
                    if (!panel) return;
                    var label = button.querySelector('.btn-label');
                    if (panel.style.display === 'none' || panel.style.display === '') {
                        panel.style.display = 'block';
                        if (label) label.textContent = 'Hide Revision Comments';
                        button.classList.add('active');
                    } else {
                        panel.style.display = 'none';
                        if (label) label.textContent = 'Revision Comments';
                        button.classList.remove('active');
                    }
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
            $(this).closest('div.row').find('.turnaroundtime').val(time);

        });

        $('#dieline').on('shown.bs.modal', function (event) {
            var button = $(event.relatedTarget);
            var id = button.data('id');
            var file_A = button.data('file');
            var job_name = button.data('job_name');
            var area = button.data('area');
            let img = '<div id="myCarousel" class="carousel slide" data-ride="carousel">  <div class="carousel-inner">';
            img = img + '<a  href="' + file_A + '" target="_blank"><div class="item active"> <img style="width: 100%;height: 100%;" src="' + file_A + '" ><div class="carousel-caption" > <h3 style="color: black">' + job_name + '</h3> <h3 style="color: black">Area: ' + area + '</h3> </a></div> </div>';
            img = img + '</div><a class="left carousel-control" href="#myCarousel" data-slide="prev"> <span class="glyphicon glyphicon-chevron-left"></span> <span class="sr-only">Previous</span></a> <a class="right carousel-control" href="#myCarousel" data-slide="next"> <span class="glyphicon glyphicon-chevron-right"></span><span class="sr-only">Next</span></a></div>';
            $("#asslide").html(img);
            var modal = $(this);
            modal.find('.modal-title').text('Dieline Images');
            modal.find('.modal-body #cid').val(id);
            modal.find('.modal-body #ref_no').val(ref_no);
            modal.find('.modal-body #ref_no').val(ref_no);
        });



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
        $(document).on("input", ".sugested-main-price", function (e) {
            $('tr.count').each(function(){
                updatePricesAndFinalCost(this);
            });
        });

        function updatePricesAndFinalCost(TR){
            const qtyMainRefrel = TR.querySelectorAll(".qty-main-refrel");
            const suggestedMainPrice = TR.querySelectorAll(".sugested-main-price");
            const finalCost = TR.querySelectorAll(".final-cost-kg");
            const totalPrice = TR.querySelectorAll(".total-price");
            const weight = TR.querySelector('.weight_single').value ?? 0
            qtyMainRefrel.forEach((qty,index)=> {
                const suggestedPrice = suggestedMainPrice[index].value;
                totalPrice[index].value = (suggestedPrice * qty.value).toFixed(0) ?? 0;
                if(finalCost[index]){
                    finalCost[index].value = weight > 0 ? ((suggestedPrice / weight) * 1000).toFixed(0) : 0;
                }
            });
        }

        $(document).on("input", ".product_cost", function (e) {
            $('tr.count').each(function(){
                updatePricesAndFinalCostForV2(this);
            });
        });

        function updatePricesAndFinalCostForV2(TR){
            const qtyMainRefrel = TR.querySelectorAll(".qty-main-refrel");
            const productCost = TR.querySelectorAll(".product_cost");
            const totalPrice = TR.querySelectorAll(".total-price");
            qtyMainRefrel.forEach((qty,index)=> {
                const productCostSingle = productCost[index].value;
                totalPrice[index].value = (productCostSingle * qty.value).toFixed(0) ?? 0;
            });
        }
    </script>

@stop
