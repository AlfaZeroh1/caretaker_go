<?php
$back = t_page('receipts');
$r = one("SELECT * FROM bil_payments WHERE id = ? AND tenant_id = ? AND status <> 'reversed'", [(int)($_GET['id'] ?? 0), $t['id']]);
if (!$r) { echo ui_empty('fa-receipt', 'Receipt not found'); return; }
$title = 'Receipt ' . $r['number'];
$allocs = all("SELECT a.amount, i.number, i.period, i.kind FROM bil_allocations a JOIN bil_invoices i ON i.id = a.invoice_id WHERE a.payment_id = ?", [$r['id']]);
?>
<div class="ny-panel overflow-hidden max-w-lg print:border-0 print:shadow-none" id="rct">
  <div class="h-1.5" style="background-color:rgb(var(--ny-accent));background-image:var(--pl-check)"></div>
  <div class="p-6 text-center border-b border-dashed border-line"><div class="flex justify-center"><?= account_logo($acc, 'h-12 w-12') ?></div><p class="font-display font-extrabold text-lg mt-2"><?= e($acc['name']) ?></p><p class="text-xs text-muted">Official receipt</p>
    <p class="font-display text-4xl font-extrabold mt-4 text-emerald-700"><?= money($r['amount']) ?></p><p class="text-sm text-muted">received with thanks</p></div>
  <dl class="p-6 grid grid-cols-2 gap-y-2 text-sm"><dt class="text-muted">Receipt</dt><dd class="font-bold text-right"><?= e($r['number']) ?></dd><dt class="text-muted">From</dt><dd class="font-bold text-right"><?= e($t['name']) ?></dd><dt class="text-muted">Date</dt><dd class="font-bold text-right"><?= fdatetime($r['paid_at']) ?></dd><dt class="text-muted">Method</dt><dd class="font-bold text-right"><?= strtoupper($r['method']) ?></dd><?php if ($r['reference']): ?><dt class="text-muted">Reference</dt><dd class="font-bold text-right"><?= e($r['reference']) ?></dd><?php endif; ?>
    <?php foreach ($allocs as $a): ?><dt class="text-muted">For <?= e($a['period'] ? month_label($a['period']) : ucfirst($a['kind'])) ?></dt><dd class="text-right"><?= e($a['number']) ?> · <?= money($a['amount'], false) ?></dd><?php endforeach; ?>
    <?php if ($r['to_credit'] > 0): ?><dt class="text-muted">Kept as credit</dt><dd class="text-right"><?= money($r['to_credit'], false) ?></dd><?php endif; ?></dl>
  <?php if ($r['is_test']): ?><p class="px-6 pb-3 text-xs text-amber-700"><i class="fa-solid fa-flask"></i> Test payment — no money moved.</p><?php endif; ?>
  <p class="px-6 pb-6 text-xs text-muted text-center"><?= e($acc['receipt_footer'] ?: 'Asante!') ?></p>
</div>
<button onclick="print()" class="ny-btn-ghost mt-4 print:hidden"><i class="fa-solid fa-print"></i>Print / save as PDF</button>
