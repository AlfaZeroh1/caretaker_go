<?php
$ch = (string)($_GET['channel'] ?? ''); $q = trim((string)($_GET['q'] ?? ''));
$w = ['1=1']; $p = [];
if (in_array($ch, ['sms', 'email'], true)) { $w[] = 'm.channel = ?'; $p[] = $ch; }
if ($q !== '') { $w[] = '(m.to_address LIKE ? OR m.body LIKE ? OR m.kind LIKE ?)'; array_push($p, "%$q%", "%$q%", "%$q%"); }
$where = implode(' AND ', $w);
[$lim, $off, $pager] = ui_paginate((int)val("SELECT COUNT(*) FROM ops_messages m WHERE $where", $p), 50);
$rows = all("SELECT m.*, a.name acc FROM ops_messages m LEFT JOIN acc_accounts a ON a.id = m.account_id WHERE $where ORDER BY m.id DESC LIMIT $lim OFFSET $off", $p);
$sim = (int)val("SELECT COUNT(*) FROM ops_messages WHERE status = 'simulated'");
$subtitle = 'Every SMS and email the platform sent' . ($sim ? ' · ' . num($sim) . ' simulated (no gateway connected yet)' : '');
echo ui_filter_open(); ?>
<?= ui_field('Search', ui_input('q', $q, 'text', 'placeholder="Phone, email, text or kind"'), 'flex-1 min-w-[200px]') ?><?= ui_field('Channel', ui_select('channel', ui_kv_options(['sms' => 'SMS', 'email' => 'Email'], $ch, 'Both'))) ?>
<?= ui_filter_close() ?>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>When</th><th>Account</th><th>To</th><th>Kind</th><th>Message</th><th>Status</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td class="text-xs whitespace-nowrap"><?= fdatetime($r['created_at']) ?></td><td class="text-sm"><?= e($r['acc'] ?? 'Azania') ?></td><td class="text-sm"><i class="fa-solid <?= $r['channel'] === 'sms' ? 'fa-comment-sms' : 'fa-envelope' ?> text-muted mr-1"></i><?= e($r['to_address']) ?></td><td class="text-xs"><?= e($r['kind']) ?></td><td class="text-sm max-w-md"><?= $r['subject'] ? '<b>' . e($r['subject']) . '</b><br>' : '' ?><span class="text-muted"><?= e(excerpt(strip_tags($r['body']), 140)) ?></span></td><td><?= pill($r['status'], null, ['sent' => 'green', 'failed' => 'red', 'simulated' => 'amber', 'queued' => 'slate'][$r['status']]) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-envelope-open-text', 'No messages yet') ?><?= $pager ?></div>
