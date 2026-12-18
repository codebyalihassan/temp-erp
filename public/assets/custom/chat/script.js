
// Use encoded Firebase config from comments-view.blade.php (window.chatFirebaseConfig)
if (!window.chatFirebaseConfig) {
    console.error('Chat Firebase configuration not found. Please ensure window.chatFirebaseConfig is set in comments-view.blade.php');
    throw new Error('Chat Firebase configuration is missing');
}

const firebaseApp = firebase.initializeApp(window.chatFirebaseConfig, "third app")

// Get DOM elements and values
const chatMessages = document.getElementById("chat-messages")
const moduleForComments = document.getElementById("moduleForComments").value
const moduleIdForComments = parseInt(document.getElementById("moduleIdForComments").value)
const userIdForComments = parseInt(document.getElementById("userIdForComments").value)
const baseURLForComments = document.getElementById("baseURLForComments").value
const csrfTokenForComments = document.getElementById("csrfTokenForComments").value
const users = JSON.parse(document.getElementById("usersForComments").value)

// Declare firestore and storage2 globally so they're accessible throughout the script
let firestore;
let storage2;

// Wait for jQuery to be available before initializing jQuery-dependent code
(function() {
    // Function to wait for jQuery
    function waitForJQuery(callback) {
        if (typeof jQuery !== 'undefined' && typeof $ !== 'undefined') {
            callback();
        } else {
            setTimeout(function() {
                waitForJQuery(callback);
            }, 50);
        }
    }

    // Initialize when jQuery is ready
    waitForJQuery(function() {
        if (chatMessages) {
            $(chatMessages).scrollTop($(chatMessages)[0].scrollHeight);
        }
        
        firestore = firebaseApp.firestore();
        storage2 = firebaseApp.storage();
        chat();
    });
})();


function handleSendMessageButton(input) {
    const sendMessage = input.closest("div").querySelector(".send-message")
    const sendVoice = input.closest("div").querySelector(".send-voice")
    if (input.value === "") {
        sendMessage.classList.add("hide")
        sendVoice.classList.remove("hide")
    } else {
        sendMessage.classList.remove("hide")
        sendVoice.classList.add("hide")
    }
}

function handelUploadFile(fileType) {
    const fileTypeParent = fileType.closest(".file-type-parent")
    fileTypeParent.querySelector("input").click()
}


function sendFileMessage(type, url, fileName) {
    const messageBody = {
        isDeleted: false,
        isSeen: false,
        message: "",
        module_id: moduleIdForComments,
        module_type: moduleForComments,
        sender_id: userIdForComments,
        timestamps: Date.now(),
        file_type: type,
        url: url,
        file_name: fileName,
    }

    sendMessageInDB(messageBody)
    // appendMessage(messageBody)
    $("#uploadedFilePreviewModal").modal("hide")

}

$(document).on("click", ".send-message", function (e) {
    const button = e.target
    const input = button.closest(".input-group").querySelector("input[type='text']");
    const message = (input.value).trim()
    if (message !== "") {
        sendTextMessage(message)
        input.value = "";
    }
})

$(document).on("keyup", ".comment-text-input", function (e) {
    if (e.keyCode === 13) {
        // alert(13)
        const message = e.target.value.trim();
        if (message !== "") {
            sendTextMessage(message);
            e.target.value = "";
        }
        // } else {
        //     handleSendMessageButton(e.target);
    }
});

$(document).on("click", ".downloadFile", function (e) {
    const filename = e.target.getAttribute("data-fileName")
    const url = e.target.getAttribute("data-url")
    const a = document.createElement('a');
    a.href = url;
    a.download = filename || 'download.pdf';
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
});

async function sendTextMessage(message) {
    const messageBody = {
        isDeleted: false,
        isSeen: false,
        message: message,
        module_id: moduleIdForComments,
        module_type: moduleForComments,
        sender_id: userIdForComments,
        timestamps: Date.now(),
        file_type: "text",
        url: "",
    }

    await sendMessageInDB(messageBody)
    // appendMessage(messageBody)
    const uploadedFilePreviewModal = document.getElementById("uploadedFilePreviewModal")
    $(uploadedFilePreviewModal).modal("hide")
}

