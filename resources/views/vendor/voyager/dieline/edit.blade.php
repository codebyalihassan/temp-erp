@extends('voyager::master')
@php  $customerset = new App\Pdf(); @endphp
@can('add', $customerset)
    @section('css')
        <style>
            .color {
                color: red;
            }
        </style>
    @stop

    @section('page_header')
        <p class="page-title">
            <i class=""></i>
            Edit Dieline
        </p>
        {!! showColorWingTag(@$pdf->customer->company_id) !!}
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{ url("admin/pending-dielines/{$pdf->serial}") }}" method="POST"
                              enctype="multipart/form-data">
                            <input type="hidden" name="updatedie" value="1">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}
                            <div class="panel-body">


                                <legend>Basic Info CAD # {{ @$pdf->cad_no }}</legend>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer Name:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="customer_id"
                                                @if(Auth::user()->hasRole('dieline')) disabled @endif>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $user)
                                                <option value="{{ $user->id }}"
                                                        @if($pdf->customer_id == $user->id) selected @endif>{{ $user->company_name }} || {{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Product Category:<span class="color">*</span></label>
                                        {{--                                        @dd(--}}
                                        <select name="product_type" class="form-control"
                                                onchange="handleProductTypeChange(this)"
                                                @if(Auth::user()->hasRole('dieline')) disabled @endif>
                                            <option value="">Please Select Product Type</option>
                                            @foreach($product_type as $dt)
                                                <option @if($dt->id == $pdf->product_type) selected
                                                        @endif data-product="{{ json_encode($dt->product) }}"
                                                        value="{{ $dt->id }}">{{ $dt->name }}</option>
                                            @endforeach
                                        </select>

                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Product:<span class="color">*</span></label>
                                        <select name="product" class="form-control product"
                                                @if(Auth::user()->hasRole('dieline')) disabled @endif>
                                            <option value="">Please Select Product</option>
                                            @foreach($products as $product)
                                                <option data-dimension="{{ $product->dimension_name }}"
                                                        @if($product->id == $pdf->product) selected
                                                        @endif value="{{ $product->id }}">{{ $product->img_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                                {{--                                @dd($pdf)--}}

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                        <input type="text" @if(Auth::user()->hasRole('dieline')) readonly
                                               @endif class="form-control" value="{{ $pdf->name }}" required
                                               name="job_name" @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                    </div>
                                </div>
                                @if(auth()->user()->hasRole('Designer') || auth()->user()->hasRole('admin'))

                                    <legend style="margin-top: 20px">Dimension Info</legend>
                                    <div id="dimensionDiv" style="display: flex">
                                        @php
                                            $alldim=json_decode($productname->dimension_name);
                                            $alldimval=json_decode($pdf->dimension);
                                        @endphp
                                        @foreach($alldim as $keydim=>$singledim)
                                            <div class="col-md-3">
                                                <label for="dimensionInput0"
                                                       style="text-transform: capitalize;">Dimension {{$singledim}}
                                                    (Inches)</label>
                                                <input type="number" step="any"  @if(Auth::user()->hasRole('sales')) readonly
                                                       @endif class="form-control dimension" id="dimensionInput0" required
                                                       value="{{@$alldimval[$keydim]}}" placeholder="{{$singledim}}"
                                                       name="dimension[]">
                                            </div>
                                        @endforeach
                                    </div>
                                    <h5 style="margin-left: 10px;margin-top: 20px">Dimensions For Flat Ship</h5>

                                    <div id="dimensionsInMM"
                                         style="display: {{@$pdf->product_type == 4 ? "flex" : "none"}};">
                                        @foreach(["die_length","die_width","die_height"] as $singleDim)
                                            <div class="col-md-3">
                                                <label
                                                    style="text-transform: capitalize;">{{ucfirst(str_replace("die_","",$singleDim))}}
                                                    (MM)</label>
                                                <input type="number" step="any" @if(Auth::user()->hasRole('sales')) readonly required
                                                       @endif class="form-control" value="{{@$pdf->$singleDim}}"
                                                       placeholder="{{ucfirst(str_replace("die_","",$singleDim))}}"
                                                       name="{{$singleDim}}">
                                            </div>
                                        @endforeach
                                    </div>
                                    {{--                                <legend style="margin-top: 20px">Select Designer</legend>--}}
                                    {{--                                <div class="col-md-12">--}}
                                    {{--                                    <div class="form-group">--}}
                                    {{--                                        <label class="font-weight-bold" for="name">Designer:<span class="color">*</span></label>--}}
                                    {{--                                        <select class="form-control select2" name="designer_name"--}}
                                    {{--                                                @if(Auth::user()->hasRole('sales')) disabled @endif>--}}
                                    {{--                                            <option value="">Select Designer</option>--}}

                                    {{--                                            @foreach($users as $user)--}}
                                    {{--                                                <option @if($user->id==$pdf->designer_name) selected--}}
                                    {{--                                                        @endif  value="{{$user->id}}">{{$user->name}}</option>--}}
                                    {{--                                            @endforeach--}}
                                    {{--                                        </select>--}}
                                    {{--                                    </div>--}}
                                    {{--                                </div>--}}
@php
$area = $pdf->area;
if($area == null && ($pdf->product_type == 1 || $pdf->product_type == 1)){
    $__queryDetail = App\Models\UsCustomerOrderLatestDetails::where("pdf_id",$pdf->id)->first();
    if($__queryDetail){
        $area = $__queryDetail->area;
    }
}
@endphp

                                    <legend style="margin-top: 20px">Area Info</legend>
                                    <div class="col-md-3">
                                        <div class="form-group">

                                            <label class="font-weight-bold" for="name">Cad No:<span
                                                    class="color">*</span></label>
                                            <input type="text" pattern="^\d{1,6}(-\d{1})?$"
                                                   @if(Auth::user()->hasRole('sales')) disabled
                                                   @endif class="form-control" id="cadNoField" name="cad_no"
                                                   value="{{ $pdf->cad_no }}" required>

                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <span id="areacheck"></span>
                                            <label class="font-weight-bold" for="name">Area:<span
                                                    class="color">*</span></label>
                                            <input type="number" step="any" class="form-control area" value="{{ $area }}"
                                                   @if(Auth::user()->hasRole('sales')) disabled @endif
                                                   @if($pdf->product_type==1 || $pdf->product_type==3) readonly @else required @endif
                                                   name="area">
                                        </div>
                                    </div>
                                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6">
                                        <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire" data-dir="dieline">
                                            <div class="col-md-6 ">

                                                <label class="font-weight-bold" for="name">Area Image:<span
                                                        class="color">*</span></label>
                                            </div>

                                            <div class="col-sm-12" style="    display: flex;position: relative;">
                                                <div>
                                                    <input type='file'
                                                           accept="image/jpeg,image/jpg"
                                                           @if(Auth::user()->hasRole('sales')) disabled
                                                           @endif  @if($pdf->img!=null) @else @if($pdf->product_type!=1) required
                                                           @endif @endif
                                                           class='imageInput area firebase-upload-file' id=''
                                                           name='' value="{{@$pdf->img}}">
                                                           <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                                    <progress style="width: 100%; margin-top: 5px;" value='0' max='100' id='progressBar'></progress>
                                                </div>
                                                <img style="position: absolute; right: 5px; bottom: 2px;"
                                                     @if(isset($pdf->img)) src="{{$pdf->img}}" @else src=""
                                                     @endif    class="imgpreview" height="100%" width="30%">
                                                <input type='hidden' class='image-url-input verifyimages'
                                                       value="{{@$pdf->img}}"
                                                       name="img">


                                            </div>
                                            @if(isset($pdf->img))
                                                <input class="form-control form-control-sm input-file-link " readonly
                                                       required
                                                       value="{{@$pdf->img}}">
                                            @endif
                                        </div>

                                    </div>
                                        @if($pdf->product_type==2 && checkUserRoles("admin","dieline"))
                                            <legend style="margin-top: 20px">DXF Info</legend>
                                            <div class="row">
                                                @php $dxfFiles = 3; @endphp
                                                @for($i = 1; $i <= $dxfFiles;$i++)
                                                    @php
                                                        $column = "dxf_file".$i;
                                                        $nextCounter = $i+1;
                                                        $nextColumn = "dxf_file".$nextCounter;
                                                        $required = $i == 1;
                                                        $dxfColumn = $pdf->$column;
                                                        $show = $required || $dxfColumn != null;
                                                    @endphp
                                                    <div
                                                        style="padding: 0px ;margin-bottom: 0px;display: {{$show ? "block" : "none"}};"
                                                        class="col-md-6 col-sm-6 col-xs-6" id="dxfFile{{$i}}Container">
                                                        <div style="padding: 0px ;margin-bottom: 0px;" class="fire" data-dir="dieline"
                                                             id="fire">
                                                            <div class="col-md-6"
                                                                 style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:4px;">
                                                                <label class="font-weight-bold" for="dxfFile{{$i}}">DXF
                                                                    File {{$i}}:<span class="color">*</span></label>
                                                                <button type="button"
                                                                        class="btn btn-link remove-dxf-btn"
                                                                        style="padding:0 6px;font-size:22px;line-height:1;color:#c62828;opacity:.85;"
                                                                        title="Remove this DXF file"
                                                                        data-dxf-index="{{ $i }}"
                                                                        aria-label="Remove DXF file {{ $i }}">&times;</button>
                                                            </div>
                                                            <div class="col-sm-12"
                                                                 style="display: flex; position: relative;">
                                                                <div>
                                                                    <input type='file' accept=".dxf"
                                                                           id="dxfFile{{$i}}"
                                                                           @if($required && $dxfColumn == null) required @endif
                                                                           class='imageInputDXF firebase-upload-file' value="{{@$pdf->$column}}" >
                                                                           <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                                                    <progress style="width: 100%; margin-top: 5px;" value='0' max='100'
                                                                              id='progressBar'></progress>
                                                                </div>
                                                                <input type='hidden'
                                                                       class='image-url-input verifyimages'
                                                                       value="{{@$pdf->$column}}" name="{{$column}}">
                                                            </div>
                                                            @if($pdf->$column)
                                                                <input class="form-control form-control-sm dxf-file-url-display" readonly
                                                                       value="{{@$pdf->$column}}">
                                                            @endif
                                                        </div>
                                                        @if($nextCounter <= $dxfFiles)
                                                        <div class="col-md-12">
                                                            <label><input type="checkbox"
                                                                          @if(@$pdf->$nextColumn!=null) checked
                                                                          @endif class="showDxfFileCheckbox"
                                                                          data-id="dxfFile{{$nextCounter}}Container"> Show
                                                                DXF File
                                                                {{$nextCounter}}</label>
                                                        </div>
                                                            @endif
                                                    </div>

                                                @endfor
                                            </div>
                                        @endif


                                    <legend style="margin-top: 20px">Sample Info</legend>

                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Sample Check:<span
                                                    class="text-danger">*</span></label>
                                            <div>
                                                <label class="mr-3">
                                                    <input type="radio" @if($pdf->sampleCheck=="yes") checked
                                                           @endif  @if(Auth::user()->hasRole('sales')) disabled
                                                           @endif   name="sampleCheck" value="yes">
                                                    Yes
                                                </label>
                                                <label>
                                                    <input type="radio" @if($pdf->sampleCheck=="no") checked
                                                           @endif @if(Auth::user()->hasRole('sales')) disabled
                                                           @endif name="sampleCheck" value="no">
                                                    No
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <legend style="margin-top: 20px">Comments</legend>

                                <div class="col-md-12">
                                    {!! appendChat("App\Pdf",$pdf->id) !!}
                                </div>

                            </div>

                            <div class="panel-footer">
                                <button type="submit" id="submitBtn"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Bootstrap 3 Modal -->

    @endsection

@else
    @include('vendor.voyager.errors.authenticate_error')
@endcan

@section('javascript')
    <script>

        function handleProductTypeChange(selectBox) {
            const type = selectBox.value
            const dimensionsInMM = document.getElementById("dimensionsInMM")
            if (type === '4') {
                dimensionsInMM.style.display = "flex"
            } else {
                dimensionsInMM.style.display = "none"
                const inputs = dimensionsInMM.querySelectorAll("input")
                inputs.forEach((input) => {
                    input.value = ""
                })
            }
        }

        $(document).ready(function () {

            function calculateArea(type, dimensions) {
                if (type == 2) {
                    var gf = 1;
                    var tf = 1.20;
                    var l = dimensions[0] * 2.54;
                    var w = dimensions[1] * 2.54;
                    var h = dimensions[2] ? dimensions[2] * 2.54 : 0;  // Check if height exists

                    var base_area = (h * ((l + w) * 2)) + (h * gf);
                    var tuck_area = l * (w + tf);
                    var side_flap = ((tf + w) / 2) * (w - 0.7);
                    var area = base_area + (tuck_area * 2) + (side_flap * 4);
                    var snap_area = base_area + tuck_area + (side_flap * 2) + ((l * w * 2) - (l * w * 0.2));
                    var snap_area_short = base_area + tuck_area + (w * 0.2 * w * 2) + (l * w * 2);

                    return {
                        a: area.toFixed(2),
                        sa: snap_area.toFixed(2),
                        sas: snap_area_short.toFixed(2)
                    };
                }

                if (type == 1 ) {
                    var w = dimensions[0];
                    var h = dimensions[1];
                    var g = dimensions[2] ? dimensions[2] : 0;

                    var area = ((h * 2 + g) * w) * 6.452;
                    return area.toFixed(2);
                }
                if (type == 3 ) {
                  return   calculateAreaCm2(dimensions, 3, 0);
                }


                return null;
            }
            function calculateAreaCm2(dimension_array, type, status) {
                if (type === 3 && status === 0) {
                    let area_cm2 = 0;

                    if (dimension_array.length > 1) {
                        let total_area = 1;
                        dimension_array.forEach(value => {
                            if (value !== 0) {
                                total_area *= value;
                            }
                        });
                        area_cm2 = total_area * 6.4516;
                    } else {
                        let r = dimension_array[0] / 2;
                        let r_square = r * r;
                        let area = 3.141598 * r_square;
                        area_cm2 = area * 6.4516;
                    }

                    return Math.round(area_cm2 * 1000) / 1000; // round to 3 decimal places
                }

                return null; // conditions not met
            }

            $(document).on('input change', '.dimension', function () {
                calculateAndDisplayResult();
            });

            // Make function globally accessible
            window.calculateAndDisplayResult = function() {
                // Get the selected product type
                var type = $('select[name="product_type"]').val();

                // Get the dimensions from inputs with the class "dimension"
                var dimensions = [];
                $('.dimension').each(function () {
                    var value = parseFloat($(this).val());  // Convert to float
                    if (!isNaN(value)) {  // Only add valid numbers
                        dimensions.push(value);
                    } else {
                        dimensions.push(0);  // Push 0 if value is invalid
                    }
                });

                // Only calculate if we have valid dimensions
                if (dimensions.length > 0 && dimensions.some(d => d > 0)) {
                    // Perform your calculation
                    var result = calculateArea(type, dimensions);

                    // Output the result (e.g., display in the console or update a field)
                    console.log(result);
                    $('#areacheck').empty();

                    if (type == 2 && result) {
                        $('#areacheck').append('<div> Area : <span id="areaActual">' + result.a + '</span></div>');
                        $('#areacheck').append('<div> Snap Area : ' + result.sa + '</div>');
                    }
                    if (type == 1 || type == 3) {
                        if (result) {
                            $('.area').val(result);
                        }
                    }
                }
                // alert('Product Type: ' + type + '\nResult: ' + JSON.stringify(result));
            };

            // Call on page load to show snap area if dimensions are already present
            calculateAndDisplayResult();
        });

        $(document).on('input change', '.area', function () {
            var area = $(this).val();
            const actualArea = $('#areaActual').text();
            console.log('actualArea',actualArea);
            const minArea = actualArea * 0.85;
            const maxArea = actualArea * 1.15;
            console.log('minArea',minArea);
            console.log('maxArea',maxArea);
            //if area is in between then ok else color red
            if (area < minArea || area > maxArea) {
                $(this).css('background-color', 'red');
            } else {
                $(this).css('background-color', 'transparent');
            }
        });
        document.addEventListener('DOMContentLoaded', function () {
            const checkboxes = document.querySelectorAll('.showDxfFileCheckbox');
            checkboxes.forEach((checkbox) => {
                checkbox.addEventListener('change', function () {
                    const dxfContainer = document.getElementById(checkbox.getAttribute("data-id"));
                    dxfContainer.style.display = checkbox.checked ? 'block' : 'none';
                    const input = dxfContainer.querySelector(".imageInputDXF")
                    console.log("input",input)
                    if(checkbox.checked){
                        input.required = true
                    }else{
                        input.removeAttribute("required")
                    }

                });
            })

            function syncDxfFileRequired(container, index) {
                const fileInput = container.querySelector(".imageInputDXF");
                const hiddenInput = container.querySelector(".image-url-input");
                if (!fileInput) return;
                const hasValue = hiddenInput && hiddenInput.value && String(hiddenInput.value).trim() !== "";
                if (index === 1) {
                    if (!hasValue) {
                        fileInput.setAttribute("required", "required");
                    } else {
                        fileInput.removeAttribute("required");
                    }
                    return;
                }
                const showCb = document.querySelector('.showDxfFileCheckbox[data-id="dxfFile' + index + 'Container"]');
                if (showCb && showCb.checked && !hasValue) {
                    fileInput.setAttribute("required", "required");
                } else {
                    fileInput.removeAttribute("required");
                }
            }

            document.addEventListener("click", function (e) {
                const btn = e.target.closest(".remove-dxf-btn");
                if (!btn) return;
                e.preventDefault();
                const index = parseInt(btn.getAttribute("data-dxf-index"), 10);
                if (!index || index < 1) return;
                const container = document.getElementById("dxfFile" + index + "Container");
                if (!container) return;
                const fileInput = container.querySelector(".imageInputDXF");
                const hiddenInput = container.querySelector(".image-url-input");
                const pasteInput = container.querySelector(".file-text-input");
                const progress = container.querySelector("progress");
                const urlDisplays = container.querySelectorAll(".dxf-file-url-display");
                if (fileInput) {
                    fileInput.value = "";
                }
                if (hiddenInput) {
                    hiddenInput.value = "";
                }
                if (pasteInput) {
                    pasteInput.value = "";
                }
                if (progress) {
                    progress.value = 0;
                }
                urlDisplays.forEach(function (el) {
                    el.remove();
                });
                syncDxfFileRequired(container, index);
            });
        });
    </script>


    <script>
        $(document).ready(function () {
            // When the product dropdown changes
            $('select[name="product"]').on('change', function () {
                // Get the selected option's data-dimension attribute
                var selectedOption = $(this).find('option:selected');
                var dimension = selectedOption.data('dimension');
                console.log(dimension);

                // dimension = JSON.parse(dimension);
                console.log(dimension);

                // Ensure dimension is valid and check if it's a string
                if (dimension) {
                    // If it's a string, parse it into an array
                    if (typeof dimension === 'string') {
                        try {
                            // Parse JSON safely
                            dimension = dimension.replace(/'/g, '"');

                            var dimension = JSON.parse(dimension);
                        } catch (error) {
                            console.error("Error parsing dimension JSON:", error);
                            return; // Exit if there's an error
                        }
                    }

                    // Clear previous input fields
                    var dimensionDiv = $('#dimensionDiv');
                    dimensionDiv.empty(); // jQuery's way to clear content

                    // Ensure that dimension is indeed an array
                    if (Array.isArray(dimension)) {
                        // Loop through the dimension array and dynamically create input fields
                        $.each(dimension, function (index, value) {
                            // Create an input field for each dimension
                            var dimensionDiv = $('#dimensionDiv'); // Replace with your actual container selector
                            // Assuming 'value' is defined and 'index' is provided

                            var colDiv = $('<div>', {
                                class: 'col-md-3' // Bootstrap column class
                            });

// Create a label
                            var label = $('<label>', {
                                for: 'dimensionInput' + index, // Label ko input field se link karna
                                text: 'Dimension ' + value + ' (Inches)', // Label ka text
                                style: 'text-transform: capitalize;' // Inline style for capitalization
                            });

// Create the input field
                            var inputField = $('<input>', {
                                type: 'text',
                                class: 'form-control dimension',
                                id: 'dimensionInput' + index,
                                placeholder: value,
                                name: 'dimension[]' // Optional, for form submission
                            });

// Append label and input field to the colDiv
                            colDiv.append(label).append(inputField);

// Append the colDiv to the main dimensionDiv
                            dimensionDiv.append(colDiv);

                        });

                        // Recalculate snap area after dimension fields are created
                        setTimeout(function() {
                            if (typeof window.calculateAndDisplayResult === 'function') {
                                window.calculateAndDisplayResult();
                            }
                        }, 100);
                    } else {
                        console.error("Expected dimension to be an array, got:", dimension);
                    }
                }
            });
        });
        $('select[name="product_type"]').on('change', function () {
            // Get the data-product attribute from the selected option
            var productData = $(this).find('option:selected').data('product');

            // Clear the product dropdown
            $('select[name="product"]').empty();

            // If productData exists and is not empty
            if (productData) {
                // Parse productData if it's a JSON string

                console.log(productData);

                // Append a default option
                $('select[name="product"]').append('<option value="">Please Select Product</option>');

                // Iterate over each product and append it to the product dropdown
                $.each(productData, function (index, value) {
                    console.log(value, index)
                    var dimension = value.dimension_name;

// Replace double quotes with single quotes in the dimension string
                    dimension = dimension.replace(/"/g, "'");

// Check if dimension_name is defined and a string
                    if (typeof dimension === 'string') {
                        // Append option to the select element
                        $('select[name="product"]').append('<option value="' + value.id + '" data-dimension="' + dimension + '">' + value.img_name + '</option>');
                    }
                });

            } else {
                $('select[name="product"]').append('<option value="">Please Select Product</option>');
            }

            // Recalculate and display snap area when product type changes
            setTimeout(function() {
                if (typeof window.calculateAndDisplayResult === 'function') {
                    window.calculateAndDisplayResult();
                }
            }, 100);
        });

    </script>

    <script>
        // Array of existing cad_no values
        const existingCadNos = @json($cad_no); // e.g., ["123", "456", "789"]
        document.getElementById("cadNoField").addEventListener("input", function () {
            // alert('as');
            console.log(existingCadNos);

            const cadNoField = document.getElementById("cadNoField");
            const submitButton = document.getElementById("submitBtn");
            const currentCadNo = cadNoField.value.trim();

            if (existingCadNos.includes(currentCadNo)) {
                cadNoField.style.backgroundColor = "lightcoral"; // Highlight in red
                submitButton.disabled = true; // Disable submit button
            } else {
                cadNoField.style.backgroundColor = ""; // Reset background color
                submitButton.disabled = false; // Enable submit button
            }
        });

        // CAD No validation: block file upload/paste until CAD No is entered and file name contains it.
        // Skip all validation when product is 166 or product_type > 4 (accept any file name).
        (function() {
            function shouldSkipCadValidation(form) {
                if (!form) return false;
                const productSelect = form.querySelector('select[name="product"]');
                const productTypeSelect = form.querySelector('select[name="product_type"]');
                const productVal = productSelect ? productSelect.value : "";
                const productTypeVal = productTypeSelect ? parseInt(productTypeSelect.value, 10) : NaN;
                return productVal === "166" || (!isNaN(productTypeVal) && productTypeVal > 4);
            }

            function getCadNoFromForm(form) {
                if (!form) return null;
                const cadInput = form.querySelector('input[name="cad_no"]') || form.querySelector('#cadNoField');
                if (!cadInput) return null;
                const raw = (cadInput.value || "").trim();
                const cadNo = raw.indexOf("-") === -1 ? raw : raw.substring(0, raw.indexOf("-"));
                return cadNo;
            }

            document.addEventListener("change", function(e) {
                const input = e.target;
                if (!input || !input.matches || !input.matches("input.firebase-upload-file")) return;
                const form = input.closest && input.closest("form");
                if (!form) return;
                if (shouldSkipCadValidation(form)) return;

                const cadNo = getCadNoFromForm(form);
                if (cadNo === null) return; // no CAD field in this form, skip validation

                if (!cadNo) {
                    toastr.warning("Please enter CAD No first.");
                    input.value = "";
                    return;
                }
                const file = input.files && input.files[0];
                if (file && file.name.indexOf(cadNo) === -1) {
                    toastr.warning("File name must contain the CAD No (" + cadNo + "). Please rename the file and try again.");
                    input.value = "";
                }
            }, true);

            document.addEventListener("paste", function(e) {
                const target = e.target;
                if (!target || !target.classList || !target.classList.contains("file-text-input")) return;
                const form = target.closest && target.closest("form");
                if (!form) return;
                if (shouldSkipCadValidation(form)) return;

                const cadNo = getCadNoFromForm(form);
                if (cadNo === null) return;

                if (!cadNo) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    toastr.warning("Please enter CAD No first.");
                    return;
                }
                e.preventDefault();
                e.stopImmediatePropagation();
                toastr.warning("Pasted images cannot include CAD No in the file name. Please use the file chooser to select a file that contains the CAD No (" + cadNo + ") in its name.");
            }, true);
        })();

        // Form submit handler - check area tolerance before saving
        $('form').on('submit', function(e) {
            var areaInput = $('.area');
            if (areaInput.length > 0) {
                var area = parseFloat(areaInput.val());
                const actualArea = parseFloat($('#areaActual').text());

                if (!isNaN(area) && !isNaN(actualArea) && actualArea > 0) {
                    const minArea = actualArea * 0.85;
                    const maxArea = actualArea * 1.15;

                    // If area is outside 15% tolerance, show confirmation
                    if (area < minArea || area > maxArea) {
                        var message = 'Area is outside the 15% tolerance range.\n';
                        message += 'Recommended Area: ' + actualArea + '\n';
                        message += 'Entered Area: ' + area + '\n';
                        message += 'Allowed Range: ' + minArea.toFixed(2) + ' to ' + maxArea.toFixed(2) + '\n\n';
                        message += 'Are you sure you want to save?';

                        if (!confirm(message)) {
                            e.preventDefault(); // Prevent form submission
                            return false;
                        }
                    }
                }
            }
        });


    </script>
@stop
