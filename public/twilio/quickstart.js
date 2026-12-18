$(function () {
    const callControlsDiv = $("#call-controls");
    const csrf_token = $('meta[name="csrf-token"]').attr('content');
    const buttonCall = $("#button-call");
    let device;
    let data;
    let token;
    let to;
    let from;
    let startTime;
    let timerInterval;
    let digits = '';
    let callSid;

    startupClient();

    // setInterval(startupClient, 5 * 60 * 1000);


    buttonCall.on("click", function (e) {
        to = $(this).attr('data-id')
        outGoingCallingUI()
        e.preventDefault();
        makeOutgoingCall(to);
    });


    async function startupClient() {
        var user_id = $('input[name="user_id"]').val()
        console.log("Requesting Access Token...");
        try {
            data = await getDeviceToken(user_id);
            console.log("Got a token.");
            token = data.token;
            initializeDevice();
        } catch (err) {
            console.log("An error occurred. See your browser console for more information.");
        }
    }

    async function getDeviceToken(user_id){
        const postData = {
            user_id: user_id,
            _token: csrf_token
        };
        const url = "/admin/token";
        const requestOptions = {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(postData)
        };
        const response = await fetch(url, requestOptions);
        if (!response.ok) {
            throw new Error(`HTTP error! Status: ${response.status}`);
        }
        return await response.json();
    }

    function initializeDevice() {
        console.log("Initializing device");
        device = new Twilio.Device(token, {
            logLevel: 1,
            codecPreferences: ["opus", "pcmu"],
            tokenRefreshMs: 10000,
            sounds: {
                incoming: 'https://erp.print247.us/twilio/sound/incoming.mp3',
            }
        });

        addDeviceListeners(device);

        device.register();
    }

    function addDeviceListeners(device) {
        console.log(device);
        device.on("registered", function () {
            console.log("Twilio.Device Ready to make and receive calls!");
            callControlsDiv.removeClass("hide");
        });

        device.on("error", function (error) {
            console.log("Twilio.Device Error: " + error.message);
        });

        device.on("incoming", handleIncomingCall);

        device.on('tokenWillExpire', async () => {
            var user_id = $('input[name="user_id"]').val();
            const data = await getDeviceToken(user_id);
            token = data.token;
            device.updateToken(token)
        });



    }

    async function makeOutgoingCall(to) {
        const params = {
            To: to,
        };
        console.log(to)

        if (device) {
            console.log(`Attempting to call ${params.To} ...`);

            const call = await device.connect({params});

            call.on("accept", updateUIAcceptedOutgoingCall);
            call.on("disconnect", updateUIDisconnectedOutgoingCall);
            call.on("cancel", updateUIDisconnectedOutgoingCall);

            call.on("reconnecting", function (error) {
                console.log('call reconnecting')
                document.getElementById('reconnectingOutgoing').style.display = 'block';
            });
            call.on("reconnected", function () {
                console.log('call reconnected')
                document.getElementById('reconnectingOutgoing').style.display = 'none';
            });

            $("#button-mute").on("click", function () {
                $("#button-mute").empty();
                if (call.isMuted()) {
                    console.log("Unmuting ...");
                    call.mute(false);
                    $("#button-mute").append('<svg focusable="false" width="24" height="24" viewBox="0 0 24 24" class="Hdh4hc cIGbvc NMm5M"><path d="M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3z"></path><path d="M17 11c0 2.76-2.24 5-5 5s-5-2.24-5-5H5c0 3.53 2.61 6.43 6 6.92V21h2v-3.08c3.39-.49 6-3.39 6-6.92h-2z"></path></svg>');
                } else {
                    console.log("Muting ...");
                    call.mute(true);
                    $("#button-mute").append('<svg xmlns="http://www.w3.org/2000/svg" width="24px" height="24px" viewBox="0 0 24 24" fill="#000000" class="Hdh4hc cIGbvc"><path d="M0 0h24v24H0zm0 0h24v24H0z" fill="none"></path><path d="M19 11h-1.7c0 .74-.16 1.43-.43 2.05l1.23 1.23c.56-.98.9-2.09.9-3.28zm-4.02.17c0-.06.02-.11.02-.17V5c0-1.66-1.34-3-3-3S9 3.34 9 5v.18l5.98 5.99zM4.27 3L3 4.27l6.01 6.01V11c0 1.66 1.33 3 2.99 3 .22 0 .44-.03.65-.08l1.66 1.66c-.71.33-1.5.52-2.31.52-2.76 0-5.3-2.1-5.3-5.1H5c0 3.41 2.72 6.23 6 6.72V21h2v-3.28c.91-.13 1.77-.45 2.54-.9L19.73 21 21 19.73 4.27 3z"></path></svg>');
                }
            });


            $("#button-hangup-outgoing").on("click", function () {
                console.log("Hanging up ...");
                call.disconnect();
            });
            $(".digit-btn").on("click", function () {
                const digit = $(this).val();
                digits += digit;
                console.log(digits);
                call.sendDigits(digit);
                console.log(`Inputting digit: ${digit}`);
            });
        } else {
            console.log("Unable to make call.");
        }
    }

    function updateUIAcceptedOutgoingCall(call) {
        callSid = call.parameters.CallSid;
        console.log("Call in progress ...");
        buttonCall.prop("disabled", true);
        startTimerForOutGoing()
        $("#button-hangup-outgoing").removeClass("hide");
        $("#button-mute").removeClass("hide");
        $(".dial-pad").removeClass("hide");
    }

    function updateUIDisconnectedOutgoingCall(call) {
        console.log(call)
        console.log("Call disconnected.");
        buttonCall.prop("disabled", false);
        $("#button-hangup-outgoing").addClass("hide");
        $("#button-mute").addClass("hide");
        $(".dial-pad").addClass("hide");
        $('#outgoing-call').css({'width': '0%'});
        $('#outgoing-call').empty();
        $('.messages').show();
        $('.message-input').show();
        $('#content').show();
        clearInterval(timerInterval);

    }

    function handleIncomingCall(call) {
        console.log(call);
        from = call.parameters.From;
        let user_id =  call.parameters.To.replace('client:Jack', '');
        callSid = call.parameters.CallSid;
        console.log(`Incoming call from ${from}`);
        var contact = checkContact(from)
        $("#call_incoming").removeClass('hide');
        $("#incoming-call").removeClass("hide");
        $(".dial-pad").removeClass("hide");
        $("#incoming-number").text(contact.name);
        $("#imcoming_img").attr('src', contact.img);

        // var portal_number = $('input[name="to_number"]').val();

        $("#button-accept-incoming").on("click", function () {
            const request_data = {
                from: from,
                user_id: user_id,
                status: 'accepted',
                _token: csrf_token
            };
            updateCallStatus(request_data);
            acceptIncomingCall(call);
        });

        $("#button-reject-incoming").on("click", function () {
            const request_data = {
                from: from,
                user_id: user_id,
                status: 'rejected',
                _token: csrf_token
            };
            updateCallStatus(request_data);
            rejectIncomingCall(call);
        });

        $("#button-hangup-incoming").on("click", function () {
            const request_data = {
                from: from,
                user_id: user_id,
                status: 'hangup',
                _token: csrf_token
            };
            updateCallStatus(request_data);
            hangupIncomingCall(call);
        });

        $(".digit-btn").on("click", function () {
            const digit = $(this).val();
            digits += digit;
            console.log(digits);
            call.sendDigits(digit);
            console.log(`Inputting digit: ${digit}`);
        });

        $("#button-forward").on("click", function () {
            fetch('/admin/sms1?call='+call.parameters.CallSid)
                .then(response => {
                    // Check if the request was successful (status code 200-299)
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    // Parse the response JSON, assuming it's JSON
                    return response.json();
                })
                .then(data => {
                    console.log(data);
                    // Update the UI with the received data
                    // document.getElementById('result').innerHTML = 'Data received: ' + JSON.stringify(data);
                })
                .catch(error => {
                    // Handle errors here
                    console.error('Error:', error);
                });
        });

        call.on("cancel", handleDisconnectedIncomingCall);
        call.on("disconnect", handleDisconnectedIncomingCall);
        call.on("reject", handleDisconnectedIncomingCall);

        call.on("reconnecting", function (error) {
            console.log('call reconnecting')
            document.getElementById('reconnectingIncoming').style.display = 'block';
        });
        call.on("failed", function (error) {
            console.log('call failed')
            // document.getElementById('reconnectingIncoming').style.display = 'block';
        });
        call.on("reconnected", function () {
            console.log('call reconnected')
            document.getElementById('reconnectingIncoming').style.display = 'none';
        });
    }

    function acceptIncomingCall(call) {
        if(callSid == call.parameters.CallSid){
            call.accept();
            console.log("Accepted incoming call.");
            $("#call_incoming").removeClass('hide');
            $("#incoming-call").removeClass("hide");
            $(".dial-pad").removeClass("hide");
            $("#button-accept-incoming").addClass("hide");
            $("#button-reject-incoming").addClass("hide");
            $("#button-hangup-incoming").removeClass("hide");
            startTimerForInComing()
        }
    }

    function rejectIncomingCall(call) {
        if(callSid == call.parameters.CallSid){
            call.reject();
            console.log("Rejected incoming call");
            resetIncomingCallUI(from);
        }
    }

    function hangupIncomingCall(call) {
        if(callSid == call.parameters.CallSid){
            call.disconnect();
            console.log("Hanging up incoming call");
            resetIncomingCallUI(from);
        }
    }

    function handleDisconnectedIncomingCall() {
        console.log("Incoming call ended.");
        resetIncomingCallUI(from);
    }

    function resetIncomingCallUI(number) {
        $("#incoming-number").text("");
        $("#button-accept-incoming").removeClass("hide");
        $("#button-reject-incoming").removeClass("hide");
        $("#button-hangup-incoming").addClass("hide");
        $("#incoming-call").addClass("hide");
        $('#call_incoming').addClass('hide');

        $(".dial-pad").addClass("hide");
        // prependContactAfterCall(number, 'inbound')
        clearInterval(timerInterval);
    }

    function outGoingCallingUI() {
        $('.messages').hide()
        $('.message-input').hide()
        var html = '<div id="call-controls">' +
            '           <div style="width: 100%;text-align: center;">' +
            '               <p id="calling" style="padding: 120px 10px 10px 10px;color: white">Calling...</p>' +
            '               <p id="reconnectingOutgoing" style="padding: 10px 10px 10px 10px;color: white; display: none;">Reconnecting...</p>' +
            '           </div>' +
            '           <div class="dial-pad hide">' +
            '               <button class="digit-btn" value="1">1</button>' +
            '               <button class="digit-btn" value="2">2</button>' +
            '               <button class="digit-btn" value="3">3</button>' +
            '               <button class="digit-btn" value="4">4</button>' +
            '               <button class="digit-btn" value="5">5</button>' +
            '               <button class="digit-btn" value="6">6</button>' +
            '               <button class="digit-btn" value="7">7</button>' +
            '               <button class="digit-btn" value="8">8</button>' +
            '               <button class="digit-btn" value="0">0</button>' +
            '               <button class="digit-btn" value="9">9</button>' +
            '               <button class="digit-btn" value="*">*</button>' +
            '               <button class="digit-btn" value="#">#</button>' +
            '           </div>' +
            '           <div style="text-align: center">' +
            '               <button id="button-hangup-outgoing" class="hide" ' +
            '                   style="margin-top: 160px;padding: 10px 14px 10px 12px;background-color: red;border-radius: 19px;' +
            '                   border: none">' +
            '                   <i style="color:white;transform: rotate(135deg); font-size: 25px;"' +
            '                       class="fa fa-phone"></i>' +
            '               </button>' +
            '               <button id="button-mute" class="hide" ' +
            '                   style="margin-top: 160px;padding: 10px 14px 10px 12px;background-color: yellow;border-radius: 19px;' +
            '                   border: none">' +
            '                   <svg focusable="false" width="24" height="24" viewBox="0 0 24 24" class="Hdh4hc cIGbvc NMm5M">' +
            '                       <path d="M12 14c1.66 0 3-1.34 3-3V5c0-1.66-1.34-3-3-3S9 3.34 9 5v6c0 1.66 1.34 3 3 3z"></path>' +
            '                       <path d="M17 11c0 2.76-2.24 5-5 5s-5-2.24-5-5H5c0 3.53 2.61 6.43 6 6.92V21h2v-3.08c3.39-.49 6-3.39 6-6.92h-2z"></path>' +
            '                   </svg>' +
            '               </button>' +
            // '               <button id="button-forward" class="" ' +
            // '                   style="margin-top: 160px;padding: 10px 14px 10px 12px;background-color: green;border-radius: 19px;' +
            // '                   border: none">Dont Use This Button' +
            // '               </button>' +
            '           </div>' +
            '       </div>';
        $('#outgoing-call').css({'width': '100%'});
        $('#outgoing-call').append(html);
    }

    function prependContactAfterCall(num, direction) {
        console.log(num)
        var number = num.toString().includes("+") ? num.replace('+', '') : num;
        var contact = $('#contact' + number)
        if (contact) {
            var open_contact = $('#button-call').data('id')
            if (open_contact == number) {
                var call_type = 'Outgoing Call';
                var li_class = 'replies'
                var width = 'left';
                if (direction == 'inbound') {
                    call_type = 'Incoming Call';
                    li_class = 'sent'
                    width = 'right';
                }
                var formattedTime = quickFormatTime();
                var html = '<li class="' + li_class + '"><img src="http://emilcarlsson.se/assets/mikeross.png" alt=""/><p style="position:relative;">' + call_type + '<span style="position: absolute;' + width + ': -68px;bottom: 9px;width: 65px; color: #32465a">' + formattedTime + '</span></p></li>';
                $('#calls_log').append(html);
            }
            contact.prependTo('#contact_ul')
        } else {
            var html = '<li class="contact" id="contact' + number + '" data-name="' + number + '" data-number="' + number + '">' +
                '           <div class="wrap">' +
                '               <img src="http://emilcarlsson.se/assets/louislitt.png" alt=""/>' +
                '               <div class="meta">' +
                '                   <p class="name">' + num + '</p>' +
                '               </div>' +
                '           </div>' +
                '       </li>';
            $('#contact_ul').prepend(html)
        }
    }

    function checkContact(from) {
        var number = from.replace('+', '');
        var contact = $('#contact' + number)
        var name = from;
        var img = "https://erp.print247.us/images/user.png";
        console.log(contact)
        if (contact.length) {
            name = contact.find('.wrap .meta .name').text()
            img = contact.find('.wrap img').attr('src')
        }
        return {'name': name, 'img': img};
    }

    function startTimerForInComing(id) {
        startTime = new Date();
        timerInterval = setInterval(updateTimerForInComing, 1000);
    }

    function startTimerForOutGoing(id) {
        startTime = new Date();
        timerInterval = setInterval(updateTimerForOutGoing, 1000);
    }

    function updateTimerForInComing() {
        var currentTime = new Date();
        var elapsedTime = currentTime - startTime;

        var hours = Math.floor(elapsedTime / 3600000);
        var minutes = Math.floor((elapsedTime % 3600000) / 60000);
        var seconds = Math.floor((elapsedTime % 60000) / 1000);

        var formattedTime = hours.toString().padStart(2, '0') + ':' +
            minutes.toString().padStart(2, '0') + ':' +
            seconds.toString().padStart(2, '0');

        document.getElementById('timer').textContent = formattedTime;
    }

    function updateTimerForOutGoing() {
        var currentTime = new Date();
        var elapsedTime = currentTime - startTime;

        var hours = Math.floor(elapsedTime / 3600000);
        var minutes = Math.floor((elapsedTime % 3600000) / 60000);
        var seconds = Math.floor((elapsedTime % 60000) / 1000);

        var formattedTime = hours.toString().padStart(2, '0') + ':' +
            minutes.toString().padStart(2, '0') + ':' +
            seconds.toString().padStart(2, '0');

        document.getElementById('calling').textContent = formattedTime;
    }


    function quickFormatTime(date = null) {
        if (!date) {
            date = new Date();
        }
        var hours = date.getHours();
        var minutes = date.getMinutes();
        var meridiem = hours >= 12 ? 'pm' : 'am';
        hours = hours % 12;
        hours = hours ? hours : 12;
        hours = hours < 10 ? '0' + hours : hours;
        minutes = minutes < 10 ? '0' + minutes : minutes;

        return hours + ':' + minutes + ' ' + meridiem;
    }

    async function updateCallStatus(request_data){
        $.ajax({
            type: 'GET',
            url: '/admin/update-call-status/',
            data: request_data,
            success: function (data) {},
            error: function (xhr, status, error) {
                console.error("Error:", error);
            }
        });
    }


});
