<?php
$type = (string)($_GET['type'] ?? ''); $q = trim((string)($_GET['q'] ?? ''));
$w = ['1=1']; $p = [];
if (in_array($type, ['azania', 'user', 'tenant', 'system'], true)) { $w[] = 'l.actor_type = ?'; $p[] = $type; }
if ($q !== '') { $w[] = '(l.summary LIKE ? OR l.action LIKE ? OR a.name LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$where = implode(' AND ', $w);
[$lim, $off, $pager] = ui_paginate((int)val("SELECT COUNT(*) FROM az_audit l LEFT JOIN acc_accounts a ON a.id = l.account_id WHERE $where", $p), 50);
$rows = all("SELECT l.*, a.name acc FROM az_audit l LEFT JOIN acc_accounts a ON a.id = l.account_id WHERE $where ORDER BY l.id DESC LIMIT $lim OFFSET $off", $p);
$subtitle = 'Every sign-in, plan change, payment and Azania action';
echo ui_filter_open(); ?>
<?= ui_field('Search', ui_input('q', $q, 'text', 'placeholder="Action, summary or account"'), 'flex-1 min-w-[200px]') ?><?= ui_field('Who', ui_select('type', ui_kv_options(['azania' => 'Azania team', 'user' => 'Account users', 'tenant' => 'Tenants', 'system' => 'System / cron'], $type, 'Anyone'))) ?>
<?= ui_filter_close() ?>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>When</th><th>Who</th><th>Account</th><th>What</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="text-xs whitespace-nowrap"><?= fdatetime($r['created_at']) ?></td><td class="text-xs"><?= e($r['actor_type']) ?><?= $r['actor_id'] ? ' #' . (int)$r['actor_id'] : '' ?></td><td class="text-sm"><?= $r['account_id'] ? '<a class="underline" href="' . e(az_page('account', ['id' => $r['account_id']])) . '">' . e($r['acc']) . '</a>' : '—' ?></td><td class="text-sm"><b class="text-xs text-muted"><?= e($r['action']) ?></b> <?= e($r['summary']) ?></td><td class="text-xs text-muted"><?= e($r['ip']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-clock-rotate-left', 'Nothing logged') ?><?= $pager ?></div>
