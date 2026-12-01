<?php
/** Azania console front controller: /azania/?r=page */
define('NY_APP', 'azania');
require dirname(__DIR__) . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
require __DIR__ . '/nav.php';
$az = require_az();
$route = preg_replace('/[^a-z0-9-]/', '', (string)($_GET['r'] ?? 'dashboard')) ?: 'dashboard';
$active = AZ_DETAIL[$route] ?? $route;
$perm = AZ_NAV[$active][3] ?? null;
$title = AZ_NAV[$route][0] ?? ucfirst($route); $subtitle = null; $actions = '';
ob_start();
if ((!isset(AZ_NAV[$route]) && !array_key_exists($route, AZ_DETAIL)) || !is_file(__DIR__ . "/pages/$route.php")) { http_response_code(404); echo '<div class="ny-panel">' . ui_empty('fa-map-signs', 'Not found') . '</div>'; }
elseif (!az_allowed($perm)) { http_response_code(403); echo '<div class="ny-panel">' . ui_empty('fa-lock', 'Your Azania role can\'t open this page') . '</div>'; }
else { try { include __DIR__ . "/pages/$route.php"; } catch (Throwable $e) { error_log((string)$e); echo '<div class="ny-panel p-5 text-red-700">Something went wrong: ' . e($e->getMessage()) . '</div>'; } }
$content = ob_get_clean();
$acc = ['color_primary' => '#FF7606', 'color_nav' => '#000000', 'color_soft' => '#F4F7FB', 'name' => 'Azania'];
$openTickets = (int)val("SELECT COUNT(*) FROM az_tickets WHERE status IN ('open','pending_azania')");
$secs = ['main' => null, 'money' => 'Money', 'platform' => 'Platform'];
?><!doctype html><html lang="en" class="h-full"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e(strip_tags($title)) ?> · Azania</title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(root_path()) ?>"><meta name="api-url" content="<?= e(url('azania/api.php')) ?>"><meta name="login-url" content="<?= e(url('azania/login.php')) ?>"><meta name="robots" content="noindex">
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@500;600;700;800&family=Montserrat:wght@400;500;600;700;800&family=Orbitron:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Montserrat','system-ui','sans-serif'],display:['"Exo 2"','Montserrat','sans-serif'],brand:['Orbitron','"Exo 2"','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accent2','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{})}}};</script>
<link rel="stylesheet" href="<?= asset('css/caretaker.css') ?>"><?= brand_css($acc) ?></head>
<body class="h-full bg-canvas text-ink font-sans antialiased">
<div class="flex min-h-full">
  <div id="sb-overlay" class="fixed inset-0 z-30 bg-black/55 hidden lg:hidden" data-sb-close></div>
  <aside class="pl-side" aria-label="Azania">
    <div class="pl-side-head flex items-center gap-3"><img src="<?= asset('img/logo-mark.png') ?>" class="h-10 w-10" alt=""><div><p class="font-display font-extrabold text-lg leading-none">Azania</p><p class="text-[10px] uppercase tracking-[.25em] text-accent2 mt-1">Control room</p></div></div>
    <nav class="flex-1 overflow-y-auto no-scrollbar py-3">
      <?php foreach ($secs as $s => $sl): if ($sl): ?><p class="pl-sec"><?= $sl ?></p><?php endif;
        foreach (AZ_NAV as $r => [$l, $ic, $sec, $pp]): if ($sec !== $s || !az_allowed($pp)) continue; ?>
        <a href="<?= e(az_page($r)) ?>" class="pl-link <?= $active === $r ? 'is-active' : '' ?>"><i class="fa-solid <?= $ic ?> ic"></i><span><?= e($l) ?></span><?= $r === 'tickets' && $openTickets ? '<span class="ml-auto rounded-full bg-accent text-white text-[10px] font-extrabold px-1.5 py-0.5">' . $openTickets . '</span>' : '' ?></a>
      <?php endforeach; endforeach; ?>
    </nav>
    <div class="p-4 border-t border-white/10 text-sm"><p class="font-bold truncate"><?= e($az['name']) ?></p><p class="text-[11px] opacity-60"><?= ucfirst($az['role']) ?> · <a class="underline" href="<?= e(url('azania/logout.php')) ?>">Sign out</a></p></div>
  </aside>
  <div class="flex-1 min-w-0 flex flex-col">
    <header class="pl-top sticky top-0 z-20"><div class="h-1" style="background-color:#FF7606;background-image:var(--pl-check)"></div>
      <div class="flex items-center gap-3 px-4 sm:px-7 h-14">
        <button class="lg:hidden ny-icon-btn" data-sb-toggle aria-label="Menu"><i class="fa-solid fa-bars"></i></button>
        <form action="<?= e(url('azania/')) ?>" class="flex-1 max-w-md"><input type="hidden" name="r" value="accounts"><div class="relative"><i class="fa-solid fa-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-muted text-sm"></i><input name="q" class="ny-input !pl-9 !py-2" placeholder="Find an account, code, owner email or phone…"></div></form>
        <a href="<?= e(url('')) ?>" target="_blank" class="ml-auto text-sm font-bold text-muted hover:text-ink hidden sm:inline"><i class="fa-solid fa-arrow-up-right-from-square mr-1"></i>Public site</a>
      </div></header>
    <main class="flex-1 px-3 sm:px-7 py-6 max-w-[1400px] w-full mx-auto">
      <div class="pl-head"><div class="min-w-0"><h1 class="pl-title"><?= $title ?></h1><?php if ($subtitle): ?><p class="text-sm text-muted mt-0.5"><?= $subtitle ?></p><?php endif; ?></div><?php if ($actions): ?><div class="flex flex-wrap gap-2"><?= $actions ?></div><?php endif; ?></div>
      <?= $content ?>
    </main>
  </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script src="<?= asset('js/caretaker.js') ?>"></script>
<?= $GLOBALS['page_scripts'] ?? '' ?>
</body></html>
