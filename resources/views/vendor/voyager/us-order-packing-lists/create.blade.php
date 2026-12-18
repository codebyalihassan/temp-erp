@extends('voyager::master')
@php
    $packingListModel = new App\Models\UsOrderPackingList();
@endphp
@can('add', $packingListModel)
    @section('css')
        <style>
            .panel-body .select2-selection {
                border: 1px solid #ccc;
                border-radius: 2px;
            }
            input[type=number]::-webkit-inner-spin-button,
            input[type=number]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }
            .table > tbody > tr > td, .table > tbody > tr > th, .table > tfoot > tr > td, .table > tfoot > tr > th {
                padding: 3px;
                line-height: 1.42857143;
                vertical-align: top;
            }
            th {
                background-color: black !important;
                color: white !important;
                width: 100px;
                border-radius: 7px;
            }
            .row > [class*=col-] {
                margin-bottom: 0px;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">Create Packing List</p>
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-lg-1 "></div>
                <div class="col-lg-10 col-md-12">

                    <div class="panel panel-bordered">
                        <form id="packingListForm" action="{{url('admin/us-order-packing-lists')}}" method="POST"
                              enctype="multipart/form-data">
                            {{ csrf_field() }}
                            <div class="panel-body " id="main_body">
                                <legend class="" style="">Us Order Packing List</legend>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Packing List#:<span
                                                    class="color">*</span></label>


                                        <h4>PL-{{ sprintf('%04d', $list_id + 1) }}-{{ date('Y-m') }}</h4>

                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Tracking iD:<span
                                                    class="color">*</span></label>
                                        <div>
                                            @php
                                                $barcodeValue = sprintf('%04d', $list_id + 1) . '-' . date('Y-m');
                                                echo '<img src="data:image/png;base64,' . DNS1D::getBarcodePNG($barcodeValue, 'C128', 2, 50) . '" alt="barcode" />';
                                            @endphp
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Company Name:<span class="color">*</span></label>
                                            <select class="form-control select2 customer" required name="customer_id">
                                                <option readonly value="">Select One</option>
                                                @foreach($customers as $customer_id => $company_name)
                                                    <option value="{{$customer_id}}">{{$company_name}}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Us Order ID:<span
                                                        class="color">*</span></label>
                                            <select class="form-control select2 order" required name="order_id[]"
                                                    multiple>
                                                <option readonly value="">Select One</option>

                                            </select>
                                        </div>
                                    </div>

                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Date:<span class="color">*</span></label>
                                            <input id="today" type="date" class="form-control" readonly name="date">
                                        </div>
                                    </div>

                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Ship VIA:<span
                                                        class="color">*</span></label>
                                            <input type="text" class="form-control" name="ship_via">
                                        </div>
                                    </div>
                                    <input type="hidden" class="form-control" name="waybill_no">
                                </div>


                                <table class="table table-striped" id="myTable11">

                                    <tbody id="acc_table11">
                                    <tr class="count">
                                        <td>
                                            <input type="hidden" name="is_manual_carton[]" value="0">
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-danger delete-comb"><span
                                                            class="voyager-trash"></span></button>
                                            </div>

                                            <div class="col-md-9">
                                                <h3 class="text-center bg-success"
                                                    style="padding: 8px;border-radius: 7px;"><span class="combi">COMBINATION 1</span>
                                                    <span class="pull-right">No of Ctn</span></h3>
                                            </div>
                                            <div class="col-md-2 p_4">
                                                <input type="number" name="no_of_ctn[]" value="1" required=""
                                                       class="form-control no_of_ctn" placeholder="Enter Number of Ctn">
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="name">Weight Per Ctn:<span
                                                                class="color">*</span></label>
                                                    <input type="number" step="any" class="form-control" name="wt_per_ctn[]">
                                                </div>
                                            </div>
                                            <div class="col-md-3">
                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="name">BOX Size:<span
                                                                class="color">*</span></label>
                                                    <select class="form-control type size" name="box_type_id[]"
                                                            required>
                                                        <option value="">Please Select</option>
                                                        @foreach($box_size as $size)
                                                            <option value="{{ $size->id }}"
                                                                    data-size='{{ json_encode($size) }}'>{{ $size->name }}</option>
                                                        @endforeach
                                                        <option value="other">Other</option>
                                                    </select></div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="name">Dimension L:<span
                                                                class="color">*</span></label>
                                                    <input type="number" step="any" readonly required name="dimsL[]"
                                                           placeholder="L(cm)" class="form-control dims1">


                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label class="font-weight-bold" for="name">Dimension W:<span
                                                                class="color">*</span></label>

                                                    <input type="number" step="any" readonly required name="dimsW[]"
                                                           placeholder="W(cm)" class="form-control dims2">


                                                </div>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-group">
                                                    <label class="font-weight-bold" readonly="" for="name">Dimension
                                                        H:<span class="color">*</span></label>


                                                    <input type="number" step="any" name="dimsH[]" required
                                                           placeholder="H(cm)" class="form-control dims3">

                                                </div>
                                            </div>


                                            <table class="table table-striped bg-dark dtable" id="myTable">
                                                <thead>
                                                <tr>
                                                    <th style="width: 40px;text-align: center">#</th>
                                                    <th style="width: 800px;text-align: center">Commodity</th>
                                                    <th style="width: 80px;text-align: center">Qty</th>
                                                    <th style="width: 50px;text-align: center">Action</th>
                                                </tr>
                                                </thead>
                                                <tbody id="acc_table" class="acc1">

                                                @for($i = 1; $i <= 1; $i++)
                                                    <tr>
                                                        <input type="hidden" class="findparent" value="acc_table{{ $i }}">
                                                        <td>
                                                            <input type="number" readonly value="{{ $i }}" name=""
                                                                   placeholder="" class="form-control serial">
                                                        </td>
                                                        <td>
                                                            <div class="slt2">
                                                                <select class="form-control select2 commodity" name="commodity[]" placeholder="Please Select">
                                                                    <option value="">Please Select</option>
                                                                </select>
                                                            </div>
                                                        </td>
                                                        <td>
                                                            <input type="number" step="any" name="qty[]" placeholder=""
                                                                   class="form-control qty">
                                                        </td>
                                                        <td>
                                                            <button type="button" value="1"
                                                                    class="btn btn-success pull-right btn111">+
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endfor
                                                </tbody>

                                            </table>
                                        </td>
                                    </tr>
                                    </tbody>
                                </table>

                                <div class="col-md-12">
                                    <button type="button" id="btn2" value="1" class="btn btn-success pull-right">Add New
                                        Carton
                                    </button>
                                    <button type="button" id="addManualCarton" class="btn btn-info pull-right"
                                            style="margin-right: 8px;">
                                        Add Manual Carton
                                    </button>
                                </div>
                                <div class="col-md-12">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Any Special Requirment:</label>
                                        <textarea class="form-control" name="special_requirement" rows="6"></textarea>
                                    </div>
                                </div>


                                <div class="col-md-12">
                                    <button type="button" id="save" class="btn btn-primary generate save">{{ __('Generate') }}</button>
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
    @php
        $boxSizeOptionsHtml = '';
        foreach($box_size as $size) {
            $boxSizeOptionsHtml .= '<option value="' . $size->id . '" data-size=\'' . json_encode($size) . '\'>' . htmlspecialchars($size->name) . '</option>';
        }
    @endphp
    <script>
        (function() {
            'use strict';

            // Cache frequently used selectors
            const $packingListForm = $('#packingListForm');
            const $combinationsTableBody = $('#acc_table11');
            const $orderSelect = $('.order');

            // Prevent number input scrolling
            document.addEventListener("mousewheel", function(event) {
                if (document.activeElement.type === "number") {
                    document.activeElement.blur();
                }
            });

            // Initialize date field
            document.querySelector("#today").valueAsDate = new Date();

            // Save button handler
            $('#save').on('click', function() {
                updateInputNames();
                let hasError = false;
                const packingListForm = document.getElementById("packingListForm");

                // Validate quantities
                const quantityInputs = packingListForm.querySelectorAll(".qty");
                quantityInputs.forEach((quantityInput) => {
                    if (!quantityInput.value.trim()) {
                        hasError = true;
                        alert("Please fill all Qty fields");
                        return;
                    }
                });

                if (!hasError) {
                    const emptyManualCommodity = Array.from(
                        packingListForm.querySelectorAll('.manual-commodity')
                    ).some(input => !input.value.trim());

                    if (emptyManualCommodity) {
                        hasError = true;
                        alert('Please enter a commodity description for every manual carton item.');
                    }
                }

                // Add hidden inputs for commodity IDs
                if (!hasError) {
                    // Keep commodity ID arrays aligned with commodity/qty arrays.
                    // Manual commodities intentionally submit an empty SKU ID.
                    const existingHiddenInputs = packingListForm.querySelectorAll('.generated-commodity-id');
                    existingHiddenInputs.forEach(input => input.remove());

                    $combinationsTableBody.find('.count').each(function(combinationIndex) {
                        $(this).find('.commodity, .manual-commodity').each(function() {
                            const commodityField = this;
                            let commodityId = '';

                            if (commodityField.tagName === 'SELECT') {
                                const selectedOption = commodityField.options[commodityField.selectedIndex];
                                commodityId = selectedOption
                                    ? (selectedOption.getAttribute('data-id') || '')
                                    : '';
                                // Option values are SKU ids so same-named SKUs stay distinct.
                                // The packing list stores the commodity name, so post that name
                                // and keep the select value (the id) out of the form submit.
                                const commodityName = selectedOption
                                    ? (selectedOption.getAttribute('data-name') || selectedOption.value || '')
                                    : '';
                                const postedName = commodityField.getAttribute('name');
                                if (postedName) {
                                    const nameInput = document.createElement('input');
                                    nameInput.type = 'hidden';
                                    nameInput.className = 'generated-commodity-id';
                                    nameInput.name = postedName;
                                    nameInput.value = commodityName;
                                    packingListForm.appendChild(nameInput);
                                    commodityField.removeAttribute('name');
                                }
                            }

                            const hiddenInput = document.createElement("input");
                            hiddenInput.type = "hidden";
                            hiddenInput.className = 'generated-commodity-id';
                            hiddenInput.name = 'id_commodity' + (combinationIndex + 1) + '[]';
                            hiddenInput.value = commodityId;
                            packingListForm.appendChild(hiddenInput);
                        });
                    });

                    packingListForm.submit();
                }
            });


            // Add commodity row handler
            $(document).on('click', '.btn111', function() {
                const $closestTable = $(this).closest('table');
                const $commodityTable = $closestTable.find('#acc_table');
                const commodityRowCount = $commodityTable.find('tr').length + 1;
                const uniqueId = 'commoditySelect_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
                const $commodityTableBody = $closestTable.find('.acc1');
                const isManualCarton = $(this).closest('.count').hasClass('manual-carton');
                const commodityField = isManualCarton
                    ? `<input type="text" class="form-control manual-commodity"
                              name="commodity[]" required placeholder="Enter commodity description">`
                    : `<div class="slt2">
                           <select class="form-control select2 commodity" id="${uniqueId}"
                                   name="commodity[]" placeholder="Please Select">
                               <option value="">Please Select</option>
                           </select>
                       </div>`;

                const newCommodityRow = `
                    <tr>
                        <input type="hidden" class="findparent" value="acc_table1">
                        <td>
                            <input type="number" readonly value="${commodityRowCount}" name="" placeholder="" class="form-control serial">
                        </td>
                        <td>
                            ${commodityField}
                        </td>
                        <td>
                            <input type="number" step="any" name="qty[]" placeholder="" class="form-control qty">
                        </td>
                        <td>
                            <button type="button" value="1" class="btn btn-danger btnDelete">
                                <i class="voyager-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;

                $commodityTableBody.append(newCommodityRow);

                if (!isManualCarton) {
                    // Standard cartons continue to use order SKU selection.
                    $('#' + uniqueId).select2();
                    populateCommodityDropdownForSelect($('#' + uniqueId));
                }
            });
            // Add standard/manual carton using the same combination structure.
            function appendCarton(isManual) {
                const combinationNumber = $combinationsTableBody.find('.count').length + 1;
                const boxSizeOptions = `{!! $boxSizeOptionsHtml !!}`;
                const cartonClass = isManual ? 'count manual-carton' : 'count';
                const cartonLabel = isManual
                    ? `COMBINATION ${combinationNumber} <small>(Manual Carton)</small>`
                    : `COMBINATION ${combinationNumber}`;
                const initialCommodityField = isManual
                    ? `<input type="text" class="form-control manual-commodity"
                              name="commodity[]" required placeholder="Enter commodity description">`
                    : `<div class="slt2">
                           <select class="form-control select2 commodity" name="commodity[]" placeholder="Please Select">
                               <option value="">Please Select</option>
                           </select>
                       </div>`;

                const newCartonRow = `
                    <tr class="${cartonClass}">
                        <td>
                            <input type="hidden" name="is_manual_carton[]" value="${isManual ? 1 : 0}">
                            <div class="col-md-1">
                                <button type="button" class="btn btn-danger delete-comb">
                                    <span class="voyager-trash"></span>
                                </button>
                            </div>
                            <div class="col-md-9">
                                <h3 class="text-center bg-success" style="padding: 8px;border-radius: 7px;">
                                    <span class="combi">${cartonLabel}</span>
                                    <span class="pull-right">No of Ctn</span>
                                </h3>
                            </div>
                            <div class="col-md-2 p_4">
                                <input type="number" name="no_of_ctn[]" value="1" required="" class="form-control no_of_ctn" placeholder="Enter Number of Ctn">
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Weight Per Ctn:<span class="color">*</span></label>
                                    <input type="number" step="any" class="form-control" name="wt_per_ctn[]">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">BOX Size:<span class="color">*</span></label>
                                    <select class="form-control type size" name="box_type_id[]">
                                        <option value="">Please Select</option>
                                        ${boxSizeOptions}
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Dimension L:<span class="color">*</span></label>
                                    <input type="number" readonly step="any" required name="dimsL[]" placeholder="L(cm)" class="form-control dims1">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Dimension W:<span class="color">*</span></label>
                                    <input type="number" step="any" required name="dimsW[]" placeholder="W(cm)" class="form-control dims2" readonly>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label class="font-weight-bold" for="name">Dimension H:<span class="color">*</span></label>
                                    <input type="number" step="any" name="dimsH[]" required readonly placeholder="H(cm)" class="form-control dims3">
                                </div>
                            </div>
                            <table class="table table-striped bg-dark dtable" id="myTable">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;text-align: center">#</th>
                                        <th style="width: 800px;text-align: center">Commodity</th>
                                        <th style="width: 80px;text-align: center">Qty</th>
                                        <th style="width: 50px;text-align: center">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="acc_table" class="acc1">
                                    <tr>
                                        <input type="hidden" class="findparent" id="combination${combinationNumber}" value="acc_table1">
                                        <td>
                                            <input type="number" readonly value="1" name="" placeholder="" class="form-control serial">
                                        </td>
                                        <td>
                                            ${initialCommodityField}
                                        </td>
                                        <td>
                                            <input type="number" step="any" name="qty[]" placeholder="" class="form-control qty">
                                        </td>
                                        <td>
                                            <button type="button" value="1" class="btn btn-success pull-right btn111">+</button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </td>
                    </tr>
                `;

                $combinationsTableBody.append(newCartonRow);
                $('select').select2();
                if (!isManual) {
                    const $newCommoditySelect = $('#combination' + combinationNumber).closest('tr').find('.commodity');
                    populateCommodityDropdown($newCommoditySelect);
                }
            }

            $("#btn2").click(function() {
                appendCarton(false);
            });

            $("#addManualCarton").click(function() {
                appendCarton(true);
            });

            // Update serial numbers
            function updateSerialNumbers() {
                let serialIndex = 0;
                $('tr').each(function() {
                    $(this).find(".serial").val(serialIndex);
                    serialIndex++;
                });
            }

            // Customer change handler
            $('.customer').on('change', async function() {
                const customerId = $(this).val();
                if (!customerId) return;

                try {
                    const orders = await $.get(`/admin/get-customer-orders/${customerId}`);
                    const $orderSelect = $('.order');
                    $orderSelect.empty().append('<option value="">Select One</option>');

                    $.each(orders, function(orderIndex, orderData) {
                        const skuList = orderData.sku_name_all || [];
                        const skuJson = JSON.stringify(skuList);
                        const jobName = orderData.job_name || '';
                        const orderRef = orderData.order_ref || '';
                        const orderId = orderData.id;

                        $orderSelect.append(
                            `<option data-ship='${orderData.shipping_id}' data-sku='${skuJson}' value='${orderId}'>${orderRef} || ${jobName}</option>`
                        );
                    });
                } catch (error) {
                    console.error('Error loading orders:', error);
                    alert('Error loading orders. Please try again.');
                }
            });


            // Order change handler
            $orderSelect.on('change', function() {
                const $commodityDropdown = $('.commodity');
                populateCommodityDropdown($commodityDropdown);
            });

            // Populate commodity dropdown for a specific select element
            function populateCommodityDropdownForSelect($commoditySelect) {
                const orderSelectElement = document.querySelector(".order");
                if (!orderSelectElement || !$commoditySelect.length) return;

                const shippingIds = [];
                Array.from(orderSelectElement.options).forEach((option) => {
                    if (option.selected && option.value) {
                        const shippingId = option.getAttribute("data-ship");
                        if (shippingId) shippingIds.push(shippingId);
                    }
                });

                const uniqueShippingIds = [...new Set(shippingIds.filter(shippingId => shippingId !== null))];

                if (uniqueShippingIds.length > 1) {
                    $orderSelect.val("").trigger('change');
                    alert('Both orders have different addresses');
                    return;
                }

                // Clear and populate commodity options
                $commoditySelect.empty().append('<option value="">Please Select</option>');

                $('.order > option:selected').each(function() {
                    const skuList = $(this).data('sku');
                    if (skuList && Array.isArray(skuList)) {
                        $.each(skuList, function(skuIndex, skuItem) {
                            const skuQuantity = skuItem.qty || '';
                            const skuId = skuItem.id || '';
                            const skuName = skuItem.name || '';
                            // Value is the SKU id. Names are not unique (two line items can share a name).
                            $commoditySelect.append($('<option>', {
                                value: skuId,
                                text: (skuId ? skuId + ' - ' : '') + skuName,
                                'data-qty': skuQuantity,
                                'data-id': skuId,
                                'data-name': skuName
                            }));
                        });
                    }
                });

                // Trigger select2 update
                $commoditySelect.trigger('change.select2');
            }

            // Populate commodity dropdown for all selects
            function populateCommodityDropdown($commodityDropdown) {
                if ($commodityDropdown && $commodityDropdown.length) {
                    // If jQuery object with multiple elements, process each
                    if ($commodityDropdown.length > 1) {
                        $commodityDropdown.each(function() {
                            populateCommodityDropdownForSelect($(this));
                        });
                    } else {
                        populateCommodityDropdownForSelect($commodityDropdown);
                    }
                } else {
                    // If no specific element, populate all commodity selects
                    $('.commodity').each(function() {
                        populateCommodityDropdownForSelect($(this));
                    });
                }
            }

            function selectedCommodityIdentity($select) {
                const field = $select[0];
                if (!field || field.tagName !== 'SELECT') {
                    return $select.val() || '';
                }
                const option = field.options[field.selectedIndex];
                if (!option || !option.value) {
                    return '';
                }
                return option.getAttribute('data-id') || option.value;
            }

            // Commodity change handler with duplicate check
            $(document).on('change', '.commodity', function() {
                const $currentSelect = $(this);
                const selectedIdentity = selectedCommodityIdentity($currentSelect);
                const $currentRow = $currentSelect.closest('tr');
                const $cartonTable = $currentRow.closest('tbody.acc1');

                // Same carton may hold different SKUs that share a name.
                // Block only when the SKU id is already on another row.
                if (selectedIdentity && selectedIdentity !== '') {
                    let duplicateFound = false;
                    $cartonTable.find('.commodity').each(function() {
                        const $otherSelect = $(this);
                        // Skip the current select element itself
                        if ($otherSelect[0] !== $currentSelect[0]) {
                            const otherIdentity = selectedCommodityIdentity($otherSelect);
                            if (otherIdentity && otherIdentity !== '' && otherIdentity === selectedIdentity) {
                                duplicateFound = true;
                                return false; // break the loop
                            }
                        }
                    });

                    if (duplicateFound) {
                        alert('This commodity is already selected in this carton. Please select a different commodity.');
                        $currentSelect.val('').trigger('change.select2');
                        return;
                    }
                }

                // Reinitialize select2 if needed
                if ($currentSelect.hasClass('select2-hidden-accessible')) {
                    $currentSelect.trigger('change.select2');
                } else {
                    $('select').select2();
                }
            });


            // Delete row handler
            $(document).on('click', '.btnDelete', function() {
                $(this).closest('tr').remove();
            });

            // Delete combination handler
            $(document).on("click", ".delete-comb", function() {
                $(this).closest("tr").remove();
            });

            // Update input names based on combination number
            function updateInputNames() {
                let combinationIndex = 0;
                $combinationsTableBody.find('.count').each(function() {
                    combinationIndex++;
                    const $combinationRow = $(this).closest('tr');
                    $combinationRow.find('.commodity, .manual-commodity')
                        .attr('name', 'commodity' + combinationIndex + '[]');
                    $combinationRow.find('.qty').attr('name', 'qty' + combinationIndex + '[]');
                });
            }

            // Update input names on keyup
            $(document).on('keyup', updateInputNames);

            // Box size change handler
            $(document).on('change', '.size', function() {
                const selectedBoxSizeValue = $(this).val();
                const $combinationRow = $(this).closest('tr');
                const $dimensionLength = $combinationRow.find('.dims1');
                const $dimensionWidth = $combinationRow.find('.dims2');
                const $dimensionHeight = $combinationRow.find('.dims3');

                if (selectedBoxSizeValue === 'other') {
                    $dimensionLength.val('').attr('readonly', false);
                    $dimensionWidth.val('').attr('readonly', false);
                    $dimensionHeight.val('').attr('readonly', false);
                } else if (selectedBoxSizeValue) {
                    const $selectedOption = $(this).find(':selected');
                    let boxSizeData = $selectedOption.data('size');

                    // Handle JSON string if needed
                    if (typeof boxSizeData === 'string') {
                        try {
                            boxSizeData = JSON.parse(boxSizeData);
                        } catch (parseError) {
                            console.error('Error parsing box size:', parseError);
                            return;
                        }
                    }

                    if (boxSizeData) {
                        $dimensionLength.val(boxSizeData.length || '').attr('readonly', true);
                        $dimensionWidth.val(boxSizeData.width || '').attr('readonly', true);
                        $dimensionHeight.val(boxSizeData.height || '').attr('readonly', true);
                    }
                }
            });
        })();
    </script>
@stop
