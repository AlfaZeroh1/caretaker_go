<?php
/** Serves uploads. Paths look like a{account}/folder/Y/m/name.ext — only people of that account (or Azania) may read them.
 *  Account logos are public: they appear on shared bills, invites and the tenant login. */
$__app = isset($_GET['s']) && $_GET['s'] === 't' ? 'tenant' : (isset($_GET['s']) && $_GET['s'] === 'z' ? 'azania' : 'app');
define('NY_APP', $__app);
require __DIR__ . '/core/bootstrap.php';
$f = (string)($_GET['f'] ?? '');
if (!preg_match('#^a(\d+)/[a-z0-9_-]+/\d{4}/\d{2}/[A-Za-z0-9_.-]+$#', $f, $m) || str_contains($f, '..')) { http_response_code(404); exit; }
$aid = (int)$m[1];
$ok = (bool)val("SELECT 1 FROM acc_accounts WHERE id = ? AND logo_path = ?", [$aid, $f])
   || ((me()['account_id'] ?? 0) == $aid)
   || ((tenant_me()['account_id'] ?? 0) == $aid)
   || (bool)az_me();
// Sessions are separate per area, so also accept the other area cookies if present.
if (!$ok) foreach (['ploti_app' => 'user_id', 'ploti_tenant' => 'tenant_id', 'ploti_azania' => 'az_id'] as $sn => $key) {
    if ($sn === session_name() || empty($_COOKIE[$sn])) continue;
    session_write_close(); session_name($sn); session_id((string)$_COOKIE[$sn]); session_start();
    if ($key === 'az_id' && !empty($_SESSION['az_id'])) $ok = true;
    elseif ($key === 'user_id' && (int)($_SESSION['account_id'] ?? 0) === $aid) $ok = true;
    elseif ($key === 'tenant_id' && (int)($_SESSION['tenant_account_id'] ?? 0) === $aid) $ok = true;
    if ($ok) break;
}
$abs = upload_abs($f);
if (!$ok || !$abs || !is_file($abs)) { http_response_code(404); exit; }
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($abs) ?: 'application/octet-stream';
header('Content-Type: ' . $mime); header('Content-Length: ' . filesize($abs)); header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');
if (!str_starts_with($mime, 'image/')) header('Content-Disposition: attachment; filename="' . basename($abs) . '"');
readfile($abs);
