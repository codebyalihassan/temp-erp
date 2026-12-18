<?php

/*
|--------------------------------------------------------------------------
| Artwork keyword scan (Share & Proof)
|--------------------------------------------------------------------------
| Words / phrases that must be flagged when found in the artwork via OCR.
| Matching is case-insensitive and on whole words (so "thc" will NOT match
| inside "synthetic"). Add or remove entries here - nothing else to change.
*/
return [

    'keywords' => [
        'hemp',
        'thc',
        'thca',
        'cannabis',
        'canabis', // common misspelling
        'cannabis flower',
        'flower',
    ],

    // How many days an OCR result for the same file + keyword list is cached
    // (avoids paying for Google Vision on every click).
    'cache_days' => 7,

    // Upper limit of PDF pages OCR'd per scan (Vision reads 5 pages per request).
    'max_pages' => 50,

    // Characters of context shown around each hit.
    'snippet_radius' => 70,

    // Zoho Cliq channel "Keyword Flags". One message when approval scan finds a flag.
    'cliq_channel_id' => env('KEYWORD_SCAN_CLIQ_CHANNEL_ID', 'P5692462000007704004'),

    // Always mentioned on a keyword-flag Cliq message, plus whoever clicked.
    'tag_emails' => [
        'aceeli.design@print247.us',
        'sean.archer@print247.us',
        'tysonblake.design@print247.us',
    ],
];
