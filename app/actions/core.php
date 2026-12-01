<?php
return [
    'counts' => [function () { json_out(['notifications' => unread_count()]); }],
    'dismiss-announcement' => [function () { q("INSERT IGNORE INTO az_announcement_dismissals (announcement_id, user_id) VALUES (?, ?)", [(int)input_int('id'), me()['id']]); json_ok([], 'Hidden'); }],
    'notifications-read' => [function () { q("UPDATE acc_notifications SET read_at = NOW() WHERE account_id = ? AND (user_id IS NULL OR user_id = ?) AND read_at IS NULL", [acc_id(), me()['id']]); json_ok([], 'All marked as read'); }],
    'profile' => [function () {
        $d = validate($_POST, ['name' => 'required|max:120', 'email' => 'required|email']); $email = strtolower(trim($d['email']));
        if (val("SELECT 1 FROM acc_users WHERE email = ? AND id <> ?", [$email, me()['id']])) throw new ValidationError(['email' => 'Another login already uses this email.']);
        update('acc_users', ['name' => trim($d['name']), 'email' => $email, 'phone' => normalize_phone(input('phone')), 'theme' => in_array(input('theme'), ['system', 'light', 'dark'], true) ? input('theme') : 'system'], 'id = :id', ['id' => me()['id']]);
        json_ok([], 'Profile saved');
    }],
    'password' => [function () {
        $u = me(); if (!password_verify((string)input('current'), (string)$u['password_hash'])) throw new ValidationError(['current' => 'Your current password is not right.']);
        $p = (string)input('password'); if (strlen($p) < 8 || !preg_match('/\d/', $p)) throw new ValidationError(['password' => 'Use at least 8 characters including a number.']);
        update('acc_users', ['password_hash' => password_hash($p, PASSWORD_DEFAULT)], 'id = :id', ['id' => $u['id']]); json_ok([], 'Password changed');
    }],
];
