<?php

declare(strict_types=1);

return [
    'app' => [
        'name' => 'اینوتیکا',
        'base_url' => 'https://example.com',
        'storage_path' => dirname(__DIR__) . '/storage',
        'timezone' => 'Asia/Tehran',
        'debug' => false,
    ],
    'database' => [
        'host' => 'localhost',
        'port' => 3306,
        'name' => 'inotica',
        'username' => 'inotica_user',
        'password' => 'CHANGE_ME',
        'charset' => 'utf8mb4',
    ],
    'session' => [
        'name' => 'inotica_session',
        'lifetime' => 7200,
    ],
];
