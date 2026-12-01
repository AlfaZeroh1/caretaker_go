<?php
if (!feature('repairs', $acc)) { echo t_locked('Reporting repairs', 'call or text your caretaker' . ($acc['phone'] ? ' on <b>' . e($acc['phone']) . '</b>' : '') . '.'); return; }
$rows = all("SELECT * FROM ops_requests WHERE tenant_id = ? ORDER BY created_at DESC LIMIT 50", [$t['id']]);
$cats = ['plumbing' => 'Plumbing / leaks', 'electrical' => 'Electrical / lights', 'water' => 'Water supply', 'security' => 'Security / locks', 'cleaning' => 'Cleaning / garbage', 'structure' => 'Doors, windows, walls', 'other' => 'Something else'];
?>
<div class="flex justify-end mb-4"><button class="ny-btn-accent" data-modal-open="#m-req"><i class="fa-solid fa-plus"></i>Report a problem</button></div>
<div class="ny-panel divide-y divide-line overflow-hidden">
<?php foreach ($rows as $r): ?>
  <a href="<?= e(t_page('request', ['id' => $r['id']])) ?>" class="flex items-center gap-3 p-4 hover:bg-surface2/50"><span class="flex-1 min-w-0"><b class="block truncate"><?= e($r['title']) ?></b><span class="text-xs text-muted"><?= e($r['number']) ?> · <?= time_ago($r['created_at']) ?></span></span><?= pill($r['status']) ?></a>
<?php endforeach; if (!$rows) echo ui_empty('fa-screwdriver-wrench', 'No repairs reported', 'Something broken? Report it here and follow progress.'); ?>
</div>
<?= ui_modal('m-req', 'Report a problem', ui_field('What\'s wrong? *', ui_input('title', '', 'text', 'required maxlength="160" placeholder="e.g. Kitchen sink is leaking"')) . ui_field('Type', ui_select('category', ui_kv_options($cats, 'plumbing'))) . ui_field('More details', '<textarea name="details" rows="3" class="ny-input" placeholder="Where exactly, since when…"></textarea>') . '<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="urgent" value="1" class="accent-[rgb(var(--ny-accent))]"> It\'s urgent (water everywhere, no power, security)</label>' . ui_field('Photo <span class="font-normal text-muted">(optional)</span>', '<input type="file" name="photo" accept="image/*" capture="environment" class="ny-input !py-2">'), url('t/api.php', ['r' => 'request-create']), 'Send to caretaker', 'max-w-lg', 'fa-screwdriver-wrench') ?>
