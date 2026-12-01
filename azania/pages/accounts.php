<?php
$q = trim((string)($_GET['q'] ?? '')); $plan = (string)($_GET['plan'] ?? ''); $st = (string)($_GET['status'] ?? '');
$w = ["a.status <> 'closed'"]; $p = [];
if ($q !== '') { $w[] = "(a.name LIKE ? OR a.code LIKE ? OR a.phone LIKE ? OR a.email LIKE ? OR EXISTS (SELECT 1 FROM acc_users x WHERE x.account_id = a.id AND (x.email LIKE ? OR x.phone LIKE ? OR x.name LIKE ?)))"; array_push($p, ...array_fill(0, 7, "%$q%")); }
$planW = ['paying' => "a.plan = 'premium' AND a.plan_status IN ('active','past_due')", 'trial' => "a.plan_status = 'trial'", 'free' => "a.plan = 'free' AND a.plan_status = 'active'", 'past_due' => "a.plan_status = 'past_due'", 'lapsed' => "a.plan_status = 'lapsed'", 'comped' => "a.plan_status = 'comped'"];
if (isset($planW[$plan])) $w[] = $planW[$plan];
if (in_array($st, ['active', 'suspended'], true)) { $w[] = 'a.status = ?'; $p[] = $st; }
$where = implode(' AND ', $w);
$total = (int)val("SELECT COUNT(*) FROM acc_accounts a WHERE $where", $p);
[$lim, $off, $pager] = ui_paginate($total, 30);
$sort = ['new' => 'a.created_at DESC', 'active' => 'a.last_active_at DESC', 'size' => 'let_units DESC', 'name' => 'a.name'][$_GET['sort'] ?? 'new'] ?? 'a.created_at DESC';
$rows = az_accounts($where, $p, $sort, $lim, $off);
$subtitle = num($total) . ' accounts';
echo ui_filter_open(); ?>
  <?= ui_field('Search', ui_input('q', $q, 'text', 'placeholder="Name, code, email, phone"'), 'flex-1 min-w-[200px]') ?>
  <?= ui_field('Plan', ui_select('plan', ui_kv_options(['paying' => 'Premium (paying)', 'trial' => 'On trial', 'free' => 'Free', 'past_due' => 'Past due', 'lapsed' => 'Lapsed to Free', 'comped' => 'Gifted'], $plan, 'Any plan'))) ?>
  <?= ui_field('Status', ui_select('status', ui_kv_options(['active' => 'Active', 'suspended' => 'Suspended'], $st, 'Any'))) ?>
  <?= ui_field('Sort', ui_select('sort', ui_kv_options(['new' => 'Newest', 'active' => 'Last active', 'size' => 'Most let houses', 'name' => 'Name'], $_GET['sort'] ?? 'new'))) ?>
<?= ui_filter_close() ?>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>Account</th><th>Owner</th><th>Plan</th><th class="num">Houses let</th><th class="num">Tenants</th><th class="num">Worth / mo</th><th>Last active</th><th>Joined</th></tr></thead><tbody>
<?php foreach ($rows as $a): ?><tr data-href="<?= e(az_page('account', ['id' => $a['id']])) ?>">
  <td><div class="flex items-center gap-2.5"><span class="h-8 w-8 rounded-md grid place-items-center text-[11px] font-extrabold text-white shrink-0" style="background:<?= e($a['color_primary']) ?>"><?= e(initials($a['name'])) ?></span><span><b class="text-sm"><?= e($a['name']) ?></b><span class="block text-xs text-muted"><?= e($a['code']) ?><?= $a['town'] ? ' · ' . e($a['town']) : '' ?></span></span></div></td>
  <td class="text-sm"><?= e($a['owner_name']) ?><span class="block text-xs text-muted"><?= e($a['owner_email']) ?></span></td>
  <td><?= az_plan_pill($a) ?></td><td class="num"><?= (int)$a['let_units'] ?><span class="text-muted">/<?= (int)$a['units'] ?></span></td><td class="num"><?= (int)$a['tenants'] ?></td>
  <td class="num font-bold"><?= money($a['let_units'] * az_price(), false) ?></td><td class="text-xs"><?= $a['last_active_at'] ? time_ago($a['last_active_at']) : '—' ?></td><td class="text-xs"><?= fdate($a['created_at']) ?></td></tr>
<?php endforeach; ?></tbody></table></div><?= $rows ? '' : ui_empty('fa-building-user', 'No accounts match') ?><?= $pager ?></div>
