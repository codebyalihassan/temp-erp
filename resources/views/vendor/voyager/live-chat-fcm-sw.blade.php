@php
    $cfg = $config ?? [];
@endphp
importScripts('https://www.gstatic.com/firebasejs/8.6.5/firebase-app.js');
importScripts('https://www.gstatic.com/firebasejs/8.6.5/firebase-messaging.js');

// Activate updated worker immediately instead of waiting for a page refresh.
self.addEventListener('install', function () {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

firebase.initializeApp({
    apiKey: @json($cfg['apiKey'] ?? ''),
    authDomain: @json($cfg['authDomain'] ?? ''),
    projectId: @json($cfg['projectId'] ?? ''),
    storageBucket: @json($cfg['storageBucket'] ?? ''),
    messagingSenderId: @json($cfg['messagingSenderId'] ?? ''),
    appId: @json($cfg['appId'] ?? ''),
    measurementId: @json($cfg['measurementId'] ?? '')
});

const messaging = firebase.messaging();

messaging.setBackgroundMessageHandler(function (payload) {
    console.log('[live-chat-fcm-sw] Background message', payload);

    var data = payload.data || {};
    var title = (payload.notification && payload.notification.title)
        || 'New Customer Chat Requires Your Attention';
    var body = (payload.notification && payload.notification.body) || '';

    try {
        var channel = new BroadcastChannel('live_chat_fcm_channel');
        if (data.type === 'live_chat_takeover') {
            channel.postMessage(data);
        }
        channel.close();
    } catch (e) {}

    return self.registration.showNotification(title, {
        body: body,
        icon: '/icons/colorwing-favicon.ico',
        tag: data.tag || ('live-chat-' + (data.chat_id || 'default')),
        requireInteraction: true,
        data: data
    });
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var data = event.notification.data || {};
    var targetUrl = data.chat_url || '/admin';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            for (var i = 0; i < clientList.length; i++) {
                var client = clientList[i];
                if (client.url && 'focus' in client) {
                    client.postMessage({ type: 'live_chat_takeover', data: data });
                    return client.focus();
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});
