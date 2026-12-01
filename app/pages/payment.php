<?php
$p = one("SELECT p.*, t.name, t.phone, u.unit_no FROM bil_payments p LEFT JOIN ppt_tenants t ON t.id = p.tenant_id LEFT JOIN ppt_tenancies tc ON tc.tenant_id = t.id AND tc.status = 'active' LEFT JOIN ppt_units u ON u.id = tc.unit_id WHERE p.id = ? AND p.account_id = ?", [(int)($_GET['id'] ?? 0), $acc['id']]);
if (!$p) { echo '<div class="ny-panel">' . ui_empty('fa-receipt', 'Payment not found') . '</div>'; return; }
$allocs = all("SELECT a.amount, i.* FROM bil_allocations a JOIN bil_invoices i ON i.id = a.invoice_id WHERE a.payment_id = ?", [$p['id']]);
$title = 'Receipt ' . $p['number']; $subtitle = e($p['name'] ?: 'Not matched yet') . ' · ' . fdatetime($p['paid_at']) . ' · ' . pill($p['status']);
$crumbs = [['Payments', page('payments')]];
$actions = '<a class="ny-btn-ghost" target="_blank" href="' . e(page('payment', ['id' => $p['id'], 'print' => 1])) . '"><i class="fa-solid fa-print"></i>Print receipt</a>' . ($p['tenant_id'] && $p['status'] !== 'reversed' ? premium_button('reminders', 'SMS receipt', 'fa-comment-sms', 'data-action="' . e(url('app/api.php', ['r' => 'receipt-send'])) . '" data-payload=\'{"id":' . (int)$p['id'] . '}\' data-no-reload') : '');
$receipt = '<div class="ny-doc max-w-md"><div class="grid2"><div><h1>RECEIPT</h1><p class="muted">' . e($p['number']) . '</p></div><div class="right"><b>' . e($acc['name']) . '</b><br><span class="muted">' . e($acc['phone'] ?? '') . '</span></div></div>'
  . '<p class="big" style="margin-top:14px">' . money($p['amount']) . '</p><p>Received from <b>' . e($p['name'] ?: $p['payer_name']) . '</b>' . ($p['unit_no'] ? ' · House ' . e($p['unit_no']) : '') . '<br>' . fdatetime($p['paid_at']) . ' · ' . strtoupper($p['method']) . ($p['reference'] ? ' ' . e($p['reference']) : '') . '</p>'
  . '<table><thead><tr><th>Applied to</th><th class="num">Amount</th></tr></thead><tbody>' . implode('', array_map(fn($a) => '<tr><td>' . e($a['number']) . ($a['period'] ? ' · ' . month_label($a['period']) : '') . '</td><td class="num">' . money($a['amount'], false) . '</td></tr>', $allocs))
  . ((float)$p['to_credit'] > 0 ? '<tr><td>Kept as credit</td><td class="num">' . money($p['to_credit'], false) . '</td></tr>' : '') . '</tbody></table>'
  . ($p['tenant_id'] ? '<p class="muted">Balance after this payment: <b>' . money(max(0, tenant_balance((int)$p['tenant_id']))) . '</b></p>' : '') . ($p['status'] === 'reversed' ? '<p class="stamp" style="border-color:#DC2626;color:#DC2626">REVERSED</p>' : '<p class="stamp">PAID</p>') . '<p class="muted" style="font-size:11px;margin-top:10px">' . e($acc['receipt_footer'] ?: 'Asante for paying on time.') . '</p></div>';
if (!empty($_GET['print'])) { $layout = 'print'; $title = 'Receipt ' . $p['number']; echo $receipt; return; }
?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6 items-start">
  <div><?= $receipt ?></div>
  <div class="space-y-4">
    <?php if ($p['notes']): ?><div class="ny-panel p-4 text-sm"><b>Note</b><p class="text-muted"><?= e($p['notes']) ?></p></div><?php endif; ?>
    <?php if ($p['status'] !== 'reversed' && can_manage()): ?><button class="ny-btn-ghost w-full !text-red-600" data-action="<?= e(url('app/api.php', ['r' => 'payment-reverse'])) ?>" data-payload='{"id":<?= (int)$p['id'] ?>}' data-prompt="Why reverse this payment? (e.g. bounced cheque, wrong tenant)"><i class="fa-solid fa-rotate-left"></i>Reverse payment</button><?php endif; ?>
    <?php if ($p['tenant_id']): ?><a class="ny-btn-ghost w-full" href="<?= e(page('tenant', ['id' => $p['tenant_id']])) ?>"><i class="fa-solid fa-user"></i>Open <?= e($p['name']) ?></a><?php endif; ?>
  </div>
</div>
