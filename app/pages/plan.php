<?php
require_manager(); if (!empty($GLOBALS['__forbidden'])) return;
$prem = is_premium($acc); $est = plan_estimate((int)$acc['id']);
$invoices = all("SELECT * FROM az_plan_invoices WHERE account_id = ? ORDER BY created_at DESC", [$acc['id']]);
$unpaid = array_values(array_filter($invoices, fn($i) => $i['status'] === 'unpaid'));
$trialAvailable = !$prem && !$acc['trial_ends_at'] && !$acc['premium_since'] && (int)az_setting('trial_days') > 0;
$title = 'Plan & billing'; $subtitle = 'Free forever, or ' . money(az_price()) . ' per let house each month for everything';
?>
<?php if (!empty($_GET['welcome']) || !empty($_GET['paid'])): ?><div class="pl-banner bg-emerald-50 border border-emerald-300 text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200 mb-5"><i class="fa-solid fa-crown text-[#C9A227]"></i><span class="flex-1"><b><?= !empty($_GET['paid']) ? 'Payment received — thank you!' : 'Welcome to Premium!' ?></b> Every feature is switched on.</span></div><?php endif; ?>
<div class="grid grid-cols-1 xl:grid-cols-[1fr_380px] gap-6 items-start">
  <div class="space-y-6">
    <section class="ny-panel overflow-hidden">
      <div class="<?= $prem ? 'pl-sheet-hero' : 'bg-surface2/60' ?> p-6">
        <p class="text-xs font-extrabold uppercase tracking-[.2em] <?= $prem ? 'text-white/80' : 'text-muted' ?>">Your plan</p>
        <p class="font-display text-3xl font-extrabold mt-1 flex items-center gap-2"><?php if ($prem): ?><i class="fa-solid fa-crown text-[#F5C542]"></i><?php endif; ?><?= e(plan_label($acc)) ?></p>
        <p class="text-sm mt-1 <?= $prem ? 'text-white/85' : 'text-muted' ?>"><?php
          if ($acc['plan_status'] === 'trial') echo 'Trial ends ' . fdatetime($acc['trial_ends_at']) . '. Go Premium before then to keep everything on.';
          elseif ($acc['plan_status'] === 'comped') echo 'Gifted by Nyatta Ploti' . ($acc['comped_until'] ? ' until ' . fdate($acc['comped_until']) : '') . '.';
          elseif ($prem) echo 'Billed monthly at ' . money(az_price()) . ' per let house · Premium since ' . fdate($acc['premium_since']);
          else echo 'Everything you need to register, bill and collect — for free.'; ?></p>
      </div>
      <div class="grid grid-cols-3 divide-x divide-line text-center">
        <div class="p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-muted">Houses let</p><p class="font-display text-2xl font-extrabold"><?= $est['units'] ?></p></div>
        <div class="p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-muted">Price each</p><p class="font-display text-2xl font-extrabold"><?= money($est['price'], false) ?></p></div>
        <div class="p-4"><p class="text-[11px] font-bold uppercase tracking-wide text-muted">A month</p><p class="font-display text-2xl font-extrabold"><?= money($est['monthly'], false) ?></p></div>
      </div>
    </section>

    <?php if ($unpaid): ?>
    <section class="ny-panel p-5 border-2 border-accent"><h3 class="ny-section-title mb-3"><i class="fa-solid fa-file-invoice-dollar"></i>To pay</h3>
      <?php foreach ($unpaid as $u): ?><div class="flex flex-wrap items-center gap-3 py-2"><div class="flex-1"><b><?= e($u['number']) ?></b> · <?= month_label($u['period']) ?><?= $u['note'] ? ' <span class="text-xs text-muted">(' . e($u['note']) . ')</span>' : '' ?><p class="text-xs text-muted"><?= (int)$u['active_units'] ?> houses × <?= money($u['unit_price'], false) ?><?= $u['prorate_factor'] < 1 ? ' × ' . round($u['prorate_factor'] * 100) . '% of the month' : '' ?> · due <?= fdate($u['due_date']) ?></p></div>
        <b class="font-display text-xl"><?= money($u['amount'] - $u['paid']) ?></b><button class="ny-btn-accent" data-pay="<?= (int)$u['id'] ?>" data-amt="<?= e(money($u['amount'] - $u['paid'])) ?>"><i class="fa-solid fa-mobile-screen-button"></i>Pay with M-Pesa</button></div><?php endforeach; ?>
      <p class="text-xs text-muted mt-2">Or pay to paybill <b><?= e(az_setting('azania_paybill')) ?></b>, account <b><?= e($acc['code']) ?></b>.</p>
    </section>
    <?php endif; ?>

    <?php if (!$prem || $acc['plan_status'] === 'trial'): ?>
    <section class="ny-panel p-6" id="checkout">
      <h3 class="font-display text-xl font-extrabold">Go Premium</h3>
      <p class="text-sm text-muted mt-1">You only pay for houses that have a tenant. Empty houses are free. Cancel any time and you keep all your data.</p>
      <div class="rounded-lg bg-surface2/60 p-4 mt-4 text-sm space-y-1.5">
        <div class="flex justify-between"><span><?= $est['units'] ?> let houses × <?= money($est['price']) ?></span><b><?= money($est['monthly']) ?>/month</b></div>
        <?php if ($est['factor'] < 1): ?><div class="flex justify-between text-muted"><span>This month (<?= $est['days_left'] ?> days left)</span><span><?= money($est['first']) ?></span></div><?php endif; ?>
        <div class="flex justify-between border-t border-line pt-1.5 font-bold"><span>Pay today</span><span><?= money($est['first']) ?></span></div>
      </div>
      <div class="flex flex-wrap gap-2 mt-5">
        <button class="ny-btn-accent flex-1" id="go-premium"><i class="fa-solid fa-crown"></i><?= $est['units'] ? 'Go Premium — pay ' . money($est['first']) : 'Switch on Premium' ?></button>
        <?php if ($trialAvailable): ?><button class="ny-btn-ghost flex-1" data-action="<?= e(url('app/api.php', ['r' => 'plan-trial'])) ?>"><i class="fa-solid fa-gift"></i>Try free for <?= (int)az_setting('trial_days') ?> days first</button><?php endif; ?>
      </div>
    </section>
    <?php endif; ?>

    <section class="ny-panel overflow-hidden"><div class="px-5 py-4"><h3 class="ny-section-title"><i class="fa-solid fa-receipt"></i>Invoices</h3></div>
      <table class="ny-table"><thead><tr><th>Invoice</th><th>Month</th><th>Houses</th><th>Status</th><th class="num">Amount</th></tr></thead><tbody>
      <?php foreach ($invoices as $i): ?><tr><td><b><?= e($i['number']) ?></b><span class="block text-[11px] text-muted"><?= fdate($i['created_at']) ?></span></td><td class="text-sm"><?= month_label($i['period']) ?></td><td><?= (int)$i['active_units'] ?></td><td><?= pill($i['status']) ?></td><td class="num font-bold"><?= money($i['amount'], false) ?></td></tr><?php endforeach; ?>
      </tbody></table><?= $invoices ? '' : ui_empty('fa-receipt', 'No invoices yet', 'Premium invoices appear here each month.') ?></section>
  </div>

  <aside class="ny-panel overflow-hidden xl:sticky xl:top-24">
    <table class="w-full text-sm"><thead><tr class="border-b border-line"><th class="text-left p-3">What you get</th><th class="p-3 w-16">Free</th><th class="p-3 w-20 bg-[#FFF8E1] dark:bg-[#2b2408] text-[#7A5A00] dark:text-[#F5C542]"><i class="fa-solid fa-crown"></i></th></tr></thead><tbody>
      <?php foreach (FREE_FEATURES as $f): ?><tr class="border-b border-line/60"><td class="p-2.5 pl-3"><?= e($f) ?></td><td class="text-center text-emerald-600"><i class="fa-solid fa-check"></i></td><td class="text-center text-emerald-600 bg-[#FFF8E1]/50 dark:bg-[#2b2408]/40"><i class="fa-solid fa-check"></i></td></tr><?php endforeach; ?>
      <?php foreach (FEATURES as [$f]): ?><tr class="border-b border-line/60"><td class="p-2.5 pl-3"><?= e($f) ?></td><td class="text-center text-muted">—</td><td class="text-center text-emerald-600 bg-[#FFF8E1]/50 dark:bg-[#2b2408]/40"><i class="fa-solid fa-check"></i></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php if ($prem && $acc['plan_status'] !== 'trial'): ?><div class="p-4"><button class="text-xs text-muted underline" data-action="<?= e(url('app/api.php', ['r' => 'plan-downgrade'])) ?>" data-confirm="Switch to Free? Premium features stop working but nothing is deleted.">Switch back to Free</button></div><?php endif; ?>
  </aside>
