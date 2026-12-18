@php
    $userid = auth()->user()->id;
    use Illuminate\Support\Facades\DB;
    $allUsers = DB::table('users')->pluck('name', 'id');

// Get the value from the URL (assuming it's part of the URL path)
$query_number = basename($_SERVER['REQUEST_URI']);  // This extracts the last part of the URL (e.g., '1' from '/admin/chat/1')
@endphp

<html>
<head>
    <meta charset="UTF-8">
    <title>Chat Example</title>
    <style>
        /*.emoji-picker__wrapper{
            left: 30%;
        }
        .emoji-picker {
            transform: scale(0.7);
            transform-origin: top left;
        }*/
        body{
            overflow-x:  hidden;
        }
        .datefilter {
            box-sizing: border-box;
            display: inline-flex;  /* Use inline-flex for better layout control */
            flex: none;
            max-width: 100% !important;
            padding: 5px 12px 6px 12px;
            font-size: 12.5px;
            line-height: 21px;
            color: black;
            text-align: center;
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.4); /* Fixed text-shadow */
            background-color: #ececec;
            position: relative;  /* Ensures that z-index works */
            z-index: 10;  /* To bring the element to the front if it's being overlapped */
            border-radius: 10px;
        }
        .status {
            box-sizing: border-box;
            display: inline-flex;  /* Use inline-flex for better layout control */
            flex: none;
            max-width: 100% !important;
            padding: 5px 12px 6px 12px;
            font-size: 16px;
            line-height: 21px;
            color: black;
            text-align: center;
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.4); /* Fixed text-shadow */
            background-color: #ececec;
            position: relative;  /* Ensures that z-index works */
            z-index: 10;  /* To bring the element to the front if it's being overlapped */
            border-radius: 10px;
        }
        .chat{
            background-image: url("{{ asset('background.png') }}");

        }
        .chat-date-separator {
            text-align: center;
            margin: 10px 0;
            font-weight: bold;
            color: #999;
        }


        .chat-row {
            display: flex;
            margin-top: 20px;
        }
        .chat-message-container {
            display: flex;
            align-items: flex-start;
            position: relative;
            margin-top: 10px;
        }
        .chat-avatar {
            margin: -5px -6px 0 -8px;
            width: 38px;
        }
        .chat-bubble-wrapper {
            display: flex;
            align-items: center;
            position: relative;
        }
        .chat-bubble {
            display: inline-block;
            max-width: 240px;
            min-width: 160px;
            overflow: hidden;
            text-overflow: ellipsis;
            background: #efeeee;
            padding: 5px 32px 2px 32px;
            margin-top: 0;
            border-radius: 11px;
        }
        .chat-username {
            font-weight: 900;
            margin: 2px 0 9px -14px;
            color: darkblue;
            font-size: small;
            font-style: inherit;
        }
        .chat-time {
            position: absolute;
            right: 42px;
            bottom: -7px;
            font-size: 10px;
            padding-right: 10px;
        }
    </style>
    <input type="hidden" value="{{$query_number}}" id="query_number">
    <script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-app.js"></script>
    <script src="https://www.gstatic.com/firebasejs/8.10.1/firebase-firestore.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.6.3/jquery.min.js"></script>
    <script>

