<div id="adobe-dc-view"></div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://acrobatservices.adobe.com/view-sdk/viewer.js"></script>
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

    var url = "{{$data->file}}";
    console.log(url)

    const d = Date.now();
    console.log(d);

    var fileName = url.split("/").slice(-1)[0];
    var clientId = "b764dc470d7b4ba9ad99cb87a40f2f20";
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
        autoSaveFrequency: 0,
        enableFocusPolling: false,
        showSaveButton: true,
        showfilePollFrequency: 10,
        keepPolling: true
    }


    document.addEventListener("adobe_dc_view_sdk.ready", function () {
        var adobeDCView = new AdobeDC.View({clientId: "b764dc470d7b4ba9ad99cb87a40f2f20", divId: "adobe-dc-view"});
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

                        showLoadingSpinner()

                        var uint8Array = new Uint8Array(content);

                        var blob = new Blob([uint8Array], {type: 'application/pdf'});
                        var formData = new FormData();
                        var pdfFilename = fileName
                        console.log(pdfFilename);
                        formData.append('pdfFile', blob, pdfFilename);
                        // Append additional form data if needed
                        // formData.append('metadata', JSON.stringify(metaData));
                        // formData.append('url', url);
                        console.log(fileName)
                        // var xhr = new XMLHttpRequest();
                        // xhr.open('POST', '', true);
                        // xhr.send(formData);
                        // xhr.onreadystatechange = function () {
                        //     hideLoadingSpinner()
                        //     conole.log(xhr.readyState);
                        //     if (xhr.readyState === 4) {

                        //         if (xhr.status === 200) {
                        //             return new Promise((resolve, reject) => {
                        //                 resolve({
                        //                     code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                        //                     data: {metaData: {fileName: fileName}}
                        //                 });
                        //             })

                        //         }
                        //     }

                        // }

                    }
                });
            },
            saveOptions
        );
    });


    // Function to show loading spinner using SweetAlert2
    function showLoadingSpinner() {
        Swal.fire({
            title: 'Loading...',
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