async function sendMessageInDB(messageBody) {
    const chatData = {
        message: String(messageBody.message || ''),
        isDeleted: false,
        isSeen: false,
        recieverid: String(messageBody.module_id || ''),
        senderId: String(messageBody.sender_id || ''),
        text: String(messageBody.url || ''),
        timeSent: new Date(messageBody.timestamps || Date.now()).getTime(),
        type: String(messageBody.file_type || 'text')
    };

    console.log('Chat data about to send:', chatData);

    firestore.collection('pdfchat')
        .doc(chatData.recieverid)
        .collection('chats')
        .add(chatData)
        .then(() => console.log('Message sent'))
        .catch(error => console.error('Firestore error:', error));


    messageBody["_token"] = csrfTokenForComments
    await $.ajax({
        url: `${baseURLForComments}/admin/comments`,
        type: 'POST',
        data: messageBody,
        dataType: 'json',
        success: function (response) {
            console.log('Success:', response);
        },
        error: function (xhr, status, error) {
            console.error('Error:', error);
            console.error('Status:', status);
            console.error('XHR:', xhr);
        }
    });
}
function escapeHtml(text) {
    const div = document.createElement("div");
    div.textContent = text;
    return div.innerHTML;
}
function createHTMLForNewMessage(messageBody) {
    const sender_id = parseInt(messageBody.senderId)
    const isSender = sender_id === userIdForComments
    let sender = users.find((item) => item.id === sender_id);
    console.log(sender,sender_id);
    const type = messageBody.type
    const src = messageBody.text

    let html = `<div class="chat-message-${isSender ? 'right' : 'left'} pb-4">`;
    if (!isSender) {
        html += `<div>
            <img src="${baseURLForComments}/storage/${sender.avatar}" class="rounded-circle mr-1" alt="${sender.name}" width="40" height="40">
            </div>`
    }
    html += `<div class="flex-shrink-1 bg-light rounded py-2 px-3 mr-3">`;

    if (type === "file") {
        html += `<div class="font-weight-bold mb-1" style="width: 300px;">${isSender ? 'You' : sender.name}</div>`;
    } else {
        html += `<div class="font-weight-bold mb-1">${isSender ? 'You' : sender.name}</div>`;
    }

    if (type === "text") {
        html += `
    <span style=" display: inline-block; width: 300px; word-break: break-word; text-align: left; background-color: #f1f1f1; padding: 8px 12px; border-radius: 8px; color: #000; ">
        ${escapeHtml(messageBody.message)}
    </span>
`;
    } else if (type === "image") {
        html += `<img src="${src}" alt="image" style="width: 300px !important; height: 200px" class="rounded img-fluid media-element view_image">`;
    } else if (type === "pdf") {
        html += `
        <div style="position: relative; width: 300px; height: 200px;">
            <a href="${src}" target="_blank"
               style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 2; text-decoration: none;">
            </a>
            <iframe src="${src}" width="200px" height="200px"
                    class="rounded border" style="z-index: 1; position: relative;"></iframe>
        </div>
    `;
    } else if (type === "audio") {
        html += `
        <audio controls class="audio-control media-element" style="width: 300px">
            <source src="${src}" type="audio/mpeg">
            Your browser does not support the audio element.
        </audio>
    `;
    } else if (type === "video") {
        html += `
        <video controls class="video-fluid media-element rounded border" style="width: 300px; height: auto;">
            <source src="${src}" type="video/mp4">
            Your browser does not support the video tag.
        </video>
    `;
    } else {
        html += `
        <a target="_blank"
           href="${src}"
           download
           class="media-element d-flex align-items-center gap-2"
           style="width: 220px;">
            <img src="/assets/icons/other1.png" alt="File" style="width: 100px; height: 60px;" class="img-fluid">
            <span class="text-muted small">Download File</span>
        </a>
    `;
    }

    html += `</div></div>`;
    return html;
}

