<?php
$a = az_accounts('a.id = ?', [(int)($_GET['id'] ?? 0)], 'a.id', 1)[0] ?? null;
if (!$a) { echo '<div class="ny-panel">' . ui_empty('fa-building-user', 'Account not found') . '</div>'; return; }
$id = (int)$a['id']; $api = fn($r) => e(url('azania/api.php', ['r' => $r]));
$title = e($a['name']); $subtitle = e($a['code']) . ' · ' . az_plan_pill($a) . ($a['status'] === 'suspended' ? ' ' . pill('suspended') : '') . ' · joined ' . fdate($a['created_at']);
$team = all("SELECT * FROM acc_users WHERE account_id = ? ORDER BY FIELD(role,'owner','manager','caretaker'), id", [$id]);
$props = all("SELECT p.*, (SELECT COUNT(*) FROM ppt_units u WHERE u.property_id = p.id) units FROM ppt_properties p WHERE p.account_id = ?", [$id]);
$inv = all("SELECT * FROM az_plan_invoices WHERE account_id = ? ORDER BY created_at DESC LIMIT 24", [$id]);
$tix = all("SELECT * FROM az_tickets WHERE account_id = ? ORDER BY created_at DESC LIMIT 10", [$id]);
$log = all("SELECT * FROM az_audit WHERE account_id = ? ORDER BY id DESC LIMIT 25", [$id]);
$money = one("SELECT COALESCE(SUM(total),0) billed, COALESCE(SUM(paid),0) collected FROM bil_invoices WHERE account_id = ? AND status <> 'void' AND issue_date >= ?", [$id, date('Y-m-01', strtotime('-2 months'))]);
$portal = (int)val("SELECT COUNT(*) FROM ppt_tenants WHERE account_id = ? AND portal_status = 'active'", [$id]);
$ltv = (float)val("SELECT COALESCE(SUM(amount),0) FROM az_plan_payments WHERE account_id = ? AND is_test = 0", [$id]);
$actions = ($a['owner_id'] && az_can('support') ? '<button class="ny-btn-dark" data-action="' . $api('impersonate') . '" data-payload=\'{"id":' . $id . '}\' data-confirm="Open this account as its owner? This is logged and shown to you with a banner."><i class="fa-solid fa-user-secret"></i>View as owner</button>' : '')
    . '<a class="ny-btn-ghost" target="_blank" href="' . e(url('t/login.php', ['a' => $a['code']])) . '"><i class="fa-solid fa-mobile-screen"></i>Tenant portal</a>';
?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <?= ui_stat('fa-door-open', 'Houses let', $a['let_units'] . ' / ' . $a['units'], 'accent', plural(count($props), 'building')) ?>
  <?= ui_stat('fa-crown', 'Premium value', money($a['let_units'] * az_price()), 'violet', 'per month at ' . money(az_price(), false)) ?>
  <?= ui_stat('fa-file-invoice', 'Rent billed (3 mo)', money($money['billed'], true, true), 'green', money($money['collected'], true, true) . ' collected') ?>
  <?= ui_stat('fa-users', 'Tenants', num($a['tenants']), 'blue', $portal . ' using the portal · paid us ' . money($ltv, true, true)) ?>
