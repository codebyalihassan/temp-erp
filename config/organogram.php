<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Biotech ERP organogram (live source)
    |--------------------------------------------------------------------------
    | Print247 proxies these server-side — no browser iframe / CORS.
    */
    'base_url' => rtrim(env('ORGANOGRAM_BASE_URL', 'https://erp.biotecherp.work'), '/'),
    'data_path' => env('ORGANOGRAM_DATA_PATH', '/organogram/data'),
    'photo_path' => env('ORGANOGRAM_PHOTO_PATH', '/organogram/photo'),
    'timeout' => (int) env('ORGANOGRAM_TIMEOUT', 30),
];
