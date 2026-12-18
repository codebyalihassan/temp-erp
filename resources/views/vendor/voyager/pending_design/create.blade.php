@extends('voyager::master')
@php  $access = new App\Pdf(); @endphp
@can('add',$access)
    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Design Request
        </p>
        <style>
            .main_cat {
                position: relative;
            }

            .main_cat .tick {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                font-size: 20px;
                color: green;
                font-weight: bold;
            }

            .finishes-data label.heading {
                background-color: grey;
                color: white;
                padding: 8px;
                border-radius: 5px;
            }

            label.form-check-label {
                cursor: pointer;
            }
        </style>
        {!! showColorWingTag(@$pdf->customer->company_id) !!}
    @stop
    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-2"></div>
                <div class="col-md-8">

                    <div class="panel panel-bordered">
                        @php
                            $storeUrl = url('admin/pending-designs');
                            $storeUrl = @$pdf ? $storeUrl."/".$pdf->serial : $storeUrl;
                        @endphp
                        <form class="manual-design" action="{{$storeUrl}}" method="POST"
                              enctype="multipart/form-data">
                            @csrf
                            @if(@$pdf)
                                @method('PUT')
                            @endif
                            {{--                            @dd($customers,$pdf);--}}
                            <div class="panel-body">
                                <legend class="" style="">Basic Info</legend>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Customer Name:<span
                                                class="color">*</span></label>
                                        {{--                                        @php ddWithUserId(66,$pdf); @endphp--}}
                                        <select class="form-control @if(!@$readOnly) select2 @endif customer_id"
                                                name="customer_id"
                                                @if(@$readOnly) disabled @else required @endif>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $customer)
                                                <option value="{{$customer->id}}"
                                                        @if(@$pdf->customer_id == $customer->id) selected @endif
                                                >{{$customer->company_name}}
                                                    -- {{$customer->name}}</option>
                                            @endforeach
                                        </select>
                                        @if(@$readOnly) 
                                        <input type="hidden" name="customer_id" value="{{$pdf->customer_id}}"> @endif
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Sale Rep:<span
                                                class="color">*</span></label>
                                        <select class="form-control @if(!@$readOnly) select2 @endif user_id"
                                                name="user_id" @if(@$readOnly) disabled @else required @endif>
                                            <option value="">Select Type</option>
                                            @foreach($sale_represents as $salerep)
                                                @if(checkUserRoles("sales"))
                                                    @if($salerep->id == auth()->user()->id)
                                                        <option value="{{$salerep->id}}"
                                                                selected>{{$salerep->name}}</option>
                                                    @endif
                                                @else
                                                    <option value="{{$salerep->id}}"
                                                            @if(@$pdf->user_id == $salerep->id) selected @endif >{{$salerep->name}}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Category:<span
                                                class="color">*</span></label>
                                        <select class="form-control @if(!@$readOnly) select2 @endif product_type"
                                                name="product_type" @if(@$readOnly) disabled @else required @endif>
                                            <option value="">Select Type</option>
                                            @foreach($fileTypes as $fileType)
                                                <option value="{{$fileType->id}}"
                                                        @if(@$pdf->product_type == $fileType->id) selected @endif
                                                        data-products="{{$fileType->product->pluck("img_name","id")->toJson()}}"
                                                >{{$fileType->name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Product:<span class="color">*</span></label>
                                        <select class="form-control @if(!@$readOnly) select2 @endif products"
                                                name="product_id" @if(@$readOnly) disabled @else required @endif>
                                            <option value="">Please Select</option>
                                            @if(@$pdf)
                                                @foreach($pdf->file_type->product->pluck("img_name","id")->toArray() as $product_id => $product_name)
                                                    <option value="{{$product_id}}"
                                                            @if($pdf->product == $product_id) selected @endif>{{$product_name}}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6 ">
                                    <div class="form-group">
                                        <label class="font-weight-bold">No of Sku:<span class="color">*</span></label>
                                        <input type="number" class="form-control" name="no_of_sku"
                                               @if(@$readOnly) disabled @else required @endif
                                               value="{{@$pdf->no_of_sku}}">
                                    </div>
                                </div>
                                <div class="col-md-6 ">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Job Name<span class="color">*</span></label>
                                        <input type="text" class="form-control" name="name"
                                               @if(@$readOnly) disabled @else required @endif
                                               value="{{@$pdf->name}}">
                                    </div>
                                </div>
                                <div class="col-md-6 ">
                                    <div class="form-group">
                                        <label class="font-weight-bold">Designer:<span class="color">*</span></label>
                                        <select class="form-control @if(!@$readOnly) select2 @endif"
                                                name="designer_name" @if(@$readOnly) disabled @else required @endif>
                                            <option value="">Please Select</option>
                                            @foreach($dieLineUsers as $id => $name)
                                                <option value="{{$id}}"
                                                        @if(@$pdf->designer_name == $id) selected @endif
                                                >{{$name}}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" id="finish_ids" name="finish_ids"
                                   @if(@$pdf) value="{{implode(",",$pdf->pdf_finishes->pluck("finishing_option_id")->toArray())}}" @endif
                            >
                            <div class="panel-body finishes-data"></div>

                            @if(checkUserRoles("Designer","admin"))
                                @if(@$pdf && (!checkUserRoles("Designer") || ($pdf->design_status == 1 && in_array(@$pdf->designerPdfLogLast->status,["start","resume"])) ))
                                    <div class="panel-body">
                                        <legend class="" style="">Design File</legend>

                                        <div class="col-md-12 fire" id="fire" data-dir="pdfs">
                                            <label class="font-weight-bold col-md-5">File: </label>
                                            <div class="progress  col-md-6 prog_set" id="" style="border: 1px solid;">
                                                <progress style="width: 100%; margin-top: 0px;" value="0" max="100" id="progressBar"></progress>
                                            </div>
                                            <input id="po_attachment" type="file" max="1"
                                                   class="form-control firebase-upload-file" accept="application/pdf" name=""
                                                   style="border: 1px solid;">
                                            <!-- Paste input field (like WhatsApp) -->
                                            <input type="text" class="form-control file-text-input"
                                                placeholder="Or paste image here (Ctrl+V or Cmd+V)" style="margin-top: 5px;"
                                                autocomplete="off">
                                            <input type="hidden" name="file" id="upic0" class="image-url-input">
                                            <input type="hidden" name="type" value="2">
                                        </div>
                                    </div>
                                @endif
                            @endif
                            @if(@$pdf)
                            <div class="panel-body">
                                <legend class="" style="">Comments</legend>
                                <div class="col-md-12">
                                    {!! appendChat("App\Pdf",$pdf->id) !!}
                                </div>
                            </div>
                            @endif
                            @if(!@$readOnly || checkUserRoles("admin","Designer"))

                                <div class="panel-footer">
                                    <button type="submit" value="save" class="btn btn-primary save">
                                        {{ __('voyager::generic.save') }}
                                    </button>
                                </div>
                            @endif
                        </form>
                        @if($readOnly && checkUserRoles("admin","sales") && @$pdf->design_status == 0)
                            <form action="{{url("admin/pending-designs")."/".$pdf->serial."/proceed-to-design"}}"
                                  method="post">
                                @csrf
                                <div class="panel-footer">
                                    <button type="submit" value="save" class="btn btn-primary save">
                                        Proceed To Design
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        <input type="hidden" id="pdfId" value="{{@$pdf->id}}">
        <input type="hidden" id="readOnly" value="{{@$readOnly}}">

    @stop
@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan
@section('javascript')
    <script>
        const finishesData = document.querySelector(".finishes-data")
        const finish_ids = document.getElementById("finish_ids")
        let pdfId = document.getElementById("pdfId").value
        const readOnly = parseInt(document.getElementById("readOnly").value)
        console.log("readOnly", readOnly === 1)

        if (pdfId != "") {
            handleFinishesAgainstProduct(null, pdfId)
        }

        function handleFinishesAgainstProduct(productId = null, customerId = null, pdf_id = "") {
            if (!productId) {
                productId = parseInt(document.querySelector(`.products`).value)
            }
            var pdf_id = {{ isset($pdf) ? $pdf->id : 'null' }};


            customerId = document.querySelector('select.customer_id').value;
            console.log("customerId", customerId)
            if (productId) {
                const disable = readOnly ? "&disable=1" : "";
                $.ajax({
                    url: `/admin/pdfs/get-product-finishes/${productId}?pdf_id=${pdf_id}${disable}&customer=${customerId}`,
                    method: 'GET',
                    success: function (response) {
                        finishesData.innerHTML = response
                    },
                    error: function (xhr, status, error) {
                        console.error('Error:', error);
                    }
                });
            }
        }

        $(".product_type").on("change", function (event) {
            const productType = event.currentTarget
            const selectedOption = productType.options[productType.selectedIndex]
            let id = selectedOption.value
            console.log("selectedOption", selectedOption)
            let html = `<option value="">Please Select</option>`
            if (id !== "") {
                const data = JSON.parse(selectedOption.getAttribute(`data-products`))
                console.log("data", data)
                Object.entries(data).forEach(([key, value]) => {
                    html += `<option value="${key}">${value}</option>`
                });
            }
            const select = document.querySelector(`.products`)
            $(select).select2('destroy');
            select.innerHTML = html;
            $(select).select2();

        })
        $(document).on("change", ".products, .customer_id", function (event) {

            const product = document.querySelector(".products")
            const productId = product.value
            if (productId != "") {
                handleFinishesAgainstProduct(productId)
            } else {
                finishesData.innerHTML = ""
            }
        })

        $(document).on('change', '.micron_dropdown', function () {
            var micron_val = $(this).val();
            if ($.isNumeric(micron_val) && Math.floor(micron_val) == micron_val) {
                var mili_val = (micron_val / 25.4).toFixed(3);

                $(this).closest('.thickness').find('.mil').val(mili_val)
            } else {
                $(this).closest('.thickness').find('.mil').val('')
            }
        })

        $(document).on('click', ".label_direction", function () {
            const finishesData = $(this).closest(".finishes-data")
            finishesData.find('.direction.tick').addClass("hidden");
            $(this).closest('.main_cat').find('.direction.tick').removeClass("hidden");
            var direction = $(this).data('id');
            finishesData.find("input.direction").val(direction);
        });
        $(document).on('click', ".labelType", function () {
            const finishesData = $(this).closest(".finishes-data")
            finishesData.find('.label.tick').addClass("hidden");
            $(this).closest('.main_cat').find('.label.tick').removeClass("hidden");
            const label_details = finishesData.find(".label_details")
            var type = $(this).data('id');
            if (type == 1) {
                label_details.removeClass("hidden");
            } else {
                label_details.addClass("hidden");
            }
            finishesData.find("input.label_type").val(type);
        })
        $(document).on('change', ".cad_id", function () {
            const selectedOption = this.options[this.selectedIndex];
            const dimensions = JSON.parse(selectedOption.getAttribute("data-dimension"))
            const dimensionsInputs = finishesData.querySelectorAll("input.dimensions")
            dimensionsInputs.forEach((input, index) => {
                input.value = dimensions[index]

                // console.log(input,index)
            })
            // console.log("dimensions",dimensions)
            // const finishesData = $(this).closest(".finishes-data")
            // finishesData.find('.label.tick').addClass("hidden");
            // $(this).closest('.main_cat').find('.label.tick').removeClass("hidden");
            // const label_details = finishesData.find(".label_details")
            // var type = $(this).data('id');
            // if (type == 1) {
            //     label_details.removeClass("hidden");
            // } else {
            //     label_details.addClass("hidden");
            // }
            // finishesData.find("input.label_type").val(type);
        })

        $(document).on("change", "input:checkbox", function (event) {
            const element = event.target

            if (element.classList.contains("disable-input")) {
                element.checked = !element.checked
                return
            }
            if (element.classList.contains("select-one")) {
                const siblings = element.closest(".finishes").querySelectorAll(`.select-one`)
                if (element.checked) {
                    siblings.forEach((sibling) => {
                        if (sibling.id !== element.id) {
                            sibling.checked = false
                            handleParentFinish(sibling)
                        }
                    })
                }
            }

            handleParentFinish(element)

            if (element.classList.contains("child")) {
                const children = element.closest(".children").querySelectorAll(`.child`)
                if (element.checked) {
                    children.forEach((child) => {
                        if (child.id !== element.id) {
                            child.checked = false
                        }
                    })
                }
            }
            if (element.classList.contains("input-checkbox")) {
                const inputElement = element.closest(".finishes").querySelector(`.input-${element.id}`)
                inputElement.style.display = element.checked ? "" : "none";
                const spout = inputElement.querySelector("select.spout-mylor")
                if (spout) {
                    spout.required = element.checked
                    if (!element.checked) {
                        spout.value = ""
                    }
                }
            }
            updateFinishIds()

        })

        function handleParentFinish(element) {
            if (element.classList.contains("parent-finish")) {
                const children = element.closest(".finishes").querySelector(`.children.${element.id}`)
                children.style.display = element.checked ? "" : "none"
                if (!element.checked) {
                    children.querySelectorAll(`.child`).forEach((child) => {
                        child.checked = false
                    })
                } else if (element.dataset.defaultChild && !children.querySelector('.child:checked')) {
                    const preferred = document.getElementById('finish-' + element.dataset.defaultChild)
                    if (preferred) {
                        preferred.checked = true
                    }
                }
            }
        }

        function updateFinishIds() {
            let selectedFinishes = [];
            const finishes = finishesData.querySelectorAll("input:checked")
            finishes.forEach((finish) => {
                selectedFinishes.push(finish.id.replace("finish-", ""))
            })
            finish_ids.value = selectedFinishes.join(', ');
        }

        // Handle form submission with AJAX
        $(document).on('submit', 'form.manual-design', function(e) {
            e.preventDefault();
            
            const $form = $(this);
            const $submitBtn = $form.find('button[type="submit"]');
            const originalBtnText = $submitBtn.html();
            
            // Disable submit button and show loading state
            $submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
            
            // Create FormData for file uploads
            //use form.serialize()
            const spout = $form.find("select.spout-mylor")
            const spoutChecked = $form.find("#finish-239").is(":checked")
            if (spoutChecked && spout.length && !spout.val()) {
                alert("Please select a spout size")
                $submitBtn.prop('disabled', false).html(originalBtnText)
                return
            }
            const formData = $form.serialize();
            $.ajax({
                url: $form.attr('action'),
                type: "POST",
                data: formData,
                success: function(response) {
                    // Show success message
                    if (response.message) {
                        console.log("response", response)
                        toastr.success(response.message);
                        setTimeout(function() {
                            window.location.href = '/admin/pending-designs';
                        }, 500);
                    } else {
                        toastr.success('Design request saved successfully!');
                    }                    
                },
                error: function(xhr, status, error) {
                    // Re-enable submit button
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                    
                    // Show error message
                    let errorMessage = 'An error occurred while saving the design request.';
                    
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMessage = xhr.responseJSON.message;
                    } else if (xhr.responseText) {
                        try {
                            const response = JSON.parse(xhr.responseText);
                            if (response.message) {
                                errorMessage = response.message;
                            }
                        } catch (e) {
                            // If response is not JSON, use default message
                        }
                    }
                    
                    toastr.error(errorMessage);
                    
                    // Log error for debugging
                    console.error('Form submission error:', error);
                    console.error('Response:', xhr.responseText);
                },
                complete: function() {
                    $submitBtn.prop('disabled', false).html(originalBtnText);
                }
            });
            
            return false;
        });

    </script>

@stop
