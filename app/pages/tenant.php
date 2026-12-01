<?php
$t = one("SELECT * FROM ppt_tenants WHERE id = ? AND account_id = ?", [(int)($_GET['id'] ?? 0), $acc['id']]);
if (!$t) { echo '<div class="ny-panel">' . ui_empty('fa-user', 'Tenant not found') . '</div>'; return; }
$tc = one("SELECT tc.*, u.unit_no, u.id uid, p.name property FROM ppt_tenancies tc JOIN ppt_units u ON u.id = tc.unit_id JOIN ppt_properties p ON p.id = u.property_id WHERE tc.tenant_id = ? AND tc.status = 'active'", [$t['id']]);
$charges = $tc ? all("SELECT * FROM ppt_charges WHERE tenancy_id = ?", [$tc['id']]) : [];
$bal = tenant_balance((int)$t['id']);
$bills = all("SELECT * FROM bil_invoices WHERE tenant_id = ? ORDER BY issue_date DESC, id DESC", [$t['id']]);
$pays = all("SELECT * FROM bil_payments WHERE tenant_id = ? ORDER BY paid_at DESC", [$t['id']]);
$tab = (string)($_GET['tab'] ?? 'statement');
$title = $t['name']; $subtitle = e($t['number']) . ' · ' . e($t['phone']) . ($tc ? ' · House <b>' . e($tc['unit_no']) . '</b>' : ' · not housed');
$crumbs = [['Tenants', page('tenants')]];
$actions = '<a class="ny-btn-accent" href="' . e(page('payments', ['new' => 1, 'tenant' => $t['id']])) . '"><i class="fa-solid fa-money-bill-wave"></i>Record payment</a>';
// statement rows
$st = []; foreach ($bills as $b) if ($b['status'] !== 'void') $st[] = [$b['issue_date'], 'Bill ' . $b['number'] . ($b['period'] ? ' · ' . month_label($b['period']) : ' · ' . ucfirst($b['kind'])), (float)$b['total'], 0, page('bill', ['id' => $b['id']]), $b['created_at']];
foreach ($pays as $p) if ($p['status'] !== 'reversed') $st[] = [substr($p['paid_at'], 0, 10), 'Payment ' . $p['number'] . ' · ' . strtoupper($p['method']) . ($p['reference'] ? ' ' . $p['reference'] : ''), 0, (float)$p['amount'], page('payment', ['id' => $p['id']]), $p['paid_at']];
usort($st, fn($a, $b) => [$a[0], $a[5]] <=> [$b[0], $b[5]]);
?>
<?php if (!empty($_GET['welcome'])): ?><div class="pl-banner bg-emerald-50 border border-emerald-300 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200 mb-4"><i class="fa-solid fa-circle-check"></i><span class="flex-1"><b><?= e($t['name']) ?></b> has moved in. Invite them to their tenant portal so they can see bills and receipts on their phone.</span></div><?php endif; ?>
<div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
  <?= ui_stat('fa-scale-unbalanced', $bal >= 0 ? 'Owes' : 'In credit', money(abs($bal)), $bal > 0 ? 'red' : 'green') ?>
  <?= ui_stat('fa-door-open', 'House', $tc ? e($tc['unit_no']) : '—', 'accent', $tc ? money($tc['rent'], true) . ' a month · since ' . fdate($tc['start_date']) : 'Not living here now') ?>
  <?= ui_stat('fa-hand-holding-dollar', 'Paid in total', money(array_sum(array_map(fn($p) => $p['status'] !== 'reversed' ? (float)$p['amount'] : 0, $pays)), true, true), 'green', plural(count($pays), 'payment')) ?>
