<?php
$st = (string)($_GET['status'] ?? ''); $per = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['period'] ?? '')) ? $_GET['period'] : '';
$w = ['1=1']; $p = [];
if (in_array($st, ['unpaid', 'paid', 'void'], true)) { $w[] = 'i.status = ?'; $p[] = $st; }
if ($st === 'overdue') $w[] = "i.status = 'unpaid' AND i.due_date < CURDATE()";
if ($per) { $w[] = 'i.period = ?'; $p[] = $per; }
$where = implode(' AND ', $w);
$sum = one("SELECT COUNT(*) n, COALESCE(SUM(i.amount),0) amt, COALESCE(SUM(i.paid),0) paid FROM az_plan_invoices i WHERE $where AND i.status <> 'void'", $p);
[$lim, $off, $pager] = ui_paginate((int)val("SELECT COUNT(*) FROM az_plan_invoices i WHERE $where", $p), 30);
$rows = all("SELECT i.*, a.name acc, a.code FROM az_plan_invoices i JOIN acc_accounts a ON a.id = i.account_id WHERE $where ORDER BY i.created_at DESC LIMIT $lim OFFSET $off", $p);
$subtitle = num($sum['n']) . ' invoices · ' . money($sum['amt']) . ' billed · ' . money($sum['paid']) . ' paid';
$api = fn($r) => e(url('azania/api.php', ['r' => $r]));
$actions = '<button class="ny-btn-ghost" data-action="' . $api('enforce-run') . '" data-confirm="Run the daily check now? Overdue accounts become past due, and those past the grace days move to Free."><i class="fa-solid fa-shield-halved"></i>Run overdue check</button><button class="ny-btn-accent" data-modal-open="#m-run"><i class="fa-solid fa-bolt"></i>Billing run</button>';
echo ui_filter_open(); ?>
  <?= ui_field('Status', ui_select('status', ui_kv_options(['unpaid' => 'Unpaid', 'overdue' => 'Overdue', 'paid' => 'Paid', 'void' => 'Void'], $st, 'Any'))) ?>
  <?= ui_field('Month', ui_input('period', $per, 'month')) ?>
<?= ui_filter_close() ?>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>Invoice</th><th>Account</th><th>Month</th><th class="num">Houses × price</th><th>Due</th><th>Status</th><th class="num">Amount</th></tr></thead><tbody>
<?php foreach ($rows as $i): ?><tr data-href="<?= e(az_page('account', ['id' => $i['account_id']])) ?>"><td><b class="text-sm"><?= e($i['number']) ?></b></td><td class="text-sm"><?= e($i['acc']) ?><span class="block text-xs text-muted"><?= e($i['code']) ?></span></td><td class="text-sm"><?= month_label($i['period']) ?><?= $i['prorate_factor'] < 1 ? '<span class="block text-[11px] text-muted">' . round($i['prorate_factor'] * 100) . '% of month</span>' : '' ?></td>
  <td class="num text-sm"><?= (int)$i['active_units'] ?> × <?= money($i['unit_price'], false) ?></td><td class="text-xs <?= $i['status'] === 'unpaid' && $i['due_date'] < date('Y-m-d') ? 'text-red-600 font-bold' : '' ?>"><?= fdate($i['due_date']) ?></td><td><?= pill($i['status']) ?></td><td class="num font-bold"><?= money($i['amount'], false) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-file-invoice-dollar', 'No invoices') ?><?= $pager ?></div>
<?= ui_modal('m-run', 'Premium billing run', '<p class="text-sm">Creates one invoice per paying Premium account for the month: <b>let houses × ' . money(az_price()) . '</b>. Accounts already invoiced for that month are skipped, so it\'s safe to run twice. The cron job does this automatically on the 1st.</p>' . ui_field('Month', ui_input('period', date('Y-m'), 'month', 'required')), url('azania/api.php', ['r' => 'invoice-run']), 'Run billing', 'max-w-md', 'fa-bolt') ?>
