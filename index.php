<?php
/** Public landing page. */
define('NY_APP', 'app');
require __DIR__ . '/core/bootstrap.php';
require NY_ROOT . '/layout/ui.php';
$price = az_price(); $trial = (int)az_setting('trial_days');
$title = 'Rent management for your ploti';
ob_start(); ?>
<header class="sticky top-0 z-30 bg-[#111] text-white"><div class="max-w-6xl mx-auto px-4 h-16 flex items-center gap-3">
  <a href="<?= e(url('')) ?>" class="flex items-center gap-2.5"><span class="grid h-9 w-9 place-items-center rounded-full bg-white"><img src="<?= asset('img/logo-mark.svg') ?>" class="h-7 w-7" alt=""></span><span class="font-display font-extrabold text-xl">nyatta <span class="text-[#EC344A]">ploti</span></span></a>
  <nav class="hidden md:flex items-center gap-6 ml-8 text-sm font-semibold text-white/75"><a href="#how" class="hover:text-white">How it works</a><a href="#pricing" class="hover:text-white">Pricing</a><a href="#tenants" class="hover:text-white">Tenant portal</a><a href="#faq" class="hover:text-white">Questions</a></nav>
  <div class="ml-auto flex items-center gap-2"><a href="<?= e(url('login.php')) ?>" class="px-3 py-2 text-sm font-bold text-white/85 hover:text-white">Sign in</a><a href="<?= e(url('signup.php')) ?>" class="ny-btn !py-2 bg-[#C8102E] text-white text-sm">Start free</a></div>
</div><div class="h-1.5 ny-shuka" style="background-color:#C8102E;background-image:var(--pl-check)"></div></header>

<section class="relative overflow-hidden bg-[#111] text-white">
  <div class="absolute inset-0 opacity-[.07]" style="background:url('<?= asset('img/shield.svg') ?>') right -60px center / auto 130% no-repeat"></div>
  <div class="relative max-w-6xl mx-auto px-4 pt-14 pb-28 grid lg:grid-cols-[1.1fr_1fr] gap-10 items-center">
    <div>
      <p class="inline-flex items-center gap-2 rounded bg-white/10 px-3 py-1 text-xs font-bold"><i class="fa-solid fa-house-chimney text-[#EC344A]"></i>For family-owned rental blocks</p>
      <h1 class="font-display text-[2.6rem] sm:text-6xl font-extrabold leading-[1.02] mt-4">Run your ploti<br>from your phone.</h1>
      <p class="text-lg text-white/75 mt-5 max-w-xl">Register every house, move tenants in, send the month's bills in one tap and see who has paid — free. When you're ready, Premium matches M-Pesa, sends reminders and gives tenants their own portal.</p>
      <div class="flex flex-wrap gap-3 mt-7"><a href="<?= e(url('signup.php')) ?>" class="ny-btn bg-[#C8102E] text-white !px-6 !py-3.5 text-base">Create my free account<i class="fa-solid fa-arrow-right"></i></a><a href="#pricing" class="ny-btn border border-white/25 text-white !py-3.5">See pricing</a></div>
      <p class="text-sm text-white/55 mt-4"><i class="fa-solid fa-check text-emerald-400"></i> Free forever plan · <i class="fa-solid fa-check text-emerald-400"></i> No card needed<?= $trial ? ' · <i class="fa-solid fa-check text-emerald-400"></i> ' . $trial . '-day Premium trial' : '' ?></p>
    </div>
    <div class="relative">
      <div class="rounded-xl bg-white text-[#111] shadow-2xl overflow-hidden border-4 border-white/10">
        <div class="flex"><div class="w-24 bg-[#0B2530] p-3 space-y-2.5"><div class="h-9 w-9 rounded-md bg-[#0E7490] grid place-items-center text-white text-xs font-extrabold">MN</div><?php for ($i = 0; $i < 5; $i++): ?><div class="h-2.5 rounded bg-white/20 <?= $i === 1 ? '!bg-[#0E7490] h-6' : '' ?>"></div><?php endfor; ?></div>
          <div class="flex-1 p-4 bg-[#F1F7F9]"><p class="font-display font-extrabold">Mama Njeri Apartments</p><p class="text-[11px] text-[#706963]">Homes you'll love coming back to</p>
            <div class="grid grid-cols-6 gap-1.5 mt-3"><?php foreach (['G1', 'G2', 'G3', 'G4', 'G5', 'G6', '11', '12', '13', '14', '15', '16'] as $k => $u): ?><div class="rounded border <?= in_array($k, [2, 9], true) ? 'border-dashed border-[#ccc]' : 'border-l-4 border-l-[#0E7490] border-[#e5e5e5]' ?> <?= in_array($k, [4], true) ? 'shadow-[inset_0_-3px_0_#DC2626]' : '' ?> bg-white p-1 text-[10px] font-bold"><?= $u ?></div><?php endforeach; ?></div>
            <div class="rounded-md bg-white p-3 mt-3 shadow-sm"><p class="text-[10px] uppercase font-bold text-[#706963]">November rent</p><p class="font-extrabold text-xl">KSh 142,000 <span class="text-xs font-semibold text-[#706963]">of 156,000</span></p><div class="h-2 bg-[#eee] rounded mt-1.5"><div class="h-full w-[91%] rounded bg-[#0E7490]"></div></div></div></div></div>
      </div>
      <div class="absolute -bottom-6 -left-4 sm:-left-10 rounded-xl bg-white text-[#111] shadow-2xl p-3.5 w-56 border border-[#eee]"><p class="text-[10px] font-bold text-[#706963] uppercase">M-Pesa · just now</p><p class="font-bold text-sm mt-0.5">House B04 paid KSh 12,500</p><p class="text-[11px] text-emerald-700 font-bold"><i class="fa-solid fa-circle-check"></i> Matched & bill cleared</p></div>
    </div>
  </div>
  <div class="absolute bottom-0 inset-x-0 h-16" style="background:url('<?= asset('img/horizon.svg') ?>') bottom center / auto 64px repeat-x;filter:invert(1);opacity:.12"></div>
