<script>
    function isEdit() {
        const url = window.location.href
        return url.includes('edit')
    }

    const hasDieRoleInput = document.getElementById("hasDieRole")
    const hasDieRole = hasDieRoleInput ? hasDieRoleInput.value === "1" : false
    const cads = hasDieRole ? JSON.parse($("#cads").val()) : {}
    let manualDesigns = $("#manualDesigns")
    manualDesigns = hasDieRole && manualDesigns?.val() !== undefined ? JSON.parse(manualDesigns.val()) : {}
    console.log("manualDesigns", manualDesigns)
    const delete_array = [];

    $(document).on('click', '.holographic-extra_finishes', function() {
        if ($(this).prop('checked')) {
            $(this).closest('div.row').find('.holographic-options').css('display', 'block');
        } else {
            $(this).closest('div.row').find('.holographic-options input[type="checkbox"]').prop('checked',
                false);
            $(this).closest('div.row').find('.holographic-options').css('display', 'none');
        }
    });

    $(document).on('click', '.addline', function() {
        if ($('#quoteChangeRequestMode').val() === '1') {
            toastr.error('New project cannot be added on a Quote Change Request.');
            return;
        }
        var x = $('#myTable tbody .count').length;
        const firstTR = $('tr.count')[0];
        var action = $(firstTR).find(".gotomain").data('action');

        console.log("action", action, firstTR)
        if (action !== undefined) {
            var text = $('#adddata').html();
            $('#acc_table').append('<tr  class="count countcheck' + x +
                '"><td><div class="MuiBox-root css-1opm0co" style="margin: 40px 0px; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);"> <div class="MuiBox-root css-70qvj9" style="height: 50px;"><h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root projectname" ></h5></div> <div class="inner_section delete" style="padding-right: 50px;"><img src="/img/delete.svg" alt="add"></div> </div>' +
                text + '</td></tr>');
            refresh();
            refreshLinkedQuoteWidgets();
            var classcheck = ".countcheck" + x;
            var section = ".section10" + action;
            $(classcheck).find(section).click();
        } else {
            toastr.error("Please Select Category First")
        }
    });

    $(document).on('change', 'select.board_id', function(e) {
        const materialId = $(this).val();
        console.log("materialId", materialId)
        //check if ids contain 55, 65  68  154  258
        const foldingSilver = [41,46,47,96,104,114,116,126,127,128,129,130,131,213,225,242];
        const foldingHolographic = [40,42,43,64,86,93,94,105,115,117,132,133,134,135,136,137,217,224,231,275];
        const mylarMaterials = [55,65,68,154,258];
        const finalMergerMaterialArr = [...foldingSilver, ...foldingHolographic, ...mylarMaterials]; 
        if(!finalMergerMaterialArr.includes(parseInt(materialId))){
            return;
        }
        const TR = e.target.closest("tr.count")
        console.log("TRxxxxx", TR)
        const whiteFinish = TR.querySelector(".finish-1, .finish-21, .finish-54, .finish-106, .finish-138");
        console.log("whiteFinish", whiteFinish)

        if(whiteFinish && !whiteFinish.checked){
            whiteFinish.checked = true;

        }
    });
    $(document).on('click', '.delete', function() {
        if ($('#quoteChangeRequestMode').val() === '1') {
            toastr.error('Project cannot be removed on a Quote Change Request.');
            return;
        }
        $(this).closest(".count").remove();
        refreshLinkedQuoteWidgets();
        if (isEdit()) {
            var del_id = $(this).attr('data-action')
            delete_array.push(del_id);
            $(".delete_names").closest("input").val(delete_array)
        }
        refresh();

    });

    $(document).ready(function() {
        // const TR = $(this).closest("tr.count");
        // const type = TR.find(".type_main").val();
        // const selectedOption = $('.shipping_service_select').find(":selected");
        // let time = selectedOption.attr('data-browse');
        // if(selectedOption.value == 9 && type == 4){
        //     time = selectedOption.attr('data-time2');
        // }
        // $('.shipping_service_select').closest('div.row').find('.turnaroundtime').val(time);


    });
    $(document).on('change', '.customer_id', function() {
        var selection = $(this).find('option:selected');
        var customer_ship_to = selection.data('customer_ship_to');
        var div = $('.shipment_id');
        var modal_body = $('#modal_body');
        var modal_header = $('#modal_header');
        div.empty();
        modal_body.empty();
        modal_header.empty();
        div.append('<option value="">Select One</option>');
        $.each(customer_ship_to, function(index, value) {
            div.append('<option  value=' + value.id + '>' + value.company_name + ' (' + value.address +
                ' ,' + value.street + ' ,' + value.city + ' ,' + value.state + ' ,' + value
                .zipcode + '</option>');
        });

    });
    $(document).on('click', '.usorderimg', function() {
        // alert("wait")
        const id = $(this).data("id")
        const type = $(this).data("type")
        const action = $(this).data("action");
        const TR = $(this).closest("tr.count")
        TR.find('.processing_data_section').empty();
        TR.find('.main').hide();
        TR.find('.main2').empty();
        TR.find('.main2').append($(`#all_subcategory${id}`).html());
        TR.find('.type_main').val(type);
        TR.find(".gotomain").attr('data-action', action);
        hideServiceOptionsInFoldingCarton(parseInt(type))

    });

    $(document).on('click', '.section34', function() {
        const TR = $(this).closest("tr.count")
        const img = $(this).closest("div").find(".mainimg").val();
        const id = $(this).closest("div").find(".mainid").val();
        const type = parseInt(TR.find(".type_main").val());
        const dieline_id = $(this).closest("div").find(".dieline_id").val();

        const name = $(this).closest("div").find(".mainname").val();
        const dimension_name = JSON.parse($(this).closest("div").find(".dimension_name").val());
        const text = $('#dimension').html();
        TR.find(".mainboxtype").css("display", "none");
        TR.find(".mainbox").empty();
        TR.find(".mainbox").append(text);
        TR.find(".imagesection").attr("src", img);
        TR.find(".imagetextsection").text(name);
        TR.find(".imagesectionid").val(id);

        refreshFinishesAndMaterial(TR[0])
        let noCadRequired = [2, 3].includes(type)
        if (!noCadRequired) {
            if (type === 1) {
                noCadRequired = !(dieline_id === null || dieline_id === "" || dieline_id === undefined)
            }
        }
        if (noCadRequired) {
            TR.find(".cad_no_id").prop("required", false);
        }


        const dimensionDisable = noCadRequired ? "required" : "disabled"
        let shoCadNo = false
        if (type <= 4 && hasDieRole) {
            shoCadNo = !(type === 3 && parseInt(id) === 161);
        }
        console.log("hasDieRole", hasDieRole)
        dimension_name.forEach((dimension) => {
            if (type <= 4 && hasDieRole) {
                TR.find('.dimension_append').append(
                    '<div style="display:flex;flex-direction: row; justify-content: center;align-items: center"><label style="padding: 10px;font-weight: 800;font-size: 15px;">' +
                    dimension +
                    ` </label> <input type="number" ${dimensionDisable} step="any" min="0" name="dimensionall[][]" class="form-control dimensionall" ></div>`
                    );
            } else {
                TR.find('.dimension_append').append(
                    '<label style="padding: 10px 5px 0;font-weight: 800;font-size: 15px;margin-top: -4px;">' +
                    dimension +
                    ' </label> <input type="number" step="any" min="0" required name="dimensionall[][]" class="form-control dimensionall" >'
                    );
            }
        })
        console.log("shoCadNo", shoCadNo)
        if (hasDieRole) {
            if (shoCadNo) {
                console.log("all ok")
                getCadNos(TR)
                getManualDesigns(TR)
            } else {
                const cadDiv = TR.find(".cadDiv")
                if (cadDiv) {
                    cadDiv.addClass("hide")
                }
            }
        }
        updatePreviousOrdersSelectBox(TR)
        updateReprintOrderSelectBox(TR)
    });

    function updateReprintOrderSelectBox(TR) {
        // This function ONLY affects the reprint order select box
        // It does NOT touch finishes, materials, or any other form elements
        const customer_id = $(".customer_id").val();
        const tagsValue = $("#tags").val();
        let reprintOrderSelect = TR.find(".reprint_order_id");
        let reprintOrderWrapper = TR.find(".reprint_order_wrapper");

        // Show/hide and make required based on tags value
        let reprintOrderAsterisk = TR.find(".reprint_order_asterisk");

        if (tagsValue == "1") {
            reprintOrderWrapper.show();
            reprintOrderSelect.prop('required', true);
            // Show red asterisk when required
            reprintOrderAsterisk.show();

            // Only destroy and recreate select2 on the reprint order select box
            if (reprintOrderSelect.hasClass('select2-hidden-accessible')) {
                reprintOrderSelect.select2('destroy');
            }
            // Only empty the reprint order select box, not any other elements
            reprintOrderSelect.empty();
            reprintOrderSelect.append('<option value="">Please select</option>');
            console.log("customer_id", customer_id)

            // Fetch reprint orders - this only populates the reprint order select
            if (customer_id) {
                // Get saved value if exists
                const savedReprintOrderId = TR.find('.saved_reprint_order_id').val();

                fetch(`${baseURL}/admin/get_reprint_orders/${customer_id}`)
                    .then(response => response.json())
                    .then(data => {
                        if (Array.isArray(data)) {
                            data.forEach(row => {
                                reprintOrderSelect.append(
                                    `<option value="${row.id}">${row.order_ref}</option>`
                                );
                            });
                        }
                        // Only initialize select2 on reprint order select
                        reprintOrderSelect.select2();

                        // Set saved value if exists
                        if (savedReprintOrderId && reprintOrderSelect.find('option[value="' + savedReprintOrderId + '"]').length) {
                            reprintOrderSelect.val(savedReprintOrderId).trigger('change');
                            if (reprintOrderSelect.hasClass('select2-hidden-accessible')) {
                                reprintOrderSelect.trigger('change.select2');
                            }
                        }
                    })
                    .catch(error => {
                        console.error('Error fetching reprint orders:', error);
                    });
            }
        } else {
            // Only hide and clear the reprint order select box
            reprintOrderWrapper.hide();
            reprintOrderSelect.prop('required', false);
            reprintOrderSelect.val('');
             // Hide red asterisk when not required
            reprintOrderAsterisk.hide();
        }
        // Note: This function does NOT call refreshFinishesAndMaterial or affect finishes in any way
    }

    // Handle tags change event
    $(document).on('change', '#tags', function() {
        const tagsValue = $(this).val();
        $(".fulltable").find(".count").each(function() {
            const TR = $(this);
            updateReprintOrderSelectBox(TR);
        });



        const reprintInfoWrapper = $('.reprint-info-wrapper');
        const reprintReason = $('#reprint_reason');
        const reprintFaults = $('.reprint-fault-checkbox');

        if (tagsValue == "1") {
            reprintInfoWrapper.show();
            reprintReason.prop('required', true);
            // reprintFaults.prop('required', true);
        } else {
            reprintInfoWrapper.hide();
            reprintReason.prop('required', false);
            // reprintFaults.prop('required', false);
            reprintReason.val('');
            reprintFaults.prop('checked', false);
            $('#faults-error').hide();
        }
    });


    // Initialize on page load
    $(document).ready(function() {
        const tagsValue = $('#tags').val();
        if (tagsValue == "1") {
            $('.reprint-info-wrapper').show();
            $('#reprint_reason').prop('required', true);
            // $('.reprint-fault-checkbox').prop('required', true);
        }
    });

    function updatePreviousOrdersSelectBox(TR) {
        const customer_id = $(".customer_id").val();
        const id = TR.find(".imagesectionid").val();
        let previousOrderSelect = TR.find(".previous_order");
        if (previousOrderSelect.length) {
            // Destroy select2 if initialized
            if (previousOrderSelect.hasClass('select2-hidden-accessible')) {
                previousOrderSelect.select2('destroy');
            }
            previousOrderSelect.empty();
            previousOrderSelect.append('<option value="">Please select</option>');
            fetch(`${baseURL}/admin/get_order_by_product/${id}/${customer_id}`)
                .then(response => response.json())
                .then(data => {
                    if (Array.isArray(data)) {
                        data.forEach(row => {
                            previousOrderSelect.append(
                                `<option data-detail="${row.query_detail_id}" >${row.order_ref}</option>`
                                );
                        });
                    }
                    previousOrderSelect.select2();
                })
                .catch(error => {
                    // Optionally handle error
                });
        } else {
            console.log("previousOrderSelect not found");
        }
    }

    function handleNoOFSkuChange(TR) {
        TR.find('.countsku').remove();
        let number = parseInt(TR.find(".no_of_sku").val());
        // number = !Number.isInteger(number) ? 0 :
        number = number <= 0 || !Number.isInteger(number) ? 1 : (number > 350 ? 350 : number);
        console.log("number", number)
        // $(this).val(number);
        const skuText = $('#sku').html();
        let x = 1;
        while (x < number) {
            TR.find('.appendsku').append(`<tr class="countsku"><td>${skuText}</td></tr>`);
            x = x + 1;
        }
        updateSKUNames(TR);
        [1, 2, 3].forEach((number) => {
            updateTotalSkuQty(TR[0], number)
        })
    }

    $(document).on('keyup', '.no_of_sku', function() {
        const TR = $(this).closest('tr.count')
        handleNoOFSkuChange(TR)
    });

    $(document).on('keyup', '.project_name', function() {
        if ($(this).val().trim().length) {
            const TR = $(this).closest('tr.count')
            updateSKUNames(TR)
        }
    });
    $(document).on('keyup', '.sku_name', function() {
        let value = $(this).val()
        if (isOnlySpaces(value)) {
            value = value.trim()
        }
        $(this).val(value)
    });
    $(document).on('keyup', '#query_project_name', function() {
        let value = $(this).val()
        if (isOnlySpaces(value)) {
            value = value.trim()
        }
        $(this).val(value)
        if (value.length) {
            $('tr.count').each(function(index, element) {
                updateSKUNames($(element))
            });
        }
    });
    $(document).on('click', '.gotomain', function() {
        if ($('#quoteChangeRequestMode').val() === '1') {
            return;
        }
        if ($('tr.count').length === 1) {
            const TR = $(this).closest("tr");
            TR.find('.main').show();
            TR.find('.main2').empty();
            TR.find('.main3').empty();
        }
    });
    $(document).on('keyup change', '.tiers', function(e) {
        const TR = e.target.closest("tr.count")
        const number = $(this).data("number");
        console.log("e.target", e.target)
        console.log("number", number)
        let value = $(this).val()
        if (value === "0") {
            $(this).val("");
            toastr.info("Quantity Should be Greater Than 0")
        }
        updateTotalSkuQty(TR, number)
    });

    $(document).on('change', '.shipping_service_select', function() {
        const TR = $(this).closest("tr.count");

        const type = TR.find(".type_main").val();
        console.log("type", type);

        const selectedOption = TR.find('.shipping_service_select option:selected');
        let time = selectedOption.data('browse'); // better way
        console.log('shipment change',selectedOption);

        if(selectedOption.val() == 9 && type == 4){
            time = selectedOption.attr('data-time2');
        }
        TR.find('.turnaroundtime').val(time);
    });
    $(document).on("dblclick", ".tiers", function(event) {
        const TR = this.closest("tr.count");
        const number = $(this).data("number");
        const appendSKU = this.closest(".appendsku")
        const currentTR = this.closest("tr")
        const allTRs = appendSKU.querySelectorAll("tr")
        let previousTr = null;
        allTRs.forEach((tr) => {
            if (tr === currentTR && previousTr) {
                console.log(tr)
                console.log(previousTr)
                tr.querySelector(`.sku_qty${number}`).value = previousTr.querySelector(
                    `.sku_qty${number}`).value
            }
            previousTr = tr
        })
        updateTotalSkuQty(TR, number);
    });


    $(document).on("click", ".tier-label", function(e) {
        handleSingleClickTierHeading(e.target)
    })
    $(document).on("dblclick", ".tier-label", function(e) {
        handleSingleClickTierHeading(e.target)
        const tr = e.target.closest("tr.count")
        const firstTotalInput = tr.querySelector(".total_sku1")
        handleSingleClickOnTotal(firstTotalInput)

    })
    $(document).on("change", ".cad_no_id", function(e) {
        const TR = e.target.closest("tr.count")
        handleCadChange(TR)
    })

    function handleCadChange(TR, handleDesign = true) {
        console.log("handleCadChange fn running")
        const dimensionsAll = TR.querySelectorAll(".dimensionall")
        const selectedOption = $(TR).find(".cad_no_id").find('option:selected');
        const design_id_Select = TR.querySelector(".design_id")
        const val = selectedOption.val()
        if (val !== "") {
            console.log("selectedOption", selectedOption, selectedOption[0])
            if (design_id_Select && handleDesign) {
                let designData = JSON.parse(selectedOption.attr('data-design'));
                console.log("designData", designData)
                let options = '<option value="" >Please Select</option>'
                designData.forEach((design) => {
                    options +=
                        `<option data-cad="${design.cad_id}" value="${design.id}" >${design.name}</option>`
                })
                design_id_Select.innerHTML = options
            }

            let dimensions = selectedOption.data("dimension")
            console.log("pos", dimensions)
            dimensions = dimensions?.toString().includes(",") ? dimensions.split(',') : [dimensions]
            console.log("dimensions", dimensions)
            dimensionsAll.forEach(function(input, index) {
                input.removeAttribute("required")
                input.disabled = true
                input.value = dimensions[index]
            })
        } else {
            dimensionsAll.forEach(function(input, index) {
                input.removeAttribute("disabled")
                input.required = true
                input.value = ""
            })
        }
    }

    $(document).on("change", ".design_id", function(e) {
        const TR = e.target.closest("tr.count")
        handleDesignSelect(TR)
    })

    $(document).on("change", ".previous_order", function(e) {
        const TR = e.target.closest("tr.count")
        handlePreviousOrderChange(TR)
    })

    function handlePreviousOrderChange(TR, action = 'change') {
        const selectedOption = $(TR).find(".previous_order").find('option:selected');
        const val = selectedOption?.val()
        if (val && val !== "") {
            const detail = selectedOption.data("detail")
            $.get(`/admin/get_finish_detail/${detail}`).then((response) => {
                if (response.status === "success") {
                    const data = response.data
                    // Material
                    const materialDropdown = TR.querySelector(".materialDropdown")
                    $(materialDropdown).select2('destroy')
                    const materialOptions = materialDropdown.querySelectorAll("option")
                    materialOptions.forEach((option) => {
                        option.selected = option.value == data.material_id
                    })
                    materialDropdown.disabled = true
                    $(materialDropdown).select2()
                    const hiddenInput = document.createElement("input")
                    hiddenInput.type = "hidden"
                    hiddenInput.className = "hiddenMaterial"
                    hiddenInput.name = "board_id[]"
                    hiddenInput.value = data.material_id
                    materialDropdown.parentElement.appendChild(hiddenInput)

                    // Finishes
                    const finishes = data.finishes
                    const finishesCheckBoxes = TR.querySelectorAll("input[type='checkbox']")
                    finishesCheckBoxes.forEach((input) => {
                        const isInput = input.classList.contains("inputshow")
                        let finishName = input.value;
                        console.log("finishName", finishName)

                        if (isInput) {
                            const parts = finishName.split("|")
                            finishName = parts[0].trim()
                            // const inputValue = parts[1].trim()
                        }
                        let finishFound = finishes.filter(item => item.name === finishName)


                        console.log(finishFound, 'finishfound')

                        if (finishFound.length) {
                            console.log(finishes, finishName, input, 'input field', isInput)

                            if (isInput) {
                                finishFound = finishFound[0]
                                const inputField = input.closest(".parentdiv").querySelector(
                                    ".input_new")
                                if (inputField) {
                                    inputField.readOnly = true
                                    inputField.value = finishFound.value
                                    input.value = `${finishName} | ${finishFound.value}`

                                    inputField.required = true;
                                    inputField.classList.remove("hide");
                                    inputField.classList.add("show");
                                }
                            }
                            input.checked = true
                        } else {
                            console.log(finishes, finishName, input, 'input field2')

                            input.checked = false
                            if (isInput) {
                                const inputField = input.closest(".parentdiv").querySelector(
                                    ".input_new")
                                if (inputField) {
                                    inputField.readOnly = false
                                    inputField.value = ""
                                    input.value = `${finishName} | `

                                    inputField.required = false;
                                    inputField.classList.add("hide");
                                    inputField.classList.remove("show");
                                }
                            }
                        }
                    })



                    // Micrones
                    const micron_dropdown = TR.querySelector(".micron_dropdown")
                    if (micron_dropdown) {
                        micron_dropdown.value = data.detail.thickness_micro
                        micron_dropdown.disabled = true
                        const mil = TR.querySelector(".mil")
                        mil.value = data.detail.thickness_mil

                        const hiddenInput = document.createElement("input")
                        hiddenInput.type = "hidden"
                        hiddenInput.className = "micro"
                        hiddenInput.value = data.detail.thickness_micro
                        micron_dropdown.parentElement.appendChild(hiddenInput)
                    }



                    //Label Types
                    const labelTypes = TR.querySelectorAll(".labelmaintype")
                    labelTypes.forEach((labelType) => {
                        const tick = labelType.closest(".main_cat").querySelector(".showtick")
                        if (labelType.getAttribute("data-id") == data.detail.label_type) {
                            // tick.classList.style.display = ""
                            tick.classList.remove("hidden")
                        } else {
                            // tick.classList.style.display = "none"
                            tick.classList.add("hidden")
                        }
                    })
                    const label_type_input = TR.querySelector(".label_type")
                    if (label_type_input) {
                        label_type_input.value = data.detail.label_type
                    }

                    //Label Direction
                    const labelDirections = TR.querySelectorAll(".labeldirectionimg")
                    labelDirections.forEach((labelDirection) => {
                        const tick = labelDirection.closest(".main_cat").querySelector(".showticklabel")
                        if (labelDirection.getAttribute("data-name") == data.detail.direction) {
                            tick.classList.remove("hidden")
                            console.log("tick", tick, labelDirection)
                            // tick.classList.style.display = ""
                        } else {
                            // tick.classList.style.display = "none"
                            tick.classList.add("hidden")
                        }
                    })
                    const direction = TR.querySelector(".direction")
                    if (direction) {
                        direction.value = data.detail.direction
                    }

                    // Core Dia
                    const coreDia = TR.querySelector(".core_dia")
                    if (coreDia) {
                        coreDia.value = data.detail.core_dia
                        coreDia.disabled = true
                        const hiddenInput = document.createElement("input")
                        hiddenInput.type = "hidden"
                        hiddenInput.className = "core_dia"
                        hiddenInput.value = coreDia.value
                        coreDia.parentElement.appendChild(hiddenInput)
                    }


                    // no_of_label_per_roll
                    const no_of_label_per_roll = TR.querySelector(".no_of_label_per_roll")
                    if (no_of_label_per_roll) {
                        no_of_label_per_roll.value = data.detail.no_of_label_per_roll
                        no_of_label_per_roll.readOnly = true
                    }

                    // maximum_roll_dia
                    const maximum_roll_dia = TR.querySelector(".maximum_roll_dia")
                    if (maximum_roll_dia) {
                        maximum_roll_dia.value = data.detail.maximum_roll_dia
                        maximum_roll_dia.readOnly = true
                    }
                    //
                    // if (window.location.href === "https://erp.print247.us/admin/us-customer-order-latests/10574/edit") {
                    //     console.log("its return1")
                    //     return
                    // }

                    const addOnsAttr = TR.querySelector("div.row.parentdivmain.AddOns")
                    $(".previous-order-finish").remove();


                    $(addOnsAttr).append(`
  <div class="checkbox parentdiv previous-order-finish">
    <a href="/admin/portal-complete-orders/pdf/${val}?ref=1" target="_blank" style="text-decoration: none;">
      <label>
        <input class="extra_finishes all_finishing child"  name="okok" value="" type="checkbox" checked>
        Color Same as Previous: ${val}
      </label>
    </a>
  </div>
`)


                } else {
                    undoMaterialAndFinishesDisabled(TR)
                }
            })
        } else {
            if (action === 'change') {
                refreshFinishesAndMaterial(TR)
            }
        }
    }


    function handleDesignSelect(TR, action = 'change') {
        const selectedOption = $(TR).find(".design_id").find('option:selected');
        const val = selectedOption?.val()
        const previousOrder = $(TR).find(".previous_order").val()
        console.log("previousOrder", previousOrder)
        if (previousOrder && previousOrder !== "") {
            return
        }
        console.log("design val", val)
        if (val && val !== "") {
            $(TR).find(".cad_no_id").val(selectedOption.attr('data-cad'))
            $.get(`/admin/pdfs/design-details/${val}`).then((response) => {
                if (response.status === "success") {
                    const data = response.data
                    // Material
                    const materialDropdown = TR.querySelector(".materialDropdown")
                    $(materialDropdown).select2('destroy')
                    const materialOptions = materialDropdown.querySelectorAll("option")
                    materialOptions.forEach((option) => {
                        option.selected = option.value == data.material_id
                    })
                    materialDropdown.disabled = true
                    $(materialDropdown).select2()
                    const hiddenInput = document.createElement("input")
                    hiddenInput.type = "hidden"
                    hiddenInput.className = "hiddenMaterial"
                    hiddenInput.name = "board_id[]"
                    hiddenInput.value = data.material_id
                    materialDropdown.parentElement.appendChild(hiddenInput)

                    // Finishes
                    const finishes = data.finishes
                    const finishesCheckBoxes = TR.querySelectorAll("input[type='checkbox']")
                    finishesCheckBoxes.forEach((input) => {
                        const isInput = input.classList.contains("inputshow")
                        let finishName = input.value;
                        if (isInput) {
                            const parts = finishName.split("|")
                            finishName = parts[0].trim()
                            // const inputValue = parts[1].trim()
                        }
                        let finishFound = finishes.filter(item => item.name === finishName)

                        if (finishFound.length) {
                            if (isInput) {
                                finishFound = finishFound[0]
                                const inputField = input.closest(".parentdiv").querySelector(
                                    ".input_new")
                                if (inputField) {
                                    inputField.readOnly = true
                                    inputField.value = finishFound.value
                                    input.value = `${finishName} | ${finishFound.value}`

                                    inputField.required = true;
                                    inputField.classList.remove("hide");
                                    inputField.classList.add("show");
                                }
                            }
                            input.checked = true
                        } else {
                            input.checked = false
                            if (isInput) {
                                const inputField = input.closest(".parentdiv").querySelector(
                                    ".input_new")
                                if (inputField) {
                                    inputField.readOnly = false
                                    inputField.value = ""
                                    input.value = `${finishName} | `

                                    inputField.required = false;
                                    inputField.classList.add("hide");
                                    inputField.classList.remove("show");
                                }
                            }
                        }
                    })

                    // Micrones
                    const micron_dropdown = TR.querySelector(".micron_dropdown")
                    if (micron_dropdown) {
                        micron_dropdown.value = data.design.thickness_micron
                        micron_dropdown.disabled = true
                        const mil = TR.querySelector(".mil")
                        mil.value = data.design.thickness_mill

                        const hiddenInput = document.createElement("input")
                        hiddenInput.type = "hidden"
                        hiddenInput.className = "micro"
                        hiddenInput.value = data.design.thickness_micron
                        micron_dropdown.parentElement.appendChild(hiddenInput)
                    }

                    if (action === "change") {
                        //No of Sku
                        const noOFSkuInput = TR.querySelector(".no_of_sku")
                        noOFSkuInput.value = data.design.no_of_sku
                        noOFSkuInput.readOnly = true
                        handleNoOFSkuChange($(TR))
                    }

                    //Label Types
                    const labelTypes = TR.querySelectorAll(".labelmaintype")
                    labelTypes.forEach((labelType) => {
                        const tick = labelType.closest(".main_cat").querySelector(".showtick")
                        console.log("data.design.label_type", data.design.label_type)
                        if (labelType.getAttribute("data-id") == data.design.label_type) {
                            // tick.classList.style.display = ""
                            tick.classList.remove("hidden")
                        } else {
                            // tick.classList.style.display = "none"
                            tick.classList.add("hidden")
                        }
                    })
                    const label_type_input = TR.querySelector(".label_type")
                    if (label_type_input) {
                        label_type_input.value = data.design.label_type
                    }

                    //Label Direction
                    const labelDirections = TR.querySelectorAll(".labeldirectionimg")
                    labelDirections.forEach((labelDirection) => {
                        const tick = labelDirection.closest(".main_cat").querySelector(".showticklabel")
                        if (labelDirection.getAttribute("data-name") == data.design.direction) {
                            tick.classList.remove("hidden")
                            console.log("tick", tick, labelDirection)
                            // tick.classList.style.display = ""
                        } else {
                            // tick.classList.style.display = "none"
                            tick.classList.add("hidden")
                        }
                    })
                    const direction = TR.querySelector(".direction")
                    if (direction) {
                        direction.value = data.design.direction
                    }

                    // Core Dia
                    const coreDia = TR.querySelector(".core_dia")
                    if (coreDia) {
                        coreDia.value = data.design.core_dia
                        coreDia.disabled = true
                        const hiddenInput = document.createElement("input")
                        hiddenInput.type = "hidden"
                        hiddenInput.className = "core_dia"
                        hiddenInput.value = coreDia.value
                        coreDia.parentElement.appendChild(hiddenInput)
                    }
                    // no_of_label_per_roll
                    const no_of_label_per_roll = TR.querySelector(".no_of_label_per_roll")
                    if (no_of_label_per_roll) {
                        no_of_label_per_roll.value = data.design.no_of_label_per_roll
                        no_of_label_per_roll.readOnly = true
                    }

                    // maximum_roll_dia
                    const maximum_roll_dia = TR.querySelector(".maximum_roll_dia")
                    if (maximum_roll_dia) {
                        maximum_roll_dia.value = data.design.maximum_roll_dia
                        maximum_roll_dia.readOnly = true
                    }

                } else {
                    undoMaterialAndFinishesDisabled(TR)
                }
            })
        } else {
            if (action === 'change') {
                refreshFinishesAndMaterial(TR)
            }
        }
        if (action === "change") {
            handleCadChange(TR, false)
        }
    }

    function refreshFinishesAndMaterial(TR) {
        const id = TR.querySelector(".imagesectionid").value
        const processingDataSection = $(TR).find('.processing_data_section')
        const currentUrl = window.location.href;
        const additionalParams = currentUrl.includes('us-customer-order-latests') ? '&mainurl=1' : '';

        let draftToken = TR.getAttribute('data-attachment-draft-token');
        if (!draftToken) {
            draftToken = 'draft_' + (window.crypto && crypto.randomUUID ? crypto.randomUUID() : Date.now() + '_' + Math.random().toString(36).slice(2));
            TR.setAttribute('data-attachment-draft-token', draftToken);
        }

        fetch(`${baseURL}/processing/${id}?draft_token=${encodeURIComponent(draftToken)}${additionalParams}`)
            .then(response => response.text())
            .then(data => {
                processingDataSection.html(data);
                const tokenInput = processingDataSection.find('.project-attachment-draft-token');
                if (tokenInput.length && tokenInput.val()) {
                    TR.setAttribute('data-attachment-draft-token', tokenInput.val());
                }
                if (typeof window.syncProjectAttachmentCollapse === 'function') {
                    window.syncProjectAttachmentCollapse(processingDataSection);
                }
                $(".materialDropdown").select2()
            })
            .catch(error => {});
    }

    $(document).on("keyup change", ".dimensionall", function(e) {
        if (!isEdit()) {
            const TR = e.target.closest("tr.count")
            const cadNoId = TR.querySelector(".cad_no_id")
            const dimensionsAll = TR.querySelectorAll(".dimensionall")
            let disableCAD = false
            dimensionsAll.forEach(function(input, index) {
                if (input.value !== "") {
                    disableCAD = true
                }
            })
            if (disableCAD) {
                cadNoId.removeAttribute("required")
                cadNoId.disabled = true
            } else {
                cadNoId.removeAttribute("disabled")
                cadNoId.required = true
            }
        } else {
            console.log("edit")
        }
    })

    $(document).on("change", "input.all_finishing[type='checkbox']", function(e) {
        const element = e.target;
        const $anchor = $(element).closest('a');
        if ($anchor.length) {
            const href = $anchor.attr('href');
            const target = $anchor.attr('target');
            if (href) {
                if (target === '_blank') {
                    window.open(href, '_blank');
                } else {
                    window.location.href = href;
                }
            }
        }
        const TR = element.closest("tr.count")
        const designIdSelect = TR.querySelector(".design_id")
        const previousOrder = TR.querySelector(".previous_order")
        if (designIdSelect && designIdSelect.value !== "") {
            element.checked = !element.checked
        } else if (previousOrder && previousOrder.value !== "") {
            element.checked = !element.checked
        } else {
            console.log("element", element)
            if (element.classList.contains("inputshow")) {
                handleInputCheckBox(element)
            }
            if (element.classList.contains("child")) {
                handleParentCheckBox(element)
            }
        }
        if (element.classList.contains("cmyk")) {
            const allCMYK = TR.querySelectorAll(".cmyk")
            allCMYK.forEach((cmyk) => {
                if (element !== cmyk) {
                    cmyk.checked = false
                }
            })
        }
    });

    $(document).on('click', '.total_sku_a', function(e) {
        handleSingleClickOnTotal(e.target)
    });

    function updateSKUNames(TR) {
        const projectName = TR.find(".project_name").val();
        const queryProjectName = $("#query_project_name").val()
        TR.find('.sku_name').each(function(index) {
            const x = index + 1;
            $(this).val(`${queryProjectName} ${projectName} ${x}`)
        });
    }

    function undoMaterialAndFinishesDisabled(TR) {
        const noOFSkuInput = TR.querySelector(".no_of_sku")
        noOFSkuInput.value = 1
        noOFSkuInput.readOnly = false
        handleNoOFSkuChange($(TR))
    }

    function updateTotalSkuQty(TR, number) {
        console.log(TR, number,'abd')
        let sum_A = 0
        const sku_s = TR.querySelectorAll(`.sku_qty${number}`)
        sku_s.forEach((sku) => {
            sum_A += sku.value ? parseInt(sku.value) : 0;
        })
        // alert(number);
        let totalSkuField = TR.querySelector(`.total_sku${number}`);

        if (totalSkuField) {
            totalSkuField.value = sum_A;
        }
    }

    function hideServiceOptionsInFoldingCarton(type) {
        // console.log()
        const services = document.querySelectorAll(".shipping_service_select")
        services.forEach((service) => {
            const options = service.options
            options.forEach((option) => {
                if (type === 1) {
                    if ([2, 8, 5, 9, 10].includes(parseInt(option.value))) {
                        option.classList.remove("hide")
                    } else {
                        option.classList.add("hide")
                    }
                } else if (type === 4) {
                    if ([5, 9, 10].includes(parseInt(option.value))) {
                        option.classList.remove("hide")
                    } else {
                        option.classList.add("hide")
                    }
                } else {
                    option.classList.remove("hide")
                }

                if(parseInt(option.value) == 9){
                    const time = type == 4 ? option.getAttribute('data-time2') : option.getAttribute('data-browse');
                    const name = option.getAttribute('data-name');
                    // option.textContent = `${name} (${time})`;
                }
            })
            service.value = "";
            $(service).closest('div.row').find('.turnaroundtime').val("");
        })
    }

    function refresh() {
        $('#acc_table .count').each(function(index) {
            var x = index;
            var x = parseInt(x) + 1;
            $(this).closest("tr").find(".projectname").text("Project " + x);
        });
        reindexLinkedQuoteFields();
    }

    function reindexLinkedQuoteFields() {
        $('#acc_table .count').each(function (index) {
            const $project = $(this);
            $project.find('.rfq-linked-quote').attr('data-project-index', index);
            $project.find('.linked-quote-count').each(function () {
                const childId = String($(this).data('child-id') || '');
                $(this).attr('name', childId ? 'linked_children[' + index + '][' + childId + ']' : '');
            });
        });
    }

    function destroyLinkedQuoteSelect2($select) {
        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }
    }

    function initLinkedQuoteSelect($select) {
        if (!$select.length || !$select.closest('#acc_table').length) {
            return;
        }

        if (!$.fn.select2) {
            $select.attr('size', Math.min(6, Math.max(3, $select.find('option').length)));
            return;
        }

        destroyLinkedQuoteSelect2($select);
        $select.select2({
            width: '100%',
            placeholder: $select.data('placeholder') || 'Type a quote reference or product name...',
            allowClear: true,
            closeOnSelect: false,
            matcher: function (params, item) {
                const term = $.trim(params.term || '').toLowerCase();
                if (!term || !item.id) {
                    return item;
                }

                const $option = $(item.element);
                const searchableText = [
                    $option.attr('data-quote-ref') || '',
                    $option.attr('data-label') || '',
                    item.text || ''
                ].join(' ').toLowerCase();

                return searchableText.indexOf(term) !== -1 ? item : null;
            },
            templateResult: function (item) {
                if (!item.id) {
                    return item.text;
                }

                const $option = $(item.element);
                const $result = $('<div class="linked-quote-option"></div>');
                $('<span class="linked-quote-option__ref"></span>')
                    .text($option.attr('data-quote-ref') || '')
                    .appendTo($result);
                $('<span class="linked-quote-option__label"></span>')
                    .text($option.attr('data-label') || item.text.replace(/\s+\(linked\)$/, ''))
                    .appendTo($result);
                if (item.disabled) {
                    $('<span class="linked-quote-option__locked">linked</span>').appendTo($result);
                }
                return $result;
            },
            templateSelection: function (item) {
                if (!item.id) {
                    return item.text;
                }
                const $option = $(item.element);
                const quoteRef = $option.attr('data-quote-ref') || '';
                const label = $option.attr('data-label') || item.text.replace(/\s+\(linked\)$/, '');
                return quoteRef ? (quoteRef + ' - ' + label) : label;
            },
            language: {
                noResults: function () {
                    return 'No matching lines';
                }
            }
        });
    }

    function updateLinkedQuoteStats($wrap) {
        const selectedCount = ($wrap.find('select.linked-quote-select').val() || []).length;
        $wrap.find('.rfq-linked-quote__stat--selected').text(selectedCount + ' selected');
    }

    function renderLinkedSelectedRows($wrap) {
        const $select = $wrap.find('select.linked-quote-select');
        const $list = $wrap.find('.rfq-linked-selected__list');
        const $panel = $wrap.find('.rfq-linked-selected');
        const previousCounts = {};

        $wrap.find('.rfq-linked-selected__row').each(function () {
            previousCounts[String($(this).data('id'))] = Math.max(1, parseInt($(this).find('.linked-quote-count').val(), 10) || 1);
        });

        const selectedIds = $select.val() || [];
        $list.empty();

        if (!selectedIds.length) {
            $panel.removeClass('is-visible');
            reindexLinkedQuoteFields();
            updateLinkedQuoteStats($wrap);
            return;
        }

        selectedIds.forEach(function (id) {
            const $option = $select.find('option[value="' + id + '"]');
            const label = $option.attr('data-label') || $option.text().replace(/\s+\(linked\)$/, '');
            const quoteRef = $option.attr('data-quote-ref') || '';
            const count = previousCounts[String(id)] || 1;
            const qty1 = $option.attr('data-qty1') || '0';
            const qty2 = $option.attr('data-qty2') || '0';
            const qty3 = $option.attr('data-qty3') || '0';
            $list.append(
                '<div class="rfq-linked-selected__row" data-id="' + id + '" data-qty1="' + qty1 + '" data-qty2="' + qty2 + '" data-qty3="' + qty3 + '">' +
                    '<div class="rfq-linked-selected__meta">' +
                        '<span class="rfq-linked-selected__name"></span>' +
                        '<span class="rfq-linked-selected__quote"></span>' +
                    '</div>' +
                    '<div class="rfq-linked-selected__count">' +
                        '<span>Qty</span>' +
                        '<input type="number" min="1" max="999999" step="1" class="linked-quote-count" data-child-id="' + id + '" value="' + count + '">' +
                    '</div>' +
                    '<button type="button" class="rfq-linked-selected__remove" title="Remove">&times;</button>' +
                '</div>'
            );
            const $row = $list.find('.rfq-linked-selected__row').last();
            $row.find('.rfq-linked-selected__name').text(label);
            $row.find('.rfq-linked-selected__quote').text(quoteRef);
        });

        $panel.addClass('is-visible');
        reindexLinkedQuoteFields();
        updateLinkedQuoteStats($wrap);
    }

    function syncLinkedQuoteOptions() {
        const selects = $('#acc_table select.linked-quote-select');
        const selectedIds = {};
        const parentIds = {};
        const selectedParentLabels = {};

        selects.each(function () {
            const $select = $(this);
            const values = $select.val() || [];
            const detailId = String($select.data('detail-id') || '0');
            const parentLabel = $select.closest('.rfq-linked-quote').attr('data-link-parent-label') || '';
            values.forEach(function (value) {
                if (value) {
                    selectedIds[String(value)] = true;
                    selectedParentLabels[String(value)] = parentLabel;
                }
            });
            if (detailId !== '0' && values.length) {
                parentIds[detailId] = true;
            }
        });

        selects.each(function () {
            const $select = $(this);
            const currentValues = ($select.val() || []).map(String);
            const currentDetailId = String($select.data('detail-id') || '0');
            const selectedAsChild = currentDetailId !== '0' && !!selectedIds[currentDetailId];

            $select.prop('disabled', selectedAsChild);

            $select.find('option').each(function () {
                if (!this.value) {
                    this.disabled = false;
                    return;
                }

                const ownerId = String(this.getAttribute('data-owner') || '0');
                const takenInDatabase = this.getAttribute('data-taken') === '1'
                    && ownerId !== '0'
                    && ownerId !== currentDetailId;
                const takenOnThisForm = !!selectedIds[this.value] && currentValues.indexOf(this.value) === -1;
                const parentOnThisForm = !!parentIds[this.value] && currentValues.indexOf(this.value) === -1;
                const blocked = takenInDatabase || takenOnThisForm || parentOnThisForm;
                this.disabled = blocked;

                const baseLabel = this.getAttribute('data-label') || this.textContent.replace(/\s+\(linked\)$/, '');
                this.setAttribute('data-label', baseLabel);
                this.textContent = blocked ? baseLabel + ' (linked)' : baseLabel;
            });

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.trigger('change.select2');
            }

            const $wrap = $select.closest('.rfq-linked-quote');
            const $select2 = $wrap.find('.select2-container').first();
            const $dynamicNotice = $wrap.find('.rfq-linked-quote__dynamic-child-notice');
            if (selectedAsChild) {
                const parentLabel = selectedParentLabels[currentDetailId] || 'another project';
                $dynamicNotice.find('span').html(
                    'This project is linked to <strong>' + parentLabel + '</strong>. ' +
                    'Its suggested price is set to 0 — pricing applies on that parent project\'s Set Price.'
                );
                $dynamicNotice.show();
                $wrap.find('.rfq-linked-quote__title').text('Linked child');
                $wrap.find('.rfq-linked-quote__mode').text('read only');
                $wrap.find('.rfq-linked-quote__stat--selected').hide();
                $wrap.find('.rfq-linked-selected').removeClass('is-visible');
            } else {
                $dynamicNotice.hide();
                $wrap.find('.rfq-linked-quote__title').text('Linked quotes');
                $wrap.find('.rfq-linked-quote__mode').text('optional');
                $wrap.find('.rfq-linked-quote__stat--selected').show();
            }
            if ($select2.length) {
                $select2.toggle(!selectedAsChild);
            } else {
                $select.toggle(!selectedAsChild);
            }
            updateLinkedQuoteStats($wrap);
        });
    }

    function refreshLinkedQuoteWidgets() {
        reindexLinkedQuoteFields();
        $('#acc_table select.linked-quote-select').each(function () {
            initLinkedQuoteSelect($(this));
            renderLinkedSelectedRows($(this).closest('.rfq-linked-quote'));
        });
        syncLinkedQuoteOptions();
    }

    $(document).on('change', 'select.linked-quote-select', function () {
        const $wrap = $(this).closest('.rfq-linked-quote');
        renderLinkedSelectedRows($wrap);
        syncLinkedQuoteOptions();
    });

    $(document).on('input change', '.linked-quote-count', function () {
        const $input = $(this);
        let value = parseInt($input.val(), 10);
        if (!value || value < 1) {
            value = 1;
            $input.val(1);
        }
        reindexLinkedQuoteFields();
    });

    $(document).on('click', '.rfq-linked-selected__remove', function () {
        const $row = $(this).closest('.rfq-linked-selected__row');
        const id = String($row.data('id'));
        const $wrap = $row.closest('.rfq-linked-quote');
        const $select = $wrap.find('select.linked-quote-select');
        const nextValues = ($select.val() || []).filter(function (value) {
            return String(value) !== id;
        });
        $select.val(nextValues).trigger('change');
    });

    $(function () {
        refreshLinkedQuoteWidgets();
    });

    function isOnlySpaces(str) {
        const trimmedStr = str.trim();
        return trimmedStr.length === 0;
    }

    function getCadNos(TR = null) {
        if (cads.length) {
            let type = parseInt(TR.find('.type_main').val());
            if (type) {
                type = type === 1 ? 2 : (type === 2 ? 1 : type);
                const product_id = parseInt(TR.find('.imagesectionid').val());
                if (product_id) {
                    const result = cads.filter(item => item.product === product_id && item.product_type === type);
                    console.log("results", result)
                    let options = '<option selected value="">Please Select</option>'
                    if (result.length) {
                        result.forEach(function(item) {
                            // const manualDesigns =
                            console.log('item', item)

                            let dimensions = item.dimension
                            console.log("dimensions", dimensions)
                            options +=
                                `<option data-design='${JSON.stringify(item.manual_design)}' data-dimension="${dimensions}"value="${item.id}">CAD# ${item.cad_no} - ${item.name}</option>`;
                        })
                    }
                    TR.find(".cad_no_id").html(options)
                }
            }
        }
    }

    function getManualDesigns(TR = null) {
        if (manualDesigns?.length && TR.find(".design_id").length) {

            console.log("manualDesigns", manualDesigns)
            const product_id = parseInt(TR.find('.imagesectionid').val());
            if (product_id) {
                const result = manualDesigns.filter(item => item.product === product_id);
                console.log("results", result)
                let options = '<option selected value="">Please Select</option>'
                if (result.length) {
                    result.forEach(function(item) {
                        options +=
                        `<option data-cad="${item.cad_id}" value="${item.id}" >${item.name}</option>`;
                    })
                }
                TR.find(".design_id").html(options)
            }
        }

    }

    function handleSingleClickTierHeading(element) {
        const TR = element.closest("tr.count")
        const number = element.getAttribute("data-number");
        const appendSKU = TR.querySelector(".appendsku")
        const firstRowOfTiers = appendSKU.querySelector("tr")
        const tiersValue = [];
        const tiers = firstRowOfTiers.querySelectorAll(".tiers")
        tiers.forEach((_element) => {
            tiersValue.push(_element.value)
        })
        const firstTierValue = tiersValue[number - 1]

        const sku_s = appendSKU.querySelectorAll(`.sku_qty${number}`)

        sku_s.forEach((sku) => {
            console.log("sku", sku)
            sku.value = firstTierValue
        })
        updateTotalSkuQty(TR, number)
    }

    function handleSingleClickOnTotal(element) {
        const TR = element.closest("tr.count")
        const number = element.getAttribute("data-number");
        if (number == 1) {
            const tbody = TR.querySelector(".appendsku")
            const TRs = tbody.querySelectorAll("tr")
            TRs.forEach((singleSkuTr) => {
                const firstTierValue = parseInt(singleSkuTr.querySelector(".sku_qty1").value)
                singleSkuTr.querySelector(".sku_qty2").value = firstTierValue * 2;
                singleSkuTr.querySelector(".sku_qty3").value = firstTierValue * 2 * 2;
            })

        }
        for (let i = 1; i <= 3; i++) {
            updateTotalSkuQty(TR, i)
        }
    }
</script>
