async function sendDeviceTokenForListener(token) {
    await $.ajax({
        url: `/admin/addDeviceTokenForListener`,
        type: 'POST',
        data: {
            device_token: token,
            _token: $('meta[name="csrf-token"]').attr('content')
        },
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

function play() {
    let url = document.getElementById('notification_tune').value;
    const audio = new Audio(url);
    audio.play();
    $('.notification .dropdown-toggle').click()
}

function sendNotification(title, body, icon, link = null) {
    console.log("sendNotification",title, body, icon, link)
    const notification = new Notification(title, {
        body: body,
        icon: icon
    });
    if(link){
        notification.onclick = function() {
            window.open(link, '_blank');
        };
    }
}

function showNotification(fcmMessageId, title, body, icon) {
    console.log(fcmMessageId, title, body, icon)
    if(!fcmMessageIdExistInStorage(fcmMessageId)){
        if (Notification.permission === 'granted') {
            sendNotification(title, body, icon)
        } else if (Notification.permission !== 'denied') {
            Notification.requestPermission().then(permission => {
                if (Notification.permission === 'granted') {
                    sendNotification(title, body, icon)
                }
            })
        }
    }
}

function appendNotification(fcmMessageId, title, body, icon, link = null) {
    showNotification(fcmMessageId, title, body, icon, link)
    body = body ?? ""
    return `<li class="list_Tag_Notification" data-link="${link}">
            <div class="notification_List">
            <div class="notification_Image">
            <img src="${icon}" alt="">
            </div>
            <div class="notification_Data">
            <div class="notification_Title">${title}
            </div>
            <div class="notification_Description_And_Time">
            <div class="notification_Description">${body}</div>
            <div class="notification_Time">${getCurrentTimeForNotifications()}</div></div></div></div></li>`;
}

function getCurrentTimeForNotifications() {
    const now = new Date();
    let hours = now.getHours();
    const minutes = now.getMinutes();
    const ampm = hours >= 12 ? 'pm' : 'am';
    hours = hours % 12 || 12;
    const formattedMinutes = minutes.toString().padStart(2, '0');
    return `${hours}:${formattedMinutes} ${ampm}`;
}

function fcmMessageIdExistInStorage(fcmMessageId) {
    const storedMessageIds = JSON.parse(localStorage.getItem('fcmMessageIds')) || [];
    if (!storedMessageIds.includes(fcmMessageId)) {
        storedMessageIds.push(fcmMessageId);
        localStorage.setItem('fcmMessageIds', JSON.stringify(storedMessageIds));
        return false
    } else {
        return true
    }
}

