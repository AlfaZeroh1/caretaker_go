<?php
/** Nyatta Ploti configuration. Copy to config.php and fill in. */
return [
    'app' => [
        'name'      => 'Nyatta Ploti',
        'url'       => 'http://localhost/nyatta-ploti',   // full public URL, no trailing slash (links in emails/SMS)
        'base_path' => null,                              // null = auto-detect sub-folder; or e.g. '/nyatta-ploti'
        'env'       => 'local',                           // local | production
        'timezone'  => 'Africa/Nairobi',
        'key'       => 'change-me-32-chars-minimum-secret!!', // encrypts saved M-Pesa keys — keep it secret, never change after go-live
    ],
    'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'nyatta_ploti', 'user' => 'root', 'pass' => '', 'charset' => 'utf8mb4'],
    'uploads' => ['dir' => __DIR__ . '/../uploads', 'max_bytes' => 5 * 1024 * 1024],
    'cron_token' => 'change-me-cron-token',
    // Optional real gateways. Leave empty to keep SMS/email simulated (logged in Azania → Messages).
    'sms'  => ['provider' => '', 'username' => '', 'api_key' => '', 'sender_id' => ''],      // e.g. africastalking
    'mail' => ['from' => 'no-reply@example.com', 'from_name' => 'Nyatta Ploti'],
];
