<?php
/** Caretaker Go configuration. Copy to config.php and fill in. */
return [
    'app' => [
        'name'      => 'Caretaker Go',
        'url'       => 'https://bisoftlive.duckdns.org/nyatta-ploti',   // full public URL, no trailing slash (links in emails/SMS)
        'base_path' => '/nyatta-ploti',                              // null = auto-detect sub-folder; or e.g. '/nyatta-ploti'
        'env'       => 'production',                           // local | production
        'timezone'  => 'Africa/Nairobi',
        'key'       => '3fUwVAZGKnljPWPVsV4F8hUkxDBcasRngvk+nmGmqmE=', // encrypts saved M-Pesa keys — keep it secret, never change after go-live
    ],
    'db' => ['host' => '127.0.0.1', 'port' => 3306, 'name' => 'nyatta_ploti', 'user' => 'nario', 'pass' => 'nariokotome', 'charset' => 'utf8mb4'],
    'uploads' => ['dir' => __DIR__ . '/../uploads', 'max_bytes' => 5 * 1024 * 1024],
    'cron_token' => '1216cec3c1f1f3bb414dc26d2402f6edec34768e1d2307e2d41609f2e52aecc2',
    // Optional real gateways. Leave empty to keep SMS/email simulated (logged in Azania → Messages).
    'sms'  => ['provider' => '', 'username' => '', 'api_key' => '', 'sender_id' => ''],      // e.g. africastalking
    'mail' => ['from' => 'no-reply@example.com', 'from_name' => 'Caretaker Go'],
];