var timeappend='';



        // fetchChat();

        firebase.initializeApp({
            apiKey: "{{ config('sensitive.google.chat_firebase_api_key') }}",
            authDomain: "exhibitions-b3fe8.firebaseapp.com",
            databaseURL: "https://exhibitions-b3fe8-default-rtdb.firebaseio.com",
            projectId: "exhibitions-b3fe8",
            storageBucket: "exhibitions-b3fe8.appspot.com",
            messagingSenderId: "25248604433",
            appId: "1:25248604433:web:3d07ea67bd5a8e2b09ecb0",
            measurementId: "G-5QTWV0ZVJL"
        });

        const firestore = firebase.firestore();
        console.log("firestore", firestore);

        chat();

        function hitthis() {
            var query_number = $('#query_number').val();
            var as = query_number;
            $('#groupquerynumber').text(query_number);
            const send = '<?php echo $userid ?>';
            const userall = '<?php echo $allUsers ?>';
            console.log(userall, send);
            chat();
        }

        function getUserName(userId) {
            var userall = JSON.parse('<?php echo $allUsers ?>');
            if (userall.hasOwnProperty(userId)) {
                return userall[userId];
            } else {
                return `ID ${userId} not found`;
            }
        }

        function sendMessage(button) {
            button.disabled = true;
            setTimeout(() => {
                button.disabled = false;
            }, 2000);

            var query_number = $('#query_number').val();
            var parts = query_number.split('-');
            var query_id = parts[0];
            var detail_id = parts[1];
            console.log(query_id,detail_id);

            const send = '<?php echo $userid ?>';
            var as = query_number;
            const messageInput = document.getElementById('message-input');
            const message = messageInput.value;
            const asad2 = firestore.collection('groups').doc(query_number).collection('chats');

            if (messageInput.value.trim() !== '') {
                $('#message-input').val("");


                $.ajax({
                    url: '/admin/chat_store',
                    type: 'POST',
                    data: {
                        query_id: query_id,
                        detail_id: detail_id,
                        message: message,
                        text: "text",
                        _token: '{{ csrf_token() }}' // Required in Laravel
                    },
                    success: function(response) {
                        asad2.add({
                            message: message,
                            isDeleted: false,
                            isSeen: false,
                            recieverid: as,
                            senderId: send,
                            text: message,
                            timeSent: new Date(response).getTime(),
                            type: "text"
                        });
                    },
                    error: function(xhr) {
                        console.error('Error:', xhr.responseText);
                    }
                });
                console.log(timeappend,"time")


            }
        }

        $(document).ready(function() {
            $("form").submit(function(e) {
                e.preventDefault();
            });
        });

        var currentUserKey = '';
        let chunks = [];
        let recorder;
        var timeout;

        function record(control) {
            var query_number = $('#query_number').val();
            const send = '<?php echo $userid ?>';
            var as = query_number;
            let device = navigator.mediaDevices.getUserMedia({audio: true});
            var x = 1;

            device.then(stream => {
                $("#submit").attr("disabled", true);

                if (recorder === undefined) {
                    recorder = new MediaRecorder(stream);
                    recorder.ondataavailable = e => {
                        chunks.push(e.data);

                        if (recorder.state === 'inactive') {
                            let blob = new Blob(chunks, {type: 'audio/mp3'});
                            var reader = new FileReader();
                            console.log(reader);
                            reader.addEventListener("load", function() {
                                console.log('ass33333');
                                const d = Date.now();
                                var storage = firebase.storage().ref(`audio/asad${d}`);
                                var upload = storage.put(blob);
                                upload.on(
                                    "state_changed",
                                    function complete() {
                                        var storage = firebase.storage().ref(`audio/asad${d}`);
                                        storage.getDownloadURL().then(function(url) {
                                            $("#submit").attr("disabled", false);
                                            const asad3 = firestore.collection('groups').doc(query_number).collection('chats');

                                            if (url != '') {
                                                if (x == 1) {
                                                    asad3.add({
                                                        message: url,
                                                        isDeleted: false,
                                                        isSeen: false,
                                                        recieverid: as,
                                                        senderId: send,
                                                        text: url,
                                                        timeSent: Date.now(),
                                                        type: "voice"
                                                    });
                                                }
                                            }
                                            console.log(url);
                                        });
                                    }
                                );
                                console.log(upload);
                            }, false);
                            reader.readAsDataURL(blob);
                        }
                    }
                    recorder.start();
                    control.setAttribute('class', 'fas fa-stop fa-2x');
                }
            });

            if (recorder !== undefined) {
                if (control.getAttribute('class').indexOf('stop') !== -1) {
                    recorder.stop();
                    control.setAttribute('class', 'fas fa-microphone fa-2x');
                } else {
                    chunks = [];
                    recorder.start();
                    control.setAttribute('class', 'fas fa-stop fa-2x');
                }
            }
        }


        function chat() {
            $('.chat').empty();

            const queryNumber = $('#query_number').val();
            const currentUserId = '<?php echo $userid ?>';
            const chatRef = firestore.collection('groups').doc(queryNumber).collection('chats').orderBy("timeSent", "asc");
            const startTime2 = new Date();
            const startTime = startTime2.getTime();
            chatRef.onSnapshot(snapshot => {
                snapshot.docChanges().forEach(change => {
                    if (change.type !== 'added') return;

                    const chatData = change.doc.data();
                    const messageTime = chatData.timeSent;
                    // console.log(messageTime,startTime)

                    if (messageTime >= startTime) {
                        console.log(chatData)

                        // alert('ok');
                        var date = new Date(chatData.timeSent);
                        var year = date.getFullYear();
                        var month = date.getMonth() + 1;
                        var day = date.getDate();
                        var hours = date.getHours();
                        var minutes = date.getMinutes();
                        var seconds = date.getSeconds();
                        var date2 = month + '-' + day + '-' + year + ' ' + hours + ':' + minutes + ':' + seconds;
                        const isSender = chatData.senderId === currentUserId;
                        appendChatMessage(chatData, date2, isSender,1);
                    }
                });

                const chatBox = $('.chat');
                chatBox.scrollTop(chatBox[0].scrollHeight);

            });
        }
        function fetchChat() {
            var query_number = $('#query_number').val();
            if (!query_number) {
                alert("Please enter a query number.");
                return;
            }

            $.get('/admin/chat-history/' + query_number, function(data) {
                const send = '<?php echo $userid ?>';
                var data = JSON.parse(data);
                $.each(data, function(index, item) {
                    var date = new Date(item.created_at);
                    var year = date.getFullYear();
                    var month = date.getMonth() + 1;
                    var day = date.getDate();
                    var hours = date.getHours();
                    var minutes = date.getMinutes();
                    var seconds = date.getSeconds();
                    var date2 = month + '-' + day + '-' + year + ' ' + hours + ':' + minutes + ':' + seconds;
                    console.log(item)
                    if(item.senderId == send) {
                        // appendChatMessage(item, date2, true);
                        console.log(date2);
                    } else {
                        // appendChatMessage(item, date2, false);
                    }
                });
                // console.log(data);
            });
        }
    </script>
