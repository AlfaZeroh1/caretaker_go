<?php
/** Account app shell — the landlord's own branded office. Vars: $title, $subtitle, $actions, $content, $route, $meta, $me, $acc, $crumbs, $layout */
$active = $meta['active'] ?? '';
$prem = is_premium($acc);
$unread = unread_count();
$est = plan_estimate((int)$acc['id']);
$trialAvailable = !$prem && !$acc['trial_ends_at'] && !$acc['premium_since'] && (int)az_setting('trial_days') > 0;
$aud = $prem ? ($acc['plan_status'] === 'trial' ? 'trial' : 'premium') : 'free';
$ann = all("SELECT * FROM az_announcements a WHERE is_active = 1 AND (starts_at IS NULL OR starts_at <= NOW()) AND (ends_at IS NULL OR ends_at > NOW()) AND audience IN ('all', ?) AND NOT EXISTS (SELECT 1 FROM az_announcement_dismissals d WHERE d.announcement_id = a.id AND d.user_id = ?) ORDER BY id DESC LIMIT 2", [$aud, $me['id']]);
$sections = ['main' => null, 'more' => 'Grow with Premium', 'setup' => 'Your account'];
?><!doctype html>
<html lang="en" class="h-full">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> — <?= e($acc['name']) ?></title>
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(root_path()) ?>"><meta name="api-url" content="<?= e(url('app/api.php')) ?>"><meta name="login-url" content="<?= e(url('login.php')) ?>">
  <meta name="theme-color" content="<?= e($acc['color_nav']) ?>">
  <link rel="icon" href="<?= $acc['logo_path'] ? e(file_url($acc['logo_path'])) : asset('img/favicon.png') ?>">
  <script>(function(){var p=<?= json_encode($me['theme']) ?>;try{p=p!=='system'?p:(localStorage.getItem('ny-theme')||'system')}catch(e){}document.documentElement.classList.toggle('dark',p==='dark'||(p==='system'&&matchMedia('(prefers-color-scheme: dark)').matches))})();</script>
  <link rel="preconnect" href="https://fonts.googleapis.com"><link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@500;600;700;800&family=Montserrat:wght@400;500;600;700;800&family=Orbitron:wght@700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <script src="https://cdn.tailwindcss.com/3.4.16"></script>
  <script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Montserrat','system-ui','sans-serif'],display:['"Exo 2"','Montserrat','sans-serif'],brand:['Orbitron','"Exo 2"','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accent2','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{}),boxShadow:{lift:'0 22px 44px -22px rgb(17 17 17 / .45)'}}}};</script>
  <link rel="stylesheet" href="<?= asset('css/caretaker.css') ?>">
  <?= brand_css($acc) ?>
