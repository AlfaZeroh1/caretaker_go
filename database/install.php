<?php
/**
 * Caretaker Go installer (command line):
 *   php database/install.php                 create tables + Azania owner + demo accounts
 *   php database/install.php --fresh         drop the database first (DELETES EVERYTHING)
 *   php database/install.php --no-demo --admin-email=you@x.co.ke --admin-pass='Secret123!'
 */
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Run from the command line.'); }
define('NY_APP', 'cli');
require __DIR__ . '/../core/bootstrap.php';
$args = $argv ?? [];
$opt = function (string $k, ?string $d = null) use ($args) { foreach ($args as $a) if (str_starts_with($a, "--$k=")) return substr($a, strlen($k) + 3); return $d; };
$c = config('db');
$pdo = new PDO("mysql:host={$c['host']};port={$c['port']};charset=utf8mb4", $c['user'], $c['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
if (in_array('--fresh', $args, true)) { $pdo->exec("DROP DATABASE IF EXISTS `{$c['name']}`"); echo "• dropped {$c['name']}\n"; }
$pdo->exec("CREATE DATABASE IF NOT EXISTS `{$c['name']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$pdo->exec("USE `{$c['name']}`");
if ($pdo->query("SHOW TABLES LIKE 'acc_accounts'")->fetch()) { echo "Tables already exist. Use --fresh to start over (this deletes all data).\n"; exit(1); }
$sql = preg_replace('/^\s*--.*$/m', '', file_get_contents(__DIR__ . '/schema.sql')); $n = 0;
foreach (preg_split('/;\s*\n/', $sql) as $stmt) { if (trim($stmt) === '') continue; $pdo->exec($stmt); $n++; }
echo "• schema: $n statements\n";
foreach (AZ_DEFAULTS as $k => [$v, $label, $grp]) q("INSERT INTO az_settings (skey, svalue, label, grp, updated_at) VALUES (?, ?, ?, ?, NOW())", [$k, $v, $label, $grp]);
$email = strtolower($opt('admin-email', 'owner@caretakergo.co.ke')); $pass = $opt('admin-pass', 'Azania@2026');
insert('az_admins', ['name' => $opt('admin-name', 'Azania Owner'), 'email' => $email, 'password_hash' => password_hash($pass, PASSWORD_DEFAULT), 'role' => 'owner']);
echo "• Azania owner: $email / $pass  (sign in at /azania/)\n";
if (!in_array('--no-demo', $args, true)) require __DIR__ . '/demo_seed.php';
echo "✔ Caretaker Go database ready.\n";
