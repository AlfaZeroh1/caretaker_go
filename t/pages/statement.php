<?php
if (!feature('statements', $acc)) { echo t_locked('Full statements', 'your bills and receipts are under <a class="underline font-bold" href="' . e(t_page('bills')) . '">Bills</a> and <a class="underline font-bold" href="' . e(t_page('receipts')) . '">Receipts</a>.'); return; }
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($_GET['from'] ?? '')) ? $_GET['from'] : date('Y-m-d', strtotime('-12 months'));
$opening = (float)val("SELECT COALESCE(SUM(total),0) FROM bil_invoices WHERE tenant_id = ? AND status <> 'void' AND issue_date < ?", [$t['id'], $from]) - (float)val("SELECT COALESCE(SUM(amount),0) FROM bil_payments WHERE tenant_id = ? AND status <> 'reversed' AND paid_at < ?", [$t['id'], $from]);
$rows = all("(SELECT issue_date d, CONCAT(number, ' · ', COALESCE(period, kind)) ref, total dr, 0 cr FROM bil_invoices WHERE tenant_id = ? AND status <> 'void' AND issue_date >= ?)
  UNION ALL (SELECT DATE(paid_at) d, CONCAT(number, ' · ', UPPER(method)) ref, 0 dr, amount cr FROM bil_payments WHERE tenant_id = ? AND status <> 'reversed' AND paid_at >= ?) ORDER BY d, dr DESC", [$t['id'], $from, $t['id'], $from]);
$run = $opening;
?>
<form class="flex flex-wrap gap-2 items-end mb-4 print:hidden"><input type="hidden" name="p" value="statement"><label><span class="ny-label">From</span><input type="date" name="from" value="<?= e($from) ?>" class="ny-input"></label><button class="ny-btn-ghost">Show</button><button type="button" onclick="print()" class="ny-btn-accent ml-auto"><i class="fa-solid fa-print"></i>Print / PDF</button></form>
<div class="ny-panel overflow-hidden">
  <div class="p-5 flex items-center gap-3 border-b border-line"><?= account_logo($acc, 'h-10 w-10') ?><div><b><?= e($acc['name']) ?></b><p class="text-xs text-muted">Statement for <?= e($t['name']) ?><?= $tc ? ' · House ' . e($tc['unit_no']) : '' ?> · from <?= fdate($from) ?></p></div></div>
  <div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>Date</th><th>Item</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Balance</th></tr></thead><tbody>
    <tr><td><?= fdate($from) ?></td><td class="text-muted">Opening balance</td><td></td><td></td><td class="num font-bold"><?= money($opening, false) ?></td></tr>
    <?php foreach ($rows as $r): $run += $r['dr'] - $r['cr']; ?><tr><td class="text-xs"><?= fdate($r['d']) ?></td><td class="text-sm"><?= e($r['ref']) ?></td><td class="num"><?= $r['dr'] > 0 ? money($r['dr'], false) : '' ?></td><td class="num text-emerald-700"><?= $r['cr'] > 0 ? money($r['cr'], false) : '' ?></td><td class="num font-bold"><?= money($run, false) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot><tr><td colspan="4">Balance now</td><td class="num"><?= money($run) ?></td></tr></tfoot></table></div>
</div>
