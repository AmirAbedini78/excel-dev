<?php
return [
    'app_name' => 'Accounting Manager 1405',
    'base_url' => 'https://your-subdomain.example.com',
    'timezone' => 'Asia/Tehran',
    'app_key' => 'CHANGE_ME_TO_RANDOM_64_CHARS',
    // AI execution plane: host_api | remote_worker | auto (see docs/ai/merge/04-HOST-API-ENGINE.md)
    'ai_engine_mode' => 'auto',
    'db' => [
        'host' => 'localhost',
        'port' => 3306,
        'database' => 'cpanel_db_name',
        'username' => 'cpanel_db_user',
        'password' => 'cpanel_db_password',
        'charset' => 'utf8mb4',
    ],
];
