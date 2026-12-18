const onScreen = $('input[name="onscreen"]');
const startRecordingButton = $('#startRecording');
const stopRecordingButton = $('#stopRecording');
const sendVoice = $('#sendVoice');
const audioPlayer = $('#audioPlayer')[0];
const messageFormDiv = $('#messageFormDiv');
const recorderDiv = $('#recorderDiv');
const deleteVoice = $('#deleteVoice');
const voiceLoader = $('#voiceLoader')
const whatsappLog = $('#whatsapp_log');
const messagesLog = $('#messages_log');
const messageInput = $('.message-input');
const templates = $('.templates');
const allCalls = $('#all_calls');
const callLogs = $('#calls_log');
const showTemplates = $('input[name="show_template"]');
const customerNumber = $('input[name="customer_number"]');
const contactImg = $('#contact_img');
const contactName = $('#contact_name');
const buttonCall = $('#button-call');
const myNumber = $('input[name="my_number"]');
const sendMessage = $('#send_message');
const voiceClickButton = $('input[name="voice_click_button"]');
const typeMessage = $('#type_message');
const contentClass = $('.content');
const chatCalls = $('.chat_calls');
const messagesClass = $('.messages');
const attach = $('#attach');
const allCallsDetails = $('#all_calls_details');
const contactDetails = $('#contact-details');
const otherNumbers = $('#other_numbers');
const allCallsButton = $('#all-calls-button');
const reload = $('#reload');
const callChat = $('.call-chat');
const contacts = $('#contacts');
const whatsappContacts = $('#whatsapp_contacts');
const addContactModal = $('#addContactModal');
const addContact = $('#addContact');
const sendTemplate = $('.send-template');
const userId = $('input[name="user_id"]');
const contactClass = $('.contact');
const submitClass = $('.submit');
const messages = $('#messages');
const allAudioTags = document.querySelectorAll(".audio-player");

