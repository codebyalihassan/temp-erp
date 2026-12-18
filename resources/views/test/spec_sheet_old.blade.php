<?php $user = Auth::user(); $domain = $_SERVER['SERVER_NAME'];?>
    <!DOCTYPE html>
<html>
<head>
    <title>Adobe Acrobat Services PDF Embed API Sample</title>
    <meta charset="utf-8"/>
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
            width: calc(100% - 400px);
        }

        #attachment-pane {
            width: 400px;
            height: 100vh;
            overflow-y: scroll;
            display: flex;
            flex-direction: column;
        }

        #attachment-pane .p247-disclaimer-footer .p247-disclaimer {
            margin: 0 !important;
            padding: 0 4px !important;
            font-size: 8px !important;
            line-height: 1.35 !important;
            font-weight: bold !important;
            color: black !important;
            text-align: left !important;
        }

        ul {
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

        p {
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

    
    @php
    $firebaseConfig = [
        'apiKey' => getenv('STORAGE_FIREBASE_API_KEY'),
        'authDomain' => getenv('STORAGE_FIREBASE_AUTH_DOMAIN'),
        'projectId' => getenv('STORAGE_FIREBASE_PROJECT_ID'),
        'storageBucket' => getenv('STORAGE_FIREBASE_STORAGE_BUCKET'),
        'messagingSenderId' => getenv('STORAGE_FIREBASE_MESSAGING_SENDER_ID'),
        'appId' => getenv('STORAGE_FIREBASE_APP_ID'),
        ];
    $encoded = base64_encode(json_encode($firebaseConfig));
@endphp

<script>
    window.firebaseConfig = JSON.parse(atob("<?php echo $encoded; ?>"));
</script>


    <script type="text/javascript" src="{{ asset('firebasejs/config.js') }}"></script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.4.1/dist/js/bootstrap.min.js"></script>

</head>
<body onload="previewFile()"  class="my-body-class" style="margin: 0px">
<div class="container" id="attachment-pane">
    <div class="row m-0 p-0">
        <div class="col-lg-12 mt-4 text-center">
            <a href="https://print247.us/"><img src="https://print247.us/wp-content/uploads/2023/01/Print247-Logo.png"
                                                alt=""></a>
        </div>
    </div>
    <div class="row m-0 p-0">
        <div class="col-lg-12 mt-2 text-center">
            <h4>Final Specifications</h4>
        </div>
    </div>

    <div class="row ml-3 mt-1 p-0">
        <ul>
            <li>
                <lable class="font-weight-bold">Customer Name:</lable> {{@$data->customer->company_name}}</li>
            <li>
            <li>
                <lable class="font-weight-bold">Job Name:</lable> {{@$data->name}}</li>
            <li>
                <lable class="font-weight-bold">Size:</lable>
                <span> {{@$data->size}}</span></li>
            <li>
                <lable class="font-weight-bold">Style:</lable>
                <span> {{@$data->style}}</span></li>
            <li>
                <lable class="font-weight-bold">Quantity:</lable>
                <span> {{@$data->quantity}}</span></li>
            <li>
                <lable class="font-weight-bold">Material:</lable>
                <span> {{@$data->stock}}</span></li>
            <li>
                <lable class="font-weight-bold">Finishing:</lable>
                <span> {{@$data->printing}}</span></li>
            <li>

                @php

                
        $finishings = explode(" + ", @$data->finishing);
if (
    !in_array("Spot UV", $finishings, true) &&
    !in_array("3D Raised Spot UV", $finishings, true)
) {
    $finishings = array_filter($finishings, function ($item) {
        return stripos($item, 'diff for all') === false &&
               stripos($item, 'same for all') === false;
    });
}
$finishings = implode(" + ", $finishings);
                @endphp


                <lable class="font-weight-bold">Extra Finishing:</lable>
                <span> {{preg_replace('/\+\s*$/', '',str_replace("No. of Layers", "", @$finishings))}}</span></li>

            @if($data->invoice_detail==null && @$data->design_type == 'Design_Manual' && $data->product_type==3)
                    <li>
                        <lable class="font-weight-bold">Core Dia:</lable>
                        <span> {{@$data->core_dia}}</span></li>
                    <li>
                        <lable class="font-weight-bold">Maximum Roll Dia:</lable>
                        <span> {{@$data->maximum_roll_dia}}</span></li>
                    <li>
                        <lable class="font-weight-bold">Direction:</lable>
                        <span> {{@$data->direction}}</span></li>
            @endif
            @if(@$data->invoice_detail->json)
            @php 
                $json = json_decode($data->invoice_detail->json);
                $finishings = $json && @$json->all_finishing ? $json->all_finishing : [];
                $layersFinishFound = array_filter($finishings, function($finish) {
                    return $finish->finishing_id == 287;
                });
                $noOfLayers = count($layersFinishFound) ? reset($layersFinishFound)->value : null;
            @endphp
            @if($noOfLayers)
            <li>
                <lable class="font-weight-bold">No of Layers:</lable>
                <span> {{@$noOfLayers}}</span></li>
            @endif
            @endif
            @php
              $ok=1;
                if($data->invoice_detail!=null){
                    $detail=json_decode($data->invoice_detail->json);
                    if($detail->type==3){
                        $ok=2;
                    }
                }

            @endphp
            @if($data->invoice_detail!=null && $ok==2)
                <li>
                    <lable class="font-weight-bold">Core Dia:</lable>
                    <span> {{@$detail->core_dia}}</span></li>
                <li>
                    <lable class="font-weight-bold">Maximum Roll Dia:</lable>
                    <span> {{@$detail->maximum_roll_dia}}</span></li>
                <li>
                    <lable class="font-weight-bold">Direction:</lable>
                    <span> {{@$detail->direction}}</span></li>
            @endif
{{--            @if(auth()->user()->id==54 )--}}
{{--                @dd($data)--}}
{{--            @endif--}}
            <li>
                <lable class="font-weight-bold">Revisions:</lable>
                <span id="revision_count"> {{@$data->revision_count}}</span></li>
            {{--            <li>--}}
            {{--                <lable class="font-weight-bold">Revision Comments:</lable>--}}
            {{--                <span id="revision_count">--}}
            {{--                    @foreach($data->revision as $val)--}}
            {{--                        {{$val->description}}@if(!$loop->last),@endif--}}
            {{--                    @endforeach--}}
            {{--                </span></li>--}}
            <li class="mt-1" @if(@$data->design_type == 'Dieline') style="height: 47vh;" @endif >
                @if(@$data->design_type != 'Dieline')
                    <p>Please review the attached Design Proof and Final Specification for your order. We have conducted
                        a thorough examination of the specifications and believe that we have a comprehensive
                        understanding of the requirements. However, we kindly request your confirmation regarding the
                        inclusion of all necessary details and the absence of any omissions.
                        If you notice any missing information, please inform us promptly. Additionally, we would
                        appreciate it if you could verify the accuracy of the shipping address. Our goal is to ensure a
                        complete understanding of the project requirements, enabling us to deliver the best possible
                        results.
                        <br><b>Please note that once we receive your approval and proceed with the production order, we
                            cannot be held liable for any errors or oversights.</b></p>
                @endif
            </li>
        </ul>
    </div>
    @if($user)
    {{--    <div class="" style="max-width: 300px!important">--}}
    <div class="bottom-buttons row text-center">
        <div class="col-lg-12">
            {{--                @if($ipCountry !== "Pakistan" && $ipCountry !== "No find" && $ipAddress !== "116.58.20.234")--}}
            @if($ipAddress !== "116.58.20.234" && @$data->status == 1)
                <button id="approve" class="btn btn-sm btn-success disableBtn"  style="cursor: not-allowed;" disabled
                        type="button">
                        Approved
                </button>
            @else
{{--                <button class="btn btn-sm btn-success disableBtn"--}}
{{--                        style="cursor: not-allowed;" disabled--}}
{{--                        type="button">--}}
{{--                    @if(@$data->status == 1)--}}
{{--                        Approved--}}
{{--                    @else--}}
{{--                        Approve--}}
{{--                    @endif--}}
{{--                </button>--}}
            @endif

            @if(@$data->status != 1)
                <button id="revision" class="btn btn-sm btn-warning disableBtn"
                        @if(@$data->status == 3)
                            style="cursor: not-allowed;" disabled
                        @endif
                        type="button">Revision
                    @if(@$data->status == 3)
                        Requested
                    @endif
                </button>
            @endif
            @if($user && $data->usCustomerOrder)
            <a target="_blank" href="{{url('admin/customer-orders-view/'.$data->usCustomerOrder->id)}}" class="btn btn-sm btn-primary">Order
            </a>
            @endif
            @if(@$data->dieline_type == 1)
                <a id="download" class="btn btn-sm btn-danger"
                   href="{{"/pdf/download/$data->serial"}}">Download</a>
            @endif
        </div>
    </div>
    @if(array_key_exists("dev",$_REQUEST) && $_REQUEST["dev"] == 1)

    <div style="width: 100%;height: 400px;margin-top: 20px">
        <iframe id="pdf" src="https://3-d-model-three.vercel.app/" style="width: 100%;height: 100%"></iframe>
    </div>
    @endif
    @endif
    <div class="p247-disclaimer-footer" style="margin-top:auto;padding:12px 10px 14px;">
        {!! print247DisclaimerHtml('social_media_authorization') !!}
    </div>
    {{--    </div>--}}
</div>
<div id="adobe-dc-view">

</div>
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
@if(@$data->status == 1)
    <script>
        const previewConfig = {
            embedMode: "FULL_WINDOW",
            showDownloadPDF: false,
            showPrintPDF: false,
            showAnnotationTools: false
        }
    </script>
@else
    <script>
        const previewConfig = {
            embedMode: "FULL_WINDOW",
            showDownloadPDF: false,
            showPrintPDF: false,
        }
    </script>
@endif

<script type="text/javascript">

    @if(Session::has('message'))
    var alertType = {!! json_encode(Session::get('alert-type', 'info')) !!};
    console.log(alertType)
    {{--var alertMessage = {!! json_encode(Session::get('message')) !!};--}}
    {{--var alerter = toastr[alertType];--}}

    // if (alerter) {
    //     alerter(alertMessage);
    // } else {
    //     toastr.error("toastr alert-type " + alertType + " is unknown");
    // }
    @endif
    const baseURL = "{{url("/")}}";



    var url = "{{@$data->file}}";


    var originalFileName = url.split("?")[0].split("/").slice(-1)[0]

    var fileName = originalFileName.replace("%2F", "/")

    var showFileName = fileName.replace("pdf/", "")


    const divId = "adobe-dc-view";

    const pdfId = "{{@$data->serial}}"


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
    $(document).ready(function () {


        if ("geolocation" in navigator) {
            navigator.geolocation.getCurrentPosition(function (position) {
                // if ($('body').hasClass('my-body-class')) {
                //     previewFile();
                // }

            }, function (error) {
                if (error.code === error.PERMISSION_DENIED) {
                    // Location permission is denied
                    // alert('Allow Location in Permission then reload.')

                }
            });
        } else {
            // Geolocation API is not supported
            console.log("Geolocation is not supported in this browser.");
        }

        // if (navigator.geolocation) {
        //     navigator.geolocation.getCurrentPosition(function (position) {
        //         let latitude=position.coords.latitude;
        //         let longitude=position.coords.longitude;
        //         const queryString = window.location.search;
        //         const urlParams = new URLSearchParams(queryString);
        //         if (urlParams.has('id')) {
        //             var idValue = urlParams.get('id');
        //         }
        //
        //
        //         var url = `${baseURL}/admin/pdfs/share_approve/log`;
        //         var data = {
        //             latitude: latitude,
        //             longitude: longitude,
        //             pdf:idValue
        //         };
        //
        //         fetch(url, {
        //             method: "POST",
        //             headers: {
        //                 "Content-Type": "application/json",
        //                 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
        //             },
        //             body: JSON.stringify(data)
        //         })
        //             .then(response => {
        //
        //             })
        //             .then(data => {
        //
        //             })
        //             .catch(error => {
        //                 console.error(error);
        //             });
        //     });
        //     var check = $('#latitude').val();
        //     if (check != '') {
        //         // $('.login-button').css("display", "block");
        //
        //     } else {
        //         // alert('ok');
        //         // $('.login-button').css("display", "none");
        //
        //     }
        //
        // } else {
        //     alert("Geolocation is not supported by your browser.");
        // }




    });

    const csrfToken = "{{csrf_token()}}"

    function previewFile() {
        var adobeDCView = new AdobeDC.View({clientId: clientId, divId: divId});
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

    // function showRevisionBox(id) {
    //     var token = csrfToken
    //     Swal.fire({
    //         title: 'Are you sure you want to Revise it ?',
    //         text: "Enter your remarks here",
    //         input: 'textarea',
    //         inputAttributes: {
    //             autocapitalize: 'off'
    //         },
    //         showCancelButton: true,
    //         confirmButtonText: 'Submit',
    //         showLoaderOnConfirm: true,
    //         preConfirm: (text) => {
                // $.ajax({
                //     type: 'POST',
                //     url: `${baseURL}/pdf/${id}/change-status`,
                //     data: {'_token': token, 'status': 'revision', 'revision': text},
                //     success: function (result) {
                //         if (result.status == 'success') {
                //             location.reload();
                //         } else {
                //             Swal.fire({
                //                 icon: 'error',
                //                 title: 'Something went wrong'
                //             })
                //         }
                //     }
                // });
        //     },
        //     allowOutsideClick: () => !Swal.isLoading()
        // }).then((result) => {
        //     if (result.isConfirmed) {
        //
        //     }
        // })
    // }

    // function showApproveBox(id) {
    //     var token = csrfToken
        // Swal.fire({
        //     title: 'Are you sure you want to approve it ?',
        //     text: "You won't be able to revert this!",
            // icon: 'warning',
            // showCancelButton: true,
            // confirmButtonColor: 'green',
            // cancelButtonColor: '#d33',
            // confirmButtonText: 'Approve '
        // }).then((result) => {
            // if (result.isConfirmed) {
                // $.ajax({
                //     type: 'POST',
                //     url: `${baseURL}/pdf/${id}/change-status`,
                //     data: {'_token': token, 'status': 'approve'},
                //     success: function (result) {
                //         if (result.status == 'success') {
                //             location.reload();
                //         } else {
                //             Swal.fire({
                //                 icon: 'error',
                //                 title: 'Something went wrong'
                //             })
                //         }
                //     }
                // });
            // }
    //     })
    // }
    // function getBaseURL(){
    //     const currentURL = window.location.href;
    //     const adminIndex = currentURL.indexOf('/test-pdf');
    //     return adminIndex !== -1 ? currentURL.slice(0, adminIndex) : currentURL;
    // }


    // $('#revision').click(function () {
    //     showRevisionBox(pdfId);
    // })
    // $('#approve').click(function () {
    //     showApproveBox(pdfId);
    // })


</script>
</body>
</html>