</section>

<section id="how" class="max-w-6xl mx-auto px-4 py-20">
  <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-center">Set up in an afternoon</h2>
  <p class="text-center text-muted mt-2">Made for an owner, a family member and a caretaker — not a big office.</p>
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-10">
    <?php foreach ([['fa-palette', 'Make it yours', 'Your building\'s name, logo, slogan and colours on every screen, bill and receipt.'], ['fa-building', 'Add the building', 'Tell us the floors and houses per floor — every house is created with its rent.'], ['fa-key', 'Move tenants in', 'Name, phone, rent and deposit. The first bill and the deposit are worked out for you.'], ['fa-bolt', 'Bill everyone', 'One tap each month bills every tenant. Record payments and see who owes.']] as $i => [$ic, $h, $p]): ?>
      <div class="ny-panel p-6"><span class="grid h-11 w-11 place-items-center rounded-md bg-[#111] text-white" style="box-shadow:inset 0 -3px 0 #C8102E"><i class="fa-solid <?= $ic ?>"></i></span><p class="text-xs font-extrabold text-[#C8102E] mt-4">STEP <?= $i + 1 ?></p><h3 class="font-display text-lg font-extrabold"><?= $h ?></h3><p class="text-sm text-muted mt-1"><?= $p ?></p></div>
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
    <div class="ny-panel p-7 border-2 border-[#C8102E] relative"><span class="absolute -top-3 left-6 rounded bg-[#C8102E] text-white text-xs font-extrabold px-2.5 py-1">MOST LANDLORDS</span>
      <p class="font-display text-2xl font-extrabold flex items-center gap-2"><i class="fa-solid fa-crown text-[#C9A227]"></i>Premium</p><p class="text-muted text-sm">Everything in Free, plus</p>
      <p class="font-display text-4xl font-extrabold mt-4"><?= money($price, false) ?> <span class="text-base font-semibold text-muted">KSh / let house / month</span></p>
      <ul class="mt-6 space-y-2.5 text-sm"><?php foreach (FEATURES as [$f, $ic]): ?><li class="flex gap-2.5"><i class="fa-solid <?= $ic ?> text-[#C8102E] mt-0.5 w-4 text-center"></i><?= e($f) ?></li><?php endforeach; ?></ul>
      <a href="<?= e(url('signup.php')) ?>" class="ny-btn w-full mt-7 bg-[#C8102E] text-white"><?= $trial ? 'Start with a ' . $trial . '-day free trial' : 'Get Premium' ?></a></div>
  </div>
  <div class="ny-panel max-w-2xl mx-auto mt-8 p-6"><p class="font-bold">What would Premium cost me?</p>
    <div class="flex items-center gap-4 mt-3"><input type="range" min="1" max="120" value="20" id="calc" class="flex-1 accent-[#C8102E]"><span class="font-display text-xl font-extrabold w-40 text-right" id="calc-out"></span></div>
    <p class="text-sm text-muted mt-1" id="calc-note"></p></div>
</div></section>

