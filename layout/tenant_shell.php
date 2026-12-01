<?php /** Tenant portal shell: branded header, content, bottom tabs on phones / side list on desktop. */
include NY_ROOT . '/layout/tenant_head.php';
$tabs = ['home', 'bills', 'receipts', 'requests', 'profile'];
?>
<body class="min-h-full bg-canvas text-ink font-sans antialiased pb-24 lg:pb-0">
<header class="bg-nav text-navink sticky top-0 z-30">
  <div class="h-1.5" style="background-color:rgb(var(--ny-accent));background-image:var(--pl-check)"></div>
  <div class="max-w-5xl mx-auto px-4 h-16 flex items-center gap-3">
    <?php if ($back): ?><a href="<?= e($back) ?>" class="grid h-10 w-10 place-items-center rounded-full hover:bg-white/10 -ml-2 lg:hidden" aria-label="Back"><i class="fa-solid fa-arrow-left"></i></a><?php endif; ?>
    <a href="<?= e(t_page()) ?>" class="flex items-center gap-2.5 min-w-0"><?= account_logo($acc, 'h-10 w-10') ?><span class="min-w-0"><b class="font-display text-lg leading-tight block truncate"><?= e($acc['name']) ?></b><span class="text-[11px] opacity-60 block truncate"><?= e($tc ? 'House ' . $tc['unit_no'] . ' · ' . $tc['property'] : ($acc['slogan'] ?: 'Tenant portal')) ?></span></span></a>
    <a href="<?= e(url('t/logout.php')) ?>" class="ml-auto text-sm font-bold opacity-80 hover:opacity-100"><i class="fa-solid fa-arrow-right-from-bracket"></i><span class="hidden sm:inline ml-1.5">Sign out</span></a>
  </div>
</header>
<div class="max-w-5xl mx-auto px-4 py-6 lg:grid lg:grid-cols-[210px_1fr] lg:gap-8">
  <nav class="hidden lg:block"><div class="sticky top-24 space-y-1">
    <?php foreach (T_PAGES as $k => [$l, $ic]): if (!$ic) continue; ?><a href="<?= e(t_page($k)) ?>" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm font-bold <?= $active === $k ? 'bg-accent text-accentink' : 'text-inksoft hover:bg-surface2' ?>"><i class="fa-solid <?= $ic ?> w-4 text-center"></i><?= e($l) ?></a><?php endforeach; ?>
    <?php if ($acc['phone']): ?><div class="ny-panel p-4 mt-6 text-sm"><p class="text-xs text-muted">Need help?</p><a href="tel:<?= e($acc['phone']) ?>" class="font-bold"><i class="fa-solid fa-phone text-accent mr-1"></i><?= e($acc['phone']) ?></a></div><?php endif; ?>
  </div></nav>
  <main class="min-w-0">
    <?php if ($p !== 'home'): ?><h1 class="font-display text-2xl font-extrabold mb-4"><?= e($title) ?></h1><?php endif; ?>
    <?= $content ?>
  </main>
</div>
<nav class="pl-bottom fixed bottom-0 inset-x-0 z-30 grid grid-cols-5 lg:hidden" style="padding-bottom:env(safe-area-inset-bottom)">
  <?php foreach ($tabs as $k): ?><a href="<?= e(t_page($k)) ?>" class="pl-tab <?= $active === $k ? 'is-active' : '' ?>"><i class="fa-solid <?= T_PAGES[$k][1] ?>"></i><?= e(T_PAGES[$k][0]) ?></a><?php endforeach; ?>
</nav>
<?= ui_modal('m-pay', 'Pay with M-Pesa', '<input type="hidden" name="invoice_id" id="pay-inv"><div class="rounded-lg bg-surface2/70 p-3 text-sm"><span class="text-muted">Bill</span> <b id="pay-no"></b></div>' . ui_field('Amount (KSh)', ui_input('amount', '', 'number', 'id="pay-amt" min="1" step="1" required')) . ui_field('M-Pesa number', ui_input('phone', $t['phone'], 'tel', 'required')) . ($acc['mpesa_live'] ? '<p class="text-xs text-muted">You\'ll get a prompt on your phone. Enter your M-Pesa PIN to finish.</p>' : '<p class="text-xs rounded-md bg-amber-50 text-amber-900 p-2.5"><i class="fa-solid fa-flask"></i> Test mode — the payment completes instantly and no money moves.</p>'), url('t/api.php', ['r' => 'pay']), 'Send M-Pesa prompt', 'max-w-md', 'fa-mobile-screen-button') ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js"></script>
<script src="<?= asset('js/caretaker.js') ?>"></script>
<script>
$(document).on('click','[data-pay-bill]',function(){const d=$(this).data();$('#pay-inv').val(d.payBill);$('#pay-no').text(d.no);$('#pay-amt').val(Math.ceil(d.amt)).attr('max',Math.ceil(d.amt));NY.openModal('#m-pay')});
if('serviceWorker' in navigator){navigator.serviceWorker.register(<?= json_encode(url('t/sw.js')) ?>).catch(()=>{})}
</script>
<?= $GLOBALS['page_scripts'] ?? '' ?>
</body></html>
