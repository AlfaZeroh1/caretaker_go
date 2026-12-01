<?php
/** Outgoing SMS / email (simulated & logged until a gateway is configured) and in-app notifications. */
function send_sms(?int $accountId, ?string $to, string $body, string $kind = 'general', ?int $tenantId = null): void {
    $to = normalize_phone($to); if (!$to) return;
    $status = 'simulated';
    if (config('sms.provider') === 'africastalking' && config('sms.api_key')) {
        $ch = curl_init('https://api.africastalking.com/version1/messaging');
        curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['apiKey: ' . config('sms.api_key'), 'Accept: application/json'],
            CURLOPT_POSTFIELDS => http_build_query(['username' => config('sms.username'), 'to' => $to, 'message' => $body, 'from' => config('sms.sender_id') ?: null])]);
        $ok = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch); $status = $ok !== false && $code < 300 ? 'sent' : 'failed';
    }
    insert('ops_messages', ['account_id' => $accountId, 'channel' => 'sms', 'to_address' => $to, 'body' => mb_substr($body, 0, 1000), 'kind' => $kind, 'tenant_id' => $tenantId, 'status' => $status]);
}
function send_email(?int $accountId, ?string $to, string $subject, string $html, string $kind = 'general', ?int $tenantId = null): void {
    if (!$to || !filter_var($to, FILTER_VALIDATE_EMAIL)) return;
    $acc = $accountId ? account($accountId) : null;
    $brand = $acc['color_primary'] ?? '#C8102E'; $name = $acc['name'] ?? 'Nyatta Ploti';
    $body = '<!doctype html><html><body style="margin:0;background:#F3F0EB;font-family:Segoe UI,Arial,sans-serif;color:#141414"><table width="100%" cellpadding="0" cellspacing="0" style="padding:24px 0"><tr><td align="center">'
        . '<table width="580" cellpadding="0" cellspacing="0" style="max-width:580px;background:#fff;border-radius:10px;overflow:hidden;border:1px solid #E5DFD7"><tr><td style="height:6px;background:' . $brand . '"></td></tr>'
        . '<tr><td style="padding:18px 26px;font-size:20px;font-weight:800">' . e($name) . '</td></tr><tr><td style="padding:0 26px 26px;font-size:15px;line-height:1.6">' . $html . '</td></tr>'
        . '<tr><td style="padding:14px 26px;background:#FAF8F5;color:#706963;font-size:12px">Sent with Nyatta Ploti</td></tr></table></td></tr></table></body></html>';
    $status = 'simulated';
    if (config('app.env') === 'production' && function_exists('mail')) {
        $from = config('mail.from'); $hdr = "MIME-Version: 1.0\r\nContent-type: text/html; charset=UTF-8\r\nFrom: " . ($acc ? '"' . str_replace('"', '', $name) . '" ' : '') . "<$from>\r\n";
        $status = @mail($to, $subject, $body, $hdr) ? 'sent' : 'failed';
    }
    insert('ops_messages', ['account_id' => $accountId, 'channel' => 'email', 'to_address' => $to, 'subject' => mb_substr($subject, 0, 160), 'body' => $body, 'kind' => $kind, 'tenant_id' => $tenantId, 'status' => $status]);
}
function notify_account(int $accountId, string $title, ?string $body = null, string $icon = 'fa-bell', ?string $link = null, ?int $userId = null): void {
    insert('acc_notifications', ['account_id' => $accountId, 'user_id' => $userId, 'title' => mb_substr($title, 0, 160), 'body' => $body ? mb_substr($body, 0, 255) : null, 'icon' => $icon, 'link_url' => $link]);
}
function unread_count(): int { return (int)val("SELECT COUNT(*) FROM acc_notifications WHERE account_id = ? AND (user_id IS NULL OR user_id = ?) AND read_at IS NULL", [acc_id(), me()['id'] ?? 0]); }
