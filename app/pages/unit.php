<?php
$u = one("SELECT u.*, p.name property FROM ppt_units u JOIN ppt_properties p ON p.id = u.property_id WHERE u.id = ? AND u.account_id = ?", [(int)($_GET['id'] ?? 0), $acc['id']]);
if (!$u) { echo '<div class="ny-panel">' . ui_empty('fa-door-open', 'House not found') . '</div>'; return; }
$tc = one("SELECT tc.*, t.name, t.phone, t.id tid FROM ppt_tenancies tc JOIN ppt_tenants t ON t.id = tc.tenant_id WHERE tc.unit_id = ? AND tc.status = 'active'", [$u['id']]);
$hist = all("SELECT tc.*, t.name FROM ppt_tenancies tc JOIN ppt_tenants t ON t.id = tc.tenant_id WHERE tc.unit_id = ? ORDER BY tc.start_date DESC", [$u['id']]);
$bills = all("SELECT i.*, t.name FROM bil_invoices i JOIN ppt_tenants t ON t.id = i.tenant_id WHERE i.unit_id = ? ORDER BY i.issue_date DESC LIMIT 12", [$u['id']]);
$reads = all("SELECT * FROM ppt_readings WHERE unit_id = ? ORDER BY period DESC LIMIT 6", [$u['id']]);
$title = 'House ' . $u['unit_no']; $subtitle = e($u['property']) . ' · ' . e(UNIT_TYPES[$u['unit_type']]) . ' · ' . e($u['floor_label'] ?: 'Floor ' . $u['floor_no']);
$crumbs = [['Houses', page('units', ['property' => $u['property_id']])]];
if (can_manage()) $actions = '<button class="ny-btn-ghost" data-crud-edit="#m-unit" data-title="Edit house" data-row=\'' . e(json_encode($u)) . '\'><i class="fa-solid fa-pen"></i>Edit</button>';
$actions .= $tc ? '' : '<a class="ny-btn-accent" href="' . e(page('move-in', ['unit' => $u['id']])) . '"><i class="fa-solid fa-key"></i>Move someone in</a>';
?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_340px] gap-6 items-start">
  <div class="space-y-6">
    <div class="ny-panel p-5">
      <?php if ($tc): $bal = tenant_balance((int)$tc['tid']); ?>
        <div class="flex flex-wrap items-center gap-4"><?= ui_avatar($tc['name'], 'h-12 w-12 text-sm') ?><div class="flex-1 min-w-0"><p class="text-xs font-bold uppercase tracking-wider text-muted">Lives here</p><a href="<?= e(page('tenant', ['id' => $tc['tid']])) ?>" class="font-display text-xl font-extrabold hover:text-accent"><?= e($tc['name']) ?></a><p class="text-sm text-muted"><?= e($tc['phone']) ?> · since <?= fdate($tc['start_date']) ?></p></div>
          <div class="text-right"><p class="text-xs text-muted">Rent</p><p class="font-extrabold"><?= money($tc['rent']) ?></p><p class="text-xs <?= $bal > 0 ? 'text-red-600 font-bold' : 'text-emerald-600' ?>"><?= $bal > 0 ? 'Owes ' . money($bal) : ($bal < 0 ? money(-$bal) . ' credit' : 'Up to date') ?></p></div></div>
      <?php else: echo ui_empty('fa-key', 'This house is ' . ($u['status'] === 'maintenance' ? 'under repair' : 'vacant'), 'Asking rent ' . money($u['rent']) . ' · deposit ' . money($u['deposit']), '<a class="ny-btn-accent" href="' . e(page('move-in', ['unit' => $u['id']])) . '"><i class="fa-solid fa-key"></i>Move someone in</a>'); endif; ?>
    </div>
    <div class="ny-panel overflow-hidden"><div class="px-5 py-4"><h3 class="ny-section-title"><i class="fa-solid fa-file-invoice"></i>Bills for this house</h3></div>
      <table class="ny-table"><thead><tr><th>Bill</th><th>Tenant</th><th>Due</th><th>Status</th><th class="num">Amount</th><th class="num">Balance</th></tr></thead><tbody>
      <?php foreach ($bills as $b): ?><tr data-href="<?= e(page('bill', ['id' => $b['id']])) ?>"><td><b><?= e($b['number']) ?></b><span class="block text-xs text-muted"><?= $b['period'] ? month_label($b['period']) : ucfirst($b['kind']) ?></span></td><td class="text-sm"><?= e($b['name']) ?></td><td class="text-xs"><?= fdate($b['due_date']) ?></td><td><?= pill($b['status']) ?></td><td class="num"><?= money($b['total'], false) ?></td><td class="num font-bold"><?= money($b['balance'], false) ?></td></tr><?php endforeach; ?>
      </tbody></table><?= $bills ? '' : ui_empty('fa-file-invoice', 'No bills yet') ?></div>
  </div>
  <div class="space-y-6">
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-circle-info"></i>Details</h3>
      <dl class="text-sm space-y-2"><?php foreach ([['Asking rent', money($u['rent'])], ['Deposit', money($u['deposit'])], ['Type', UNIT_TYPES[$u['unit_type']]], ['Water meter', $u['water_meter_no'] ?: '—'], ['Status', ucfirst($u['status'])]] as [$k, $v]): ?><div class="flex justify-between gap-3"><dt class="text-muted"><?= $k ?></dt><dd class="font-semibold text-right"><?= e($v) ?></dd></div><?php endforeach; ?></dl></div>
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-droplet"></i>Water readings <?= feature('meters') ? '' : pl_badge() ?></h3>
      <?php if ($reads): foreach ($reads as $r): ?><div class="flex justify-between text-sm py-1.5 border-b border-line last:border-0"><span><?= month_label($r['period']) ?></span><span class="text-muted"><?= num($r['units_used'], 1) ?> m³</span><b><?= money($r['amount'], false) ?></b></div><?php endforeach; else: ?><p class="text-sm text-muted">No readings yet. <?= feature('meters') ? '<a class="text-accent font-bold" href="' . e(page('meters')) . '">Record readings</a>' : 'Water billing comes with Premium.' ?></p><?php endif; ?></div>
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-clock-rotate-left"></i>Who has lived here</h3>
      <?php foreach ($hist as $h): ?><div class="text-sm py-1.5 border-b border-line last:border-0"><b><?= e($h['name']) ?></b><span class="block text-xs text-muted"><?= fdate($h['start_date']) ?> → <?= $h['status'] === 'active' ? 'now' : fdate($h['end_date']) ?> · <?= money($h['rent'], false) ?></span></div><?php endforeach; if (!$hist) echo '<p class="text-sm text-muted">Nobody yet.</p>'; ?></div>
  </div>
