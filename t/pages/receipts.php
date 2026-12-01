<?php
$rows = all("SELECT * FROM bil_payments WHERE tenant_id = ? AND status <> 'reversed' ORDER BY paid_at DESC LIMIT 60", [$t['id']]);
?>
<div class="ny-panel divide-y divide-line overflow-hidden">
<?php foreach ($rows as $r): ?>
  <a href="<?= e(t_page('receipt', ['id' => $r['id']])) ?>" class="flex items-center gap-3 p-4 hover:bg-surface2/50"><span class="grid h-10 w-10 place-items-center rounded-md bg-emerald-50 text-emerald-700"><i class="fa-solid <?= $r['method'] === 'mpesa' ? 'fa-mobile-screen-button' : 'fa-money-bills' ?>"></i></span>
    <span class="flex-1 min-w-0"><b class="block"><?= e($r['number']) ?></b><span class="text-xs text-muted"><?= fdatetime($r['paid_at']) ?> · <?= strtoupper($r['method']) ?><?= $r['reference'] ? ' · ' . e($r['reference']) : '' ?></span></span>
    <b class="tabular-nums text-emerald-700"><?= money($r['amount'], false) ?></b></a>
<?php endforeach; if (!$rows) echo ui_empty('fa-receipt', 'No receipts yet', 'Every payment you make shows up here with a receipt.'); ?>
</div>
