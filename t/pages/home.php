<?php
$h = (int)date('G');
$open = all("SELECT i.*, u.unit_no FROM bil_invoices i LEFT JOIN ppt_units u ON u.id = i.unit_id WHERE i.tenant_id = ? AND i.status IN ('unpaid','partial') ORDER BY i.due_date LIMIT 5", [$t['id']]);
$lastPay = one("SELECT * FROM bil_payments WHERE tenant_id = ? AND status <> 'reversed' ORDER BY paid_at DESC LIMIT 1", [$t['id']]);
$notice = feature('notices', $acc) ? one("SELECT * FROM ops_notices WHERE account_id = ? ORDER BY created_at DESC LIMIT 1", [$acc['id']]) : null;
$openReq = (int)val("SELECT COUNT(*) FROM ops_requests WHERE tenant_id = ? AND status IN ('new','in_progress')", [$t['id']]);
$next = $open[0] ?? null; $overdue = $next && $next['due_date'] < date('Y-m-d');
$canPay = feature('tenant_pay', $acc);
?>
<?php if (!empty($_GET['welcome'])): ?><div class="pl-banner bg-emerald-50 border border-emerald-300 text-emerald-900 mb-5"><i class="fa-solid fa-hand-sparkles"></i><span><b>Karibu!</b> Your account is ready. Add this page to your home screen to open it like an app.</span></div><?php endif; ?>
<p class="text-sm text-muted"><?= $h < 12 ? 'Habari ya asubuhi' : ($h < 17 ? 'Habari ya mchana' : 'Habari ya jioni') ?>,</p>
<h1 class="font-display text-3xl font-extrabold -mt-0.5"><?= e(strtok($t['name'], ' ')) ?></h1>

<section class="rounded-xl overflow-hidden mt-5 shadow-lg">
  <div class="p-5 text-accentink" style="background-color:rgb(var(--ny-accent));background-image:var(--pl-check)">
    <p class="text-xs font-extrabold uppercase tracking-[.2em] opacity-80"><?= $balance > 0 ? 'To pay' : ($balance < 0 ? 'In credit' : 'All paid') ?></p>
    <p class="font-display text-4xl font-extrabold mt-1 tabular-nums"><?= money(abs($balance)) ?></p>
    <p class="text-sm opacity-85 mt-1"><?= $next ? ($overdue ? '<i class="fa-solid fa-circle-exclamation"></i> Was due ' . fdate($next['due_date']) : 'Next due ' . fdate($next['due_date'])) : ($lastPay ? 'Last paid ' . fdate($lastPay['paid_at']) . ' · asante!' : 'Nothing due right now.') ?></p>
  </div>
  <div class="bg-surface p-4 flex flex-wrap gap-2">
    <?php if ($next && $canPay): ?><button class="ny-btn flex-1 bg-nav text-navink !py-3" data-pay-bill="<?= (int)$next['id'] ?>" data-no="<?= e($next['number']) ?>" data-amt="<?= e($next['balance']) ?>"><i class="fa-solid fa-mobile-screen-button"></i>Pay with M-Pesa</button>
    <?php elseif ($next): ?><p class="text-sm flex-1"><i class="fa-solid fa-circle-info text-accent mr-1"></i>To pay, <?= t_pay_hint($acc, $next['unit_no'] ?: $next['number']) ?></p><?php endif; ?>
    <a href="<?= e(t_page('bills')) ?>" class="ny-btn-ghost <?= $next ? '' : 'flex-1' ?>">See bills</a>
  </div>
</section>

<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-5">
  <?php foreach ([['bills', 'fa-file-invoice', 'Bills', count($open) . ' open'], ['receipts', 'fa-receipt', 'Receipts', $lastPay ? 'Last ' . fdate($lastPay['paid_at'], 'j M') : 'None yet'], ['requests', 'fa-screwdriver-wrench', 'Repairs', feature('repairs', $acc) ? ($openReq ? $openReq . ' open' : 'Report a problem') : 'Not on yet'], ['statement', 'fa-file-lines', 'Statement', feature('statements', $acc) ? 'Full history' : 'Not on yet']] as [$k, $ic, $l, $s]): ?>
    <a href="<?= e(t_page($k)) ?>" class="ny-panel p-4 hover:border-accent"><i class="fa-solid <?= $ic ?> text-accent text-lg"></i><b class="block mt-2"><?= $l ?></b><span class="text-xs text-muted"><?= e($s) ?></span></a>
  <?php endforeach; ?>
</div>

<?php if ($notice): ?><a href="<?= e(t_page('notices')) ?>" class="ny-panel p-4 mt-5 flex gap-3 <?= $notice['is_urgent'] ? 'border-red-300 bg-red-50/60' : '' ?>"><i class="fa-solid fa-bullhorn text-accent mt-1"></i><span class="min-w-0"><b class="block"><?= e($notice['title']) ?></b><span class="text-sm text-muted"><?= e(excerpt($notice['body'], 110)) ?></span><span class="block text-[11px] text-muted mt-1"><?= time_ago($notice['created_at']) ?></span></span></a><?php endif; ?>

<?php if ($tc): ?><div class="ny-panel p-5 mt-5 text-sm"><h2 class="ny-section-title mb-3"><i class="fa-solid fa-door-open"></i>My house</h2>
  <dl class="grid grid-cols-2 gap-y-2"><dt class="text-muted">House</dt><dd class="font-bold"><?= e($tc['unit_no']) ?> · <?= e(UNIT_TYPES[$tc['unit_type']] ?? '') ?></dd><dt class="text-muted">Building</dt><dd class="font-bold"><?= e($tc['property']) ?></dd><dt class="text-muted">Monthly rent</dt><dd class="font-bold"><?= money($tc['rent']) ?></dd><dt class="text-muted">Deposit held</dt><dd class="font-bold"><?= money($tc['deposit']) ?></dd><dt class="text-muted">Moved in</dt><dd class="font-bold"><?= fdate($tc['start_date']) ?></dd><?php if ($tc['status'] === 'ended'): ?><dt class="text-muted">Moved out</dt><dd class="font-bold"><?= fdate($tc['moved_out_at']) ?></dd><?php endif; ?></dl></div><?php endif; ?>