async function appendMessage(messageBody) {
    $(chatMessages).append(createHTMLForNewMessage(messageBody))
    $(chatMessages).scrollTop($(chatMessages)[0].scrollHeight);

}


function previewReadyFile(type, downloadURL, fileName) {
    const typeView = type.toUpperCase()
    const uploadedFilePreviewModal = document.getElementById("uploadedFilePreviewModal")
    const modalTitle = uploadedFilePreviewModal.querySelector(".modal-title")
    modalTitle.textContent = `Send ${typeView}`
    const filePreview = uploadedFilePreviewModal.querySelector(".file-preview")
    let tag;
    if (type === "image") {
        tag = document.createElement("img")
        tag.style.width = "100%";
        tag.style.maxHeight = "300px";
        tag.style.padding = "0 20px";
        tag.src = downloadURL
        appendPreviewFile(filePreview, tag, type, downloadURL, fileName)
    } else if (type === "audio") {
        const tag = document.createElement('audio');
        tag.controls = true;
        tag.classList.add("audio-control", "media-element");
        tag.src = downloadURL;
        tag.style.display = 'block';
        appendPreviewFile(filePreview, tag, type, downloadURL, fileName)
    } else if (type === "video") {
        const tag = document.createElement('video');
        tag.controls = true;
        tag.classList.add("video-fluid", "media-element");
        tag.src = downloadURL;
        tag.style.display = 'block';
        appendPreviewFile(filePreview, tag, type, downloadURL, fileName)
    } else {
        tag = document.createElement("p")
        tag.textContent = fileName
        appendPreviewFile(filePreview, tag, type, downloadURL, fileName)
    }
}

function appendPreviewFile(filePreview, tag, type, downloadURL, fileName) {
    filePreview.appendChild(tag)
    const uploadedFilePreviewModal = document.getElementById("uploadedFilePreviewModal")
    const sendFileButton = uploadedFilePreviewModal.querySelector(".send-file")
    sendFileButton.setAttribute("onclick", `sendFileMessage('${type}','${downloadURL}','${fileName}')`)
    $(uploadedFilePreviewModal).modal("show")
    hideLoader()

}

function showLoader() {
    const loaderModal = document.querySelector(".loader-modal")
    loaderModal.style.display = "block"
}

