<?php
$t = one("SELECT t.*, a.name acc, a.code, a.id aid FROM az_tickets t JOIN acc_accounts a ON a.id = t.account_id WHERE t.id = ?", [(int)($_GET['id'] ?? 0)]);
if (!$t) { echo '<div class="ny-panel">' . ui_empty('fa-life-ring', 'Ticket not found') . '</div>'; return; }
$title = e($t['subject']); $subtitle = e($t['number']) . ' · <a class="underline" href="' . e(az_page('account', ['id' => $t['aid']])) . '">' . e($t['acc']) . '</a> · ' . pill($t['status']) . ' ' . pill($t['priority']);
$msgs = all("SELECT m.*, CASE WHEN m.author_type = 'azania' THEN (SELECT name FROM az_admins WHERE id = m.author_id) ELSE (SELECT name FROM acc_users WHERE id = m.author_id) END who FROM az_ticket_messages m WHERE m.ticket_id = ? ORDER BY m.created_at", [$t['id']]);
$admins = all("SELECT id, name FROM az_admins WHERE is_active = 1 ORDER BY name");
$api = fn($r) => e(url('azania/api.php', ['r' => $r]));
?>
<div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">
<div>
  <div class="space-y-4">
  <?php foreach ($msgs as $m): $us = $m['author_type'] === 'azania'; ?>
    <div class="flex <?= $us ? 'justify-end' : '' ?>"><div class="max-w-[88%] rounded-xl px-4 py-3 text-sm <?= $m['is_internal'] ? 'bg-amber-50 border border-amber-300 text-amber-950' : ($us ? 'bg-nav text-navink' : 'ny-panel') ?>">
      <p class="text-[11px] font-bold opacity-70 mb-1"><?= $m['is_internal'] ? '<i class="fa-solid fa-lock"></i> Internal note · ' : '' ?><?= e($m['who'] ?? ($us ? 'Azania' : 'Customer')) ?> · <?= fdatetime($m['created_at']) ?></p>
      <p class="whitespace-pre-line"><?= e($m['body']) ?></p>
      <?php if ($m['attachment_path']): ?><a class="inline-block mt-2 underline text-xs" target="_blank" href="<?= e(url('file.php', ['f' => $m['attachment_path'], 's' => 'z'])) ?>"><i class="fa-solid fa-paperclip"></i> Attachment</a><?php endif; ?></div></div>
  <?php endforeach; ?>
  </div>
  <form class="ny-panel p-4 mt-5 space-y-3" data-ajax="<?= $api('ticket-reply') ?>"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
    <textarea name="body" rows="4" class="ny-input" placeholder="Write a reply to <?= e($t['acc']) ?>…" required></textarea>
    <div class="flex flex-wrap items-center gap-3"><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="internal" value="1"> Internal note (customer can't see)</label>
      <?= ui_select('status', ui_kv_options(['pending_customer' => 'Reply & wait on customer', 'resolved' => 'Reply & mark resolved', 'pending_azania' => 'Keep with Azania'], 'pending_customer'), 'class="ny-select !w-auto"') ?>
      <button class="ny-btn-accent ml-auto"><i class="fa-solid fa-paper-plane"></i>Send</button></div></form>
</div>
<form class="ny-panel p-5 space-y-3 xl:sticky xl:top-20" data-ajax="<?= $api('ticket-update') ?>"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>"><h3 class="ny-section-title"><i class="fa-solid fa-sliders"></i>Ticket</h3>
  <?= ui_field('Status', ui_select('status', ui_kv_options(['open' => 'Open', 'pending_azania' => 'Waiting on Azania', 'pending_customer' => 'Waiting on customer', 'resolved' => 'Resolved', 'closed' => 'Closed'], $t['status']))) ?>
  <?= ui_field('Priority', ui_select('priority', ui_kv_options(['low' => 'Low', 'normal' => 'Normal', 'high' => 'High', 'urgent' => 'Urgent'], $t['priority']))) ?>
  <?= ui_field('Assigned to', ui_select('assigned_to', ui_kv_options(array_column($admins, 'name', 'id'), $t['assigned_to'], 'Nobody'))) ?>
  <p class="text-xs text-muted">Type: <?= ucfirst($t['category']) ?> · opened <?= fdatetime($t['created_at']) ?></p>
  <button class="ny-btn-ghost w-full">Update</button></form>
</div>
