    @php
        $chatFirebaseConfig = [
            'apiKey' => env('CHAT_FIREBASE_API_KEY'),
            'authDomain' => env('CHAT_FIREBASE_AUTH_DOMAIN'),
            'projectId' => env('CHAT_FIREBASE_PROJECT_ID'),
            'storageBucket' => env('CHAT_FIREBASE_STORAGE_BUCKET'),
            'messagingSenderId' => env('CHAT_FIREBASE_MESSAGING_SENDER_ID'),
            'appId' => env('CHAT_FIREBASE_APP_ID'),
            'measurementId' => env('CHAT_FIREBASE_MEASUREMENT_ID'),
        ];
        $chatEncoded = base64_encode(json_encode($chatFirebaseConfig));
    @endphp

    <script>
        window.chatFirebaseConfig = JSON.parse(atob("<?php echo $chatEncoded; ?>"));
    </script>


<script src="{{ asset('assets/custom/js/firebase-messaging.js') }}?v=1"></script>
