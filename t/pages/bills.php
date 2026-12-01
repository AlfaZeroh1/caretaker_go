<?php
$rows = all("SELECT i.*, u.unit_no FROM bil_invoices i LEFT JOIN ppt_units u ON u.id = i.unit_id WHERE i.tenant_id = ? AND i.status <> 'void' ORDER BY i.issue_date DESC, i.id DESC LIMIT 60", [$t['id']]);
$canPay = feature('tenant_pay', $acc);
?>
<div class="ny-panel divide-y divide-line overflow-hidden">
<?php foreach ($rows as $i): $open = in_array($i['status'], ['unpaid', 'partial'], true); ?>
  <div class="flex items-center gap-3 p-4">
    <a href="<?= e(t_page('bill', ['id' => $i['id']])) ?>" class="flex-1 min-w-0"><b class="block"><?= $i['period'] ? month_label($i['period']) : ($i['kind'] === 'deposit' ? 'Deposit' : 'Bill') ?></b><span class="text-xs text-muted"><?= e($i['number']) ?> · due <?= fdate($i['due_date']) ?></span></a>
    <div class="text-right"><b class="tabular-nums"><?= money($open ? $i['balance'] : $i['total'], false) ?></b><span class="block"><?= pill($i['status']) ?></span></div>
    <?php if ($open && $canPay): ?><button class="ny-btn-accent !px-3 !py-2 text-xs" data-pay-bill="<?= (int)$i['id'] ?>" data-no="<?= e($i['number']) ?>" data-amt="<?= e($i['balance']) ?>">Pay</button><?php endif; ?>
  </div>
<?php endforeach; if (!$rows) echo ui_empty('fa-file-invoice', 'No bills yet', 'Your bills will appear here as soon as they are sent.'); ?>
</div>
<?php if (!$canPay && array_filter($rows, fn($r) => in_array($r['status'], ['unpaid', 'partial'], true))): ?><p class="text-sm text-muted mt-4"><i class="fa-solid fa-circle-info text-accent mr-1"></i>To pay, <?= t_pay_hint($acc, $tc['unit_no'] ?? null) ?></p><?php endif; ?>
