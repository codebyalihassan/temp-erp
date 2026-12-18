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
    // Store the UI options in a constant
    console.log()
    var url = "{{$data->file}}";

    console.log(url)
    var fileName = url.split("/").slice(-1)[0];
    var clientId = "9332731e30b04603bd003ec39e1c5db6";

    const previewConfig = {
        embedMode: "FULL_WINDOW",
        showDownloadPDF: false,
        showZoomControl: true,
        showAnnotationTools: true,
        showPrintPDF: false,
        showSaveButton: true,
        enableFocusPolling: true
    }


    const saveOptions = {
        autoSaveFrequency: 0,
        enableFocusPolling: true,
        showSaveButton: true
    }


    document.addEventListener("adobe_dc_view_sdk.ready", function () {
        var adobeDCView = new AdobeDC.View({clientId: "9332731e30b04603bd003ec39e1c5db6", divId: "adobe-dc-view"});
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
                    title: 'Are you sure?',
                    text: "You won't be able to revert this!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: 'Yes, save it!'
                }).then((result) => {
                    if (result.isConfirmed) {


                        var uint8Array = new Uint8Array(content);

                        var blob = new Blob([uint8Array], {type: 'application/pdf'});
                        var formData = new FormData();
                        var pdfFilename = fileName
                        formData.append('pdfFile', blob, pdfFilename);
                        // Append additional form data if needed
                        formData.append('metadata', JSON.stringify(metaData));
                        formData.append('url', url);
                        console.log(fileName)
                        // var xhr = new XMLHttpRequest();
                        // xhr.open('POST', '', true);
                        // xhr.onreadystatechange = function () {
                        //     if (xhr.readyState === 4) {
                        //         if (xhr.status === 200) {
                        //         } else {
                        //         }
                        //     }
                        // };
                        // xhr.send(formData);


                        return new Promise((resolve, reject) => {
                            resolve({
                                code: AdobeDC.View.Enum.ApiResponseCode.SUCCESS,
                                data: {metaData: {fileName: fileName}}
                            });
                        });
                    }
                })
            },
        saveOptions);
    });

</script>
