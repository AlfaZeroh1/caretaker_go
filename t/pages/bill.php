<?php
$back = t_page('bills');
$i = one("SELECT i.*, u.unit_no FROM bil_invoices i LEFT JOIN ppt_units u ON u.id = i.unit_id WHERE i.id = ? AND i.tenant_id = ?", [(int)($_GET['id'] ?? 0), $t['id']]);
if (!$i) { echo ui_empty('fa-file-invoice', 'Bill not found'); return; }
$title = 'Bill ' . $i['number'];
$lines = all("SELECT * FROM bil_invoice_lines WHERE invoice_id = ?", [$i['id']]);
$pays = all("SELECT a.amount, p.number, p.paid_at, p.method, p.id FROM bil_allocations a JOIN bil_payments p ON p.id = a.payment_id WHERE a.invoice_id = ? AND p.status <> 'reversed' ORDER BY p.paid_at", [$i['id']]);
$open = in_array($i['status'], ['unpaid', 'partial'], true);
?>
<div class="ny-panel overflow-hidden">
  <div class="p-5 flex items-start gap-4 border-b border-line"><div class="flex-1"><p class="text-xs text-muted"><?= $i['period'] ? month_label($i['period']) : ucfirst($i['kind']) ?> · issued <?= fdate($i['issue_date']) ?></p><p class="mt-1"><?= pill($i['status']) ?></p></div>
    <div class="text-right"><p class="text-xs text-muted"><?= $open ? 'Balance' : 'Total' ?></p><p class="font-display text-3xl font-extrabold"><?= money($open ? $i['balance'] : $i['total']) ?></p><p class="text-xs <?= $open && $i['due_date'] < date('Y-m-d') ? 'text-red-600 font-bold' : 'text-muted' ?>">Due <?= fdate($i['due_date']) ?></p></div></div>
  <table class="ny-table"><tbody><?php foreach ($lines as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= money($l['amount'], false) ?></td></tr><?php endforeach; ?></tbody>
    <tfoot><tr><td>Total</td><td class="num"><?= money($i['total'], false) ?></td></tr><tr><td class="!font-semibold">Paid</td><td class="num"><?= money($i['paid'], false) ?></td></tr></tfoot></table>
  <div class="p-4 flex flex-wrap gap-2 border-t border-line">
    <?php if ($open && feature('tenant_pay', $acc)): ?><button class="ny-btn-accent flex-1" data-pay-bill="<?= (int)$i['id'] ?>" data-no="<?= e($i['number']) ?>" data-amt="<?= e($i['balance']) ?>"><i class="fa-solid fa-mobile-screen-button"></i>Pay with M-Pesa</button>
    <?php elseif ($open): ?><p class="text-sm flex-1"><i class="fa-solid fa-circle-info text-accent mr-1"></i>To pay, <?= t_pay_hint($acc, $i['unit_no'] ?: $i['number']) ?></p><?php endif; ?>
    <a href="<?= e(url('i.php', ['t' => $i['share_token']])) ?>" target="_blank" class="ny-btn-ghost"><i class="fa-solid fa-print"></i>Print / save</a>
  </div>
</div>
<?php if ($pays): ?><div class="ny-panel mt-5 divide-y divide-line"><p class="px-4 py-3 ny-section-title"><i class="fa-solid fa-receipt"></i>Paid on this bill</p>
  <?php foreach ($pays as $pp): ?><a href="<?= e(t_page('receipt', ['id' => $pp['id']])) ?>" class="flex justify-between px-4 py-3 text-sm"><span><b><?= e($pp['number']) ?></b><span class="block text-xs text-muted"><?= fdate($pp['paid_at']) ?> · <?= strtoupper($pp['method']) ?></span></span><b><?= money($pp['amount'], false) ?></b></a><?php endforeach; ?></div><?php endif; ?>
