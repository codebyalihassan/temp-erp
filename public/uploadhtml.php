<!DOCTYPE html>
<html>
<head>
    <title>Upload File with Loader</title>
    <style>
        .loader {
            display: none;
            border: 16px solid #f3f3f3;
            border-top: 16px solid #3498db;
            border-radius: 50%;
            width: 120px;
            height: 120px;
            animation: spin 2s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
<h1>Upload File with Loader</h1>
<form id="uploadForm" enctype="multipart/form-data">
    <input type="file" id="fileInput" accept=".pdf,.zip">
    <input type="text" id="workOrderNumber" placeholder="Work Order Number" required>
    <input type="submit" value="Upload">
</form>
<div id="loader" class="loader"></div>
<div id="message"></div>
<div id="downloadLink"></div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    $(document).ready(function() {
        const uploadForm = $('#uploadForm');
        const fileInput = $('#fileInput');
        const workOrderNumberInput = $('#workOrderNumber');
        const loader = $('#loader');
        const message = $('#message');
        const downloadLink = $('#downloadLink');

        uploadForm.on('submit', function(e) {
            e.preventDefault();

            const file = fileInput[0].files[0];
            const workOrderNumber = workOrderNumberInput.val();

            if (file && workOrderNumber) {
                const formData = new FormData();
                formData.append('file', file);
                formData.append('workOrderNumber', workOrderNumber);

                $.ajax({
                    url: 'http://pos.biztekapps.com:8080/dataup/upload.php',
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    xhr: function() {
                        const xhr = new window.XMLHttpRequest();
                        xhr.upload.onprogress = function(e) {
                            const progress = Math.round((e.loaded / e.total) * 100);
                            loader.css('display', 'block');
                            loader.text(progress + '%');
                        };
                        return xhr;
                    },
                    success: function(response) {
                        loader.css('display', 'none');
                        message.text('File uploaded successfully!');
                        downloadLink.html(<a href="${response}" target="_blank">Download</a>);
                    },
                    error: function(xhr) {
                        loader.css('display', 'none');
                        message.text('Failed to upload file.');
                        downloadLink.empty();
                    }
                });
            }
        });
    });
</script>
</body>
</html>
