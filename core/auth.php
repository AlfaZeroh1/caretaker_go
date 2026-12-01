<?php
/** Sign-in for the three kinds of people: account users (landlords & caretakers), tenants, and Azania admins. */

/* ---------------- account users ---------------- */
function user_login(string $email, string $password): ?string {
    $u = one("SELECT u.*, a.status AS account_status FROM acc_users u JOIN acc_accounts a ON a.id = u.account_id WHERE u.email = ? LIMIT 1", [strtolower(trim($email))]);
    if (!$u || !$u['password_hash'] || !password_verify($password, $u['password_hash'])) return 'That email and password don\'t match.';
    if (!$u['is_active']) return 'Your access has been switched off. Ask the account owner.';
    if ($u['account_status'] === 'closed') return 'This account has been closed.';
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id']; $_SESSION['account_id'] = (int)$u['account_id']; unset($_SESSION['impersonated_by']);
    q("UPDATE acc_users SET last_login_at = NOW() WHERE id = ?", [$u['id']]);
    audit('login', 'Signed in', (int)$u['account_id']);
    return null;
}
function me(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    if (empty($_SESSION['user_id'])) return $u = null;
    $u = one("SELECT * FROM acc_users WHERE id = ? AND is_active = 1", [(int)$_SESSION['user_id']]) ?: null;
    if (!$u) unset($_SESSION['user_id'], $_SESSION['account_id']);
    return $u;
}
function require_user(): array {
    $u = me(); if ($u) return $u;
    if (is_ajax() || str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) json_fail('Please sign in again.', 401);
    $_SESSION['intended'] = $_SERVER['REQUEST_URI'] ?? ''; redirect(url('login.php'));
}
function role(): string { return me()['role'] ?? 'caretaker'; }
function is_owner(): bool { return role() === 'owner'; }
function can_manage(): bool { return in_array(role(), ['owner', 'manager'], true); }
/** Caretakers run the day to day; money settings, team, plan and branding need the owner or a manager. */
function require_manager(): void { if (!can_manage()) { if (is_ajax() || str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) json_fail('Only the owner or a manager can do that.', 403); http_response_code(403); $GLOBALS['__forbidden'] = true; } }
function impersonating(): ?int { return isset($_SESSION['impersonated_by']) ? (int)$_SESSION['impersonated_by'] : null; }

/* ---------------- tenants (self-service portal) ---------------- */
function tenant_login(int $accountId, string $login, string $password): ?string {
    $login = trim($login); $phone = normalize_phone($login);
    $t = one("SELECT * FROM ppt_tenants WHERE account_id = ? AND (portal_username = ? OR (? IS NOT NULL AND phone = ?)) AND portal_status IN ('active','disabled') LIMIT 1", [$accountId, strtolower($login), $phone, $phone]);
    if (!$t || !$t['portal_password_hash'] || !password_verify($password, $t['portal_password_hash'])) return 'Those details don\'t match. New here? Create your account first.';
    if ($t['portal_status'] === 'disabled') return 'Your access has been paused by the landlord.';
    session_regenerate_id(true);
    $_SESSION['tenant_id'] = (int)$t['id']; $_SESSION['tenant_account_id'] = $accountId;
    q("UPDATE ppt_tenants SET portal_last_login = NOW() WHERE id = ?", [$t['id']]);
    return null;
}
function tenant_me(): ?array {
    static $t = false;
    if ($t !== false) return $t;
    if (empty($_SESSION['tenant_id'])) return $t = null;
    $t = one("SELECT * FROM ppt_tenants WHERE id = ? AND account_id = ? AND portal_status = 'active'", [(int)$_SESSION['tenant_id'], (int)($_SESSION['tenant_account_id'] ?? 0)]) ?: null;
    if (!$t) unset($_SESSION['tenant_id']);
    return $t;
}
function require_tenant(): array {
    $t = tenant_me(); if ($t) return $t;
    if (is_ajax() || str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) json_fail('Please sign in again.', 401);
    $code = $_SESSION['tenant_account_code'] ?? ($_GET['a'] ?? '');
    redirect(url('t/login.php', ['a' => $code]));
}

/* ---------------- Azania (platform owner) ---------------- */
function az_login(string $email, string $password): ?string {
    $a = one("SELECT * FROM az_admins WHERE email = ? AND is_active = 1", [strtolower(trim($email))]);
    if (!$a || !password_verify($password, $a['password_hash'])) return 'Wrong email or password.';
    session_regenerate_id(true); $_SESSION['az_id'] = (int)$a['id'];
    q("UPDATE az_admins SET last_login_at = NOW() WHERE id = ?", [$a['id']]);
    audit('azania_login', 'Azania sign-in: ' . $a['email']);
    return null;
}
function az_me(): ?array { static $a = false; if ($a !== false) return $a; return $a = empty($_SESSION['az_id']) ? null : (one("SELECT * FROM az_admins WHERE id = ? AND is_active = 1", [(int)$_SESSION['az_id']]) ?: null); }
function require_az(): array {
    $a = az_me(); if ($a) return $a;
    if (is_ajax() || str_ends_with($_SERVER['SCRIPT_NAME'] ?? '', 'api.php')) json_fail('Please sign in again.', 401);
    redirect(url('azania/login.php'));
}
function az_can(string $what): bool { $r = az_me()['role'] ?? ''; return $r === 'owner' || ($what === 'finance' && $r === 'finance') || ($what === 'support' && in_array($r, ['support', 'finance'], true)); }

/** Azania support can open an account as its owner (logged + bannered). One-time token, 2-minute life. */
function impersonation_token(int $userId): string {
    $tok = bin2hex(random_bytes(24));
    q("REPLACE INTO sys_rate_limits (bucket, hits, window_ends) VALUES (?, ?, ?)", ['imp:' . hash('sha256', $tok), $userId * 1000 + (int)$_SESSION['az_id'] % 1000, date('Y-m-d H:i:s', time() + 120)]);
    q("REPLACE INTO sys_rate_limits (bucket, hits, window_ends) VALUES (?, ?, ?)", ['impby:' . hash('sha256', $tok), (int)$_SESSION['az_id'], date('Y-m-d H:i:s', time() + 120)]);
    return $tok;
}
function consume_impersonation(string $tok): bool {
    $h = hash('sha256', $tok);
    $r = one("SELECT hits FROM sys_rate_limits WHERE bucket = ? AND window_ends > NOW()", ['imp:' . $h]);
    $by = val("SELECT hits FROM sys_rate_limits WHERE bucket = ? AND window_ends > NOW()", ['impby:' . $h]);
    q("DELETE FROM sys_rate_limits WHERE bucket IN (?, ?)", ['imp:' . $h, 'impby:' . $h]);
    if (!$r || !$by) return false;
    $u = one("SELECT * FROM acc_users WHERE id = ?", [intdiv((int)$r['hits'], 1000)]);
    if (!$u) return false;
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$u['id']; $_SESSION['account_id'] = (int)$u['account_id']; $_SESSION['impersonated_by'] = (int)$by;
    audit('impersonate', 'Azania opened the account as ' . $u['email'], (int)$u['account_id']);
    return true;
}
