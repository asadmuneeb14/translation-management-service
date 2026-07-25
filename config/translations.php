<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Export Cache
    |--------------------------------------------------------------------------
    |
    | Export responses are cached for speed. A global version counter is bumped
    | on every create/update/delete so subsequent export requests always return
    | the latest translations (never stale data).
    |
    */

    'export_cache_ttl' => (int) env('TRANSLATION_EXPORT_CACHE_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | CDN Support
    |--------------------------------------------------------------------------
    |
    | When enabled, export responses include CDN-friendly validation headers
    | (ETag / Cache-Control). Pair with your CDN purge webhook on writes.
    |
    */

    'cdn' => [
        'enabled' => (bool) env('CDN_ENABLED', false),
        'url' => env('CDN_URL'),
        'cache_control' => env('CDN_CACHE_CONTROL', 'public, max-age=0, must-revalidate'),
    ],

];