</head>
<body class="h-full bg-canvas text-ink font-sans antialiased">
<?php if (impersonating()): ?><div class="ct-premium-btn text-sm font-bold text-center py-1.5 px-3 relative z-50"><i class="fa-solid fa-user-secret mr-1"></i>Azania is viewing this account as <?= e($me['name']) ?> · <a class="underline" href="<?= e(url('logout.php')) ?>">Leave</a></div><?php endif; ?>
<div class="flex min-h-full">
  <aside class="pl-side" aria-label="Main">
    <div class="pl-side-head flex items-center gap-3">
      <?= account_logo($acc, 'h-11 w-11') ?>
      <div class="min-w-0"><p class="font-display font-extrabold text-[1.05rem] leading-tight truncate"><?= e($acc['name']) ?></p><p class="text-[11px] opacity-60 truncate"><?= e($acc['slogan'] ?: 'Powered by Caretaker Go') ?></p></div>
    </div>
    <nav class="flex-1 overflow-y-auto no-scrollbar py-3">
      <?php foreach ($sections as $sec => $secLabel): ?>
        <?php if ($secLabel): ?><p class="pl-sec"><?= e($secLabel) ?></p><?php endif; ?>
        <?php foreach (APP_NAV as $r => [$label, $icon, $s, $feat]): if ($s !== $sec) continue; if (in_array($r, ['plan', 'settings'], true) && !can_manage() && $r === 'plan') continue; ?>
          <a href="<?= e(page($r)) ?>" class="pl-link <?= $active === $r ? 'is-active' : '' ?>"><i class="fa-solid <?= $icon ?> ic"></i><span><?= e($label) ?></span><?= $feat && !$prem ? '<span class="pl-lock"><i class="fa-solid fa-crown"></i></span>' : '' ?></a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>
    <div class="pl-plan-card">
      <?php if ($prem): ?>
        <p class="text-xs font-bold flex items-center gap-1.5"><i class="fa-solid fa-crown pl-crown"></i><?= e(plan_label($acc)) ?></p>
        <p class="text-[11px] opacity-70 mt-1"><?= $acc['plan_status'] === 'trial' ? max(0, (int)ceil((strtotime($acc['trial_ends_at']) - time()) / 86400)) . ' days left in your trial' : plural($est['units'], 'active house') . ' · ' . money($est['monthly'], true, true) . '/mo' ?></p>
      <?php else: ?>
        <p class="text-xs font-bold">Free plan</p>
        <p class="text-[11px] opacity-70 mt-1">Unlock M-Pesa matching, SMS, water billing and more for <?= money(az_price(), true) ?> per let house.</p>
        <button type="button" class="mt-2.5 w-full rounded-md ct-premium-btn text-sm font-extrabold py-2" data-modal-open="#m-upgrade"><i class="fa-solid fa-crown mr-1"></i>Go Premium</button>
      <?php endif; ?>
    </div>
    <a href="<?= e(url('')) ?>" class="flex items-center justify-center gap-2 pb-4 -mt-1 text-[10px] uppercase tracking-[.18em] opacity-50 hover:opacity-90"><img src="<?= asset('img/logo-mark.png') ?>" class="h-4 w-4" alt="">Powered by <span class="font-brand font-bold text-accent">Caretaker Go</span></a>
  </aside>
  <div id="sb-overlay" class="fixed inset-0 z-30 bg-black/55 hidden lg:hidden" data-sb-close></div>

  <div class="flex-1 min-w-0 flex flex-col">
    <header class="pl-top sticky top-0 z-20">
      <div class="h-1.5 pl-checkband" style="background-color:rgb(var(--ny-accent));background-image:var(--pl-check);background-size:auto"></div>
      <div class="h-[58px] flex items-center gap-2 px-3 sm:px-6">
        <button type="button" class="ny-icon-btn lg:hidden" data-sb-toggle aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <span class="lg:hidden"><?= account_logo($acc, 'h-8 w-8') ?></span>
        <form action="<?= e(url('app/')) ?>" class="relative flex-1 max-w-md hidden sm:block" role="search"><input type="hidden" name="r" value="tenants">
          <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-muted text-sm"></i>
          <input name="q" class="ny-search" placeholder="Find a tenant, phone or house…" id="global-search" autocomplete="off"></form>
        <div class="ml-auto flex items-center gap-1.5">
          <div class="relative" data-dd>
            <button type="button" class="ny-btn-accent !py-2 !px-3.5 text-sm" data-dd-toggle><i class="fa-solid fa-plus"></i><span class="hidden sm:inline">New</span></button>
            <div class="ny-dd-menu right-0 w-60" data-dd-menu>
              <a href="<?= e(page('payments', ['new' => 1])) ?>" class="ny-dd-item"><i class="fa-solid fa-money-bill-wave w-5 text-accent"></i>Record a payment</a>
              <a href="<?= e(page('move-in')) ?>" class="ny-dd-item"><i class="fa-solid fa-key w-5 text-accent"></i>Move a tenant in</a>
              <a href="<?= e(page('bills')) ?>" class="ny-dd-item"><i class="fa-solid fa-file-invoice w-5 text-accent"></i>This month's bills</a>
              <a href="<?= e(page('tenants', ['new' => 1])) ?>" class="ny-dd-item"><i class="fa-solid fa-user-plus w-5 text-accent"></i>Add a tenant</a>
              <a href="<?= e(page('repairs', ['new' => 1])) ?>" class="ny-dd-item"><i class="fa-solid fa-screwdriver-wrench w-5 text-accent"></i>Log a repair <?= $prem ? '' : '<i class="fa-solid fa-crown pl-crown ml-auto text-xs"></i>' ?></a>
            </div>
          </div>
          <a href="<?= e(page('notifications')) ?>" class="ny-icon-btn" title="Notifications"><i class="fa-regular fa-bell"></i><span class="ny-dot-badge" data-count="notif" <?= $unread ? '' : 'hidden' ?>><?= $unread ?></span></a>
          <div class="relative" data-dd>
            <button type="button" class="flex items-center gap-2 rounded-lg pl-1 pr-2 py-1 hover:bg-surface2" data-dd-toggle aria-label="Me"><?= ui_avatar($me['name'], 'h-8 w-8') ?><i class="fa-solid fa-chevron-down text-[10px] text-muted hidden sm:inline"></i></button>
            <div class="ny-dd-menu right-0 w-60" data-dd-menu>
              <div class="px-3 py-2.5 border-b border-line mb-1"><p class="font-bold text-sm"><?= e($me['name']) ?></p><p class="text-xs text-muted"><?= e(ucfirst($me['role'])) ?> · <?= e($me['email']) ?></p></div>
              <a href="<?= e(page('profile')) ?>" class="ny-dd-item"><i class="fa-solid fa-id-card w-5"></i>My profile</a>
              <a href="<?= e(url('t/', ['a' => $acc['code']])) ?>" target="_blank" class="ny-dd-item"><i class="fa-solid fa-mobile-screen-button w-5"></i>Open tenant portal</a>
              <button type="button" class="ny-dd-item w-full" data-theme-toggle><i class="fa-solid fa-circle-half-stroke w-5"></i>Light / dark</button>
              <a href="<?= e(url('logout.php')) ?>" class="ny-dd-item text-accent"><i class="fa-solid fa-door-open w-5"></i>Sign out</a>
            </div>
          </div>
        </div>
      </div>
    </header>
    <main class="flex-1 px-3 sm:px-7 py-5 sm:py-7 pb-24 lg:pb-8 max-w-[1400px] w-full mx-auto">
      <?php foreach ($ann as $a): $tone = ['info' => 'bg-surface border-line', 'success' => 'bg-emerald-50 border-emerald-300 dark:bg-emerald-950/40', 'warning' => 'bg-amber-50 border-amber-300 dark:bg-amber-950/40', 'promo' => 'bg-[#FFF1E6] border-[#FF7606] dark:bg-[#2E1704]'][$a['tone']]; ?>
        <div class="pl-banner border <?= $tone ?> mb-4"><i class="fa-solid <?= $a['tone'] === 'promo' ? 'fa-gift' : 'fa-bullhorn' ?> text-accent"></i><div class="flex-1 min-w-0"><b><?= e($a['title']) ?></b> <span class="text-muted"><?= e((string)$a['body']) ?></span><?php if ($a['link_url']): ?> <a href="<?= e($a['link_url']) ?>" class="font-bold text-accent underline">Learn more</a><?php endif; ?></div>
          <button class="ny-icon-btn !h-8 !w-8" data-action="<?= e(url('app/api.php', ['r' => 'dismiss-announcement'])) ?>" data-payload='{"id":<?= (int)$a['id'] ?>}' aria-label="Dismiss"><i class="fa-solid fa-xmark text-xs"></i></button></div>
      <?php endforeach; ?>
      <?php if ($acc['plan_status'] === 'past_due'): ?><div class="pl-banner bg-rose-50 border border-rose-300 text-rose-900 dark:bg-rose-950/40 dark:text-rose-200 mb-4"><i class="fa-solid fa-triangle-exclamation"></i><span class="flex-1">Your Premium invoice is overdue. Pay within <?= (int)az_setting('grace_days') ?> days of the due date to keep Premium on.</span><a class="font-bold underline" href="<?= e(page('plan')) ?>">Pay now</a></div><?php endif; ?>
      <?php if ($acc['plan_status'] === 'lapsed' && !$prem): ?><div class="pl-banner bg-surface border border-line mb-4"><i class="fa-solid fa-lock"></i><span class="flex-1">You're on Free because a Premium invoice wasn't paid. Your data is all here — pay to switch Premium back on.</span><a class="font-bold text-accent underline" href="<?= e(page('plan')) ?>">Plan & billing</a></div><?php endif; ?>
      <?php if ($title && $layout !== 'bare'): ?>
      <div class="pl-head">
        <div class="min-w-0">
          <?php if ($crumbs): ?><nav class="ny-crumbs"><?php foreach ($crumbs as [$cl, $ch]): ?><a href="<?= e($ch) ?>"><?= e($cl) ?></a><span>/</span><?php endforeach; ?></nav><?php endif; ?>
          <h1 class="pl-title flex items-center gap-2"><?= e($title) ?><?= ($meta['feature'] ?? null) && !$prem ? pl_badge() : '' ?></h1>
          <?php if ($subtitle): ?><p class="text-sm text-muted mt-1"><?= $subtitle ?></p><?php endif; ?>
        </div>
        <?php if ($actions): ?><div class="ml-auto flex flex-wrap items-center gap-2"><?= $actions ?></div><?php endif; ?>
      </div>
      <?php endif; ?>
      <?php foreach (take_flashes() as $f): ?><div class="ny-flash" data-type="<?= e($f['type']) ?>" data-msg="<?= e($f['msg']) ?>" hidden></div><?php endforeach; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-30 pl-bottom grid grid-cols-5" style="padding-bottom:env(safe-area-inset-bottom)">
  <?php foreach (['home' => ['Home', 'fa-house'], 'units' => ['Houses', 'fa-door-open'], 'payments' => ['Pay', 'fa-money-bill-wave'], 'tenants' => ['Tenants', 'fa-users']] as $r => [$l, $ic]): ?>
    <a href="<?= e(page($r)) ?>" class="pl-tab <?= $active === $r ? 'is-active' : '' ?>"><i class="fa-solid <?= $ic ?>"></i><?= $l ?></a>
  <?php endforeach; ?>
  <button type="button" class="pl-tab" data-sb-toggle><i class="fa-solid fa-bars"></i>More</button>
