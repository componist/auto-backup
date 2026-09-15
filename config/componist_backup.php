<?php

return [
    'path' => storage_path('backups'),
    'max_backups' => 7,

    'database' => env('DB_DATABASE'),
    'username' => env('DB_USERNAME'),
    'password' => env('DB_PASSWORD'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => (int) env('DB_PORT', 3306),

    'notify_email' => env('BACKUP_NOTIFY_EMAIL'),

    'settings' => [
        'send_mail_by_success' => true,
    ],

    'backup_daily_at' => env('BACKUP_DAILY_AT', '01:00'),
];
