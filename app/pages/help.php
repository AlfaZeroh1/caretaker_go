<?php
$rows = all("SELECT t.*, (SELECT COUNT(*) FROM az_ticket_messages m WHERE m.ticket_id = t.id AND m.is_internal = 0) msgs FROM az_tickets t WHERE t.account_id = ? ORDER BY t.last_message_at DESC", [$acc['id']]);
$title = 'Help & support'; $subtitle = 'Ask the Caretaker Go team anything — questions, problems, ideas' . (is_premium() ? ' · Premium accounts get priority' : '');
$actions = '<button class="ny-btn-accent" data-modal-open="#m-tk"><i class="fa-solid fa-plus"></i>New request</button>';
?>
<div class="grid grid-cols-1 lg:grid-cols-[1fr_320px] gap-6 items-start">
  <div class="ny-panel overflow-hidden"><table class="ny-table"><thead><tr><th>Request</th><th>Type</th><th>Status</th><th>Updated</th></tr></thead><tbody>
  <?php foreach ($rows as $t): ?><tr data-href="<?= e(page('ticket', ['id' => $t['id']])) ?>"><td><b><?= e($t['subject']) ?></b><span class="block text-[11px] text-muted"><?= e($t['number']) ?> · <?= plural((int)$t['msgs'], 'message') ?></span></td><td class="text-sm"><?= ucfirst($t['category']) ?></td>
    <td><?= pill($t['status'], ['open' => 'Sent', 'pending_azania' => 'With support', 'pending_customer' => 'Waiting for you', 'resolved' => 'Resolved', 'closed' => 'Closed'][$t['status']], ['pending_customer' => 'violet', 'open' => 'blue', 'pending_azania' => 'amber', 'resolved' => 'green', 'closed' => 'slate'][$t['status']]) ?></td><td class="text-xs"><?= time_ago($t['last_message_at']) ?></td></tr><?php endforeach; ?>
  </tbody></table><?= $rows ? '' : ui_empty('fa-life-ring', 'No requests yet', 'If something isn\'t working or you have an idea, tell us here.') ?></div>
  <div class="ny-panel p-5 space-y-3 text-sm"><h3 class="ny-section-title"><i class="fa-solid fa-headset"></i>Other ways to reach us</h3>
    <p><i class="fa-solid fa-envelope w-5 text-accent"></i><?= e(az_setting('support_email')) ?></p><p><i class="fa-solid fa-phone w-5 text-accent"></i><?= e(az_setting('support_phone')) ?></p>
    <p class="text-muted">Your account code is <b class="font-mono text-ink"><?= e($acc['code']) ?></b> — mention it when you call.</p></div>
</div>
<?= ui_modal('m-tk', 'New support request', ui_field('Subject *', ui_input('subject', '', 'text', 'required')) . ui_field('Type', ui_select('category', ui_kv_options(['question' => 'Question', 'bug' => 'Something isn\'t working', 'billing' => 'Billing / my plan', 'feature' => 'An idea', 'account' => 'My account', 'other' => 'Other'])))
  . ui_field('Tell us more *', '<textarea name="body" class="ny-textarea" rows="5" required></textarea>') . ui_field('Screenshot (optional)', '<input type="file" name="attachment" accept="image/*,application/pdf" class="ny-input !py-2">'), url('app/api.php', ['r' => 'ticket-create']), 'Send to support', 'max-w-xl', 'fa-life-ring') ?>