</div>
<?php if (can_manage()) echo ui_modal('m-unit', 'House', '<input type="hidden" name="id"><input type="hidden" name="property_id" value="' . (int)$u['property_id'] . '"><div class="grid grid-cols-2 gap-4">'
    . ui_field('House number *', ui_input('unit_no', '', 'text', 'required')) . ui_field('Type', ui_select('unit_type', ui_kv_options(UNIT_TYPES)))
    . ui_field('Monthly rent *', ui_input('rent', '', 'number', 'required step="any"')) . ui_field('Deposit', ui_input('deposit', '', 'number', 'step="any"'))
    . ui_field('Floor number', ui_input('floor_no', 0, 'number')) . ui_field('Floor name', ui_input('floor_label')) . ui_field('Water meter no.', ui_input('water_meter_no'))
    . ($tc ? '' : ui_field('Status', ui_select('status', ui_kv_options(['vacant' => 'Available', 'maintenance' => 'Under repair'])))) . '</div>'
    . ($tc || val("SELECT 1 FROM bil_invoices WHERE unit_id = ?", [$u['id']]) ? '' : '<button type="button" class="text-sm text-red-600 font-bold" data-action="' . e(url('app/api.php', ['r' => 'delete-unit'])) . '" data-payload=\'{"id":' . (int)$u['id'] . '}\' data-confirm="Delete this house?"><i class="fa-regular fa-trash-can"></i> Delete this house</button>'),
    url('app/api.php', ['r' => 'save-unit']), 'Save house', 'max-w-xl', 'fa-door-open');
