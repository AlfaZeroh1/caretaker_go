<?php
/** Tenant portal AJAX: /t/api.php?r=action */
define('NY_APP', 'tenant');
require dirname(__DIR__) . '/core/bootstrap.php';
header('X-Content-Type-Options: nosniff');
$t = require_tenant();
$acc = trial_check(account((int)$t['account_id']));
if ($acc['status'] !== 'active') json_fail('This portal is paused. Contact your landlord.', 403);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') json_fail('Use POST.', 405);
verify_csrf();
$off = fn(string $what) => throw new RuntimeException($what . ' isn\'t switched on for this building yet.');
try {
    switch ((string)($_GET['r'] ?? '')) {
        case 'pay':
            if (!feature('tenant_pay', $acc)) $off('Paying in the portal');
            if (!rate_limit('tpay:' . $t['id'], 6, 600)) throw new RuntimeException('Please wait a few minutes before trying again.');
            $inv = one("SELECT * FROM bil_invoices WHERE id = ? AND tenant_id = ? AND status IN ('unpaid','partial')", [(int)input_int('invoice_id'), $t['id']]);
            if (!$inv) throw new RuntimeException('That bill is already paid.');
            $p = tenant_stk_pay($t, $inv, (float)input_num('amount'), (string)input('phone'));
            json_ok(['redirect' => t_page('receipt', ['id' => $p['id']])], 'Payment received — asante!');
        case 'request-create':
            if (!feature('repairs', $acc)) $off('Reporting repairs');
            if (!rate_limit('treq:' . $t['id'], 10, 3600)) throw new RuntimeException('You\'ve reported a lot today. Please call your caretaker.');
            $title = trim((string)input('title')); if (mb_strlen($title) < 3) throw new ValidationError(['title' => 'Tell us what\'s wrong.']);
            $unit = val("SELECT unit_id FROM ppt_tenancies WHERE tenant_id = ? AND status = 'active' LIMIT 1", [$t['id']]);
            $urgent = input('urgent') === '1';
            $id = insert('ops_requests', ['account_id' => $acc['id'], 'number' => next_no('request', (int)$acc['id']), 'unit_id' => $unit ?: null, 'tenant_id' => $t['id'], 'title' => mb_substr($title, 0, 160), 'details' => nullable(mb_substr((string)input('details'), 0, 3000)),
                'category' => in_array(input('category'), ['plumbing', 'electrical', 'water', 'security', 'cleaning', 'structure', 'other'], true) ? input('category') : 'other', 'priority' => $urgent ? 'urgent' : 'normal', 'source' => 'tenant_app',
                'photo_path' => save_upload('photo', 'repairs', ['image/jpeg', 'image/png', 'image/webp'], (int)$acc['id'])]);
            notify_account((int)$acc['id'], ($urgent ? 'URGENT: ' : '') . $t['name'] . ' reported: ' . $title, 'From the tenant portal', 'fa-screwdriver-wrench', page('repairs'));
            json_ok(['redirect' => t_page('request', ['id' => $id])], 'Sent to the caretaker');
        case 'request-comment':
            if (!feature('repairs', $acc)) $off('Repairs');
            $r = one("SELECT * FROM ops_requests WHERE id = ? AND tenant_id = ? AND status <> 'closed'", [(int)input_int('id'), $t['id']]);
            if (!$r) throw new RuntimeException('Not found.');
            $body = trim((string)input('body')); if ($body === '') throw new ValidationError(['body' => 'Type a message.']);
            insert('ops_request_updates', ['request_id' => $r['id'], 'author_type' => 'tenant', 'author_id' => $t['id'], 'body' => mb_substr($body, 0, 1000)]);
            notify_account((int)$acc['id'], $t['name'] . ' replied on ' . $r['number'], excerpt($body, 80), 'fa-comment', page('repairs'));
            json_ok([], 'Sent');
        case 'profile':
            $email = trim((string)input('email'));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ValidationError(['email' => 'That email doesn\'t look right.']);
            update('ppt_tenants', ['email' => $email ?: null], 'id = :id', ['id' => $t['id']]);
            json_ok([], 'Saved');
        case 'password':
            if (!password_verify((string)($_POST['current'] ?? ''), $t['portal_password_hash'])) throw new ValidationError(['current' => 'Your current password isn\'t right.']);
            $p = (string)($_POST['password'] ?? '');
            if (strlen($p) < 6) throw new ValidationError(['password' => 'Use at least 6 characters.']);
            if ($p !== ($_POST['password2'] ?? '')) throw new ValidationError(['password2' => 'The two passwords don\'t match.']);
            update('ppt_tenants', ['portal_password_hash' => password_hash($p, PASSWORD_DEFAULT)], 'id = :id', ['id' => $t['id']]);
            json_ok([], 'Password changed');
        default: json_fail('Unknown action.', 404);
    }
} catch (ValidationError $e) { json_fail($e->getMessage(), 422, $e->errors); }
catch (RuntimeException $e) { json_fail($e->getMessage(), 400); }
catch (Throwable $e) { error_log((string)$e); json_fail(config('app.env') === 'production' ? 'Something went wrong. Please try again.' : $e->getMessage(), 500); }
