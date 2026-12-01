<?php
/**
 * Scheduled jobs. Run every day (e.g. 06:10) from the server's crontab:
 *   10 6 * * *  php /var/www/nyatta-ploti/cron.php >> /var/www/nyatta-ploti/storage/logs/cron.log 2>&1
 * or over HTTP:  curl -s "https://yourdomain/cron.php?token=YOUR_CRON_TOKEN"
 *
 *  • 1st of the month: Premium billing run (let houses × price per account)
 *  • daily: overdue Premium invoices → past due → Free after the grace days; ended trials/gifts → Free
 *  • per account (Premium): bills go out on its invoice day, late fees after its grace days
 */
define('NY_APP', 'cli');
require __DIR__ . '/core/bootstrap.php';
if (PHP_SAPI !== 'cli' && !hash_equals((string)config('cron_token'), (string)($_GET['token'] ?? ''))) { http_response_code(403); exit('Forbidden'); }
if (PHP_SAPI !== 'cli') header('Content-Type: text/plain');
$log = fn(string $m) => print(date('Y-m-d H:i:s') . "  $m\n");
$force = in_array('--billing', $argv ?? [], true);

if (date('j') === '1' || $force) { $r = plan_billing_run(); $log('Premium billing: ' . count($r['created']) . ' invoices, ' . $r['skipped'] . ' skipped'); }
$r = plan_enforce(); $log("Plan check: {$r['past_due']} past due, {$r['lapsed']} lapsed");

foreach (all("SELECT * FROM acc_accounts WHERE status = 'active'") as $a) {
    try {
        as_account((int)$a['id'], function () use ($a, $log) {
            $acc = account((int)$a['id'], true);
            if (!is_premium($acc)) return;
            if ((int)date('j') === min(28, max(1, (int)$acc['invoice_day']))) { $b = bill_month(date('Y-m')); if ($b['created']) $log("{$acc['code']}: billed " . count($b['created']) . ' tenants'); }
            $n = apply_late_fees(); if ($n) $log("{$acc['code']}: $n late fees");
        });
    } catch (Throwable $e) { $log("{$a['code']}: ERROR " . $e->getMessage()); }
}
q("DELETE FROM sys_rate_limits WHERE window_ends < DATE_SUB(NOW(), INTERVAL 1 DAY)");
$log('done');
