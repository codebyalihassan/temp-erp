<?php $user = Auth::user(); $domain = $_SERVER['SERVER_NAME']; ?>
    <!DOCTYPE html>
<html>
<head>
    <title>Adobe Acrobat Services PDF Embed API Sample</title>
    <meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=edge,chrome=1"/>
    <meta id="viewport" name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/css/bootstrap.min.css">
    <style>
        body {
            margin: 0;
            display: flex;
            height: 100vh;
        }

        #adobe-dc-view {
            width: calc(100% - 300px);
        }

        #attachment-pane {
            width: 300px;
            height: 100vh;
            overflow-y: scroll;
        }
        ul{
            padding-left: 0px;
            margin-bottom: 0rem;
        }

        ul li {
            font-size: 12px;
            list-style: none;
        }

        .swal2-html-container, .swal2-title {
            font-family: Sans-serif;
        }
        p{
            font-size: 10px;
            text-align: justify;
            padding-right: 13px;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
    <script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-app.js"></script>

    <script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-storage.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>

    <script type="text/javascript" src="{{ asset('firebasejs/config.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.min.js"></script>

</head>
<body onload="previewFile()" style="margin: 0px">
<div class="container" id="attachment-pane">
    <div class="row m-0 p-0">
        <div class="col-lg-12 mt-4 text-center">
            <a href="https://print247.us/"><img src="https://print247.us/wp-content/uploads/2023/01/Print247-Logo.png"
                                                alt=""></a>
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
                <lable class="font-weight-bold">Customer Name:</lable> {{$data->customer->company_name}}</li>
            <li><li>
                <lable class="font-weight-bold">Job Name:</lable> {{$data->name}}</li>
            <li>
                <lable class="font-weight-bold">Size:</lable>
                <span> {{$data->size}}</span></li>
            <li>
                <lable class="font-weight-bold">Style:</lable>
                <span> {{$data->style}}</span></li>
            <li>
                <lable class="font-weight-bold">Quantity:</lable>
                <span> {{$data->quantity}}</span></li>
            <li>
                <lable class="font-weight-bold">Material:</lable>
                <span> {{$data->stock}}</span></li>
            <li>
                <lable class="font-weight-bold">Finishing:</lable>
                <span> {{$data->printing}}</span></li>
            <li>
                <lable class="font-weight-bold">Extra Finishing:</lable>
                <span> {{$data->finishing}}</span></li>
            <li>
                <lable class="font-weight-bold">Revisions:</lable>
                <span id="revision_count"> {{$data->revision_count}}</span></li>
{{--            <li>--}}
{{--                <lable class="font-weight-bold">Revision Comments:</lable>--}}
{{--                <span id="revision_count">--}}
{{--                    @foreach($data->revision as $val)--}}
{{--                        {{$val->description}}@if(!$loop->last),@endif--}}
{{--                    @endforeach--}}
{{--                </span></li>--}}
            <li class="mt-1" @if($data->design_type == 'Dieline') style="height: 47vh;" @endif >
                @if($data->design_type != 'Dieline')
                <p>Please review the attached Design Proof and Final Specification for your order. We have conducted a thorough examination of the specifications and believe that we have a comprehensive understanding of the requirements. However, we kindly request your confirmation regarding the inclusion of all necessary details and the absence of any omissions.
                    If you notice any missing information, please inform us promptly. Additionally, we would appreciate it if you could verify the accuracy of the shipping address. Our goal is to ensure a complete understanding of the project requirements, enabling us to deliver the best possible results.
                    <br><b>Please note that once we receive your approval and proceed with the production order, we cannot be held liable for any errors or oversights.</b></p>
                    @endif
            </li>
        </ul>
    </div>
{{--    <div class="" style="max-width: 300px!important">--}}
        <div class="bottom-buttons row text-center">
            <div class="col-lg-12">
                @if($ipAddress !== '116.58.20.234')
                <button id="approve" class="btn btn-sm btn-success disableBtn"
                        @if($data->status == 3 || $data->status == 1) style="cursor: not-allowed;" disabled
                        @endif type="button">@if($data->status == 1)
                        Approved
                    @else
                        Approve
                    @endif
                </button>
                @else
                    @if($user && $user->hasRole('admin'))
                    <button id="approve" class="btn btn-sm btn-success disableBtn"
                            @if($data->status == 3 || $data->status == 1) style="cursor: not-allowed;" disabled
                            @endif type="button">@if($data->status == 1)
                            Approved
                        @else
                            Approve
                        @endif
                    </button>
                        @endif
                @endif
                @if($data->status != 1)
                    <button id="revision" class="btn btn-sm btn-warning disableBtn"
                            @if($data->status == 3) style="cursor: not-allowed;" disabled
                            @endif type="button">Revision @if($data->status == 3)
                            Requested
                        @endif
                    </button>
                @endif
                @if($data->design_type == 'Dieline')
                    <a id="download" class="btn btn-sm btn-danger" href="{{'/pdf/download/198'.$data->id.'587'}}">Download</a>
                @endif
            </div>
        </div>
{{--    </div>--}}
</div>
<div id="adobe-dc-view">

</div>

<div id="adobe-dc-view1"></div>
@if($user)
    <script type="text/javascript">
        const profile = {
            userProfile: {
                name: "{{$user->name}}",
                email: "{{$user->email}}"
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
@if($domain == "erp.print247.us")
    <script>
        const clientId = "0f861bd04c5547fa86e72bc12eb09986";
    </script>
@elseif($domain == "approve.print247.us")
    <script>
        const clientId = "0f9ad0371e8d4f59946e2ab63bf84167";
    </script>
@endif
<script type="text/javascript">


    var url = "{{$data->file}}";
    var originalFileName = url.split("?")[0].split("/").slice(-1)[0]

    var fileName = originalFileName.replace("%2F", "/")

    var showFileName = fileName.replace("pdf/", "")


    const divId = "adobe-dc-view";
    const divId1 = "adobe-dc-view1";

    const pdfId = "{{$data->id}}"

    const previewConfig = {
        embedMode: "FULL_WINDOW",
        showDownloadPDF: false,
        showPrintPDF: false,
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
        var adobeDCView = new AdobeDC.View({clientId: clientId, divId: divId});
        var adobeDCView1 = new AdobeDC.View({clientId: clientId, divId: divId1});
        // Consume previewConfig here. . .
        adobeDCView.previewFile({
            content: {location: {url: url}},
            metaData: {fileName: showFileName}
        }, previewConfig);

        adobeDCView.registerCallback(
            AdobeDC.View.Enum.CallbackType.GET_USER_PROFILE_API,
            function () {
                return new Promise((resolve, reject) => {
                    resolve({
                        code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                        data: profile
                    });
                });
            },
            {});

        adobeDCView.registerCallback(
            AdobeDC.View.Enum.CallbackType.SAVE_API,
            function (metaData, content, options) {


                var uint8Array = new Uint8Array(content);
                let blob = new Blob([uint8Array], {type: 'application/pdf'});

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
                    (error) => {
                    },
                    () => {
                        enableApprove()
                    }
                );


                return new Promise((resolve, reject) => {
                    resolve({
                        code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                        data: {metaData: {fileName: fileName}}
                    });
                });

            },
            saveOptions
        );


        adobeDCView.registerCallback(
            AdobeDC.View.Enum.CallbackType.STATUS_API,
            function (metaData) {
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
        adobeDCView1.previewFile({
            content: {location: {url: url}},
            metaData: {fileName: showFileName}
        }, previewConfig);

        adobeDCView1.registerCallback(
            AdobeDC.View.Enum.CallbackType.GET_USER_PROFILE_API,
            function () {
                return new Promise((resolve, reject) => {
                    resolve({
                        code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                        data: profile
                    });
                });
            },
            {});

        adobeDCView1.registerCallback(
            AdobeDC.View.Enum.CallbackType.SAVE_API,
            function (metaData, content, options) {


                var uint8Array = new Uint8Array(content);
                let blob = new Blob([uint8Array], {type: 'application/pdf'});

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
                    (error) => {
                    },
                    () => {
                        enableApprove()
                    }
                );


                return new Promise((resolve, reject) => {
                    resolve({
                        code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                        data: {metaData: {fileName: fileName}}
                    });
                });

            },
            saveOptions
        );


        adobeDCView1.registerCallback(
            AdobeDC.View.Enum.CallbackType.STATUS_API,
            function (metaData) {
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
        var token = "{{csrf_token()}}"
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
                    data: {'_token': token, 'status': 'revision', 'revision': text},
                    success: function (result) {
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
        var token = "{{csrf_token()}}"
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
                    data: {'_token': token, 'status': 'approve'},
                    success: function (result) {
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

    $('#revision').click(function () {
        showRevisionBox(pdfId);
    })
    $('#approve').click(function () {
        showApproveBox(pdfId);
    })


</script>
</body>
</html>
