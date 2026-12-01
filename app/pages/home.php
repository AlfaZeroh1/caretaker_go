<?php
$hour = (int)date('G');
$title = ($hour < 12 ? 'Habari ya asubuhi' : ($hour < 17 ? 'Habari ya mchana' : 'Habari ya jioni')) . ', ' . strtok($me['name'], ' ');
$subtitle = e($acc['name']) . ' · ' . date('l j F');
$aid = (int)$acc['id']; $period = date('Y-m');
$m = month_summary($period);
$units = (int)val("SELECT COUNT(*) FROM ppt_units WHERE account_id = ?", [$aid]);
$let = (int)val("SELECT COUNT(*) FROM ppt_units WHERE account_id = ? AND status = 'occupied'", [$aid]);
$owe = arrears_list(); $oweTotal = array_sum(array_column($owe, 'owed'));
$billedThisMonth = (bool)val("SELECT 1 FROM bil_invoices WHERE account_id = ? AND period = ? AND kind = 'rent'", [$aid, $period]);
$recent = all("SELECT p.*, t.name FROM bil_payments p LEFT JOIN ppt_tenants t ON t.id = p.tenant_id WHERE p.account_id = ? AND p.status <> 'reversed' ORDER BY p.paid_at DESC LIMIT 6", [$aid]);
$unmatched = (int)val("SELECT COUNT(*) FROM bil_payments WHERE account_id = ? AND status = 'unmatched'", [$aid]);
$steps = onboarding_steps($acc); $done = count(array_filter($steps, fn($s) => $s[3]));
$pct = $m['billed'] > 0 ? min(100, round($m['collected'] / $m['billed'] * 100)) : 0;
$actions = $billedThisMonth ? '<a href="' . e(page('payments', ['new' => 1])) . '" class="ny-btn-accent"><i class="fa-solid fa-money-bill-wave"></i>Record payment</a>' : '<a href="' . e(page('bills')) . '" class="ny-btn-accent"><i class="fa-solid fa-file-invoice"></i>Bill ' . date('F') . '</a>';
?>
<?php if ($done < count($steps)): ?>
<section class="ny-panel overflow-hidden mb-6">
  <div class="px-5 pt-5 flex flex-wrap items-center gap-3"><h2 class="font-display text-lg font-extrabold">Let's get your building running</h2><span class="text-sm text-muted"><?= $done ?> of <?= count($steps) ?> done</span>
    <div class="w-full sm:w-48 sm:ml-auto ny-kpi-bar"><span style="width:<?= round($done / count($steps) * 100) ?>%"></span></div></div>
  <div class="grid grid-cols-1 sm:grid-cols-5 gap-px bg-line mt-4">
    <?php foreach ($steps as $i => [$k, $l, $d, $ok, $href]): ?>
      <a href="<?= e($href) ?>" class="bg-surface p-4 hover:bg-surface2/60 <?= $ok ? 'opacity-70' : '' ?>"><span class="grid h-7 w-7 place-items-center rounded-full text-xs font-extrabold <?= $ok ? 'pl-step-done' : 'bg-accent text-accentink' ?>"><?= $ok ? '<i class="fa-solid fa-check"></i>' : $i + 1 ?></span>
        <b class="block text-sm mt-2"><?= e($l) ?></b><span class="text-xs text-muted"><?= e($d) ?></span></a>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="ny-hero rounded-lg mb-6 overflow-hidden">
  <div class="relative grid grid-cols-1 md:grid-cols-[1.4fr_1fr] gap-6 p-6 pb-8">
    <div>
      <p class="text-[11px] font-extrabold uppercase tracking-[.2em] opacity-80"><?= date('F') ?> rent</p>
      <p class="font-display text-[2.4rem] leading-none font-extrabold mt-2 tabular-nums"><?= money($m['collected'], true, true) ?></p>
      <p class="text-sm opacity-75 mt-1">collected of <b><?= money($m['billed'] ?: $m['expected'], true, true) ?></b> <?= $m['billed'] ? 'billed' : 'expected' ?></p>
      <div class="mt-4 h-2.5 bg-white/15 rounded-sm overflow-hidden"><div class="h-full bg-accent" style="width:<?= $pct ?>%"></div></div>
      <p class="text-xs opacity-60 mt-1.5"><?= $billedThisMonth ? $pct . '% collected so far' : 'Bills for ' . date('F') . ' haven\'t gone out yet' ?></p>
    </div>
    <div class="grid grid-cols-3 md:grid-cols-1 gap-2.5 text-sm">
      <a href="<?= e(page('arrears')) ?>" class="flex items-center gap-3 rounded-md bg-white/[.07] hover:bg-white/10 px-3 py-2"><i class="fa-solid fa-scale-unbalanced w-4 opacity-80"></i><span class="hidden sm:inline flex-1 opacity-75">Owed</span><b><?= money($oweTotal, true, true) ?></b></a>
      <a href="<?= e(page('units')) ?>" class="flex items-center gap-3 rounded-md bg-white/[.07] hover:bg-white/10 px-3 py-2"><i class="fa-solid fa-door-open w-4 opacity-80"></i><span class="hidden sm:inline flex-1 opacity-75">Houses let</span><b><?= $let ?>/<?= $units ?></b></a>
      <a href="<?= e(page('payments', ['status' => 'unmatched'])) ?>" class="flex items-center gap-3 rounded-md bg-white/[.07] hover:bg-white/10 px-3 py-2"><i class="fa-solid fa-mobile-screen-button w-4 opacity-80"></i><span class="hidden sm:inline flex-1 opacity-75">To match</span><b><?= $unmatched ?></b></a>
    </div>
  </div>
