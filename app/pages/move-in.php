<?php
$title = 'Move a tenant in'; $subtitle = 'Pick the house, the tenant and what they pay. Bills can go out right away.';
$crumbs = [['Tenants', page('tenants')]];
$unitId = (int)($_GET['unit'] ?? 0); $tenantId = (int)($_GET['tenant'] ?? 0);
$vacant = all("SELECT u.*, p.name property FROM ppt_units u JOIN ppt_properties p ON p.id = u.property_id WHERE u.account_id = ? AND u.status = 'vacant' ORDER BY p.name, u.floor_no, u.unit_no", [$acc['id']]);
if (!$vacant) { echo '<div class="ny-panel">' . ui_empty('fa-door-closed', 'No vacant houses', 'Every house is let. Add more houses or move someone out first.', '<a class="ny-btn-ghost" href="' . e(page('units')) . '">See houses</a>') . '</div>'; return; }
$unitsJs = []; foreach ($vacant as $v) $unitsJs[$v['id']] = ['rent' => (float)$v['rent'], 'deposit' => (float)$v['deposit']];
$free = all("SELECT t.id, t.name, t.phone FROM ppt_tenants t WHERE t.account_id = ? AND NOT EXISTS (SELECT 1 FROM ppt_tenancies tc WHERE tc.tenant_id = t.id AND tc.status = 'active') ORDER BY t.name", [$acc['id']]);
?>
<form data-ajax="<?= e(url('app/api.php', ['r' => 'move-in'])) ?>" class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6 items-start" id="mi">
  <div class="space-y-5">
    <section class="ny-panel p-5"><h2 class="ny-section-title mb-4"><i class="fa-solid fa-door-open"></i>1 · Which house?</h2>
      <div class="grid grid-cols-3 sm:grid-cols-5 md:grid-cols-6 gap-2">
        <?php foreach ($vacant as $v): ?><label class="cursor-pointer"><input type="radio" name="unit_id" value="<?= $v['id'] ?>" class="peer sr-only" <?= $v['id'] == $unitId ? 'checked' : '' ?> required><span class="block pl-unit vacant peer-checked:!border-accent peer-checked:!border-solid peer-checked:bg-accent/10"><b><?= e($v['unit_no']) ?></b><span class="block text-[11px] text-muted"><?= money($v['rent'], false, true) ?></span></span></label><?php endforeach; ?>
      </div></section>
    <section class="ny-panel p-5"><h2 class="ny-section-title mb-4"><i class="fa-solid fa-user"></i>2 · Who is moving in?</h2>
      <div class="flex gap-2 mb-4"><label class="ny-choice"><input type="radio" name="who" value="new" <?= $tenantId ? '' : 'checked' ?> data-show-when><span><i class="fa-solid fa-user-plus"></i>New tenant</span></label><?php if ($free): ?><label class="ny-choice"><input type="radio" name="who" value="existing" <?= $tenantId ? 'checked' : '' ?> data-show-when><span><i class="fa-solid fa-address-book"></i>Someone already saved</span></label><?php endif; ?></div>
      <div data-when-who="new" class="grid grid-cols-1 sm:grid-cols-2 gap-4"><?= ui_field('Full name *', ui_input('new_name')) . ui_field('Phone *', ui_input('new_phone', '', 'tel', 'placeholder="0712 345 678"')) . ui_field('Email', ui_input('new_email', '', 'email')) . ui_field('ID number', ui_input('new_id_number')) ?></div>
      <?php if ($free): ?><div data-when-who="existing" class="hidden"><?= ui_field('Tenant', ui_select('tenant_id', ui_options($free, 'id', 'name', $tenantId, 'Choose…'))) ?></div><?php endif; ?>
    </section>
    <section class="ny-panel p-5"><h2 class="ny-section-title mb-4"><i class="fa-solid fa-coins"></i>3 · What do they pay?</h2>
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4"><?= ui_field('Move-in date *', ui_input('start_date', date('Y-m-d'), 'date', 'required')) . ui_field('Monthly rent *', ui_input('rent', '', 'number', 'required step="any" id="mi-rent"')) . ui_field('Deposit', ui_input('deposit', '', 'number', 'step="any" id="mi-dep"')) ?></div>
      <p class="ny-label mt-5">Other monthly charges <span class="text-muted font-normal">(garbage, security, flat-rate water…)</span></p>
      <div id="charges" class="space-y-2"><div class="grid grid-cols-[1fr_140px_auto] gap-2"><input name="charge_name[]" class="ny-input" placeholder="e.g. Garbage" value="Garbage"><input name="charge_amount[]" class="ny-input text-right" type="number" step="any" placeholder="0" value="200"><button type="button" class="ny-icon-btn" onclick="$(this).parent().remove();sum()"><i class="fa-solid fa-xmark"></i></button></div></div>
      <button type="button" class="mt-2 text-sm font-bold text-accent" id="add-charge"><i class="fa-solid fa-plus"></i> Add a charge</button>
    </section>
  </div>
  <aside class="ny-panel p-5 lg:sticky lg:top-24 space-y-4">
    <h3 class="font-display font-extrabold text-lg">Summary</h3>
    <dl class="text-sm space-y-1.5"><div class="flex justify-between"><dt class="text-muted">Rent</dt><dd id="s-rent" class="font-bold">—</dd></div><div class="flex justify-between"><dt class="text-muted">Other charges</dt><dd id="s-ch" class="font-bold">—</dd></div><div class="flex justify-between border-t border-line pt-1.5"><dt class="font-bold">Every month</dt><dd id="s-tot" class="font-extrabold">—</dd></div></dl>
    <label class="ny-switch"><input type="checkbox" name="bill_deposit" value="1" checked>Bill the deposit now</label>
    <label class="ny-switch"><input type="checkbox" name="bill_first_month" value="1" checked>Bill the first month now (days left only)</label>
    <?= feature('reminders') ? '<p class="text-xs text-muted"><i class="fa-solid fa-comment-sms text-accent"></i> Bills are sent to the tenant by SMS.</p>' : '<p class="text-xs text-muted"><i class="fa-solid fa-crown pl-crown"></i> On Premium, bills are sent to the tenant by SMS automatically.</p>' ?>
    <button class="ny-btn-accent w-full"><i class="fa-solid fa-key"></i>Move them in</button>
  </aside>
</form>
<?php page_script('<script>const U=' . json_encode($unitsJs) . ';function sum(){const r=NY.num($("#mi-rent").val());let c=0;$("[name=\'charge_amount[]\']").each(function(){c+=NY.num(this.value)});$("#s-rent").text(NY.money(r));$("#s-ch").text(NY.money(c));$("#s-tot").text(NY.money(r+c))}
$(document).on("change","[name=unit_id]",function(){const u=U[this.value];if(u){$("#mi-rent").val(u.rent);$("#mi-dep").val(u.deposit)}sum()}).on("input","#mi input",sum);
$("#add-charge").on("click",()=>{$("#charges").append(`<div class="grid grid-cols-[1fr_140px_auto] gap-2"><input name="charge_name[]" class="ny-input" placeholder="e.g. Security"><input name="charge_amount[]" class="ny-input text-right" type="number" step="any" placeholder="0"><button type="button" class="ny-icon-btn" onclick="$(this).parent().remove();sum()"><i class="fa-solid fa-xmark"></i></button></div>`)});
$(function(){$("[name=unit_id]:checked").trigger("change");sum()});</script>');
