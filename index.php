<?php
/** Public landing page. */
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
$price = az_price(); $trial = (int)az_setting('trial_days');
$title = 'Property management software';
ob_start(); ?>
<header class="sticky top-0 z-30 bg-black/90 backdrop-blur text-white"><div class="max-w-6xl mx-auto px-4 h-16 flex items-center gap-3">
  <a href="<?= e(url('')) ?>" class="flex items-center gap-2.5" aria-label="Caretaker Go home"><img src="<?= asset('img/logo-mark.png') ?>" class="h-9 w-9" alt=""><span class="ct-wordmark text-[1.05rem]">Caretaker<b>go</b></span></a>
  <nav class="hidden md:flex items-center gap-6 ml-8 text-sm font-semibold text-white/70"><a href="#how" class="hover:text-accent">How it works</a><a href="#pricing" class="hover:text-accent">Pricing</a><a href="#tenants" class="hover:text-accent">Tenant portal</a><a href="#faq" class="hover:text-accent">Questions</a></nav>
  <div class="ml-auto flex items-center gap-2"><a href="<?= e(url('login.php')) ?>" class="px-3 py-2 text-sm font-bold text-white/85 hover:text-white">Sign in</a><a href="<?= e(url('signup.php')) ?>" class="ny-btn-accent !py-2 text-sm">Start free</a></div>
</div><div class="ny-shuka-band"></div></header>

<section class="ny-hero">
  <div class="absolute inset-0 ny-grid-bg [mask-image:radial-gradient(ellipse_at_70%_30%,black,transparent_70%)]"></div>
  <img src="<?= asset('img/logo-mark.png') ?>" alt="" class="hidden lg:block absolute -right-40 top-1/2 -translate-y-1/2 w-[560px] opacity-[.06] pointer-events-none">
  <div class="relative max-w-6xl mx-auto px-4 pt-16 pb-28 grid lg:grid-cols-[1.1fr_1fr] gap-10 items-center">
    <div>
      <p class="inline-flex items-center gap-2 rounded-full border border-accent/40 bg-accent/10 px-3 py-1 text-xs font-bold text-accent"><span class="ct-dot !w-2 !h-2"></span>A property management software by Battle Cloud</p>
      <h1 class="font-display text-[2.6rem] sm:text-6xl font-extrabold leading-[1.02] mt-5 tracking-tight">Manage every rental<br><span class="ct-glow-text">on the go.</span></h1>
      <p class="text-lg text-white/70 mt-5 max-w-xl">Register every house, move tenants in, send the month's bills in one tap and see who has paid — free. When you're ready, Premium matches M-Pesa, sends reminders and gives tenants their own portal.</p>
      <div class="flex flex-wrap gap-3 mt-8"><a href="<?= e(url('signup.php')) ?>" class="ny-btn-accent !px-6 !py-3.5 text-base">Create my free account<i class="fa-solid fa-arrow-right"></i></a><a href="#pricing" class="ny-btn border border-white/20 text-white hover:border-accent hover:text-accent !py-3.5">See pricing</a></div>
      <p class="text-sm text-white/55 mt-5"><i class="fa-solid fa-check text-accent"></i> Free forever plan · <i class="fa-solid fa-check text-accent"></i> No card needed<?= $trial ? ' · <i class="fa-solid fa-check text-accent"></i> ' . $trial . '-day Premium trial' : '' ?></p>
    </div>
    <div class="relative">
      <div class="absolute -inset-6 rounded-[2rem] bg-accent/25 blur-3xl"></div>
      <div class="relative rounded-2xl bg-white text-[#0A0E14] shadow-2xl overflow-hidden ring-1 ring-accent/40">
        <div class="flex"><div class="w-24 bg-black p-3 space-y-2.5"><img src="<?= asset('img/logo-mark.png') ?>" class="h-9 w-9" alt=""><?php for ($i = 0; $i < 5; $i++): ?><div class="h-2.5 rounded bg-white/15 <?= $i === 1 ? '!bg-[#0D98FF] h-6 shadow-[0_0_14px_#0D98FF]' : '' ?>"></div><?php endfor; ?></div>
          <div class="flex-1 p-4 bg-[#F4F7FB]"><p class="font-display font-extrabold">Mama Njeri Apartments</p><p class="text-[11px] text-[#647080]">Homes you'll love coming back to</p>
            <div class="grid grid-cols-6 gap-1.5 mt-3"><?php foreach (['G1', 'G2', 'G3', 'G4', 'G5', 'G6', '11', '12', '13', '14', '15', '16'] as $k => $u): ?><div class="rounded border <?= in_array($k, [2, 9], true) ? 'border-dashed border-[#CBD5E1]' : 'border-l-4 border-l-[#0D98FF] border-[#E2E8F0]' ?> <?= in_array($k, [4], true) ? 'shadow-[inset_0_-3px_0_#FF7606]' : '' ?> bg-white p-1 text-[10px] font-bold"><?= $u ?></div><?php endforeach; ?></div>
            <div class="rounded-md bg-white p-3 mt-3 shadow-sm"><p class="text-[10px] uppercase font-bold text-[#647080]">November rent</p><p class="font-extrabold text-xl">KSh 142,000 <span class="text-xs font-semibold text-[#647080]">of 156,000</span></p><div class="h-2 bg-[#ECF1F7] rounded mt-1.5"><div class="h-full w-[91%] rounded" style="background:linear-gradient(90deg,#0D98FF 70%,#FF7606)"></div></div></div></div></div>
      </div>
      <div class="absolute -bottom-6 -left-4 sm:-left-10 rounded-xl bg-black/90 backdrop-blur text-white shadow-2xl p-3.5 w-56 ring-1 ring-accent/40"><p class="text-[10px] font-bold text-white/50 uppercase flex items-center gap-1.5"><span class="ct-dot !w-1.5 !h-1.5"></span>M-Pesa · just now</p><p class="font-bold text-sm mt-0.5">House B04 paid KSh 12,500</p><p class="text-[11px] text-accent font-bold"><i class="fa-solid fa-circle-check"></i> Matched & bill cleared</p></div>
    </div>
  </div>
