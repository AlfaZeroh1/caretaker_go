<?php
$aid = (int)$acc['id'];
$props = all("SELECT * FROM ppt_properties WHERE account_id = ? ORDER BY id", [$aid]);
if (!$props) { echo '<div class="ny-panel">' . ui_empty('fa-building', 'Add your building first', 'Then create its houses in one go.', '<a class="ny-btn-accent" href="' . e(page('setup')) . '">Set up my building</a>') . '</div>'; return; }
$pid = (int)($_GET['property'] ?? $props[0]['id']); $prop = array_values(array_filter($props, fn($p) => (int)$p['id'] === $pid))[0] ?? $props[0]; $pid = (int)$prop['id'];
$st = (string)($_GET['status'] ?? '');
$rows = all("SELECT u.*, t.id tid, t.name tenant, tc.rent cur_rent, (SELECT COALESCE(SUM(balance),0) FROM bil_invoices i WHERE i.unit_id = u.id AND i.status IN ('unpaid','partial') AND i.due_date < CURDATE()) owing
    FROM ppt_units u LEFT JOIN ppt_tenancies tc ON tc.unit_id = u.id AND tc.status = 'active' LEFT JOIN ppt_tenants t ON t.id = tc.tenant_id WHERE u.account_id = ? AND u.property_id = ?" . (in_array($st, ['vacant', 'occupied', 'maintenance'], true) ? " AND u.status = '$st'" : '') . " ORDER BY u.floor_no, u.unit_no", [$aid, $pid]);
$byFloor = []; foreach ($rows as $r) $byFloor[$r['floor_label'] ?: 'Floor ' . $r['floor_no']][] = $r;
$cnt = one("SELECT COUNT(*) n, SUM(status='occupied') occ, SUM(status='vacant') vac, SUM(status='maintenance') mnt FROM ppt_units WHERE property_id = ?", [$pid]);
$title = 'Houses'; $subtitle = e($prop['name']) . ' · ' . (int)$cnt['n'] . ' houses · ' . (int)$cnt['occ'] . ' let · ' . (int)$cnt['vac'] . ' vacant';
if (can_manage()) $actions = '<button class="ny-btn-ghost" data-modal-open="#m-gen"><i class="fa-solid fa-wand-magic-sparkles"></i>Add many</button><button class="ny-btn-accent" data-crud-new="#m-unit" data-title="New house"><i class="fa-solid fa-plus"></i>Add a house</button>';
?>
<div class="flex flex-wrap items-center gap-2 mb-5">
  <?php if (count($props) > 1): ?><select class="ny-select !w-auto !py-2" onchange="location.href='<?= e(page('units')) ?>&property='+this.value"><?php foreach ($props as $p) echo '<option value="' . $p['id'] . '"' . ($p['id'] == $pid ? ' selected' : '') . '>' . e($p['name']) . '</option>'; ?></select><?php endif; ?>
  <?php foreach (['' => 'All', 'occupied' => 'Let', 'vacant' => 'Vacant', 'maintenance' => 'Under repair'] as $k => $l): ?><a href="<?= e(page('units', ['property' => $pid, 'status' => $k])) ?>" class="ny-chip <?= $st === $k ? '!bg-accent !text-accentink !border-accent' : '' ?>"><?= $l ?></a><?php endforeach; ?>
</div>
<?php foreach ($byFloor as $floor => $list): ?>
  <section class="mb-6"><h3 class="text-xs font-extrabold uppercase tracking-[.16em] text-muted mb-2"><?= e($floor) ?> <span class="font-semibold normal-case tracking-normal">· <?= count($list) ?></span></h3>
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-3">
      <?php foreach ($list as $u): ?>
        <a href="<?= e(page('unit', ['id' => $u['id']])) ?>" class="pl-unit <?= $u['status'] ?> <?= $u['owing'] > 0 ? 'owing' : '' ?>">
          <div class="flex items-center"><b class="font-display text-lg"><?= e($u['unit_no']) ?></b><span class="ml-auto"><?= pill($u['status'], ['occupied' => 'Let', 'vacant' => 'Vacant', 'maintenance' => 'Repair'][$u['status']]) ?></span></div>
          <p class="text-sm font-semibold truncate mt-1"><?= e($u['tenant'] ?: UNIT_TYPES[$u['unit_type']]) ?></p>
          <p class="text-xs text-muted"><?= money($u['cur_rent'] ?: $u['rent'], true) ?>/mo<?= $u['owing'] > 0 ? ' · <b class="text-red-600">owes ' . money($u['owing'], false, true) . '</b>' : '' ?></p>
        </a>
      <?php endforeach; ?>
    </div></section>
<?php endforeach; if (!$rows) echo '<div class="ny-panel">' . ui_empty('fa-door-open', $st ? 'No houses match' : 'No houses yet', $st ? '' : 'Add them one by one or generate the whole building.', can_manage() && !$st ? '<button class="ny-btn-accent" data-modal-open="#m-gen"><i class="fa-solid fa-wand-magic-sparkles"></i>Generate houses</button>' : '') . '</div>';
if (can_manage()) {
    echo ui_modal('m-unit', 'House', '<input type="hidden" name="id"><input type="hidden" name="property_id" value="' . $pid . '"><div class="grid grid-cols-2 gap-4">'
        . ui_field('House number *', ui_input('unit_no', '', 'text', 'required')) . ui_field('Type', ui_select('unit_type', ui_kv_options(UNIT_TYPES, 'one_bed')))
        . ui_field('Monthly rent *', ui_input('rent', '', 'number', 'required step="any"')) . ui_field('Deposit', ui_input('deposit', '', 'number', 'step="any"'))
        . ui_field('Floor number', ui_input('floor_no', 0, 'number')) . ui_field('Floor name', ui_input('floor_label', '', 'text', 'placeholder="Ground floor"'))
        . ui_field('Water meter no.', ui_input('water_meter_no')) . ui_field('Status', ui_select('status', ui_kv_options(['vacant' => 'Available', 'maintenance' => 'Under repair'])))
        . '</div>', url('app/api.php', ['r' => 'save-unit']), 'Save house', 'max-w-xl', 'fa-door-open');
    echo ui_modal('m-gen', 'Add many houses', '<input type="hidden" name="property_id" value="' . $pid . '"><p class="text-sm text-muted">Existing house numbers are skipped, so it\'s safe to run again for a new floor.</p><div class="grid grid-cols-2 gap-4">'
        . ui_field('Floors', ui_input('floors', 1, 'number', 'min="1"')) . ui_field('Houses per floor', ui_input('per_floor', 4, 'number', 'min="1"'))
        . ui_field('Rent', ui_input('rent', '', 'number', 'required step="any"')) . ui_field('Deposit', ui_input('deposit', '', 'number', 'step="any"'))
        . ui_field('Type', ui_select('unit_type', ui_kv_options(UNIT_TYPES))) . ui_field('Numbering', ui_select('style', ui_kv_options(['floors' => 'G01 … 101', 'letters' => 'A1 … B1', 'numbers' => '101 … 201'])))
        . '</div>', url('app/api.php', ['r' => 'generate-units']), 'Create houses', 'max-w-xl', 'fa-wand-magic-sparkles');
}
