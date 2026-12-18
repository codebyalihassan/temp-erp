
const isSiteDataCleared = parseInt(document.getElementById("isSiteDataCleared").value)
console.log("isSiteDataCleared",isSiteDataCleared)
async function clearAllDataAndReload() {
    console.log("Clearing all site data...");

    // Clear Local Storage & Session Storage
    localStorage.clear();
    sessionStorage.clear();

    // Clear IndexedDB
    if (indexedDB.databases) {
        const databases = await indexedDB.databases();
        databases.forEach(db => indexedDB.deleteDatabase(db.name));
    }

    // Clear Cookies
    document.cookie.split(";").forEach(cookie => {
        document.cookie = cookie.replace(/^ +/, "")
            .replace(/=.*/, `=;expires=${new Date(0).toUTCString()};path=/`);
    });

    // Clear Cache Storage
    if ('caches' in window) {
        const cacheNames = await caches.keys();
        await Promise.all(cacheNames.map(name => caches.delete(name)));
    }

    // Unregister Service Workers
    if ('serviceWorker' in navigator) {
        const registrations = await navigator.serviceWorker.getRegistrations();
        await Promise.all(registrations.map(reg => reg.unregister()));
    }

    console.log("All site data cleared!");

    // Force Reloading JavaScript Files
    reloadJavaScriptFiles();
}


function reloadJavaScriptFiles() {
    // console.log("Reloading all JavaScript files...");

    // Get all script elements
    // document.querySelectorAll("script").forEach(script => {
    //     if (script.src) {  // Only reload external JS files
    //         const newScript = document.createElement("script");
    //         newScript.src = script.src.split("?")[0] + "?v=" + new Date().getTime(); // Cache busting
    //         newScript.async = script.async;
    //         newScript.defer = script.defer;
    //
    //         script.parentNode.replaceChild(newScript, script); // Replace the old script with new one
    //     }
    // });

    // console.log("JavaScript files reloaded!");

    // Hard reload the page to ensure everything is refreshed
    setTimeout(async () => {
        await userSiteDataCleared()
    }, 1000);
}


function userSiteDataCleared() {
    $.ajax({
        url: `/admin/user-site-data-cleared`,
        type: 'post',
        headers: {
            'X-CSRF-TOKEN': csrfToken
        },
        success: function (response) {
            location.reload(true);
        },
        error: function (xhr, status, error) {}
    });
}

if(isSiteDataCleared === 0) {
    clearAllDataAndReload();
}
