<?php
$tab = (string)($_GET['tab'] ?? 'brand');
$title = 'Settings'; $subtitle = 'Make the system yours';
$tabs = ['brand' => ['Look & feel', 'fa-palette'], 'rules' => ['Rent rules', 'fa-calendar-day'], 'mpesa' => ['M-Pesa', 'fa-mobile-screen-button'], 'portal' => ['Tenant portal', 'fa-mobile-screen'], 'team' => ['Team', 'fa-users']];
echo ui_tabs($tabs, $tab);
if (!can_manage() && $tab !== 'portal') { echo '<div class="ny-panel">' . ui_empty('fa-lock', 'Only the owner or a manager can change settings') . '</div>'; return; }
if ($tab === 'brand'): ?>
<div class="grid grid-cols-1 xl:grid-cols-[1fr_380px] gap-6 items-start">
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'brand-save'])) ?>" class="ny-panel p-6 space-y-5" enctype="multipart/form-data" id="brand">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <?= ui_field('Business name *', ui_input('name', $acc['name'], 'text', 'required data-pv="name"')) ?><?= ui_field('Slogan', ui_input('slogan', $acc['slogan'], 'text', 'data-pv="slogan" placeholder="e.g. Your home away from home"')) ?>
      <?= ui_field('Phone (on bills)', ui_input('phone', $acc['phone'], 'tel')) ?><?= ui_field('Email (on bills)', ui_input('email', $acc['email'], 'email')) ?>
      <?= ui_field('Town', ui_input('town', $acc['town'])) ?><?= ui_field('Receipt footer', ui_input('receipt_footer', $acc['receipt_footer'], 'text', 'placeholder="Asante for paying on time."')) ?>
      <div class="sm:col-span-2"><span class="ny-label">Logo</span><div class="flex items-center gap-4"><?= account_logo($acc, 'h-16 w-16') ?><input type="file" name="logo" accept="image/*" class="ny-input !py-2 flex-1" id="logo-in"><?php if ($acc['logo_path']): ?><label class="ny-switch text-sm"><input type="checkbox" name="remove_logo" value="1">Remove</label><?php endif; ?></div></div>
    </div>
    <div><span class="ny-label">Colour palette</span><div class="grid grid-cols-3 sm:grid-cols-5 gap-3">
      <?php foreach (PALETTES as $k => [$pn, $p, $n, $s]): ?><label class="pl-choice-sw cursor-pointer text-center"><input type="radio" name="palette" value="<?= $k ?>" data-p="<?= $p ?>" data-n="<?= $n ?>" data-s="<?= $s ?>" class="sr-only" <?= $acc['palette'] === $k ? 'checked' : '' ?>><span class="pl-swatch"><span style="background:<?= $n ?>"></span><span style="background:<?= $p ?>"></span></span><span class="text-[11px] font-bold mt-1 block"><?= e($pn) ?></span></label><?php endforeach; ?>
      <label class="pl-choice-sw cursor-pointer text-center"><input type="radio" name="palette" value="custom" class="sr-only" <?= $acc['palette'] === 'custom' ? 'checked' : '' ?>><span class="pl-swatch" style="background:conic-gradient(#e11d48,#f59e0b,#10b981,#0ea5e9,#8b5cf6,#e11d48)"></span><span class="text-[11px] font-bold mt-1 block">My own</span></label>
    </div></div>
    <div class="grid grid-cols-3 gap-3" id="custom-cols">
      <?= ui_field('Main colour', '<input type="color" name="color_primary" value="' . e($acc['color_primary']) . '" class="h-11 w-full rounded-md border border-line cursor-pointer">') ?>
      <?= ui_field('Menu colour', '<input type="color" name="color_nav" value="' . e($acc['color_nav']) . '" class="h-11 w-full rounded-md border border-line cursor-pointer">') ?>
      <?= ui_field('Background', '<input type="color" name="color_soft" value="' . e($acc['color_soft']) . '" class="h-11 w-full rounded-md border border-line cursor-pointer">') ?>
    </div>
    <div class="flex justify-end"><button class="ny-btn-accent"><i class="fa-solid fa-floppy-disk"></i>Save look & feel</button></div>
  </form>
  <div class="xl:sticky xl:top-24"><p class="ny-label">Live preview</p>
    <div class="rounded-lg overflow-hidden border border-line shadow-lift" id="pv">
      <div class="flex"><div class="w-28 p-3 space-y-2" id="pv-nav" style="background:<?= e($acc['color_nav']) ?>;color:<?= e(ink_for($acc['color_nav'])) ?>"><div class="h-8 w-8 rounded-md grid place-items-center text-xs font-extrabold" id="pv-logo" style="background:<?= e($acc['color_primary']) ?>;color:#fff"><?= e(initials($acc['name'])) ?></div><div class="h-2 rounded bg-current opacity-30"></div><div class="h-6 rounded" id="pv-act" style="background:<?= e($acc['color_primary']) ?>"></div><div class="h-2 rounded bg-current opacity-30"></div><div class="h-2 rounded bg-current opacity-30"></div></div>
        <div class="flex-1 p-4 space-y-3" id="pv-bg" style="background:<?= e($acc['color_soft']) ?>"><p class="font-display font-extrabold text-[#111]" id="pv-name"><?= e($acc['name']) ?></p><p class="text-[11px] text-[#706963] -mt-2" id="pv-slogan"><?= e($acc['slogan']) ?></p>
          <div class="rounded-md bg-white p-3 text-[#111] text-xs shadow-sm"><p class="text-[10px] uppercase font-bold text-[#706963]">November rent</p><p class="font-extrabold text-lg">KSh 186,000</p><div class="h-1.5 bg-[#eee] rounded mt-1"><div class="h-full w-2/3 rounded" id="pv-bar" style="background:<?= e($acc['color_primary']) ?>"></div></div></div>
          <span class="inline-block rounded-md px-3 py-1.5 text-xs font-bold text-white" id="pv-btn" style="background:<?= e($acc['color_primary']) ?>">Record payment</span></div></div>
      <div class="h-2" id="pv-check" style="background-color:<?= e($acc['color_primary']) ?>;background-image:var(--pl-check)"></div>
    </div>
    <p class="text-xs text-muted mt-2">Your tenants see the same colours and logo in their portal and on bills.</p>
  </div>
