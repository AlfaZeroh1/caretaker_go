<?php
$aid = (int)$acc['id']; $st = (string)($_GET['status'] ?? ''); $q = trim((string)($_GET['q'] ?? ''));
$from = input_date('from', date('Y-m-01', strtotime('-2 months'))); $to = input_date('to', date('Y-m-d'));
$where = "p.account_id = ? AND DATE(p.paid_at) BETWEEN ? AND ?"; $par = [$aid, $from, $to];
if (in_array($st, ['matched', 'unmatched', 'reversed'], true)) { $where .= " AND p.status = ?"; $par[] = $st; }
if ($q !== '') { $where .= " AND (p.reference LIKE ? OR p.number LIKE ? OR t.name LIKE ? OR p.payer_name LIKE ?)"; array_push($par, "%$q%", "%$q%", "%$q%", "%$q%"); }
$rows = all("SELECT p.*, t.name FROM bil_payments p LEFT JOIN ppt_tenants t ON t.id = p.tenant_id WHERE $where ORDER BY p.paid_at DESC LIMIT 300", $par);
$unmatched = (int)val("SELECT COUNT(*) FROM bil_payments WHERE account_id = ? AND status = 'unmatched'", [$aid]);
$sum = array_sum(array_map(fn($r) => $r['status'] !== 'reversed' ? (float)$r['amount'] : 0, $rows));
$title = 'Payments'; $subtitle = money($sum) . ' received ' . fdate($from) . ' – ' . fdate($to);
$actions = (feature('exports') ? '<a class="ny-btn-ghost" href="' . e(url('app/export.php', ['what' => 'payments', 'from' => $from, 'to' => $to])) . '"><i class="fa-solid fa-file-csv"></i>Export</a>' : premium_button('exports', 'Export', 'fa-file-csv', ''))
    . '<button class="ny-btn-accent" data-modal-open="#m-pay"><i class="fa-solid fa-plus"></i>Record payment</button>';
$selTenant = (int)($_GET['tenant'] ?? 0); $selBill = (int)($_GET['bill'] ?? 0);
?>
<?php if ($unmatched && $st !== 'unmatched'): ?><a href="<?= e(page('payments', ['status' => 'unmatched'])) ?>" class="pl-banner bg-amber-50 border border-amber-300 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200 mb-4"><i class="fa-solid fa-circle-question"></i><span class="flex-1"><b><?= plural($unmatched, 'M-Pesa payment') ?></b> arrived but we couldn't tell whose it is. Tap to match.</span><i class="fa-solid fa-arrow-right"></i></a><?php endif; ?>
<?= feature('mpesa_auto') ? '' : premium_note('mpesa_auto', 'Tired of typing in M-Pesa codes? Premium connects your paybill or till and matches every payment to the right tenant automatically.') ?>
<form method="get" class="ny-panel p-3 mb-4 flex flex-wrap items-end gap-2"><input type="hidden" name="r" value="payments">
  <div class="flex-1 min-w-[180px]"><span class="ny-label">Search</span><input name="q" value="<?= e($q) ?>" class="ny-input" placeholder="Code, receipt or name"></div>
  <div><span class="ny-label">From</span><input type="date" name="from" value="<?= e($from) ?>" class="ny-input"></div><div><span class="ny-label">To</span><input type="date" name="to" value="<?= e($to) ?>" class="ny-input"></div>
  <div><span class="ny-label">Status</span><select name="status" class="ny-select"><?= ui_kv_options(['' => 'All', 'matched' => 'Matched', 'unmatched' => 'Needs matching', 'reversed' => 'Reversed'], $st) ?></select></div>
  <button class="ny-btn-dark !py-2.5"><i class="fa-solid fa-filter"></i>Filter</button></form>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>Receipt</th><th>Paid</th><th>From</th><th>How</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $p): ?><tr <?= $p['status'] !== 'unmatched' ? 'data-href="' . e(page('payment', ['id' => $p['id']])) . '"' : '' ?>><td><b><?= e($p['number']) ?></b><span class="block text-[11px] text-muted"><?= e($p['reference'] ?: '') ?><?= $p['is_test'] ? ' · test' : '' ?></span></td><td class="text-xs"><?= fdatetime($p['paid_at']) ?></td>
  <td class="text-sm"><?= $p['name'] ? e($p['name']) : '<span class="text-amber-700 font-semibold">' . e($p['payer_name'] ?: 'Unknown') . '</span><span class="block text-[11px] text-muted">' . e($p['payer_phone'] ?? '') . ' · ref ' . e($p['account_ref'] ?: '—') . '</span>' ?></td>
  <td class="text-xs"><?= strtoupper($p['method']) ?><span class="block text-[11px] text-muted"><?= ['manual' => 'Recorded', 'mpesa_auto' => 'Paybill', 'tenant_app' => 'Tenant portal'][$p['source']] ?></span></td><td><?= pill($p['status']) ?></td><td class="num font-bold"><?= money($p['amount'], false) ?></td>
  <td class="text-right"><?php if ($p['status'] === 'unmatched'): ?><button class="ny-btn-accent !py-1.5 !px-3 text-xs" data-assign="<?= (int)$p['id'] ?>">Match</button><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-money-bill-wave', 'No payments in this period', 'Record cash, bank or M-Pesa payments as they come in.', '<button class="ny-btn-accent" data-modal-open="#m-pay"><i class="fa-solid fa-plus"></i>Record payment</button>') ?></div>
