<?php
$subtitle = 'Habari ' . e(strtok($az['name'], ' ')) . ' · ' . date('l j F Y');
$m = az_mrr();
$counts = one("SELECT COUNT(*) total, SUM(plan='premium' AND plan_status IN ('active','past_due')) paying, SUM(plan_status='trial') trial, SUM(plan='free') free, SUM(plan_status='past_due') past_due, SUM(status='suspended') suspended, SUM(created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)) new30 FROM acc_accounts WHERE status <> 'closed'");
$collected = (float)val("SELECT COALESCE(SUM(amount),0) FROM az_plan_payments WHERE paid_at >= ? AND is_test = 0", [date('Y-m-01')]);
$collectedTest = (float)val("SELECT COALESCE(SUM(amount),0) FROM az_plan_payments WHERE paid_at >= ? AND is_test = 1", [date('Y-m-01')]);
$owed = (float)val("SELECT COALESCE(SUM(amount - paid),0) FROM az_plan_invoices WHERE status = 'unpaid'");
$tickets = all("SELECT t.*, a.name acc FROM az_tickets t JOIN acc_accounts a ON a.id = t.account_id WHERE t.status IN ('open','pending_azania') ORDER BY FIELD(t.priority,'urgent','high','normal','low'), t.last_message_at LIMIT 6");
$recent = az_accounts('a.status <> \'closed\'', [], 'a.created_at DESC', 6);
$endingTrials = az_accounts("a.plan_status = 'trial' AND a.trial_ends_at < DATE_ADD(NOW(), INTERVAL 7 DAY)", [], 'a.trial_ends_at', 6);
// signups + premium revenue, last 6 months
$labels = $sign = $rev = [];
for ($i = 5; $i >= 0; $i--) { $ym = date('Y-m', strtotime("first day of -$i month")); $labels[] = date('M', strtotime($ym . '-01'));
    $sign[] = (int)val("SELECT COUNT(*) FROM acc_accounts WHERE DATE_FORMAT(created_at,'%Y-%m') = ?", [$ym]);
    $rev[] = (float)val("SELECT COALESCE(SUM(amount),0) FROM az_plan_payments WHERE DATE_FORMAT(paid_at,'%Y-%m') = ?", [$ym]); }
$actions = '<a class="ny-btn-ghost" href="' . e(az_page('invoices')) . '"><i class="fa-solid fa-file-invoice-dollar"></i>Billing</a>';
?>
<section class="ny-hero rounded-lg mb-6 overflow-hidden"><div class="relative grid grid-cols-2 lg:grid-cols-4 gap-6 p-6">
  <div class="col-span-2"><p class="text-[11px] font-extrabold uppercase tracking-[.2em] opacity-75">Monthly recurring revenue</p><p class="font-display text-[2.6rem] leading-none font-extrabold mt-2"><?= money($m['mrr']) ?></p><p class="text-sm opacity-75 mt-1"><?= plural($m['units'], 'let house') ?> × <?= money(az_price()) ?> across <?= plural($m['paying'], 'paying account') ?></p></div>
  <div><p class="text-[11px] font-extrabold uppercase tracking-[.2em] opacity-75">In trial</p><p class="font-display text-2xl font-extrabold mt-2"><?= money($m['trial_mrr'], true, true) ?></p><p class="text-xs opacity-70"><?= plural($m['trial_units'], 'house') ?> could convert</p></div>
  <div><p class="text-[11px] font-extrabold uppercase tracking-[.2em] opacity-75">On Free</p><p class="font-display text-2xl font-extrabold mt-2"><?= money($m['free_mrr'], true, true) ?></p><p class="text-xs opacity-70">upside from <?= plural($m['free_units'], 'let house') ?></p></div>