</div>
<?php page_script('<script>function ink(h){const n=parseInt(h.slice(1),16),r=n>>16,g=n>>8&255,b=n&255;return(.299*r+.587*g+.114*b)>160?"#111":"#fff"}
function apply(p,n,s){$("#pv-nav").css({background:n,color:ink(n)});$("#pv-logo,#pv-act,#pv-bar,#pv-btn").css("background",p);$("#pv-btn,#pv-logo").css("color",ink(p));$("#pv-bg").css("background",s);$("#pv-check").css("background-color",p)}
function cur(){const $r=$("#brand [name=palette]:checked");if($r.val()==="custom"){$("#custom-cols").removeClass("hidden");apply($("[name=color_primary]").val(),$("[name=color_nav]").val(),$("[name=color_soft]").val())}else{$("#custom-cols").addClass("hidden");apply($r.data("p"),$r.data("n"),$r.data("s"))}}
$("#brand").on("change input","[name=palette],[type=color]",cur);$("[data-pv]").on("input",function(){$("#pv-"+$(this).data("pv")).text(this.value);if($(this).data("pv")==="name")$("#pv-logo").text(this.value.split(/\\s+/).map(w=>w[0]||"").join("").slice(0,2).toUpperCase())});
$("#logo-in").on("change",function(){const f=this.files[0];if(f){const u=URL.createObjectURL(f);$("#pv-logo").html(`<img src="${u}" class="h-8 w-8 object-contain rounded-md bg-white">`)}});cur();</script>');
elseif ($tab === 'rules'): ?>
<form data-ajax="<?= e(url('app/api.php', ['r' => 'rules-save'])) ?>" class="ny-panel p-6 space-y-5 max-w-2xl">
  <div class="grid grid-cols-2 gap-4"><?= ui_field('Bills go out on day', ui_input('invoice_day', $acc['invoice_day'], 'number', 'min="1" max="28"')) ?><?= ui_field('Rent is due on day', ui_input('due_day', $acc['due_day'], 'number', 'min="1" max="28"')) ?></div>
  <div class="border-t border-line pt-5"><p class="font-bold flex items-center gap-2">Automatic late fee <?= feature('late_fees') ? '' : pl_badge() ?></p><p class="text-sm text-muted mb-3">Added once to a rent bill that's still unpaid after the grace days.</p>
    <div class="grid grid-cols-3 gap-4"><?= ui_field('Type', ui_select('late_fee_type', ui_kv_options(['none' => 'No late fee', 'fixed' => 'Fixed amount', 'percent' => '% of balance'], $acc['late_fee_type']), feature('late_fees') ? '' : 'disabled')) ?><?= ui_field('Amount / %', ui_input('late_fee_value', $acc['late_fee_value'], 'number', 'step="any"' . (feature('late_fees') ? '' : ' disabled'))) ?><?= ui_field('Grace days', ui_input('late_fee_grace_days', $acc['late_fee_grace_days'], 'number', 'min="0"' . (feature('late_fees') ? '' : ' disabled'))) ?></div>
    <?= feature('late_fees') ? '' : '<button type="button" class="text-sm font-bold text-accent mt-2" data-premium="late_fees" data-premium-title="Automatic late fees" data-premium-pitch="' . e(FEATURES['late_fees'][2]) . '"><i class="fa-solid fa-crown pl-crown"></i> Unlock late fees</button>' ?></div>
  <div class="flex justify-end"><button class="ny-btn-accent"><i class="fa-solid fa-floppy-disk"></i>Save rules</button></div>
</form>
<?php elseif ($tab === 'mpesa'): $c = json_decode((string)ny_decrypt($acc['mpesa_creds']), true) ?: []; ?>
<?= premium_note('mpesa_auto', 'You can fill this in now. Connecting your paybill or till so payments match themselves is part of Premium. On Free, keep recording M-Pesa payments by hand.') ?>
<div class="grid grid-cols-1 xl:grid-cols-[1fr_360px] gap-6 items-start">
  <form <?= feature('mpesa_auto') ? 'data-ajax="' . e(url('app/api.php', ['r' => 'mpesa-save'])) . '"' : 'onsubmit="return false"' ?> class="ny-panel p-6 space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4"><?= ui_field('Collect with', ui_select('mpesa_type', ui_kv_options(['none' => 'Not connected', 'paybill' => 'Paybill', 'till' => 'Buy Goods till'], $acc['mpesa_type']))) ?><?= ui_field('Paybill / till number', ui_input('mpesa_number', $acc['mpesa_number'], 'text', 'inputmode="numeric"')) ?></div>
    <p class="text-sm text-muted">With a paybill, tenants use their <b>house number</b> as the account number (e.g. <span class="font-mono">B04</span>) and the money is matched to them. If they type something else, we match by phone number, or it waits on Payments for you to match.</p>
    <details class="rounded-md border border-line p-4" <?= $acc['mpesa_live'] ? 'open' : '' ?>><summary class="font-bold cursor-pointer">Daraja keys (to go live)</summary>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4"><?= ui_field('Consumer key', ui_input('consumer_key', !empty($c['consumer_key']) ? '••••••••' : '')) ?><?= ui_field('Consumer secret', ui_input('consumer_secret', !empty($c['consumer_secret']) ? '••••••••' : '')) ?><?= ui_field('Passkey (STK)', ui_input('passkey', !empty($c['passkey']) ? '••••••••' : '')) ?>
        <div class="space-y-2 pt-6"><label class="ny-switch"><input type="checkbox" name="sandbox" value="1" <?= !empty($c['sandbox']) ? 'checked' : '' ?>>Safaricom sandbox</label><label class="ny-switch"><input type="checkbox" name="mpesa_live" value="1" <?= $acc['mpesa_live'] ? 'checked' : '' ?>>Live (real money)</label></div></div>
      <p class="text-xs text-muted mt-3">Give Safaricom these URLs: confirmation <span class="font-mono break-all"><?= e(abs_url('webhooks/mpesa.php', ['kind' => 'c2b', 'a' => $acc['code']])) ?></span> · validation <span class="font-mono break-all"><?= e(abs_url('webhooks/mpesa.php', ['kind' => 'validate', 'a' => $acc['code']])) ?></span></p></details>
    <div class="flex justify-end"><?= feature('mpesa_auto') ? '<button class="ny-btn-accent"><i class="fa-solid fa-floppy-disk"></i>Save M-Pesa</button>' : premium_button('mpesa_auto', 'Connect M-Pesa', 'fa-plug', '', 'ny-btn-accent') ?></div>
  </form>
  <form <?= feature('mpesa_auto') ? 'data-ajax="' . e(url('app/api.php', ['r' => 'mpesa-test'])) . '"' : 'onsubmit="return false"' ?> class="ny-panel p-5 space-y-3">
    <h3 class="ny-section-title"><i class="fa-solid fa-flask"></i>Try it with a test payment</h3><p class="text-sm text-muted">Sends a pretend M-Pesa payment through the real matching. No money moves.</p>
    <?= ui_field('Amount', ui_input('amount', 1000, 'number')) ?><?= ui_field('Account number (house)', ui_input('ref', (string)val("SELECT u.unit_no FROM ppt_units u WHERE u.account_id = ? AND u.status = 'occupied' ORDER BY u.id LIMIT 1", [$acc['id']]))) ?><?= ui_field('Phone', ui_input('phone', '0712000000')) ?>
    <?= feature('mpesa_auto') ? '<button class="ny-btn-dark w-full"><i class="fa-solid fa-bolt"></i>Send test payment</button>' : premium_button('mpesa_auto', 'Send test payment', 'fa-bolt', '', 'ny-btn-dark w-full') ?>
  </form>
</div>
<?php elseif ($tab === 'portal'): $link = abs_url('t/', ['a' => $acc['code']]); $active = (int)val("SELECT COUNT(*) FROM ppt_tenants WHERE account_id = ? AND portal_status = 'active'", [$acc['id']]); $tot = (int)val("SELECT COUNT(*) FROM ppt_tenancies WHERE account_id = ? AND status = 'active'", [$acc['id']]); ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
  <div class="ny-panel p-6 space-y-4">
    <h3 class="font-display text-xl font-extrabold">Your tenant portal</h3>
    <p class="text-sm text-muted">Share this link with your tenants (WhatsApp group, notice board, SMS). They create their own account with the phone number you saved for them.</p>
    <div class="flex gap-2"><input class="ny-input font-mono !text-sm" readonly value="<?= e($link) ?>" onclick="this.select()"><button class="ny-btn-ghost" onclick="navigator.clipboard&&navigator.clipboard.writeText('<?= e($link) ?>');NY.toast('Copied')"><i class="fa-regular fa-copy"></i></button></div>
    <p class="text-sm">Building code: <b class="font-mono text-lg"><?= e($acc['code']) ?></b></p>
    <a class="ny-btn-ghost" target="_blank" href="https://wa.me/?text=<?= rawurlencode('Hello neighbours! You can now see your rent bills and receipts on your phone. Create your account here: ' . $link) ?>"><i class="fa-brands fa-whatsapp"></i>Share on WhatsApp</a>
    <div class="rounded-md bg-surface2/60 p-4"><p class="text-sm"><b><?= $active ?></b> of <?= $tot ?> tenants have signed up.</p><div class="ny-kpi-bar mt-2"><span style="width:<?= $tot ? round($active / $tot * 100) : 0 ?>%"></span></div></div>
  </div>
  <div class="ny-panel p-6"><h3 class="font-display text-lg font-extrabold mb-3">What tenants can do</h3>
    <?php foreach ([['Create their own account', true], ['See every bill and download receipts', true], ['See what they owe and how to pay', true], ['Pay rent with an M-Pesa prompt', feature('tenant_pay')], ['Report repairs and follow the fix', feature('repairs')], ['Read your notices', feature('notices')], ['Download statements', feature('statements')]] as [$l, $on]): ?>
      <p class="flex items-center gap-2.5 py-1.5 text-sm"><i class="fa-solid <?= $on ? 'fa-circle-check text-emerald-600' : 'fa-crown pl-crown' ?> w-4"></i><?= e($l) ?><?= $on ? '' : ' <span class="text-xs text-muted">(Premium)</span>' ?></p><?php endforeach; ?>
    <a class="ny-btn-accent mt-4" target="_blank" href="<?= e($link) ?>"><i class="fa-solid fa-arrow-up-right-from-square"></i>Open the portal</a>
  </div>
</div>
<?php else: $team = all("SELECT * FROM acc_users WHERE account_id = ? ORDER BY FIELD(role,'owner','manager','caretaker'), name", [$acc['id']]); $activeN = count(array_filter($team, fn($u) => $u['is_active'])); $max = max_users(); ?>
<div class="ny-panel overflow-hidden mb-4"><div class="flex flex-wrap items-center gap-2 px-5 py-4"><h3 class="ny-section-title"><i class="fa-solid fa-users"></i>Team</h3><span class="text-sm text-muted"><?= $activeN ?> of <?= $max ?> on your plan</span>
  <span class="ml-auto"><?= $activeN < $max ? '<button class="ny-btn-accent !py-2" data-modal-open="#m-inv"><i class="fa-solid fa-user-plus"></i>Add someone</button>' : (is_premium() ? '' : premium_button('bigger_team', 'Add someone', 'fa-user-plus', '', 'ny-btn-accent !py-2')) ?></span></div>
  <table class="ny-table"><thead><tr><th>Name</th><th>Role</th><th>Last seen</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($team as $u): ?><tr><td><div class="flex items-center gap-2.5"><?= ui_avatar($u['name'], 'h-8 w-8') ?><div><b class="text-sm"><?= e($u['name']) ?></b><span class="block text-[11px] text-muted"><?= e($u['email']) ?></span></div></div></td>
    <td><?= $u['id'] == $me['id'] ? ucfirst($u['role']) : '<select class="ny-select !py-1 !w-auto text-sm" data-role="' . (int)$u['id'] . '">' . ui_kv_options(['owner' => 'Owner', 'manager' => 'Manager', 'caretaker' => 'Caretaker'], $u['role']) . '</select>' ?></td>
    <td class="text-xs"><?= $u['password_hash'] ? ($u['last_login_at'] ? time_ago($u['last_login_at']) : 'Never') : 'Invite pending' ?></td><td><?= pill($u['is_active'] ? 'active' : 'disabled', $u['is_active'] ? 'Active' : 'Off') ?></td>
    <td class="text-right"><?php if ($u['id'] != $me['id']): ?><button class="ny-btn-ghost !py-1 text-xs" data-action="<?= e(url('app/api.php', ['r' => 'team-update'])) ?>" data-payload='{"id":<?= (int)$u['id'] ?>,"is_active":"<?= $u['is_active'] ? 0 : 1 ?>"}'><?= $u['is_active'] ? 'Switch off' : 'Switch on' ?></button><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
<div class="ny-panel p-5 text-sm text-muted"><b class="text-ink">Who can do what:</b> <b>Owners</b> and <b>managers</b> can do everything. <b>Caretakers</b> handle the day to day — tenants, bills, payments, readings and repairs — but can't change settings, the team or the plan.</div>
<?= ui_modal('m-inv', 'Add someone to the team', '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">' . ui_field('Name *', ui_input('name', '', 'text', 'required')) . ui_field('Email *', ui_input('email', '', 'email', 'required')) . ui_field('Phone', ui_input('phone', '', 'tel')) . ui_field('Role', ui_select('role', ui_kv_options(['caretaker' => 'Caretaker', 'manager' => 'Manager']))) . '</div><p class="text-xs text-muted">They get an email with a link to set their password.</p>', url('app/api.php', ['r' => 'team-invite']), 'Send invite', 'max-w-xl', 'fa-user-plus') ?>
<?php page_script('<script>$("[data-role]").on("change",function(){NY.api("team-update",{id:$(this).data("role"),role:this.value}).then(r=>NY.toast(r.message))})</script>'); endif;
