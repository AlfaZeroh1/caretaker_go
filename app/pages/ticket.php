<?php
$t = one("SELECT * FROM az_tickets WHERE id = ? AND account_id = ?", [(int)($_GET['id'] ?? 0), $acc['id']]);
if (!$t) { echo '<div class="ny-panel">' . ui_empty('fa-life-ring', 'Not found') . '</div>'; return; }
$msgs = all("SELECT m.*, u.name uname, a.name aname FROM az_ticket_messages m LEFT JOIN acc_users u ON m.author_type = 'user' AND u.id = m.author_id LEFT JOIN az_admins a ON m.author_type = 'azania' AND a.id = m.author_id WHERE m.ticket_id = ? AND m.is_internal = 0 ORDER BY m.created_at", [$t['id']]);
$title = $t['subject']; $subtitle = e($t['number']) . ' · ' . ucfirst($t['category']); $crumbs = [['Help & support', page('help')]];
?>
<div class="max-w-3xl space-y-4">
  <?php foreach ($msgs as $m): $mine = $m['author_type'] === 'user'; ?>
    <div class="flex <?= $mine ? 'justify-end' : '' ?>"><div class="max-w-[85%] rounded-lg p-4 <?= $mine ? 'bg-accent text-accentink' : 'ny-panel' ?>">
      <p class="text-xs font-bold <?= $mine ? 'opacity-80' : 'text-accent' ?>"><?= $mine ? e($m['uname'] ?? 'You') : '<i class="fa-solid fa-headset"></i> ' . e(($m['aname'] ?? 'Support') . ' · Nyatta Ploti') ?> · <?= time_ago($m['created_at']) ?></p>
      <p class="text-sm mt-1 whitespace-pre-line"><?= e($m['body']) ?></p><?php if ($m['attachment_path']): ?><a class="text-xs underline mt-1 inline-block" target="_blank" href="<?= e(file_url($m['attachment_path'])) ?>"><i class="fa-solid fa-paperclip"></i> Attachment</a><?php endif; ?></div></div>
  <?php endforeach; ?>
  <?php if ($t['status'] !== 'closed'): ?>
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'ticket-reply'])) ?>" class="ny-panel p-4 space-y-3" enctype="multipart/form-data"><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
    <textarea name="body" class="ny-textarea" rows="3" placeholder="Write a reply…"></textarea>
    <div class="flex flex-wrap items-center gap-3"><input type="file" name="attachment" accept="image/*,application/pdf" class="text-xs"><label class="ny-switch text-sm"><input type="checkbox" name="resolved" value="1">This is sorted</label><button class="ny-btn-accent ml-auto"><i class="fa-solid fa-paper-plane"></i>Send</button></div></form>
  <?php else: ?><p class="text-sm text-muted text-center">This request is closed. Open a new one any time.</p><?php endif; ?>
</div>
