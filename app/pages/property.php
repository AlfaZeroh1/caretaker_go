<?php
$props = all("SELECT p.*, (SELECT COUNT(*) FROM ppt_units u WHERE u.property_id = p.id) n, (SELECT COUNT(*) FROM ppt_units u WHERE u.property_id = p.id AND u.status = 'occupied') o, (SELECT COALESCE(SUM(rent),0) FROM ppt_units u WHERE u.property_id = p.id) pot FROM ppt_properties p WHERE p.account_id = ? ORDER BY p.id", [$acc['id']]);
$title = count($props) > 1 ? 'My buildings' : 'My building';
$canAdd = count($props) < free_limit('properties') || feature('multi_property');
$actions = can_manage() ? ($canAdd ? '<button class="ny-btn-accent" data-crud-new="#m-prop" data-title="Add a building"><i class="fa-solid fa-plus"></i>Add building</button>' : premium_button('multi_property', 'Add another building', 'fa-plus', '', 'ny-btn-accent')) : '';
?>
<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
<?php foreach ($props as $p): $pct = $p['n'] ? round($p['o'] / $p['n'] * 100) : 0; ?>
  <div class="ny-panel overflow-hidden">
    <div class="ny-hero p-5 pb-7"><p class="text-xs font-bold uppercase tracking-widest opacity-75"><?= e($p['location'] ?: 'Building') ?></p><p class="font-display text-2xl font-extrabold"><?= e($p['name']) ?></p></div>
    <div class="p-5 space-y-4">
      <div class="grid grid-cols-3 text-center"><div><p class="font-display text-xl font-extrabold"><?= (int)$p['n'] ?></p><p class="text-[11px] uppercase font-bold text-muted">Houses</p></div><div><p class="font-display text-xl font-extrabold"><?= $pct ?>%</p><p class="text-[11px] uppercase font-bold text-muted">Let</p></div><div><p class="font-display text-xl font-extrabold"><?= money($p['pot'], false, true) ?></p><p class="text-[11px] uppercase font-bold text-muted">Rent if full</p></div></div>
      <div class="ny-kpi-bar"><span style="width:<?= $pct ?>%"></span></div>
      <p class="text-sm text-muted"><i class="fa-solid fa-user-gear mr-1"></i>Caretaker: <?= e($p['caretaker_name'] ?: '—') ?> <?= $p['caretaker_phone'] ? '· ' . e($p['caretaker_phone']) : '' ?></p>
      <div class="flex gap-2"><a class="ny-btn-ghost flex-1" href="<?= e(page('units', ['property' => $p['id']])) ?>"><i class="fa-solid fa-door-open"></i>Houses</a><?php if (can_manage()): ?><button class="ny-btn-ghost" data-crud-edit="#m-prop" data-title="Edit building" data-row='<?= e(json_encode(['id' => $p['id'], 'name' => $p['name'], 'location' => $p['location'], 'caretaker_name' => $p['caretaker_name'], 'caretaker_phone' => $p['caretaker_phone'], 'notes' => $p['notes']])) ?>'><i class="fa-solid fa-pen"></i>Edit</button><?php endif; ?></div>
    </div>
  </div>
<?php endforeach; if (!$props) echo '<div class="ny-panel md:col-span-2">' . ui_empty('fa-building', 'No building yet', '', '<a class="ny-btn-accent" href="' . e(page('setup')) . '">Set up my building</a>') . '</div>'; ?>
</div>
<?= ui_modal('m-prop', 'Building', '<input type="hidden" name="id"><div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' . ui_field('Name *', ui_input('name', '', 'text', 'required')) . ui_field('Location', ui_input('location')) . ui_field('Caretaker name', ui_input('caretaker_name')) . ui_field('Caretaker phone', ui_input('caretaker_phone', '', 'tel')) . ui_field('Notes', '<textarea name="notes" class="ny-textarea" rows="2"></textarea>', 'sm:col-span-2') . '</div>', url('app/api.php', ['r' => 'save-property']), 'Save building', 'max-w-xl', 'fa-building') ?>
