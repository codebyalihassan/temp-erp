<html>
<head>
    <title>Upload File with Progress Bar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"/>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            background: radial-gradient(#ff7f60, transparent);
        }

        .container {
            max-width: 500px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
            background: linear-gradient(to right, #ff7e5f, #feb47b);
        }

        h1 {
            margin-top: 0;
            text-align: center;
        }

        .logo {
            width: 150px;
            margin-bottom: 20px;
        }

        .outer-div {
            width: 95%;
            max-width: 500px;
            margin: 0 auto;
            background-color: #f8f9fa;
            border-radius: 10px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.5);
            padding: 20px;
        }

        .inner-div {
            background-color: #fff;
            padding: 20px;
        }

        .inner-div h4 {
            font-size: 14px;
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .inner-div h4 span {
            display: inline-block;
            margin-left: 10px;
            text-align: right;
            font-weight: bold;
        }

        #filecheckfield {
            text-align: center;
            margin-bottom: 20px;
            font-weight: bold;
        }

        #uploadbtn {
            width: 100%;
        }

        #progressContainer {
            margin-bottom: 20px;
        }

        .progress-bar {
            background-color: #007bff;
        }

        #progressText {
            font-weight: bold;
        }

        #message {
            text-align: center;
            margin-bottom: 20px;
        }

        #downloadLink {
            text-align: center;
        }
    </style>
</head>
<body>
<div class="container">
    <img class="logo" src="https://print247.us/image/Print247-Logo-mobile.png" alt="Logo">
    <h1>Upload Artwork</h1>

    <h5 class="mt-4" id="filecheckfield">@if($data["file"] == 1) File is Already Uploaded.@endif</h5>

    <div id="divhide" @if($data["file"] == 1 && $data["status"] < 2) style="display: none" @endif>
        <input type="hidden" class="form-control" id="workOrderNumber" placeholder="Work Order Number" required>
        <form id="fileUploadForm" enctype="multipart/form-data">
            <div id='appendable'>
                <div id="fileInputsContainer">
                    <div class="form-group">
                        <label for="files">Select Files:</label>
                        <div style="display: flex; align-items: center;">
                            <input type="file" class="form-control-file"
                                   style="padding: 10px; background-color: transparent; color: #ffffff; font-size: 16px;"
                                   name="files[]">
                            <div style="text-align: end; margin-top: 2px;">
                                <button class="btn btn-sm btn-danger delete-file">Delete File</button>
                            </div>
                        </div>

                        <input type="hidden" class="filename" name="filename[]" value="">

                    </div>
                </div>
                <button type="button" class="btn btn-primary btn-block" id="addFileInput">Add Another File</button>
                <button type="button" class="btn btn-success btn-block mt-3 fileUploadFormbutton">Upload Files</button>
                <div id="progress-container" class="mt-4">

                </div>
            </div>
        </form>


    </div>
    <input type="hidden" id="serial" value="{{$pdf->serial}}">


    <div id="" class=" message text-center"></div>
    <div id="" class=" downloadLink text-center"></div>

    <div class="outer-div">
        <div class="inner-div">
            <h4>Invoice ID: <span id="invoice_id">{{$data["invoice_id"]}}</span></h4>
            <h4>Customer Name: <span id="customer_name">{{$data["customer"]}}</span></h4>
            <h4>Job Name: <span id="job_name">{{$data["job_name"]}}</span></h4>
            <h4>Designer Name: <span id="designer_name">{{$data["designer"]}}</span></h4>
            <h4>Rep Name: <span id="rep_name">{{$data["rep"]}}</span></h4>
        </div>
    </div>