</div>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_330px] gap-6 items-start">
  <div>
    <?= ui_tabs(['statement' => ['Statement', 'fa-book'], 'bills' => ['Bills', 'fa-file-invoice', count($bills)], 'payments' => ['Payments', 'fa-money-bill-wave', count($pays)]], $tab) ?>
    <?php if ($tab === 'statement'): $run = 0; ?>
      <div class="flex justify-end gap-2 mb-3"><?= feature('statements') ? '<a class="ny-btn-ghost !py-2 text-sm" target="_blank" href="' . e(page('tenant', ['id' => $t['id'], 'print' => 1])) . '"><i class="fa-solid fa-file-arrow-down"></i>Download PDF</a>' : premium_button('statements', 'Download PDF', 'fa-file-arrow-down', '', 'ny-btn-ghost !py-2 text-sm') ?></div>
      <div class="ny-panel overflow-hidden"><table class="ny-table"><thead><tr><th>Date</th><th>What</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Balance</th></tr></thead><tbody>
      <?php foreach ($st as $r): $run += $r[2] - $r[3]; ?><tr data-href="<?= e($r[4]) ?>"><td class="text-xs whitespace-nowrap"><?= fdate($r[0]) ?></td><td class="text-sm"><?= e($r[1]) ?></td><td class="num"><?= $r[2] ? money($r[2], false) : '' ?></td><td class="num text-emerald-600"><?= $r[3] ? money($r[3], false) : '' ?></td><td class="num font-bold"><?= money($run, false) ?></td></tr><?php endforeach; ?>
      </tbody><tfoot><tr><td colspan="4">Balance now<?= (float)$t['credit'] > 0 ? ' (includes ' . money($t['credit']) . ' credit)' : '' ?></td><td class="num"><?= money($bal) ?></td></tr></tfoot></table><?= $st ? '' : ui_empty('fa-book', 'Nothing yet') ?></div>
    <?php elseif ($tab === 'bills'): ?>
      <div class="ny-panel overflow-hidden"><table class="ny-table"><thead><tr><th>Bill</th><th>Due</th><th>Status</th><th class="num">Total</th><th class="num">Balance</th></tr></thead><tbody>
      <?php foreach ($bills as $b): ?><tr data-href="<?= e(page('bill', ['id' => $b['id']])) ?>"><td><b><?= e($b['number']) ?></b><span class="block text-xs text-muted"><?= $b['period'] ? month_label($b['period']) : ucfirst($b['kind']) ?></span></td><td class="text-xs"><?= fdate($b['due_date']) ?></td><td><?= pill($b['status']) ?></td><td class="num"><?= money($b['total'], false) ?></td><td class="num font-bold"><?= money($b['balance'], false) ?></td></tr><?php endforeach; ?>
      </tbody></table><?= $bills ? '' : ui_empty('fa-file-invoice', 'No bills yet') ?></div>
    <?php else: ?>
      <div class="ny-panel overflow-hidden"><table class="ny-table"><thead><tr><th>Receipt</th><th>Paid</th><th>How</th><th>Status</th><th class="num">Amount</th></tr></thead><tbody>
      <?php foreach ($pays as $p): ?><tr data-href="<?= e(page('payment', ['id' => $p['id']])) ?>"><td><b><?= e($p['number']) ?></b><span class="block text-xs text-muted"><?= e($p['reference'] ?: '') ?></span></td><td class="text-xs"><?= fdatetime($p['paid_at']) ?></td><td class="text-xs"><?= strtoupper($p['method']) ?></td><td><?= pill($p['status']) ?></td><td class="num font-bold"><?= money($p['amount'], false) ?></td></tr><?php endforeach; ?>
      </tbody></table><?= $pays ? '' : ui_empty('fa-money-bill-wave', 'No payments yet') ?></div>
    <?php endif; ?>
  </div>
  <div class="space-y-5">
    <?php if ($tc): ?>
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-key"></i>Tenancy</h3>
      <dl class="text-sm space-y-1.5"><div class="flex justify-between"><dt class="text-muted">House</dt><dd><a class="font-bold text-accent" href="<?= e(page('unit', ['id' => $tc['uid']])) ?>"><?= e($tc['unit_no']) ?></a> · <?= e($tc['property']) ?></dd></div><div class="flex justify-between"><dt class="text-muted">Rent</dt><dd class="font-bold"><?= money($tc['rent']) ?></dd></div>
        <?php foreach ($charges as $c): ?><div class="flex justify-between"><dt class="text-muted"><?= e($c['name']) ?></dt><dd><?= money($c['amount']) ?></dd></div><?php endforeach; ?>
        <div class="flex justify-between"><dt class="text-muted">Deposit</dt><dd><?= money($tc['deposit']) ?></dd></div><div class="flex justify-between"><dt class="text-muted">Since</dt><dd><?= fdate($tc['start_date']) ?></dd></div></dl>
      <button class="ny-btn-ghost w-full mt-4 !py-2 text-sm" data-modal-open="#m-out"><i class="fa-solid fa-door-open"></i>Move out</button></div>
    <?php else: ?><div class="ny-panel p-5 text-center"><p class="text-sm text-muted mb-3">Not living in any house right now.</p><a class="ny-btn-accent" href="<?= e(page('move-in', ['tenant' => $t['id']])) ?>"><i class="fa-solid fa-key"></i>Move into a house</a></div><?php endif; ?>
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-2"><i class="fa-solid fa-mobile-screen-button"></i>Tenant portal</h3>
      <p class="text-sm"><?= pill($t['portal_status'], ['none' => 'No account yet', 'invited' => 'Invited', 'active' => 'Active', 'disabled' => 'Paused'][$t['portal_status']]) ?><?= $t['portal_username'] ? ' <span class="text-muted">@' . e($t['portal_username']) . '</span>' : '' ?></p>
      <p class="text-xs text-muted mt-2">They can also sign themselves up at <span class="font-mono"><?= e(abs_url('t/', ['a' => $acc['code']])) ?></span> with this phone number.</p>
      <?php if ($t['portal_status'] !== 'active'): ?><button class="ny-btn-ghost w-full mt-3 !py-2 text-sm" id="invite" data-id="<?= (int)$t['id'] ?>"><i class="fa-solid fa-paper-plane"></i>Get an invite link</button><div id="invite-out" class="hidden mt-3 text-sm"></div>
      <?php else: ?><button class="ny-btn-ghost w-full mt-3 !py-2 text-sm" data-action="<?= e(url('app/api.php', ['r' => 'portal-status'])) ?>" data-payload='{"id":<?= (int)$t['id'] ?>,"status":"disabled"}' data-confirm="Pause <?= e($t['name']) ?>'s portal access?"><i class="fa-solid fa-pause"></i>Pause access</button><?php endif; ?>
      <?php if ($t['portal_status'] === 'disabled'): ?><button class="ny-btn-ghost w-full mt-2 !py-2 text-sm" data-action="<?= e(url('app/api.php', ['r' => 'portal-status'])) ?>" data-payload='{"id":<?= (int)$t['id'] ?>,"status":"active"}'><i class="fa-solid fa-play"></i>Restore access</button><?php endif; ?>
    </div>
    <div class="ny-panel p-5"><div class="flex items-center mb-2"><h3 class="ny-section-title"><i class="fa-solid fa-id-card"></i>Details</h3><button class="ml-auto text-xs font-bold text-accent" data-crud-edit="#m-tenant" data-title="Edit tenant" data-row='<?= e(json_encode(['id' => $t['id'], 'name' => $t['name'], 'phone' => $t['phone'], 'email' => $t['email'], 'id_number' => $t['id_number'], 'next_of_kin' => $t['next_of_kin'], 'occupation' => $t['occupation'], 'notes' => $t['notes']])) ?>'>Edit</button></div>
      <dl class="text-sm space-y-1.5"><?php foreach ([['Phone', $t['phone']], ['Email', $t['email']], ['ID number', $t['id_number']], ['Next of kin', $t['next_of_kin']], ['Occupation', $t['occupation']]] as [$k, $v]): ?><div class="flex justify-between gap-3"><dt class="text-muted"><?= $k ?></dt><dd class="text-right"><?= e($v ?: '—') ?></dd></div><?php endforeach; ?></dl>
      <?php if ($t['notes']): ?><p class="text-sm mt-3 rounded-md bg-surface2/60 p-3"><?= nl2br(e($t['notes'])) ?></p><?php endif; ?>
    </div>
  </div>
