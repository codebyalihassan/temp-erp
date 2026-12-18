<?php

return [
    'api_base_url' => env('ZOHO_CLIQ_API_BASE_URL', 'https://cliq.zoho.com/api/v2'),
    'users_endpoint' => env('ZOHO_CLIQ_USERS_ENDPOINT', '/users'),
    'users_per_page' => (int) env('ZOHO_CLIQ_USERS_PER_PAGE', 100),
    'request_timeout' => (int) env('ZOHO_CLIQ_REQUEST_TIMEOUT', 60),
    'approval_function_name' => env('CLIQ_APPROVAL_FUNCTION_NAME', 'ERPManagerApprovals'),
    'approval_function_owner' => env('CLIQ_APPROVAL_FUNCTION_OWNER', 'linda.james@print247.us'),
];
