<?php
$period = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['period'] ?? '')) ? $_GET['period'] : date('Y-m');
$prev = date('Y-m', strtotime($period . '-01 -1 month'));
$rows = all("SELECT u.id, u.unit_no, u.water_meter_no, t.name,
    (SELECT current_reading FROM ppt_readings r WHERE r.unit_id = u.id AND r.period < ? ORDER BY r.period DESC LIMIT 1) last_read,
    (SELECT current_reading FROM ppt_readings r WHERE r.unit_id = u.id AND r.period = ?) this_read,
    (SELECT billed_invoice_id FROM ppt_readings r WHERE r.unit_id = u.id AND r.period = ?) billed
    FROM ppt_units u LEFT JOIN ppt_tenancies tc ON tc.unit_id = u.id AND tc.status = 'active' LEFT JOIN ppt_tenants t ON t.id = tc.tenant_id
    WHERE u.account_id = ? ORDER BY u.floor_no, u.unit_no", [$period, $period, $period, $acc['id']]);
$rate = (float)$acc['water_rate'] ?: 150;
$title = 'Water meters'; $subtitle = 'Readings for ' . month_label($period) . ' — each house\'s water goes on its next bill';
?>
<?= premium_note('meters', 'You can try it: type this month\'s readings and see each house\'s water bill. Saving readings and billing them is part of Premium.') ?>
<form <?= feature('meters') ? 'data-ajax="' . e(url('app/api.php', ['r' => 'meters-save'])) . '" data-stay' : 'onsubmit="return false"' ?> class="space-y-4">
  <div class="ny-panel p-4 flex flex-wrap items-end gap-3">
    <div><span class="ny-label">Month</span><input type="month" name="period" value="<?= e($period) ?>" class="ny-input" onchange="location.href='<?= e(page('meters')) ?>&period='+this.value"></div>
    <div><span class="ny-label">Price per m³ (KSh)</span><input type="number" step="any" name="rate" value="<?= e($rate) ?>" class="ny-input !w-36" id="rate"></div>
    <p class="text-sm text-muted flex-1">Tab through the houses and type the meter figure. Consumption and amount work themselves out.</p>
    <?= feature('meters') ? '<button class="ny-btn-accent"><i class="fa-solid fa-floppy-disk"></i>Save readings</button>' : premium_button('meters', 'Save readings', 'fa-floppy-disk', '', 'ny-btn-accent') ?>
  </div>
  <div class="ny-panel overflow-hidden"><div class="overflow-x-auto"><table class="ny-table"><thead><tr><th>House</th><th>Tenant</th><th>Meter</th><th class="num">Last reading</th><th class="num">This month</th><th class="num">Used (m³)</th><th class="num">Amount</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $last = (float)($r['last_read'] ?? 0); ?>
    <tr data-row><td><b><?= e($r['unit_no']) ?></b></td><td class="text-sm"><?= e($r['name'] ?? '— vacant') ?></td><td class="text-xs text-muted"><?= e($r['water_meter_no'] ?: '—') ?></td>
      <td class="num"><input type="hidden" name="previous[<?= (int)$r['id'] ?>]" value="<?= $last ?>"><span class="prev"><?= num($last, 1) ?></span></td>
      <td class="num"><input name="reading[<?= (int)$r['id'] ?>]" value="<?= $r['this_read'] !== null ? e($r['this_read']) : '' ?>" class="ny-input !py-1.5 !w-28 text-right tabular-nums cur" inputmode="decimal" <?= $r['billed'] ? 'readonly title="Already billed"' : '' ?>></td>
      <td class="num used">—</td><td class="num amt font-bold">—</td></tr>
  <?php endforeach; ?>
  </tbody><tfoot><tr><td colspan="5">Total</td><td class="num" id="t-used">0</td><td class="num" id="t-amt">0</td></tr></tfoot></table></div><?= $rows ? '' : ui_empty('fa-droplet', 'No houses yet') ?></div>
</form>
<?php page_script('<script>function calc(){let tu=0,ta=0;const rate=NY.num($("#rate").val());$("[data-row]").each(function(){const p=NY.num($(this).find("[name^=previous]").val()),v=$(this).find(".cur").val();if(v===""){$(this).find(".used,.amt").text("—");return}const u=Math.max(0,NY.num(v)-p);$(this).find(".used").text(u.toFixed(1)).toggleClass("text-red-600",NY.num(v)<p);$(this).find(".amt").text(NY.money(u*rate).replace("KSh ",""));tu+=u;ta+=u*rate});$("#t-used").text(tu.toFixed(1));$("#t-amt").text(NY.money(ta))}$(document).on("input",".cur,#rate",calc);$(calc)</script>');