</section>

<div class="grid grid-cols-1 xl:grid-cols-[1.3fr_1fr] gap-6">
  <div class="ny-panel overflow-hidden">
    <div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-scale-unbalanced"></i>Who owes</h2><a href="<?= e(page('arrears')) ?>" class="ml-auto text-xs font-bold text-accent">See all →</a></div>
    <table class="ny-table"><thead><tr><th>Tenant</th><th>House</th><th>Since</th><th class="num">Owed</th><th></th></tr></thead><tbody>
    <?php foreach (array_slice($owe, 0, 6) as $o): ?>
      <tr data-href="<?= e(page('tenant', ['id' => $o['id']])) ?>"><td><b class="text-sm"><?= e($o['name']) ?></b></td><td><?= e($o['unit_no'] ?? '—') ?></td><td class="text-xs"><?= fdate($o['oldest']) ?></td><td class="num font-extrabold text-accent"><?= money($o['owed'], false) ?></td>
        <td class="text-right"><?= premium_button('reminders', 'Remind', 'fa-comment-sms', 'data-action="' . e(url('app/api.php', ['r' => 'remind'])) . '" data-payload=\'{"id":' . (int)$o['id'] . '}\' data-no-reload', 'ny-btn-ghost !py-1.5 !px-2.5 text-xs') ?></td></tr>
    <?php endforeach; if (!$owe) echo '<tr><td colspan="5">' . ui_empty('fa-face-smile', 'Nobody is behind', 'Everyone has paid what is due.') . '</td></tr>'; ?>
    </tbody></table>
  </div>
  <div class="ny-panel overflow-hidden">
    <div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-money-bill-wave"></i>Latest payments</h2><a href="<?= e(page('payments')) ?>" class="ml-auto text-xs font-bold text-accent">All →</a></div>
    <ul class="divide-y divide-line">
    <?php foreach ($recent as $p): ?>
      <li><a href="<?= e(page('payment', ['id' => $p['id']])) ?>" class="flex items-center gap-3 px-5 py-3 hover:bg-surface2/50"><span class="grid h-9 w-9 place-items-center rounded-md bg-surface2"><i class="fa-solid <?= $p['method'] === 'mpesa' ? 'fa-mobile-screen-button' : ($p['method'] === 'cash' ? 'fa-money-bills' : 'fa-building-columns') ?> text-sm"></i></span>
        <span class="flex-1 min-w-0"><b class="block text-sm truncate"><?= e($p['name'] ?: ($p['payer_name'] ?: 'Not matched yet')) ?></b><span class="text-xs text-muted"><?= e($p['number']) ?> · <?= time_ago($p['paid_at']) ?></span></span>
        <span class="text-right"><b class="text-sm tabular-nums"><?= money($p['amount'], false) ?></b><?= $p['status'] === 'unmatched' ? '<span class="block">' . pill('unmatched') . '</span>' : '' ?></span></a></li>
    <?php endforeach; if (!$recent) echo '<li>' . ui_empty('fa-money-bill-wave', 'No payments yet', 'Record cash, bank or M-Pesa payments as they come in.') . '</li>'; ?>
    </ul>
  </div>
</div>

<?php $units6 = all("SELECT u.*, t.name tenant, (SELECT COALESCE(SUM(balance),0) FROM bil_invoices i WHERE i.unit_id = u.id AND i.status IN ('unpaid','partial') AND i.due_date < CURDATE()) owing FROM ppt_units u LEFT JOIN ppt_tenancies tc ON tc.unit_id = u.id AND tc.status = 'active' LEFT JOIN ppt_tenants t ON t.id = tc.tenant_id WHERE u.account_id = ? ORDER BY u.floor_no, u.unit_no LIMIT 24", [$aid]); if ($units6): ?>
<div class="ny-panel p-5 mt-6">
  <div class="flex items-center mb-4"><h2 class="ny-section-title"><i class="fa-solid fa-door-open"></i>The building at a glance</h2><a href="<?= e(page('units')) ?>" class="ml-auto text-xs font-bold text-accent">All houses →</a></div>
  <div class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-6 xl:grid-cols-8 gap-2">
    <?php foreach ($units6 as $u): ?><a href="<?= e(page('unit', ['id' => $u['id']])) ?>" class="pl-unit <?= $u['status'] ?> <?= $u['owing'] > 0 ? 'owing' : '' ?>"><b class="block"><?= e($u['unit_no']) ?></b><span class="block text-[11px] text-muted truncate"><?= e($u['tenant'] ?: ucfirst($u['status'])) ?></span></a><?php endforeach; ?>
  </div>
  <p class="text-[11px] text-muted mt-3 flex flex-wrap gap-4"><span><span class="inline-block w-3 h-3 align-middle border-l-4 border-accent mr-1"></span>Let</span><span><span class="inline-block w-3 h-3 align-middle border border-dashed border-muted mr-1"></span>Vacant</span><span><span class="inline-block w-3 h-1 align-middle bg-red-600 mr-1"></span>Owing</span></p>
</div>
<?php endif; ?>
