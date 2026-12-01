<?php
$st = (string)($_GET['status'] ?? 'waiting');
$w = ['waiting' => "t.status IN ('open','pending_azania')", 'customer' => "t.status = 'pending_customer'", 'done' => "t.status IN ('resolved','closed')", 'mine' => 't.assigned_to = ' . (int)$az['id'] . " AND t.status NOT IN ('resolved','closed')", 'all' => '1=1'][$st] ?? "t.status IN ('open','pending_azania')";
$cnt = fn($x) => (int)val("SELECT COUNT(*) FROM az_tickets t WHERE $x");
echo ui_tabs(['waiting' => ['Waiting on us', 'fa-inbox', $cnt("t.status IN ('open','pending_azania')")], 'mine' => ['Mine', 'fa-user'], 'customer' => ['Waiting on customer', 'fa-hourglass'], 'done' => ['Resolved'], 'all' => ['All']], $st, 'status');
[$lim, $off, $pager] = ui_paginate($cnt($w), 30);
$rows = all("SELECT t.*, a.name acc, a.plan, a.plan_status, ad.name agent, (SELECT COUNT(*) FROM az_ticket_messages m WHERE m.ticket_id = t.id AND m.is_internal = 0) msgs FROM az_tickets t JOIN acc_accounts a ON a.id = t.account_id LEFT JOIN az_admins ad ON ad.id = t.assigned_to WHERE $w ORDER BY FIELD(t.priority,'urgent','high','normal','low'), t.last_message_at DESC LIMIT $lim OFFSET $off");
?>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>Ticket</th><th>Account</th><th>Type</th><th>Priority</th><th>Status</th><th>With</th><th>Last message</th></tr></thead><tbody>
<?php foreach ($rows as $t): ?><tr data-href="<?= e(az_page('ticket', ['id' => $t['id']])) ?>"><td><b class="text-sm"><?= e($t['subject']) ?></b><span class="block text-xs text-muted"><?= e($t['number']) ?> · <?= (int)$t['msgs'] ?> messages</span></td><td class="text-sm"><?= e($t['acc']) ?> <?= $t['plan'] === 'premium' ? '<i class="fa-solid fa-crown text-[#C9A227] text-xs"></i>' : '' ?></td><td class="text-xs"><?= ucfirst($t['category']) ?></td><td><?= pill($t['priority']) ?></td><td><?= pill($t['status']) ?></td><td class="text-xs"><?= e($t['agent'] ?? '—') ?></td><td class="text-xs"><?= time_ago($t['last_message_at']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-mug-hot', 'Nothing here') ?><?= $pager ?></div>
