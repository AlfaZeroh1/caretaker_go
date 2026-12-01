<?php
$st = (string)($_GET['status'] ?? 'open');
$rows = all("SELECT r.*, u.unit_no, t.name tenant FROM ops_requests r LEFT JOIN ppt_units u ON u.id = r.unit_id LEFT JOIN ppt_tenants t ON t.id = r.tenant_id WHERE r.account_id = ?" . ($st === 'open' ? " AND r.status IN ('new','in_progress')" : ($st === 'done' ? " AND r.status IN ('done','closed')" : '')) . " ORDER BY FIELD(r.priority,'urgent','normal','low'), r.created_at DESC", [$acc['id']]);
$title = 'Repairs'; $subtitle = 'Problems reported by tenants or the caretaker, and what was done';
$actions = feature('repairs') ? '<button class="ny-btn-accent" data-modal-open="#m-rep"><i class="fa-solid fa-plus"></i>Log a repair</button>' : premium_button('repairs', 'Log a repair', 'fa-plus', '', 'ny-btn-accent');
$sample = [['REQ-001', 'B04', 'Kitchen sink leaking', 'plumbing', 'urgent', 'in_progress', 'Juma (plumber)'], ['REQ-002', 'G02', 'Bulb in the corridor is out', 'electrical', 'normal', 'new', null], ['REQ-003', '103', 'Main gate lock is stiff', 'security', 'low', 'done', 'Caretaker']];
$table = function ($items, $sampleMode) {
    $h = '<div class="ny-panel overflow-hidden"><table class="ny-table"><thead><tr><th>Request</th><th>House</th><th>Category</th><th>Priority</th><th>Status</th><th>Fundi</th></tr></thead><tbody>';
    foreach ($items as $r) {
        if ($sampleMode) [$no, $unit, $tt, $cat, $pr, $s, $f] = $r; else { $no = $r['number']; $unit = $r['unit_no']; $tt = $r['title']; $cat = $r['category']; $pr = $r['priority']; $s = $r['status']; $f = $r['fundi']; }
        $h .= '<tr' . ($sampleMode ? '' : ' data-edit=\'' . e(json_encode(['id' => $r['id'], 'status' => $s, 'fundi' => $f, 'cost' => $r['cost']])) . '\' class="cursor-pointer"') . '><td><b>' . e($tt) . '</b><span class="block text-[11px] text-muted">' . e($no) . ($sampleMode ? '' : ' · ' . time_ago($r['created_at']) . ($r['source'] === 'tenant_app' ? ' · from tenant portal' : '')) . '</span></td><td>' . e($unit ?? '—') . '</td><td class="text-sm">' . ucfirst($cat) . '</td><td>' . pill($pr) . '</td><td>' . pill($s, ['new' => 'New', 'in_progress' => 'Being fixed', 'done' => 'Fixed', 'closed' => 'Closed'][$s]) . '</td><td class="text-sm">' . e($f ?: '—') . '</td></tr>';
    }
    return $h . '</tbody></table></div>';
};
?>
<div class="flex gap-2 mb-4"><?php foreach (['open' => 'Open', 'done' => 'Fixed', 'all' => 'All'] as $k => $l): ?><a href="<?= e(page('repairs', ['status' => $k])) ?>" class="ny-chip <?= $st === $k ? '!bg-accent !text-accentink !border-accent' : '' ?>"><?= $l ?></a><?php endforeach; ?></div>
<?php if (feature('repairs')): echo $rows ? $table($rows, false) : '<div class="ny-panel">' . ui_empty('fa-screwdriver-wrench', 'No repairs here', 'Tenants can report problems from their portal, or log one yourself.') . '</div>';
else: echo premium_wall('repairs', $table($sample, true)); endif; ?>
<?php if (feature('repairs')) {
    echo ui_modal('m-rep', 'Log a repair', '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' . ui_field('What\'s wrong? *', ui_input('title', '', 'text', 'required'), 'sm:col-span-2') . ui_field('House', ui_select('unit_id', ui_options(all("SELECT id, unit_no FROM ppt_units WHERE account_id = ? ORDER BY floor_no, unit_no", [$acc['id']]), 'id', 'unit_no', null, 'Common area / none')))
        . ui_field('Category', ui_select('category', ui_kv_options(['plumbing' => 'Plumbing', 'electrical' => 'Electrical', 'water' => 'Water', 'security' => 'Security', 'cleaning' => 'Cleaning', 'structure' => 'Building', 'other' => 'Other']))) . ui_field('Priority', ui_select('priority', ui_kv_options(['normal' => 'Normal', 'urgent' => 'Urgent', 'low' => 'Low'])))
        . ui_field('Fundi', ui_input('fundi')) . ui_field('Details', '<textarea name="details" class="ny-textarea" rows="2"></textarea>', 'sm:col-span-2') . ui_field('Photo', '<input type="file" name="photo" accept="image/*" class="ny-input !py-2">', 'sm:col-span-2') . '</div>', url('app/api.php', ['r' => 'repair-save']), 'Log repair', 'max-w-2xl', 'fa-screwdriver-wrench');
    echo ui_modal('m-repup', 'Update repair', '<input type="hidden" name="id"><div class="grid grid-cols-2 gap-4">' . ui_field('Status', ui_select('status', ui_kv_options(['new' => 'New', 'in_progress' => 'Being fixed', 'done' => 'Fixed', 'closed' => 'Closed']))) . ui_field('Fundi', ui_input('fundi'))
        . ui_field('Cost (KSh)', ui_input('cost', '', 'number', 'step="any"')) . '<label class="ny-switch mt-6"><input type="checkbox" name="as_expense" value="1" checked>Record cost as an expense</label></div>' . ui_field('Update for the tenant', '<textarea name="body" class="ny-textarea" rows="2" placeholder="e.g. Fundi coming tomorrow at 10am"></textarea>'), url('app/api.php', ['r' => 'repair-update']), 'Save update', 'max-w-lg', 'fa-screwdriver-wrench');
    page_script('<script>$(document).on("click","[data-edit]",function(){NY.fillForm($("#m-repup form"),$(this).data("edit"));NY.openModal("#m-repup")})' . (!empty($_GET['new']) ? ';$(()=>NY.openModal("#m-rep"))' : '') . '</script>');
} elseif (!empty($_GET['new'])) page_script('<script>$(()=>NY.openModal("#m-upgrade"))</script>');
