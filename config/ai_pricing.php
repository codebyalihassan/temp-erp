<?php

return [
    'predict_tiers_url' => env('AI_PRICIING_HOST').'/predict-tiers',
    'timeout' => (int) env('AI_PRICING_TIMEOUT', 30),
    'predict_pouch_price_url' => env('AI_PRICIING_HOST').'/predict-pouch-price',
    'secret_key' => env('AI_PRICING_SECRET_KEY'),
    // v2 updated model (Bearer auth) — separate from legacy X-ERP-Secret-Key flow
    'v2_predict_tiers_url' => env('AI_PRICING_V2_HOST', 'http://141.145.150.51').'/predict-tiers',
    'estimation_recommend_url' => env('AI_PRICING_V2_HOST', 'http://141.145.150.51').'/estimation-ai/recommend',
    'estimation_model' => env('AI_ESTIMATION_MODEL', 'estimation_5'),
    'v2_bearer_token' => env('AI_PRICING_V2_BEARER_TOKEN', 'aip_live_HtWpaBYbMv-aoE_CnmS1NSHk2M4menZqCXkeMHt8_8k'),
];