$(document).ready(function () {


    const url = new URL(window.location.href);
    let number = url.searchParams.get("number");
    if (number) {
        activeContact(number);
    }

    reload.click(function () {
        location.reload();
    })

    let mediaRecorder;
    let recordedChunks = [];


    voiceLoader.hide()

    startRecordingButton.on('click', async () => {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({audio: true});
            messageFormDiv.hide();
            recorderDiv.show();
            stopRecordingButton.prop('disabled', false);
            recordedChunks = [];

            mediaRecorder = new MediaRecorder(stream);

            mediaRecorder.ondataavailable = (event) => {
                if (event.data.size > 0) {
                    recordedChunks.push(event.data);
                }
            };
            mediaRecorder.onstop = async () => {

                const dateFolder = dateFolderName()

                const audioBlob = new Blob(recordedChunks, {type: 'audio/webm'});
                const storageRef = firebase.storage().ref(`twilio/whatsapp/voice/webm/${dateFolder}`);

                const fileName = new Date().toISOString() + '.webm';

                const fileRef = storageRef.child(fileName);
                await fileRef.put(audioBlob);

                audioPlayer.src = await fileRef.getDownloadURL();
                let clickButton = voiceClickButton.val()
                if (clickButton === 'send') {
                    sendVoice.click();
                } else {
                    voiceLoader.hide()
                }
            };

            mediaRecorder.start();
        } catch (error) {
            toastr.error("Microphone not enable");
            console.error('This device has no access to microphone:', error);
        }
    });
    stopRecordingButton.on('click', () => {
        voiceLoader.show()
        mediaRecorder.stop();
    });
    sendVoice.on('click', () => {
        voiceLoader.show()

        let file_src = audioPlayer.attr('src');
        if (!file_src) {
            voiceClickButton.val('send')
            mediaRecorder.stop();
        } else {
            let data = {
                'type': 'voice',
                'file_ext': 'ogg',
                'file': file_src,
                'to': customerNumber.val(),
                'from': userId.val(),
                '_token': csrfToken
            };
            let time1 = formatTime();
            $.ajax({
                type: 'POST',
                url: '/admin/send-whatsapp',
                data: data,
                success: function (response) {
                    if (!response.status) {
                        voiceLoader.hide()
                        recorderDiv.hide();
                        messageFormDiv.show();
                        toastr.error('Error in generating OGG');
                        return
                    }
                    console.log(response)
                    voiceLoader.hide()
                    recorderDiv.hide();
                    messageFormDiv.show();
                    whatsappLog.append(appendMessage('outbound-api', null, time1, 'audio', file_src));
                    scrollDiv()
                },
                error: function (xhr) {
                    console.log(xhr.responseText);
                }
            });

        }
    });
    deleteVoice.on('click', () => {
        audioPlayer.src = '';
        recorderDiv.hide();
        messageFormDiv.show();
    });

    recorderDiv.hide();
    typeMessage.on('keyup', function () {
        let screen = onScreen.val();
        if (screen === 'whatsapp') {
            let val = $(this).val();
            if (val !== '') {
                sendMessage.show();
                startRecordingButton.hide();
            } else {
                sendMessage.hide();
                startRecordingButton.show();
            }
        }
    });
    Pusher.logToConsole = true;
    const pusher = new Pusher('c5c02d57e64395e53e03', {
        cluster: 'ap2'
    });
    const twilio = pusher.subscribe('twilio-' + userId.val());
    twilio.bind('receive-sms', function (data) {
        let user_id = myNumber.val()
        user_id = user_id.replace("+", "");
        let to = data.message.To;
        to = to.replace("+", "");
        if (user_id !== to) {
            return;
        }
        let whatsapp = data.message.is_whatsapp && data.message.is_whatsapp === 1;
        let key = data.message.From;
        let number = key.replace("+", "");
        let time = formatTime();
        let body = data.message.Body;
        let type = data.message.type;
        let file = data.message.MediaUrl0;
        let media_type = data.message.MediaContentType0;
        let appendLogDiv = 'messages_log';
        let findContact = "contact" + number;
        let prependContactDiv = 'contacts'
        let contact_id = data.message.contact_id;

        if (whatsapp) {
            templates.hide()
            messageInput.show()
            type = data.message.type;
            file = data.message.file;
            findContact = "whatsapp_contact" + number;
            appendLogDiv = 'whatsapp_log';
            prependContactDiv = 'whatsapp_contacts'
        }

        let contact = document.getElementById(findContact)
        if (contact) {
            let open_contact = buttonCall.attr('data-id')
            if (open_contact === number) {
                // $.getJSON(`/admin/sms/update-count/${contact_id}`);
                $(`#${appendLogDiv}`).append(appendMessage('inbound', body, time, type, file, media_type));

            } else {
                let li = $(`#${findContact}`)
                let count = li.attr('data-count')
                count = parseInt(count) + 1;
                let countDiv = li.find('.wrap .count')
                let right_left = li.find('.wrap .contact_img_div').length ? "-51px" : "0";
                if (countDiv.length === 0) {
                    li.find('.wrap').append('<div class="count" style="width: 25px;position: absolute;top: 6px;right:' + right_left + '"> <span style="width: auto;height: auto;padding: 2px 4px;background-color: hsl(145.44deg 63.2% 49.02%)">' + count + '</span></div>')
                } else {
                    countDiv.find('span').html(count)
                }
                li.attr('data-count', count)
                li.prependTo(`#${prependContactDiv} #contact_ul`)
            }
        } else {
            // const queryParams = new URLSearchParams({
            //     contact_id: findContact,
            //     id: contact_id,
            //     name: number,
            //     number: number,
            //     last_direction: 'inbound',
            //     last_message: body,
            //     count: 1
            // });
            // fetch(`https://erp.print247.us/admin/sms1?${queryParams}`)
            // .then(response => response.json())
            // .then(data => $(`#${prependContactDiv} #contact_ul`).prepend(data.html))
            // .catch(error => console.error('Error:', error));
            let html = '<li class="contact" id="' + findContact + '" data-name="' + number + '" data-number="' + number + '">' +
                '           <div class="wrap">' +
                '               <span class="contact-status online"></span>' +
                '               <img src="https://erp.print247.us/images/user.png" alt=""/>' +
                '               <div class="meta">' +
                '                   <p class="name">' + key + '</p>' +
                '                   <p class="preview"></p>' +
                '               </div>' +
                '               <div style="width: 25px;position: absolute;top: 0;right: 0;">' +
                '                   <img class="add_contact" style="width: 100%;" src="https://erp.print247.us/images/add-contact.png" alt=""> ' +
                '               </div>' +
                '           </div>' +
                '       </li>';
            //

            $(`#${prependContactDiv} #contact_ul`).prepend(html)

        }

        scrollDiv()
    });

    callLogs.hide();
    contentClass.hide();
    $(document).on('click', '.contact', function () {
        // $("body").css("display","none");
        // // $("#")
        // document.getElementById('loadingOverlay').style.display = 'block';
        activeContact($(this).attr('data-number'))
        // hideLoaderTwilioCall()
    })

    callChat.click(function () {
        callChat.removeClass('bactive')
        $(this).addClass('bactive')
        let id = $(this).attr('data-id')
        messageInput.show()
        chatCalls.hide();
        let previous_screen = onScreen.val()
        if (id === 'whatsapp_log') {
            if (previous_screen !== 'whatsapp') {
                let contact_id = `whatsapp_contact${customerNumber.val()}`;
                let contactFind = document.getElementById(contact_id)
                onScreen.val('whatsapp')
                if (contactFind) {
                    contactFind.click();
                    scrollContent(contact_id);
                }
            }
            contacts.hide()
            whatsappContacts.show()
            onScreen.val('whatsapp');
            messagesClass.css('background-image', 'url("https://erp.print247.us/whatsapp_background.png")');
            submitClass.css('background-color', 'green');
            buttonCall.hide();
            attach.show();
            whatsappLog.show()
            showTemplate()
        } else {
            whatsappContacts.hide()
            contacts.show()
            messagesClass.css('background-image', '');
            submitClass.css('background-color', '');
            // attach.hide()
            buttonCall.show();
            if (id === 'calls_log') {
                onScreen.val('calls');
                messageInput.hide()
                callLogs.show()
            } else {
                onScreen.val('chat');
                messagesLog.show()
            }
            if (previous_screen === 'whatsapp') {
                let contact_id = `contact${customerNumber.val()}`
                let contact = document.getElementById(contact_id)
                if (contact) {
                    contact.click();
                    scrollContent(contact_id);
                }
            }
        }
    })

    $('.messageForm').submit(function (e) {
        e.preventDefault();
        let screen = onScreen.val();
        let time = formatTime();
        let input = $(this).find('input[name="body"]');
        let html = appendMessage('outbound-api', input.val(), time)
        let formData = $(this).serializeArray();
        formData.push({name: 'to', value: customerNumber.val()});
        formData = $.param(formData);
        let url = '/admin';
        if (screen === 'whatsapp') {
            whatsappLog.append(html);
            url += '/send-whatsapp?from=' + userId.val();
        } else {
            messagesLog.append(html);
            url += '/send-message?from=' + userId.val()
        }
        $.ajax({
            type: 'POST',
            url: url,
            data: formData,
            success: function () {
                scrollDiv();
            },
            error: function (xhr) {
                console.log(xhr.responseText);
            }
        });
        input.val('');
    })

    $('#customSearch').on('keyup change', function () {
        $('.custom_li').remove()
        let screen = onScreen.val();
        let contactUl;
        if (screen === 'whatsapp') {
            contactUl = 'whatsapp_contacts'
        } else {
            contactUl = 'contacts'
        }
        let searchText = $(this).val().toLowerCase();
        let items = $(`#${contactUl} #contact_ul li .meta .name`);
        let visibleItemCount = 0;

        items.each(function () {
            let itemText = $(this).text().toLowerCase();
            let li = $(this).parent().parent().parent().data('number').toString()
            let isVisible = itemText.includes(searchText);
            let isVisible1 = li.includes(searchText);
            let final = false;
            if (isVisible || isVisible1) {
                final = true;
            }
            $(this).parent().parent().parent().toggle(final);

            if ($(this).parent().parent().parent().is(':visible')) {
                visibleItemCount++;
            }
        });
        if (visibleItemCount === 0) {
            if (checkIntegerType(searchText)) {
                let html = '<li style="width: 84%;" class="contact custom_li" id="contact' + searchText + '" data-id="" data-name="' + searchText + '"  data-number="' + searchText + '" data-first_number="number_style">' +
                    '           <div class="wrap">' +
                    '               <img src="https://erp.print247.us/images/user.png" alt=""/>' +
                    '               <div class="meta">' +
                    '                   <p class="name">' + searchText + '</p>' +
                    '                   <p class="preview"></p>' +
                    '               </div>' +
                    '               <div style="width: 25px;position: absolute;top: 0;right: -51px;">' +
                    '                   <img class="add_contact" style="width: 100%;" src="https://erp.print247.us/images/add-contact.png" alt="">' +
                    '               </div>' +
                    '           </div>' +
                    '       </li>';
                $(`#${contactUl} #contact_ul`).prepend(html)
            }
        }

    });

    $(document).on('click', '.add_contact', function () {
        let li = $(this).parent().parent().parent()
        let number = li.attr('data-number')
        if (!li.hasClass('custom_li')) {
            let name = li.attr('data-name')
            if (name === number) {
                name = '';
            }
            let id = li.attr('data-id')
            $('input[name="name"]').val(name)
            $('input[name="id"]').val(id)
        } else {
        }
        $('#mobile_number').val(number)
        addContactModal.modal('show')
    })
    $('#add_number_input').click(function () {
        let html = '<div style="padding:10px 3% 10px 0; display: flex; justify-content: space-between;align-items: center;" class="col-lg-12">' +
            '           <input maxlength="10" oninput="formatPhoneNumber(this)" style="width: 91%;" type="text" name="number[]" class="form-control" placeholder="(123) 456-7890">' +
            '           <button type="button" class="remove_number_input" style="width: 4%; height: 20px; background-color: red; color: white; border-radius: 10px; border: none; padding: 3px;"> - </button>' +
            '       </div>';
        otherNumbers.append(html);
    })

    $(document).on('click', '.remove_number_input', function () {
        $(this).parent().remove()
    })

    addContact.submit(function (e) {
        e.preventDefault();
        let formData = $(this).serialize()
        $.ajax({
            type: 'POST',
            url: '/admin/add-twilio-contact?user_id=' + userId.val(),
            data: formData,
            success: function (response) {
                if (!response.status) {
                    toastr.error(response.message)
                    return false;
                }
                let number = response.contact.number;
                let name = response.contact.name;
                let li = $('#contact' + number)
                let li_name = li.find('.wrap .meta .name')
                li_name.html(name)
                li.attr('data-name', name)
                li.attr('data-number', number)
                addContactModal.modal('hide')
                closeModal()
                location.reload();
            },
            error: function (xhr) {
                console.log(xhr.responseText);
            }
        });
    })
    allCalls.hide()
    allCallsDetails.hide()
    $(document).on('click', '#all-calls-button', function () {
        chatCalls.hide()
        allCalls.show()
        contactDetails.hide()
        allCallsDetails.show()

    })
    $(document).on('click', '#go-back', function () {
        manageScreens()
    })
    whatsappContacts.hide()
    attach.click(function () {
        $('#myModal').modal('show');
    })
    $('#media').change(function () {
        let fileCount = this.files.length;
        let url;
        if (fileCount) {
            url = URL.createObjectURL(event.target.files[0]);
        }
        $('#upload-demo-i img').attr('src', url)
        $('#modal-loader').show()
        sendImage()
    })
    $('#modal-loader').hide()

    $('#imageForm').submit(function (e) {
        whatsappLog.append(appendMessage('outbound-api', $('#body').val(), formatTime(), 'media', $('#file').val()));
        scrollDiv()
        e.preventDefault();
        let data = $(this).serializeArray();
        data.push({name: 'from', value: userId.val()});
        data.push({name: 'to', value: customerNumber.val()});
        data = $.param(data);
        let screen = onScreen.val();
        let url = '/admin/send-message';
        if (screen === 'whatsapp') {
            url = '/admin/send-whatsapp'
        }
        $.ajax({
            type: 'POST',
            url: url,
            data: data,
            success: function () {
                $('#myModal').modal('hide');
            },
            error: function (xhr) {
                console.log(xhr.responseText);
            }
        });
    })
    sendTemplate.click(function () {
        if ($(this).hasClass('sent')) {
            if (confirm(`You have already sent this message.\nDo you want to send it again`) !== true) {
                return;
            }
        }
        sendTemplate.removeClass('sent')
        $(this).addClass('sent')
        let template_text = $(this).text();
        let data = {
            'body': template_text,
            'to': customerNumber.val(),
            'from': userId.val(),
            '_token': csrfToken
        };
        $.ajax({
            type: 'POST',
            url: '/admin/send-whatsapp',
            data: data,
            success: function () {
                var html = appendMessage('outbound-api', template_text, formatTime(), 'text')
                whatsappLog.append(html);
                scrollDiv()
            },
            error: function (xhr) {

                console.log(xhr.responseText);
            }
        });

    })
})
const handlePlay = (audio) => {
    allAudioTags.forEach(function (audioTag) {
        if (audioTag !== audio) {
            audioTag.pause()
        }
    })
}
function scrollContent(contact_id) {
    const element = document.getElementById(contact_id);
    if (element) {
        element.scrollIntoView();
    }
}