function hideLoader() {
    const loaderModal = document.querySelector(".loader-modal")
    loaderModal.style.display = "none"
}

    let mediaRecorder2;
    let audioChunks2 = [];
    let isRecordings = false;

    const micIcon = $('#mic-icon');
    const micSrc = "/assets/icons/microphone.png";
    const stopSrc = "/assets/icons/pause.png";

    // Initialize "second app"


    const storage = storage2;

    $('#record-voice-btn').on('click', async function (e) {
    // alert('ok');
    e.preventDefault();

    if (!isRecordings) {
    const stream = await navigator.mediaDevices.getUserMedia({audio: true});
    mediaRecorder2 = new MediaRecorder(stream);
    audioChunks2 = [];

    mediaRecorder2.ondataavailable = event => {
    audioChunks2.push(event.data);
};

    mediaRecorder2.start();
    isRecordings = true;
    micIcon.attr('src', stopSrc);
} else {
    mediaRecorder2.stop();
    micIcon.attr('src', micSrc);
    isRecordings = false;

        mediaRecorder2.onstop = async () => {
            const audioBlob = new Blob(audioChunks2, { type: 'audio/mpeg' });
            const fileName = `voices/voice_${Date.now()}.mp3`;
            const storageRef = storage.ref(fileName);

            $('#uplaodChatFileProgressBar').css('width', '0%').text('0%');
            $('#sendVoiceBtn').addClass('hidden');
            $('#uplaodChatFile').modal('show');

            const uploadTask = storageRef.put(audioBlob);

            uploadTask.on(
                'state_changed',
                function progress(snapshot) {
                    const percent = Math.round((snapshot.bytesTransferred / snapshot.totalBytes) * 100);
                    $('#uplaodChatFileProgressBar').css('width', percent + '%').text(percent + '%');
                },
                function error(err) {
                    console.error('Upload failed:', err);
                    $('#uplaodChatFile').modal('hide');
                },
                async function complete() {
                    const downloadURL = await uploadTask.snapshot.ref.getDownloadURL();
                    console.log('Uploaded:', downloadURL);
                    $('#uplaodChatFileProgressBar')
                        .css('background-color', 'green')         // Green color
                        .css('width', '100%');                    // Ensure bar full

                    // ✅ Hide spinner
                    $('.img-responsive').css('animation', 'none');

                    $('#uplaodChatFileBtn').removeClass('hidden').off('click').on('click', function () {
                        console.log(downloadURL);
                        sendFileMessage('audio', downloadURL, 'audio')
                        $('#uplaodChatFileBtn').addClass('hidden');

                        // alert('send');
                        $('#uplaodChatFile').modal('hide');
                    });
                }
            );

            audioChunks2 = [];
        };

    }
});
function chat() {
    $('.chat').empty();

    const queryNumber = $('#moduleIdForComments').val();
    const currentUserId = '<?php echo $userid ?>';
    const chatRef = firestore.collection('pdfchat').doc(queryNumber).collection('chats').orderBy("timeSent", "asc");
    const startTime2 = new Date();
    const startTime = startTime2.getTime();
    chatRef.onSnapshot(snapshot => {
        snapshot.docChanges().forEach(change => {
            if (change.type !== 'added') return;

            const chatData = change.doc.data();
            const messageTime = chatData.timeSent;
            // console.log(messageTime,startTime)

            if (messageTime >= startTime) {
                console.log(chatData,'newchat')
                appendMessage(chatData);
                 // alert('ok');

            }
        });

        // const chatBox = $('.chat');
        // chatBox.scrollTop(chatBox[0].scrollHeight);

    });
}
$('#openFilePicker').on('click', function () {
    $('#fileInput').click();
});
$('#fileInput').on('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;

    const fileType = file.type;
    const fileName = `chat_uploads/${Date.now()}_${file.name}`;
    const storageRef = storage.ref(fileName);

    // 🟡 Show modal and progress bar at 0%
    $('#uplaodChatFileProgressBar').css('width', '0%').text('0%');
    $('#sendVoiceBtn').addClass('hidden'); // hide voice-specific button
    $('#uplaodChatFileBtn').addClass('hidden'); // hide send button initially
    $('#uplaodChatFile').modal('show');

    const uploadTask = storageRef.put(file);

    uploadTask.on(
        'state_changed',
        function progress(snapshot) {
            const percent = Math.round((snapshot.bytesTransferred / snapshot.totalBytes) * 100);
            $('#uplaodChatFileProgressBar').css('width', percent + '%').text(percent + '%');
        },
        function error(err) {
            console.error('Upload failed:', err);
            $('#uplaodChatFile').modal('hide');
        },
        async function complete() {
            const downloadURL = await uploadTask.snapshot.ref.getDownloadURL();
            console.log('Uploaded:', downloadURL);

            $('#uplaodChatFileProgressBar')
                .css('background-color', 'green')
                .css('width', '100%');

            $('.img-responsive').css('animation', 'none'); // if you have any spinner

            $('#uplaodChatFileBtn')
                .removeClass('hidden')
                .off('click')
                .on('click', function () {
                    let mediaType = 'file';
                    if (fileType.startsWith('image/')) mediaType = 'image';
                    else if (fileType.startsWith('video/')) mediaType = 'video';
                    else if (fileType === 'application/pdf') mediaType = 'pdf';

                    sendFileMessage(mediaType, downloadURL, fileType);
                    $('#uplaodChatFileBtn').addClass('hidden');
                    $('#uplaodChatFile').modal('hide');
                });
        }
    );
});



