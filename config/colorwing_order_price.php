<?php

return [
    /*
    | ColorWing API (/api/colorwing/*).
    | Authorization: Bearer <COLORWING_ORDER_PRICE_TOKEN>
    | order-price also requires Origin, Referer, or X-Portal-Origin = portal.colorwing.com
    */
    'token' => env('COLORWING_ORDER_PRICE_TOKEN', '52792007a8383bd63817ab80376bc092d5a6a865e9622bfb'),
    'allowed_host' => 'portal.colorwing.com',
    'portal_api' => env('COLORWING_PORTAL_API_URL', 'https://portal.colorwing.com/api'),
];
