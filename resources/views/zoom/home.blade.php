<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Zoom Home</title>
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css">
<style>
    .jss2 {
        width: 350px;
        border: 1px solid #ccc;
        height: 700px;
        display: flex;
        background: #fff;
        flex-direction: column;
        margin-top: 20px;
    }
    /* CSS */
    .table {
        border-collapse: collapse;
    }

    .table td span.phone {
        position: relative;
        cursor: pointer;
        color: blue;
    }



    .table td span.phone::after {
        content: attr(data-tooltip); /* Display the tooltip text */
        position: absolute;
        top: -28px; /* Adjust the tooltip position */
        left: 50%;
        transform: translateX(-50%);
        padding: 4px 8px;
        background-color: #000;
        color: #fff;
        font-size: 14px;
        white-space: nowrap;
        opacity: 0; /* Hide the tooltip by default */
        visibility: hidden;
        transition: opacity 0.2s, visibility 0.2s;
    }

    .table td span.phone:hover::after {
        opacity: 1; /* Show the tooltip on hover */
        visibility: visible;
    }

</style>

</head>
<body>

<div class="container">
    <div class="col-md-8">
        <h2>Customers Table</h2>
        <table class="table table-bordered">
            <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Phone</th>
            </tr>
            </thead>
            <tbody>
            <tr class="clickable-row" data-toggle="modal" data-target="#phoneModal" data-phone="555-1234">
                <td>John Doe</td>
                <td>johndoe@example.com</td>
                <td><span class="phone" data-tooltip="Click to Make a call">4244789733</span>
                    &nbsp;
                    <button class="btn btn-sm btn-danger hangup hide ">End Call</button>

                </td>
            </tr>
            <tr class="clickable-row" data-toggle="modal" data-target="#phoneModal" data-phone="555-5678">
                <td>Jane Smith</td>
                <td>janesmith@example.com</td>
                <td><span class="phone" data-tooltip="Click to Make a call">4244789733</span>
                    &nbsp;
                    <button class="btn btn-sm btn-danger hangup hide">End Call</button>
                </td>

            </tr>
            <!-- Add more customer rows here -->
            </tbody>
        </table>
    </div>
    <div class="col-md-4">
        {{--        <iframe width="350px" height="600px" src="https://applications.zoom.us/integration/phone/embeddablephone/home"--}}
        {{--                id="zoom-embeddable-phone-iframe"--}}
        {{--                allow="clipboard-read; clipboard-write https://applications.zoom.us"></iframe>--}}
        <iframe class="jss2"  width="350px" height="650px" src="https://applications.zoom.us/integration/phone/embeddablephone/home" id="zoom-embeddable-phone-iframe" allow="clipboard-read; clipboard-write https://applications.zoom.us"></iframe>

    </div>
</div>


</body>
</html>


<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

{{--<script src="https://vaapplicationscontent.zoom.us/phoneSdk/static/smart-embed/js/sdk.js"></script>--}}

{{--<script src="https://vaapplicationscontent.zoom.us/phoneSdk/static/smart-embed/js/sdk.js"></script>--}}
<script>
    var callerId;
    var accessToken = @json(config('sensitive.zoom.embed_access_token'));
    $('.phone').click(function () {
        let number = $(this).text().replace(/\D/g, "");
        call(number, $(this))
    })

    $('.hangup').click(function () {

        endCall()
        $('this').addClass('hide');
    })


    function call(number, element) {

        document.querySelector('iframe#zoom-embeddable-phone-iframe').contentWindow.postMessage({
            type: 'zp-make-call',
            data: {
                number: number,
                autoOpenApp: false,
                callerId: 16615190915,
            }
        }, 'https://applications.zoom.us');
        element.closest('tr').find('button.hangup').removeClass('hide');


    }

    // function endCall(number) {

    //     const hangupButton = document.querySelector('.hangup');
    //
    //     hangupButton.addEventListener('click', function() {
    //         // Get the Zoom iframe element
    //         const zoomIframe = document.querySelector('iframe#zoom-embeddable-phone-iframe');
    // console.log('hangup clicked')
    //         // Send the hangup message to the Zoom iframe
    //         zoomIframe.contentWindow.postMessage({
    //             type: 'zp-hangup-call'
    //         }, 'https://applications.zoom.us',);
    //     });
    //
    // }

    function endCall() {






        console.log(callerId + 'accessed');
        getAjax('/admin/zoom/end/' + '+16615190915', function (e) {
            console.log(e)
        })


    }
</script>
<script>
    // $(document).on('clicl','#zoom-embeddable-phone-root',function (){
    //     $(this).css({
    //         'transform': 'translate3d(-770px, -100px, 0px)'
    //     });
    // })
    $(document).ready(function () {

        // $('#zoom-embeddable-phone-root').css({
        //     'transform': 'translate3d(-770px, -100px, 0px)'
        // });

        document.querySelector('iframe#zoom-embeddable-phone-iframe').contentWindow.postMessage({
            type: 'zp-init-config',

            data: {

                enableSavingLog: true,
                enableAutoLog: true,
                enableContactSearching: true,
                enableContactMatching: true,
                // notePageConfiguration: <configurationJSON>,
                // Optional. Build your note page with the fields listed in "Add notes" section
            }
        }, 'https://erp.print247.us');

        window.addEventListener('message', (e) => {
            const data = e.data;
            if (data) {
                switch (data.type) {
                    case 'zp-call-ringing-event': // listen to all the event types that you need
                        callerId = data.data.callId;
                        console.log(data.data);
                        break;
                    case 'zp-call-ended-event':
                        console.log(data.data)
                        break;
                    case 'zp-call-connected-event':
                        console.log(data.data)
                        break;
                    case 'zp-call-log-completed-event':
                        console.log(data.data)
                        break;
                    case 'zp-call-recording-completed-event':
                        console.log(data.data)
                        break;
                    case 'zp-call-voicemail-received-event':
                        console.log(data.data)
                        break;
                    case 'zp-sms-log-event':
                        console.log(data.data)
                        break;
                }
            }
        });
    })


</script>
<script>
    postAjax = function (url, data, success, errorResponse) {
        var dataPeramiter = '';
        token = $('#token').val();
        for (var key in data) {
            if (data.hasOwnProperty(key)) {
                newkey = key + '=' + data[key] + '&';
                dataPeramiter += newkey;
            }
        }
        dataPeramiter += '_token=' + token + '&_method=POST';
        $.ajax({
            type: "post",
            url: url,
            data: dataPeramiter,
            cache: false,
            success: function (data) {
                if (success) {
                    success(data);
                }
                return data;
            },
            error: function (xhr, status, error) {
                errorResponse(xhr);
                return errorResponse;
            }
        });
    };
    getAjax = function (url, data, success) {
        var dataPeramiter = '';
        for (var key in data) {
            if (data.hasOwnProperty(key)) {
                newkey = key + '=' + data[key] + '&';
                dataPeramiter += newkey;
            }
        }
        dataPeramiter += '_method=GET';
        $.ajax({
            type: "get",
            url: url,
            data: dataPeramiter,
            cache: false,
            success: function (data) {
                if (success) {
                    success(data);
                }
                return data;
            }
        });
    };
</script>
