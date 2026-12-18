let isRecording = false;
let mediaRecorder;
let audioChunks = [];

// console.log("firebase",firebaseApp2)


$(document).on("click", ".record-button", function (e) {
    console.log("recording")
    if (!isRecording) {
        startRecording(e.target);
    } else {
        stopRecording(e.target);
    }
})
$(document).on("click", ".attachment", function (e) {
    const footerChat = e.target.closest(".footer-chat")
    footerChat.querySelector(".attach-file").click()
})
$(document).on("click", ".discardIcon", function (e) {
    const previewFile = e.target.closest(".previewFile")
    previewFile.style.display = "none"
    const elements = previewFile.querySelectorAll(".file-preview")
    elements.forEach((element) => {
        element.remove()
    })

})
$(document).on("change", ".attach-file", function (e) {
    const attachFile = e.target
    const file = attachFile.files[0]
    const fileType = file.type.split('/')[0];
    const previewFile = attachFile.closest(".chat-container").querySelector(".previewFile")
    const preview = previewFile.querySelector(".preview")


    if (fileType === "image") {
        const reader = new FileReader();

        reader.onload = function (e) {
            preview.innerHTML = `<img data-type="image" data-name="${file.name}" class="file-preview" src="${e.target.result}" alt="">${preview.innerHTML}`
            preview.querySelector(".fileName").textContent = file.name
            previewFile.style.display = "block"
            showMessageButton(attachFile)
        };
        reader.readAsDataURL(file);
    }
})

$(document).on("input", ".chat-message-input", function (e) {
    if (e.target.value.length) {
        showMessageButton(e.target)
    } else {
        showRecordButton(e.target)
    }
})


$(document).on("click", ".send-chat-message", async function (e) {
    await handleChatMessageSend(e);
});

$(document).on("keypress", ".write-message", async function (e) {
    if (e.key === "Enter") {
        e.preventDefault();
        const sendMessageButton = $(this).closest(".footer-chat").find(".send-chat-message");
        if (sendMessageButton) {
            await handleChatMessageSend({ target: sendMessageButton[0] });
        }
    }
});

async function handleChatMessageSend(e) {
    const sendMessageButton = e.target;
    sendMessageButton.style.cursor = "not-allowed";
    sendMessageButton.style.pointerEvents = "none";

    const footerChat = sendMessageButton.closest(".footer-chat");
    const messageInput = footerChat.querySelector(".write-message");

    const previewFile = footerChat.closest(".chat-container").querySelector(".previewFile");
    if (previewFile.style.display === "block") {
        const filePreviewInput = previewFile.querySelector(".file-preview");
        const base64 = filePreviewInput.getAttribute("src");
        const fileName = filePreviewInput.getAttribute("data-name");
        console.log("filePreviewInput", filePreviewInput);
        const file = base64ToFile(base64, fileName);
        await uploadChatFileToFireBase(file, sendMessageButton);
    } else {
        const messageText = messageInput.value.trim();
        if (messageText !== "") {
            await sendChatMessage(messageText, sendMessageButton);
            messageInput.value = "";
        }
        sendMessageButton.style.cursor = "pointer";
        sendMessageButton.style.pointerEvents = "auto";
        showRecordButton(sendMessageButton);
    }
}


function startRecording(recordButton) {
    navigator.mediaDevices.getUserMedia({audio: true})
        .then(stream => {
            mediaRecorder = new MediaRecorder(stream);
            mediaRecorder.start();
            isRecording = true;
            recordButton.style.backgroundColor = '#d9534f';

            mediaRecorder.ondataavailable = event => {
                audioChunks.push(event.data);
            };

            mediaRecorder.onstop = () => {
                const audioBlob = new Blob(audioChunks, {type: 'audio/mp3'});
                const audioUrl = URL.createObjectURL(audioBlob);
                const message = {
                    url: audioUrl,
                    file_type: "audio",
                    type: 'file',
                    time: getCurrentTime(),
                    body: '',
                    align: 'right'
                }
                appendMessage(message, recordButton);
                audioChunks = [];
            };
        })
        .catch(error => console.error('Error accessing media devices.', error));
}

function stopRecording(recordButton) {
    mediaRecorder.stop();
    isRecording = false;
    recordButton.style.backgroundColor = '#4f6ebd';
}

