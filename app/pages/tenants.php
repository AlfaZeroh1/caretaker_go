<?php
$aid = (int)$acc['id']; $q = trim((string)($_GET['q'] ?? '')); $show = (string)($_GET['show'] ?? 'current');
$where = "t.account_id = ?"; $p = [$aid];
if ($q !== '') { $where .= " AND (t.name LIKE ? OR t.phone LIKE ? OR u.unit_no LIKE ? OR t.number LIKE ?)"; array_push($p, "%$q%", '%' . preg_replace('/\D/', '', $q) . '%', "%$q%", "%$q%"); }
if ($show === 'current') $where .= " AND tc.id IS NOT NULL"; elseif ($show === 'past') $where .= " AND tc.id IS NULL";
$rows = all("SELECT t.*, u.unit_no, tc.rent, tc.start_date, (SELECT COALESCE(SUM(balance),0) FROM bil_invoices i WHERE i.tenant_id = t.id AND i.status IN ('unpaid','partial')) owed
    FROM ppt_tenants t LEFT JOIN ppt_tenancies tc ON tc.tenant_id = t.id AND tc.status = 'active' LEFT JOIN ppt_units u ON u.id = tc.unit_id WHERE $where ORDER BY u.floor_no IS NULL, u.floor_no, u.unit_no, t.name", $p);
$title = 'Tenants'; $subtitle = plural(count($rows), 'tenant') . ($show === 'current' ? ' living here now' : '');
$actions = (feature('exports') ? '<a class="ny-btn-ghost" href="' . e(url('app/export.php', ['what' => 'tenants'])) . '"><i class="fa-solid fa-file-csv"></i>Export</a>' : premium_button('exports', 'Export', 'fa-file-csv', ''))
    . '<button class="ny-btn-ghost" data-crud-new="#m-tenant" data-title="Add a tenant"><i class="fa-solid fa-user-plus"></i>Add tenant</button><a class="ny-btn-accent" href="' . e(page('move-in')) . '"><i class="fa-solid fa-key"></i>Move in</a>';
?>
<form method="get" class="flex flex-wrap gap-2 mb-4"><input type="hidden" name="r" value="tenants">
  <div class="ny-input-group flex-1 min-w-[220px]"><i class="fa-solid fa-magnifying-glass"></i><input name="q" value="<?= e($q) ?>" class="ny-input" placeholder="Name, phone or house…"></div>
  <select name="show" class="ny-select !w-auto" onchange="this.form.submit()"><?= ui_kv_options(['current' => 'Living here now', 'past' => 'Moved out / not housed', 'all' => 'Everyone'], $show) ?></select>
</form>
<div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>Tenant</th><th>House</th><th>Phone</th><th class="num">Rent</th><th>Portal</th><th class="num">Owes</th></tr></thead><tbody>
<?php foreach ($rows as $t): ?><tr data-href="<?= e(page('tenant', ['id' => $t['id']])) ?>"><td><div class="flex items-center gap-2.5"><?= ui_avatar($t['name'], 'h-8 w-8') ?><div><b class="text-sm"><?= e($t['name']) ?></b><span class="block text-[11px] text-muted"><?= e($t['number']) ?></span></div></div></td>
  <td><?= $t['unit_no'] ? '<b>' . e($t['unit_no']) . '</b>' : '<span class="text-muted text-xs">—</span>' ?></td><td class="text-sm"><?= e($t['phone']) ?></td><td class="num"><?= $t['rent'] ? money($t['rent'], false) : '—' ?></td>
  <td><?= pill($t['portal_status'], ['none' => 'Not yet', 'invited' => 'Invited', 'active' => 'Active', 'disabled' => 'Paused'][$t['portal_status']]) ?></td>
  <td class="num <?= $t['owed'] > 0 ? 'font-extrabold text-red-600' : 'text-muted' ?>"><?= money($t['owed'], false) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= $rows ? '' : ui_empty('fa-users', $q ? 'No tenant matches "' . $q . '"' : 'No tenants yet', 'Move your first tenant into a house.', '<a class="ny-btn-accent" href="' . e(page('move-in')) . '"><i class="fa-solid fa-key"></i>Move a tenant in</a>') ?></div>
<?= ui_modal('m-tenant', 'Tenant', '<input type="hidden" name="id"><div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' . ui_field('Full name *', ui_input('name', '', 'text', 'required')) . ui_field('Phone *', ui_input('phone', '', 'tel', 'required placeholder="0712 345 678"'))
  . ui_field('Email', ui_input('email', '', 'email')) . ui_field('ID number', ui_input('id_number')) . ui_field('Next of kin', ui_input('next_of_kin', '', 'text', 'placeholder="Name & phone"')) . ui_field('Occupation', ui_input('occupation'))
  . ui_field('Notes', '<textarea name="notes" class="ny-textarea" rows="2"></textarea>', 'sm:col-span-2') . '</div>', url('app/api.php', ['r' => 'save-tenant']), 'Save tenant', 'max-w-2xl', 'fa-user') ?>
<?php if (!empty($_GET['new'])) page_script('<script>$(function(){$("[data-crud-new=\'#m-tenant\']").trigger("click")})</script>'); ?>
