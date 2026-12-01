<?php
if (!feature('notices', $acc)) { echo t_locked('Building notices', 'notices are shared on the notice board or by your caretaker.'); return; }
$rows = all("SELECT * FROM ops_notices WHERE account_id = ? AND (property_id IS NULL OR property_id = (SELECT u.property_id FROM ppt_tenancies tc JOIN ppt_units u ON u.id = tc.unit_id WHERE tc.tenant_id = ? ORDER BY tc.status = 'active' DESC LIMIT 1)) ORDER BY created_at DESC LIMIT 40", [$acc['id'], $t['id']]);
?>
<div class="space-y-3">
<?php foreach ($rows as $n): ?><article class="ny-panel p-5 <?= $n['is_urgent'] ? 'border-red-300' : '' ?>"><div class="flex items-center gap-2"><?= $n['is_urgent'] ? pill('urgent', 'Urgent', 'red') : '' ?><span class="text-xs text-muted"><?= fdatetime($n['created_at']) ?></span></div><h2 class="font-display text-lg font-extrabold mt-1"><?= e($n['title']) ?></h2><p class="text-sm mt-2 whitespace-pre-line"><?= e($n['body']) ?></p></article><?php endforeach; ?>
<?php if (!$rows) echo '<div class="ny-panel">' . ui_empty('fa-bullhorn', 'No notices', 'Notices from ' . e($acc['name']) . ' appear here.') . '</div>'; ?>
</div>
