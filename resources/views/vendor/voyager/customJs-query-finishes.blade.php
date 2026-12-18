<script>
    (function() {
        // Wait for jQuery to be loaded
        function waitForJQuery(callback) {
            if (typeof jQuery !== 'undefined' && typeof $ !== 'undefined') {
                callback();
            } else {
                setTimeout(function() {
                    waitForJQuery(callback);
                }, 50);
            }
        }

        waitForJQuery(function() {
            $(document).ready(function() {
                $('#customerSampleCheckbox').change(function() {
                    if (this.checked) {
                        $('#sampleUpload').show();
                    } else {
                        $('#sampleUpload').hide();
                    }
                });

            });

            $(document).on('input', '.input_new', function(e) {
                const input = e.target
                if (!e.target.classList.contains("box-panton_color")) {
                    if (input.type === "number") {
                        let isFloat = false;
                        if (input.hasAttribute("step")) {
                            isFloat = input.getAttribute("step") === "any"
                        }
                        const inputValue = isFloat ? parseFloat(input.value) : parseInt(input
                        .value);

                        if (input.hasAttribute("min")) {
                            const min = isFloat ? parseFloat(input.getAttribute("min")) : parseInt(
                                input.getAttribute("min"))
                            if (inputValue < min) {
                                input.value = min
                            }
                        }
                        if (input.hasAttribute("max")) {
                            const max = isFloat ? parseFloat(input.getAttribute("max")) : parseInt(
                                input.getAttribute("max"))
                            if (inputValue > max) {
                                input.value = max
                            }
                        }
                    }
                    updateInputNameWithValue(input)
                }
            })
            $(document).ready(function() {
                $(document).on('change', '.spout-mylor-checkbox', function() {
                    let $dropdown = $(this).closest('tr').find(
                    '.spout-mylor'); // same row dropdown

                    if ($(this).is(':checked')) {
                        $dropdown.attr('required', true); // required banado
                    } else {
                        $dropdown.removeAttr('required'); // required hata do
                    }
                });
            });
            $(document).on('change', '.spout-mylor', function() {
                let value = $(this).val(); // get selected value directly
                let $input = $(this).closest('.parentdiv').find('.input_new');
                let input = $input[0]; // get the raw DOM element

                console.log('Input found:', input);
                console.log('Dropdown changed Mylor:', value);

                // Update jQuery value + trigger
                $input.val(value).trigger('input').trigger('change');

                // Also force native update for hidden or reactive elements
                if (input) {
                    input.value = value;

                    input.dispatchEvent(new Event('input', {
                        bubbles: true
                    }));
                    input.dispatchEvent(new Event('change', {
                        bubbles: true
                    }));

                    console.log('✅ Forced value update:', input.value);
                } else {
                    console.warn('❌ No .input_new found inside parentdiv');
                }
            });






            $(document).on("click", '.tearnotch', function() {
                if ($(this).prop("checked") == true) {
                    $(this).closest('tr').find('.tearnotch').prop('checked', false);
                    $(this).prop('checked', true)
                } else {
                    $(this).closest('tr').find('.tearnotch').prop('checked', false);
                    $(this).prop('checked', false)
                }

            });
            $(document).on("click", '.zipper', function() {
                if ($(this).prop("checked") == true) {
                    $(this).closest('tr').find('.zipper').prop('checked', false);
                    $(this).prop('checked', true)
                } else {
                    $(this).closest('tr').find('.zipper').prop('checked', false);
                    $(this).prop('checked', false)
                }
            });

            $(document).on('click', '.hanghole_type', function() {
                if ($(this).prop("checked") == true) {
                    $(this).closest('tr').find('.hanghole_type').prop('checked', false);
                    $(this).prop('checked', true)
                } else {
                    $(this).closest('tr').find('.hanghole_type').prop('checked', false);
                    $(this).prop('checked', false)
                }
            });
            $(document).on('click', '.hanghole', function() {
                if ($(this).prop("checked") == true) {
                    $(this).closest('tr').find('.hanghole').prop('checked', false);
                    $(this).prop('checked', true)
                    var hanghole_val = $(this).val();

                    if (hanghole_val == 'Yes') {

                        $(this).closest('tr').find('.hang-holeextra').removeClass('hide')
                    } else {
                        $(this).closest('tr').find('.hang-holeextra').addClass('hide')

                    }
                } else {
                    $(this).closest('tr').find('.hanghole').prop('checked', false);
                    $(this).prop('checked', false)
                    $(this).closest('tr').find('.hang-holeextra').addClass('hide')

                }
            })

            $(document).on('change', '.micron_dropdown', function() {
                var micron_val = $(this).val();
                if ($.isNumeric(micron_val) && Math.floor(micron_val) == micron_val) {
                    var mili_val = (micron_val / 25.4).toFixed(3);

                    $(this).closest('tr').find('.mil').val(mili_val)
                } else {
                    $(this).closest('tr').find('.mil').val('')
                }


            })

            $(document).on('click', ".radiocheckbox", function() {
                var isChecked = $(this).prop('checked');
                // alert('as')
                if (isChecked) {
                    $(this).closest('.parentdivmain').find("input[type='checkbox']").prop('checked',
                        false);
                    $(this).prop('checked', true);
                } else {
                    $(this).closest('.parentdivmain').find("input[type='checkbox']").prop('checked',
                        false);

                }

            });
            $(document).on('click', ".radiocheckbox2", function() {
                var isChecked = $(this).prop('checked');
                // alert('as')
                if (isChecked) {
                    $(this).closest('.parentdivmain2').find("input[type='checkbox']").prop(
                        'checked', false);
                    $(this).prop('checked', true);
                } else {
                    $(this).closest('.parentdivmain2').find("input[type='checkbox']").prop(
                        'checked', false);

                }

            });
            $(document).on('click', ".labeldirectionimg", function() {
                const TR = this.closest('tr.count');
                const designIdSelect = TR.querySelector(".design_id")
                if (!(designIdSelect && designIdSelect.value !== "")) {
                    $(this).closest('tr').find('.showticklabel').addClass("hidden");
                    $(this).closest('div').find('.showticklabel').removeClass("hidden");

                    var direction = $(this).data('name');
                    $(this).closest("tr").find(".direction").val(direction);
                }
            });
            $(document).on('click', ".labelmaintype", function() {
                const TR = this.closest('tr.count');
                const designIdSelect = TR.querySelector(".design_id")
                if (!(designIdSelect && designIdSelect.value !== "")) {
                    // console.log("")


                    var type = $(this).data('id');
                    console.log("type", type)
                    if (type == 1) {
                        $(this).closest("tr").find(".roll").removeClass("hidden");
                    } else {
                        $(this).closest("tr").find(".roll").addClass("hidden");
                    }
                    $(this).closest("tr").find(".label_type").val(type);


                    $(this).closest('tr').find('.showtick').addClass("hidden");
                    $(this).closest('div').find('.showtick').removeClass("hidden");
                }
            })

        }); // End of waitForJQuery callback

        function toggleCheckbox(checkbox) {
            const row = checkbox.closest('tr'); // Get the current row
            const checkboxes = row.querySelectorAll(
            'input[name="sample_create[]"]'); // Select checkboxes within the row
            checkboxes.forEach((cb) => {
                if (cb !== checkbox) {
                    cb.checked = false; // Uncheck the other checkbox in the row
                }
            });
        }
    })();
</script>
