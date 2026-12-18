<!DOCTYPE html>
<html lang="en">
<head>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/110/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/dxf-parser"></script>
</head>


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
            Show CAD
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
                                                disabled>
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
                                        <input type="text" disabled class="form-control" value="{{ $pdf->name }}"
                                               required
                                               name="job_name" @if(Auth::user()->hasRole('Designer')) readonly @endif>
                                    </div>
                                </div>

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
                                            <input type="text" readonly class="form-control" id="dimensionInput0"
                                                   value="{{@$alldimval[$keydim]}}" placeholder="{{$singledim}}"
                                                   name="dimension[]">
                                        </div>
                                    @endforeach
                                </div>
                                <legend style="margin-top: 20px">Area Info</legend>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Cad No:<span
                                                class="color">*</span></label>
                                        <input type="text" @if($pdf->approve_duplicate != 1) readonly @else onchange="handleCadNoInput(this)"
                                               @endif class="form-control" value="{{ $pdf->cad_no }}" required
                                               name="cad_no">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label class="font-weight-bold" for="name">Area:<span
                                                class="color">*</span></label>
                                        <input type="text" disabled class="form-control" value="{{ $pdf->area }}"
                                               required
                                               name="area">
                                    </div>
                                </div>
                                <div style="padding: 0px ;margin-bottom: 0px;" class="col-md-6 col-sm-6 col-xs-6">
                                    <div style="padding: 0px ;margin-bottom: 0px;" class=" fire" id="fire">
                                        <div class="col-md-6 ">

                                            <label class="font-weight-bold" for="name">Area Image:<span
                                                    class="color">*</span></label>
                                        </div>

                                        <div class="col-sm-12" style="    display: flex;position: relative;">
                                            <div>
                                                <input type='file'
                                                       accept="image/jpeg,image/jpg"  disabled required
                                                       class='imageInput' id=''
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
                                            <input class="form-control form-control-sm input-file-link " readonly
                                                   required
                                                   value="{{@$pdf->img}}">
                                        @endif
                                    </div>

                                </div>
                                @if($pdf->product_type==2)

                                    <legend style="margin-top: 20px">DXF Info</legend>

                                    <div style="display: flex">
                                        @for($i = 1; $i<=3;$i++)
                                            @php
                                                $dxfFileField = 'dxf_file' . $i;
                                                $dxfFileUrl = $pdf->$dxfFileField ?? null;
                                                $hasDxfFile = !empty($dxfFileUrl);
                                            @endphp
                                            <div class="col-md-6 parent" id="dxf-container-{{$i}}" style="{{ $hasDxfFile ? '' : 'display: none;' }}">
                                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                                    <label class="font-weight-bold" for="name" style="margin-bottom: 0;">DXF File {{$i}}:<span class="color">*</span></label>
                                                    @if($hasDxfFile)
                                                        <a href="{{ url("admin/download-dxf/{$pdf->serial}/{$i}") }}" 
                                                           class="btn btn-sm btn-primary" 
                                                           style="text-decoration: none; padding: 5px 10px; font-size: 12px;"
                                                           title="Download DXF File {{$i}}">
                                                            <i class="voyager-download"></i> Download DXF {{$i}}
                                                        </a>
                                                    @endif
                                                </div>
                                                <div id="viewer{{$i}}"></div>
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
                                                       @endif   disabled
                                                        name="sampleCheck" value="yes">
                                                Yes
                                            </label>
                                            <label>
                                                <input type="radio" @if($pdf->sampleCheck=="no") checked
                                                       @endif  disabled
                                                       name="sampleCheck" value="no">
                                                No
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <legend style="margin-top: 20px">Sample Info</legend>
                                <div class="col-md-12">

                                    <label class="font-weight-bold" for="name">PDF:<span class="color">*</span></label>

                                    @if(!empty($pdf->file))
                                        <iframe src="{{ asset($pdf->file) }}" style="width:100%; height:1000px;"
                                                frameborder="0"></iframe>
                                    @else
                                        <input class="form-control form-control-sm" readonly required
                                               value="No PDF Available">
                                    @endif


                                </div>


                                <legend style="margin-top: 20px">Comments</legend>

                                <div class="col-md-12">
                                    {!! appendChat("App\Pdf",$pdf->id) !!}
                                </div>

                            </div>


                        </form>
                        @if($pdf->send_to_dieline == 0 && checkUserRoles('sales','admin'))
                            <form action="{{ url('admin/pdfs/' . $pdf->serial . '/send_to_dieline') }}"
                                  method="post">
                                @csrf
                                <button type=submit" class="btn btn-info">Proceed to Dieline</button>
                            </form>
                        @elseif($pdf->send_to_dieline == 3 && $pdf->approve_duplicate == 1 && checkUserRoles('admin','dieline_supervisor'))
                            <form action="{{ url('admin/pdfs/' . $pdf->serial . '/approve-duplicate-cad-no') }}"
                                  method="post">
                                @csrf
                                <input type="hidden" name="cad_no" id="hiddenCadNo" value="{{$pdf->cad_no}}">
                                <button type=submit" class="btn btn-success">Approve</button>
                            </form>

                        @endif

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
        document.addEventListener('DOMContentLoaded', function () {
            const dxfFile2Container = document.getElementById('dxfFile2Container');
            const checkbox = document.getElementById('showDxfFile2Checkbox');
            if(checkbox){
                checkbox.addEventListener('change', function () {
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

        function handleCadNoInput(input){
            const hiddenCadNo = document.getElementById("hiddenCadNo")
            hiddenCadNo.value = input.value
        }

    </script>
    <script>
        // Firebase DXF file link
        const dxfFileUrl = "<?php echo $pdf->dxf_file1; ?>";
        const dxfFileUrl2 = "<?php echo $pdf->dxf_file2; ?>";
        const dxfFileUrl3 = "<?php echo $pdf->dxf_file3; ?>";
        const allDfxs = [dxfFileUrl,dxfFileUrl2,dxfFileUrl3]
        allDfxs.forEach((dxfFileUrl,index)=>{
            const num = index+1;
            const viewer = document.getElementById('viewer'+num)
            if(dxfFileUrl !== null && dxfFileUrl !== ""){
                console.log("dxfFileUrl",dxfFileUrl)
                fetch(dxfFileUrl)
                    .then(response => response.text())
                    .then(dxfData => {
                        const parser = new window.DxfParser();
                        const dxfParsed = parser.parseSync(dxfData);

                        // THREE.js Setup
                        const scene = new THREE.Scene();
                        const camera = new THREE.OrthographicCamera(-100, 100, 100, -100, 1, 1000);
                        camera.position.set(0, 0, 200);
                        camera.lookAt(0, 0, 0);

                        // Create the renderer with transparent background
                        const renderer = new THREE.WebGLRenderer({alpha: true}); // Enable transparency
                        viewer.appendChild(renderer.domElement);

                        // Set the background color to white
                        renderer.setClearColor(0xffffff, 1);  // White background

                        // Initialize min/max values for bounding box
                        let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;

                        // Scaling factor for making the DXF file appear smaller
                        const scaleFactor = 0.5; // Adjust this value to control the size (e.g., 0.5 makes it smaller)

                        // Add parsed DXF entities to the scene
                        dxfParsed.entities.forEach(entity => {
                            if (entity.type === 'LINE') {
                                const vertices = entity.vertices;

                                // Extract the color if available in the DXF entity (using default color if not found)
                                let color = 0x333333; // Darkened line color (dark gray)
                                if (entity.color) {
                                    if (entity.color === 16776960) {
                                        color = new THREE.Color(9268488); // Darker yellow
                                    } else if (entity.color === 65280) {
                                        color = new THREE.Color(4447616); // Green
                                    } else if (entity.color === 16711680) {
                                        color = new THREE.Color(16750135); // Red
                                    } else {
                                        color = new THREE.Color(entity.color); // Use the color from the DXF entity
                                    }
                                }

                                // Update min/max values for bounding box calculation
                                vertices.forEach(vertex => {
                                    minX = Math.min(minX, vertex.x);
                                    maxX = Math.max(maxX, vertex.x);
                                    minY = Math.min(minY, vertex.y);
                                    maxY = Math.max(maxY, vertex.y);
                                });

                                // Apply scaling to the vertices
                                const scaledVertices = entity.vertices.map(vertex => ({
                                    x: vertex.x * scaleFactor,
                                    y: vertex.y * scaleFactor,
                                }));

                                const geometry = new THREE.BufferGeometry();
                                const lineVertices = new Float32Array([
                                    scaledVertices[0].x, scaledVertices[0].y, 0,
                                    scaledVertices[1].x, scaledVertices[1].y, 0
                                ]);
                                geometry.setAttribute('position', new THREE.BufferAttribute(lineVertices, 3));

                                // Create line with the color from the DXF
                                const material = new THREE.LineBasicMaterial({
                                    color: color,
                                    linewidth: 2,  // Moderate line width
                                    opacity: 1
                                });
                                const line = new THREE.Line(geometry, material);
                                scene.add(line);
                            }
                        });

                        // Dynamically adjust the camera's view based on the bounding box
                        const padding = 10;  // Extra padding for better visibility
                        camera.left = (minX - padding) * scaleFactor;
                        camera.right = (maxX + padding) * scaleFactor;
                        camera.top = (maxY + padding) * scaleFactor;
                        camera.bottom = (minY - padding) * scaleFactor;
                        camera.updateProjectionMatrix();

                        // Adjust camera position
                        camera.position.set(0, 0, Math.max(maxX - minX, maxY - minY) * 1.5 * scaleFactor);  // Adjust Z position based on scale
                        camera.lookAt(0, 0, 0);

                        // Set the initial renderer size based on the bounding box
                        const width = (maxX - minX + 2 * padding) * scaleFactor;
                        const height = (maxY - minY + 2 * padding) * scaleFactor;
                        renderer.setSize(width, height);

                        // Render the scene
                        renderer.render(scene, camera);

                        // Function to capture the scene as a PNG image (if needed)
                        // Note: Download button for DXF is already in the HTML above

                        // Window resize handling
                        window.addEventListener('resize', () => {
                            renderer.setSize(window.innerWidth, window.innerHeight);
                            camera.aspect = window.innerWidth / window.innerHeight;
                            camera.updateProjectionMatrix();
                            renderer.render(scene, camera);
                        });
                    })
                    .catch(error => console.error('Error loading DXF:', error));
            }else{

                console.log("not found",dxfFileUrl)
viewer?.closest?.(".parent")?.remove()
            }
        })

        // Fetch DXF file from Firebase





    </script>


@stop
