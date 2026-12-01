<?php $title = 'My profile'; ?>
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 max-w-4xl">
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'profile'])) ?>" class="ny-panel p-6 space-y-4"><h3 class="ny-section-title"><i class="fa-solid fa-id-card"></i>Me</h3>
    <?= ui_field('Name', ui_input('name', $me['name'], 'text', 'required')) . ui_field('Email (your login)', ui_input('email', $me['email'], 'email', 'required')) . ui_field('Phone', ui_input('phone', $me['phone'], 'tel')) . ui_field('Theme', ui_select('theme', ui_kv_options(['system' => 'Follow my phone', 'light' => 'Light', 'dark' => 'Dark'], $me['theme']))) ?>
    <button class="ny-btn-accent"><i class="fa-solid fa-floppy-disk"></i>Save</button></form>
  <form data-ajax="<?= e(url('app/api.php', ['r' => 'password'])) ?>" class="ny-panel p-6 space-y-4"><h3 class="ny-section-title"><i class="fa-solid fa-lock"></i>Password</h3>
    <?= ui_field('Current password', ui_input('current', '', 'password', 'required')) . ui_field('New password', ui_input('password', '', 'password', 'required')) ?><p class="text-xs text-muted">At least 8 characters including a number.</p>
    <button class="ny-btn-accent"><i class="fa-solid fa-key"></i>Change password</button></form>
</div>
