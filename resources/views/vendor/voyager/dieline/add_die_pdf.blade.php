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
          Add Die pdf
        </p>
        {!! showColorWingTag(@$pdf->customer->company_id) !!}
    @stop

    @section('content')
        <div class="page-content edit-add container-fluid">
            <div class="row">
                <div class="col-md-8 col-md-offset-2">
                    <div class="panel panel-bordered">
                        <!-- form start -->
                        <form action="{{ url("admin/add_diepdf/{$pdf->serial}") }}" method="POST"
                              enctype="multipart/form-data">
                            <input type="hidden" name="updatedie" value="1">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}

                            <div class="panel-body">


                                <legend>Basic Info CAD # {{ @$pdf->id }}</legend>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Customer Name:<span
                                                class="color">*</span></label>
                                        <select class="form-control select2" required name="customer_id"
                                               disabled>
                                            <option value="">Select Customer</option>
                                            @foreach($customers as $user)
                                                <option value="{{ $user->id }}"
                                                        @if($pdf->customer_id == $user->id) selected @endif>{{ $user->company_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Product Category:<span class="color">*</span></label>
                                        <select name="product_type" class="form-control" disabled>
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
                                        <select name="product" class="form-control product" disabled>
                                            <option value="">Please Select Product</option>
                                            @foreach($products as $product)
                                                <option data-dimension="{{ $product->dimension_name }}"
                                                        @if($product->id == $pdf->product) selected
                                                        @endif value="{{ $product->id }}">{{ $product->img_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Job Name:<span class="color">*</span></label>
                                        <input type="text" disabled class="form-control" value="{{ $pdf->name }}" required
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
                                                       style="text-transform: capitalize;">Dimension {{$singledim}}  (Inches)</label>
                                                <input type="text" readonly  class="form-control" id="dimensionInput0"
                                                       value="{{@$alldimval[$keydim]}}" placeholder="{{$singledim}}"
                                                       name="dimension[]">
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


                                    <legend style="margin-top: 20px">Area Info</legend>
                                    <div class="col-md-3">
                                        <div class="form-group">

                                            <label class="font-weight-bold" for="name">Cad No:<span class="color">*</span></label>
                                            <input type="text" pattern="^\d{1,6}(-\d{1})?$" @if(Auth::user()->hasRole('sales')) disabled @endif class="form-control" id="cadNoField" name="cad_no" value="{{ $pdf->cad_no }}" required>

                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label class="font-weight-bold" for="name">Area:<span
                                                    class="color">*</span></label>
                                            <input type="text" disabled class="form-control" value="{{ $pdf->area }}" required
                                                   name="area">
                                        </div>
                                    </div>
                                    <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6">
                                        <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire">
                                            <div class="col-md-6 ">

                                                <label class="font-weight-bold" for="name">Area Image:<span class="color">*</span></label>
                                            </div>

                                            <div class="col-sm-12" style="    display: flex;position: relative;">
                                                <div>
                                                    <input type='file'
                                                           accept="image/jpeg,image/jpg"
                                                          disabled required
                                                           class='' id=''
                                                           name=''>
                                                    <progress value='0' max='100' id='progressBar'></progress>
                                                </div>
                                                <img style="position: absolute; right: 5px; bottom: 2px;"
                                                     @if(isset($pdf->img)) src="{{$pdf->img}}" @else src=""
                                                     @endif    class="imgpreview" height="100%" width="30%">
                                                <input type='hidden' class='image-url-input verifyimages'
                                                       value="{{@$pdf->img}}"
                                                       name="img">


                                            </div>
                                            @if(isset($pdf->img))
                                                <input class="form-control form-control-sm input-file-link " readonly required
                                                       value="{{@$pdf->img}}">
                                            @endif
                                        </div>

                                    </div>
                                    @if($pdf->product_type == 2)

                                    <legend style="margin-top: 20px">DXF Info</legend>
                                    <div class="row">
                                        <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6">
                                            <div style="padding: 0px ;margin-bottom: 0px;" class="fire" id="fire">
                                                <div class="col-md-6">
                                                    <label class="font-weight-bold" for="name">DXF File 1:<span class="color">*</span></label>
                                                </div>
                                                <div class="col-sm-12" style="display: flex; position: relative;">
                                                    <div>
                                                        <input type='file' accept=".dxf"
                                                               id="dxfFile1"
                                                               disabled required
                                                               class='imageInputDXF'>
                                                        <progress value='0' max='100' id='progressBar1'></progress>
                                                    </div>
                                                    <input type='hidden' class='image-url-input verifyimages' value="{{@$pdf->dxf_file1}}" name="dxf_file1">
                                                </div>
                                                @if(isset($pdf->dxf_file1))
                                                    <input class="form-control form-control-sm" readonly required value="{{@$pdf->dxf_file1}}">
                                                @endif
                                            </div>

                                            <!-- Checkbox to show DXF File 2 -->
                                            <div class="col-md-12">
                                                <label><input type="checkbox" @if($pdf->dxf_file2!=null) checked @endif id="showDxfFile2Checkbox"> Show DXF File 2</label>
                                            </div>
                                        </div>

                                        <div style="padding: 0px; margin-bottom: 0px;@if($pdf->dxf_file2==null) display:none; @else display:block; @endif" class="col-md-6 col-sm-6 col-xs-6" id="dxfFile2Container" >
                                            <div style="padding: 0px ;margin-bottom: 0px;" class="fire" id="fire">
                                                <div class="col-md-6">
                                                    <label class="font-weight-bold" for="name">DXF File 2:<span class="color">*</span></label>
                                                </div>
                                                <div class="col-sm-12" style="display: flex; position: relative;">
                                                    <div>
                                                        <input type='file' accept=".dxf"
                                                               id="dxfFile2"
                                                               disabled
                                                               class='imageInputDXF'>
                                                        <progress value='0' max='100' id='progressBar2'></progress>
                                                    </div>
                                                    <input type='hidden' class='image-url-input verifyimages' value="{{@$pdf->dxf_file2}}" name="dxf_file2">
                                                </div>
                                                @if(isset($pdf->dxf_file2))
                                                    <input class="form-control form-control-sm" readonly required value="{{@$pdf->dxf_file2}}">
                                                @endif
                                            </div>
                                        </div>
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
                                                           @endif   name="sampleCheck" value="yes" >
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
                                <legend style="margin-top: 20px">PDF Artwok</legend>
                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-12 col-sm-12 col-xs-12">
                                    <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire" data-dir="dieline">
                                        <div class="col-md-12 ">

                                            <label class="font-weight-bold" for="name">PDF:<span class="color">*</span></label>
                                        </div>

                                        <div class="col-sm-12" style="    display: flex;position: relative;">
                                            <div>
                                                <input type='file'
                                                       accept="application/pdf"
                                                        required
                                                       class='imageInput firebase-upload-file' id='' 
                                                       name=''>
                                                <progress style="width: 100%; margin-top: 5px;" value='0' max='100' id='progressBar'></progress>
                                            </div>
                                            <input type="text" class="form-control file-text-input" placeholder="Or paste image here (Ctrl+V or Cmd+V)" autocomplete="off">
                                            <input type='hidden' class='image-url-input verifyimages'
                                                   value="{{@$pdf->file}}"
                                                   name="file">


                                        </div>

                                    </div>

                                </div>
                                <legend style="margin-top: 20px">Comments</legend>

                                <div class="col-md-12">
                                    {!! appendChat("App\Pdf",$pdf->id) !!}
                                </div>

                            </div>
{{--                            @dd('as');--}}

                            <div class="panel-footer">
                                <button type="submit"
                                        class="btn btn-primary save">{{ __('voyager::generic.save') }}</button>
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
        document.addEventListener('DOMContentLoaded', function() {
            const dxfFile2Container = document.getElementById('dxfFile2Container');
            const checkbox = document.getElementById('showDxfFile2Checkbox');

            // Initially show DXF File 2 if it already has a value
            // if (document.querySelector("input[name='dxf_file2']").value!="") {
            //     dxfFile2Container.style.display = 'block';
            //     checkbox.checked = true;
            // }

            // Toggle DXF File 2 visibility based on checkbox

            if(checkbox){
                checkbox.addEventListener('change', function() {
                    if (checkbox.checked) {
                        dxfFile2Container.style.display = 'block';
                    } else {
                        dxfFile2Container.style.display = 'none';
                    }
                });
            }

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
                                text: 'Dimension ' + value, // Label ka text
                                style: 'text-transform: capitalize;' // Inline style for capitalization
                            });

// Create the input field
                            var inputField = $('<input>', {
                                type: 'text',
                                class: 'form-control',
                                id: 'dimensionInput' + index,
                                placeholder: value,
                                name: 'dimension[]' // Optional, for form submission
                            });

// Append label and input field to the colDiv
                            colDiv.append(label).append(inputField);

// Append the colDiv to the main dimensionDiv
                            dimensionDiv.append(colDiv);

                        });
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
        });

    </script>
@stop
