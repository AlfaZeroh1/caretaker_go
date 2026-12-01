<?php
$back = t_page('requests');
if (!feature('repairs', $acc)) { echo t_locked('Reporting repairs'); return; }
$r = one("SELECT * FROM ops_requests WHERE id = ? AND tenant_id = ?", [(int)($_GET['id'] ?? 0), $t['id']]);
if (!$r) { echo ui_empty('fa-screwdriver-wrench', 'Not found'); return; }
$title = $r['title'];
$ups = all("SELECT * FROM ops_request_updates WHERE request_id = ? ORDER BY created_at", [$r['id']]);
?>
<div class="ny-panel p-5"><div class="flex flex-wrap gap-2 items-center text-sm"><?= pill($r['status']) ?><span class="text-muted"><?= e($r['number']) ?> · reported <?= fdatetime($r['created_at']) ?></span><?= $r['priority'] === 'urgent' ? pill('urgent', 'Urgent', 'red') : '' ?></div>
  <?php if ($r['details']): ?><p class="mt-3 whitespace-pre-line"><?= e($r['details']) ?></p><?php endif; ?>
  <?php if ($r['photo_path']): ?><img src="<?= e(file_url($r['photo_path'])) ?>" class="mt-3 rounded-lg max-h-72" alt=""><?php endif; ?>
  <?php if ($r['fundi']): ?><p class="text-sm mt-3"><i class="fa-solid fa-user-gear text-accent mr-1"></i>Fundi: <b><?= e($r['fundi']) ?></b></p><?php endif; ?></div>
<div class="space-y-3 mt-5">
<?php foreach ($ups as $u): $mine = $u['author_type'] === 'tenant'; ?>
  <div class="flex <?= $mine ? 'justify-end' : '' ?>"><div class="max-w-[85%] rounded-xl px-4 py-2.5 text-sm <?= $mine ? 'bg-accent text-accentink' : 'ny-panel' ?>"><p class="whitespace-pre-line"><?= e($u['body']) ?></p><p class="text-[10px] opacity-70 mt-1"><?= $mine ? 'You' : e($acc['name']) ?> · <?= time_ago($u['created_at']) ?></p></div></div>
<?php endforeach; ?>
</div>
<?php if (!in_array($r['status'], ['closed'], true)): ?><form data-ajax="<?= e(url('t/api.php', ['r' => 'request-comment'])) ?>" class="ny-panel p-3 mt-4 flex gap-2"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input name="body" class="ny-input flex-1" placeholder="Add a message…" required maxlength="1000"><button class="ny-btn-accent"><i class="fa-solid fa-paper-plane"></i></button></form><?php endif; ?>