</div>
<div class="grid grid-cols-1 xl:grid-cols-[1fr_380px] gap-6 items-start">
<div class="space-y-6">
  <section class="ny-panel overflow-hidden"><div class="px-5 py-4 flex items-center"><h2 class="ny-section-title"><i class="fa-solid fa-file-invoice-dollar"></i>Premium invoices</h2></div>
    <table class="ny-table"><thead><tr><th>Invoice</th><th>Month</th><th class="num">Houses</th><th>Status</th><th class="num">Amount</th><th></th></tr></thead><tbody>
    <?php foreach ($inv as $i): ?><tr><td class="whitespace-nowrap"><b class="text-sm"><?= e($i['number']) ?></b><span class="block text-[11px] text-muted">due <?= fdate($i['due_date']) ?></span></td><td class="text-sm"><?= month_label($i['period']) ?><?= $i['note'] ? '<span class="block text-[11px] text-muted">' . e($i['note']) . '</span>' : '' ?></td><td class="num"><?= (int)$i['active_units'] ?></td><td><?= pill($i['status']) ?></td><td class="num font-bold"><?= money($i['amount'], false) ?><?= $i['paid'] > 0 && $i['status'] !== 'paid' ? '<span class="block text-[11px] text-muted">paid ' . money($i['paid'], false) . '</span>' : '' ?></td>
      <td class="text-right whitespace-nowrap"><?php if ($i['status'] === 'unpaid' && az_can('finance')): ?><button class="ny-btn-ghost !py-1 !px-2 text-xs" data-inv-pay="<?= (int)$i['id'] ?>" data-amt="<?= e($i['amount'] - $i['paid']) ?>" data-no="<?= e($i['number']) ?>">Record payment</button> <button class="ny-icon-btn" title="Void" data-action="<?= $api('invoice-void') ?>" data-payload='{"id":<?= (int)$i['id'] ?>}' data-confirm="Void <?= e($i['number']) ?>?"><i class="fa-solid fa-ban"></i></button><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table><?= $inv ? '' : ui_empty('fa-file-invoice-dollar', 'No Premium invoices yet') ?></section>

  <section class="ny-panel overflow-hidden"><div class="px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-users"></i>Team</h2></div>
    <table class="ny-table"><tbody><?php foreach ($team as $u): ?><tr><td><b class="text-sm"><?= e($u['name']) ?></b><span class="block text-xs text-muted"><?= e($u['email']) ?> · <?= e($u['phone']) ?></span></td><td><?= pill($u['role'], ucfirst($u['role']), 'slate') ?></td><td class="text-xs"><?= !$u['password_hash'] ? pill('invited') : ($u['is_active'] ? 'Last in ' . ($u['last_login_at'] ? time_ago($u['last_login_at']) : 'never') : pill('disabled')) ?></td></tr><?php endforeach; ?></tbody></table></section>

  <section class="ny-panel overflow-hidden"><div class="px-5 py-4 flex"><h2 class="ny-section-title"><i class="fa-solid fa-life-ring"></i>Tickets</h2></div>
    <ul class="divide-y divide-line"><?php foreach ($tix as $t): ?><li><a class="flex gap-3 px-5 py-3 hover:bg-surface2/50" href="<?= e(az_page('ticket', ['id' => $t['id']])) ?>"><span class="flex-1"><b class="text-sm"><?= e($t['subject']) ?></b><span class="block text-xs text-muted"><?= e($t['number']) ?> · <?= time_ago($t['created_at']) ?></span></span><?= pill($t['status']) ?></a></li><?php endforeach; if (!$tix) echo '<li class="px-5 pb-4 text-sm text-muted">No tickets.</li>'; ?></ul></section>

  <section class="ny-panel p-5"><h2 class="ny-section-title mb-3"><i class="fa-solid fa-clock-rotate-left"></i>Activity</h2>
    <ul class="space-y-2 text-sm"><?php foreach ($log as $l): ?><li class="flex gap-3"><span class="text-xs text-muted w-28 shrink-0"><?= fdatetime($l['created_at']) ?></span><span><?= e($l['summary']) ?> <span class="text-[11px] text-muted">· <?= e($l['actor_type']) ?></span></span></li><?php endforeach; ?></ul></section>
</div>

