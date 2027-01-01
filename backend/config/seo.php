<?php

return [
    'submit_token' => env('GSC_SUBMIT_TOKEN'),
    'live' => env('SEO_LIVE', false),
    'origin' => env('SEO_ORIGIN', 'https://meritlives.com'),
    'site' => env('SEARCH_CONSOLE_PROPERTY'),
    'property' => env('GA4_PROPERTY'),
    'token' => env('GOOGLE_REPORT_TOKEN'),
    'oauth_connection' => env('GOOGLE_OAUTH_ENABLED', true),
    'key' => env('GOOGLE_PERFORMANCE_KEY'),
];
