@section('javascript')
    <script>
        const productIDsAndQuantities = {};
        const productsObject = [];
        let products = [];
        let allCombinations = {};
        const isCombinationEditForm = $('#combinationForm').attr('action').indexOf('/admin/combinations/') !== -1
            && $('#combinationForm').find('input[name="_method"][value="PUT"]').length > 0;

        $('#combinationForm').on('submit', function (e) {
            e.preventDefault()
            const accTable = $('#acc_table')
            const TRs = accTable.find('.count')
            $.each(TRs, function (index, element) {
                $(element).find('.product_id').attr("name", `items[${index}][product_id][]`)
                $(element).find('.qty').attr("name", `items[${index}][qty][]`)
                $(element).find('.ups').attr("name", `items[${index}][ups][]`)
                $(element).find('.item_id').attr("name", `items[${index}][item_id][]`)

            })

            const productElements = accTable.find('.product_id')
            const selectedProducts = {}
            $.each(productElements, function (index, element) {
                const qtyVal = $(element).closest("tr").find('.qty').val()
                const productVal = element.value
                if (selectedProducts.hasOwnProperty(productVal)) {
                    selectedProducts[productVal] += parseInt(qtyVal)
                } else {
                    selectedProducts[productVal] = parseInt(qtyVal)
                }
            })
            let submitForm = true
            // products.forEach(product => {
            //     if (selectedProducts.hasOwnProperty(product.id)) {
            //         const productQty = parseInt(product.qty)
            //         const min = productQty - (0.05 * productQty)
            //         const max = productQty + (0.1 * productQty)
            //         const selectedProductQty = selectedProducts[product.id]
            //         if (selectedProductQty < min || selectedProductQty > max) {
            //             alert(`'${product.name}' quantity must be between ${min} and ${max}`)
            //             submitForm = false
            //             return;
            //         }
            //     }
            // })
            // $(this).unbind().submit()

            if (submitForm) {


                const data = $(this).serialize();
                const url = $(this).attr("action");
                const method = "post";


                $.ajax({
                    url: url,
                    method: method,
                    data: data,
                    success: function (response) {
                        if (response.status) {
                            toastr.success(isCombinationEditForm ? "Combination Updated Successfully" : "Combination Created Successfully")
                            window.location.href = `${baseURL}/admin/combinations`
                        } else {
                            toastr.error(response.message || 'Update failed')
                        }
                    },
                    error: function (xhr) {
                        const msg = xhr.responseJSON && xhr.responseJSON.message
                            ? xhr.responseJSON.message
                            : (xhr.statusText || 'Request failed');
                        console.error("Error:", xhr.responseJSON || xhr.statusText);
                        toastr.error(msg)
                    }
                });
            }
        });

        $(document).on('click', '.add-product', async function () {
            const TR = $(this).closest('tr[class=count]');
            const max_product_serial = parseInt(TR.find('input.serial').last().val());

            const productsTable = TR.find('.products-table-body');
            const html = $('#new-product-html').html();


            productsTable.append(html);
            productsTable.find('input.serial').last().val(max_product_serial + 1)
            const productsTableTrs = productsTable.find('.product_id')

            const trIndex = parseInt(productsTableTrs.length) - 1
            const productSelect = productsTableTrs[trIndex]

            // Ensure product options are available for newly appended row.
            // Prefer freshly loaded `products` (AJAX), otherwise clone from existing select HTML (server-rendered).
            if ((!products || !products.length) && $('.order').val() && $('.order').val().length) {
                try {
                    await getProducts($('.order').val());
                } catch (e) {
                    // Ignore; fallback below will handle empty list.
                }
            }

            let options = '';
            if (products && products.length) {
                options = '<option value="">--Please Select--</option>';
                products.forEach(function (product) {
                    options += `<option data-qty="${product.qty}" value="${product.id}">${product.name}</option>`;
                });
            } else {
                const firstSelect = TR.find('.product_id').first();
                options = firstSelect.length ? firstSelect.html() : '<option value="">--Please Select--</option>';
            }

            productSelect.innerHTML = options;
            disableSelectedOptions()


        });
        $("#add-new-comb").click(function () {
            addNewCombination()
        });

        $(document).on('change', '.product_id', function () {
            const currentProductValue = $(this).val();
            const TR = $(this).closest('tr[class=count]');
            const combinationNo = TR.attr("id").replace("count", "");
            if (allCombinations.hasOwnProperty(combinationNo)) {
                const previousProducts = allCombinations[combinationNo];
                if (previousProducts.includes(currentProductValue)) {
                    alert("Already Selected in this Combination");
                    return
                }
            }
            allCombinations[combinationNo] = selectedProductsOFCombination(TR)
            disableSelectedOptions()

            const firstProductOfCombination = TR.find('.product_id')[0];
            if (this === firstProductOfCombination) {
                const productTR = $(this).closest("tr")
                const selectedOption = $(this).find("option:selected")
                const qty = parseInt(selectedOption.attr("data-qty"))
                productTR.find(".qty")[0].value = parseInt(qty)
                const ups = parseInt(productTR.find(".ups").val())
                if (ups) {
                    updateAllQuantitiesAgainstUps()
                }
            }
            orderSummary()
        })

        function updateAllQuantitiesAgainstUps() {
            const allTRs = $('#acc_table').find('tr[class=count]')
            $.each(allTRs, function (index, element) {
                let totalUps = 0
                const quantity = element.querySelector(".qty")
                const firstUps = element.querySelector(".ups")
                const singleUpsQuantity = parseInt(quantity.value) / parseInt(firstUps.value)
                const productsTableBody = element.querySelector(".products-table-body")
                const productsTableTrs = productsTableBody.querySelectorAll("tr")
                productsTableTrs.forEach((productTableTr, index) => {
                    const upsValue = parseInt(productTableTr.querySelector(".ups").value)
                    if (index !== 0) {
                        productTableTr.querySelector(".qty").value = parseInt(singleUpsQuantity * upsValue)
                    }
                    totalUps += upsValue
                })
                element.querySelector(".total_ups").value = totalUps
            })
        }

        function disableSelectedOptions() {
            const allTRs = $('#acc_table').find('tr[class=count]')

            $.each(allTRs, function (index, element) {
                const combNo = parseInt(index) + 1
                const selectedProducts = allCombinations[combNo]
                const productElements = $(element).find('.product_id')
                $.each(productElements, function (productIndex, productElement) {
                    if (selectedProducts) {
                        const currentProductSelectedValue = selectedProducts[productIndex]
                        const options = $(productElement).find('option')
                        $.each(options, function (optionIndex, option) {
                            const optionValue = option.value
                            if (currentProductSelectedValue !== optionValue && selectedProducts.includes(option.value)) {
                                $(option).prop('disabled', true)
                                console.log("disable", option.textContent)
                            }
                        })
                    }

                })
            })
        }

        function addNewCombination() {
            const acc_table = $('#acc_table');
            const count = acc_table.find('.count').length;
            const combinationNo = parseInt(count) + 1;
            let html = document.getElementById('new-comb-html').innerHTML;
            html = html.replace("COMBINATION 1", `COMBINATION ${combinationNo}`);

            const finalHtml = `<tr class="count" id="count${combinationNo}"><td>${html}</td></tr>`
            acc_table.append(finalHtml);
            const options = getProductHTML();
            const newCombinationTR = $(`#count${combinationNo}`);
            // newCombinationTR.find('.product_id').append(options);
            newCombinationTR.find('.machine_id').select2();
        }

        $(document).on("change", "#customerId, #jobCardType", async function (e) {

            const orderSelect = $('.order');
            orderSelect.empty();

            const customerId = $("#customerId").val()
            const jobCardType = $("#jobCardType").val()

            if (customerId !== "" && jobCardType !== "") {

                const orders = await $.ajax({
                    url: `${baseURL}/admin/get-customer-orders/${customerId}/${jobCardType}`,
                    method: 'GET',
                    dataType: 'json'
                });

                // const orders = selection.data('order');
                let options = '<option value="">Select One</option>'
                $.each(orders, function (index, value) {
                    options += `<option value=${value.id}>${value.formatted_order_ref} || ${value.job_name}</option>`
                });
                orderSelect.append(options)
                $("#acc_table").empty();
                addNewCombination()
            }

        });


        // $('.customer').on('change', async function () {
        //     const selection = $(this).find('option:selected');
        //     const customer_id = selection.val();
        //     const orders = await $.ajax({
        //         url: `${baseURL}/admin/get-customer-orders/${customer_id}`,
        //         method: 'GET',
        //         dataType: 'json'
        //     });
        //     // const orders = selection.data('order');
        //     const orderSelect = $('.order');
        //     orderSelect.empty();
        //     let options = '<option value="">Select One</option>'
        //     $.each(orders, function (index, value) {
        //         options += `<option value=${value.id}>${value.formatted_order_ref} || ${value.job_name}</option>`
        //     });
        //     orderSelect.append(options)
        //     $("#acc_table").empty();
        //     addNewCombination()
        //
        // });
        $(document).on("keyup", ".ups, .qty", function () {
            updateAllQuantitiesAgainstUps()
            orderSummary()
        })


        $('.order').on('change', async function () {
            const orderIds = $(this).val();
            await getProducts(orderIds)
            const productSelects = $("#acc_table").find(".product_id")
            productSelects.empty()
            const html = getProductHTML()
            productSelects.append(html)
            // productSelects.select2()
            orderSummary()
        });

        async function getProducts(orderIds) {
            const order_id = orderIds && orderIds.length ? orderIds.join(',') : null
            products = [];
            if (order_id) {
                products = await $.ajax({
                    url: `${baseURL}/admin/skuname?order=${order_id}`,
                    method: 'GET',
                    dataType: 'json'
                });
            }
            console.log(products)
        }

        function getProductHTML() {
            let html = '<option value="">--Please Select--</option>'
            if (products && parseInt(products.length)) {
                products.forEach(function (product) {
                    html += `<option data-qty="${product.qty}" value="${product.id}">${product.name}</option>`;
                });
            }
            return html
        }

        $(document).on('click', '.btnDelete', function () {
            const TR = $(this).closest('tr[class="count"]')
            const combinationNo = TR.attr("id").replace("count", "");
            allCombinations[combinationNo] = selectedProductsOFCombination(TR)
            $(this).closest('tr').remove();
            disableSelectedOptions()
            orderSummary()
        });

        $(document).on("click", ".delete-comb", function () {
            $(this).closest("tr").remove();
            updateCombinationNumbers()
            disableSelectedOptions()
            orderSummary()
        })

        function updateCombinationNumbers() {
            const allTRs = $('#acc_table').find('tr[class="count"]');
            allCombinations = {};
            $.each(allTRs, function (index, element) {
                const combNo = parseInt(index) + 1
                element.id = `count${combNo}`
                element.querySelector(".comb-no").innerText = `COMBINATION ${combNo}`
                allCombinations[combNo] = selectedProductsOFCombination($(element))
            })
        }

        function selectedProductsOFCombination(TR) {
            const combinationProducts = []
            const productsForCurrentCombination = TR.find('.product_id')
            $.each(productsForCurrentCombination, function (index, element) {
                element.value ? combinationProducts.push(element.value) : combinationProducts
            })
            return combinationProducts
        }

        function orderSummary() {
            const orderSummary = document.getElementById('order-summary')
            orderSummary.innerHTML = ''
            const selectedProducts = {}
            const allProducts = $('#acc_table').find('.product_id')
            $.each(allProducts, function (index, element) {
                const TR = element.closest('tr')
                const selectedQty = parseInt(TR.querySelector('.qty').value)
                selectedProducts[element.value] = selectedProducts.hasOwnProperty(element.value) ? selectedProducts[element.value] + selectedQty : selectedQty
            })

            products.forEach(function (product) {
                const li = document.createElement('li')
                let liContent = `${product.name} : ${product.qty}`
                li.style.color = "black"
                li.style.fontWeight = "bold"
                if (selectedProducts.hasOwnProperty(product.id)) {
                    const actualQty = parseInt(product.qty)
                    const min = actualQty - (actualQty * 0.05)
                    const max = actualQty + (actualQty * 0.10)
                    const calculatedQty = selectedProducts[product.id]
                    liContent += ` || ${calculatedQty}`
                    if (calculatedQty < min || calculatedQty > max) {
                        li.style.color = "red"
                    } else {
                        li.style.color = "green"
                    }
                }
                li.textContent = liContent
                orderSummary.appendChild(li);
            })
        }
    </script>
    <script>
        $(document).ready(async function () {
            $('.upic').each(function (key, val) {
                let textValue = $(val).val();
                if (textValue.length > 20) {
                    const progressBar = $(this).closest('div.col-md-4').find('#progress0');
                    progressBar.css({'background': 'Green', 'width': '100%'});
                }
            })
            const orderIds = $('.order').val();
            await getProducts(orderIds)
            orderSummary()
        })
    </script>

@stop