<section id="tenants" class="max-w-6xl mx-auto px-4 py-20 grid lg:grid-cols-2 gap-10 items-center">
  <div><p class="text-xs font-extrabold text-[#C8102E] tracking-[.2em] uppercase">Tenant portal</p><h2 class="font-display text-3xl sm:text-4xl font-extrabold mt-2">Your tenants get their own app — with your name on it.</h2>
    <p class="text-muted mt-3">Share one link. Tenants create their account with the phone number you saved, then see their bills and receipts any time. On Premium they also pay with an M-Pesa prompt, report repairs and read your notices.</p>
    <ul class="mt-5 space-y-2 text-sm"><li><i class="fa-solid fa-check text-emerald-600 mr-2"></i>Sign up with a one-time code to their phone</li><li><i class="fa-solid fa-check text-emerald-600 mr-2"></i>Installs on Android and iPhone like an app</li><li><i class="fa-solid fa-check text-emerald-600 mr-2"></i>Wears your logo and colours</li></ul></div>
  <div class="flex justify-center"><div class="w-72 rounded-[2.2rem] bg-[#111] p-3 shadow-2xl"><div class="rounded-[1.7rem] overflow-hidden bg-[#FDF5F0]">
    <div class="bg-[#2A1712] text-white px-4 py-3 flex items-center gap-2"><span class="h-7 w-7 rounded bg-[#E0592A] grid place-items-center text-[10px] font-extrabold">KF</span><b class="text-sm">Kamau Flats</b></div>
    <div class="p-4 space-y-3"><p class="text-xs text-[#706963]">Habari ya jioni,</p><p class="font-display text-xl font-extrabold -mt-2">Wanjiku</p>
      <div class="rounded-lg overflow-hidden bg-white shadow"><div class="p-3 text-white" style="background-color:#E0592A;background-image:var(--pl-check)"><p class="text-[10px] uppercase font-bold opacity-80">To pay</p><p class="font-extrabold text-2xl">KSh 13,200</p></div><div class="p-3"><span class="block text-center rounded-md bg-[#2A1712] text-white text-sm font-bold py-2">Pay with M-Pesa</span></div></div>
      <div class="grid grid-cols-3 gap-2 text-[10px] font-bold text-center"><span class="rounded-md bg-white p-2"><i class="fa-solid fa-file-invoice block text-[#E0592A] mb-1"></i>Bills</span><span class="rounded-md bg-white p-2"><i class="fa-solid fa-receipt block text-[#E0592A] mb-1"></i>Receipts</span><span class="rounded-md bg-white p-2"><i class="fa-solid fa-wrench block text-[#E0592A] mb-1"></i>Repairs</span></div></div></div></div></div>
</section>

<section id="faq" class="bg-surface2/60 border-t border-line"><div class="max-w-3xl mx-auto px-4 py-20">
  <h2 class="font-display text-3xl font-extrabold text-center mb-8">Questions landlords ask</h2>
  <?php foreach ([['What counts as a "let house"?', 'A house with a tenant living in it that month. Empty houses and houses under repair are free. We count at the start of each month.'], ['Is the free plan really free?', 'Yes. Register your building and tenants, send monthly bills, record payments and give tenants portal access to their bills — no time limit.'], ['How do I pay for Premium?', 'By M-Pesa from your dashboard, or to our paybill using your account code. You get an invoice each month.'], ['What happens if I stop paying?', 'You move back to Free after a short grace period. Nothing is deleted — pay any time and Premium switches straight back on.'], ['Can my caretaker use it?', 'Yes. Add your caretaker as a team member. They can record payments, move tenants in and log repairs, but can\'t change your settings or plan.'], ['Is my data safe?', 'Each account only sees its own buildings and tenants. M-Pesa keys are stored encrypted. You can export everything on Premium.']] as [$q, $a]): ?>
    <details class="ny-panel p-5 mb-3"><summary class="font-bold cursor-pointer"><?= e($q) ?></summary><p class="text-sm text-muted mt-2"><?= e($a) ?></p></details>
  <?php endforeach; ?>
  <div class="text-center mt-10"><a href="<?= e(url('signup.php')) ?>" class="ny-btn bg-[#C8102E] text-white !px-7 !py-3.5 text-base">Create my free account<i class="fa-solid fa-arrow-right"></i></a></div>
</div></section>
<footer class="bg-[#111] text-white/60 text-sm"><div class="h-1.5" style="background-color:#C8102E;background-image:var(--pl-check)"></div><div class="max-w-6xl mx-auto px-4 py-8 flex flex-wrap gap-4 justify-between"><span>© <?= date('Y') ?> Nyatta Ploti · Made in Kenya</span><span><?= e(az_setting('support_email')) ?> · <?= e(az_setting('support_phone')) ?></span></div></footer>
<script>const P=<?= json_encode($price) ?>;const c=document.getElementById('calc');function f(){const n=+c.value;document.getElementById('calc-out').textContent='KSh '+(n*P).toLocaleString('en-KE')+'/mo';document.getElementById('calc-note').textContent=n+' let house'+(n>1?'s':'')+' × KSh '+P+' — less than one day of rent from one house.'}c.addEventListener('input',f);f();</script>
<?php $content = ob_get_clean(); include NY_ROOT . '/layout/site.php';