</section>

<section id="how" class="max-w-6xl mx-auto px-4 py-20">
  <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-center">Set up in an afternoon</h2>
  <p class="text-center text-muted mt-2">Made for an owner, a family member and a caretaker — not a big office.</p>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-10">
    <?php foreach ([['fa-palette', 'Make it yours', 'Your building\'s name, logo, slogan and colours on every screen, bill and receipt.'], ['fa-building', 'Add the building', 'Tell us the floors and houses per floor — every house is created with its rent.'], ['fa-key', 'Move tenants in', 'Name, phone, rent and deposit. The first bill and the deposit are worked out for you.'], ['fa-bolt', 'Bill everyone', 'One tap each month bills every tenant. Record payments and see who owes.']] as $i => [$ic, $h, $p]): ?>
      <div class="ny-panel p-6"><span class="grid h-11 w-11 place-items-center rounded-full bg-black text-accent ring-2 ring-accent/30 shadow-[0_10px_24px_-12px_rgb(13_152_255/.9)]"><i class="fa-solid <?= $ic ?>"></i></span><p class="text-xs font-extrabold text-accent2 mt-4 font-brand tracking-widest">STEP <?= $i + 1 ?></p><h3 class="font-display text-lg font-extrabold"><?= $h ?></h3><p class="text-sm text-muted mt-1"><?= $p ?></p></div>
    <?php endforeach; ?>
  </div>
</section>

