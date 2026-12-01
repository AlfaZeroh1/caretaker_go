<?php
$i = one("SELECT i.*, t.name, t.phone, t.email, u.unit_no FROM bil_invoices i JOIN ppt_tenants t ON t.id = i.tenant_id LEFT JOIN ppt_units u ON u.id = i.unit_id WHERE i.id = ? AND i.account_id = ?", [(int)($_GET['id'] ?? 0), $acc['id']]);
if (!$i) { echo '<div class="ny-panel">' . ui_empty('fa-file-invoice', 'Bill not found') . '</div>'; return; }
$lines = all("SELECT * FROM bil_invoice_lines WHERE invoice_id = ?", [$i['id']]);
$allocs = all("SELECT a.amount, p.* FROM bil_allocations a JOIN bil_payments p ON p.id = a.payment_id WHERE a.invoice_id = ? AND p.status <> 'reversed' ORDER BY p.paid_at", [$i['id']]);
$share = abs_url('i.php', ['t' => $i['share_token']]);
$wa = 'https://wa.me/' . ltrim($i['phone'], '+') . '?text=' . rawurlencode('Hello ' . strtok($i['name'], ' ') . ', here is your bill ' . $i['number'] . ' from ' . $acc['name'] . ' for ' . money($i['balance']) . ', due ' . fdate($i['due_date']) . ': ' . $share);
$title = 'Bill ' . $i['number']; $subtitle = e($i['name']) . ($i['unit_no'] ? ' · House ' . e($i['unit_no']) : '') . ' · ' . pill($i['status']);
$crumbs = [['Bills', page('bills', ['period' => $i['period'] ?: substr($i['issue_date'], 0, 7)])]];
$open = in_array($i['status'], ['unpaid', 'partial'], true);
$actions = '<a class="ny-btn-ghost" target="_blank" href="' . e($share) . '"><i class="fa-solid fa-print"></i>Print</a><a class="ny-btn-ghost" target="_blank" href="' . e($wa) . '"><i class="fa-brands fa-whatsapp"></i>WhatsApp</a>'
    . ($open ? premium_button('reminders', 'Send SMS', 'fa-comment-sms', 'data-action="' . e(url('app/api.php', ['r' => 'bill-send'])) . '" data-payload=\'{"id":' . (int)$i['id'] . '}\' data-no-reload') . '<a class="ny-btn-accent" href="' . e(page('payments', ['new' => 1, 'tenant' => $i['tenant_id'], 'bill' => $i['id']])) . '"><i class="fa-solid fa-money-bill-wave"></i>Record payment</a>' : '');
?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_330px] gap-6 items-start">
  <div class="ny-panel overflow-hidden">
    <div class="p-6 flex flex-wrap items-start gap-4 border-b border-line">
      <?= account_logo($acc, 'h-12 w-12') ?><div class="flex-1 min-w-0"><p class="font-display font-extrabold text-lg"><?= e($acc['name']) ?></p><p class="text-xs text-muted"><?= e($acc['slogan'] ?? '') ?></p></div>
      <div class="text-right"><p class="text-xs text-muted">Balance</p><p class="font-display text-3xl font-extrabold <?= $i['balance'] > 0 ? '' : 'text-emerald-600' ?>"><?= money($i['balance']) ?></p><p class="text-xs <?= $open && $i['due_date'] < date('Y-m-d') ? 'text-red-600 font-bold' : 'text-muted' ?>">Due <?= fdate($i['due_date']) ?></p></div>
    </div>
    <table class="ny-table"><thead><tr><th>Item</th><th class="num">Amount</th></tr></thead><tbody>
      <?php foreach ($lines as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= money($l['amount'], false) ?></td></tr><?php endforeach; ?>
    </tbody><tfoot><tr><td>Total</td><td class="num"><?= money($i['total']) ?></td></tr><tr><td class="!font-semibold text-emerald-700">Paid</td><td class="num text-emerald-700"><?= money($i['paid']) ?></td></tr></tfoot></table>
    <?php if ($acc['mpesa_number']): ?><p class="px-6 py-4 text-sm bg-surface2/50"><i class="fa-solid fa-mobile-screen-button text-accent mr-1"></i>Pay via M-Pesa <?= $acc['mpesa_type'] === 'till' ? 'till' : 'paybill' ?> <b><?= e($acc['mpesa_number']) ?></b><?= $acc['mpesa_type'] === 'paybill' ? ', account <b>' . e($i['unit_no'] ?: $i['number']) . '</b>' : '' ?></p><?php endif; ?>
    <?php if ($i['status'] === 'void'): ?><p class="px-6 py-3 text-sm text-red-700 bg-red-50 dark:bg-red-950/30">Cancelled: <?= e($i['void_reason']) ?></p><?php endif; ?>
  </div>
  <div class="space-y-5">
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-money-bill-wave"></i>Payments on this bill</h3>
      <?php foreach ($allocs as $a): ?><a href="<?= e(page('payment', ['id' => $a['id']])) ?>" class="flex justify-between text-sm py-2 border-b border-line last:border-0 hover:text-accent"><span><b><?= e($a['number']) ?></b><span class="block text-xs text-muted"><?= fdate($a['paid_at']) ?> · <?= strtoupper($a['method']) ?></span></span><b><?= money($a['amount'], false) ?></b></a><?php endforeach; if (!$allocs) echo '<p class="text-sm text-muted">Nothing paid yet.</p>'; ?></div>
    <div class="ny-panel p-5 text-sm space-y-1.5"><h3 class="ny-section-title mb-2"><i class="fa-solid fa-share-nodes"></i>Share</h3><p class="text-muted text-xs">Anyone with this link can see the bill (no login needed).</p><input class="ny-input !text-xs" readonly value="<?= e($share) ?>" onclick="this.select()">
      <p class="text-xs text-muted pt-1"><?= $i['sent_at'] ? 'Sent by SMS ' . time_ago($i['sent_at']) : 'Not sent by SMS' ?></p></div>
    <?php if ($open && (float)$i['paid'] == 0 && can_manage()): ?><button class="ny-btn-ghost w-full !text-red-600" data-action="<?= e(url('app/api.php', ['r' => 'bill-void'])) ?>" data-payload='{"id":<?= (int)$i['id'] ?>}' data-prompt="Why are you cancelling this bill?"><i class="fa-solid fa-ban"></i>Cancel this bill</button><?php endif; ?>
  </div>
</div>
