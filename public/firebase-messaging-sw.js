importScripts('https://www.gstatic.com/firebasejs/8.6.5/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.6.5/firebase-messaging.js');

// Service workers have no 'window' – use inline config or serve this URL via Laravel route (firebase.messaging.sw) for injected config
var chatFirebaseConfig = {
    apiKey: "",
    authDomain: "",
    projectId: "",
    storageBucket: "",
    messagingSenderId: "",
    appId: "",
    measurementId: ""
};
firebase.initializeApp(chatFirebaseConfig);

const messaging = firebase.messaging();

messaging.setBackgroundMessageHandler(function(payload) {
    console.log('[firebase-messaging-sw.js] Received background message', payload);

    const notificationTitle = (payload.notification && payload.notification.title) || 'Notification';
    const notificationOptions = {
        body: (payload.notification && payload.notification.body) || '',
        icon: (payload.notification && payload.notification.icon) || '/icons/colorwing-favicon.ico',
        tag: payload.data && payload.data.tag ? payload.data.tag : 'fcm-default',
        data: payload.data || {},
        requireInteraction: false,
    };

    return self.registration.showNotification(notificationTitle, notificationOptions);
});