</div></section>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <?= ui_stat('fa-building-user', 'Accounts', num($counts['total']), 'accent', '+' . (int)$counts['new30'] . ' in 30 days', az_page('accounts')) ?>
  <?= ui_stat('fa-crown', 'Premium (paying)', num($counts['paying']), 'violet', (int)$counts['past_due'] . ' past due', az_page('accounts', ['plan' => 'paying'])) ?>
  <?= ui_stat('fa-sack-dollar', 'Collected ' . date('M'), money($collected, true, true), 'green', $collectedTest ? '+ ' . money($collectedTest, true, true) . ' test payments' : 'real money only', az_page('payments')) ?>
  <?= ui_stat('fa-file-invoice-dollar', 'Unpaid invoices', money($owed, true, true), 'red', (int)$counts['trial'] . ' on trial · ' . (int)$counts['free'] . ' free', az_page('invoices', ['status' => 'unpaid'])) ?>
</div>
<div class="grid grid-cols-1 xl:grid-cols-[1.4fr_1fr] gap-6">
  <div class="ny-panel p-5"><h2 class="ny-section-title mb-3"><i class="fa-solid fa-chart-column"></i>Sign-ups & Premium revenue</h2><div class="h-64"><canvas id="c-growth"></canvas></div></div>
  <div class="ny-panel overflow-hidden"><div class="flex items-center px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-life-ring"></i>Needs a reply</h2><a href="<?= e(az_page('tickets')) ?>" class="ml-auto text-xs font-bold text-accent">All →</a></div>
    <ul class="divide-y divide-line"><?php foreach ($tickets as $t): ?><li><a href="<?= e(az_page('ticket', ['id' => $t['id']])) ?>" class="flex gap-3 px-5 py-3 hover:bg-surface2/50"><span class="flex-1 min-w-0"><b class="block text-sm truncate"><?= e($t['subject']) ?></b><span class="text-xs text-muted"><?= e($t['acc']) ?> · <?= time_ago($t['last_message_at']) ?></span></span><?= pill($t['priority']) ?></a></li><?php endforeach; if (!$tickets) echo '<li>' . ui_empty('fa-mug-hot', 'Inbox zero', 'No tickets waiting on Azania.') . '</li>'; ?></ul></div>
</div>
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mt-6">
  <div class="ny-panel overflow-hidden"><div class="px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-seedling"></i>Newest accounts</h2></div>
    <table class="ny-table"><tbody><?php foreach ($recent as $a): ?><tr data-href="<?= e(az_page('account', ['id' => $a['id']])) ?>"><td><b class="text-sm"><?= e($a['name']) ?></b><span class="block text-xs text-muted"><?= e($a['code']) ?> · <?= e($a['owner_name']) ?></span></td><td><?= az_plan_pill($a) ?></td><td class="text-xs text-muted"><?= (int)$a['let_units'] ?>/<?= (int)$a['units'] ?> let</td><td class="text-xs text-muted"><?= time_ago($a['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div>
  <div class="ny-panel overflow-hidden"><div class="px-5 py-4"><h2 class="ny-section-title"><i class="fa-solid fa-hourglass-half"></i>Trials ending soon</h2></div>
    <table class="ny-table"><tbody><?php foreach ($endingTrials as $a): ?><tr data-href="<?= e(az_page('account', ['id' => $a['id']])) ?>"><td><b class="text-sm"><?= e($a['name']) ?></b><span class="block text-xs text-muted"><?= e($a['owner_phone']) ?></span></td><td class="text-xs"><?= (int)$a['let_units'] ?> let → <?= money($a['let_units'] * az_price(), false) ?>/mo</td><td class="text-xs font-bold"><?= fdatetime($a['trial_ends_at']) ?></td></tr><?php endforeach; if (!$endingTrials) echo '<tr><td>' . ui_empty('fa-hourglass', 'None in the next 7 days') . '</td></tr>'; ?></tbody></table></div>
</div>
<?php page_script('<script>NY.chart("c-growth",{type:"bar",data:{labels:' . json_encode($labels) . ',datasets:[{label:"Sign-ups",data:' . json_encode($sign) . ',backgroundColor:"#FF7606",yAxisID:"y",borderRadius:4},{type:"line",label:"Revenue (KSh)",data:' . json_encode($rev) . ',borderColor:"#0D98FF",backgroundColor:"#0D98FF",yAxisID:"y1",tension:0}]},options:{maintainAspectRatio:false,scales:{y:{beginAtZero:true,ticks:{precision:0}},y1:{beginAtZero:true,position:"right",grid:{display:false}}}}});</script>'); ?>
