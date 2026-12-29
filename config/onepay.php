<?php

return [
    // From the 01Pay dashboard: API keys (01p_live_… or 01p_test_…) and Webhooks (whsec_…).
    'key' => env('ONEPAY_API_KEY'),
    'webhook_secret' => env('ONEPAY_WEBHOOK_SECRET'),

    'url' => env('ONEPAY_URL', 'https://app.01pay.io'),

    // The address 01Pay sends notices to: https://your-site.example/onepay/webhook. null turns the route off.
    'webhook_path' => env('ONEPAY_WEBHOOK_PATH', 'onepay/webhook'),

    // The cache store that remembers handled notices. With several servers it must be shared (redis, database).
    'cache_store' => env('ONEPAY_CACHE_STORE'),
];
