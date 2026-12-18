(function () {
    // Check if Firebase and config are available
    if (typeof firebase === 'undefined') {
        console.error('Firebase is not loaded');
        return;
    }

    if (!window.chatFirebaseConfig) {
        console.error('chatFirebaseConfig is not defined');
        return;
    }

    if (!('serviceWorker' in navigator)) {
        console.error('Service workers are not supported');
        return;
    }

    const CurrentDeviceToken = localStorage.getItem('device_token');

    try {
        // Initialize Firebase app
        const chatApp = firebase.initializeApp(window.chatFirebaseConfig, "chatApp");
        const chatMessaging = firebase.messaging(chatApp);

        // Register service worker first, then request permission and get token.
        // getToken() requires an active service worker (PushManager.subscribe).
        navigator.serviceWorker
            .register('/firebase-messaging-sw.js')
            .then(function (registration) {
                return registration.ready;
            })
            .then(function (registration) {
                return chatMessaging.requestPermission().then(function () {
                    var options = { serviceWorkerRegistration: registration };
                    if (window.chatFirebaseVapidKey) {
                        options.vapidKey = window.chatFirebaseVapidKey;
                    }
                    return chatMessaging.getToken(options);
                });
            })
            .then(async (token) => {
                console.log('FCM Token:', token);

                // Send this token to your backend to save for this user
                // Example: You can make an AJAX call here
                if (token && token !== CurrentDeviceToken) {
                    // Uncomment and customize this to save the token to your backend

                    await $.ajax({
                        url: '/admin/addDeviceTokenForListener',
                        method: 'POST',
                        data: {
                            device_token: token,
                            _token: $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function (response) {
                            console.log('Token saved successfully');
                            localStorage.setItem('device_token', token);
                        },
                        error: function (error) {
                            console.error('Error saving token:', error);
                        }
                    });
                }else{
                    console.log("Token is already saved");
                }

                return token;
            })
            .catch((err) => {
                console.error('Permission denied or error:', err);

                if (err.name === 'AbortError' && err.message && err.message.indexOf('Service Worker') !== -1) {
                    console.error('Service worker not active. Ensure /firebase-messaging-sw.js is served and reload the page.');
                } else if (err.code === 'messaging/permission-blocked') {
                    console.error('User has blocked notifications');
                } else if (err.code === 'messaging/permission-default') {
                    console.error('User has not granted notification permission');
                } else {
                    console.error('Error getting token:', err);
                }
            });

        // Handle foreground messages (when app is open)
        chatMessaging.onMessage((payload) => {
            console.log("Chat app message received:", payload);

            // Forward live-chat takeover to dedicated handler (if loaded)
            if (payload && payload.data && payload.data.type === 'live_chat_takeover'
                && window.LiveChatFcm && typeof window.LiveChatFcm.handlePayload === 'function') {
                window.LiveChatFcm.handlePayload(payload);
                return;
            }

            if (payload.notification && payload.notification.title == "updateQueryStatus") {
                if (!window.enableRealtime) return;

                // Check if pricing modal is opened, if yes, don't refresh
                const pricingModal = document.getElementById('pricingModal');
                if (pricingModal && pricingModal.classList.contains('show')) {
                    return;
                }

                var currentUrl = window.location.href || '';
                if (!(currentUrl.indexOf('us-customer-order-latests') !== -1)) {
                    return; // skip refresh if not customer order latest pages
                }
                if (window.isQueryRefreshing) return;

                window.pusherQueryReceive = true;

                if (typeof refreshTab === "function") {
                    refreshTab();
                } else if (typeof refreshTable === "function") {
                    refreshTable();
                }
            }
        });
    } catch (error) {
        console.error('Firebase initialization error:', error);
    }
})();