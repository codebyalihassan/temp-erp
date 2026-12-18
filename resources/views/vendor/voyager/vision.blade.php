{{--<!DOCTYPE html>--}}
{{--<html lang="en">--}}
{{--<head>--}}
{{--    <meta charset="UTF-8">--}}
{{--    <meta name="viewport" content="width=device-width, initial-scale=1.0">--}}
{{--    <meta name="csrf-token" content="{{ csrf_token() }}">--}}
{{--    <title>File Upload to Firebase</title>--}}
{{--    <style>--}}
{{--        .imageContainer {--}}
{{--            position: relative;--}}
{{--            display: inline-block;--}}

{{--            height: 900px;--}}
{{--            width: 900px;--}}
{{--            overflow: auto; /* This will enable scroll bars when content overflows */--}}
{{--            border: 1px solid #d5d5d5; /* Just for visualization */--}}

{{--        }--}}
{{--        .imageContainer::-webkit-scrollbar {--}}
{{--            width: 10px;--}}
{{--            height: 10px;--}}
{{--        }--}}

{{--        /* Track */--}}
{{--        .imageContainer::-webkit-scrollbar-track {--}}
{{--            background: #f1f1f1;--}}
{{--        }--}}

{{--        /* Handle */--}}
{{--        .imageContainer::-webkit-scrollbar-thumb {--}}
{{--            background: #888;--}}
{{--        }--}}

{{--        /* Handle on hover */--}}
{{--        .imageContainer::-webkit-scrollbar-thumb:hover {--}}
{{--            background: #555;--}}
{{--        }--}}


{{--        .highlightInput {--}}
{{--            position: absolute;--}}
{{--            border: 2px solid transparent; /* Start with transparent border */--}}
{{--            border-radius: 5px;--}}
{{--            background: transparent;--}}
{{--            animation: highlightAnimation 2s ease-in-out infinite alternate; /* Apply animation */--}}
{{--        }--}}

{{--        .tooltip {--}}
{{--            visibility: hidden;--}}
{{--            position: absolute;--}}
{{--            background-color: black;--}}
{{--            color: white;--}}
{{--            padding: 5px;--}}
{{--            border-radius: 3px;--}}
{{--            z-index: 1;--}}
{{--        }--}}

{{--        .highlightInput {--}}
{{--            /*position: relative;*/--}}
{{--        }--}}

{{--        .highlightInput:hover + .tooltip {--}}
{{--            visibility: visible;--}}
{{--        }--}}

{{--        @keyframes highlightAnimation {--}}
{{--            0% {--}}
{{--                border-color: #d504d5;--}}
{{--                /*border-color: transparent; !* Start with transparent border *!*/--}}
{{--            }--}}
{{--            20% {--}}
{{--                border-color: #d504d5;; /* Change border color to red halfway through the animation */--}}
{{--            }--}}

{{--            45% {--}}
{{--                border-color: #d504d5; /* Change border color to red halfway through the animation */--}}
{{--            }--}}
{{--            100% {--}}
{{--                border-color: #d504d5;--}}
{{--                /*border-color: transparent; !* End with transparent border *!*/--}}
{{--            }--}}
{{--        }--}}

{{--        textarea {--}}
{{--            width: 30vw !important;--}}
{{--        }--}}
{{--        textarea::-webkit-scrollbar {--}}
{{--            width: 10px;--}}
{{--        }--}}
{{--        textarea::-webkit-scrollbar-track {--}}
{{--            -webkit-box-shadow: inset 0 0 6px rgba(0,0,0,0.3);--}}
{{--        }--}}
{{--        textarea::-webkit-scrollbar-thumb {--}}
{{--            background-color: darkgrey;--}}
{{--            outline: 1px solid slategrey;--}}
{{--        }--}}
{{--        @keyframes alert-beta {--}}
{{--            0% {--}}
{{--                opacity: 0;--}}
{{--            }--}}
{{--            100% {--}}
{{--                opacity: 1;--}}
{{--            }--}}
{{--        }--}}

{{--        .alert-beta {--}}
{{--            animation: fadeIn 2s ease-in-out infinite; /* Adjust the duration as needed */--}}

{{--        }--}}
{{--    </style>--}}
{{--</head>--}}
{{--<body>--}}
{{--<h4 class="alert-beta" style="text-align: center">Welcome to Our Beta Spell Checker: Expect Potential Errors</h4>--}}
{{--<h1>Upload For Spell Check</h1>--}}
{{--<span id="appendablediv">--}}

{{--</span>--}}

{{--<br>--}}
{{--<button id="append_image">Append Andother Image</button>--}}
{{--<span id="htmltoappend" style="display: none">--}}
{{--    <span class="single-uploader">--}}
{{--        <div style="display: flex; gap: 20px">--}}
{{--            <br>--}}
{{--            <div class="" style="display: flex; flex-direction: column; gap: 0px">--}}

{{--        <input type="file" class="fileInput"><br><br>--}}
{{--        <button class="upload-btn">Upload File</button>--}}
{{--        <br>--}}
{{--        <span style="font-weight: 600">UPLOADING..</span> <span style="font-weight: bolder" class="progress"></span>--}}
{{--        <br>--}}

{{--        <div class="tooltip"></div>--}}
{{--        <textarea style="background-color: #e8f1f1;color: black;font-weight: bold"--}}
{{--                  class="extractedtext-div" rows="20"> </textarea>--}}
{{--    </div>--}}
{{--    <div class="">--}}
{{--        <div class="imageContainer" >--}}
{{--            <img class="uploadedimg" src="" height="" width="">--}}
{{--        </div>--}}
{{--    </div>--}}

{{--</div>--}}
{{--         </span>--}}
{{--</span>--}}
{{--</body>--}}
{{--</html>--}}

{{--<!-- Add Firebase SDK -->--}}
{{--<script src="https://www.gstatic.com/firebasejs/8.7.0/firebase-app.js"></script>--}}
{{--<script src="https://www.gstatic.com/firebasejs/8.7.0/firebase-storage.js"></script>--}}
{{--<script src="https://code.jquery.com/jquery-3.7.1.slim.min.js"--}}
{{--        integrity="sha256-kmHvs0B+OpCW5GVHUNjv9rOmY0IvSIRcf7zGUDTDQM8=" crossorigin="anonymous"></script>--}}
{{--<script>--}}
{{--    var tooltip ;--}}
{{--    $(document).ready(function () {--}}
{{--        var html_toappend = $('#htmltoappend').html();--}}
{{--        $('#appendablediv').append(html_toappend)--}}
{{--         // tooltip = document.getElementsByClassName('tooltip');--}}
{{--    })--}}
{{--    $(document).on('click', '#append_image', function () {--}}
{{--        var html_toappend = $('#htmltoappend').html();--}}
{{--        $('#appendablediv').append(html_toappend)--}}
{{--    })--}}


{{--//     $(document).on('mouseover','.highlightInput',function (event){--}}
{{--//--}}
{{--//             const actionValue = $(this).attr('data-action');--}}
{{--// console.log(tooltip)--}}
{{--//             // Set tooltip content--}}
{{--//             tooltip[0].text(actionValue)--}}
{{--//--}}
{{--//             // Calculate mouse position--}}
{{--//             const mouseX = event.clientX;--}}
{{--//             const mouseY = event.clientY;--}}
{{--//--}}
{{--//             // Set tooltip position--}}
{{--//             tooltip.style.top = (mouseY + 10) + 'px'; // Adjust the tooltip top position--}}
{{--//             tooltip.style.left = (mouseX + 10) + 'px'; // Adjust the tooltip left position--}}
{{--//             tooltip.style.visibility = 'visible';--}}
{{--//--}}
{{--//     })--}}

{{--    // document.addEventListener('DOMContentLoaded', function () {--}}
{{--    //--}}
{{--    //     const inputContainer = document.getElementsByClassName('imageContainer');--}}
{{--    //     const tooltip = document.getElementsByClassName('tooltip');--}}
{{--    //--}}
{{--    //     // Add event listener to the parent container--}}
{{--    //     inputContainer.addEventListener('mouseover', function (event) {--}}
{{--    //         // Check if the mouseover event is triggered by an element with class 'highlightInput'--}}
{{--    //         if (event.target.classList.contains('highlightInput')) {--}}
{{--    //             const actionValue = event.target.getAttribute('data-action');--}}
{{--    //--}}
{{--    //             // Set tooltip content--}}
{{--    //             tooltip.textContent = actionValue;--}}
{{--    //--}}
{{--    //             // Calculate mouse position--}}
{{--    //             const mouseX = event.clientX;--}}
{{--    //             const mouseY = event.clientY;--}}
{{--    //--}}
{{--    //             // Set tooltip position--}}
{{--    //             tooltip.style.top = (mouseY + 10) + 'px'; // Adjust the tooltip top position--}}
{{--    //             tooltip.style.left = (mouseX + 10) + 'px'; // Adjust the tooltip left position--}}
{{--    //             tooltip.style.visibility = 'visible';--}}
{{--    //         }--}}
{{--    //     });--}}
{{--    //--}}
{{--    //--}}
{{--    //--}}
{{--    //     // Add event listener to hide the tooltip on mouseout--}}
{{--    //     inputContainer.addEventListener('mouseout', function (event) {--}}
{{--    //         tooltip.style.visibility = 'hidden';--}}
{{--    //     });--}}
{{--    // });--}}
{{--    // Your Firebase configuration--}}

{{--    const firebaseConfig = {--}}
{{--        apiKey: "AIzaSyC0OKAlTcvgO0yp6HK4WOMwgLU71lhB59A",--}}
{{--        authDomain: "print247-8124b.firebaseapp.com",--}}
{{--        projectId: "print247-8124b",--}}
{{--        storageBucket: "print247-8124b.appspot.com",--}}
{{--        messagingSenderId: "759785707975",--}}
{{--        appId: "1:759785707975:web:dc0d80d260a75b0f2a21e2"--}}
{{--    };--}}
{{--    // Initialize Firebase--}}
{{--    firebase.initializeApp(firebaseConfig);--}}
{{--    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');--}}
{{--    var bounds;--}}
{{--    var words;--}}


{{--    $(document).on('click', '.upload-btn', function () {--}}
{{--        let file_input = $(this).closest('.single-uploader').find('.fileInput')--}}
{{--        uploadFile(file_input);--}}
{{--    })--}}

{{--    // Function to handle file upload--}}
{{--    function uploadFile(fileInput) {--}}

{{--        var file = fileInput[0].files[0];--}}
{{--        var storageRef = firebase.storage().ref('uploads/vision/artworkspellcheck/' + file.name);--}}
{{--        var uploadTask = storageRef.put(file);--}}
{{--        const img = fileInput.closest('.single-uploader').find('.uploadedimg');--}}

{{--        const highlightInputs = fileInput.closest('.single-uploader').find('.highlightInput');--}}

{{--// Remove each element one by one--}}
{{--        highlightInputs.each(function (key,val) {--}}
{{--            val.remove();--}}
{{--        });--}}

{{--        uploadTask.on('state_changed',--}}
{{--            function (snapshot) {--}}
{{--                // Handle progress--}}
{{--                var progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;--}}
{{--                console.log('Upload is ' + progress + '% done');--}}
{{--                fileInput.closest('.single-uploader').find('.progress').text(progress);--}}


{{--            },--}}
{{--            function (error) {--}}
{{--                // Handle errors--}}
{{--                console.error('Upload failed:', error);--}}
{{--            },--}}
{{--            function () {--}}
{{--                // Handle successful upload--}}
{{--                console.log('Upload successful');--}}
{{--                // Get the URL of the uploaded image--}}
{{--                uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {--}}
{{--                    const img_inst = new Image();--}}
{{--                    img_inst.src = downloadURL;--}}
{{--                    img_inst.onload = () => {--}}
{{--                        const width = img.naturalWidth;--}}
{{--                        const height = img.naturalHeight;--}}
{{--                        img.attr('height', height);--}}
{{--                        img.attr('width', width);--}}


{{--                    };--}}


{{--                    var image = fileInput.closest('.single-uploader').find('.uploadedimg');--}}


{{--                    // Set the src attribute of the image--}}
{{--                    image.attr('src', downloadURL)--}}

{{--                    var extractionURL = '/admin/visionapi/textextraction';--}}

{{--                    // Prepare the data to send in the POST request body--}}
{{--                    var postData = {--}}
{{--                        imageURL: downloadURL--}}
{{--                    };--}}

{{--                    // Make the AJAX POST request--}}
{{--                    fetch(extractionURL, {--}}
{{--                        method: 'POST',--}}
{{--                        headers: {--}}
{{--                            'Content-Type': 'application/json',--}}
{{--                            'X-CSRF-TOKEN': csrfToken // Include the CSRF token in the request header--}}
{{--                        },--}}
{{--                        body: JSON.stringify(postData)--}}
{{--                    })--}}
{{--                        .then(response => response.text())--}}
{{--                        .then(data => {--}}

{{--                            // var responseObject = JSON.parse(data);--}}
{{--                            var jsonObject = JSON.parse(data);--}}
{{--                            if (jsonObject.data === true) {--}}


{{--                                var textelement = fileInput.closest('.single-uploader').find('.extractedtext-div');--}}


{{--                                bounds = JSON.parse(jsonObject.bounds);--}}
{{--                                words = JSON.parse(jsonObject.words);--}}

{{--                                const imageContainer = fileInput.closest('.single-uploader').find('.imageContainer');--}}
{{--                                console.log(imageContainer)--}}


{{--                                for (const boxName in bounds) {--}}

{{--                                    var indexloop = parseInt(boxName.charAt(0));--}}
{{--                                    let index = boxName.indexOf('&');--}}
{{--                                    let str;--}}
{{--                                    let spell_value;--}}
{{--                                    let suggestions;--}}

{{--                                    if (index !== -1) {--}}
{{--                                        str = boxName.substring(index + 1); // Extract substring after '&'--}}
{{--                                    }--}}

{{--                                    if (indexloop != 0) {--}}


{{--                                        suggestions = bounds[boxName]['suggestions'];--}}
{{--                                        spell_value = bounds[boxName]['spell_check'];--}}
{{--                                        delete bounds[boxName].suggestions;--}}
{{--                                        delete bounds[boxName].spell_check;--}}
{{--                                        const valuesArray = Object.values(bounds[boxName]);--}}


{{--                                        const boxCoords = valuesArray.map(coord => {--}}
{{--                                            const [x, y] = coord.substring(1, coord.length - 1).split(',').map(Number);--}}
{{--                                            return {x, y};--}}
{{--                                        });--}}

{{--                                        if (spell_value != 1) {--}}
{{--                                            console.log(suggestions)--}}

{{--                                            // Create input element--}}
{{--                                            const inputBox = document.createElement('input');--}}
{{--                                            inputBox.type = 'text';--}}
{{--                                            inputBox.className = 'highlightInput';--}}
{{--                                            // inputBox.value = str;--}}
{{--                                            inputBox.setAttribute('data-action', suggestions);--}}

{{--                                            // Apply styles--}}
{{--                                            // inputBox.style.position = 'absolute';--}}
{{--                                            inputBox.style.left = boxCoords[0].x + 'px';--}}
{{--                                            inputBox.style.top = boxCoords[0].y + 'px';--}}
{{--                                            inputBox.style.width = (boxCoords[1].x - boxCoords[0].x) + 'px';--}}
{{--                                            inputBox.style.height = (boxCoords[2].y - boxCoords[0].y) + 'px';--}}
{{--                                            // inputBox.style.border = '1px solid red';--}}
{{--                                            // inputBox.style.background = 'transparent';--}}
{{--                                            // inputBox.style.animation = 'highlightAnimation 2s ease-in-out infinite alternate';--}}


{{--                                            // Append input element to imageContainer--}}

{{--                                            imageContainer.append(inputBox);--}}
{{--                                        }--}}

{{--                                    }--}}
{{--                                }--}}

{{--                                // Update the text content of the div with the extracted text--}}
{{--                                textelement.text(jsonObject.text)--}}
{{--                                // allres.textContent = JSON.stringify(responseObject.response);--}}


{{--                            } else {--}}
{{--                                var textelement = fileInput.closest('.single-uploader').find('.extractedtext-div');--}}
{{--                                textelement.text(jsonObject.message);--}}
{{--                            }--}}


{{--                            // Handle the extracted text as needed--}}
{{--                        })--}}
{{--                        .catch(error => {--}}
{{--                            console.error('Error extracting text:', error);--}}
{{--                        });--}}
{{--                });--}}
{{--            }--}}
{{--        );--}}
{{--    }--}}

{{--</script>--}}


@extends('voyager::master')

@php
    //    @$spell_check=new App\SpellChecker();

@endphp
{{--@can('browse',@$spell_check)--}}

@section('page_header')
    <style>
        .imageContainer {
            position: relative;
            display: inline-block;
            height: 900px;
            width: 900px;
            overflow: auto; /* This will enable scroll bars when content overflows */
            border: 1px solid #d5d5d5; /* Just for visualization */
            cursor: grab;

        }


        .img-area {
            zoom: 40%;
        }

        .imageContainer::-webkit-scrollbar {
            width: 10px;
            height: 10px;
        }

        /* Track */
        .imageContainer::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        /* Handle */
        .imageContainer::-webkit-scrollbar-thumb {
            background: #888;
        }

        /* Handle on hover */
        .imageContainer::-webkit-scrollbar-thumb:hover {
            background: #555;
        }


        .highlightInput {
            position: absolute;
            border: 2px solid transparent; /* Start with transparent border */
            border-radius: 5px;
            background: transparent;
            animation: highlightAnimation 2s ease-in-out infinite alternate; /* Apply animation */
        }

        .tooltip {
            visibility: hidden;
            position: absolute;
            background-color: black;
            color: white;
            padding: 5px;
            border-radius: 3px;
            z-index: 1;
        }

        .highlightInput {
            /*position: relative;*/
        }

        .highlightInput:hover + .tooltip {
            visibility: visible;
        }

        @keyframes highlightAnimation {
            0% {
                border-color: #d504d5;
                /*border-color: transparent; !* Start with transparent border *!*/
            }
            20% {
                border-color: #d504d5;; /* Change border color to red halfway through the animation */
            }

            45% {
                border-color: #d504d5; /* Change border color to red halfway through the animation */
            }
            100% {
                border-color: #d504d5;
                /*border-color: transparent; !* End with transparent border *!*/
            }
        }

        textarea {
            width: 30vw !important;
        }

        textarea::-webkit-scrollbar {
            width: 10px;
        }

        textarea::-webkit-scrollbar-track {
            -webkit-box-shadow: inset 0 0 6px rgba(0, 0, 0, 0.3);
        }

        textarea::-webkit-scrollbar-thumb {
            background-color: darkgrey;
            outline: 1px solid slategrey;
        }

        @keyframes alert-beta {
            0% {
                opacity: 0;
            }
            100% {
                opacity: 1;
            }
        }

        .alert-beta {
            animation: fadeIn 2s ease-in-out infinite; /* Adjust the duration as needed */

        }




        .range-container {
            width: 40%;
            /*margin: 50px auto;*/
        }
        .range-slider {
            -webkit-appearance: none;
            width: 100%;
            height: 15px;
            background: #d3d3d3;
            outline: none;
            border-radius: 10px;
            overflow: hidden;
        }
        .range-slider::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 25px;
            height: 25px;
            background: #4CAF50;
            cursor: pointer;
            border-radius: 50%;
        }
        .range-slider::-moz-range-thumb {
            width: 25px;
            height: 25px;
            background: #4CAF50;
            cursor: pointer;
            border-radius: 50%;
        }
        .range-value {
            text-align: center;
            margin-top: 10px;
        }
    </style>
    <div class="container-fluid">
        <div class="row" style="padding-bottom: 0px">
            <div class="col-md-7" style="margin-bottom: 0px">

                <p class="page-title">
                    <i class="voyager-news"></i>
                    Spell Checker
                </p>

            </div>
            <div class="col-md-5" style="margin-bottom: 0px">
                @if ($message = Session::get('info'))
                    <div class="alert alert-success alert-block" style="opacity: 0.7">
                        <button type="button" class="close" style="right: -19px;top: -16px;" data-dismiss="alert">
                            ×
                        </button>
                        <strong>{{ $message }}</strong>
                    </div>
                @endif
            </div>
        </div>

    </div>
@stop

@section('content')
    <h4 class="alert-beta" style="text-align: center">A new system is being deployed; errors and exceptions are
        anticipated.</h4>
    {{--        <h1>Upload For Spell Check</h1>--}}
    <span id="appendablediv"></span>
    <br>
    <button id="append_image">Append Andother Image</button>
    <span id="htmltoappend" style="display: none">
    <span class="single-uploader">
        <div style="display: flex; gap: 20px">
            <br>
            <div class="" style="display: flex; flex-direction: column; gap: 0px">
                <label>File <input type="checkbox" class="filetype"></label>



        <input type="file" class="fileInput"><br>
        <button class="upload-btn">Upload File</button>
        <br>
        <span style="font-weight: 600">UPLOADING..</span> <span style="font-weight: bolder" class="progress"></span>
        <br>
        <textarea style="background-color: #e8f1f1;color: black;font-weight: bold"
                  class="extractedtext-div" rows="20"> </textarea>
                <div class="tooltip"></div>
    </div>
    <div class="">
        <div class="imageContainer  ">



                    <img class="uploadedimg img-area "
                         src="https://firebasestorage.googleapis.com/v0/b/print247-8124b.appspot.com/o/uploads%2Fvision%2Fartworkspellcheck%2FSpelling%20Check%20(1)-01.jpg?alt=media&token=57c6bbd0-3b68-4745-8357-b1d88c55db57"
                         height="" width="">

        </div>
         <div class="range-container">
    <input type="range" min="0" max="200" value="40" class="zoom-slider">
    <div class="range-value">Value: <span id="rangeOutput">40</span></div>
  </div>
    </div>

</div>
         </span>
</span>

@stop

{{--@else--}}
{{--    @include('vendor.voyager.errors.authenticate_error')--}}

{{--@endcan--}}

@section('javascript')

    <script>


        var tooltip;


        $(document).ready(function () {
            var html_toappend = $('#htmltoappend').html();
            $('#appendablediv').append(html_toappend)
            // tooltip = document.getElementsByClassName('tooltip');
            const bounds = {
                "1&DIELINE": {
                    "0": "(1093,77)",
                    "1": "(1236,77)",
                    "2": "(1236,105)",
                    "3": "(1093,105)",
                    "suggestions": [
                        "dyeline"
                    ],
                    "spell_check": 0
                },
                "2&GUIDE": {
                    "0": "(1249,77)",
                    "1": "(1366,77)",
                    "2": "(1366,105)",
                    "3": "(1249,105)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "3&SEAL": {
                    "0": "(1167,147)",
                    "1": "(1245,147)",
                    "2": "(1245,173)",
                    "3": "(1167,173)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "4&AREA": {
                    "0": "(1254,147)",
                    "1": "(1339,147)",
                    "2": "(1339,173)",
                    "3": "(1254,173)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "5&TEAR": {
                    "0": "(671,220)",
                    "1": "(752,220)",
                    "2": "(752,245)",
                    "3": "(671,245)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "6&NOTCH": {
                    "0": "(760,220)",
                    "1": "(870,220)",
                    "2": "(870,245)",
                    "3": "(760,245)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "7&HANG": {
                    "0": "(1174,217)",
                    "1": "(1270,216)",
                    "2": "(1270,244)",
                    "3": "(1174,245)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "8&HOLE": {
                    "0": "(1278,216)",
                    "1": "(1366,215)",
                    "2": "(1366,243)",
                    "3": "(1278,244)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "9&DIMENSIONS": {
                    "0": "(1597,215)",
                    "1": "(1798,214)",
                    "2": "(1798,240)",
                    "3": "(1597,241)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "10&Note": {
                    "0": "(767,279)",
                    "1": "(854,279)",
                    "2": "(854,316)",
                    "3": "(767,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "12&This": {
                    "0": "(873,279)",
                    "1": "(950,279)",
                    "2": "(950,316)",
                    "3": "(873,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "13&file": {
                    "0": "(957,279)",
                    "1": "(1016,279)",
                    "2": "(1016,316)",
                    "3": "(957,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "15&only": {
                    "0": "(1063,279)",
                    "1": "(1142,279)",
                    "2": "(1142,316)",
                    "3": "(1063,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "16&supported": {
                    "0": "(1154,279)",
                    "1": "(1344,279)",
                    "2": "(1344,316)",
                    "3": "(1154,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "17&with": {
                    "0": "(1357,279)",
                    "1": "(1437,279)",
                    "2": "(1437,316)",
                    "3": "(1357,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "18&Adobe": {
                    "0": "(1448,279)",
                    "1": "(1570,279)",
                    "2": "(1570,316)",
                    "3": "(1448,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "19&Illustrator": {
                    "0": "(1581,279)",
                    "1": "(1764,279)",
                    "2": "(1764,316)",
                    "3": "(1581,316)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "20&CUT": {
                    "0": "(719,144)",
                    "1": "(785,145)",
                    "2": "(785,170)",
                    "3": "(719,169)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "21&LINE": {
                    "0": "(795,144)",
                    "1": "(865,145)",
                    "2": "(865,171)",
                    "3": "(795,170)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "26&ZIPPER": {
                    "0": "(1698,145)",
                    "1": "(1809,145)",
                    "2": "(1809,170)",
                    "3": "(1698,170)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "31&PENK": {
                    "0": "(1546,1076)",
                    "1": "(1683,1076)",
                    "2": "(1683,1121)",
                    "3": "(1546,1121)",
                    "suggestions": [
                        "pen",
                        "pens",
                        "peck",
                        "pink",
                        "peak",
                        "peng",
                        "peek",
                        "pent",
                        "punk",
                        "perk"
                    ],
                    "spell_check": 0
                },
                "32&LEMUNADE": {
                    "0": "(1471,1146)",
                    "1": "(1753,1146)",
                    "2": "(1753,1191)",
                    "3": "(1471,1191)",
                    "suggestions": [
                        "lemonade"
                    ],
                    "spell_check": 0
                },
                "33&EXTRUCT": {
                    "0": "(1500,1215)",
                    "1": "(1729,1215)",
                    "2": "(1729,1261)",
                    "3": "(1500,1261)",
                    "suggestions": [
                        "extract"
                    ],
                    "spell_check": 0
                },
                "34&WARNENG": {
                    "0": "(1453,1332)",
                    "1": "(1543,1332)",
                    "2": "(1543,1345)",
                    "3": "(1453,1345)",
                    "suggestions": [
                        "warning"
                    ],
                    "spell_check": 0
                },
                "37&not": {
                    "0": "(1484,1350)",
                    "1": "(1510,1350)",
                    "2": "(1510,1365)",
                    "3": "(1484,1365)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "38&drive": {
                    "0": "(1515,1350)",
                    "1": "(1556,1350)",
                    "2": "(1556,1365)",
                    "3": "(1515,1365)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "40&opirate": {
                    "0": "(1585,1350)",
                    "1": "(1642,1350)",
                    "2": "(1642,1365)",
                    "3": "(1585,1365)",
                    "suggestions": [
                        "opiate",
                        "operate",
                        "pirate"
                    ],
                    "spell_check": 0
                },
                "41&heavy": {
                    "0": "(1649,1350)",
                    "1": "(1699,1350)",
                    "2": "(1699,1365)",
                    "3": "(1649,1365)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "42&equipmant": {
                    "0": "(1454,1366)",
                    "1": "(1542,1365)",
                    "2": "(1542,1381)",
                    "3": "(1454,1382)",
                    "suggestions": [
                        "equipment"
                    ],
                    "spell_check": 0
                },
                "45&not": {
                    "0": "(1582,1365)",
                    "1": "(1607,1365)",
                    "2": "(1607,1381)",
                    "3": "(1582,1381)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "46&use": {
                    "0": "(1614,1365)",
                    "1": "(1642,1365)",
                    "2": "(1642,1380)",
                    "3": "(1614,1380)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "47&while": {
                    "0": "(1649,1365)",
                    "1": "(1693,1365)",
                    "2": "(1693,1380)",
                    "3": "(1649,1380)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "48&pregnant": {
                    "0": "(1454,1384)",
                    "1": "(1530,1383)",
                    "2": "(1530,1399)",
                    "3": "(1454,1400)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "50&breastfeeding": {
                    "0": "(1558,1383)",
                    "1": "(1668,1382)",
                    "2": "(1668,1398)",
                    "3": "(1558,1399)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "52&Productd": {
                    "0": "(1455,1400)",
                    "1": "(1527,1400)",
                    "2": "(1527,1415)",
                    "3": "(1455,1415)",
                    "suggestions": [
                        "products",
                        "produced",
                        "product"
                    ],
                    "spell_check": 0
                },
                "53&may": {
                    "0": "(1536,1400)",
                    "1": "(1569,1400)",
                    "2": "(1569,1415)",
                    "3": "(1536,1415)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "54&only": {
                    "0": "(1576,1400)",
                    "1": "(1610,1400)",
                    "2": "(1610,1415)",
                    "3": "(1576,1415)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "56&possessed": {
                    "0": "(1643,1400)",
                    "1": "(1730,1400)",
                    "2": "(1730,1416)",
                    "3": "(1643,1416)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "58&consumed": {
                    "0": "(1477,1415)",
                    "1": "(1561,1416)",
                    "2": "(1561,1433)",
                    "3": "(1477,1432)",
                    "suggestions": null,
                    "spell_check": 1
                },
                "60&persun": {
                    "0": "(1594,1416)",
                    "1": "(1649,1416)",
                    "2": "(1649,1433)",
                    "3": "(1594,1433)",
                    "suggestions": [
                        "person"
                    ],
                    "spell_check": 0
                }
            };


            for (const boxName in bounds) {

                var indexloop = parseInt(boxName.charAt(0));
                let index = boxName.indexOf('&');
                let str;
                let spell_value;
                let suggestions;

                if (index !== -1) {
                    str = boxName.substring(index + 1); // Extract substring after '&'
                }

                if (indexloop != 0) {


                    suggestions = bounds[boxName]['suggestions'];
                    spell_value = bounds[boxName]['spell_check'];
                    delete bounds[boxName].suggestions;
                    delete bounds[boxName].spell_check;
                    const valuesArray = Object.values(bounds[boxName]);


                    const boxCoords = valuesArray.map(coord => {
                        const [x, y] = coord.substring(1, coord.length - 1).split(',').map(Number);
                        return {x, y};
                    });

                    if (spell_value != 1) {
                        console.log(suggestions)

                        // Create input element
                        const inputBox = document.createElement('input');
                        inputBox.type = 'text';
                        inputBox.classList.add('highlightInput', 'img-area');
                        // inputBox.classList.add('highlightInput');
                        // inputBox.value = str;
                        inputBox.setAttribute('data-action', suggestions);

                        // Apply styles
                        // inputBox.style.position = 'absolute';
                        inputBox.style.left = boxCoords[0].x + 'px';
                        inputBox.style.top = boxCoords[0].y + 'px';
                        inputBox.style.width = (boxCoords[1].x - boxCoords[0].x) + 'px';
                        inputBox.style.height = (boxCoords[2].y - boxCoords[0].y) + 'px';
                        // inputBox.style.border = '1px solid red';
                        // inputBox.style.background = 'transparent';
                        // inputBox.style.animation = 'highlightAnimation 2s ease-in-out infinite alternate';


                        // Append input element to imageContainer
                        let imageContainer = $('.imageContainer');
                        imageContainer.append(inputBox);
                    }

                }
            }


        })



        $(document).on('change','.zoom-slider',function(){
            let zoom_val=$(this).val()+"%";
            $(this).closest('.single-uploader').find('.img-area').css('zoom',zoom_val)
            console.log($(this).closest('.single-uploader').find('#rangeOutput'))
            $(this).closest('.single-uploader').find('#rangeOutput').text(zoom_val)
        })



        $(document).on('click', '#append_image', function () {

            var html_toappend = $('#htmltoappend').html();
            $('#appendablediv').append(html_toappend)
        })


        // $(document).on('mouseover','.highlightInput',function (event){
        //
        //             const actionValue = $(this).attr('data-action');
        // console.log(tooltip)
        //             // Set tooltip content
        //             tooltip[0].text(actionValue)
        //
        //             // Calculate mouse position
        //             const mouseX = event.clientX;
        //             const mouseY = event.clientY;
        //
        //             // Set tooltip position
        //             tooltip.style.top = (mouseY + 10) + 'px'; // Adjust the tooltip top position
        //             tooltip.style.left = (mouseX + 10) + 'px'; // Adjust the tooltip left position
        //             tooltip.style.visibility = 'visible';
        //
        //     })

        // document.addEventListener('DOMContentLoaded', function () {
        //
        //     const inputContainer = document.getElementsByClassName('imageContainer');
        //     const tooltip = document.getElementsByClassName('tooltip');
        //
        //     // Add event listener to the parent container
        //     inputContainer.addEventListener('mouseover', function (event) {
        //         // Check if the mouseover event is triggered by an element with class 'highlightInput'
        //         if (event.target.classList.contains('highlightInput')) {
        //             const actionValue = event.target.getAttribute('data-action');
        //
        //             // Set tooltip content
        //             tooltip.textContent = actionValue;
        //
        //             // Calculate mouse position
        //             const mouseX = event.clientX;
        //             const mouseY = event.clientY;
        //
        //             // Set tooltip position
        //             tooltip.style.top = (mouseY + 10) + 'px'; // Adjust the tooltip top position
        //             tooltip.style.left = (mouseX + 10) + 'px'; // Adjust the tooltip left position
        //             tooltip.style.visibility = 'visible';
        //         }
        //     });
        //
        //
        //
        //     // Add event listener to hide the tooltip on mouseout
        //     inputContainer.addEventListener('mouseout', function (event) {
        //         tooltip.style.visibility = 'hidden';
        //     });
        // });
        // Your Firebase configuration


        // const firebaseConfigspellcheck = {
        //     apiKey: "AIzaSyC0OKAlTcvgO0yp6HK4WOMwgLU71lhB59A",
        //     authDomain: "print247-8124b.firebaseapp.com",
        //     projectId: "print247-8124b",
        //     storageBucket: "print247-8124b.appspot.com",
        //     messagingSenderId: "759785707975",
        //     appId: "1:759785707975:web:dc0d80d260a75b0f2a21e2"
        // };
        // Initialize Firebase

        // firebasespell.initializeApp(firebaseConfigspellcheck);
        // const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var bounds;
        var words;


        $(document).on('click', '.upload-btn', function () {
            let file_input = $(this).closest('.single-uploader').find('.fileInput')
            uploadFile(file_input);
        })

        // Function to handle file upload
        function uploadFile(fileInput) {

            let file_type=fileInput.closest('.single-uploader').find('.filetype').is(':checked');



            var file = fileInput[0].files[0];
            var storageRef = firebase.storage().ref('uploads/vision/artworkspellcheck/' + file.name);
            var uploadTask = storageRef.put(file);
            const img = fileInput.closest('.single-uploader').find('.uploadedimg');

            const highlightInputs = fileInput.closest('.single-uploader').find('.highlightInput');

            // Remove each element one by one
            highlightInputs.each(function (key, val) {
                val.remove();
            });

            uploadTask.on('state_changed',
                function (snapshot) {
                    // Handle progress
                    var progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                    console.log('Upload is ' + progress + '% done');
                    fileInput.closest('.single-uploader').find('.progress').text(progress);


                },
                function (error) {
                    // Handle errors
                    console.error('Upload failed:', error);
                },
                function () {
                    // Handle successful upload
                    console.log('Upload successful');
                    // Get the URL of the uploaded image
                    uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {
                        const img_inst = new Image();
                        img_inst.src = downloadURL;
                        img_inst.onload = () => {
                            const width = img.naturalWidth;
                            const height = img.naturalHeight;
                            img.attr('height', height);
                            img.attr('width', width);


                        };


                        var image = fileInput.closest('.single-uploader').find('.uploadedimg');


                        // Set the src attribute of the image
                        image.attr('src', downloadURL)

                        var extractionURL = '/admin/visionapi/textextraction';

                        // Prepare the data to send in the POST request body
                        var postData = {
                            imageURL: downloadURL,
                            file:file_type
                        };

                        // Make the AJAX POST request
                        fetch(extractionURL, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken // Include the CSRF token in the request header
                            },
                            body: JSON.stringify(postData)
                        })
                            .then(response => response.text())
                            .then(data => {

                                // var responseObject = JSON.parse(data);
                                var jsonObject = JSON.parse(data);
                                if (jsonObject.data === true) {


                                    var textelement = fileInput.closest('.single-uploader').find('.extractedtext-div');


                                    bounds = JSON.parse(jsonObject.bounds);
                                    words = JSON.parse(jsonObject.words);

                                    const imageContainer = fileInput.closest('.single-uploader').find('.imageContainer');
                                    console.log(imageContainer)


                                    for (const boxName in bounds) {

                                        var indexloop = parseInt(boxName.charAt(0));
                                        let index = boxName.indexOf('&');
                                        let str;
                                        let spell_value;
                                        let suggestions;

                                        if (index !== -1) {
                                            str = boxName.substring(index + 1); // Extract substring after '&'
                                        }

                                        if (indexloop != 0) {


                                            suggestions = bounds[boxName]['suggestions'];
                                            spell_value = bounds[boxName]['spell_check'];
                                            delete bounds[boxName].suggestions;
                                            delete bounds[boxName].spell_check;
                                            const valuesArray = Object.values(bounds[boxName]);


                                            const boxCoords = valuesArray.map(coord => {
                                                const [x, y] = coord.substring(1, coord.length - 1).split(',').map(Number);
                                                return {x, y};
                                            });

                                            if (spell_value != 1) {


                                                // Create input element
                                                const inputBox = document.createElement('input');
                                                inputBox.type = 'text';
                                                inputBox.classList.add('highlightInput', 'img-area');
                                                // inputBox.value = str;
                                                inputBox.setAttribute('data-action', suggestions);

                                                // Apply styles
                                                // inputBox.style.position = 'absolute';
                                                inputBox.style.left = boxCoords[0].x + 'px';
                                                inputBox.style.top = boxCoords[0].y + 'px';
                                                inputBox.style.width = (boxCoords[1].x - boxCoords[0].x) + 'px';
                                                inputBox.style.height = (boxCoords[2].y - boxCoords[0].y) + 'px';
                                                // inputBox.style.border = '1px solid red';
                                                // inputBox.style.background = 'transparent';
                                                // inputBox.style.animation = 'highlightAnimation 2s ease-in-out infinite alternate';


                                                // Append input element to imageContainer

                                                imageContainer.append(inputBox);
                                            }

                                        }
                                    }

                                    // Update the text content of the div with the extracted text
                                    textelement.text(jsonObject.text)
                                    // allres.textContent = JSON.stringify(responseObject.response);


                                } else {
                                    var textelement = fileInput.closest('.single-uploader').find('.extractedtext-div');
                                    textelement.text(jsonObject.message);
                                }


                                // Handle the extracted text as needed
                            })
                            .catch(error => {
                                console.error('Error extracting text:', error);
                            });
                    });
                }
            );
        }

    </script>

@stop
