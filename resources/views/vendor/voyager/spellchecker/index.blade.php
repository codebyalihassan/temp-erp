@extends('voyager::master')

@php  @$spell_check=new App\SpellChecker();
@endphp
@can('browse',@$spell_check)

    @section('page_header')
        <style>
            .imageContainer {
                position: relative;
                display: inline-block;

                height: 900px;
                width: 900px;
                overflow: auto; /* This will enable scroll bars when content overflows */
                border: 1px solid #d5d5d5; /* Just for visualization */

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
                border: 2px solid #d504d5;
                border-radius: 5px;
                background: rgba(213, 4, 213, 0.2);
                animation: highlightAnimation 1.5s ease-in-out infinite; /* Apply blinking animation */
            }
            
            .highlightGrammar {
                position: absolute;
                border: 2px solid transparent; /* Start with transparent border */
                border-radius: 5px;
                background: transparent;
                animation: highlightGrammarAnimation 2s ease-in-out infinite alternate; /* Apply animation */
            }
            
            .highlightSentence {
                position: absolute;
                border: 2px solid #ffeb3b;
                border-radius: 3px;
                background: rgba(255, 235, 59, 0.2);
                cursor: pointer;
                transition: all 0.3s ease;
                z-index: 10;
            }
            
            .highlightSentence:hover {
                background: rgba(255, 235, 59, 0.3);
                border-width: 3px;
                box-shadow: 0 0 10px rgba(255, 235, 59, 0.6);
            }

            /* Beautiful Upload Loader Styles */
            .upload-loader-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.85);
                z-index: 99999;
                backdrop-filter: blur(8px);
                animation: fadeIn 0.3s ease-in;
                margin: 0;
                padding: 0;
            }

            .upload-loader-overlay.show {
                display: flex !important;
                justify-content: center !important;
                align-items: center !important;
                flex-direction: column !important;
            }

            .upload-loader-container {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 50px 60px;
                border-radius: 25px;
                box-shadow: 0 25px 80px rgba(102, 126, 234, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.1);
                text-align: center;
                min-width: 320px;
                max-width: 400px;
                animation: slideUp 0.5s ease-out;
                position: relative;
                overflow: hidden;
                margin: 0 auto;
            }

            .upload-loader-container::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
                animation: shine 3s infinite;
            }

            .upload-loader-spinner {
                width: 70px;
                height: 70px;
                border: 6px solid rgba(255, 255, 255, 0.2);
                border-top-color: #fff;
                border-right-color: #fff;
                border-radius: 50%;
                margin: 0 auto 25px;
                animation: spin 0.8s linear infinite;
                position: relative;
                z-index: 1;
                box-shadow: 0 0 20px rgba(255, 255, 255, 0.3);
            }

            .upload-loader-message {
                color: #fff;
                font-size: 20px;
                font-weight: 600;
                margin: 0;
                letter-spacing: 1px;
                text-shadow: 0 3px 15px rgba(0, 0, 0, 0.4);
                position: relative;
                z-index: 1;
                animation: pulse 2s ease-in-out infinite;
            }

            @keyframes fadeIn {
                from {
                    opacity: 0;
                }
                to {
                    opacity: 1;
                }
            }

            @keyframes slideUp {
                from {
                    transform: translateY(30px);
                    opacity: 0;
                }
                to {
                    transform: translateY(0);
                    opacity: 1;
                }
            }

            @keyframes spin {
                0% {
                    transform: rotate(0deg);
                }
                100% {
                    transform: rotate(360deg);
                }
            }

            @keyframes shine {
                0% {
                    transform: translateX(-100%) translateY(-100%) rotate(45deg);
                }
                100% {
                    transform: translateX(100%) translateY(100%) rotate(45deg);
                }
            }

            @keyframes pulse {
                0%, 100% {
                    opacity: 1;
                    transform: scale(1);
                }
                50% {
                    opacity: 0.9;
                    transform: scale(1.02);
                }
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
                    background-color: rgba(213, 4, 213, 0.2);
                    opacity: 1;
                }
                25% {
                    border-color: #ff0000;
                    background-color: rgba(255, 0, 0, 0.3);
                    opacity: 0.8;
                }
                50% {
                    border-color: #ff6b00;
                    background-color: rgba(255, 107, 0, 0.3);
                    opacity: 0.6;
                }
                75% {
                    border-color: #ff0000;
                    background-color: rgba(255, 0, 0, 0.3);
                    opacity: 0.8;
                }
                100% {
                    border-color: #d504d5;
                    background-color: rgba(213, 4, 213, 0.2);
                    opacity: 1;
                }
            }
            
            @keyframes highlightGrammarAnimation {
                0% {
                    border-color: #ffeb3b;
                }
                20% {
                    border-color: #ffeb3b;
                }
                45% {
                    border-color: #ffeb3b;
                }
                100% {
                    border-color: #ffeb3b;
                }
            }
            
            /* Blinking and color-changing animation for misspelled words */
            .spell-error-text {
                animation: spellBlink 1.5s ease-in-out infinite;
                font-weight: bold;
                padding: 2px 4px;
                border-radius: 3px;
            }
            
            @keyframes spellBlink {
                0% {
                    color: #d504d5;
                    background-color: rgba(213, 4, 213, 0.2);
                    opacity: 1;
                }
                25% {
                    color: #ff0000;
                    background-color: rgba(255, 0, 0, 0.3);
                    opacity: 0.8;
                }
                50% {
                    color: #ff6b00;
                    background-color: rgba(255, 107, 0, 0.3);
                    opacity: 0.6;
                }
                75% {
                    color: #ff0000;
                    background-color: rgba(255, 0, 0, 0.3);
                    opacity: 0.8;
                }
                100% {
                    color: #d504d5;
                    background-color: rgba(213, 4, 213, 0.2);
                    opacity: 1;
                }
            }

            textarea, .extractedtext-div {
                width: 30vw !important;
            }

            textarea::-webkit-scrollbar,
            .extractedtext-div::-webkit-scrollbar {
                width: 10px;
            }

            textarea::-webkit-scrollbar-track,
            .extractedtext-div::-webkit-scrollbar-track {
                -webkit-box-shadow: inset 0 0 6px rgba(0, 0, 0, 0.3);
            }

            textarea::-webkit-scrollbar-thumb,
            .extractedtext-div::-webkit-scrollbar-thumb {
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
        <!-- Beautiful Upload Loader -->
        <div class="upload-loader-overlay" id="uploadLoaderOverlay">
            <div class="upload-loader-container">
                <div class="upload-loader-spinner"></div>
                <p class="upload-loader-message">Please wait, we are working on it</p>
            </div>
        </div>

        <div class="page-content browse container-fluid">
            <div style="text-align: center; margin: 30px 0; padding: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 15px; box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);">
                <h2 style="color: white; font-size: 32px; margin: 0 0 10px 0; text-shadow: 2px 2px 4px rgba(0,0,0,0.3);">
                    <i class="voyager-upload" style="margin-right: 10px;"></i>
                    Welcome to Spell Check
                </h2>
                <p style="color: #f0f0f0; font-size: 18px; margin: 0; font-weight: 500;">Upload Your File to Get Started</p>
            </div>
            <h4 class="alert-beta" style="text-align: center;color: #e63cff">A new system is being deployed; errors and exceptions are anticipated.</h4>
            <span id="appendablediv">

</span>

            <br>
            <button id="append_image">Append Andother Image</button>
            <span id="htmltoappend" style="display: none">
    <span class="single-uploader">
        <div style="display: flex; gap: 20px">
            <br>
            <div class="" style="display: flex; flex-direction: column; gap: 0px">

        <input type="file" class="fileInput"><br><br>
        <button class="upload-btn">Upload File</button>
        <br>
        <span style="font-weight: 600">UPLOADING..</span> <span style="font-weight: bolder" class="progress"></span>
        <br>

        <div class="tooltip"></div>
        <div contenteditable="true" style="background-color: #e8f1f1;color: black;font-weight: bold; min-height: 400px; border: 1px solid #ccc; padding: 8px; overflow-y: auto; white-space: pre-wrap; font-family: inherit;"
                  class="extractedtext-div"> </div>
        <div class="grammar-errors-table" style="margin-top: 20px;"></div>
    </div>
    <div class="">
        <div class="imageContainer">
            <img class="uploadedimg img-area" src="" height="" width="">
        </div>
        <div class="range-container">
    <input type="range" min="0" max="100" value="40" class="zoom-slider">
    <div class="range-value">Value: <span id="rangeOutput">40</span></div>
  </div>
    </div>

</div>
         </span>
</span>
        </div>

    @stop

@else
    @include('vendor.voyager.errors.authenticate_error')

@endcan

@section('javascript')
    <script>
        // Logging utility function
        function logMessage(level, message, data = null) {
            const timestamp = new Date().toISOString();
            const logEntry = {
                timestamp: timestamp,
                level: level,
                message: message,
                data: data
            };
            
            const logString = `[${timestamp}] [${level.toUpperCase()}] ${message}`;
            
            switch(level) {
                case 'error':
                    console.error(logString, data || '');
                    break;
                case 'warn':
                    console.warn(logString, data || '');
                    break;
                case 'info':
                    console.info(logString, data || '');
                    break;
                case 'debug':
                    console.log(logString, data || '');
                    break;
                default:
                    console.log(logString, data || '');
            }
            
            return logEntry;
        }
        
        var tooltip;
        $(document).ready(function () {
            logMessage('info', 'Spell Checker initialized');
            var html_toappend = $('#htmltoappend').html();
            $('#appendablediv').append(html_toappend)
            logMessage('debug', 'Initial HTML template appended');
            // tooltip = document.getElementsByClassName('tooltip');
        })
        $(document).on('click', '#append_image', function () {
            logMessage('info', 'Append image button clicked');
            var html_toappend = $('#htmltoappend').html();
            $('#appendablediv').append(html_toappend)
            logMessage('debug', 'New image uploader section appended');
        })
        
        $(document).on('change','.zoom-slider',function(){
            let zoom_val=$(this).val()+"%";
            $(this).closest('.single-uploader').find('.img-area').css('zoom',zoom_val)
            $(this).closest('.single-uploader').find('#rangeOutput').text(zoom_val)
            logMessage('debug', 'Zoom slider changed', { zoom: zoom_val });
        })

        //     $(document).on('mouseover','.highlightInput',function (event){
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
        // firebase.initializeApp(firebaseConfigspellcheck);
        // const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        var bounds;
        var words;


        $(document).on('click', '.upload-btn', function () {
            let file_input = $(this).closest('.single-uploader').find('.fileInput')
            
            // Check if file is selected
            if (!file_input[0].files || !file_input[0].files[0]) {
                logMessage('warn', 'Upload attempted without file selection');
                alert('Please select a file first');
                return;
            }
            
            const file = file_input[0].files[0];
            logMessage('info', 'Upload button clicked', {
                fileName: file.name,
                fileSize: file.size,
                fileType: file.type
            });
            
            // Show beautiful loader
            showUploadLoader();
            
            uploadFile(file_input);
        })
        
        // Function to show upload loader
        function showUploadLoader() {
            logMessage('debug', 'Showing upload loader');
            $('#uploadLoaderOverlay').addClass('show');
        }
        
        // Function to hide upload loader
        function hideUploadLoader() {
            logMessage('debug', 'Hiding upload loader');
            $('#uploadLoaderOverlay').removeClass('show');
        }

        // Function to handle file upload
        function uploadFile(fileInput) {
            const startTime = Date.now();
            var file = fileInput[0].files[0];
            
            logMessage('info', 'Starting file upload process', {
                fileName: file.name,
                fileSize: file.size,
                fileType: file.type,
                timestamp: new Date().toISOString()
            });

            var storageRef = firebase.storage().ref('uploads/vision/artworkspellcheck/' + file.name);
            var uploadTask = storageRef.put(file);
            const img = fileInput.closest('.single-uploader').find('.uploadedimg');

            const highlightInputs = fileInput.closest('.single-uploader').find('.highlightInput');
            const highlightGrammar = fileInput.closest('.single-uploader').find('.highlightGrammar');
            const highlightSentences = fileInput.closest('.single-uploader').find('.highlightSentence');

            // Remove each element one by one
            const removedHighlights = {
                inputs: highlightInputs.length,
                grammar: highlightGrammar.length,
                sentences: highlightSentences.length
            };
            
            highlightInputs.each(function (key, val) {
                val.remove();
            });
            highlightGrammar.each(function (key, val) {
                val.remove();
            });
            highlightSentences.each(function (key, val) {
                val.remove();
            });
            
            logMessage('debug', 'Cleared previous highlights', removedHighlights);

            uploadTask.on('state_changed',
                function (snapshot) {
                    // Handle progress
                    var progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                    var bytesTransferred = snapshot.bytesTransferred;
                    var totalBytes = snapshot.totalBytes;
                    
                    logMessage('debug', 'Upload progress', {
                        progress: progress.toFixed(2) + '%',
                        bytesTransferred: bytesTransferred,
                        totalBytes: totalBytes,
                        state: snapshot.state
                    });
                    
                    fileInput.closest('.single-uploader').find('.progress').text(progress.toFixed(2));
                },
                function (error) {
                    // Handle errors
                    logMessage('error', 'Firebase upload failed', {
                        errorCode: error.code,
                        errorMessage: error.message,
                        fileName: file.name
                    });
                    hideUploadLoader();
                    alert('Upload failed. Please try again.');
                },
                function () {
                    // Handle successful upload
                    const uploadTime = ((Date.now() - startTime) / 1000).toFixed(2);
                    logMessage('info', 'File upload completed successfully', {
                        fileName: file.name,
                        uploadTime: uploadTime + ' seconds'
                    });
                    
                    // Get the URL of the uploaded image
                    uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {
                        logMessage('info', 'Download URL obtained', {
                            downloadURL: downloadURL,
                            fileName: file.name
                        });
                        const img_inst = new Image();
                        img_inst.src = downloadURL;
                        img_inst.onload = () => {
                            const width = img.naturalWidth;
                            const height = img.naturalHeight;
                            img.attr('height', height);
                            img.attr('width', width);
                            
                            logMessage('debug', 'Image dimensions loaded', {
                                width: width,
                                height: height,
                                aspectRatio: (width / height).toFixed(2)
                            });
                        };
                        
                        img_inst.onerror = () => {
                            logMessage('error', 'Failed to load image', {
                                downloadURL: downloadURL
                            });
                        };

                        var image = fileInput.closest('.single-uploader').find('.uploadedimg');

                        // Set the src attribute of the image
                        image.attr('src', downloadURL)

                        var extractionURL = '/admin/visionapi/textextraction';

                        // Get artwork_ref and id from URL parameters or data attributes
                        var urlParams = new URLSearchParams(window.location.search);
                        var artworkRef = urlParams.get('artwork_ref') || 
                                       $('body').data('artwork-ref') || 
                                       $('#artwork_ref').val() || 
                                       null;
                        var artworkId = urlParams.get('id') || 
                                      $('body').data('artwork-id') || 
                                      $('#artwork_id').val() || 
                                      null;

                        // Prepare the data to send in the POST request body
                        var postData = {
                            imageURL: downloadURL
                        };
                        
                        // Add artwork_ref and id if available
                        if (artworkRef) {
                            postData.artwork_ref = artworkRef;
                            logMessage('info', 'Artwork reference found', { artwork_ref: artworkRef });
                        }
                        if (artworkId) {
                            postData.id = artworkId;
                            logMessage('info', 'Artwork ID found', { id: artworkId });
                        }
                        
                        logMessage('info', 'Initiating text extraction API call', {
                            url: extractionURL,
                            imageURL: downloadURL,
                            artwork_ref: artworkRef,
                            artwork_id: artworkId
                        });

                        // Make the AJAX POST request
                        fetch(extractionURL, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken // Include the CSRF token in the request header
                            },
                            body: JSON.stringify(postData)
                        })
                            .then(response => {
                                logMessage('debug', 'Text extraction API response received', {
                                    status: response.status,
                                    statusText: response.statusText
                                });
                                return response.text();
                            })
                            .then(data => {
                                logMessage('info', 'Processing text extraction response', {
                                    responseLength: data ? data.length : 0
                                });
                                
                                let jsonObject;
                                try {
                                    jsonObject = JSON.parse(data);
                                } catch (parseError) {
                                    logMessage('error', 'Failed to parse JSON response', {
                                        error: parseError.message,
                                        responsePreview: data ? data.substring(0, 200) : 'null'
                                    });
                                    hideUploadLoader();
                                    alert('Error parsing server response. Please try again.');
                                    return;
                                }
                                
                                try {
                                    
                                    logMessage('info', 'Text extraction response parsed', {
                                        hasData: jsonObject.data === true,
                                        hasText: !!jsonObject.text,
                                        hasBounds: !!jsonObject.bounds,
                                        hasWords: !!jsonObject.words,
                                        hasSentences: !!jsonObject.sentences,
                                        hasGrammarSentences: !!jsonObject.grammar_sentences
                                    });
                                    
                                    if (jsonObject.data === true) {
                                        logMessage('info', 'Text extraction successful, processing data');

                                        var textelement = fileInput.closest('.single-uploader').find('.extractedtext-div');

                                        bounds = JSON.parse(jsonObject.bounds);
                                        words = JSON.parse(jsonObject.words);
                                        const sentences = jsonObject.sentences ? JSON.parse(jsonObject.sentences) : [];
                                        
                                        logMessage('debug', 'Parsed extraction data', {
                                            boundsCount: Object.keys(bounds).length,
                                            wordsCount: words ? words.length : 0,
                                            sentencesCount: sentences.length,
                                            extractedTextLength: jsonObject.text ? jsonObject.text.length : 0
                                        });
                                        
                                        // Parse grammar sentences - handle different formats
                                        let grammar_sentences = {};
                                        if (jsonObject.grammar_sentences) {
                                            try {
                                                grammar_sentences = typeof jsonObject.grammar_sentences === 'string' 
                                                    ? JSON.parse(jsonObject.grammar_sentences) 
                                                    : jsonObject.grammar_sentences;
                                                    
                                                logMessage('debug', 'Grammar sentences parsed', {
                                                    grammarSentencesCount: Object.keys(grammar_sentences).length
                                                });
                                            } catch (e) {
                                                logMessage('error', 'Error parsing grammar_sentences', {
                                                    error: e.message,
                                                    stack: e.stack
                                                });
                                                grammar_sentences = {};
                                            }
                                        }

                                    const imageContainer = fileInput.closest('.single-uploader').find('.imageContainer');
                                    logMessage('debug', 'Image container found', {
                                        containerExists: imageContainer.length > 0
                                    });
                                    
                                    // Function to find bounding box for a sentence
                                    function findSentenceBounds(sentenceText, words, bounds) {
                                        const sentenceWords = sentenceText.toLowerCase().split(/\s+/);
                                        let minX = Infinity, minY = Infinity, maxX = -Infinity, maxY = -Infinity;
                                        let foundWords = 0;
                                        
                                        for (const boxName in bounds) {
                                            const wordText = boxName.split('&')[1];
                                            if (wordText && sentenceWords.includes(wordText.toLowerCase().replace(/[^a-zA-Z0-9]/g, ''))) {
                                                const valuesArray = Object.values(bounds[boxName]);
                                                // Filter out non-string values and parse coordinates
                                                const boxCoords = valuesArray
                                                    .filter(coord => typeof coord === 'string' && coord.trim().length > 0)
                                                    .map(coord => {
                                                        try {
                                                            const [x, y] = coord.substring(1, coord.length - 1).split(',').map(Number);
                                                            return {x, y};
                                                        } catch (e) {
                                                            console.error('Error parsing coord:', coord, e);
                                                            return null;
                                                        }
                                                    })
                                                    .filter(coord => coord !== null && !isNaN(coord.x) && !isNaN(coord.y));
                                                
                                                if (boxCoords.length >= 4) {
                                                    minX = Math.min(minX, boxCoords[0].x, boxCoords[1].x);
                                                    minY = Math.min(minY, boxCoords[0].y, boxCoords[2].y);
                                                    maxX = Math.max(maxX, boxCoords[1].x, boxCoords[3].x);
                                                    maxY = Math.max(maxY, boxCoords[2].y, boxCoords[3].y);
                                                    foundWords++;
                                                }
                                            }
                                        }
                                        
                                        if (foundWords > 0) {
                                            return {minX, minY, maxX, maxY, found: true};
                                        }
                                        return {found: false};
                                    }
                                    
                                    // Collect grammar errors for table display (don't show on image)
                                    const grammarErrorsList = [];
                                    if (grammar_sentences && Object.keys(grammar_sentences).length > 0) {
                                        logMessage('info', 'Processing grammar sentences for errors');
                                        sentences.forEach((sentence, index) => {
                                            const sentenceNum = index + 1;
                                            const grammarData = grammar_sentences[sentenceNum];
                                            
                                            // Check if grammar error exists
                                            const hasGrammarError = grammarData && 
                                                grammarData.grammar_error && 
                                                grammarData.grammar_error !== null && 
                                                grammarData.grammar_error !== '' &&
                                                grammarData.grammar_error !== 'null';
                                            
                                            if (hasGrammarError) {
                                                grammarErrorsList.push({
                                                    sentence: sentence,
                                                    error: grammarData.grammar_error,
                                                    suggestions: grammarData.grammar_suggestions || []
                                                });
                                                
                                                logMessage('debug', 'Grammar error found in sentence', {
                                                    sentenceNum: sentenceNum,
                                                    sentence: sentence.substring(0, 50) + '...',
                                                    error: grammarData.grammar_error,
                                                    suggestionsCount: grammarData.grammar_suggestions ? grammarData.grammar_suggestions.length : 0
                                                });
                                            }
                                        });
                                    }
                                    
                                    logMessage('info', 'Grammar errors collection completed', {
                                        grammarErrorsCount: grammarErrorsList.length
                                    });
                                    
                                    // Also collect grammar errors from bounds
                                    logMessage('info', 'Processing grammar errors from bounds');
                                    let grammarErrorsFromBounds = 0;
                                    for (const boxName in bounds) {
                                        const grammar_error = bounds[boxName]['grammar_error'];
                                        const grammar_suggestions = bounds[boxName]['grammar_suggestions'];
                                        const wordText = boxName.split('&')[1];
                                        
                                        if (grammar_error !== undefined && 
                                            grammar_error !== null && 
                                            grammar_error !== '' &&
                                            grammar_error !== 'null' &&
                                            String(grammar_error).toLowerCase() !== 'null') {
                                            
                                            // Check if already added
                                            const alreadyExists = grammarErrorsList.some(item => 
                                                item.sentence && item.sentence.includes(wordText)
                                            );
                                            
                                            if (!alreadyExists && wordText) {
                                                grammarErrorsList.push({
                                                    word: wordText,
                                                    error: grammar_error,
                                                    suggestions: grammar_suggestions || []
                                                });
                                                grammarErrorsFromBounds++;
                                                
                                                logMessage('debug', 'Grammar error found in bounds', {
                                                    word: wordText,
                                                    error: grammar_error
                                                });
                                            }
                                        }
                                    }
                                    
                                    logMessage('info', 'Grammar errors from bounds processed', {
                                        newErrorsFound: grammarErrorsFromBounds,
                                        totalGrammarErrors: grammarErrorsList.length
                                    });

                                    // Collect misspelled words for textarea highlighting
                                    logMessage('info', 'Processing spell check for all words');
                                    const misspelledWords = [];
                                    let spellErrorsFound = 0;
                                    let coordinateParseErrors = 0;
                                    
                                    for (const boxName in bounds) {

                                        var indexloop = parseInt(boxName.charAt(0));
                                        let index = boxName.indexOf('&');
                                        let str;
                                        let spell_value;
                                        let suggestions;
                                        let grammar_error;
                                        let grammar_suggestions;

                                        if (index !== -1) {
                                            str = boxName.substring(index + 1); // Extract substring after '&'
                                        }

                                        if (indexloop != 0) {

                                            suggestions = bounds[boxName]['suggestions'];
                                            spell_value = bounds[boxName]['spell_check'];
                                            grammar_error = bounds[boxName]['grammar_error'];
                                            grammar_suggestions = bounds[boxName]['grammar_suggestions'];
                                            delete bounds[boxName].suggestions;
                                            delete bounds[boxName].spell_check;
                                            delete bounds[boxName].grammar_error;
                                            delete bounds[boxName].grammar_suggestions;
                                            const valuesArray = Object.values(bounds[boxName]);

                                            // Filter out non-string values and parse coordinates
                                            const boxCoords = valuesArray
                                                .filter(coord => typeof coord === 'string' && coord.trim().length > 0)
                                                .map(coord => {
                                                    try {
                                                        const [x, y] = coord.substring(1, coord.length - 1).split(',').map(Number);
                                                        return {x, y};
                                                    } catch (e) {
                                                        coordinateParseErrors++;
                                                        logMessage('error', 'Error parsing coordinate', {
                                                            coord: coord,
                                                            error: e.message,
                                                            boxName: boxName
                                                        });
                                                        return null;
                                                    }
                                                })
                                                .filter(coord => coord !== null && !isNaN(coord.x) && !isNaN(coord.y));

                                            // Check for spell errors
                                            if (spell_value != 1) {
                                                spellErrorsFound++;
                                                
                                                logMessage('debug', 'Spell error detected', {
                                                    word: str,
                                                    spellValue: spell_value,
                                                    suggestions: suggestions,
                                                    coordinates: boxCoords.length >= 4 ? 'valid' : 'invalid'
                                                });
                                                
                                                // Collect misspelled word for textarea highlighting
                                                if (str) {
                                                    misspelledWords.push({
                                                        word: str,
                                                        suggestions: suggestions
                                                    });
                                                }

                                                // Create input element for spell error
                                                if (boxCoords.length >= 4) {
                                                    const inputBox = document.createElement('input');
                                                    inputBox.type = 'text';
                                                    inputBox.classList.add('highlightInput', 'img-area');
                                                    inputBox.setAttribute('data-action', suggestions);
                                                    inputBox.setAttribute('title', 'Spell Error: ' + spell_value);

                                                    // Apply styles
                                                    inputBox.style.left = boxCoords[0].x + 'px';
                                                    inputBox.style.top = boxCoords[0].y + 'px';
                                                    inputBox.style.width = (boxCoords[1].x - boxCoords[0].x) + 'px';
                                                    inputBox.style.height = (boxCoords[2].y - boxCoords[0].y) + 'px';

                                                    // Append input element to imageContainer
                                                    imageContainer.append(inputBox);
                                                    
                                                    logMessage('debug', 'Spell error highlight box created', {
                                                        word: str,
                                                        position: { x: boxCoords[0].x, y: boxCoords[0].y },
                                                        size: { width: (boxCoords[1].x - boxCoords[0].x), height: (boxCoords[2].y - boxCoords[0].y) }
                                                    });
                                                } else {
                                                    logMessage('warn', 'Skipped creating highlight box due to invalid coordinates', {
                                                        word: str,
                                                        coordinatesCount: boxCoords.length
                                                    });
                                                }
                                            }
                                            
                                            // Don't show grammar errors on image - will show in table below

                                        }
                                    }
                                    
                                    logMessage('info', 'Spell check processing completed', {
                                        totalWordsProcessed: Object.keys(bounds).length,
                                        spellErrorsFound: spellErrorsFound,
                                        misspelledWordsCount: misspelledWords.length,
                                        coordinateParseErrors: coordinateParseErrors
                                    });

                                    // Update the text content of the div with the extracted text
                                    let textContent = jsonObject.text;
                                    
                                    logMessage('info', 'Updating extracted text display', {
                                        textLength: textContent ? textContent.length : 0,
                                        hasMisspelledWords: misspelledWords.length > 0
                                    });
                                    
                                    // Highlight misspelled words in textarea with blinking effect
                                    if (misspelledWords.length > 0) {
                                        logMessage('info', 'Highlighting misspelled words in text', {
                                            misspelledWordsCount: misspelledWords.length
                                        });
                                        
                                        // Function to escape HTML
                                        function escapeHtml(text) {
                                            const map = {
                                                '&': '&amp;',
                                                '<': '&lt;',
                                                '>': '&gt;',
                                                '"': '&quot;',
                                                "'": '&#039;'
                                            };
                                            return text.replace(/[&<>"']/g, function(m) { return map[m]; });
                                        }
                                        
                                        // Sort words by length (longest first) to avoid partial replacements
                                        misspelledWords.sort((a, b) => b.word.length - a.word.length);
                                        
                                        let highlightedCount = 0;
                                        misspelledWords.forEach(function(item) {
                                            const word = item.word;
                                            // Escape special regex characters
                                            const escapedWord = word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
                                            // Create regex to match whole word (case insensitive)
                                            const regex = new RegExp('\\b' + escapedWord + '\\b', 'gi');
                                            // Escape suggestions for HTML
                                            const safeSuggestions = escapeHtml(item.suggestions || 'None');
                                            // Count matches before replacement
                                            const matches = textContent.match(regex);
                                            if (matches) {
                                                highlightedCount += matches.length;
                                            }
                                            // Replace with highlighted span
                                            textContent = textContent.replace(regex, function(match) {
                                                return '<span class="spell-error-text" title="Suggestions: ' + safeSuggestions + '">' + escapeHtml(match) + '</span>';
                                            });
                                        });
                                        
                                        logMessage('debug', 'Text highlighting completed', {
                                            wordsHighlighted: highlightedCount
                                        });
                                        
                                        // Set HTML content instead of text to preserve spans
                                        textelement.html(textContent);
                                    } else {
                                        textelement.text(textContent);
                                        logMessage('debug', 'No misspelled words to highlight');
                                    }
                                    
                                    // Display grammar errors in table below
                                    const grammarTableContainer = fileInput.closest('.single-uploader').find('.grammar-errors-table');
                                    if (grammarErrorsList.length > 0) {
                                        logMessage('info', 'Displaying grammar errors table', {
                                            grammarErrorsCount: grammarErrorsList.length
                                        });
                                        
                                        let tableHTML = '<div style="margin-top: 20px; padding: 15px; background: #fff3cd; border: 1px solid #ffc107; border-radius: 5px;">';
                                        tableHTML += '<h4 style="color: #856404; margin-bottom: 15px;">Grammar Errors Found:</h4>';
                                        tableHTML += '<table class="table table-bordered" style="background: white; width: 100%;">';
                                        tableHTML += '<thead><tr><th style="background: #ffeb3b; color: #333; padding: 10px;">#</th><th style="background: #ffeb3b; color: #333; padding: 10px;">Text</th><th style="background: #ffeb3b; color: #333; padding: 10px;">Error</th><th style="background: #ffeb3b; color: #333; padding: 10px;">Suggestions</th></tr></thead>';
                                        tableHTML += '<tbody>';
                                        
                                        grammarErrorsList.forEach((item, idx) => {
                                            const text = item.sentence || item.word || 'N/A';
                                            const error = item.error || 'N/A';
                                            const suggestions = Array.isArray(item.suggestions) ? item.suggestions.join(', ') : (item.suggestions || 'No suggestions');
                                            
                                            tableHTML += '<tr>';
                                            tableHTML += '<td style="padding: 8px;">' + (idx + 1) + '</td>';
                                            tableHTML += '<td style="padding: 8px; font-weight: bold;">' + text + '</td>';
                                            tableHTML += '<td style="padding: 8px; color: #d32f2f;">' + error + '</td>';
                                            tableHTML += '<td style="padding: 8px; color: #388e3c;">' + suggestions + '</td>';
                                            tableHTML += '</tr>';
                                        });
                                        
                                        tableHTML += '</tbody></table></div>';
                                        grammarTableContainer.html(tableHTML);
                                        
                                        logMessage('debug', 'Grammar errors table rendered successfully');
                                    } else {
                                        grammarTableContainer.html('');
                                        logMessage('debug', 'No grammar errors to display');
                                    }
                                    
                                    const totalProcessingTime = ((Date.now() - startTime) / 1000).toFixed(2);
                                    logMessage('info', 'Text extraction and processing completed successfully', {
                                        totalProcessingTime: totalProcessingTime + ' seconds',
                                        spellErrorsFound: misspelledWords.length,
                                        grammarErrorsFound: grammarErrorsList.length,
                                        fileName: file.name
                                    });

                                } else {
                                    logMessage('warn', 'Text extraction returned false data', {
                                        message: jsonObject.message,
                                        fileName: file.name
                                    });
                                    
                                    var textelement = fileInput.closest('.single-uploader').find('.extractedtext-div');
                                    textelement.text(jsonObject.message);
                                    // Hide loader if data is false
                                    hideUploadLoader();
                                }

                                // Handle the extracted text as needed
                                // Hide loader when everything is complete
                                hideUploadLoader();
                                } catch (processingError) {
                                    logMessage('error', 'Error during text processing', {
                                        error: processingError.message,
                                        stack: processingError.stack,
                                        fileName: file.name
                                    });
                                    hideUploadLoader();
                                    alert('Error processing the extracted text. Please try again.');
                                }
                            })
                            .catch(error => {
                                const totalProcessingTime = ((Date.now() - startTime) / 1000).toFixed(2);
                                logMessage('error', 'Text extraction API call failed', {
                                    error: error.message,
                                    stack: error.stack,
                                    fileName: file.name,
                                    processingTime: totalProcessingTime + ' seconds'
                                });
                                hideUploadLoader();
                                alert('Error processing the image. Please try again.');
                            });
                    });
                }
            );
        }
    </script>

