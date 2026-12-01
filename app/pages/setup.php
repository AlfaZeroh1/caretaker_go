<?php
$title = 'Karibu! Let\'s set up ' . $acc['name'];
$prop = one("SELECT * FROM ppt_properties WHERE account_id = ? ORDER BY id LIMIT 1", [$acc['id']]);
$hasUnits = $prop && val("SELECT 1 FROM ppt_units WHERE property_id = ?", [$prop['id']]);
$step = (int)($_GET['step'] ?? ($hasUnits ? 4 : ($prop ? 3 : ($acc['onboarding_step'] >= 1 ? 2 : 1))));
if ($step === 4) { if ((int)$acc['onboarding_step'] < 3) q("UPDATE acc_accounts SET onboarding_step = 3 WHERE id = ?", [$acc['id']]); }
$subtitle = 'Three quick steps. You can change anything later.';
$stepsUi = [1 => ['Make it yours', 'fa-palette'], 2 => ['Your building', 'fa-building'], 3 => ['The houses', 'fa-door-open']];
?>
<div class="max-w-3xl">
  <ol class="grid grid-cols-3 gap-2 mb-6">
    <?php foreach ($stepsUi as $n => [$l, $ic]): ?><li class="ny-panel px-3 py-2.5 flex items-center gap-2 text-sm <?= $n === $step ? 'border-accent ring-2 ring-accent/20' : '' ?>"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-xs font-extrabold <?= $n < $step ? 'pl-step-done' : ($n === $step ? 'bg-accent text-accentink' : 'bg-surface2 text-muted') ?>"><?= $n < $step ? '<i class="fa-solid fa-check"></i>' : $n ?></span><b class="truncate"><?= $l ?></b></li><?php endforeach; ?>
  </ol>

<?php if ($step === 1): ?>
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'brand-save'])) ?>" class="ny-panel p-6 space-y-5" enctype="multipart/form-data">
    <input type="hidden" name="next" value="<?= e(page('setup', ['step' => 2])) ?>"><input type="hidden" name="phone" value="<?= e($acc['phone']) ?>"><input type="hidden" name="email" value="<?= e($acc['email']) ?>"><input type="hidden" name="town" value="<?= e($acc['town']) ?>">
    <div><h2 class="font-display text-xl font-extrabold">Make it yours</h2><p class="text-sm text-muted">Your tenants see this name, logo and colours on bills, receipts and their portal.</p></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?= ui_field('Business name *', ui_input('name', $acc['name'], 'text', 'required')) ?>
      <?= ui_field('Slogan', ui_input('slogan', $acc['slogan'], 'text', 'placeholder="e.g. Comfortable homes in Rongai"')) ?>
      <?= ui_field('Logo <span class="text-muted font-normal">(optional, PNG/JPG)</span>', '<input type="file" name="logo" accept="image/*" class="ny-input !py-2">', 'sm:col-span-2') ?>
    </div>
    <div><span class="ny-label">Colours</span><div class="grid grid-cols-3 sm:grid-cols-5 gap-3">
      <?php foreach (PALETTES as $k => [$pn, $p, $n, $s]): ?><label class="pl-choice-sw cursor-pointer text-center"><input type="radio" name="palette" value="<?= $k ?>" class="sr-only" <?= $acc['palette'] === $k ? 'checked' : '' ?>><span class="pl-swatch"><span style="background:<?= $n ?>"></span><span style="background:<?= $p ?>"></span></span><span class="text-[11px] font-bold mt-1 block"><?= e($pn) ?></span></label><?php endforeach; ?>
    </div></div>
    <div class="flex justify-end"><button class="ny-btn-accent">Next: your building<i class="fa-solid fa-arrow-right"></i></button></div>
  </form>
<?php elseif ($step === 2): ?>
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'save-property'])) ?>" class="ny-panel p-6 space-y-5">
    <input type="hidden" name="next" value="<?= e(page('setup', ['step' => 3])) ?>">
    <div><h2 class="font-display text-xl font-extrabold">Your building</h2><p class="text-sm text-muted">The block, plot or apartments you rent out.</p></div>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?= ui_field('Building name *', ui_input('name', '', 'text', 'required placeholder="e.g. Mama Njeri Apartments"')) ?>
      <?= ui_field('Location', ui_input('location', $acc['town'], 'text', 'placeholder="e.g. Kahawa West, Nairobi"')) ?>
      <?= ui_field('Caretaker name', ui_input('caretaker_name')) ?><?= ui_field('Caretaker phone', ui_input('caretaker_phone', '', 'tel')) ?>
    </div>
    <div class="flex justify-between"><a href="<?= e(page('setup', ['step' => 1])) ?>" class="ny-btn-ghost"><i class="fa-solid fa-arrow-left"></i>Back</a><button class="ny-btn-accent">Next: the houses<i class="fa-solid fa-arrow-right"></i></button></div>
  </form>
