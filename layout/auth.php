<?php
/** Split-screen card used by sign-up, sign-in, reset and invite pages. $acc brands it for team invites. */
function auth_page(string $title, string $body, ?array $acc = null, string $aside = ''): never {
    $flashes = take_flashes();
    $fl = ''; foreach ($flashes as $f) $fl .= '<div class="rounded-md px-3.5 py-2.5 text-sm mb-4 ' . ($f['type'] === 'error' ? 'bg-red-50 text-red-800 border border-red-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200') . '">' . e($f['msg']) . '</div>';
    $brandTop = $acc ? '<span class="flex items-center gap-2.5">' . account_logo($acc, 'h-10 w-10') . '<span><b class="font-display text-lg block leading-tight">' . e($acc['name']) . '</b><span class="text-xs text-muted">' . e($acc['slogan'] ?? '') . '</span></span></span>'
        : '<a href="' . e(url('')) . '" class="flex items-center gap-2"><img src="' . asset('img/logo-mark.png') . '" class="h-10 w-10" alt=""><span class="ct-wordmark text-lg">Caretaker<b>go</b></span></a>';
    $aside = $aside ?: '<img src="' . asset('img/logo-wordmark-dark.png') . '" class="w-80 max-w-full mb-10" alt="Caretaker Go — a property management software"><h2 class="font-display text-4xl font-extrabold leading-tight">Your building.<br>Your name on it.<br><span class="ct-glow-text">Rent, sorted.</span></h2><ul class="mt-8 space-y-3 text-white/80 text-sm"><li><i class="fa-solid fa-check text-accent2 mr-2"></i>Free for one building, forever</li><li><i class="fa-solid fa-check text-accent2 mr-2"></i>Premium only ' . money(az_price()) . ' per let house a month</li><li><i class="fa-solid fa-check text-accent2 mr-2"></i>Tenants get their own portal</li></ul>';
    $GLOBALS['title'] = $title;
    $content = '<div class="min-h-screen grid lg:grid-cols-[1fr_1.05fr]">
      <div class="flex flex-col px-5 sm:px-10 py-8"><div>' . $brandTop . '</div>
        <div class="flex-1 flex items-center"><div class="w-full max-w-md mx-auto py-10"><h1 class="font-display text-3xl font-extrabold">' . e($title) . '</h1>' . $fl . $body . '</div></div>
        <p class="text-xs text-muted">© ' . date('Y') . ' Caretaker Go · <a class="underline" href="' . e(url('')) . '">Home</a></p></div>
      <div class="hidden lg:flex relative overflow-hidden bg-black text-white p-14 items-end ny-hero" ' . ($acc ? 'style="background:' . e($acc['color_nav']) . '"' : '') . '>
        <div class="absolute inset-x-0 top-0 h-1" style="background-color:' . e($acc['color_primary'] ?? '#0D98FF') . ';background-image:var(--pl-check)"></div>
        <div class="absolute inset-0 opacity-[.07]" style="background:url(\'' . asset('img/logo-mark.png') . '\') right -160px center / auto 90% no-repeat"></div>
        <div class="relative max-w-md">' . $aside . '</div></div></div>';
    $title = $title . ($acc ? ' · ' . $acc['name'] : '');
    include NY_ROOT . '/layout/site.php'; exit;
}
function auth_err(string $msg): void { flash('error', $msg); }
