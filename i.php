<?php
/** Public bill page (shared by link / WhatsApp). No login; the 32-char token is the key. */
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
$tok = preg_replace('/[^a-f0-9]/', '', (string)($_GET['t'] ?? ''));
$i = strlen($tok) === 32 ? one("SELECT i.*, t.name, t.phone, u.unit_no, p.name property FROM bil_invoices i JOIN ppt_tenants t ON t.id = i.tenant_id LEFT JOIN ppt_units u ON u.id = i.unit_id LEFT JOIN ppt_properties p ON p.id = u.property_id WHERE i.share_token = ?", [$tok]) : null;
if (!$i) { http_response_code(404); exit('<!doctype html><meta name="viewport" content="width=device-width"><body style="font-family:sans-serif;padding:40px;text-align:center"><h2>Bill not found</h2><p>Ask your landlord for a new link.</p></body>'); }
$acc = account((int)$i['account_id']);
$lines = all("SELECT * FROM bil_invoice_lines WHERE invoice_id = ?", [$i['id']]);
$open = in_array($i['status'], ['unpaid', 'partial'], true);
$title = 'Bill ' . $i['number'];
ob_start(); ?>
<div class="min-h-screen py-8 px-4 print:p-0">
<div class="max-w-2xl mx-auto ny-panel overflow-hidden print:shadow-none print:border-0">
  <div class="h-2" style="background-color:<?= e($acc['color_primary']) ?>;background-image:var(--pl-check)"></div>
  <div class="p-6 sm:p-8 flex flex-wrap gap-4 items-start border-b border-line">
    <?= account_logo($acc, 'h-14 w-14') ?>
    <div class="flex-1 min-w-0"><p class="font-display text-xl font-extrabold"><?= e($acc['name']) ?></p><p class="text-sm text-muted"><?= e($acc['slogan'] ?? '') ?></p><p class="text-xs text-muted mt-1"><?= e(implode(' · ', array_filter([$acc['phone'], $acc['email'], $acc['town']]))) ?></p></div>
    <div class="text-right"><p class="text-xs font-bold uppercase tracking-wide text-muted"><?= $i['kind'] === 'deposit' ? 'Deposit bill' : 'Bill' ?></p><p class="font-display text-lg font-extrabold"><?= e($i['number']) ?></p><?= pill($i['status']) ?></div>
  </div>
  <div class="px-6 sm:px-8 py-5 grid grid-cols-2 gap-4 text-sm">
    <div><p class="text-xs text-muted">Billed to</p><p class="font-bold"><?= e($i['name']) ?></p><p class="text-muted"><?= $i['unit_no'] ? 'House ' . e($i['unit_no']) . ($i['property'] ? ', ' . e($i['property']) : '') : '' ?></p></div>
    <div class="text-right"><p class="text-xs text-muted">Issued · Due</p><p class="font-bold"><?= fdate($i['issue_date']) ?> · <span class="<?= $open && $i['due_date'] < date('Y-m-d') ? 'text-red-600' : '' ?>"><?= fdate($i['due_date']) ?></span></p><?php if ($i['period']): ?><p class="text-muted"><?= month_label($i['period']) ?></p><?php endif; ?></div>
  </div>
  <table class="ny-table"><thead><tr><th>Item</th><th class="num">KSh</th></tr></thead><tbody>
    <?php foreach ($lines as $l): ?><tr><td><?= e($l['description']) ?></td><td class="num"><?= money($l['amount'], false) ?></td></tr><?php endforeach; ?>
  </tbody><tfoot><tr><td>Total</td><td class="num"><?= money($i['total'], false) ?></td></tr><tr><td class="!font-semibold">Paid</td><td class="num"><?= money($i['paid'], false) ?></td></tr><tr><td class="!text-lg">Balance</td><td class="num !text-lg"><?= money($i['balance']) ?></td></tr></tfoot></table>
  <?php if ($open && $acc['mpesa_number']): ?><div class="mx-6 sm:mx-8 my-5 rounded-lg p-4 text-sm bg-surface2/70"><p class="font-bold"><i class="fa-solid fa-mobile-screen-button text-accent mr-1"></i>How to pay by M-Pesa</p>
    <?php if ($acc['mpesa_type'] === 'till'): ?><p class="mt-1">Lipa na M-Pesa → Buy Goods → Till <b><?= e($acc['mpesa_number']) ?></b> → Amount <b><?= money($i['balance'], false) ?></b></p>
    <?php else: ?><p class="mt-1">Lipa na M-Pesa → Paybill <b><?= e($acc['mpesa_number']) ?></b> → Account <b><?= e($i['unit_no'] ?: $i['number']) ?></b> → Amount <b><?= money($i['balance'], false) ?></b></p><?php endif; ?></div><?php endif; ?>
  <?php if ($i['status'] === 'void'): ?><p class="mx-6 sm:mx-8 my-4 text-sm text-red-700">This bill was cancelled.</p><?php endif; ?>
  <div class="px-6 sm:px-8 py-5 border-t border-line flex flex-wrap items-center gap-3 text-xs text-muted">
    <span class="flex-1"><?= e($acc['receipt_footer'] ?: 'Thank you.') ?></span>
    <a href="<?= e(url('t/login.php', ['a' => $acc['code']])) ?>" class="ny-btn-ghost !py-1.5 text-xs print:hidden"><i class="fa-solid fa-user"></i>My tenant portal</a>
    <button onclick="print()" class="ny-btn-accent !py-1.5 text-xs print:hidden"><i class="fa-solid fa-print"></i>Print</button>
  </div>
</div>
<p class="text-center text-[11px] text-muted mt-4 print:hidden">Powered by Nyatta Ploti</p></div>
<?php $content = ob_get_clean(); include NY_ROOT . '/layout/site.php';