function dateFolderName() {
    const date = new Date();
    const year = date.getFullYear();
    const monthNames = [
        "January", "February", "March", "April", "May", "June",
        "July", "August", "September", "October", "November", "December"
    ];
    const currentMonth = date.getMonth(); // Returns a number from 0 to 11
    const month = monthNames[currentMonth];
    const day = date.getDate();
    return `${year}/${month}/${day}`;
}


function reset_content() {
    contentClass.hide();
    typeMessage.val('')

}

function showSendButton() {
    let screen = onScreen.val();
    if (screen === 'whatsapp') {
        sendMessage.hide();
        startRecordingButton.show();
    } else {
        startRecordingButton.hide();
        sendMessage.show();
    }
}

function manageScreens() {
    chatCalls.hide()
    contentClass.show()

    messagesClass.css('background-image', '');
    submitClass.css('background-color', '');
    attach.hide();


    buttonCall.show();
    messageInput.show()
    allCalls.hide()

    let screen = onScreen.val();
    if (screen === 'chat') {
        attach.show();
        messagesLog.show()
    } else if (screen === 'calls') {
        messageInput.hide()

        callLogs.show()
    } else if (screen === 'whatsapp') {
        allCallsButton.hide()
        messagesClass.css('background-image', 'url("https://erp.print247.us/whatsapp_background.png")');
        submitClass.css('background-color', 'green');
        buttonCall.hide();
        attach.show();

        whatsappLog.show()

    }

    // allCalls.show()
    allCallsDetails.hide()
    contactDetails.show()

}