<?php elseif ($step === 3): ?>
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'generate-units'])) ?>" class="ny-panel p-6 space-y-5" id="gen">
    <input type="hidden" name="property_id" value="<?= (int)$prop['id'] ?>"><input type="hidden" name="next" value="<?= e(page('setup', ['step' => 4])) ?>">
    <div><h2 class="font-display text-xl font-extrabold">The houses in <?= e($prop['name']) ?></h2><p class="text-sm text-muted">Tell us the floors and how many houses per floor — we'll create them all. You can rename or change rent per house afterwards.</p></div>
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
      <?= ui_field('Floors (incl. ground)', ui_input('floors', 4, 'number', 'min="1" max="40" data-g')) ?>
      <?= ui_field('Houses per floor', ui_input('per_floor', 6, 'number', 'min="1" max="60" data-g')) ?>
      <?= ui_field('Usual rent (KSh)', ui_input('rent', 12000, 'number', 'min="0" step="any" data-g')) ?>
      <?= ui_field('Deposit (KSh)', ui_input('deposit', 12000, 'number', 'min="0" step="any"')) ?>
      <?= ui_field('House type', ui_select('unit_type', ui_kv_options(UNIT_TYPES, 'one_bed')), 'col-span-2') ?>
      <?= ui_field('Numbering', ui_select('style', ui_kv_options(['floors' => 'G01, G02 … 101, 102', 'letters' => 'A1, A2 … B1, B2', 'numbers' => '101, 102 … 201, 202'], 'floors'), 'data-g'), 'col-span-2') ?>
    </div>
    <div class="rounded-md bg-surface2/60 p-4 text-sm" id="gen-preview"></div>
    <div class="flex justify-between"><a href="<?= e(page('setup', ['step' => 2])) ?>" class="ny-btn-ghost"><i class="fa-solid fa-arrow-left"></i>Back</a><button class="ny-btn-accent"><i class="fa-solid fa-wand-magic-sparkles"></i>Create the houses</button></div>
  </form>
  <?php page_script('<script>$(function(){function pv(){const f=+$("[name=floors]").val()||0,p=+$("[name=per_floor]").val()||0,r=+$("[name=rent]").val()||0,s=$("[name=style]").val();const ex=[];for(let i=0;i<Math.min(f,2);i++)for(let j=1;j<=Math.min(p,3);j++)ex.push(s==="letters"?String.fromCharCode(65+i)+j:(s==="numbers"?((i+1)*100+j):((i?i:"G")+String(j).padStart(2,"0"))));$("#gen-preview").html("<b>"+(f*p)+" houses</b> · e.g. "+ex.join(", ")+"… · full building rent <b>"+NY.money(f*p*r)+"</b> a month")}$("[data-g],[name=style]").on("input change",pv);pv()})</script>'); ?>
<?php else: ?>
  <div class="ny-panel p-8 text-center">
    <span class="mx-auto grid h-16 w-16 place-items-center rounded-full pl-step-done text-2xl"><i class="fa-solid fa-check"></i></span>
    <h2 class="font-display text-2xl font-extrabold mt-4">Your building is ready</h2>
    <p class="text-muted mt-1"><?= plural((int)val("SELECT COUNT(*) FROM ppt_units WHERE account_id = ?", [$acc['id']]), 'house') ?> created. Next, move your tenants in — it takes about a minute each.</p>
    <div class="mt-6 flex flex-wrap justify-center gap-2"><a href="<?= e(page('move-in')) ?>" class="ny-btn-accent"><i class="fa-solid fa-key"></i>Move a tenant in</a><a href="<?= e(page('units')) ?>" class="ny-btn-ghost">Review the houses</a><a href="<?= e(page('home')) ?>" class="ny-btn-ghost">Go to home</a></div>
  </div>
<?php endif; ?>
</div>