<section id="pricing" class="bg-surface2/60 border-y border-line"><div class="max-w-6xl mx-auto px-4 py-20">
  <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-center">Free to start. Fair when you grow.</h2>
  <p class="text-center text-muted mt-2">Premium is <b class="text-ink"><?= money($price) ?> per let house, per month</b>. Empty houses cost nothing.</p>
  <div class="grid lg:grid-cols-2 gap-6 mt-10 max-w-4xl mx-auto">
    <div class="ny-panel p-7"><p class="font-display text-2xl font-extrabold">Free</p><p class="text-muted text-sm">Forever, for one building</p><p class="font-display text-4xl font-extrabold mt-4">KSh 0</p>
      <ul class="mt-6 space-y-2.5 text-sm"><?php foreach (FREE_FEATURES as $f): ?><li class="flex gap-2.5"><i class="fa-solid fa-check text-emerald-600 mt-0.5"></i><?= e($f) ?></li><?php endforeach; ?></ul>
      <a href="<?= e(url('signup.php')) ?>" class="ny-btn-ghost w-full mt-7">Start free</a></div>
    <div class="ny-panel p-7 border-2 border-accent relative shadow-[0_24px_60px_-30px_rgb(13_152_255/.8)]"><span class="absolute -top-3 left-6 rounded-full bg-accent2 text-white text-xs font-extrabold px-2.5 py-1">MOST LANDLORDS</span>
      <p class="font-display text-2xl font-extrabold flex items-center gap-2"><i class="fa-solid fa-crown text-accent2"></i>Premium</p><p class="text-muted text-sm">Everything in Free, plus</p>
      <p class="font-display text-4xl font-extrabold mt-4"><?= money($price, false) ?> <span class="text-base font-semibold text-muted">KSh / let house / month</span></p>
      <ul class="mt-6 space-y-2.5 text-sm"><?php foreach (FEATURES as [$f, $ic]): ?><li class="flex gap-2.5"><i class="fa-solid <?= $ic ?> text-accent mt-0.5 w-4 text-center"></i><?= e($f) ?></li><?php endforeach; ?></ul>
      <a href="<?= e(url('signup.php')) ?>" class="ny-btn-accent w-full mt-7"><?= $trial ? 'Start with a ' . $trial . '-day free trial' : 'Get Premium' ?></a></div>
  </div>
  <div class="ny-panel max-w-2xl mx-auto mt-8 p-6"><p class="font-bold">What would Premium cost me?</p>
    <div class="flex items-center gap-4 mt-3"><input type="range" min="1" max="120" value="20" id="calc" class="flex-1 accent-[#0D98FF]"><span class="font-display text-xl font-extrabold w-40 text-right" id="calc-out"></span></div>
    <p class="text-sm text-muted mt-1" id="calc-note"></p></div>
</div></section>

<section id="tenants" class="max-w-6xl mx-auto px-4 py-20 grid lg:grid-cols-2 gap-10 items-center">
  <div><p class="text-xs font-extrabold text-accent tracking-[.2em] uppercase font-brand">Tenant portal</p><h2 class="font-display text-3xl sm:text-4xl font-extrabold mt-2">Your tenants get their own app — with your name on it.</h2>
    <p class="text-muted mt-3">Share one link. Tenants create their account with the phone number you saved, then see their bills and receipts any time. On Premium they also pay with an M-Pesa prompt, report repairs and read your notices.</p>
    <ul class="mt-5 space-y-2 text-sm"><li><i class="fa-solid fa-check text-emerald-600 mr-2"></i>Sign up with a one-time code to their phone</li><li><i class="fa-solid fa-check text-emerald-600 mr-2"></i>Installs on Android and iPhone like an app</li><li><i class="fa-solid fa-check text-emerald-600 mr-2"></i>Wears your logo and colours</li></ul></div>
  <div class="flex justify-center"><div class="w-72 rounded-[2.2rem] bg-black p-3 shadow-[0_30px_70px_-30px_rgb(13_152_255/.9)] ring-1 ring-accent/30"><div class="rounded-[1.7rem] overflow-hidden bg-[#F4F7FB]">
    <div class="bg-black text-white px-4 py-3 flex items-center gap-2"><span class="h-7 w-7 rounded-full bg-[#0D98FF] grid place-items-center text-[10px] font-extrabold">KF</span><b class="text-sm">Kamau Flats</b></div>
    <div class="p-4 space-y-3"><p class="text-xs text-[#647080]">Habari ya jioni,</p><p class="font-display text-xl font-extrabold -mt-2">Wanjiku</p>
      <div class="rounded-lg overflow-hidden bg-white shadow"><div class="p-3 text-white" style="background:radial-gradient(160px 80px at 100% 0%,rgb(255 118 6/.55),transparent 70%),#0D98FF"><p class="text-[10px] uppercase font-bold opacity-80">To pay</p><p class="font-extrabold text-2xl">KSh 13,200</p></div><div class="p-3"><span class="block text-center rounded-md bg-black text-white text-sm font-bold py-2">Pay with M-Pesa</span></div></div>
      <div class="grid grid-cols-3 gap-2 text-[10px] font-bold text-center"><span class="rounded-md bg-white p-2"><i class="fa-solid fa-file-invoice block text-[#0D98FF] mb-1"></i>Bills</span><span class="rounded-md bg-white p-2"><i class="fa-solid fa-receipt block text-[#0D98FF] mb-1"></i>Receipts</span><span class="rounded-md bg-white p-2"><i class="fa-solid fa-wrench block text-[#0D98FF] mb-1"></i>Repairs</span></div></div></div></div></div>