function closeModal() {
    otherNumbers.empty()
}

function formatTime(date = null) {
    if (!date) {
        date = new Date();
    } else {
        date = new Date(date);
    }

    let hours = date.getHours();
    let minutes = date.getMinutes();
    let period = hours >= 12 ? 'pm' : 'am';
    hours = hours % 12;
    hours = hours ? hours : 12;
    minutes = minutes < 10 ? '0' + minutes : minutes;

    return hours + ':' + minutes + ' ' + period;
}

function changeTimeFormat(unixTimestamp) {
    const date = new Date(unixTimestamp * 1000);
    return date.toLocaleTimeString([], {hour: '2-digit', minute: '2-digit'});
}

function checkIntegerType(value) {
    return !isNaN(parseInt(value));
}

function formatPhoneNumber(number) {
    number = number.toString().includes("+") ? number.replace("+", "") : number;
    number = number.toString()
    if (number.length < 10) {
        return number;
    } else {
        if (number.length > 10) {
            number = number.substr(-10);
        }
        return "(" + number.substring(0, 3) + ") " + number.substring(3, 6) + "-" + number.substring(6);
    }
}

function scrollDiv() {
    messages.scrollTop(messages[0].scrollHeight);
    const callsLog = document.getElementById("calls_log");
    callsLog.scrollHeight;
}

