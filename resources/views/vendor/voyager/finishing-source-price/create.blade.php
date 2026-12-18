@extends('voyager::master')

@php  $add = new App\CommercialOrder(); @endphp
@can('add',$add)
    @section('css')

        <style>
            .sample_image {
                position: relative;
            }

            .image_remove {
                position: absolute;
                right: 10px;
                top: -12px;
                background-color: transparent;
                border: none;
                color: red;
                font-size: 30px;
            }

            li {
                font-size: 15px;
            }

            label {
                font-size: 17px;
            }

            #custom-loader {
                display: none;
                position: fixed;
                top: 40%;
                left: 45%;
                transform: translate(-50%, -50%);
                z-index: 100;
                animation: spin 1.5s linear infinite; /* Animation */

            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Add New Finishing Option
        </p>

    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-12">

                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form role="form"
                              class="form-edit-add"
                              action="{{ @$finishing ? url("admin/finishing-options/{$finishing->id}") : url("admin/finishing-options") }}"
                              method="POST" enctype="multipart/form-data">
                            @if(@$finishing)
                                @method("PUT")
                            @endif
                            @csrf
                            <div class="panel-body">
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Name</label>
                                    <input type="text" class="form-control" name="name" value="{{old('name',@$finishing->name)}}">
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Price</label>
                                    <input type="text" class="form-control" name="price" value="{{old('price',@$finishing->price)}}">
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Unit</label>
                                    <input type="text" class="form-control" name="unit" value="{{old('unit',@$finishing->unit)}}">
                                </div>

                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Value</label>
                                    <input type="text" class="form-control" name="value" value="{{old('value',@$finishing->value)}}">
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Save Attribute</label>
                                    <input type="text" class="form-control" name="save_attribute" value="{{old('save_attribute',@$finishing->save_attribute)}}">
                                </div>

                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Class Name</label>
                                    <input type="text" class="form-control" name="class_name" value="{{old('class_name',@$finishing->class_name)}}">
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Select Type</label>
                                    <select class="form-control select2" name="select_type">
                                        <option value="">Please Select</option>
                                        @foreach(["selected"] as $select_type)
                                        <option value="{{$select_type}}" @if(old('class_name',@$finishing->class_name) == $select_type) selected @endif>
                                            {{ucfirst(str_replace("_"," ",$select_type))}}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">File Type</label>
                                    <select class="form-control select2" name="file_type">
                                        <option value="">Please Select</option>
                                        @foreach($types as $type)
                                            <option value="{{ $type->id }}" @if(old('file_type',@$finishing->file_type) == $type->id) selected @endif>
                                                {{ $type->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Finishing Attributes</label>
                                    <select class="form-control select2" name="finishing_attribute">
                                        <option value="">Please Select</option>
                                        @foreach($attributes as $attribute)
                                            <option value="{{ $attribute->id }}" @if(old('finishing_attribute',@$finishing->finishing_attribute) == $attribute->id) selected @endif>
                                                {{ $attribute->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group  col-md-4 " >
                                    <label class="control-label">Input</label>
                                    <select class="form-control select2" name="input">
                                        @foreach(["No","Yes"] as $key => $input)
                                            <option value="{{$key}}" @if(@$finishing) @if(old('input',@$finishing->input) == $key) selected @endif @else @if($key == 1) selected @endif @endif>
                                                {{$input}}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="panel-footer">
                                <button type="submit" class="btn btn-primary save">Save</button>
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
    <script>
        const body = document.querySelector("body")
        const changedIndexesInput = document.getElementById("changed_indexes")
        const customLoader = document.getElementById("custom-loader")
        const premium = parseFloat(document.getElementById("premium").value)
        const ignoreCombinations = "";

        const changedIndexes = []

        $('#myForm').submit(async function (event) {
            event.preventDefault();
            const proceed = confirm("Are you sure you want to proceed?");
            if (proceed) {
                showLoader()
                const table = $(".fulltable .count")
                const tableLength = Array.from({length: table.length})
                changedIndexesInput.value = JSON.stringify(changedIndexes)
                for (const index in tableLength) {
                    const TR = $(table[index])
                    TR.find(".printing_option_check").attr('name', 'printing_option[' + index + '][]')
                }
                const data = $(this).serialize();
                const url = $(this).attr("action");
                const method = $(this).attr("data-method");

                $.ajax({
                    url: url,
                    method: method,
                    data: data,
                    success: function (response) {
                        hideLoader()
                        if (response.status) {
                            toastr.success(response.message)
                            window.location.href = `${baseURL}/admin/us-customer-order-latests`
                        } else {
                            toastr.error(response.message)
                        }
                    },
                    error: function (xhr, status, error) {
                        hideLoader()
                        console.error("Error:", error);
                        toastr.error(error.message)
                    }
                });
            }
        });

        $("#calculatePriceForm").submit(function (event) {
            event.preventDefault()
            const proceed = confirm("Are you sure you want to proceed?");
            if (proceed) {
                showLoader()
                $(this).unbind().submit()
            }

        })

        $(document).on("change", "#customer_id", function () {
            const options = getShipToOptions()
            const shipToElements = document.querySelectorAll(".ship_tos")
            shipToElements.forEach(function (element) {
                element.innerHTML = options
            })
        });

        $(document).on('click', '.sinalite1', function () {
            const parentTr = $(this).closest("tr")
            const parentDiv = $(this).closest("div")

            const material = jQuery.parseJSON(parentDiv.find(".sinalite_material").val());
            const name = parentDiv.find(".sinalite_name").val();
            const img = parentDiv.find(".sinalite_img").val();
            const id = parentDiv.find(".sinalite_id").val();

            const html = changeCategoryHTML(id, img, name, material);
            const appendCategory = parentTr.find(".append-category")
            appendCategory.empty()
            appendCategory.append(html)

            parentTr.find(".sinalite_category").css("display", "none")
            parentTr.find('.sinalite_material_option').select2();

        });

        $(document).on("click", ".imagesection", function () {
            const parentTR = $(this).closest("tr");
            parentTR.find(".append-category").empty()
            parentTR.find(".sinalite_category").css("display", "block")

        })

        let groups = {};

        $(document).on('change', '.sinalite_material_option', async function () {
            showLoader()
            const parentTR = $(this).closest("tr");
            const groupsInput = parentTR.find(".groups");

            try {
                const response = await $.ajax({
                    url: `https://api.sinaliteuppy.com/product/${$(this).val()}/en_us`,
                    method: 'GET',
                    dataType: 'json'
                });

                let data = response[0];
                let groups = {};

                const qtySelectBox = parentTR.find(".sku_qty_a");

                $.each(data, function (index, item) {
                    let group = item.group;
                    if (!groups[group]) {
                        groups[group] = [];
                    }
                    groups[group].push(item);
                });

                parentTR.find('.all_append').empty();
                const productData = {}

                for (const [index, items] of Object.entries(groups)) {
                    let options = '';
                    if (index === "qty") {
                        items.sort(function (a, b) {
                            return parseInt(a.name) - parseInt(b.name);
                        });
                        options += `<option hidden value="" selected>--Please Select--</option>`;
                        items.forEach(function (item) {
                            options += `<option value="${item.id}">${item.name}</option>`;
                        });
                        $.each(qtySelectBox, function (index, element) {
                            if (index) {
                                element.setAttribute('disabled', true);
                            }
                            element.innerHTML = options
                        })
                        // qtySelectBox.html(options);
                    } else {
                        for (const val of items) {
                            if (items.length === 1) {
                                options += `<option value="${val.id}">${val.name}</option>`;
                            } else {
                                if (val.name !== "Next Business Day") {
                                    options += `<option value="${val.id}">${val.name}</option>`;
                                }
                            }
                        }

                        const html = '<div class="form-group" style="display: flex">' +
                            '           <div>' +
                            '               <h4 style="text-transform: capitalize;background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0; border-radius: 10px;">' + index.replace() + '</h4>' +
                            '           </div>' +
                            '           <select name="printing_option[]" class="form-control printing_option_check" required style="margin-left: 10px">' + options + '</select>' +
                            '         </div>';

                        parentTR.find('.all_append').append(html);
                    }
                    const productOptions = {}
                    items.forEach(function (item) {
                        productOptions[item.id] = item.name

                    })
                    productData[index] = productOptions
                }
                groupsInput.val(JSON.stringify(productData));
                updateChangesIndexArr(parentTR[0])
                hideLoader()
            } catch (error) {
                toastr.error(error.message)
                hideLoader()
                console.error('Error:', error);
            }

            hideLoader()
        });


        $(document).on('keyup', '.project_name', function () {
            const name = $(this).val();
            $(this).closest('tr').find('.sku_name').each(function (index) {
                $(this).val(name + ' ' + (parseInt(index) + 1))
            });
        });

        $(document).on('change', '.ship_tos, .sku_qty_a, .printing_option_check', function () {
            const TR = $(this).closest("tr[class='count']")

            if (this.classList.contains('sku_qty_a') || this.classList.contains('printing_option_check')) {
                const printingOptions = TR.find(".printing_option_check")
                const options = [];
                $.each(printingOptions, function (index, element) {
                    options.push(parseInt(element.value))
                })
                const skuQty = TR.find(".sku_qty_a")
                $.each(skuQty, function (index, element) {
                    const newPrintingOptions = [...options, parseInt(element.value)]
                    newPrintingOptions.sort(function (a, b) {
                        return a - b;
                    });
                    const finalOptions = JSON.stringify(newPrintingOptions)
                    ignoreCombinations.forEach(function (comb) {
                        if (comb === finalOptions) {
                            toastr.error("Price `Null` Select Different Finishes or Quantity")
                            return false;
                        }
                    })
                })
            }
            if (this.classList.contains('sku_qty_a')) {
                const selectedOption = parseInt(this.options[this.selectedIndex]?.textContent);
                const qty2 = TR.find(".sku_qty2")[0]
                const qty3 = TR.find(".sku_qty3")[0]
                if (this.classList.contains("sku_qty1")) {
                    disableMinQty(qty2, selectedOption)
                    const options = qty3.querySelectorAll("option")
                    options.forEach(function (option, index) {
                        index ? option.removeAttribute('selected') : option.setAttribute('selected', true)
                    })
                    qty3.setAttribute('disabled', true);
                    qty2.removeAttribute('disabled');
                } else if (this.classList.contains("sku_qty2")) {
                    disableMinQty(qty3, selectedOption)
                    qty3.removeAttribute('disabled');
                }
            }

            updateChangesIndexArr(TR[0])

        });

        function disableMinQty(element, minQty = 0) {
            const options = element.querySelectorAll("option")
            options.forEach(function (option, index) {
                // parseInt(option.textContent) <= minQty ? option.setAttribute('disabled', true) : option.removeAttribute('disabled');
                option.style.display = index && parseInt(option.textContent) <= minQty ? "none" : "block";
                // index ? option.removeAttribute('selected') : option.setAttribute('selected', true)
            })
            element.value = ""
        }

        $(document).on('click', '.addline', function () {
            let text = $('#adddata').html();
            const html = '<tr class="count">' +
                '           <td>' +
                '               <div class="MuiBox-root css-1opm0co" style="margin: 40px 0; cursor: pointer; padding-left: 50px; background-color: rgb(222, 222, 222);">' +
                '                   <div class="MuiBox-root css-70qvj9" style="height: 50px;">' +
                '                       <h5 class="MuiTypography-root MuiTypography-h5 css-6zoulh-MuiTypography-root projectname"></h5>' +
                '                   </div>' +
                '                   <div class="inner_section delete" style="padding-right: 50px;">' +
                '                       <img src="/img/delete.svg" alt="add">' +
                '                   </div>' +
                '               </div>' + text +
                '           </td>' +
                '       </tr>'
            $('#acc_table').append(html);

            refresh("add");
        });

        $(document).on('click', '.delete', function () {
            $(this).closest(".count").remove();
            refresh();
        });

        $(document).on("change", ".shipment_cost", function () {
            const TR = $(this).closest('tr[class="count"]');
            updateTotalPrice(TR)
            updateUnitPrice(TR)
            updateTotalPriceAfterMarkUp(TR)
        })

        $(document).on("keyup", ".markup", function () {
            const TR = $(this).closest("tr[class='count']")
            updateTotalPriceAfterMarkUp(TR)
        })

        function updateTotalPriceAfterMarkUp(TR) {
            const markUps = TR.find(".total_price_after_markup")
            $.each(markUps, function (index, element) {
                const key = parseInt(index) + 1
                const totalPrice = TR.find(`.total_price${key}`)[0].value
                const markUp = TR.find(`.markup${key}`)[0].value
                element.value = (((parseFloat(totalPrice) * parseFloat(markUp)) / 100) + parseFloat(totalPrice)).toFixed(3)
            });
        }

        function getShipToOptions() {
            const selectedOption = $("#customer_id").find(":selected");
            let options = '<option value="">--Please Select--</option>';
            if (selectedOption.val()) {
                const customerShipTo = selectedOption.data("customer_ship_to");
                customerShipTo.forEach(function (shippingAddress) {
                    const address = `${shippingAddress.company_name} (${shippingAddress.address} , ${shippingAddress.street} , ${shippingAddress.city}, ${shippingAddress.state}, ${shippingAddress.zipcode})`
                    options += `<option data-state="${shippingAddress.state}" data-zipcode="${shippingAddress.zipcode}" value="${shippingAddress.id}">${address}</option>`
                })
            }
            return options;
        }

        function updateChangesIndexArr(TR) {
            const table = $(".fulltable .count")
            $.each(table, function (index, tr) {
                if (tr === TR) {
                    if (!changedIndexes.includes(index)) {
                        changedIndexes.push(index)
                    }
                }
            })
        }

        function changeCategoryHTML(id, img, name, materialOptions) {
            let options = '<option value="">Please Select</option>';
            $.each(materialOptions, function (key, val) {
                options += `<option value="${key}">${val}</option>`
            });

            return '<div class="sinalite_category_type1" style="display: flex; justify-content: center; margin-top: 40px; gap: 20px; flex-wrap: wrap;">' +
                '       <div class="sub_main_boxes2 newOp" style="display: flex; align-items: center; justify-content: space-between;">' +
                '           <div class="cards">' +
                '               <img src="' + img + '" alt="box1" class="imagesection" style="width: 132px; height: 110px;">' +
                '               <p class="imagetextsection">' + name + '</p>' +
                '           </div>' +
                '           <input type="hidden" class="imagesectionid" name="imageid[]" value="' + id + '">' +
                '           <div class="dimension_append" style="display: flex">' +
                '               <div class="form-group" style="display: flex">' +
                '                   <div>' +
                '                       <h4 style="background-color: rgb(239, 239, 239); padding: 10px 30px; width: 220px; margin: 0px; border-radius: 10px;">Type:</h4>' +
                '                   </div>' +
                '                   <select class="form-control sinalite_material_option" required="" name="board_id[]" style="margin-left: 10px">' + options + '</select>' +
                '               </div>' +
                '           </div>' +
                '       </div>' +
                '   </div>';
        }

        function refresh(action = null) {
            const counts = $('#acc_table .count');
            const countLength = counts.length
            counts.each(function (index, element) {
                const x = parseInt(index) + 1;
                if (x === countLength && action === "add") {
                    $(element).find(".ship_tos").html(getShipToOptions())
                }
                $(element).find(".projectname").text("Project " + x)
            });
        }

        function isFloat(num) {
            return num % 1 !== 0;
        }

        function updateUnitPrice(TR) {
            const unit_price = TR.find(".unit_price")
            $.each(unit_price, function (index, element) {
                const key = parseInt(index) + 1
                const totalPrice = TR.find(`.total_price${key}`)[0].value
                const totalQty = getTotalQty(TR, key)
                const finalUnitPrice = parseFloat(totalPrice) / parseInt(totalQty)
                element.value = finalUnitPrice.toFixed(6)
            })
        }


        function updateTotalPrice(TR) {
            const totalPrice = TR.find(".total_price")
            $.each(totalPrice, function (index, element) {
                const key = parseInt(index) + 1
                const shipPrice = TR.find(`.shipment_cost${key}`)[0].value
                const productPrice = TR.find(`.product_cost${key}`)[0].value
                element.value = parseFloat(shipPrice) + parseFloat(productPrice)
            })
        }

        function getTotalQty(TR, index) {
            let totalQty = TR.find(`.sku_qty${index}`)[0]
            totalQty = totalQty.options[totalQty.selectedIndex]
            return totalQty.textContent
        }

        function showLoader() {
            body.style.pointerEvents = "none";
            body.style.opacity = "0.5";
            customLoader.style.display = "block"
        }

        function hideLoader() {
            body.style.pointerEvents = "";
            body.style.opacity = "1";
            customLoader.style.display = "none"
        }

        function getPrintingOption(TR) {
            const printingOptionCheck = TR.find('.printing_option_check')
            const printingOptions = [];
            $.each(printingOptionCheck, function (index, element) {
                printingOptions.push(parseInt(element.value))
            })
            return printingOptions;
        }


    </script>
@stop