</div>
<?= ui_modal('m-tenant', 'Tenant', '<input type="hidden" name="id"><div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' . ui_field('Full name *', ui_input('name', '', 'text', 'required')) . ui_field('Phone *', ui_input('phone', '', 'tel', 'required'))
  . ui_field('Email', ui_input('email', '', 'email')) . ui_field('ID number', ui_input('id_number')) . ui_field('Next of kin', ui_input('next_of_kin')) . ui_field('Occupation', ui_input('occupation'))
  . ui_field('Notes', '<textarea name="notes" class="ny-textarea" rows="2"></textarea>', 'sm:col-span-2') . '</div>', url('app/api.php', ['r' => 'save-tenant']), 'Save tenant', 'max-w-2xl', 'fa-user') ?>
<?php if ($tc) echo ui_modal('m-out', 'Move out of ' . $tc['unit_no'], '<input type="hidden" name="tenancy_id" value="' . (int)$tc['id'] . '">' . ui_field('Move-out date', ui_input('date', date('Y-m-d'), 'date')) . ui_field('Note', ui_input('note', '', 'text', 'placeholder="e.g. Deposit refunded less KSh 2,000 repairs"'))
  . '<p class="text-sm text-muted">The house becomes vacant. ' . ($bal > 0 ? '<b class="text-red-600">' . e($t['name']) . ' still owes ' . money($bal) . '</b> — that stays on their record.' : 'Their record stays for your history.') . '</p>', url('app/api.php', ['r' => 'move-out']), 'Move out', 'max-w-lg', 'fa-door-open');