function getTwilioClient(number, user_id) {
    // alert(number);
    messagesLog.empty();
    whatsappLog.empty();
    callLogs.empty();
    let msg_html = '<li style="text-align: center"><span>No Messages Here</span></li>';
    let call_html = '<li style="text-align: center"><span>No Calls Here</span></li>';
    let whatsapp_msg_html = '<li style="text-align: center"><span>No Whatsapp Message Here</span></li>';
    let url = '/admin/get-twilio-client/' + number + '?screen=chat&caller_id=' + user_id;
    let screen = onScreen.val();
    if (screen === 'whatsapp') {
        url = '/admin/get-twilio-client/' + number + '?screen=whatsapp&caller_id=' + user_id;
    }
    $.ajax({
        url: url,
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            console.log(response)
            console.log(response.messages.length)
            if (response.status && response.status === 'error') {
                toastr.error("Select Sale Executive first");
                return;
            }
            if (response.messages) {
                msg_html = messagesHTML(response.messages,user_id,number)
                // console.log(msg_html)
                // msg_html = '';
                // if (response.messages.length >= 100) {
                //     msg_html = `<li style="text-align: center"><button onclick="loadMore(this)" class="btn btn-primary load-more" id="messages-load-more" data-type="chat" data-user_id="${user_id}" data-number="${number}" data-count="${response.messages.length}">Load More</button></li>`;
                // }
                // let sortedMessages = sortMessagesAccordingToDates(response.messages)
                // for (let key in sortedMessages) {
                //     if (sortedMessages.hasOwnProperty(key)) {
                //         msg_html += '<li style="text-align: center"><span>' + key + '</span></li>';
                //         for (let key1 in sortedMessages[key]) {
                //             if (sortedMessages[key].hasOwnProperty(key1)) {
                //                 let msg = sortedMessages[key][key1]
                //                 msg_html += appendMessage(msg.direction, msg.body, formatTime(msg.dateSent * 1000), msg.type, msg.media, msg.media_type);
                //             }
                //         }
                //     }
                // }
            }

            if (response.calls) {
                let sortedCalls = sortMessagesAccordingToDates(response.calls,'call')
                call_html = '';
                for (let key in sortedCalls) {
                    if (sortedCalls.hasOwnProperty(key)) {
                        call_html += '<li style="text-align: center"><span>' + key + '</span></li>';
                        for (let key1 in sortedCalls[key]) {
                            let cls = sortedCalls[key][key1]
                            let call_type = 'Outgoing Call';
                            let li_class = 'replies'
                            let width = 'left';
                            let description = '';
                            let color = 'black';
                            if (cls.direction === 'inbound') {
                                call_type = 'Incoming Call';
                                li_class = 'sent'
                                width = 'right';
                                color = 'white';
                            }
                            if (cls.status === 'missed') {
                                color = 'red';
                            } else if (cls.status === 'rejected') {
                                color = 'orange';
                            }
                            if (cls.description) {
                                description = 'data-toggle="tooltip" data-placement="top" title="' + cls.description + '"';
                            }
                            call_html += '<li class="' + li_class + '"><img src="https://emilcarlsson.se/assets/mikeross.png" alt=""/><p ' + description + ' style="position:relative;color:' + color + '">' + call_type + '<span style="position: absolute;' + width + ': -68px;bottom: 9px;width: 65px; color: #32465a !important">' + formatTime(cls.time * 1000) + '</span></p></li>'
                        }
                    }
                }
            }
            // if (response.calls) {
            //     const calls = Object.entries(response.calls)
            //     if (calls.length) {
            //         call_html = '';
            //         calls.forEach(function (days) {
            //             call_html += '<li style="text-align: center"><span>' + days[0] + '</span></li>';
            //             days[1].forEach(function (cls) {
            //                 let call_type = 'Outgoing Call';
            //                 let li_class = 'replies'
            //                 let width = 'left';
            //                 let description = '';
            //                 let color = 'black';
            //                 if (cls.direction === 'inbound') {
            //                     call_type = 'Incoming Call';
            //                     li_class = 'sent'
            //                     width = 'right';
            //                     color = 'white';
            //                 }
            //                 if (cls.status === 'missed') {
            //                     color = 'red';
            //                 } else if (cls.status === 'rejected') {
            //                     color = 'orange';
            //                 }
            //                 if (cls.description) {
            //                     description = 'data-toggle="tooltip" data-placement="top" title="' + cls.description + '"';
            //                 }
            //                 // console.log(cls.time)
            //                 call_html += '<li class="' + li_class + '"><img src="https://emilcarlsson.se/assets/mikeross.png" alt=""/><p ' + description + ' style="position:relative;color:' + color + '">' + call_type + '<span style="position: absolute;' + width + ': -68px;bottom: 9px;width: 65px; color: #32465a !important">' + formatTime(cls.time * 1000) + '</span></p></li>'
            //             })
            //         });
            //     }
            // }
            if (response.whatsapp) {
                if (response.is_whatsapp === 1) {
                    const messagesList = Object.entries(response.whatsapp)
                    if (messagesList.length) {
                        whatsapp_msg_html = '';
                        messagesList.forEach(function (days) {
                            whatsapp_msg_html += '<li style="text-align: center"><span>' + days[0] + '</span></li>';
                            days[1].forEach(function (msg) {
                                whatsapp_msg_html += appendMessage(msg.direction, msg.body, formatTime(msg.dateSent * 1000), msg.type, msg.file);
                            })
                        });
                    }
                } else {
                    whatsapp_msg_html = '<li style="text-align: center"><span>Whatsapp is not enabled for this number</span></li>';
                }

            }
            console.log(msg_html)

            messagesLog.append(msg_html);
            whatsappLog.append(whatsapp_msg_html);
            callLogs.append(call_html);
            manageScreens()

            showTemplates.val(response.show_template ?? 0)
            showTemplate()
            if (response.whatsapp && response.is_whatsapp === 0) {
                messageInput.hide()
                templates.hide()
            }
            scrollDiv()

        },
        error: function () {
            messagesLog.append(msg_html);
            callLogs.append(call_html);
            allCalls.hide()
        }
    });
}

