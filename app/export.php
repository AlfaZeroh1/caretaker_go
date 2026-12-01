<?php
/** CSV exports (Premium). /app/export.php?what=tenants|bills|payments */
define('NY_APP', 'app');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
require_user(); $acc = account();
if (!feature('exports')) { flash('info', 'Exports are part of Premium.'); redirect(page('plan')); }
$what = (string)($_GET['what'] ?? ''); $aid = (int)$acc['id'];
audit('export', 'Exported ' . $what);
match ($what) {
    'tenants' => csv_download('tenants-' . date('Ymd') . '.csv', ['Number', 'Name', 'Phone', 'Email', 'ID', 'House', 'Rent', 'Owes'], array_map(fn($r) => [$r['number'], $r['name'], $r['phone'], $r['email'], $r['id_number'], $r['unit_no'], $r['rent'], tenant_balance((int)$r['id'])],
        all("SELECT t.*, u.unit_no, tc.rent FROM ppt_tenants t LEFT JOIN ppt_tenancies tc ON tc.tenant_id = t.id AND tc.status = 'active' LEFT JOIN ppt_units u ON u.id = tc.unit_id WHERE t.account_id = ? ORDER BY t.name", [$aid]))),
    'bills' => csv_download('bills-' . ($_GET['period'] ?? date('Y-m')) . '.csv', ['Bill', 'Period', 'Tenant', 'House', 'Issued', 'Due', 'Status', 'Total', 'Paid', 'Balance'], array_map(fn($r) => [$r['number'], $r['period'], $r['name'], $r['unit_no'], $r['issue_date'], $r['due_date'], $r['status'], $r['total'], $r['paid'], $r['balance']],
        all("SELECT i.*, t.name, u.unit_no FROM bil_invoices i JOIN ppt_tenants t ON t.id = i.tenant_id LEFT JOIN ppt_units u ON u.id = i.unit_id WHERE i.account_id = ? AND i.period = ? ORDER BY u.unit_no", [$aid, (string)($_GET['period'] ?? date('Y-m'))]))),
    'payments' => csv_download('payments-' . date('Ymd') . '.csv', ['Receipt', 'Paid at', 'Tenant', 'Method', 'Reference', 'Amount', 'Status'], array_map(fn($r) => [$r['number'], $r['paid_at'], $r['name'] ?: $r['payer_name'], $r['method'], $r['reference'], $r['amount'], $r['status']],
        all("SELECT p.*, t.name FROM bil_payments p LEFT JOIN ppt_tenants t ON t.id = p.tenant_id WHERE p.account_id = ? AND DATE(p.paid_at) BETWEEN ? AND ? ORDER BY p.paid_at", [$aid, input_date('from', date('Y-01-01')), input_date('to', date('Y-m-d'))]))),
    default => redirect(page('home')),
};
