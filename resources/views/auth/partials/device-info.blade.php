<input type="hidden" name="device_payload" id="device_payload" value="">

<script>
(function () {
    var STORAGE_KEY = 'erp_device_uuid';
    var payloadInput = document.getElementById('device_payload');
    var loginForm = document.getElementById('loginForm');

    function generateUuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        if (window.crypto && window.crypto.getRandomValues) {
            var bytes = new Uint8Array(16);
            window.crypto.getRandomValues(bytes);
            bytes[6] = (bytes[6] & 0x0f) | 0x40;
            bytes[8] = (bytes[8] & 0x3f) | 0x80;
            var hex = [];
            for (var i = 0; i < bytes.length; i++) {
                hex.push(('0' + bytes[i].toString(16)).slice(-2));
            }
            return (
                hex.slice(0, 4).join('') + '-' +
                hex.slice(4, 6).join('') + '-' +
                hex.slice(6, 8).join('') + '-' +
                hex.slice(8, 10).join('') + '-' +
                hex.slice(10, 16).join('')
            );
        }

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            var r = (Math.random() * 16) | 0;
            var v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    function getOrCreateDeviceUuid() {
        try {
            var existing = localStorage.getItem(STORAGE_KEY);
            if (existing && /^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i.test(existing)) {
                return existing;
            }
            var created = generateUuid();
            localStorage.setItem(STORAGE_KEY, created);
            return created;
        } catch (e) {
            return generateUuid();
        }
    }

    function storageAvailable(type) {
        try {
            var storage = window[type];
            var key = '__erp_storage_test__';
            storage.setItem(key, '1');
            storage.removeItem(key);
            return true;
        } catch (e) {
            return false;
        }
    }

    function parseBrowser(ua) {
        var name = 'Unknown';
        var version = '';
        var match;

        if ((match = ua.match(/Edg\/([0-9.]+)/))) {
            name = 'Edge';
            version = match[1];
        } else if ((match = ua.match(/Chrome\/([0-9.]+)/))) {
            name = 'Chrome';
            version = match[1];
        } else if ((match = ua.match(/Firefox\/([0-9.]+)/))) {
            name = 'Firefox';
            version = match[1];
        } else if ((match = ua.match(/Version\/([0-9.]+).*Safari/))) {
            name = 'Safari';
            version = match[1];
        } else if ((match = ua.match(/MSIE\s([0-9.]+)/)) || (match = ua.match(/Trident\/.*rv:([0-9.]+)/))) {
            name = 'IE';
            version = match[1];
        }

        return { name: name, version: version };
    }

    function parseOs(platform, ua) {
        var osName = platform || '';
        var osVersion = '';

        if (/Windows NT 10\.0/i.test(ua)) {
            osName = 'Windows';
            osVersion = '10/11';
        } else if (/Windows NT 6\.3/i.test(ua)) {
            osName = 'Windows';
            osVersion = '8.1';
        } else if (/Mac OS X ([0-9_]+)/i.test(ua)) {
            osName = 'macOS';
            osVersion = (ua.match(/Mac OS X ([0-9_]+)/i) || [])[1] || '';
            osVersion = osVersion.replace(/_/g, '.');
        } else if (/Android ([0-9.]+)/i.test(ua)) {
            osName = 'Android';
            osVersion = (ua.match(/Android ([0-9.]+)/i) || [])[1] || '';
        } else if (/iPhone|iPad|iPod/i.test(ua)) {
            osName = 'iOS';
            osVersion = ((ua.match(/OS ([0-9_]+)/i) || [])[1] || '').replace(/_/g, '.');
        } else if (/Linux/i.test(platform || ua)) {
            osName = 'Linux';
        }

        return { name: osName || null, version: osVersion || null };
    }

    function collectWebGl() {
        var result = {
            webgl_available: false,
            webgl_renderer: null,
            webgl_vendor: null
        };

        try {
            var canvas = document.createElement('canvas');
            var gl = canvas.getContext('webgl') || canvas.getContext('experimental-webgl');
            if (!gl) {
                return result;
            }
            result.webgl_available = true;
            var debugInfo = gl.getExtension('WEBGL_debug_renderer_info');
            if (debugInfo) {
                result.webgl_vendor = gl.getParameter(debugInfo.UNMASKED_VENDOR_WEBGL) || null;
                result.webgl_renderer = gl.getParameter(debugInfo.UNMASKED_RENDERER_WEBGL) || null;
            }
        } catch (e) {}

        return result;
    }

    function collectDeviceInfoSync() {
        var ua = navigator.userAgent || '';
        var browser = parseBrowser(ua);
        var os = parseOs(navigator.platform || '', ua);
        var webgl = collectWebGl();
        var uaData = navigator.userAgentData || null;
        var brands = null;
        var mobile = null;

        if (uaData) {
            brands = uaData.brands || null;
            mobile = typeof uaData.mobile === 'boolean' ? uaData.mobile : null;
        }

        return {
            erp_device_uuid: getOrCreateDeviceUuid(),
            browser_name: browser.name,
            browser_version: browser.version || null,
            user_agent: ua || null,
            user_agent_data: uaData ? {
                mobile: uaData.mobile,
                platform: uaData.platform || null,
                brands: uaData.brands || null
            } : null,
            user_agent_brands: brands,
            user_agent_mobile: mobile,
            os_name: os.name,
            os_version: os.version,
            platform: navigator.platform || null,
            architecture: null,
            hardware_concurrency: navigator.hardwareConcurrency || null,
            device_memory: navigator.deviceMemory || null,
            max_touch_points: navigator.maxTouchPoints || null,
            screen_width: window.screen ? screen.width : null,
            screen_height: window.screen ? screen.height : null,
            screen_avail_width: window.screen ? screen.availWidth : null,
            screen_avail_height: window.screen ? screen.availHeight : null,
            screen_color_depth: window.screen ? screen.colorDepth : null,
            screen_pixel_depth: window.screen ? screen.pixelDepth : null,
            device_pixel_ratio: window.devicePixelRatio || null,
            language: navigator.language || null,
            languages: navigator.languages ? Array.prototype.slice.call(navigator.languages) : null,
            timezone: (Intl.DateTimeFormat && Intl.DateTimeFormat().resolvedOptions)
                ? (Intl.DateTimeFormat().resolvedOptions().timeZone || null)
                : null,
            timezone_offset: new Date().getTimezoneOffset(),
            cookie_enabled: typeof navigator.cookieEnabled === 'boolean' ? navigator.cookieEnabled : null,
            online_status: typeof navigator.onLine === 'boolean' ? navigator.onLine : null,
            do_not_track: navigator.doNotTrack || window.doNotTrack || navigator.msDoNotTrack || null,
            touch_support: ('ontouchstart' in window) || (navigator.maxTouchPoints > 0),
            pdf_viewer_enabled: navigator.pdfViewerEnabled === true ? true : (navigator.pdfViewerEnabled === false ? false : null),
            local_storage_available: storageAvailable('localStorage'),
            session_storage_available: storageAvailable('sessionStorage'),
            webgl_available: webgl.webgl_available,
            webgl_renderer: webgl.webgl_renderer,
            webgl_vendor: webgl.webgl_vendor
        };
    }

    function enrichHighEntropyHints(info) {
        if (!navigator.userAgentData || typeof navigator.userAgentData.getHighEntropyValues !== 'function') {
            return Promise.resolve(info);
        }

        return navigator.userAgentData.getHighEntropyValues([
            'architecture',
            'model',
            'platform',
            'platformVersion',
            'uaFullVersion',
            'bitness',
            'fullVersionList'
        ]).then(function (hints) {
            if (!hints) {
                return info;
            }

            info.architecture = hints.architecture || info.architecture;
            if (hints.platform) {
                info.platform = hints.platform;
            }
            if (hints.platformVersion) {
                info.os_version = hints.platformVersion;
            }
            if (hints.uaFullVersion) {
                info.browser_version = hints.uaFullVersion;
            }
            if (hints.fullVersionList) {
                info.user_agent_brands = hints.fullVersionList;
            }
            info.user_agent_data = Object.assign({}, info.user_agent_data || {}, {
                architecture: hints.architecture || null,
                model: hints.model || null,
                platform: hints.platform || null,
                platformVersion: hints.platformVersion || null,
                uaFullVersion: hints.uaFullVersion || null,
                bitness: hints.bitness || null,
                fullVersionList: hints.fullVersionList || null
            });

            return info;
        }).catch(function () {
            return info;
        });
    }

    function setPayload(info) {
        if (payloadInput) {
            payloadInput.value = JSON.stringify(info || {});
        }
        window.__erpDeviceInfo = info || {};
        return info;
    }

    function collectDeviceInfo() {
        var info = collectDeviceInfoSync();
        setPayload(info);
        return enrichHighEntropyHints(info).then(setPayload);
    }

    window.getErpDevicePayload = function () {
        return window.__erpDeviceInfo || collectDeviceInfoSync();
    };

    window.refreshErpDevicePayload = collectDeviceInfo;

    document.addEventListener('DOMContentLoaded', function () {
        collectDeviceInfo();

        if (loginForm) {
            loginForm.addEventListener('submit', function () {
                setPayload(window.getErpDevicePayload());
            });
        }

        // Zoho click is handled in login.blade.php (location + prepare, no wait).
    });
})();
</script>