function showTemplate() {
    if (parseInt(showTemplates.val())) {
        console.log('condition true')
        messageInput.hide()
        templates.show()
    } else {
        console.log('condition false')
        templates.hide()
    }
}

function appendMessage(direction, body, time, type = null, file = null, media_type = null) {
    let li_class = 'replies';
    let width = 'left';
    // let drop_down = '-77px';
    if (direction === 'inbound') {
        li_class = 'sent'
        width = 'right';
    }
    let missed = '';
    let missed_style = '';
    if (direction === 'call') {
        missed = 'style="display:flex;justify-content: center;align-items: center;"';
        missed_style = 'background:transparent;color:red;';
    }
    let html = '<li ' + missed + ' class="' + li_class + '">';
    if (direction !== 'call') {
        html += '<img src="https://emilcarlsson.se/assets/mikeross.png" alt=""/>';
    }
    if (!type || type === 'text') {

        html += '<p style="position:relative; ' + missed_style + ' ">' + body;

    } else {

        // drop_down = '-70px';
        if (type === 'audio') {

            // drop_down = '-63px';
            html += '<p style="position:relative;">' +
                '       <audio src="' + file + '" style="width: 270px;height: 60px;border-radius: initial;margin: auto;"></audio>';
        } else {
            if (body) {
                html += '<p style="position:relative;padding-bottom:20px;display: flex;flex-direction: column;gap:20px;">' +
                    '       <img src="' + file + '" style="width: 150px;height: 200px;border-radius: initial;padding: -47px;margin: auto;" alt=""/>' +
                    '       <span style="">' + body + '</span>';
            } else {
                if (!media_type || media_type?.indexOf("image") !== -1) {
                    html += '<p style="position:relative;">' +
                        '       <img src="' + file + '" style="width: 150px;height: 200px;border-radius: initial;padding: -47px;margin: auto;" alt=""/>';
                } else {
                    let mType = media_type ? capitalizeAllWords(media_type.slice(media_type.lastIndexOf("/") + 1)) : '';
                    console.log(mType,media_type)
                    html += '<p style="position:relative; width: 100%; height: 60px;">File:' + mType + '<a target="_blank" href="' + file + '" class="btn btn-primary btn-sm" style="padding: 5px !important; float: right">Download</a>';
                }
            }
        }
    }

    html += '<span style="position: absolute;' + width + ': -68px;bottom: 9px;width: 65px; color: #32465a">' + time + '</span>' +
        // '<span class="dropdown pull-right">' +
        // '   <span class="dropdown-toggle" data-toggle="dropdown" style="position: absolute; right: '+drop_down+';width: 65px; cursor: pointer;">' +
        // '       <i class="fa fa-ellipsis-v"></i>' +
        // '   </span>' +
        // '   <span class="dropdown-menu msg-action">' +
        // '       <span data-action="reply" class="msg-action-type">Reply</span>' +
        // '       <span data-action="forward" class="msg-action-type">Forward</span>' +
        // '   </span>' +
        // '</span>' +
        '</p></li>';
    return html;
}