</div>
<input type="hidden" id="userId">

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-app.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-storage.js"></script>
<script src="https://www.gstatic.com/firebasejs/8.6.5/firebase-messaging.js"></script>
<script type="text/javascript" src="{{ asset('firebasejs/config.js') }}"></script>
<script>

    const uploadForm = $('#uploadForm');
    const fileInput = $('.fileInput');
    const workOrderNumberInput = $('#workOrderNumber');
    const progressBar = $('.progressBar');
    const progressText = $('.progressText');
    const message = $('.message');
    const downloadLink = $('.downloadLink');
    const userIDInput = $('#userId');
    const serial = $('#serial').val()
    const csrfToken = $('meta[name="csrf-token"]').attr('content');

    var params = new URLSearchParams(window.location.search);
    var tokenValue = params.get('token');

    const tokenParts = tokenValue?.split('-');
    var paramValue = tokenParts ? tokenParts[0] : ""
    var userID = tokenParts ? tokenParts[1] : ""
    workOrderNumberInput.val(paramValue);
    userIDInput.val(userID);

    // Access the value before the hyphen
    const tokenBeforeHyphen = tokenParts ? tokenParts[0] : "";
    var lastDigit = paramValue.slice(-4);
    paramValue = paramValue.slice(0, -4);
    var filenames = [];

    $(document).ready(function () {

        $('#addFileInput').click(function () {
            var newFileInput = '<div class="form-group">' +
                '<div style="display: flex; align-items: center;">'+
                '<input type="file" class="form-control-file" style="padding: 10px;  background-color: transparent; color: #ffffff;  font-size: 16px;" name="files[]" >' +
                '<div style="text-align: end;margin-top: 2px;"><button class="btn btn-sm btn-danger delete-file" >Delete File</button></div>' +
                '</div>'+
                '<input type="hidden" class="filename" name="filename[]" value="" >' +
                '</div>'
            ;

            $('#fileInputsContainer').append(newFileInput);
        });
    });


    uploadForm.on('submit', function (e) {

        e.preventDefault();


        var fileInputs = $(".fileInput");
        var formData = new FormData();


        fileInputs.each(function (index) {
            var fileInput = $(this)[0];
            var files = fileInput.files;

            // Check if there are any files selected
            if (files.length > 0) {
                // Iterate through the selected files
                for (var i = 0; i < files.length; i++) {
                    var file = files[i];
                    const fileext = file.name.split('.').pop();

                    // Check the file extension
                    if (fileext != 'zip') {
                        alert('Please select a zip File');
                        return false; // This will exit the loop and the each() function
                    }

                    // Append the file to the FormData object
                    formData.append('file[]', file);
                }
            }
        });


        const workOrderNumber = workOrderNumberInput.val();
        formData.append('workOrderNumber', workOrderNumber);


        if (fileInputs && workOrderNumber) {
            // const formData = new FormData();
            // formData.append('file', fileInputs);
            // formData.append('workOrderNumber', workOrderNumber);


            $.ajax({
                url: "<?php echo check_ip(); ?>/ArtWorkSource/upload.php",


                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                xhr: function () {
                    const xhr = new window.XMLHttpRequest();
                    xhr.upload.onprogress = function (e) {
                        if (e.lengthComputable) {
                            const progress = Math.round((e.loaded / e.total) * 100);
                            progressBar.width(progress + '%').attr('aria-valuenow', progress);
                            progressText.text(progress + '%');
                        }
                    };
                    return xhr;
                },
                success: function (response) {
                    console.log(response);
                    progressBar.width('0%').attr('aria-valuenow', 0);
                    progressText.text('0%');
                    message.text('File uploaded successfully!');
                    $('#divhide').css('display', 'none');

                    let linksHtml = '';
                    const newresponse = JSON.parse(response);


                    $.each(newresponse, function (index, url) {


                        linksHtml += `<a href="${url}" target="_blank">Download File No  ${index + 1}</a><br>`;
                    });


                    downloadLink.html(linksHtml);


                    // downloadLink.html(`<a href="${response}" target="_blank">Download</a>`);
                    //   window.location.href = 'https://erp.print247.us/admin/productions';
                    $.ajax({
                        url: '',
                        type: 'GET',
                        success: function (response) {

                            //window.location.href = 'https://erp.print247.us/admin/productions';
                            console.log(response);
                            // Process the response data
                        },
                        error: function (xhr, status, error) {
                            console.log('Error:', error);
                            // Handle errors
                        }
                    });
                },
                error: function (xhr) {
                    progressBar.width('0%').attr('aria-valuenow', 0);
                    progressText.text('0%');
                    message.text('Failed to upload file.');
                    downloadLink.empty();
                }
            });
        }
    });


    $(document).on('click', '.fileUploadFormbutton', function () {


        $('#fileInputsContainer .filename').each(function () {
            let value = $(this).val();
            console.log(value);
            if (value == null || value == undefined || value == "") {
                alert('One of Files is not uploaded!');
                location.reload();
                return false;
            }
            filenames.push(value);
        });



        let stringfy_files = JSON.stringify(filenames)
        console.log(filenames)

        var formData = new FormData();
        formData.append('token', paramValue);
        formData.append('admin', lastDigit);
        formData.append('link', stringfy_files);
        formData.append('user_id', userIDInput.val());


        // Send an AJAX POST request to the server
        $.ajax({
            type: 'POST',
            url: `/admin/productions/${serial}/attach-file-links`,
            headers: {
                'X-CSRF-TOKEN': csrfToken
            },
            data: formData,
            dataType: 'json',
            contentType: false,
            processData: false,
            success: function (res) {
                console.log(res)
                window.location.href = '/admin/productions';
            },
            error: function () {
                // Handle AJAX errors here
                console.error('An error occurred during the upload process.');
            }
        });


    });


    $(document).on('click', '.delete-file', function () {
        $(this).closest('.form-group').remove();
    });

    $(document).on('change', '.form-control-file', function () {


        var fileInput = $(this);
        var file = fileInput[0].files[0];
        var fileName = file.name;
        var fileExtension = fileName.split('.').pop().toLowerCase();
        var allowedExtensions = ['zip', 'rar', '7z', 'tar', 'gz', 'bz2'];

        if ($.inArray(fileExtension, allowedExtensions) == -1) {
            alert('Invalid file type. Only ' + allowedExtensions.join(', ') + ' are allowed.');
            fileInput.val('');
            return false;
        }


        var formData = new FormData();
        const workOrderNumber = workOrderNumberInput.val();
        formData.append('file', file);
        formData.append('workOrderNumber', workOrderNumber);
        var progressBarContainer = $('#progress-container');
        var currnt_fileuploader = $(this);

        uploadToFireBase(file,progressBarContainer,currnt_fileuploader)
    });


    $(document).on('click', '#addnewfile', function () {
        var newHtml = '<span class="htmlcontainer"><div class="form-group">' +
            '<label for="fileInput">Select File:</label>' +
            '<input type="file" class="form-control-file fileInput" accept=".zip, application/zip">' +
            '<button type="button" class="btn btn-sm mb-2 btn-danger removefile">Remove</button>' +
            '</div>' +


            '</span>';

        $('#appendable').append(newHtml);
    });
    $(document).on('click', '.removefile', function () {
        $(this).closest('.htmlcontainer').remove();
    });

    function uploadToFireBase(file,progressBarContainer,currnt_fileuploader) {
        const monthNames = ["January", "February", "March", "April", "May", "June",
            "July", "August", "September", "October", "November", "December"
        ];
        const d = new Date();
        const month = monthNames[d.getMonth()];
        const year = d.getFullYear();
        if (!firebase.apps.length) {
            firebase.initializeApp(firebaseConfig);
        }
        var storage = firebase.storage();
        var storageRef = storage.ref(`server-source-files/${month}_${year}/` + file.name + d);
        var uploadTask = storageRef.put(file);
        uploadTask.on(
            "state_changed",
            function (snapshot) {
                const percent = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;
                progressBarContainer.html('<div class="progress">' +
                    '<div class="progress-bar bg-success" style="width: ' + percent + '%;">' +
                    percent.toFixed(2) + '%' +
                    '</div>' +
                    '</div>');
            },
            function (error) {
                console.log("Upload error:", error);
                toastr.error("something went wrong in uploading");
            },
            function () {
                uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {
                    currnt_fileuploader.closest('.form-group').find('.filename').val(downloadURL);
                    progressBarContainer.html('<div class="alert alert-success">File uploaded successfully.</div>');

                });
            }
        );
    }

</script>
</body>
</html>
