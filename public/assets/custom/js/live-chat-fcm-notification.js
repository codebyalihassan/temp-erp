/**
 * Live Chat Takeover Notification System (FCM)
 *
 * Receives FCM data payloads with type "live_chat_takeover".
 * Multi-tab safe: only ONE tab plays the alarm and shows the modal.
 *
 * Expected FCM data payload:
 * {
 *   type: "live_chat_takeover",
 *   id, chat_id, assigned_user_id, customer_name, customer_email,
 *   customer_phone, message_preview, reference_id, chat_url, created_at
 * }
 */
(function () {
    'use strict';

    if (window._LIVE_CHAT_NOTIFICATION_INITIALIZED) return;
    window._LIVE_CHAT_NOTIFICATION_INITIALIZED = true;

    var CURRENT_USER_ID = window._liveChatCurrentUserId || null;
    if (!CURRENT_USER_ID) {
        console.warn('[LiveChat] No user ID found. Live chat notifications disabled.');
        return;
    }

    var CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')
        ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        : '';

    var FCM_TYPE = 'live_chat_takeover';
    var FCM_CONFIG = window._liveChatFcmConfig || null;
    var FCM_VAPID_KEY = window._liveChatFcmVapidKey || '';

    // --- State ---
    var chatQueue = [];
    var seenChatIds = {};
    var activeChat = null;
    var activeNotificationId = null;
    var isRedirecting = false;
    var modalElement = null;
    var fcmHealthy = false;

    // --- Multi-tab leadership (only leader plays sound / shows modal) ---
    var TAB_ID = 'tab_' + Date.now() + '_' + Math.random().toString(36).slice(2, 9);
    var LEADER_KEY = 'live_chat_leader_' + CURRENT_USER_ID;
    var SYNC_KEY = 'live_chat_sync_' + CURRENT_USER_ID;
    var LEADER_TTL_MS = 3000;
    var isLeaderTab = false;
    var broadcastChannel = null;

    function readLeader() {
        try {
            return JSON.parse(localStorage.getItem(LEADER_KEY) || 'null');
        } catch (e) {
            return null;
        }
    }

    function writeLeader() {
        localStorage.setItem(LEADER_KEY, JSON.stringify({ tabId: TAB_ID, ts: Date.now() }));
    }

    function isLeaderStale(leader) {
        return !leader || !leader.ts || (Date.now() - leader.ts) > LEADER_TTL_MS;
    }

    function isCurrentlyLeader() {
        var leader = readLeader();
        return !!(leader && leader.tabId === TAB_ID && !isLeaderStale(leader));
    }

    function claimLeadership(reason) {
        writeLeader();
        if (!isLeaderTab) {
            isLeaderTab = true;
            console.log('[LiveChat] This tab is now the alarm leader.', reason || '');
            onBecameLeader();
        }
    }

    function releaseLeadershipUi() {
        if (!isLeaderTab) return;
        isLeaderTab = false;
        stopAlarm();
        // Put active chat back so a new leader can show it
        if (activeChat) {
            chatQueue.unshift(activeChat);
            activeChat = null;
            activeNotificationId = null;
        }
        hideModal();
        console.log('[LiveChat] Leadership released — sound/modal stopped on this tab.');
    }

    function evaluateLeadership() {
        var leader = readLeader();

        // Only the browser tab that actually has focus may take leadership.
        // Merely being visible is insufficient because multiple windows can be
        // visible simultaneously and would otherwise fight over the lock.
        if (!document.hidden && document.hasFocus()) {
            claimLeadership('focused');
            return;
        }

        // Background tab: renew if we are leader, or take over if leader is dead
        if (leader && leader.tabId === TAB_ID) {
            writeLeader();
            isLeaderTab = true;
            return;
        }

        // Unfocused/hidden tabs never take over a stale lock. The next focused
        // tab will claim it immediately through focus/visibility events.
        if (isLeaderTab) {
            releaseLeadershipUi();
        }
    }

    function onBecameLeader() {
        loadPendingNotifications();
        // Show next pending alert (if any) and start sound only here
        if (!activeChat && chatQueue.length) {
            showNextChat();
        } else if (activeChat) {
            refreshAlarmState();
        } else {
            refreshAlarmState();
        }
    }

    function hasPendingAlerts() {
        return !!(activeChat || chatQueue.length);
    }

    function broadcastSync(type, payload) {
        var msg = {
            type: type,
            payload: payload || {},
            from: TAB_ID,
            t: Date.now(),
            nonce: Math.random().toString(36).slice(2)
        };
        try {
            if (broadcastChannel) broadcastChannel.postMessage(msg);
        } catch (e) {}
        try {
            // Force a value change so other tabs always get a storage event
            localStorage.removeItem(SYNC_KEY);
            localStorage.setItem(SYNC_KEY, JSON.stringify(msg));
        } catch (e) {}
    }

    function sameChatId(a, b) {
        return String(a) === String(b);
    }

    function handleSyncMessage(msg) {
        if (!msg || msg.from === TAB_ID) return;

        // Acknowledge / dismiss / clear on any tab removes it everywhere
        if ((msg.type === 'clear' || msg.type === 'acknowledged' || msg.type === 'dismissed') &&
            msg.payload && msg.payload.chat_id) {
            clearChatLocally(msg.payload.chat_id, false);
            console.log('[LiveChat] Removed notification synced from another tab:', msg.payload.chat_id);
        }

        if (msg.type === 'leader-claim' && msg.payload && msg.payload.tabId !== TAB_ID) {
            if (document.hidden && isLeaderTab) {
                releaseLeadershipUi();
            }
        }
    }

    function initMultiTabSync() {
        try {
            if (typeof BroadcastChannel !== 'undefined') {
                broadcastChannel = new BroadcastChannel('live_chat_tabs_' + CURRENT_USER_ID);
                broadcastChannel.onmessage = function (e) {
                    handleSyncMessage(e.data);
                };
            }
        } catch (e) {
            console.warn('[LiveChat] BroadcastChannel unavailable, using localStorage sync only.');
        }

        window.addEventListener('storage', function (e) {
            if (e.key === SYNC_KEY && e.newValue) {
                try {
                    handleSyncMessage(JSON.parse(e.newValue));
                } catch (err) {}
            }
            if (e.key === LEADER_KEY) {
                evaluateLeadership();
            }
        });

        document.addEventListener('visibilitychange', function () {
            evaluateLeadership();
            // Stop alarm once user is looking at the leader tab with a modal open
            if (!document.hidden && isCurrentlyLeader() && alarmNeedsAttention && activeChat) {
                // Keep sounding until they interact — visibility alone on already-visible
                // is handled below only when switching back from another tab.
            }
        });

        window.addEventListener('focus', function () {
            evaluateLeadership();
        });

        // Heartbeat so other tabs know the leader is alive
        setInterval(function () {
            evaluateLeadership();
        }, 1500);

        // Initial claim
        evaluateLeadership();
        broadcastSync('leader-claim', { tabId: TAB_ID });
    }

    // --- Emergency alarm (leader tab only) ---
    var audioCtx = null;
    var alarmIntervalId = null;
    var alarmActive = false;
    var alarmNeedsAttention = false;

    function ensureAudioContext() {
        var Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) return null;
        if (!audioCtx) audioCtx = new Ctx();
        if (audioCtx.state === 'suspended') {
            audioCtx.resume().catch(function () {});
        }
        return audioCtx;
    }

    function unlockAudioOnGesture() {
        function unlock() {
            ensureAudioContext();
            document.removeEventListener('click', unlock, true);
            document.removeEventListener('keydown', unlock, true);
            document.removeEventListener('touchstart', unlock, true);
        }
        document.addEventListener('click', unlock, true);
        document.addEventListener('keydown', unlock, true);
        document.addEventListener('touchstart', unlock, true);
    }

    function playAlarmBeep() {
        if (!isCurrentlyLeader()) return;
        var ctx = ensureAudioContext();
        if (!ctx) return;

        var now = ctx.currentTime;
        [880, 1046].forEach(function (freq, i) {
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.type = 'square';
            osc.frequency.value = freq;
            gain.gain.setValueAtTime(0.0001, now);
            gain.gain.exponentialRampToValueAtTime(0.18, now + 0.02);
            gain.gain.exponentialRampToValueAtTime(0.0001, now + 0.28);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start(now + (i * 0.12));
            osc.stop(now + 0.35 + (i * 0.12));
        });
    }

    function startAlarm() {
        if (!isCurrentlyLeader()) {
            stopAlarm();
            return;
        }
        if (!hasPendingAlerts()) {
            stopAlarm();
            return;
        }
        alarmNeedsAttention = true;
        if (alarmActive) return;
        alarmActive = true;
        ensureAudioContext();
        playAlarmBeep();
        alarmIntervalId = setInterval(function () {
            if (!alarmNeedsAttention || !isCurrentlyLeader() || !hasPendingAlerts()) {
                stopAlarm();
                return;
            }
            playAlarmBeep();
        }, 700);
        console.log('[LiveChat] Emergency alarm started on leader tab.');
    }

    function stopAlarm() {
        alarmNeedsAttention = false;
        alarmActive = false;
        if (alarmIntervalId) {
            clearInterval(alarmIntervalId);
            alarmIntervalId = null;
        }
    }

    function refreshAlarmState() {
        if (isCurrentlyLeader() && hasPendingAlerts()) {
            startAlarm();
        } else {
            stopAlarm();
        }
    }

    // --- Initialize FCM ---
    function normalizeFcmPayload(raw) {
        if (!raw) return null;

        // Foreground: payload.data ; sometimes fields are on payload itself
        var data = raw.data || raw;

        if (data.type && data.type !== FCM_TYPE) {
            return null;
        }

        // Accept if chat_id present (pending API objects have no type)
        if (!data.chat_id) return null;

        return {
            id: data.id ? parseInt(data.id, 10) || data.id : null,
            chat_id: data.chat_id,
            assigned_user_id: data.assigned_user_id ? parseInt(data.assigned_user_id, 10) : CURRENT_USER_ID,
            customer_name: data.customer_name || null,
            customer_email: data.customer_email || null,
            customer_phone: data.customer_phone || null,
            message_preview: data.message_preview || null,
            reference_id: data.reference_id || null,
            chat_url: data.chat_url || null,
            created_at: data.created_at || null
        };
    }

    function handleFcmMessage(payload) {
        try {
            var data = normalizeFcmPayload(payload);
            if (!data) return;
            console.log('[LiveChat] FCM takeover received:', data);
            handleIncomingChat(data);
        } catch (err) {
            console.error('[LiveChat] Failed to handle FCM payload:', err);
        }
    }

    function initFcm() {
        if (typeof firebase === 'undefined' || !firebase.messaging) {
            console.error('[LiveChat] Firebase Messaging not loaded.');
            return;
        }
        if (!FCM_CONFIG || !FCM_CONFIG.projectId) {
            console.error('[LiveChat] Live-chat Firebase configuration is missing.');
            return;
        }

        // Web FCM requires Service Workers, which browsers expose only in secure
        // contexts (HTTPS, with localhost as the development exception).
        if (!window.isSecureContext || !navigator.serviceWorker) {
            console.warn(
                '[LiveChat] FCM is unavailable on this page because Service Workers require HTTPS. ' +
                'Serve the ERP over HTTPS to enable live-chat notifications.'
            );
            return;
        }

        try {
            // Use a dedicated app because the default Firebase app is used for
            // storage and may belong to a different Firebase project.
            var app;
            try {
                app = firebase.app('liveChatFcm');
            } catch (e) {
                app = firebase.initializeApp(FCM_CONFIG, 'liveChatFcm');
            }

            var messaging = firebase.messaging(app);

            navigator.serviceWorker
                .register('/live-chat-fcm-sw.js')
                .then(function (registration) {
                    // `ready` belongs to navigator.serviceWorker, not to the
                    // ServiceWorkerRegistration returned by register().
                    return navigator.serviceWorker.ready.then(function (readyRegistration) {
                        return Notification.requestPermission().then(function (permission) {
                            if (permission !== 'granted') {
                                throw new Error('Notification permission was not granted.');
                            }

                            var options = {
                                serviceWorkerRegistration: readyRegistration || registration
                            };
                            if (FCM_VAPID_KEY) {
                                options.vapidKey = FCM_VAPID_KEY;
                            }

                            return messaging.getToken(options);
                        });
                    });
                })
                .then(function (token) {
                    if (!token) {
                        fcmHealthy = false;
                        return;
                    }
                    fcmHealthy = true;
                    console.log('[LiveChat] FCM token ready.');
                    var current = localStorage.getItem('live_chat_fcm_token');
                    if (token !== current && typeof sendDeviceTokenForListener === 'function') {
                        sendDeviceTokenForListener(token);
                        localStorage.setItem('live_chat_fcm_token', token);
                    } else if (token !== current) {
                        var body = new FormData();
                        body.append('device_token', token);
                        body.append('_token', CSRF_TOKEN);
                        fetch('/admin/addDeviceTokenForListener', {
                            method: 'POST',
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            body: body
                        }).then(function () {
                            localStorage.setItem('live_chat_fcm_token', token);
                        }).catch(function (err) {
                            console.error('[LiveChat] Failed to save FCM token:', err);
                        });
                    }
                })
                .catch(function (err) {
                    fcmHealthy = false;
                    console.error('[LiveChat] FCM permission/token error:', err);
                });

            messaging.onMessage(function (payload) {
                handleFcmMessage(payload);
            });

            // Background SW can notify open tabs via BroadcastChannel
            try {
                var fcmChannel = new BroadcastChannel('live_chat_fcm_channel');
                fcmChannel.onmessage = function (e) {
                    if (e.data && e.data.type === FCM_TYPE) {
                        handleFcmMessage({ data: e.data });
                    }
                };
            } catch (e) {}

            // SW notificationclick → focused tab
            navigator.serviceWorker.addEventListener('message', function (event) {
                if (event.data && event.data.type === FCM_TYPE) {
                    handleFcmMessage({ data: event.data.data || event.data });
                }
            });

            console.log('[LiveChat] FCM listener active. Tab:', TAB_ID);
        } catch (err) {
            console.error('[LiveChat] FCM init failed:', err);
        }
    }

    // Public API so other scripts can forward FCM payloads if needed
    window.LiveChatFcm = {
        handlePayload: handleFcmMessage,
        type: FCM_TYPE
    };

    var pendingRequestInFlight = false;

    function loadPendingNotifications() {
        // Only the leader tab reconciles with the API, preventing every open
        // browser tab from issuing the same polling request.
        if (document.hidden || !document.hasFocus() || !isCurrentlyLeader() || pendingRequestInFlight) return;

        pendingRequestInFlight = true;

        fetch('/admin/live-chat-notifications/pending?_=' + Date.now(), {
            cache: 'no-store',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Cache-Control': 'no-cache'
            }
        })
        .then(function (res) {
            if (!res.ok) {
                throw new Error('Pending notifications request failed: HTTP ' + res.status);
            }
            return res.json();
        })
        .then(function (data) {
            if (data.success && data.notifications && data.notifications.length) {
                data.notifications.forEach(function (n) {
                    handleIncomingChat(n);
                });
            }
        })
        .catch(function (err) {
            console.error('[LiveChat] Failed to load pending notifications:', err);
        })
        .then(function () {
            pendingRequestInFlight = false;
        });
    }

    function startPendingReconciliation() {
        // FCM is primary. Reconcile infrequently when healthy and use a
        // moderate fallback interval only when FCM registration failed.
        function scheduleNextReconciliation() {
            var delay = fcmHealthy ? 300000 : 60000;
            setTimeout(function () {
                loadPendingNotifications();
                scheduleNextReconciliation();
            }, delay);
        }
        scheduleNextReconciliation();

        window.addEventListener('focus', function () {
            loadPendingNotifications();
        });

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                loadPendingNotifications();
            }
        });
    }

    // --- Handle incoming chat event (all tabs queue it; only leader UI/sound) ---
    function handleIncomingChat(data) {
        if (!data || !data.chat_id) {
            console.warn('[LiveChat] Received event with no chat_id, ignoring.');
            return;
        }

        if (parseInt(data.assigned_user_id) !== parseInt(CURRENT_USER_ID)) {
            return;
        }

        if (seenChatIds[data.chat_id] || seenChatIds[String(data.chat_id)]) {
            return;
        }
        seenChatIds[data.chat_id] = true;
        seenChatIds[String(data.chat_id)] = true;

        chatQueue.push(data);
        evaluateLeadership();

        // Only the leader tab shows modal + plays sound
        if (isCurrentlyLeader()) {
            if (!activeChat) {
                showNextChat();
            } else {
                refreshAlarmState();
            }
        } else {
            stopAlarm();
            console.log('[LiveChat] Notification queued on non-leader tab (no sound).');
        }
    }

    function clearChatLocally(chatId, shouldBroadcast, syncType) {
        if (!chatId) return;

        chatQueue = chatQueue.filter(function (c) {
            return !sameChatId(c.chat_id, chatId);
        });

        if (activeChat && sameChatId(activeChat.chat_id, chatId)) {
            activeChat = null;
            activeNotificationId = null;
            hideModal();
            stopAlarm();
        }

        seenChatIds[String(chatId)] = true;

        if (shouldBroadcast) {
            broadcastSync(syncType || 'clear', { chat_id: String(chatId) });
        }

        if (isCurrentlyLeader() && !activeChat && chatQueue.length) {
            showNextChat();
        } else {
            refreshAlarmState();
            if (!hasPendingAlerts()) {
                stopAlarm();
                hideModal();
            }
        }
    }

    function showNextChat() {
        if (!isCurrentlyLeader()) {
            stopAlarm();
            hideModal();
            return;
        }

        if (chatQueue.length === 0) {
            activeChat = null;
            activeNotificationId = null;
            stopAlarm();
            hideModal();
            return;
        }

        var chat = chatQueue.shift();
        activeChat = chat;
        activeNotificationId = chat.id || chat.chat_id;
        startAlarm();
        renderModal(chat);
    }

    function renderModal(chat) {
        removeModal();

        var chatTime = '';
        if (chat.created_at) {
            try {
                chatTime = new Date(chat.created_at).toLocaleString();
            } catch (e) {
                chatTime = chat.created_at;
            }
        }

        var infoRows = '';
        if (chat.customer_name) infoRows += row('Customer', escHtml(chat.customer_name));
        if (chat.customer_email) infoRows += row('Email', escHtml(chat.customer_email));
        if (chat.customer_phone) infoRows += row('Phone', escHtml(chat.customer_phone));
        if (chat.reference_id) infoRows += row('Reference', escHtml(chat.reference_id));
        if (chat.message_preview) infoRows += row('Message', '<em>' + escHtml(chat.message_preview) + '</em>');
        if (chatTime) infoRows += row('Time', escHtml(chatTime));
        if (chat.chat_id) infoRows += row('Chat ID', '<code>' + escHtml(chat.chat_id) + '</code>');

        var queueBadge = chatQueue.length > 0
            ? '<span class="badge" style="background:#e67e22;margin-left:8px;">' + chatQueue.length + ' more pending</span>'
            : '';

        var chatUrlDisplay = chat.chat_url ? escHtml(chat.chat_url) : '';

        var html = ''
            + '<div id="liveChatOverlay" style="'
            + 'position:fixed;top:0;left:0;width:100%;height:100%;'
            + 'background:rgba(0,0,0,0.7);z-index:999999;'
            + 'display:flex;align-items:center;justify-content:center;">'
            + '<div style="'
            + 'background:#fff;border-radius:6px;max-width:520px;width:90%;'
            + 'box-shadow:0 8px 40px rgba(0,0,0,0.4);overflow:hidden;position:relative;">'
            + '  <button type="button" id="liveChatCloseBtn" title="Close" aria-label="Close" style="'
            + '    position:absolute;top:10px;right:12px;z-index:2;'
            + '    background:transparent;border:none;color:#fff;font-size:22px;line-height:1;'
            + '    cursor:pointer;opacity:0.9;padding:4px 8px;">&times;</button>'
            + '  <div style="'
            + '    background:#c0392b;color:#fff;padding:16px 44px 16px 20px;'
            + '    font-size:16px;font-weight:700;">'
            + '    <i class="voyager-chat" style="margin-right:8px;"></i>'
            + '    New Customer Chat Requires Your Attention'
            + queueBadge
            + '  </div>'
            + '  <div style="padding:20px;">'
            + '    <table class="table table-condensed" style="margin-bottom:16px;">'
            + '      <tbody>' + infoRows + '</tbody>'
            + '    </table>'
            + '    <div id="liveChatError" style="display:none;color:#c0392b;font-weight:600;margin-bottom:10px;"></div>'
            + '    <div id="liveChatActions" style="text-align:center;padding-top:4px;">'
            + '      <a href="' + chatUrlDisplay + '" id="liveChatGoLink" target="_blank" rel="noopener noreferrer" '
            + '         style="'
            + '           display:inline-block;background:#27ae60;color:#fff !important;'
            + '           font-size:15px;font-weight:600;text-decoration:none !important;'
            + '           padding:12px 28px;border-radius:4px;letter-spacing:0.3px;'
            + '           box-shadow:0 2px 6px rgba(39,174,96,0.35);'
            + '           transition:background 0.15s ease, box-shadow 0.15s ease;">'
            + '        <i class="voyager-eye" style="margin-right:6px;"></i>Open Chat'
            + '      </a>'
            + '    </div>'
            + '  </div>'
            + '</div></div>';

        var container = document.createElement('div');
        container.id = 'liveChatModalContainer';
        container.innerHTML = html;
        document.body.appendChild(container);
        modalElement = container;

        var goLink = document.getElementById('liveChatGoLink');
        if (goLink) {
            goLink.addEventListener('mouseenter', function () {
                this.style.background = '#1e8449';
                this.style.boxShadow = '0 3px 10px rgba(39,174,96,0.45)';
            });
            goLink.addEventListener('mouseleave', function () {
                this.style.background = '#27ae60';
                this.style.boxShadow = '0 2px 6px rgba(39,174,96,0.35)';
            });
        }

        function stopAlarmOnInteraction() {
            stopAlarm();
        }

        document.getElementById('liveChatCloseBtn').addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            stopAlarmOnInteraction();
            // Close = acknowledged
            acknowledgeChat(chat, { openUrl: false });
        });

        document.getElementById('liveChatGoLink').addEventListener('click', function (e) {
            e.preventDefault();
            stopAlarmOnInteraction();
            // Open chat link = acknowledged + open URL
            acknowledgeChat(chat, { openUrl: true });
        });

        container.querySelector('#liveChatOverlay > div').addEventListener('click', stopAlarmOnInteraction);
        document.addEventListener('keydown', blockEscape);
    }

    function blockEscape(e) {
        if (e.key === 'Escape' && modalElement) {
            e.preventDefault();
            e.stopPropagation();
        }
    }

    /**
     * Close (X) and Open Chat both mean acknowledged.
     * options.openUrl = true only when user clicks the chat link.
     */
    function acknowledgeChat(chat, options) {
        options = options || {};
        var openUrl = !!options.openUrl;

        if (isRedirecting) return;
        isRedirecting = true;

        var closeBtn = document.getElementById('liveChatCloseBtn');
        var link = document.getElementById('liveChatGoLink');
        if (closeBtn) closeBtn.disabled = true;
        if (link) {
            link.style.pointerEvents = 'none';
            link.style.opacity = '0.6';
        }

        function finishSuccess() {
            clearChatLocally(chat.chat_id, true, 'acknowledged');
            if (openUrl) {
                openChatUrl(chat);
            }
            isRedirecting = false;
        }

        function finishError(message) {
            showError(message || 'Failed to acknowledge.');
            isRedirecting = false;
            if (closeBtn) closeBtn.disabled = false;
            if (link) {
                link.style.pointerEvents = '';
                link.style.opacity = '';
            }
        }

        var notificationId = chat.id;
        if (!notificationId) {
            // No DB id — still treat as acknowledged across tabs
            finishSuccess();
            return;
        }

        fetch('/admin/live-chat-notifications/' + notificationId + '/acknowledge', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function (res) { return res.json(); })
        .then(function (data) {
            if (data.success) {
                finishSuccess();
            } else {
                finishError(data.message);
            }
        })
        .catch(function (err) {
            console.error('[LiveChat] Acknowledge failed:', err);
            finishError('Network error. Please try again.');
        });
    }

    function openChatUrl(chat) {
        if (!chat.chat_url) {
            console.error('[LiveChat] Missing chat_url. Cannot open chat.');
            showError('Chat URL is missing. Cannot open the chat.');
            return;
        }
        window.open(chat.chat_url, '_blank');
    }

    function showError(msg) {
        var el = document.getElementById('liveChatError');
        if (el) {
            el.textContent = msg;
            el.style.display = 'block';
        }
    }

    function hideModal() {
        removeModal();
    }

    function removeModal() {
        document.removeEventListener('keydown', blockEscape);
        var existing = document.getElementById('liveChatModalContainer');
        if (existing) existing.remove();
        modalElement = null;
        isRedirecting = false;
    }

    function row(label, value) {
        return '<tr><td style="font-weight:600;width:100px;">' + label + '</td><td>' + value + '</td></tr>';
    }

    function escHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.appendChild(document.createTextNode(str));
        return div.innerHTML;
    }

    // --- Boot ---
    unlockAudioOnGesture();
    initMultiTabSync();
    startPendingReconciliation();
    setTimeout(function () {
        initFcm();
        loadPendingNotifications();
    }, 2000);

})();
