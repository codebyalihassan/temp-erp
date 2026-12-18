<?php

return [

    'enabled' => (bool) env('WHATSAPP_ENABLED', true),

    'provider' => env('WHATSAPP_PROVIDER', 'wabiz'),

    'wabiz' => [
        'base_url' => rtrim((string) env('WHATSAPP_BASE_URL', 'https://whatsapi.biztekapps.us'), '/'),
        'token' => env('WHATSAPP_TOKEN', ''),
        'session_name' => env('WHATSAPP_SESSION_NAME', 'mypc'),
    ],

    'group_id' => env('WHATSAPP_GROUP_ID', ''),

    'document_bot_group_id' => env('WHATSAPP_DOCUMENT_BOT_GROUP_ID', '120363431870467500@g.us'),

    'bridge_group_id' => env('WHATSAPP_BRIDGE_GROUP_ID', '120363430533616097@g.us'),

    'official' => [
        'base_url' => rtrim((string) env('OFFICIAL_WA_BASE_URL', 'https://quote-whatsapp-ai-chat.vercel.app'), '/'),
        'api_key' => env('ERP_WA_API_KEY', '18a51017df87a563c02e8829172fa0fea13ee455b3a325d7'),
        'public_url' => rtrim((string) env('OFFICIAL_WA_PUBLIC_URL', 'https://erp.print247.us'), '/'),
        'reply_numbers' => [
            '923415288798',
            '923244388131',
            '14699909878',
            '17252688276'
        ],
    ],

    'daily_sales_group_id' => env('DAILY_SALES_WHATSAPP_GROUP_ID', env('WHATSAPP_GROUP_ID', '')),

    'daily_sales_voice_to' => env('DAILY_SALES_VOICE_TO', 'Shoaib'),

    'tts_try_edge' => (bool) env('WHATSAPP_TTS_TRY_EDGE', false),

    'timeout' => (int) env('WHATSAPP_TIMEOUT', 60),

];