</nav>

<!-- Upgrade sheet -->
<div id="m-upgrade" class="ny-modal hidden" role="dialog" aria-modal="true"><div class="ny-modal-backdrop" data-modal-close></div>
  <div class="ny-modal-card max-w-2xl !mt-[4vh]">
    <div class="pl-sheet-hero px-6 pt-6 pb-7 relative">
      <button type="button" class="absolute right-3 top-3 grid h-9 w-9 place-items-center rounded-md bg-black/30 text-white" data-modal-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button>
      <p class="text-xs font-extrabold uppercase tracking-[.2em] text-white/80"><i class="fa-solid fa-crown text-accent2"></i> <span class="font-brand">Caretaker Go</span> Premium</p>
      <h3 class="font-display text-2xl sm:text-3xl font-extrabold mt-2" data-up-title>Run the whole building from your phone</h3>
      <p class="text-white/85 mt-1 text-sm" data-up-pitch>Everything Free does, plus the tools that save you the chasing.</p>
    </div>
    <div class="p-6">
      <div class="rounded-lg border border-line p-4 flex flex-wrap items-center gap-4">
        <div><p class="text-xs font-bold uppercase tracking-wider text-muted">Your price</p><p class="font-display text-3xl font-extrabold"><?= money(az_price(), true) ?> <span class="text-base font-semibold text-muted">per let house / month</span></p></div>
        <div class="ml-auto text-right text-sm"><p><b><?= $est['units'] ?></b> houses let now</p><p class="text-muted">≈ <b class="text-ink"><?= money($est['monthly']) ?></b> a month</p></div>
      </div>
      <p class="text-xs text-muted mt-2">Empty houses are free. You only pay for houses with a tenant in them, worked out each month.</p>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 mt-5">
        <?php foreach (FEATURES as $k => [$fl, $fi]): ?><div class="flex items-center gap-2.5 text-sm"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= $fi ?>"></i></span><?= e($fl) ?></div><?php endforeach; ?>
      </div>
      <div class="mt-6 flex flex-wrap gap-2">
        <?php if (!can_manage()): ?><p class="text-sm text-muted">Ask the account owner to switch on Premium.</p>
        <?php else: ?>
          <?php if ($trialAvailable): ?><button type="button" class="ny-btn-accent flex-1" data-action="<?= e(url('app/api.php', ['r' => 'plan-trial'])) ?>"><i class="fa-solid fa-gift"></i>Try Premium free for <?= (int)az_setting('trial_days') ?> days</button><?php endif; ?>
          <a href="<?= e(page('plan', ['upgrade' => 1])) ?>" class="<?= $trialAvailable ? 'ny-btn-ghost' : 'ny-btn-accent' ?> flex-1"><i class="fa-solid fa-crown"></i>Go Premium now</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="<?= asset('js/caretaker.js') ?>"></script>
<?= $GLOBALS['page_scripts'] ?? '' ?>
</body>
</html>