@stop

{{--    <!DOCTYPE html>--}}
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
{{--<h4 class="alert-beta" style="text-align: center;color: #e63cff">Welcome to Our Beta Spell Checker: Expect Potential Errors</h4>--}}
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
{{--        // tooltip = document.getElementsByClassName('tooltip');--}}
{{--    })--}}
{{--    $(document).on('click', '#append_image', function () {--}}
{{--        var html_toappend = $('#htmltoappend').html();--}}
{{--        $('#appendablediv').append(html_toappend)--}}
{{--    })--}}


{{--    //     $(document).on('mouseover','.highlightInput',function (event){--}}
{{--    //--}}
{{--    //             const actionValue = $(this).attr('data-action');--}}
{{--    // console.log(tooltip)--}}
{{--    //             // Set tooltip content--}}
{{--    //             tooltip[0].text(actionValue)--}}
{{--    //--}}
{{--    //             // Calculate mouse position--}}
{{--    //             const mouseX = event.clientX;--}}
{{--    //             const mouseY = event.clientY;--}}
{{--    //--}}
{{--    //             // Set tooltip position--}}
{{--    //             tooltip.style.top = (mouseY + 10) + 'px'; // Adjust the tooltip top position--}}
{{--    //             tooltip.style.left = (mouseX + 10) + 'px'; // Adjust the tooltip left position--}}
{{--    //             tooltip.style.visibility = 'visible';--}}
{{--    //--}}
{{--    //     })--}}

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