</div>
<?= ui_modal('m-pay', 'Pay with M-Pesa', '<input type="hidden" name="id" id="pay-id"><p class="text-sm">You\'ll get an M-Pesa prompt for <b id="pay-amt"></b> on this number:</p>' . ui_field('M-Pesa number', ui_input('phone', $me['phone'] ?: $acc['phone'], 'tel', 'required')) . (az_setting('azania_mpesa_live') === '1' ? '' : '<p class="text-xs rounded-md bg-amber-50 text-amber-900 dark:bg-amber-950/40 dark:text-amber-200 p-2.5"><i class="fa-solid fa-flask"></i> Test mode — the payment completes instantly and no money moves.</p>'), url('app/api.php', ['r' => 'plan-pay']), 'Send M-Pesa prompt', 'max-w-md', 'fa-mobile-screen-button') ?>
<?php page_script('<script>
$(document).on("click","[data-pay]",function(){$("#pay-id").val($(this).data("pay"));$("#pay-amt").text($(this).data("amt"));NY.openModal("#m-pay")});
$("#go-premium").on("click",function(){const $b=$(this);NY.btnLoading($b,true);NY.api("plan-upgrade",{}).then(r=>{NY.btnLoading($b,false);if(r.redirect){location.href=r.redirect;return}$("#pay-id").val(r.invoice_id);$("#pay-amt").text(NY.money(r.amount));NY.openModal("#m-pay")}).catch(()=>NY.btnLoading($b,false))});
' . (!empty($_GET['upgrade']) ? '$(()=>document.getElementById("checkout")&&document.getElementById("checkout").scrollIntoView({behavior:"smooth"}));' : '') . '</script>'); ?>
