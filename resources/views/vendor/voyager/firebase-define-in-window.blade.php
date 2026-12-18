@php
    $storageFirebase = config('services.firebase.storage', []);
    $chatFirebase = config('services.firebase.chat', []);
    $firebaseConfig = [
        'apiKey' => $storageFirebase['api_key'] ?? '',
        'authDomain' => $storageFirebase['auth_domain'] ?? '',
        'projectId' => $storageFirebase['project_id'] ?? '',
        'storageBucket' => $storageFirebase['storage_bucket'] ?? '',
        'messagingSenderId' => $storageFirebase['messaging_sender_id'] ?? '',
        'appId' => $storageFirebase['app_id'] ?? '',
    ];

    $firebaseConfigForNotification = [
        'apiKey' => $chatFirebase['api_key'] ?? '',
        'authDomain' => $chatFirebase['auth_domain'] ?? '',
        'projectId' => $chatFirebase['project_id'] ?? '',
        'storageBucket' => $chatFirebase['storage_bucket'] ?? '',
        'messagingSenderId' => $chatFirebase['messaging_sender_id'] ?? '',
        'appId' => $chatFirebase['app_id'] ?? '',
    ];
    $encoded = base64_encode(json_encode($firebaseConfig));
    $encodedFirebaseForNotification = base64_encode(json_encode($firebaseConfigForNotification));
@endphp

<script>
    window.firebaseConfig = JSON.parse(atob("<?php echo $encoded; ?>"));
    window.firebaseConfigForNotification = JSON.parse(atob("<?php echo $encodedFirebaseForNotification; ?>"));
</script>
