<?php
$aid = (int)$acc['id']; $months = []; for ($i = 11; $i >= 0; $i--) $months[] = date('Y-m', strtotime(date('Y-m-01') . " -$i months"));
$billed = []; foreach (all("SELECT period m, SUM(total) t FROM bil_invoices WHERE account_id = ? AND kind = 'rent' AND status <> 'void' AND period >= ? GROUP BY period", [$aid, $months[0]]) as $r) $billed[$r['m']] = (float)$r['t'];
$coll = []; foreach (all("SELECT DATE_FORMAT(paid_at,'%Y-%m') m, SUM(amount) t FROM bil_payments WHERE account_id = ? AND status <> 'reversed' AND paid_at >= ? GROUP BY m", [$aid, $months[0] . '-01']) as $r) $coll[$r['m']] = (float)$r['t'];
$exp = []; foreach (all("SELECT DATE_FORMAT(spent_on,'%Y-%m') m, SUM(amount) t FROM ops_expenses WHERE account_id = ? AND spent_on >= ? GROUP BY m", [$aid, $months[0] . '-01']) as $r) $exp[$r['m']] = (float)$r['t'];
$tb = array_sum($billed); $tc = array_sum($coll); $rate = $tb > 0 ? round($tc / $tb * 100) : 0;
$occ = one("SELECT COUNT(*) n, SUM(status='occupied') o FROM ppt_units WHERE account_id = ?", [$aid]);
$aging = one("SELECT SUM(CASE WHEN DATEDIFF(CURDATE(), due_date) BETWEEN 1 AND 30 THEN balance END) a, SUM(CASE WHEN DATEDIFF(CURDATE(), due_date) BETWEEN 31 AND 60 THEN balance END) b, SUM(CASE WHEN DATEDIFF(CURDATE(), due_date) > 60 THEN balance END) c FROM bil_invoices WHERE account_id = ? AND status IN ('unpaid','partial') AND due_date < CURDATE()", [$aid]);
$payers = all("SELECT t.name, SUM(CASE WHEN p.paid_at <= DATE_ADD(i.due_date, INTERVAL 1 DAY) THEN a.amount ELSE 0 END) / NULLIF(SUM(a.amount),0) * 100 ontime FROM bil_allocations a JOIN bil_invoices i ON i.id = a.invoice_id JOIN bil_payments p ON p.id = a.payment_id JOIN ppt_tenants t ON t.id = i.tenant_id WHERE i.account_id = ? AND p.status <> 'reversed' GROUP BY t.id HAVING SUM(a.amount) > 0 ORDER BY ontime DESC LIMIT 6", [$aid]);
$title = 'Reports'; $subtitle = 'The last 12 months at a glance';
$actions = feature('exports') ? '<a class="ny-btn-ghost" href="' . e(url('app/export.php', ['what' => 'payments', 'from' => $months[0] . '-01', 'to' => date('Y-m-d')])) . '"><i class="fa-solid fa-file-csv"></i>Export payments</a>' : '';
ob_start(); ?>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-5"><?= ui_stat('fa-percent', 'Collection rate', $rate . '%', 'green', '12 months') . ui_stat('fa-hand-holding-dollar', 'Collected', money($tc, true, true), 'accent') . ui_stat('fa-receipt', 'Spent', money(array_sum($exp), true, true), 'red') . ui_stat('fa-house-chimney', 'Occupancy', ($occ['n'] ? round($occ['o'] / $occ['n'] * 100) : 0) . '%', 'blue', (int)$occ['o'] . ' of ' . (int)$occ['n'] . ' let') ?></div>
<div class="grid grid-cols-1 xl:grid-cols-[1.6fr_1fr] gap-5">
  <div class="ny-panel p-5"><h3 class="ny-section-title mb-4"><i class="fa-solid fa-chart-column"></i>Billed, collected and spent</h3><div class="h-72"><canvas id="c-money"></canvas></div></div>
  <div class="space-y-5">
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-hourglass-half"></i>How late the money owed is</h3><div class="h-44"><canvas id="c-age"></canvas></div></div>
    <div class="ny-panel p-5"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-medal"></i>Pays on time</h3><?php foreach ($payers as $p): ?><div class="mb-2"><div class="flex justify-between text-sm"><span><?= e($p['name']) ?></span><b><?= round((float)$p['ontime']) ?>%</b></div><div class="ny-kpi-bar mt-1"><span style="width:<?= round((float)$p['ontime']) ?>%"></span></div></div><?php endforeach; if (!$payers) echo '<p class="text-sm text-muted">Not enough payments yet.</p>'; ?></div>
  </div>
</div>
<?php $inner = ob_get_clean();
echo premium_wall('reports', $inner);
$brand = $acc['color_primary']; $nav = $acc['color_nav'];
page_script('<script>NY.chart("c-money",{type:"bar",data:{labels:' . json_encode(array_map(fn($m) => date('M', strtotime($m . '-01')), $months)) . ',datasets:[{label:"Billed",data:' . json_encode(array_map(fn($m) => $billed[$m] ?? 0, $months)) . ',backgroundColor:"' . $nav . '",borderRadius:4},{label:"Collected",data:' . json_encode(array_map(fn($m) => $coll[$m] ?? 0, $months)) . ',backgroundColor:"' . $brand . '",borderRadius:4},{label:"Spent",data:' . json_encode(array_map(fn($m) => $exp[$m] ?? 0, $months)) . ',backgroundColor:"#CBD5E1",borderRadius:4}]},options:{maintainAspectRatio:false,plugins:{legend:{position:"bottom"}}}});
NY.chart("c-age",{type:"doughnut",data:{labels:["1–30 days","31–60 days","60+ days"],datasets:[{data:[' . (float)($aging['a'] ?? 0) . ',' . (float)($aging['b'] ?? 0) . ',' . (float)($aging['c'] ?? 0) . '],backgroundColor:["' . $brand . '","' . $nav . '","#8B97A8"],borderWidth:0}]},options:{maintainAspectRatio:false,cutout:"65%",plugins:{legend:{position:"right"}}}});</script>');