function appendMessage_A(message, element) {
    let additionalClasses = 'text-only message-' + message.align;
    let photoHTML = '';
    if (message.photo) {
        additionalClasses = ''
        photoHTML = `<div class="photo" style="background-image: url(${message.photo});"></div>`
    }
    let html = `<div class="message ${additionalClasses}">${photoHTML}<div class="__text">`
    if (message.message_type === "text") {
        html += `<p class="text">${message.message}</p>`
    } else {
        if (message.file_type === "audio") {
            html += `<audio class="text" controls="" src="${message.url}"></audio>`
        } else if (message.file_type === "image") {
            html += `<div class="text"><img style="width: 100%"  src="${message.url}" alt=""></div>`
        } else {
            html += `<p class="text">${message.body}</p>`
        }
    }
    html += `<span class="time-${message.align}">${message.time}</span></div></div>`
    const messagesChat = element.closest(".chat-container").querySelector(".messages-chat")
    messagesChat.innerHTML += html
    scrollToBottom(messagesChat);
}

function getCurrentTime() {
    const now = new Date();
    return `${now.getHours()}:${now.getMinutes() < 10 ? '0' : ''}${now.getMinutes()}`;
}

function scrollToBottom(messagesChat) {
    messagesChat.scrollTop = messagesChat.scrollHeight;
}

function showRecordButton(element) {
    const footerChat = element.closest(".chat-container").querySelector(".footer-chat")
    const recordButton = footerChat.querySelector(".record-button")
    const sendMessageButton = footerChat.querySelector(".send-chat-message")
    recordButton.classList.remove("hide")
    sendMessageButton.classList.add("hide")
}

function showMessageButton(element) {
    const footerChat = element.closest(".chat-container").querySelector(".footer-chat")
    const recordButton = footerChat.querySelector(".record-button")
    const sendMessageButton = footerChat.querySelector(".send-chat-message")
    sendMessageButton.classList.remove("hide")
    recordButton.classList.add("hide")
}

async function uploadChatFileToFireBase(file, element) {
    const monthNames = ["January", "February", "March", "April", "May", "June",
        "July", "August", "September", "October", "November", "December"
    ];
    const fileType = file.type.split('/')[0];

    const d = new Date();
    const time = d.getTime();
    const day = d.getDay();
    const month = monthNames[d.getMonth()];
    const year = d.getFullYear();
    const fileName = file.name
    const fileNameForFirebase = `query-chat/${fileType}/${year}/${month}_${year}/${day}_${month}_${year}/${time}_${fileName}`

    // const storage = firebase.storage();
    // const storageRef = storage.ref(fileNameForFirebase);
    // const uploadTask = storageRef.put(file);
    // await uploadTask.on(
    //     "state_changed",
    //     function (snapshot) {
    //     },
    //     function (error) {
    //         console.log("Upload error:", error);
    //         toastr.error("something went wrong in uploading");
    //     },
    //     function () {
    //         uploadTask.snapshot.ref.getDownloadURL().then(function (downloadURL) {
    sendChatFileMessage(fileType, 'downloadURL', fileName, element)

    // fileInput.setAttribute("data-downloadURL", downloadURL)
    // $("#selectFileTypeModal").modal("hide")
    // $(".modal-backdrop").remove()
    // previewReadyFile(type, downloadURL, fileName)

    // });
    // }
    // );
}

function base64ToFile(base64, fileName) {
    const [metadata, data] = base64.split(',');
    const mimeType = metadata.match(/:(.*?);/)[1];

    const byteCharacters = atob(data);
    const byteNumbers = new Array(byteCharacters.length).map((_, i) => byteCharacters.charCodeAt(i));
    const byteArray = new Uint8Array(byteNumbers);

    const blob = new Blob([byteArray], {type: mimeType});

    return new File([blob], fileName, {type: mimeType});
}

function sendChatFileMessage(type, url, fileName, element) {
    const module = getModuleIDAndName(element)
    const messageBody = {
        message: "",
        module_id: module.id,
        module_type: module.type,
        time: getCurrentTime(),
        file_type: type,
        url: url,
        file_name: fileName,
        message_type: 'file',
        align: 'right'
    }
    sendChatMessageInDB(messageBody)
    appendMessage(messageBody, element)
}
function sendChatMessage(message, element) {
    const module = getModuleIDAndName(element)
    const messageBody = {
        message: message,
        module_id: module.id,
        module_type: module.type,
        time: getCurrentTime(),
        message_type: 'text',
        align: 'right'
    }
    sendChatMessageInDB(messageBody)
    appendMessage(messageBody, element)
}

function getModuleIDAndName(element) {
    const moduleElement = element.closest(".module-element")
    const module = moduleElement.getAttribute("data-module")
    const moduleId = moduleElement.getAttribute("data-moduleId")
    return {type:module,id:moduleId}
}


async function sendChatMessageInDB(messageBody) {
    messageBody["_token"] = csrfToken
    await $.ajax({
        url: `/admin/comments`,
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


