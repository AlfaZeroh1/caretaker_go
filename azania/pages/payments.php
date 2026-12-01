<?php
$test = (string)($_GET['test'] ?? '');
$w = $test === '1' ? 'p.is_test = 1' : ($test === '0' ? 'p.is_test = 0' : '1=1');
$tot = one("SELECT COUNT(*) n, COALESCE(SUM(amount),0) s FROM az_plan_payments p WHERE $w");
[$lim, $off, $pager] = ui_paginate((int)$tot['n'], 40);
$rows = all("SELECT p.*, a.name acc, a.code, i.number inv, ad.name by_name FROM az_plan_payments p JOIN acc_accounts a ON a.id = p.account_id LEFT JOIN az_plan_invoices i ON i.id = p.invoice_id LEFT JOIN az_admins ad ON ad.id = p.recorded_by WHERE $w ORDER BY p.paid_at DESC LIMIT $lim OFFSET $off");
$subtitle = num($tot['n']) . ' payments · ' . money($tot['s']);
echo ui_tabs(['' => ['All'], '0' => ['Real money'], '1' => ['Test']], $test, 'test'); ?>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>When</th><th>Account</th><th>Invoice</th><th>Method</th><th>Reference</th><th class="num">Amount</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr data-href="<?= e(az_page('account', ['id' => $r['account_id']])) ?>"><td class="text-xs"><?= fdatetime($r['paid_at']) ?></td><td class="text-sm"><b><?= e($r['acc']) ?></b><span class="block text-xs text-muted"><?= e($r['code']) ?></span></td><td class="text-sm"><?= e($r['inv'] ?? '—') ?></td><td class="text-sm"><?= strtoupper($r['method']) ?><?= $r['by_name'] ? '<span class="block text-[11px] text-muted">by ' . e($r['by_name']) . '</span>' : '' ?></td><td class="text-sm"><?= e($r['reference']) ?> <?= $r['is_test'] ? pill('test', 'Test', 'amber') : '' ?></td><td class="num font-bold text-emerald-700"><?= money($r['amount'], false) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-sack-dollar', 'No payments yet') ?><?= $pager ?></div>
