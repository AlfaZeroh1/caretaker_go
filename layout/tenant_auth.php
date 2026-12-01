<?php
/** Branded, phone-first card for tenant sign-in / sign-up / invite pages. */
function t_auth_page(?array $acc, string $title, string $body, string $sub = ''): never {
    $fl = ''; foreach (take_flashes() as $f) $fl .= '<div class="rounded-md px-3.5 py-2.5 text-sm mb-4 ' . ($f['type'] === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200') . '">' . e($f['msg']) . '</div>';
    include NY_ROOT . '/layout/tenant_head.php'; ?>
<body class="min-h-full bg-canvas text-ink font-sans antialiased">
<div class="min-h-screen flex flex-col">
  <div class="relative text-navink bg-nav px-5 pt-10 pb-20 overflow-hidden">
    <div class="absolute inset-x-0 top-0 h-2" style="background-color:rgb(var(--ny-accent));background-image:var(--pl-check)"></div>
    <div class="max-w-md mx-auto flex items-center gap-3"><?= $acc ? account_logo($acc, 'h-14 w-14') : '<img src="' . asset('img/logo-mark-dark.svg') . '" class="h-12 w-12" alt="">' ?>
      <div><p class="font-display text-2xl font-extrabold leading-tight"><?= e($acc['name'] ?? 'Tenant portal') ?></p><p class="text-sm opacity-70"><?= e($acc ? ($acc['slogan'] ?: 'Tenant portal') : 'Nyatta Ploti') ?></p></div></div>
  </div>
  <div class="flex-1 px-4 -mt-12 relative z-10"><div class="max-w-md mx-auto ny-panel p-6 sm:p-7 shadow-xl">
    <h1 class="font-display text-2xl font-extrabold"><?= e($title) ?></h1><?php if ($sub): ?><p class="text-sm text-muted mt-1"><?= $sub ?></p><?php endif; ?>
    <div class="mt-5"><?= $fl ?><?= $body ?></div>
  </div><p class="text-center text-[11px] text-muted py-6">Powered by <a href="<?= e(url('')) ?>" class="font-bold">Nyatta Ploti</a></p></div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js"></script><script src="<?= asset('js/ploti.js') ?>"></script>
</body></html><?php exit;
}
/** Account from ?a= or the session. */
function t_account_from_request(): ?array {
    $code = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string)($_GET['a'] ?? $_POST['a'] ?? ($_SESSION['tenant_account_code'] ?? ''))));
    if ($code === '') return null;
    $acc = account_by_code($code);
    if ($acc) $_SESSION['tenant_account_code'] = $acc['code'];
    return $acc;
}
function t_find_form(string $msg = ''): never {
    t_auth_page(null, 'Find your home', '<form method="get" class="space-y-4"><label class="block"><span class="ny-label">Landlord\'s account code</span><input name="a" class="ny-input uppercase tracking-widest font-bold" placeholder="e.g. MAMA42" required autofocus></label>' . ($msg ? '<p class="text-sm text-red-700">' . e($msg) . '</p>' : '') . '<button class="ny-btn w-full bg-accent text-accentink !py-3">Continue</button><p class="text-xs text-muted">The code is on your bills and on the link your landlord or caretaker shared.</p></form>');
}
