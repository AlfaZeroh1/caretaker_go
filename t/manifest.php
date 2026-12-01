<?php
/** Per-account web app manifest so the installed tenant app carries the landlord's name and colours. */
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
$acc = account_by_code((string)($_GET['a'] ?? ''));
header('Content-Type: application/manifest+json');
$icons = [['src' => asset('img/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png'], ['src' => asset('img/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png'], ['src' => asset('img/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable']];
echo json_encode(['name' => ($acc['name'] ?? 'Tenant portal'), 'short_name' => mb_substr($acc['name'] ?? 'My home', 0, 12), 'start_url' => url('t/', $acc ? ['a' => $acc['code']] : []), 'scope' => url('t/'), 'display' => 'standalone',
    'background_color' => $acc['color_soft'] ?? '#FAF8F5', 'theme_color' => $acc['color_nav'] ?? '#111111', 'icons' => $icons], JSON_UNESCAPED_SLASHES);
