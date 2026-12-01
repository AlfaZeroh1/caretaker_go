<?php
$subtitle = 'Price, trial, limits and payment details for the whole platform';
$groups = ['plan' => ['Pricing & trial', 'fa-tag'], 'limits' => ['Free vs Premium limits', 'fa-scale-balanced'], 'payments' => ['How accounts pay you', 'fa-mobile-screen-button'], 'company' => ['Your company', 'fa-building']];
$bool = ['prorate_first_month', 'azania_mpesa_live', 'signup_open'];
?>
<form data-ajax="<?= e(url('azania/api.php', ['r' => 'settings-save'])) ?>" class="grid grid-cols-1 xl:grid-cols-2 gap-6">
<?php foreach ($groups as $g => [$gl, $gi]): ?><section class="ny-panel p-5 space-y-4"><h2 class="ny-section-title"><i class="fa-solid <?= $gi ?>"></i><?= $gl ?></h2>
  <?php foreach (AZ_DEFAULTS as $k => [$def, $label, $grp]): if ($grp !== $g) continue; $v = az_setting($k); ?>
    <?php if (in_array($k, $bool, true)): ?><label class="flex items-start gap-3 text-sm"><input type="hidden" name="s[<?= $k ?>]" value="0"><input type="checkbox" name="s[<?= $k ?>]" value="1" class="mt-1" <?= $v === '1' ? 'checked' : '' ?>><span><b><?= e($label) ?></b><span class="block text-xs text-muted">Default: <?= $def === '1' ? 'on' : 'off' ?></span></span></label>
    <?php else: ?><?= ui_field(e($label), ui_input("s[$k]", $v, is_numeric($def) && $k !== 'azania_paybill' ? 'number' : 'text', is_numeric($def) ? 'min="0" step="any"' : '')) ?><?php endif; ?>
  <?php endforeach; ?>
  <?php if ($g === 'plan'): ?><div class="rounded-md bg-surface2/70 p-3 text-xs text-muted"><i class="fa-solid fa-circle-info mr-1"></i>A new price applies from the next invoice. Invoices already sent keep their price.</div><?php endif; ?>
</section><?php endforeach; ?>
<div class="xl:col-span-2 flex justify-end"><button class="ny-btn-accent"><i class="fa-solid fa-check"></i>Save settings</button></div>
</form>