if (!empty($_GET['print']) && feature('statements')) { $layout = 'print'; $run = 0; ob_end_clean(); ob_start();
    echo '<h1>STATEMENT</h1><p class="muted">' . e($t['name']) . ' · ' . e($t['phone']) . ($tc ? ' · House ' . e($tc['unit_no']) : '') . ' · ' . date('j M Y') . '</p><table><thead><tr><th>Date</th><th>What</th><th class="num">Billed</th><th class="num">Paid</th><th class="num">Balance</th></tr></thead><tbody>';
    foreach ($st as $r) { $run += $r[2] - $r[3]; echo '<tr><td>' . fdate($r[0]) . '</td><td>' . e($r[1]) . '</td><td class="num">' . ($r[2] ? money($r[2], false) : '') . '</td><td class="num">' . ($r[3] ? money($r[3], false) : '') . '</td><td class="num">' . money($run, false) . '</td></tr>'; }
    echo '<tr class="tot"><td colspan="4">Balance</td><td class="num">' . money($bal) . '</td></tr></tbody></table>'; $title = 'Statement ' . $t['name']; return; }
page_script('<script>$("#invite").on("click",function(){const $b=$(this);NY.btnLoading($b,true);NY.api("portal-invite",{id:$b.data("id")}).then(r=>{NY.btnLoading($b,false);NY.toast(r.message);$("#invite-out").removeClass("hidden").html(`<input class="ny-input !text-xs" readonly value="${NY.esc(r.link)}" onclick="this.select()"><div class="flex gap-2 mt-2"><button type="button" class="ny-btn-ghost flex-1 !py-1.5 text-xs" onclick="navigator.clipboard&&navigator.clipboard.writeText(\'${r.link}\');NY.toast(\'Copied\')"><i class="fa-regular fa-copy"></i>Copy</button><a class="ny-btn-ghost flex-1 !py-1.5 text-xs" target="_blank" href="${r.whatsapp}"><i class="fa-brands fa-whatsapp"></i>WhatsApp</a></div>`)}).catch(()=>NY.btnLoading($b,false))})</script>');