function loadMore(button) {
    const li = button.parentElement;
    const nextLi = li.nextElementSibling
    const lastDate = nextLi.querySelector("span").textContent
    const count = button.getAttribute('data-count');
    const type = button.getAttribute('data-type');
    const number = button.getAttribute('data-number');
    const user_id = button.getAttribute('data-user_id')
    const data = {
        'count': count,
        'type': type,
        'user_id': user_id,
        "number": number
    };
    $.ajax({
        url: `/admin/twilio-calls/number`,
        type: 'GET',
        data: data,
        success: function (response) {

            // const msg_html = messagesHTML(response,user_id,number)
            // messagesLog.empty();
            // messagesLog.append(msg_html);
            let msg_html = '';
            let sortedMessages = sortMessagesAccordingToDates(response)
            const messagesList = Object.entries(sortedMessages).reverse()
            let lastDateOfAppendedMessages = "";
            let newLength = response.length;
            if (newLength) {
                // const reversedArray = messagesList.reverse();
                // console.log("reversedArray",reversedArray)
                messagesList.forEach(function (days) {
                    lastDateOfAppendedMessages = days[0]
                    const messages_A = days[1].reverse()
                    msg_html += `<li style="text-align: center"><span>${lastDateOfAppendedMessages}</span></li>`;
                    messages_A.forEach(function (msg) {
                        msg_html += appendMessage(msg.direction, msg.body, formatTime(msg.dateSent * 1000), msg.type, msg.media);
                    })
                });
            }
            if(lastDate === lastDateOfAppendedMessages){
                nextLi.remove()
            }
            button.parentElement.insertAdjacentHTML('afterend', msg_html);
            if (newLength >= 100) {
                button.setAttribute('data-count', parseInt(count) + newLength);
            } else {
                button.remove();
            }
        },
        error: function (xhr) {
            console.log(xhr.responseText);
        }
    })
}