</head>
<body style="background: transparent;overflow-y: hidden">
<div class="form-group col-md-12" style="margin-top:-1% !important;border-radius: 50px;width: 100%;margin:-9px !important;background: white;padding: 19px;border:10px solid;border-style: double;border-radius: 26px">

    <div class="card">
        <div class="container" style="padding-right: 0px;padding-left: 0px;">
            <div style="display: flex;border-bottom:3px solid black; ">
                <div class="col-8 col-sm-8 col-md-8 col-lg-8 icon">
                    <h1 style="display:flex;margin-top:-3px;background-image: linear-gradient(to left,  green,blue ,orange, red);-webkit-background-clip: text;-moz-background-clip: text;background-clip: text;color: transparent;font-size: 18px;font-weight: bold;margin-left:16px">
                        <img class="view_image" src="https://erp.print247.us/storage/users/default.png" class="avatar" style="margin-left: 0px;margin-right: 10px;width: 61px;">
                        <span style=" margin-top: 21px; font-size: 25px; " >{{$ref}}</span>
                    </h1>
                </div>
                <div class="col-4 col-sm-4 col-md-4 col-lg-4 icon">
                    <span class="dropdown" style="position: absolute;right: 11px;font-size: 27px;margin-top: -2px;">
                        <span class="dropdown-toggle" data-toggle="dropdown">
                            <i class="fas fa-paperclip ml-4"></i>
                        </span>
                        <div class="dropdown-menu" style="margin-left: -130px;margin-top: -3px;">

                        </div>
                    </span>
                </div>
            </div>


            <div style="height: 67vh;overflow-y: scroll;padding: 10px;padding-right:0px" class="chat">
                <div id="chat-loader" style="display: none; text-align: center; padding: 10px;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                </div>
            </div>
            <form id="chat-form">
                <div style="display: flex;height: 60px;width: 100%">
<textarea
    required
    placeholder="Type your Message"
    id="message-input"
    style="width: 85%; height: 40px; margin-top: 20px; border-radius: 10px; margin-right: 5px; resize: none; text-align: left;">
</textarea>
                    <button id="emoji-btn" type="button" style=" margin-left: -10%; margin-top: 16px; background: transparent; border: 1px solid grey; border-radius: 50%; /*padding: 10px;*/ line-height: 0; font-size: 20px; cursor: pointer; border: transparent; ">😀</button>
                    <button type="button" class="btn btn-success" style="width: 10%;border-radius: 10px;height: 40px;margin-top: 20px;margin-right: 1px;border-color: transparent;background: transparent;margin-left: 0px;padding-left: 0px;" id="submit" onclick="sendMessage(this)"><span aria-hidden="true" data-icon="send" class=""><svg viewBox="0 0 24 24" height="24" width="24" preserveAspectRatio="xMidYMid meet" class="" version="1.1" x="0px" y="0px" enable-background="new 0 0 24 24"><title>send</title><path fill="currentColor" d="M1.101,21.757L23.8,12.028L1.101,2.3l0.011,7.912l13.623,1.816L1.112,13.845 L1.101,21.757z"></path></svg></span></button>
                </div>
            </form>
        </div>
    </div>