<aside class="space-y-5 xl:sticky xl:top-20">
  <div class="ny-panel overflow-hidden"><div class="h-2" style="background:<?= e($a['color_primary']) ?>"></div><div class="p-5 text-sm space-y-1.5">
    <p><span class="text-muted">Owner</span> <b><?= e($a['owner_name']) ?></b></p><p><i class="fa-solid fa-envelope text-muted w-4"></i> <?= e($a['owner_email']) ?></p><p><i class="fa-solid fa-phone text-muted w-4"></i> <?= e($a['owner_phone'] ?: $a['phone']) ?></p>
    <p><i class="fa-solid fa-location-dot text-muted w-4"></i> <?= e($a['town'] ?: '—') ?></p><p><i class="fa-solid fa-clock text-muted w-4"></i> Last active <?= $a['last_active_at'] ? time_ago($a['last_active_at']) : 'never' ?></p>
    <p><i class="fa-solid fa-mobile-screen-button text-muted w-4"></i> M-Pesa: <?= $a['mpesa_number'] ? e(ucfirst((string)$a['mpesa_type']) . ' ' . $a['mpesa_number']) . ($a['mpesa_live'] ? ' (live)' : ' (test)') : 'not set' ?></p></div></div>

  <form class="ny-panel p-5 space-y-3" data-ajax="<?= $api('account-plan') ?>"><input type="hidden" name="id" value="<?= $id ?>"><h3 class="ny-section-title"><i class="fa-solid fa-crown"></i>Plan</h3>
    <p class="text-sm"><?= az_plan_pill($a) ?> <?= $a['plan_status'] === 'trial' ? '<span class="text-xs text-muted">ends ' . fdatetime($a['trial_ends_at']) . '</span>' : ($a['plan_status'] === 'comped' ? '<span class="text-xs text-muted">' . ($a['comped_until'] ? 'until ' . fdate($a['comped_until']) : 'no end date') . '</span>' : '') ?></p>
    <?= ui_field('Change to', ui_select('do', ui_kv_options(['trial' => 'Give / extend Premium trial', 'comp' => 'Gift Premium (no invoices)', 'premium' => 'Premium — start billing now', 'free' => 'Move to Free'], 'trial'), 'data-plan-do')) ?>
    <div data-show="trial"><?= ui_field('Trial days from today', ui_input('days', 14, 'number', 'min="1" max="365"')) ?></div>
    <div data-show="comp" class="hidden"><?= ui_field('Gift until <span class="font-normal text-muted">(blank = no end)</span>', ui_input('until', date('Y-m-d', strtotime('+3 months')), 'date')) ?></div>
    <?= ui_field('Note for the audit trail', ui_input('note', '', 'text', 'placeholder="Why?"')) ?>
    <button class="ny-btn-accent w-full">Apply</button></form>

  <form class="ny-panel p-5 space-y-3" data-ajax="<?= $api('account-status') ?>"><input type="hidden" name="id" value="<?= $id ?>"><h3 class="ny-section-title"><i class="fa-solid fa-power-off"></i>Access</h3>
    <?php if ($a['status'] === 'suspended'): ?><p class="text-sm text-red-700">Suspended: <?= e($a['suspended_reason']) ?></p><input type="hidden" name="status" value="active"><button class="ny-btn-accent w-full">Reactivate account</button>
    <?php else: ?><input type="hidden" name="status" value="suspended"><?= ui_field('Reason (shown to the account)', ui_input('reason', '', 'text', 'required placeholder="e.g. Unpaid invoices since March"')) ?><button class="ny-btn-ghost w-full !text-red-700" data-confirm="Suspend <?= e($a['name']) ?>? Its team and tenants lose access until you reactivate.">Suspend account</button><?php endif; ?></form>

  <form class="ny-panel p-5 space-y-3" data-ajax="<?= $api('account-notes') ?>" data-stay><input type="hidden" name="id" value="<?= $id ?>"><h3 class="ny-section-title"><i class="fa-solid fa-note-sticky"></i>Private notes</h3>
    <textarea name="notes" rows="4" class="ny-input" placeholder="Only Azania sees this."><?= e($a['notes_azania']) ?></textarea><button class="ny-btn-ghost w-full">Save notes</button></form>
</aside>
</div>
<?= ui_modal('m-inv-pay', 'Record a Premium payment', '<input type="hidden" name="id" id="ip-id"><p class="text-sm">Invoice <b id="ip-no"></b></p>' . ui_field('Amount (KSh)', ui_input('amount', '', 'number', 'id="ip-amt" step="any" required')) . ui_field('Method', ui_select('method', ui_kv_options(['mpesa' => 'M-Pesa', 'bank' => 'Bank', 'manual' => 'Other / manual'], 'mpesa'))) . ui_field('Reference', ui_input('reference', '', 'text', 'placeholder="e.g. SJK2X9ABCD"')), url('azania/api.php', ['r' => 'invoice-pay']), 'Record payment', 'max-w-md', 'fa-sack-dollar') ?>
<?php page_script('<script>$(document).on("change","[data-plan-do]",function(){const v=this.value;$("[data-show]").addClass("hidden").filter("[data-show="+v+"]").removeClass("hidden")});
$(document).on("click","[data-inv-pay]",function(){const d=$(this).data();$("#ip-id").val(d.invPay);$("#ip-no").text(d.no);$("#ip-amt").val(d.amt);NY.openModal("#m-inv-pay")});</script>'); ?>
