<?php

return [

    'emailjs' => [
        'service_id' => env('EMAILJS_SERVICE_ID'),
        'zoho_sign_template_id' => env('EMAILJS_ZOHO_SIGN_TEMPLATE_ID'), // legacy V5 EmailJS only
        'public_key' => env('EMAILJS_PUBLIC_KEY'),
        'private_key' => env('EMAILJS_PRIVATE_KEY'),
        'company_name' => env('EMAILJS_COMPANY_NAME', 'Print247'),
        'support_email' => env('EMAILJS_SUPPORT_EMAIL', env('MAIL_FROM_ADDRESS', '')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'zoho' => [
        'client_id' => env('ZOHO_LOGIN_CLIENT_ID'),
        'client_secret' => env('ZOHO_LOGIN_CLIENT_SECRET'),
        'redirect' => env('APP_URL').'/auth/zoho/callback',
        'oauth_client_id' => env('ZOHO_OAUTH_CLIENT_ID'),
        'oauth_client_secret' => env('ZOHO_OAUTH_CLIENT_SECRET'),
    ],

    'customer_app' => [
        'validate_url' => env('CUSTOMER_APP_VALIDATE_URL', 'https://print247-customer-portal-backend.vercel.app/api/auth/validate-token'),
        'cache_ttl_seconds' => (int) env('CUSTOMER_APP_CACHE_TTL_SECONDS', 86400),
        'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CUSTOMER_APP_ALLOWED_ORIGINS', ''))))),
        'allowed_ips' => array_values(array_filter(array_map('trim', explode(',', (string) env('CUSTOMER_APP_ALLOWED_IPS', ''))))),
    ],

    'firebase' => [
        'chat' => [
            'api_key' => env('CHAT_FIREBASE_API_KEY'),
            'auth_domain' => env('CHAT_FIREBASE_AUTH_DOMAIN'),
            'project_id' => env('CHAT_FIREBASE_PROJECT_ID'),
            'storage_bucket' => env('CHAT_FIREBASE_STORAGE_BUCKET'),
            'messaging_sender_id' => env('CHAT_FIREBASE_MESSAGING_SENDER_ID'),
            'app_id' => env('CHAT_FIREBASE_APP_ID'),
            'measurement_id' => env('CHAT_FIREBASE_MEASUREMENT_ID'),
        ],
        'storage' => [
            'api_key' => getenv('STORAGE_FIREBASE_API_KEY') ?: env('STORAGE_FIREBASE_API_KEY'),
            'auth_domain' => getenv('STORAGE_FIREBASE_AUTH_DOMAIN') ?: env('STORAGE_FIREBASE_AUTH_DOMAIN'),
            'project_id' => getenv('STORAGE_FIREBASE_PROJECT_ID') ?: env('STORAGE_FIREBASE_PROJECT_ID'),
            'storage_bucket' => getenv('STORAGE_FIREBASE_STORAGE_BUCKET') ?: env('STORAGE_FIREBASE_STORAGE_BUCKET'),
            'messaging_sender_id' => getenv('STORAGE_FIREBASE_MESSAGING_SENDER_ID') ?: env('STORAGE_FIREBASE_MESSAGING_SENDER_ID'),
            'app_id' => getenv('STORAGE_FIREBASE_APP_ID') ?: env('STORAGE_FIREBASE_APP_ID'),
            'measurement_id' => getenv('STORAGE_FIREBASE_MEASUREMENT_ID') ?: env('STORAGE_FIREBASE_MEASUREMENT_ID'),
        ],
        'live_chat' => [
            'api_key' => env('LIVE_CHAT_FIREBASE_API_KEY'),
            'auth_domain' => env('LIVE_CHAT_FIREBASE_AUTH_DOMAIN'),
            'project_id' => env('LIVE_CHAT_FIREBASE_PROJECT_ID'),
            'storage_bucket' => env('LIVE_CHAT_FIREBASE_STORAGE_BUCKET'),
            'messaging_sender_id' => env('LIVE_CHAT_FIREBASE_MESSAGING_SENDER_ID'),
            'app_id' => env('LIVE_CHAT_FIREBASE_APP_ID'),
            'measurement_id' => env('LIVE_CHAT_FIREBASE_MEASUREMENT_ID'),
            'vapid_key' => env('LIVE_CHAT_FIREBASE_VAPID_KEY'),
        ],
    ],

    'production_flow' => [
        'base_url' => env('PRODUCTION_FLOW_BASE_URL', 'https://productions-app.vercel.app/api/v1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Approval / Mobile App Notifications
    |--------------------------------------------------------------------------
    | Laravel → approval-app-print247-backend push webhook (Expo).
    */
    'approval_app' => [
        'notification_url' => env(
            'APPROVAL_APP_NOTIFICATION_URL',
            'https://approval-app-print247-backend.vercel.app/api/notifications/send'
        ),
        'api_key' => env(
            'APPROVAL_APP_API_KEY',
            '3a6fa62ac372db2021b628d460b5e571979e5ad6c89abe179879a4578edfda8d'
        ),
        // Mobile app roles: admin | manager | employee
        // Status 2 = Pending Supervisor → notify manager (+ admin always)
        // Status 3 = Pending CEO → notify admin role
        'role_pending_supervisor' => env('APPROVAL_APP_ROLE_PENDING_SUPERVISOR', 'manager'),
        'role_pending_ceo' => env('APPROVAL_APP_ROLE_PENDING_CEO', 'admin'),
    ],

    'quote_notifications' => [
        'enabled' => env('QUOTE_NOTIFICATIONS_ENABLED', false),
        'url' => env(
            'QUOTE_NOTIFICATIONS_URL',
            'https://exhibitions.print247.us/api/webhooks/erp/quote-events'
        ),
        'secret' => env('QUOTE_NOTIFICATIONS_SECRET'),
        'user_agent' => env('QUOTE_NOTIFICATIONS_USER_AGENT', 'Print247-ERP-Webhook/1.0'),
        'queue_connection' => env('QUOTE_NOTIFICATIONS_QUEUE_CONNECTION', 'database'),
        'queue' => env('QUOTE_NOTIFICATIONS_QUEUE', 'quote-notifications'),
    ],

    'cliq' => [
        'approval_secret' => env('CLIQ_APPROVAL_SECRET'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Account Mail API (configured Zoho mailbox on the mail API server)
    | See public/ACCOUNT_MAIL_API.md — POST /api/send-account-mail
    |--------------------------------------------------------------------------
    */
    'account_mail' => [
        // Same host as ZohoCliqHelper (zoho-chat-node-t3qv.vercel.app)
        'base_url' => rtrim((string) env(
            'ACCOUNT_MAIL_API_BASE_URL',
            'https://zoho-chat-node-t3qv.vercel.app'
        ), '/'),
        'timeout' => (int) env('ACCOUNT_MAIL_API_TIMEOUT', 60),
    ],

    'crm_ai' => [
        'base_url' => env('CRM_AI_BASE_URL', 'https://zoho-ai-backend.vercel.app/api'),
        'email' => env('CRM_AI_EMAIL', 'biztekapps@gmail.com'),
        'password' => env('CRM_AI_PASSWORD', 'Biztek@#$%&apps'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Zoho AI / Customer 360 (ERP proxy)
    |--------------------------------------------------------------------------
    | Prefer X-Api-Key. If empty, Customer360Controller falls back to crm_ai login token.
    */
    'zoho_ai' => [
        'url' => env('ZOHO_AI_URL', 'https://zoho-ai-backend.vercel.app'),
        'key' => env('ZOHO_AI_ERP_API_KEY', env('ZOHO_AI_API_KEY')),
    ],

    /*
    | DocuSeal e-sign. Global: api.docuseal.com / docuseal.com
    | EU: api.docuseal.eu / docuseal.eu
    */
    'docuseal' => [
        'api_key' => env('DOCUSEAL_API_KEY', 'K2WKWaPJf18gU51JLQ32Qo3PFpBkLeLhC8zpTWFmVzq'),
        'base_url' => rtrim((string) env('DOCUSEAL_BASE_URL', 'https://api.docuseal.com'), '/'),
        'app_url' => rtrim((string) env('DOCUSEAL_APP_URL', 'https://docuseal.com'), '/'),
        'webhook_secret' => env('DOCUSEAL_WEBHOOK_SECRET'),
        'timeout' => (int) env('DOCUSEAL_TIMEOUT', 60),
    ],

    'openai' => [
        'vision' => [
            'api_key' => env('OPENAI_VISION_API_KEY', 'api_key'),
        ],
    ],

];
