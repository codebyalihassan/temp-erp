@php
    $enable = 1;
    $mainurl = 'us-customer-order-latests';
    $showLinkedQuotes = true;
    $linkableQuoteGroups = $linkableQuoteGroups ?? [];
@endphp
@extends('voyager::master')
@php  $jobcardss=App\Models\UsCustomerOrderLastest::first(); @endphp
@can('edit', $jobcardss)
    @section('css')
        @php
            $filetypes = \App\Models\FileType::all();
        @endphp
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

            input[type="number"]::-webkit-outer-spin-button,
            input[type="number"]::-webkit-inner-spin-button {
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

            .check_img>ul {
                list-style-type: none;
            }

            .check_img>ul>li {
                display: inline-block;
            }

            .check_img>ul>li>input[type="radio"][id^="cb"] {}

            .check_img>ul>li>label2 {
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

            :checked+label2 {
                border-color: #ddd;
            }

            :checked+label2:before {
                content: "✓";
                background-color: green;
                transform: scale(1);
            }

            :checked+label2 img {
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

            .row>[class*=col-] {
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

            input[type="number"]::-webkit-outer-spin-button,
            input[type="number"]::-webkit-inner-spin-button {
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

            input[type="number"]::-webkit-outer-spin-button,
            input[type="number"]::-webkit-inner-spin-button {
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

            .form-control {
                background-color: #F7F7F9 !important;
            }

            .select2 {
                background-color: #F7F7F9 !important;
            }

            td {
                background: #F7F7F9 !important;
            }
        </style>
    @stop



    @section('page_header')
        <div style="display: flex; align-items: center;">
            <p class="page-title" style="display: flex">
                <i class=""></i>
                {{ !empty($quoteChangeRequestMode) ? 'Quote Change Request' : 'Edit Customer Order' }}
            </p>
            @if (dieLineAccessForQuery())
                @php
                    $remainingCadNos =
                        $order_taking->order_Detail->first()->type < 5 &&
                        $order_taking->order_Detail->where('pdf_id', null)->count();
                @endphp
                @if ($remainingCadNos)
                    <form onsubmit="return confirm('Are you sure to want to create CAD No for this query?')"
                        action="{{ url("admin/us-customer-order-latests/{$order_taking->id}/create-cads") }}" method="post">
                        @csrf
                        <button class="btn btn-success">Create Cad Nos</button>
                    </form>
                @endif
            @endif
        </div>
        {!! showColorWingTag(@$order_taking->customer->company_id) !!}
    @stop

    @section('content')
        @include('vendor.voyager.us_customer_order_leatest.head')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-1"></div>
                <div class="col-md-10">
                    @if (@$manual_design)
                        <input type="hidden" id="manualDesigns" value="{{ json_encode($manual_design) }}">
                    @endif
                    <div class="panel panel-bordered">
                        <form action="{{ !empty($quoteChangeRequestMode) ? url('admin/quote-change-requests') : url('admin/us-customer-order-latests/' . $order_taking->id) }}" id="edit_form"
                            method="POST" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            @if(empty($quoteChangeRequestMode))
                                {{ method_field('put') }}
                            @else
                                <input type="hidden" name="query_id" value="{{ $order_taking->id }}">
                                <input type="hidden" name="source_type" value="{{ $quoteChangeRequestSourceType ?? 'quote' }}">
                                <input type="hidden" name="source_id" value="{{ $quoteChangeRequestSourceId ?? $order_taking->id }}">
                                <input type="hidden" id="quoteChangeRequestMode" value="1">
                            @endif
                            <div class="panel-body " id="main_body" style="
    background-color: #F7F7F9;
">
                                <div class="MuiBox-root css-0">
                                    <div class="MuiGrid-root css-1hp6q6g-MuiGrid-root">
                                        <div
                                            class="MuiGrid-root MuiGrid-item MuiGrid-grid-xs-12 MuiGrid-grid-md-6 css-13i4rnv-MuiGrid-root">
                                            <div
                                                style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px">
                                                <div>
                                                    <h3
                                                        class="MuiTypography-root MuiTypography-h4 css-168jlij-MuiTypography-root">
                                                        Customer Order Form</h3>
                                                    <h4 class="MuiTypography-root MuiTypography-subtitle1 css-1ivw4cf-MuiTypography-root"
                                                        style="height:0px">Order # {{ $order_taking->order_ref }}</h4>
                                                </div>
                                                <img src="/img/qr.png" alt="QR code" style="margin-left:1rem;height:80px">
                                            </div>
                                        </div>
                                    </div>
                                    <hr class="MuiDivider-root MuiDivider-fullWidth css-15enno9-MuiDivider-root">
                                </div>
                                <h3>Company details</h3>
                                @include('vendor.voyager.us_customer_order_leatest.company_detail')
                                @include('vendor.voyager.us_customer_order_leatest.include.linked-qty-mismatch-page-alert')
                                <table class="table table-striped fulltable" id="myTable">
                                    <tbody id="acc_table">
                                        <div class="MuiBox-root css-1opm0co"
                                            style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                            <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                                <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root">
                                                    Projects 1</h5>
                                            </div>
                                            @if ($order_taking->status_order != -3 && empty($quoteChangeRequestMode))
                                                <div class="addline"
                                                    style="display: flex; padding-right: 50px; gap: 10px; align-items: center;">
                                                    <img src="/img/plus.png" alt="add" style="height: fit-content;">
                                                    <p
                                                        style="color: #0aacff;font-weight: 800;font-size: 12px;margin-top: 10px;">
                                                        Add New Product</p>
                                                </div>
                                            @endif
                                        </div>
                                        @php
                                            $isShowCadOption =
                                                dieLineAccessForQuery() &&
                                                $order_taking->order_Detail->first()->type <= 4 &&
                                                $order_taking->id > 4760;
                                        @endphp
                                        @if ($isShowCadOption)
                                            <input type="hidden" id="cads" value="{{ json_encode($cads) }}">
                                        @endif
                                        @foreach ($order_taking->order_Detail as $key11 => $order_detail)
                                            <input type="hidden" class="delete_names" name="delete" value="">
                                            <input type="hidden" name="order_detail_ids[]" value="{{ @$order_detail->id }}">
                                            <input type="hidden" class="saved_reprint_order_id" data-index="{{ $key11 }}" value="{{ @$order_detail->reprint_order_id }}">
                                            <tr class="count" data="{{ $key11 }}">
                                                <td>
                                                    <div class="MuiBox-root css-1opm0co"
                                                        style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">
                                                        <div class="MuiBox-root css-70qvj9" style="height: 50px;">
                                                            <h5 style="font-size: 23px; padding: 10px; margin-left: -39px;">
                                                                Projects {{ $key11 + 1 }}</h5>
                                                            <p style=" margin-left: 10px; margin-top: 7px; ">
                                                                @include('vendor.voyager.us_customer_order_leatest.include.chatmodule')
                                                            </p>
                                                        </div>
                                                        @if(empty($quoteChangeRequestMode))
                                                        <div class="inner_section delete" data-action="{{ $order_detail->id }}"
                                                            style="padding-right: 50px;">
                                                            <img src="/img/delete.svg" alt="delete">
                                                        </div>
                                                        @endif
                                                    </div>
                                                    @include('vendor.voyager.us_customer_order_leatest.editcontent')
                                                    @include('vendor.voyager.us_customer_order_leatest.query.editsku')
                                                    @include('vendor.voyager.us_customer_order_leatest.query.edit_processing')
                                                </td>
                                            </tr>
                                        @endforeach

                                    </tbody>
                                </table>

                                @include('vendor.voyager.projects.reprint-fields')
                                @include('vendor.voyager.projects.comments-for-manager')
                                <div class="col-md-12">
                                    @if(!empty($quoteChangeRequestMode))
                                        <button type="submit" name="save_type" value="save" class="btn btn-warning save">Submit Change Request</button>
                                        <p class="text-muted" style="margin-top:8px;">Changes will not be applied until a manager approves this request.</p>
                                    @else
                                        <button type="submit" name="save_type" value="save" class="btn btn-primary save">Save</button>
                                        <button type="submit" name="save_type" value="save_and_proceed" class="btn btn-success save">Save & Proceed to Dieline</button>
                                    @endif
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>
            @include('vendor.voyager.us_customer_order_leatest.include.sidebarchat')

        </div>
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>

        <div id="adddata" class="hidden">
            <tr class="count">
                <td>
                    @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                </td>
            </tr>
        </div>
        <div id="dimension" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.query.dimension')
        </div>
        <div id="sku" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.sku')
        </div>
        <div id="add_category" class="hidden">
            @include('vendor.voyager.us_customer_order_leatest.create.add_category')
        </div>

        @include('vendor.voyager.us_customer_order_leatest.create.all_subcategory')
        <input type="hidden" id="hasDieRole" value="{{ $isShowCadOption }}">
    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan
@section('javascript')
    @include('vendor.voyager.us_customer_order_leatest.query.project-attachments-assets')
    @include('vendor.voyager.customJs-query')
    @include('vendor.voyager.us_customer_order_leatest.include.corrugated-material-alert')
    <script>


        // Initialize on page load
        $(document).ready(function() {
            const tagsValue = $('#tags').val();
            if (tagsValue == "1") {
                $('.reprint-info-wrapper').show();
                $('#reprint_reason').prop('required', true);
                // $('.reprint-fault-checkbox').prop('required', true);

                // Show reprint_order_wrapper for all rows if tags == 1
                $(".fulltable tr.count").each(function() {
                    const TR = $(this);
                    const reprintOrderWrapper = TR.find(".reprint_order_wrapper");
                    const reprintOrderSelect = TR.find(".reprint_order_id");
                    const reprintOrderAsterisk = TR.find(".reprint_order_asterisk");

                    if (reprintOrderWrapper.length) {
                        reprintOrderWrapper.show();
                        reprintOrderSelect.prop('required', true);
                        reprintOrderAsterisk.show();
                    }
                });
            }else{
                $(".fulltable tr.count").each(function() {
                    const TR = $(this);
                    const reprintOrderWrapper = TR.find(".reprint_order_wrapper");
                    const reprintOrderSelect = TR.find(".reprint_order_id");
                    const reprintOrderAsterisk = TR.find(".reprint_order_asterisk");

                    if (reprintOrderWrapper.length) {
                        reprintOrderWrapper.hide();
                        reprintOrderSelect.prop('required', false);
                        reprintOrderAsterisk.hide();
                    }
                });
                $('#reprint_reason').val('');
                $('.reprint-fault-checkbox').prop('checked', false);
                $('#faults-error').hide();
            }
        });
    </script>
    <script>
        $('#edit_form').submit(function(event) {
            event.preventDefault();

            let error = false;

            if (typeof window.confirmCorrugatedMaterialSelection === 'function'
                && !window.confirmCorrugatedMaterialSelection(this)) {
                return false;
            }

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
                });

                $(element).find(".parentdiv").each(function () {
                    const $parentDiv = $(this);
                    const $children = $parentDiv.find(".children label, .parentdivmain2 label");
                    console.log('parentdiv', $parentDiv);
                    console.log('children', $children);
                    if (!$children.length) {
                        return;
                    }
                    const $parentFinish = $parentDiv.children("label").find("input.all_finishing[type='checkbox']");
                    if (!$parentFinish.length || !$parentFinish.is(":checked")) {
                        return;
                    }
                    if ($children.find("input.all_finishing[type='checkbox']:checked").length === 0) {
                        const parentName = ($parentFinish.val() || "selected finish").trim();
                        toastr.error("Please select at least one option for \"" + parentName + "\"");
                        error = true;
                    }
                });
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
                        const t1 = parseInt(tr.querySelector(".sku_qty1").value)
                        const t2 = parseInt(tr.querySelector(".sku_qty2").value)
                        const t3 = parseInt(tr.querySelector(".sku_qty3").value)
                        if (t1 >= t2) {
                            toastr.error("Tier 2 should be greater than Tier 1")
                            error = true
                        }
                        if (t2 >= t3) {
                            toastr.error("Tier 3 should be greater than Tier 2")
                            error = true
                        }
                    })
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
                    $(this).find(".no_of_ups_peptide_strip").attr('name', 'no_of_ups_peptide_strip[' + index + '][]');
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

                    function getProjectTierQty($projectRow, tier) {
                        let total = 0;
                        $projectRow.find('input.sku_qty' + tier).each(function () {
                            total += parseFloat($(this).val()) || 0;
                        });
                        return total;
                    }

                    function collectLinkedQtyMismatchMessages() {
                        const messages = [];
                        $('#acc_table tr.count').each(function () {
                            const $project = $(this);
                            const projectLabel = 'Project ' + ((parseInt($project.attr('data'), 10) || 0) + 1);
                            $project.find('.rfq-linked-selected__row').each(function () {
                                const $childRow = $(this);
                                const childId = String($childRow.data('id') || '');
                                const count = Math.max(1, parseInt($childRow.find('.linked-quote-count').val(), 10) || 1);
                                const childName = ($childRow.find('.rfq-linked-selected__name').text() || ('#' + childId)).trim();
                                const $samePageChild = $('#acc_table tr.count[data-id="' + childId + '"]');
                                for (let tier = 1; tier <= 3; tier++) {
                                    const parentQty = getProjectTierQty($project, tier);
                                    let childQty = null;
                                    if ($samePageChild.length) {
                                        childQty = getProjectTierQty($samePageChild, tier);
                                    } else {
                                        const attrQty = $childRow.attr('data-qty' + tier);
                                        if (attrQty !== undefined && attrQty !== null && attrQty !== '') {
                                            childQty = parseFloat(attrQty) || 0;
                                        }
                                    }
                                    if (childQty === null) {
                                        continue;
                                    }
                                    if (parentQty <= 0 && childQty <= 0) {
                                        continue;
                                    }
                                    const expected = Math.round((parentQty * count) * 1000) / 1000;
                                    const childRounded = Math.round(childQty * 1000) / 1000;
                                    if (Math.abs(expected - childRounded) > 0.001) {
                                        messages.push(
                                            projectLabel + ' Tier ' + tier + ': parent qty ' + parentQty +
                                            ' × link count ' + count + ' = expected ' + expected +
                                            ', but linked child "' + childName + '" has qty ' + childRounded
                                        );
                                    }
                                }
                            });
                        });
                        return messages;
                    }

                    const mismatchMessages = collectLinkedQtyMismatchMessages();
                    if (mismatchMessages.length) {
                        const ok = confirm(
                            'Are you sure?\n\nYour linked quantities are mismatched:\n\n' +
                            mismatchMessages.join('\n') +
                            '\n\nDo you still want to save?'
                        );
                        if (!ok) {
                            return;
                        }
                    }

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



        $(".fulltable").find("tr.count").each(async function(index, element) {
            await handleDesignSelect(element, 'onload')
            await handlePreviousOrderChange(element, 'onload')
        })
    </script>
@stop
