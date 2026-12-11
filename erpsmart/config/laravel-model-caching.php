<?php

return [
    'cache-prefix' => '',

    'enabled' => env('MODEL_CACHE_ENABLED', true),

    'use-database-keying' => env('MODEL_CACHE_USE_DATABASE_KEYING', true),

    // Prefer explicit MODEL_CACHE_STORE; otherwise follow the app cache store so
    // Redis-backed installs do not die on missing storage/framework/cache/model.
    'store' => env('MODEL_CACHE_STORE', env('CACHE_STORE', env('CACHE_DRIVER', 'model'))),
];
