

<meta http-equiv='cache-control' content='no-cache'>

<meta http-equiv='expires' content='0'>

<meta http-equiv='pragma' content='no-cache'>
<div id="adobe-dc-view"></div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
<script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-app.js"></script>

<!-- TODO: Add SDKs for Firebase products that you want to use -->
<script src="https://www.gstatic.com/firebasejs/7.13.1/firebase-storage.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.4/jquery.min.js"></script>

<script type="text/javascript" src="{{ asset('firebasejs/config_tes.js') }}"></script>
{{--<script src="https://unpkg.com/cors/dist/umd/cors.js"></script>--}}
<?php $user = Auth::user(); ?>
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
<script type="text/javascript">


    {{--var url = "{{$data->file}}";--}}
    var url = "https://firebasestorage.googleapis.com/v0/b/adobe-72d5d.appspot.com/o/Purple%20disp%20Box.pdf?alt=media&token=5a58365f-b381-4df8-873d-da841305ecc9";
    var url = "https://firebasestorage.googleapis.com/v0/b/adobe-72d5d.appspot.com/o/art_work-compressed_2.pdf?alt=media&token=64e9c935-83b4-4bbb-8fe7-e4c143080397";
    var url = "https://firebasestorage.googleapis.com/v0/b/print247-8124b.appspot.com/o/pdf%2F1684514268346?alt=media&amp;token=b6c18f93-1ee5-42ea-a453-3fe9cbec79f8";
    // var url = "https://firebasestorage.googleapis.com/v0/b/print247-8124b.appspot.com/o/pdf%2F1684518872577?alt=media&amp;token=757d64f1-6dcc-4682-92c6-af16014732e2";
    // var url = "https://info.biztekapps.com/public/file/test_blank.pdf";

    var fileName = url.split("?");
    console.log((fileName))
    var fileName = fileName[0].split("/").slice(-1)[0];
    console.log(fileName,url)
/*
    alert(fileName)
*/
    var clientId = "0f861bd04c5547fa86e72bc12eb09986";
    var divId = "adobe-dc-view";

    const previewConfig = {
        embedMode: "FULL_WINDOW",
        showDownloadPDF: false,
        showZoomControl: true,
        showAnnotationTools: true,
        showPrintPDF: false,
        showSaveButton: true,
        enableFocusPolling: true,
        enableLinearization: false,
        showEnabledSaveButton: true
    }


    const saveOptions = {
        autoSaveFrequency: 2,
        enableFocusPolling: false,
        showSaveButton: true,
        showfilePollFrequency: 10,
        keepPolling: true
    }




    document.addEventListener("adobe_dc_view_sdk.ready", function () {
        var adobeDCView = new AdobeDC.View({clientId: clientId, divId: "adobe-dc-view"});
        // Consume previewConfig here. . .
        adobeDCView.previewFile({
            content: {location: {url: url}},
            metaData: {fileName: fileName}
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
var count=0;
        adobeDCView.registerCallback(
            AdobeDC.View.Enum.CallbackType.SAVE_API,
            function (metaData, content, options) {
                Swal.fire({
                    title: 'Are you sure you want to approve it ?',
                    // text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: false,
                    confirmButtonColor: 'green',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Approve '
                }).then((result) => {
                    if (result.isConfirmed) {
                        console.log('1');
                        showLoadingSpinner()

                        var uint8Array = new Uint8Array(content);
// console.log(uint8Array);
                        let blob = new Blob([uint8Array], {type: 'application/pdf'});
                        // var formData = new FormData();
                        // var pdfFilename = fileName
                        // formData.append('pdfFile', blob, pdfFilename);
                        // Append additional form data if needed
                        // formData.append('metadata', JSON.stringify(metaData));
                        // formData.append('url', url);
                        console.log(fileName,blob)

                        // console.log('ass33333');
                        //
                        // const d = Date.now();

                        var storage = firebase.storage().ref(fileName);
                        var upload = storage.put(blob);
                        // upload.on(
                        //     "state_changed",
                        //
                        //     function complete() {
                        //
                        //
                        //         var storage = firebase.storage().ref(fileName);
                        //         console.log("1");
                        //
                        //         storage
                        //             .getDownloadURL()
                        //             .then(function(url) {
                        //                 console.log(url);
                        //                 hideLoadingSpinner()
                        //                 return false;
                        //             });
                        //     });



                        upload.on('state_changed',
                            (snapshot) => {
                                // Observe state change events such as progress, pause, and resume
                                // Get task progress, including the number of bytes uploaded and the total number of bytes to be uploaded
                                const progress = (snapshot.bytesTransferred / snapshot.totalBytes) * 100;

                                var speed=parseInt(progress);
                                 $('.loadingcheck').text('Upload is ' + speed + '% Done');
                                // showLoadingSpinner(progress);

                                console.log('Upload is ' + progress + '% done');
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
                                // Handle unsuccessful uploads
                            },
                            () => {


                                hideLoadingSpinner()
                                // Handle successful uploads on complete
                                // For instance, get the download URL: https://firebasestorage.googleapis.com/...
                                // getDownloadURL(uploadTask.snapshot.ref).then((downloadURL) => {
                                //     console.log('File available at', downloadURL);
                                // });
                            }
                        );



                        console.log(upload);


                    }
                });
                return new Promise((resolve, reject) => {
                    resolve({
                        code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                        data: {metaData: {fileName: fileName}}
                    });
                });
            },
            saveOptions
        );
    });


    // Function to show loading spinner using SweetAlert2
    async  function showLoadingSpinner(number) {
        var number='<p class="loadingcheck">asad</p>';

       console.log(number);
      await Swal.fire({
          title: number,
          text: "Upload is running Please Wait",
            allowOutsideClick: false,
            showCancelButton: false,
            showConfirmButton: false,
            willOpen: () => {
                Swal.showLoading();
            }
        });

    }

    function Update(number) {


       Swal.fire({
            title: number,
            allowOutsideClick: false,
            showCancelButton: false,
            showConfirmButton: false,
            willOpen: () => {
                Swal.showLoading();
            }
        });

    }


    // Function to hide loading spinner
    function hideLoadingSpinner() {
        Swal.close();
    }

</script>
