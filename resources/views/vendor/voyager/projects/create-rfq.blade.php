@extends('voyager::master')
@php  $jobcardss=new App\Models\UsCustomerOrderLastest(); @endphp
@can('add', $jobcardss)
    @section('css')
        <style>
            .sample_image {
                position: relative;
            }

            li {
                font-size: 15px;
            }

            .pricing-table {
                width: 100%;
                border-collapse: collapse;
                margin-top: 20px;
            }

            .pricing-table th {
                background-color: #f5f5f5;
                padding: 12px;
                text-align: center;
                font-weight: 600;
                border: 1px solid #ddd;
            }

            .pricing-table td {
                padding: 12px;
                text-align: center;
                border: 1px solid #ddd;
            }

            .pricing-table tbody tr:nth-child(odd) {
                background-color: #fafafa;
            }

            .pricing-table tbody tr:hover {
                background-color: #f0f0f0;
            }

            .pricing-table .row-label {
                text-align: left;
                font-weight: 600;
                background-color: #e8e8e8;
            }

            .pricing-project {
                margin-bottom: 30px;
                padding: 20px;
                background-color: #fff;
                border-radius: 8px;
                box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            }

            .pricing-project-title {
                font-size: 18px;
                font-weight: bold;
                margin-bottom: 15px;
                color: #333;
                padding-bottom: 10px;
                border-bottom: 2px solid #0aacff;
            }
        </style>
    @stop

    @php
        if (@$_REQUEST['id'] == 'banner') {
            $filetypes = \App\Models\FileType::wherenotin('id', [1, 2, 3, 4, 7, 8])->get();
        } else {
            $filetypes = \App\Models\FileType::wherein('id', [1, 2, 3, 4])->get();
        }
        $isRealTimePricing = str_contains(request()->path(), 'realtime-pricings');
        $showLinkedQuotes = false;
    @endphp

    @section('content')
        {!! showColorWingTag(@$project->customer->company_id) !!}
        <html lang="en" dir="ltr">
        @include('vendor.voyager.us_customer_order_leatest.head')

        <body>
            <input type="hidden" id="cads" value="{{ json_encode($cads) }}">
            @if (@$manual_design)
                <input type="hidden" id="manualDesigns" value="{{ json_encode($manual_design) }}">
            @endif
            <form action="{{ @$serial ? url("admin/projects/$serial/create-rfq") : '' }}" method="POST"
                enctype="multipart/form-data" id="myForm">
                {{ csrf_field() }}
                <div class="col-md-10 col-md-offset-1" style="background-color: white;border-radius: 30px;margin-top: 52px">
                    <legend style="padding-left: 20px;padding: 11px" class="" style="">Request For Quotation:
                        {{ @$project->project_name }}</legend>
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5rem;">
                        <div class="form-group">
                            <label>Company Name</label>
                            <select class="form-control select2 customer_id"
                                style="font-weight: bold;background-color: #F7F7F9 !important">
                                <option selected value="{{ @$project->customer->id }}"
                                    data-currency="{{ @$project->customer->currency }}">
                                    {{ @$project->customer->company_name }}
                                    <span style="font-weight: bold;margin-right: 10px">({{ @$project->customer->address }} ,
                                        {{ @$project->customer->street }} , {{ @$project->customer->city }},
                                        {{ @$project->customer->state }}, {{ @$project->customer->zipcode }}) <span
                                            style="color: blue !important;">({{ @$project->customer->representative_name->name }})</span></span>
                                </option>

                            </select>
                        </div>
                        <div class="form-group">
                            <label>Sales Representative</label>
                            @if (Auth::user()->hasRole('admin'))
                                <select class="form-control select2" name="sale_representative_id"
                                    @if (!$isRealTimePricing) required @endif>
                                    <option readonly value="">Select One</option>
                                    @foreach ($sale_represents as $sale_represent)
                                        <option @if (@$customer_query->representative_id == $sale_represent->id) selected @endif
                                            value="{{ $sale_represent->id }}">{{ $sale_represent->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input type="hidden" name="sale_representative_id" value="{{ Auth::user()->id }}">
                                <input type="text" class="form-control" value="{{ Auth::user()->name }}" disabled>
                            @endif
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" class="form-control" value="{{ date('Y-m-d') }}" name="job_date" required>
                        </div>
                        <div class="form-group">
                            <label>Query Project Name</label>
                            <input type="text" class="form-control" id="query_project_name" name="query_project_name"
                                @if (!$isRealTimePricing) required @endif>
                        </div>
                        <div class="form-group">
                            <label>Tags</label>
                            <select class="form-control " name="tags" id="tags">
                                <option value="">Please Select</option>
                                @foreach (queryTags() as $tag)
                                    <option @if (@$customer_query->tags == $tag->id) selected @endif value="{{ $tag->id }}">
                                        {{ $tag->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <div class="invoice-wrapper" @if(@$customer_query->tags != 1) style="display: none" @endif>
                                <label>Invoices</label>
                                <select class="form-control invoice-box select2" name="ref_invoice">
                                    <option value="">Please Select</option>
                                    @if (@$project->customer)
                                        @foreach (getCustomerInvoices($project->customer->id) as $invoice)
                                            <option @if (@$customer_query->ref_invoice == $invoice->id) selected @endif
                                                value="{{ $invoice->id }}">
                                                {{ $invoice->inv_ref }}</option>
                                        @endforeach
                                    @endif
                                </select>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Quote Reference</label>
                            <select class="form-control select2" name="quote_ref_id">
                                <option value="">Please Select</option>
                                @if (@$quotesCreated)
                                    @foreach ($quotesCreated as $quote)
                                        <option value="{{ $quote->id }}">{{ $quote->order_ref }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Category Tags</label>
                            <select class="form-control select2" multiple="multiple" name="additional_tags[]">
                                <option value="" disabled>Please Select</option>
                                @foreach (additionalTagsQuery() as $tag)
                                    <option>{{ $tag }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <table class="table table-striped fulltable" id="myTable" style="background-color: white">
                        <tbody id="acc_table">
                            <tr class="count">
                                <td>
                                    <div class="col-md-12">
                                        <h3 class=" "
                                            style="padding: 8px;margin-left:-16px;padding-left:44px;font-size:20px;border-radius: 26px;background-color: rgb(222, 222, 222);display: flex;justify-content: space-between">
                                            Project 1
                                            <div class="addline"
                                                style="display: flex; padding-right: 50px; gap: 10px; align-items: center;">
                                                <img src="/img/plus.png" alt="add" style="height: fit-content;">
                                                <p style="color: #0aacff;font-weight: 800;font-size: 12px;margin-top: 10px;">
                                                    Add New Product</p>
                                            </div>
                                        </h3>
                                    </div>
                                    <div style="margin-top: 100px">
                                        @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                                    </div>


                                </td>
                            </tr>
                        </tbody>
                    </table>


                    @include('vendor.voyager.projects.reprint-fields')
                    @include('vendor.voyager.projects.comments-for-manager')

                    {{-- check if url path contains realtime-pricings --}}
                    @if (!$isRealTimePricing)
                        <button type="submit" name="save_type" value="save" class="btn btn-primary save">Generate</button>
                        <button type="submit" name="save_type" value="save_and_proceed" class="btn btn-success save">Generate &
                            Proceed to Dieline</button>
                    @else
                        <button type="submit" name="save_type" value="show_prices" class="btn btn-warning save">Show
                            Prices</button>
                    @endif
                    <br>
                    <br>
                    <br>
                </div>


            </form>

            <div id="adddata" class="hidden">
                <tr class="count">
                    <td>
                        @include('vendor.voyager.us_customer_order_leatest.create.add_new_product')
                    </td>
                </tr>
            </div>
            @include('vendor.voyager.us_customer_order_leatest.create.all_subcategory')
            {{--        @include('vendor.voyager.us_customer_order_leatest.finishes.include_finishes_all') --}}

            <div id="dimension" class="hidden">
                @include('vendor.voyager.us_customer_order_leatest.query.dimension')
            </div>
            <div id="sku" class="hidden">
                @include('vendor.voyager.us_customer_order_leatest.query.sku')
            </div>
            <input type="hidden" id="hasDieRole" value="{{ dieLineAccessForQuery() && @$_REQUEST['id'] !== 'banner' }}">

            <!-- Pricing Modal -->
            <div class="modal fade" id="pricingModal" tabindex="-1" role="dialog" aria-labelledby="pricingModalLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-lg" style="left: 50%; transform: translateX(-50%); margin: 0" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                            <h4 class="modal-title" id="pricingModalLabel">Pricing Details</h4>
                        </div>
                        <div class="modal-body" id="pricingModalBody">
                            <div class="text-center">
                                <i class="fa fa-spinner fa-spin fa-3x"></i>
                                <p>Loading pricing information...</p>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

        @stop
    @else
        @include('vendor.voyager.errors.authenticate_error')
    @endcan
    @section('javascript')
        @include('vendor.voyager.us_customer_order_leatest.query.project-attachments-assets')
        @include('vendor.voyager.customJs-query')
        @include('vendor.voyager.us_customer_order_leatest.include.corrugated-material-alert')
        <script>
            $('#myForm').submit(function(event) {
                event.preventDefault();
                let error = false;

                if (typeof window.confirmCorrugatedMaterialSelection === 'function'
                    && !window.confirmCorrugatedMaterialSelection(this)) {
                    return false;
                }

                const tag = parseInt(event.target.querySelector('#tags').value);
                $(".fulltable").find(".count").each(function(index, element) {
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


                    if (tag) {
                        const previousOrder = element.querySelector(".previous_order")?.value;
                        // if (previousOrder === "" || previousOrder === null || previousOrder === undefined) {
                        //     toastr.error("Please select Previous Order for Tag selection");
                        //     error = true;
                        //     return false; // Exit the forEach loop
                        // }
                    }

                    if (tag == 1) {
                        const reprintOrder = element.querySelector(".reprint_order_id")?.value;
                        if (reprintOrder === "" || reprintOrder === null || reprintOrder === undefined) {
                            toastr.error("Please select Reprint Order for Reprint Tag selection");
                            error = true;
                            return false; // Exit the forEach loop
                        }
                    }

                });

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
                        return false;
                    }

                    // Validate at least one fault is selected
                    if (faults.length === 0) {
                        $('#faults-error').show();
                        toastr.error("Please select at least one fault option");
                        error = true;
                        return false;
                    }

                    // if (faults.indexOf('Other') !== -1) {
                    // const otherComments = ($('#reprint_fault_other_comments').val() || '').trim();
                    // if (!otherComments) {
                    //     toastr.error("Please enter comments for Other fault");
                    //     $('#reprint_fault_other_comments').focus();
                    //     error = true;
                    //     return false;
                    // }
                    // }

                    // Hide error message if validation passes
                    $('#faults-error').hide();
                }

                if (error) {
                    return false; // Prevent form submission
                }

                if (confirm("Are you sure you want to proceed?")) {


                    const submitter = event.originalEvent.submitter;
                    const buttonValue = submitter ? submitter.value : null;
                    const buttonName = submitter ? submitter.name : null;

                    console.log('Button clicked:', buttonName, buttonValue);

                    const response = handleShipmentService(event.target)
                    if (!response.status) {
                        toastr.error(response.message)
                        return
                    }
                    $('.error').empty();
                    error = false;
                    let errorCMYK = false;
                    // const cad_ids = [];
                    // $('tr.count').each(function (index, TR) {
                    //     const cad_no_id = TR.querySelector(".cad_no_id")
                    //     if(cad_no_id && cad_no_id.value !== ""){
                    //         cad_ids.push(cad_no_id.value)
                    //     }
                    // })
                    // if(cad_ids.length && (new Set(cad_ids).size !== cad_ids.length)){
                    //     toastr.error("CAD No should be unique")
                    //     return false
                    // }

                    $(".fulltable").find(".count").each(function(index, element) {

                        const cmyk = element.querySelector("input[type='checkbox'].cmyk:checked") //checked
                        if (!cmyk) {
                            if (!confirm("Are you sure you want to proceed without CMYK?")) {
                                errorCMYK = true
                                return
                            }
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


                        const skuNames = $(this).find(".sku_name")
                        $.each(skuNames, function(key, value) {
                            const count = key + 1
                            const skuName = value.value;
                            let trimmedStr = skuName.trim();
                            let lastChar = trimmedStr.charAt(trimmedStr.length - 1);
                            const lastInt = parseInt(lastChar);
                            if (isNaN(lastInt) || lastInt !== count) {
                                value.value = trimmedStr + " " + count
                            }
                        })

                        var s = index;
                        $(this).find(".findid").html(s);
                        $(this).find(".all_finishing").attr('name', 'all_finishing[' + index + '][]');
                        $(this).find(".job_type").attr('name', 'job_type[' + index + '][]');
                        $(this).find(".label_type").attr('name', 'label_type[' + index + '][]');
                        $(this).find(".no_of_label_per_roll").attr('name', 'no_of_label_per_roll[' + index +
                            '][]');
                        $(this).find(".maximum_roll_dia").attr('name', 'maximum_roll_dia[' + index + '][]');
                        $(this).find(".micro").attr('name', 'micro[' + index + '][]');
                        $(this).find(".mil").attr('name', 'mil[' + index + '][]');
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
                        let saveTypeInput = this.querySelector('input[name="save_type"]');
                        if (!saveTypeInput) {
                            saveTypeInput = document.createElement('input');
                            saveTypeInput.type = 'hidden';
                            saveTypeInput.name = 'save_type';
                            this.appendChild(saveTypeInput);
                        }
                        saveTypeInput.value = buttonValue;
                        if (errorCMYK) {
                            if (!confirm("Are you sure you want to proceed without CMYK?")) {
                                error = true;
                            }
                        }

                        if (!error) {
                            if (buttonValue !== "show_prices") {
                                $(this).unbind('submit').submit();
                            } else {
                                // submit with ajax
                                const formData = new FormData(this);

                                // Show modal immediately
                                $('#pricingModal').modal('show');

                                $.ajax({
                                    url: "/admin/realtime-pricings",
                                    type: "POST",
                                    data: formData,
                                    processData: false,
                                    contentType: false,
                                    success: function(response) {
                                        console.log(response);

                                        // Build pricing HTML
                                        let pricingHtml = '';

                                        if (response.projects && response.projects.length > 0) {
                                            response.projects.forEach((project, index) => {
                                                pricingHtml += `
                                                    <div class="pricing-project">
                                                        <div class="pricing-project-title">Project ${index + 1}: ${project.name || 'Unnamed Project'}</div>
                                                        <table class="pricing-table">
                                                            <thead>
                                                                <tr>
                                                                    <th>Tier's:</th>
                                                                    <th>Tier 1</th>
                                                                    <th>Tier 2</th>
                                                                    <th>Tier 3</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td class="row-label">Quantities:</td>
                                                                    <td>${project.tier1_qty || 0}</td>
                                                                    <td>${project.tier2_qty || 0}</td>
                                                                    <td>${project.tier3_qty || 0}</td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="row-label">Unit Cost:</td>
                                                                    <td>${project.tier1_unit_cost || 0}</td>
                                                                    <td>${project.tier2_unit_cost || 0}</td>
                                                                    <td>${project.tier3_unit_cost || 0}</td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="row-label">Cost / KG:</td>
                                                                    <td>${project.tier1_cost_per_kg || 0}</td>
                                                                    <td>${project.tier2_cost_per_kg || 0}</td>
                                                                    <td>${project.tier3_cost_per_kg || 0}</td>
                                                                </tr>
                                                                <tr>
                                                                    <td class="row-label">Estimate Price:</td>
                                                                    <td>${project.tier1_estimate || 0}</td>
                                                                    <td>${project.tier2_estimate || 0}</td>
                                                                    <td>${project.tier3_estimate || 0}</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                `;
                                            });
                                        } else {
                                            pricingHtml =
                                                '<div class="alert alert-info">No pricing information available.</div>';
                                        }

                                        $('#pricingModalBody').html(pricingHtml);
                                        toastr.success("Prices calculated successfully");
                                    },
                                    error: function(xhr, status, error) {
                                        console.error(error);
                                        let errorMessage = "An error occurred while calculating prices";

                                        if (xhr.responseJSON && xhr.responseJSON.message) {
                                            errorMessage = xhr.responseJSON.message;
                                        }

                                        $('#pricingModalBody').html(`
                                            <div class="alert alert-danger">
                                                <strong>Error:</strong> ${errorMessage}
                                            </div>
                                        `);
                                        toastr.error(errorMessage);
                                    }
                                });
                            }
                        }
                    }

                }
            });
        </script>

    @stop
