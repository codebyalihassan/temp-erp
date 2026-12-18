<?php $user = Auth::user();
$domain = $_SERVER['SERVER_NAME']; ?>

<!DOCTYPE html>
<html>

<head>

    <title>Adobe Acrobat Services PDF Embed API Sample</title>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1" />
    <meta id="viewport" name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css">

    @if ($menuhide)
        <style>
            #adobe-dc-view {
                width: calc(100% - 300px);
            }
        </style>
    @else
        <style>
            #adobe-dc-view {
                width: 100%;
            }
        </style>
    @endif
    <style>
        body {
            margin: 0;
            display: flex;
            height: 100vh;
        }



        #attachment-pane {
            width: 300px;
            height: 100vh;
            overflow-y: scroll;
        }

        ul {
            padding-left: 0px;
            margin-bottom: 0rem;
        }

        ul li {
            font-size: 12px;
            list-style: none;
        }

        .swal2-html-container,
        .swal2-title {
            font-family: Sans-serif;
        }

        p {
            font-size: 10px;
            text-align: justify;
            padding-right: 13px;
        }

        span {
            font-size: 10px;
            text-align: justify;
            padding-right: 13px;
        }

        .hide {
            display: none;
        }

        input[type="checkbox"]:checked:disabled::before {
            content: '\2713';
            display: inline-block;
            width: 16px;
            height: 16px;
            text-align: center;
            color: white;
            background-color: green;
            border-radius: 4px;
        }

        input[type="checkbox"]:disabled {
            appearance: none;
            -webkit-appearance: none;
            -moz-appearance: none;
            width: 16px;
            height: 16px;
            /*border: 2px solid #aaa;*/
            border-radius: 4px;
            outline: none;
        }

        .download-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 12px;
            font-size: 14px;
            font-weight: bold;
            text-decoration: none;
            color: white;
            border: none;
            border-radius: 4px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            position: relative;
            overflow: hidden;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
    <script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-app.js"></script>

    <script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-storage.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.min.js"></script>

</head>

