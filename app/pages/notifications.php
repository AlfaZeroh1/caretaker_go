<?php
$rows = all("SELECT * FROM acc_notifications WHERE account_id = ? AND (user_id IS NULL OR user_id = ?) ORDER BY id DESC LIMIT 100", [$acc['id'], $me['id']]);
$title = 'Notifications'; $actions = '<button class="ny-btn-ghost" data-action="' . e(url('app/api.php', ['r' => 'notifications-read'])) . '"><i class="fa-solid fa-check-double"></i>Mark all read</button>';
?>
<div class="ny-panel divide-y divide-line max-w-3xl"><?php foreach ($rows as $n): ?><a href="<?= e($n['link_url'] ?: '#') ?>" class="flex gap-3 p-4 hover:bg-surface2/50 <?= $n['read_at'] ? '' : 'bg-accent/[.05]' ?>"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid <?= e($n['icon'] ?: 'fa-bell') ?>"></i></span><span class="flex-1 min-w-0"><b class="block text-sm"><?= e($n['title']) ?></b><span class="text-xs text-muted"><?= e((string)$n['body']) ?></span></span><span class="text-[11px] text-muted whitespace-nowrap"><?= time_ago($n['created_at']) ?></span></a><?php endforeach; ?>
<?= $rows ? '' : ui_empty('fa-bell', 'Nothing yet') ?></div>