</div>
</body>
</html>
<script>
    var query_number2 = $('#query_number').val();
    $('#groupquerynumber').text(query_number2);
    let lastChatDate = ''; // global variable to track date

    function appendChatMessage(chatMessage, date, isSender,appendtype=0 ) {
        const messageDateLabel = formatDateLabel(date);

        // Add date separator if it's a new date


        // rest of your function...
        const queryNumber = $('#query_number').val();
        const senderId = '<?php echo $userid ?>';
        const username = getUserName(chatMessage.senderId);

        const styles = {
            alignment: isSender ? 'flex-end' : 'flex-start',
            paddingRight: isSender ? '10px' : '43px',
            clipPath: isSender
                ? 'polygon(0% 0%, 100% 0%, 94% 11%, 93% 100%, 75% 100%, 0 99%, 0 36%)'
                : 'polygon(0% 0%, 100% 0%, 100% 75%, 100% 100%, 75% 100%, 7% 99%, 6% 14%)',
            paddingLeft: isSender ? 'padding-left: 15px' : ''
        };
        if(chatMessage.type=='status'){
            styles['alignment']='center';
        }

        let mediaContent = '';
        const src = chatMessage.text;
        switch (chatMessage.type) {
            case 'voice':
                mediaContent = `<audio controls><source src="${src}" type="audio/ogg"><source src="${src}" type="audio/mpeg"></audio>`;
                break;
            case 'text':
                mediaContent = src;
                break;
            case 'status':
                mediaContent = src;
                break;
            case 'image':
                mediaContent = `<img src="${src}" style="width: 200px">`;
                break;
            case 'video':
                mediaContent = `<video width="320" height="240" controls><source src="${src}" type="video/mp4"><source src="${src}" type="video/ogg"></video>`;
                break;
        }

        chatadd(senderId, queryNumber, username, styles.alignment, styles.paddingRight, styles.clipPath, styles.paddingLeft, mediaContent, isSender, formatTime(date),appendtype);
    }
    let loadingOldMessages = false;

    $('.chat-container').on('scroll', function () {
        if ($(this).scrollTop() === 0 && !loadingOldMessages) {
            loadingOldMessages = true;

            // call your function to load older messages
            loadOlderMessages().then(() => {
                loadingOldMessages = false;
            });
        }
    });
    async function loadOlderMessages() {
        const lastMessageId = $('.chat-message-container:first').data('message-id'); // set message-id in your markup
        try {
            const response = await $.get('/admin/load_older_messages', {
                last_message_id: lastMessageId
            });

            // Suppose response is an array of messages (oldest first)
            for (const message of response.messages.reverse()) {
                appendChatMessage(message, message.date, message.senderId == '<?php echo $userid ?>');
            }
        } catch (err) {
            console.error('Error loading older messages:', err);
        }
    }
    function formatDateLabel(dateStr) {
        const date = new Date(dateStr);
        const today = new Date();
        const yesterday = new Date();
        yesterday.setDate(today.getDate() - 1);

        const d1 = date.toDateString();
        const d2 = today.toDateString();
        const d3 = yesterday.toDateString();

        if (d1 === d2) return "Today";
        if (d1 === d3) return "Yesterday";

        // Format as "May 12, 2025" or similar
        return date.toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' });
    }
    function insertDateSeparator(dateLabel) {
        const html = `<div class="chat-date-separator" style="text-align:center; margin: 10px 0; color: #999; font-weight: bold;">
        <div class="datefilter">${dateLabel}</div>
    </div>`;
        $('.chat').prepend(html);
    }

    function chatadd(send, queryNumber, username, alignment, paddingRight, clipPath, paddingLeft, mediaContent, isSender, time,appendtype,) {
        const avatar = isSender
            ? ''
            : `<img class="chat-avatar" src="https://erp.print247.us/storage/users/default.png">`;

        const usernameHTML = isSender
            ? ''
            : `<h4 class="chat-username">${username}</h4>`;
        var safeMediaContent = htmlEncode(mediaContent);

        var text = `
        <div class="chat-row" style="justify-content: ${alignment};">
            <div class="chat-message-container" data-message-id="${send}">
                ${avatar}
                <div class="chat-bubble-wrapper" style="padding-right: ${paddingRight};">
                    <span class="chat-bubble" style="clip-path: ${clipPath}; ${paddingLeft}">
                        ${usernameHTML}
                        <p>${safeMediaContent}</p>
                    <p class="chat-time">${time}</p>

                    </span>
                </div>
            </div>
        </div>
    `;
        if(alignment=='center'){
             text= ` <div class="chat-date-separator" style="text-align:center; margin: 10px 0; color: #999; font-weight: bold;"> <div class="status">${mediaContent}</div> </div>`;

        }
        console.log(alignment);

        if(appendtype==1){
            $('.chat').append(text);

        }else{
            $('.chat').prepend(text);
        }
    }
    function formatTime(dateStr) {
        const date = new Date(dateStr);
        return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }



    let lastInsertedDate = null; // global var to track last date label
    $('#message-input').keypress(function(e) {
        if (e.which == 13 && !e.shiftKey) { // 13 is Enter key
            e.preventDefault();
            sendMessage(document.getElementById('submit'));
        }
    });
    let loading = false;
    let page = 1;
    var xcount=0;

    function loadChatMessages(page) {
        const queryId = $('#query_number').val();
        const senduserid = '<?php echo $userid ?>';

        // Show loader when loading new messages
        $('#chat-loader').show();
        $.ajax({
            url: `/admin/chat-history/${queryId}?page=${page}`,
            type: 'GET',
            success: function (response) {
                let messages = response.messages;

                // Convert object with numeric keys to proper array (if it's an object)
                if (!Array.isArray(messages)) {
                    messages = Object.values(messages);
                }

                // If messages are found, prepend them (older messages at the top)
                messages.forEach((message) => {
                    const formattedDate = formatDateLabel(message.created_at);

                    // Date formatting
                    var date = new Date(message.created_at);
                    var year = date.getFullYear();
                    var month = date.getMonth() + 1;
                    var day = date.getDate();
                    var hours = date.getHours();
                    var minutes = date.getMinutes();
                    var seconds = date.getSeconds();
                    var date2 = month + '-' + day + '-' + year + ' ' + hours + ':' + minutes + ':' + seconds;

                    // Append the message
                    appendChatMessage(
                        message,
                        date2,
                        message.senderId == senduserid
                    );
                    if(lastChatDate==''){
                        lastChatDate = formattedDate;
                    }
                    if (lastChatDate !== formattedDate) {
                        insertDateSeparator(lastChatDate);
                        lastChatDate = formattedDate;
                    }
                    // Insert date separator if not already present
                    // if (!$(`#chat-${formattedDate}`).length) {
                    //     insertDateSeparator(formattedDate);
                    // }
                });
                if(xcount==0){
                    const chatBox = $('.chat');
                    chatBox.scrollTop(chatBox[0].scrollHeight);
                    xcount=1;
                    console.log(xcount);
                    $('#chat-loader').hide();
                    loading = false;
                }else{
                    $('#chat-loader').hide();
                    loading = false;
                }


                // Hide loader once messages are loaded

            },
            error: function () {
                $('#chat-loader').hide(); // Hide loader on error
                loading = false;
            }
        });
    }

    // Infinite scrolling
    $('.chat').on('scroll', function () {
        const scrollTop = $(this).scrollTop();
        // console.log(scrollTop);

        // Trigger pagination when scrolled to the top
        if (scrollTop === 0 && !loading) {
            // alert('as');

            $('#chat-loader').show();

            loading = true;
            page++;
            loadChatMessages(page); // Load more messages
        }
    });
    $('.chat').on('wheel', function (event) {
        if (event.originalEvent.deltaY < 0 && !loading) { // Scroll up
            loading = true;
            page++;
            loadChatMessages(page); // Load more messages
        }
    });

    loadChatMessages(1);
    function htmlEncode(value) {
        var encoded = $('<div/>').text(value).html();
        return encoded.replace(/\n/g, '<br>');
    }

</script>
<script type="module">
    import { EmojiButton } from 'https://cdn.jsdelivr.net/npm/@joeattardi/emoji-button@4.6.2/dist/index.min.js';

    const button = document.querySelector('#emoji-btn');
    const textarea = document.querySelector('#message-input');
    const picker = new EmojiButton();

    picker.on('emoji', emoji => {
        console.log('Selected emoji:', emoji, typeof emoji);

        // If emoji is an object, try emoji.emoji or emoji.native; else use emoji as string
        const emojiChar = typeof emoji === 'string' ? emoji : (emoji.emoji || emoji.native || '');

        // Insert emoji at cursor position inside textarea
        const start = textarea.selectionStart;
        const end = textarea.selectionEnd;
        const text = textarea.value;

        textarea.value = text.slice(0, start) + emojiChar + text.slice(end);
        textarea.selectionStart = textarea.selectionEnd = start + emojiChar.length;
        textarea.focus();
    });


    button.addEventListener('click', () => picker.togglePicker(button));
</script>