<body onload="previewFile()" style="margin: 0px">


    @if ($menuhide)
        <div class="container" id="attachment-pane">
            <div class="row m-0 p-0">
                <div class="col-lg-12 mt-4 text-center">
                    <a href="https://print247.us/"><img
                            src="https://print247.us/wp-content/uploads/2023/01/Print247-Logo.png" alt=""></a>
                </div>
            </div>
            <div class="row m-0 p-0">
                <div class="col-lg-12 mt-2 text-center">
                    <h4>Final Specification</h4>
                </div>
            </div>
            <div class="row ml-3 mt-1 p-0">
                <ul>
                    <li>
                        <lable class="font-weight-bold">Customer Name:</lable> {{ @$data->customer->company_name }}
                    </li>
                    <li>
                    <li>
                        <lable class="font-weight-bold">Job Name:</lable> {{ $data->name }}
                    </li>
                    <li>
                        <lable class="font-weight-bold">Size:</lable>
                        <span> {{ $data->size }}</span>
                    </li>
                    <li>
                        <lable class="font-weight-bold">Style:</lable>
                        <span> {{ $data->style }}</span>
                    </li>
                    <li>
                        <lable class="font-weight-bold">Quantity:</lable>
                        <span> {{ $data->quantity }}</span>
                    </li>
                    <li>
                        <lable class="font-weight-bold">Material:</lable>
                        <span> {{ $data->stock }}</span>
                    </li>
                    <li>
                        <lable class="font-weight-bold">Finishing:</lable>
                        <span> {{ $data->printing }}</span>
                    </li>
                    <li>
                        <lable class="font-weight-bold">Extra Finishing:</lable>
                        <span> {{ $data->finishing }}</span>
                    </li>
                    @if ($data->usCustomerOrder && $data->usCustomerOrder->inward_links != null)
                        @php
                            $inwardLinks = json_decode($data->usCustomerOrder->inward_links, true);
                        @endphp
                        @if (is_array($inwardLinks))
                            @foreach ($inwardLinks as $inwardNo => $inwardLink)
                                <li>
                                    <lable class="font-weight-bold">Inward {{ $inwardNo }}:</lable>
                                    <span> <a style="text-decoration: none;" href="{{ $inwardLink }}"
                                            target="_blank">{{ $inwardLink }}</a></span>
                                </li>
                            @endforeach
                        @endif
                    @endif

                    @if ($data->ap_status < 2)
                        <li>

                            <span class="justified"><b>Note</b>: By giving your final approval, you confirm that you
                                have thoroughly reviewed and examined the artworks and are satisfied with their overall
                                quality, accuracy, and adherence to the project requirements. Your consent signifies
                                that you consider the artwork complete, ready for implementation, and fit for their
                                intended purpose. Please note that upon giving your final approval, any further
                                amendments, modifications, or changes to the artwork may result in additional costs,
                                delays, or impact the project timeline. Therefore, it is important that you carefully
                                review the following details and provide your consent accordingly.</span>
                            <br>
                            <br>
                            <ul>
                                <li><b> Project Title </b> <input type="checkbox" checked disabled></li>
                                <li><b>Artwork Description </b><input type="checkbox" checked disabled></li>
                                <li><b>File Names/Numbers </b><input type="checkbox" checked disabled></li>
                                <li><b>Accuracy of Design Elements</b> <input type="checkbox" checked disabled></li>
                                <li><b>Color Accuracy </b><input type="checkbox" checked disabled></li>
                                <li><b>Typography and Fonts </b> <input type="checkbox" checked disabled></li>
                                <li><b>Image and Illustration Quality </b> <input type="checkbox" checked disabled></li>
                                <li><b>Alignment and Composition </b><input type="checkbox" checked disabled></li>
                            </ul>

                            <br>
                        <li>
                    @endif
                </ul>
            </div>
            <div class="bottom-buttons row text-center mt-3">
                <div class="col-lg-12">
                    @if ($data->status == 1)
                        @if (@$server1)
                            @php
                                $serverSourceFiles = json_decode($data->server_source_file, true);
                            @endphp
                            @if (!is_array($serverSourceFiles))
                                @php
                                    $serverSourceFiles = [$data->server_source_file];
                                    $serverSourceFiles = array_filter($serverSourceFiles, function ($file) {
                                        return $file != null && $file != '';
                                    });
                                @endphp
                            @endif
                            @if (count($serverSourceFiles) > 0)
                                <div class="card text-white border-info mb-3 ml-3" style="  ">
                                    <div class="card-header bg-info text-left ">Server 1</div>
                                    <div class="card-body">
                                        @foreach ($serverSourceFiles as $i => $serverSourceFile)
                                            @php
                                                [$link, $sName] = artworkLinkAndServer($serverSourceFile);
                                            @endphp
                                            @if ($link)
                                                @php
                                                    $href = url("/pdf/get/file?link=$link&sName=$sName");
                                                    $href = str_replace('https', 'http', $href);
                                                @endphp

                                                <a class="download-btn btn btn-sm btn-info text-white gap mb-2"
                                                    target="_blank" href="{{ $href }}">
                                                    Source File {{ $i + 1 }} <i class="fas fa-download"></i>
                                                </a>
                                            @endif
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if ($data->usCustomerOrder && $data->usCustomerOrder->nfc_file != null)
                                @if (strpos($data->usCustomerOrder->nfc_file, 'firebasestorage') !== false)
                                <a class="download-btn btn btn-sm btn-success mb-2"
                                            style="margin-top: 15%;background-color: #4016af;" target="_blank"
                                            href="{{ $data->usCustomerOrder->nfc_file }}">
                                            Download NFC File <i class="fas fa-download"></i>
                                        </a>
                                @else
                                    @php
                                    [$link, $sName] = artworkLinkAndServer($data->usCustomerOrder->nfc_file); @endphp
                                    @if ($link)
                                        @php
                                            $href = url("/pdf/get/file?link=$link&sName=$sName");
                                            $href = str_replace('https', 'http', $href);
                                        @endphp
                                        <a class="download-btn btn btn-sm btn-success"
                                            style="margin-top: 15%;background-color: #4016af;" target="_blank"
                                            href="{{ $href }}">
                                            Download NFC File <i class="fas fa-download"></i>
                                        </a>
                                    @endif

                                @endif
                            @endif
                        @endif
                        @if (@$server2)
                            @if ($data->cloud_source_file)
                                @php
                                    $cloudSourceFiles = json_decode($data->cloud_source_file, true);
                                @endphp
                                @if (!is_array($cloudSourceFiles))
                                    @php
                                        $cloudSourceFiles = [$data->cloud_source_file];
                                    @endphp
                                @endif
                                <div class="card text-white border-success mb-3 ml-3" style="  ">
                                    <div class="card-header bg-success text-left ">Server 2
                                    </div>
                                    <div class="card-body">
                                        @foreach ($cloudSourceFiles as $i => $cloudSourceFile)
                                            <a class="download-btn btn btn-sm btn-success text-white gap mb-2"
                                                target="_blank" href="{{ $cloudSourceFile }}">
                                                Source File {{ $i + 1 }} <i class="fas fa-download"></i>
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endif
                    @endif
                </div>
            </div>
        </div>

    @endif
    <input type="hidden" id="admincheck" value="0">
    <div id="adobe-dc-view"></div>
    @if ($user)
        <script type="text/javascript">
            const profile = {
                userProfile: {
                    name: "{{ $user->name }}",
                    email: "{{ $user->email }}"
                }
            };
        </script>
    @else
        <script type="text/javascript">
            const profile = {
                userProfile: {
                    name: "Guest"
                }
            };
        </script>
    @endif
    @if ($domain == 'erp.print247.us')
        <script>
            const clientId = "0f861bd04c5547fa86e72bc12eb09986";
        </script>
    @elseif($domain == 'approve.print247.us')
        <script>
            const clientId = "0f9ad0371e8d4f59946e2ab63bf84167";
        </script>
    @endif
    @php
        if ($data->b_artwork_file != null) {
            $file = $data->b_artwork_file;
        } else {
            $file = $data->file;
        }
    @endphp


    <script type="text/javascript">
        function toggleAgree() {
            var checkbox = document.getElementById("approvalCheckbox");
            var button = document.getElementById("approveButton");

            if (checkbox.checked) {
                button.disabled = false;
            } else {
                button.disabled = true;

            }
        }

        $('#approveButton').click(function() {
            const baseUrl = "{{ url('/') }}"
            const token = "{{ csrf_token() }}"
            const serial = "{{ $data->serial }}";
            $.ajax({
                type: 'POST',
                url: `${baseUrl}/pdf/art/approve/${serial}/change-status`,
                data: {
                    '_token': token
                },
                success: function(result) {
                    $('#approve_section').addClass('hide')
                    $('#uploadartwork').removeClass('hide')
                }
            });
        })

        function generateRandomNumber() {
            return Math.floor(1000 + Math.random() * 9000);
        }


        function encryptNumber(number) {
            return number * 66;
        }


        var url = "{{ $file }}";
        var originalFileName = url.split("?")[0].split("/").slice(-1)[0]

        var fileName = originalFileName.replace("%2F", "/")

        var showFileName = fileName.replace("pdf/", "")


        const divId = "adobe-dc-view";

        const pdfId = "{{ $data->serial }}"

        const previewConfig = {
            embedMode: "FULL_WINDOW",
            showDownloadPDF: false,
            showPrintPDF: false,
            showAnnotationTools: false
        }


        const saveOptions = {
            autoSaveFrequency: 2,
            enableFocusPolling: false,
            showSaveButton: true,
            showfilePollFrequency: 10,
            keepPolling: true
        }
        const statusOptions = {
            filePollFrequency: 1,
            keepPolling: false
        }


        function previewFile() {
            var adobeDCView = new AdobeDC.View({
                clientId: clientId,
                divId: divId
            });
            // Consume previewConfig here. . .
            adobeDCView.previewFile({
                content: {
                    location: {
                        url: url
                    }
                },
                metaData: {
                    fileName: showFileName
                }
            }, previewConfig);

            adobeDCView.registerCallback(
                AdobeDC.View.Enum.CallbackType.GET_USER_PROFILE_API,
                function() {
                    return new Promise((resolve, reject) => {
                        resolve({
                            code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                            data: profile
                        });
                    });
                }, {});

            adobeDCView.registerCallback(
                AdobeDC.View.Enum.CallbackType.SAVE_API,
                function(metaData, content, options) {


                    var uint8Array = new Uint8Array(content);
                    let blob = new Blob([uint8Array], {
                        type: 'application/pdf'
                    });

                    var storage = firebase.storage().ref(fileName);
                    var upload = storage.put(blob);
                    upload.on('state_changed',
                        (snapshot) => {
                            const progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;

                            var speed = parseInt(progress);
                            $('.loadingcheck').text('Upload is ' + speed + '% Done');
                            console.log('Upload is ' + progress + '% done');
                            var percent = speed + "%";
                            disableApprove(percent)
                            switch (snapshot.state) {
                                case 'paused':
                                    console.log('Upload is paused');
                                    break;
                                case 'running':
                                    console.log('Upload is running');
                                    break;
                            }
                        },
                        (error) => {},
                        () => {
                            enableApprove()
                        }
                    );


                    return new Promise((resolve, reject) => {
                        resolve({
                            code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                            data: {
                                metaData: {
                                    fileName: fileName
                                }
                            }
                        });
                    });

                },
                saveOptions
            );


            adobeDCView.registerCallback(
                AdobeDC.View.Enum.CallbackType.STATUS_API,
                function(metaData) {
                    disableApprove()
                    return new Promise((resolve, reject) => {
                        resolve({
                            code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                            data: {},
                        });
                    });
                },
                statusOptions
            );
        }

        function enableApprove() {
            $('#approve').css("cursor", "pointer");
            $('#approve').text("Approve");
            $('#revision').css("cursor", "pointer");
            $('#revision').text("Revision");
        }

        function disableApprove(number = "...") {
            $('.disableBtn').css("cursor", "not-allowed");
            $('.disableBtn').text("Saving " + number);
        }

        function showRevisionBox(id) {
            var token = "{{ csrf_token() }}"
            Swal.fire({
                title: 'Are you sure you want to Revise it ?',
                text: "Enter your remarks here",
                input: 'textarea',
                inputAttributes: {
                    autocapitalize: 'off'
                },
                showCancelButton: true,
                confirmButtonText: 'Submit',
                showLoaderOnConfirm: true,
                preConfirm: (text) => {
                    $.ajax({
                        type: 'POST',
                        url: '/pdf/' + id + '/change-status',
                        data: {
                            '_token': token,
                            'status': 'revision',
                            'revision': text
                        },
                        success: function(result) {
                            if (result.status == 'success') {
                                location.reload();
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Something went wrong'
                                })
                            }
                        }
                    });
                },
                allowOutsideClick: () => !Swal.isLoading()
            }).then((result) => {
                if (result.isConfirmed) {

                }
            })
        }

        function showApproveBox(id) {
            var token = "{{ csrf_token() }}"
            Swal.fire({
                title: 'Are you sure you want to approve it ?',
                // text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: 'green',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Approve '
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        type: 'POST',
                        url: '/pdf/' + id + '/change-status',
                        data: {
                            '_token': token,
                            'status': 'approve'
                        },
                        success: function(result) {
                            if (result.status == 'success') {
                                location.reload();
                            } else {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'Something went wrong'
                                })
                            }
                        }
                    });
                }
            })
        }

        $('#revision').click(function() {
            showRevisionBox(pdfId);
        })
        $('#approve').click(function() {
            showApproveBox(pdfId);
        })
    </script>
</body>

</html>