async function sendImage() {
    let screen = onScreen.val();
    let typeFolder = 'mms';
    if (screen === 'whatsapp') {
        typeFolder = 'whatsapp/media';
    }

    console.log(screen, 'here it is')
    let file = document.getElementById("media").files[0];
    let name = file.name.replace(/\.[^/.]+$/, "");
    let file_name = name + '-' + Date.now();
    let ext = file.name.split('.').pop()
    console.log('Extention = ', ext)
    let dateFolder = dateFolderName()
    $('#file_ext').val(ext);
    let filePath = `twilio/${typeFolder}/${ext}/${dateFolder}/${file_name}`;
    console.log(filePath);
    let storage = firebase.storage().ref(filePath);
    let upload = storage.put(file);
    // upload.on(
    //     "state_changed",
    //     function complete() {
    //         let storage = firebase.storage().ref(filePath);
    //         storage.getDownloadURL().then(function (url) {
    //                 $('#file').val(url);
    //                 $('#uploadButton').attr('disabled', false);
    //                 $('#modal-loader').hide()
    //
    //             })
    //     })

    upload.then(() => {
            // The file has been successfully uploaded, now get the download URL
        storage.getDownloadURL().then((url) => {
                $('#file').val(url);
                $('#uploadButton').attr('disabled', false);
                $('#modal-loader').hide();
            }).catch((error) => {
                console.error("Error getting download URL:", error);
                // Handle the error as needed
            });
        });
}

function activeContact(number) {
    let contact = $('#contact' + number);
    contactClass.removeClass('contact-active')
    contact.addClass('contact-active')
    contact.find('.wrap .count').remove()
    let name = contact.attr('data-name');
    let img = contact.find('.wrap img').attr('src')

    customerNumber.val(number)
    contactImg.attr('src', img)
    contactName.text(name + ' (' + number + ')')
    buttonCall.attr('data-id', number)

    getTwilioClient(number, userId.val())
    showSendButton()
}

function sortMessagesAccordingToDates(messages,type = 'chat') {
    let key;
    let newArr = [];
    // console.log('before-reverse',messages);
    // // messages = [...messages].reverse();
    // console.log('after-reverse',messages);
    messages.forEach(function (element) {
        if(type === 'chat'){
            key = sortedDateOfMessage(element.dateSent)
        }else{
            key = sortedDateOfMessage(element.time)
        }
        if (!newArr[key]) {
            newArr[key] = [];
        }
        newArr[key].push(element);
    });
    return newArr;
}

function sortedDateOfMessage(time) {
    const currentDate = new Date().getTime();
    const diff = Math.floor((currentDate - time) / (1000 * 60 * 60 * 24));
    if (diff === 0) {
        return "Today";
    } else if (diff === 1) {
        return "Yesterday";
    } else if (diff >= 2 && diff <= 6) {
        const daysOfWeek = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
        return daysOfWeek[new Date(time).getDay()];
    } else {
        const options = {day: 'numeric', month: 'long', year: 'numeric'};
        return new Date(time * 1000).toLocaleDateString('en-US', options);
    }
}

function capitalizeAllWords(string) {
    return string
        .split(' ')
        .map(word => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
}
function showLoaderTwilioCall() {
    console.log("ererer")
    document.body.style.opacity = '0.5';
    document.getElementById('loadingOverlay').style.display = 'block';
}

function hideLoaderTwilioCall() {
    document.getElementById('loadingOverlay').style.display = 'none';
    document.body.style.opacity = '1';
}

function messagesHTML(messages,user_id,number)
{
    console.log(messages)
    let msg_html = '';
    if (messages.length >= 100) {
        msg_html = `<li style="text-align: center"><button onclick="loadMore(this)" class="btn btn-primary load-more" id="messages-load-more" data-type="chat" data-user_id="${user_id}" data-number="${number}" data-count="${messages.length}">Load More</button></li>`;
    }
    let sortedMessages = sortMessagesAccordingToDates(messages)
    for (let key in sortedMessages) {
        if (sortedMessages.hasOwnProperty(key)) {
            msg_html += '<li style="text-align: center"><span>' + key + '</span></li>';
            for (let key1 in sortedMessages[key]) {
                if (sortedMessages[key].hasOwnProperty(key1)) {
                    let msg = sortedMessages[key][key1]
                    msg_html += appendMessage(msg.direction, msg.body, formatTime(msg.dateSent * 1000), msg.type, msg.media, msg.media_type);
                }
            }
        }
    }
    return msg_html
}