</section>

<section id="faq" class="bg-surface2/60 border-t border-line"><div class="max-w-3xl mx-auto px-4 py-20">
  <h2 class="font-display text-3xl font-extrabold text-center mb-8">Questions landlords ask</h2>
  <?php foreach ([['What counts as a "let house"?', 'A house with a tenant living in it that month. Empty houses and houses under repair are free. We count at the start of each month.'], ['Is the free plan really free?', 'Yes. Register your building and tenants, send monthly bills, record payments and give tenants portal access to their bills — no time limit.'], ['How do I pay for Premium?', 'By M-Pesa from your dashboard, or to our paybill using your account code. You get an invoice each month.'], ['What happens if I stop paying?', 'You move back to Free after a short grace period. Nothing is deleted — pay any time and Premium switches straight back on.'], ['Can my caretaker use it?', 'Yes. Add your caretaker as a team member. They can record payments, move tenants in and log repairs, but can\'t change your settings or plan.'], ['Is my data safe?', 'Each account only sees its own buildings and tenants. M-Pesa keys are stored encrypted. You can export everything on Premium.']] as [$q, $a]): ?>
    <details class="ny-panel p-5 mb-3"><summary class="font-bold cursor-pointer"><?= e($q) ?></summary><p class="text-sm text-muted mt-2"><?= e($a) ?></p></details>
  <?php endforeach; ?>
  <div class="text-center mt-10"><a href="<?= e(url('signup.php')) ?>" class="ny-btn-accent !px-7 !py-3.5 text-base">Create my free account<i class="fa-solid fa-arrow-right"></i></a></div>
</div></section>
<section class="bg-black text-white overflow-hidden"><div class="max-w-6xl mx-auto px-4 py-16 grid lg:grid-cols-[1fr_1.4fr] gap-10 items-center">
  <div><p class="text-xs font-extrabold text-accent tracking-[.2em] uppercase font-brand">Built by Battle Cloud</p><h2 class="font-display text-3xl sm:text-4xl font-extrabold mt-2">Software that takes care of your property — so you can go.</h2><p class="text-white/65 mt-3">Caretaker Go is part of the Battle Cloud family of business software, built and supported in Kenya.</p></div>
  <img src="<?= asset('img/banner.webp') ?>" alt="Caretaker Go — a property management software" class="w-full rounded-2xl ring-1 ring-accent/30 shadow-[0_30px_80px_-30px_rgb(13_152_255/.8)]" loading="lazy">
</div></section>
<footer class="bg-black text-white/60 text-sm"><div class="ny-shuka-band"></div><div class="max-w-6xl mx-auto px-4 py-8 flex flex-wrap gap-4 items-center justify-between"><span class="flex items-center gap-2.5"><img src="<?= asset('img/logo-mark.png') ?>" class="h-7 w-7" alt=""><span>© <?= date('Y') ?> Caretaker Go · A Battle Cloud product</span></span><span><?= e(az_setting('support_email')) ?> · <?= e(az_setting('support_phone')) ?></span></div></footer>
<script>const P=<?= json_encode($price) ?>;const c=document.getElementById('calc');function f(){const n=+c.value;document.getElementById('calc-out').textContent='KSh '+(n*P).toLocaleString('en-KE')+'/mo';document.getElementById('calc-note').textContent=n+' let house'+(n>1?'s':'')+' × KSh '+P+' — less than one day of rent from one house.'}c.addEventListener('input',f);f();</script>
<?php $content = ob_get_clean(); include NY_ROOT . '/layout/site.php';
