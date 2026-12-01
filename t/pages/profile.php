<?php ?>
<div class="grid gap-5 md:grid-cols-2">
  <div class="ny-panel p-5"><h2 class="ny-section-title mb-3"><i class="fa-solid fa-user"></i>My details</h2>
    <dl class="text-sm grid grid-cols-[110px_1fr] gap-y-2"><dt class="text-muted">Name</dt><dd class="font-bold"><?= e($t['name']) ?></dd><dt class="text-muted">Phone</dt><dd class="font-bold"><?= e($t['phone']) ?></dd><dt class="text-muted">Username</dt><dd class="font-bold"><?= e($t['portal_username']) ?></dd><dt class="text-muted">Tenant no.</dt><dd class="font-bold"><?= e($t['number']) ?></dd></dl>
    <p class="text-xs text-muted mt-3">Wrong name or phone? Ask <?= e($acc['name']) ?> to update it.</p></div>
  <form class="ny-panel p-5 space-y-3" data-ajax="<?= e(url('t/api.php', ['r' => 'profile'])) ?>"><h2 class="ny-section-title"><i class="fa-solid fa-envelope"></i>Contact</h2>
    <?= ui_field('Email (for receipts)', ui_input('email', $t['email'], 'email')) ?><button class="ny-btn-accent">Save</button></form>
  <form class="ny-panel p-5 space-y-3 md:col-span-2" data-ajax="<?= e(url('t/api.php', ['r' => 'password'])) ?>"><h2 class="ny-section-title"><i class="fa-solid fa-key"></i>Change password</h2>
    <div class="grid sm:grid-cols-3 gap-3"><?= ui_field('Current password', ui_input('current', '', 'password', 'required')) ?><?= ui_field('New password', ui_input('password', '', 'password', 'required minlength="6"')) ?><?= ui_field('Type it again', ui_input('password2', '', 'password', 'required')) ?></div><button class="ny-btn-accent">Change password</button></form>
</div>
<p class="text-center mt-8"><a href="<?= e(url('t/logout.php')) ?>" class="ny-btn-ghost"><i class="fa-solid fa-arrow-right-from-bracket"></i>Sign out</a></p>
