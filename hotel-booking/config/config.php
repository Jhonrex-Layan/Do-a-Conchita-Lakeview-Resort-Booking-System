<?php
// Edit these values to match your XAMPP / hosting setup.
return [
    
'db' => [
    'host'    => getenv('DB_HOST') ?: '127.0.0.1',
    'port'    => getenv('DB_PORT') ?: 3306,
    'name'    => getenv('DB_NAME') ?: 'conchita_booking',
    'user'    => getenv('DB_USER') ?: 'root',
    'pass'    => getenv('DB_PASS') ?: '',
    'charset' => 'utf8mb4',
],

    'app' => [
        'name'     => 'Doña Conchita Hotel',
        'timezone' => 'Asia/Manila',
        'base_url' => null,         // null = detect automatically (e.g. /hotel-booking). Set manually if needed.
        'debug'    => false,        // true shows error details; keep false for demos/production
    ],
    'upload' => [
        'max_bytes'  => 5 * 1024 * 1024,                 // 5 MB
        'extensions' => ['jpg', 'jpeg', 'png'],
        'mimes'      => ['image/jpeg', 'image/png'],
        'dir'        => dirname(__DIR__) . '/storage/ids', // not publicly reachable (see storage/.htaccess)
    ],
    'accounts' => [
        'require_login_to_book' => true,    // true = guests must sign in (or register) before they can book; false = guests can book without an account
        'min_password_length'   => 8,
    ],
    'security' => [
        'max_failed_logins' => 5,
        'lockout_minutes'   => 15,
        'idle_timeout_min'  => 30,
    ],
];