<?= ui_modal('m-pay', 'Record a payment', '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' . ui_field('Tenant *', ui_select('tenant_id', tenant_options($selTenant), 'id="pay-tenant" required'), 'sm:col-span-2')
    . ui_field('Amount (KSh) *', ui_input('amount', '', 'number', 'step="any" required id="pay-amt"')) . ui_field('How', ui_select('method', ui_kv_options(['mpesa' => 'M-Pesa', 'cash' => 'Cash', 'bank' => 'Bank', 'card' => 'Card', 'other' => 'Other'])))
    . ui_field('M-Pesa code / reference', ui_input('reference', '', 'text', 'placeholder="e.g. SJK7H2LQ9P" style="text-transform:uppercase"')) . ui_field('Date paid', ui_input('paid_on', date('Y-m-d'), 'date')) . '</div>'
    . '<div id="pay-bills" class="text-sm"></div>' . ui_field('Note', ui_input('notes')) . (feature('reminders') ? '<label class="ny-switch"><input type="checkbox" name="send_receipt" value="1" checked>Send an SMS receipt</label>' : ''),
    url('app/api.php', ['r' => 'payment-record']), 'Save payment', 'max-w-xl', 'fa-money-bill-wave') ?>
<?= ui_modal('m-assign', 'Whose payment is this?', '<input type="hidden" name="id" id="as-id">' . ui_field('Tenant', ui_select('tenant_id', tenant_options())) . '<p class="text-xs text-muted">It is applied to their oldest bills first; anything extra stays as credit.</p>', url('app/api.php', ['r' => 'payment-assign']), 'Match payment', 'max-w-md', 'fa-link') ?>
<?php page_script('<script>
$(document).on("click","[data-assign]",function(e){e.stopPropagation();$("#as-id").val($(this).data("assign"));NY.openModal("#m-assign")});
function loadBills(){const t=$("#pay-tenant").val();if(!t){$("#pay-bills").empty();return}$.get(NY.apiUrl("tenant-open-bills"),{tenant_id:t}).then(r=>{if(!r.bills.length){$("#pay-bills").html(`<p class="text-muted">No open bills — the money will be kept as credit for the next bill.</p>`);return}
$("#pay-bills").html(`<p class="ny-label">Apply to <span class="text-muted font-normal">(oldest first if none ticked)</span></p>`+r.bills.map(b=>`<label class="flex items-center gap-2 py-1"><input type="checkbox" name="invoice_ids[]" value="${b.id}" ${b.id==' . $selBill . '?"checked":""} class="accent-current"><span class="flex-1">${NY.esc(b.number)} · ${NY.esc(b.label)}</span><b>${NY.money(b.balance)}</b></label>`).join("")+`<p class="text-xs text-muted mt-1">Owes <b>${NY.money(r.total)}</b></p>`);if(!$("#pay-amt").val())$("#pay-amt").val(r.total.toFixed(0))})}
$("#pay-tenant").on("change",loadBills);$(function(){if(' . ($selTenant ? 'true' : 'false') . '||' . (!empty($_GET['new']) ? 'true' : 'false') . '){NY.openModal("#m-pay");loadBills()}});</script>'); ?>
