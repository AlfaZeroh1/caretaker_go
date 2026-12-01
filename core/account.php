<?php
/** The account (landlord business) in scope, plus its branding. */

function acc_id_or_null(): ?int {
    if (NY_APP === 'tenant') return isset($_SESSION['tenant_account_id']) ? (int)$_SESSION['tenant_account_id'] : null;
    if (NY_APP === 'azania') return $GLOBALS['__az_account'] ?? null;
    if (!empty($GLOBALS['__cli_account'])) return (int)$GLOBALS['__cli_account'];
    return isset($_SESSION['account_id']) ? (int)$_SESSION['account_id'] : null;
}
function acc_id(): int { $id = acc_id_or_null(); if (!$id) throw new RuntimeException('No account in scope.'); return $id; }
function account(?int $id = null, bool $fresh = false): ?array {
    static $cache = [];
    $id = $id ?? acc_id_or_null(); if (!$id) return null;
    if ($fresh || !array_key_exists($id, $cache)) $cache[$id] = one("SELECT * FROM acc_accounts WHERE id = ?", [$id]);
    return $cache[$id];
}
function account_by_code(string $code): ?array { return one("SELECT * FROM acc_accounts WHERE code = ? AND status <> 'closed'", [strtoupper(trim($code))]); }
/** Run code as a given account (cron, Azania tools). */
function as_account(int $id, callable $fn) { $prev = $GLOBALS['__cli_account'] ?? null; $GLOBALS['__cli_account'] = $id; $prevAz = $GLOBALS['__az_account'] ?? null; $GLOBALS['__az_account'] = $id;
    try { return $fn(); } finally { $GLOBALS['__cli_account'] = $prev; $GLOBALS['__az_account'] = $prevAz; } }

function account_code_generate(string $name): string {
    $base = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name) ?: 'HOME', 0, 4));
    do { $c = str_pad($base, 4, 'X') . random_int(10, 99); } while (val("SELECT 1 FROM acc_accounts WHERE code = ?", [$c]));
    return $c;
}

/* ---------------- branding ---------------- */
/** First entry is the Caretaker Go (Battle Cloud) default. Older keys stay so existing accounts keep working. */
const PALETTES = [
    'battle'    => ['Battle Cloud', '#0D98FF', '#000000', '#F4F7FB'],
    'signal'    => ['Signal orange', '#FF7606', '#000000', '#FFF8F2'],
    'shuka'     => ['Shuka',     '#C8102E', '#111111', '#FAF8F5'],
    'savanna'   => ['Savanna',   '#C2741A', '#2B2118', '#FBF6EE'],
    'lake'      => ['Lake Naivasha', '#0E7490', '#0B2530', '#F1F7F9'],
    'forest'    => ['Aberdare',  '#2F7D4A', '#142A1C', '#F4F8F3'],
    'jacaranda' => ['Jacaranda', '#7C4DBA', '#221636', '#F7F4FB'],
    'sunset'    => ['Mara sunset', '#E0592A', '#2A1712', '#FDF5F0'],
    'ocean'     => ['Diani',     '#1D5FD8', '#0F1B3D', '#F3F6FD'],
    'kitenge'   => ['Kitenge',   '#D4A017', '#1F1A3A', '#FCF9EF'],
    'charcoal'  => ['Charcoal',  '#3B3B3B', '#111111', '#F5F5F4'],
];
function hex_rgb(string $hex): array { $h = ltrim($hex, '#'); if (strlen($h) === 3) $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2]; return [hexdec(substr($h, 0, 2)), hexdec(substr($h, 2, 2)), hexdec(substr($h, 4, 2))]; }
function rgb_str(string $hex): string { return implode(' ', hex_rgb($hex)); }
function is_hex(?string $h): bool { return (bool)preg_match('/^#[0-9a-fA-F]{6}$/', (string)$h); }
/** Readable text colour on top of a background. */
function ink_for(string $hex): string { [$r, $g, $b] = hex_rgb($hex); return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 160 ? '#111111' : '#FFFFFF'; }
function lighten(string $hex, float $amt): string { [$r, $g, $b] = hex_rgb($hex); $f = fn($c) => (int)round($c + (255 - $c) * $amt); return sprintf('#%02X%02X%02X', $f($r), $f($g), $f($b)); }

/** <style> that makes the whole app wear the account's colours. */
function brand_css(?array $acc): string {
    $p = $acc['color_primary'] ?? '#0D98FF'; $n = $acc['color_nav'] ?? '#000000'; $s = $acc['color_soft'] ?? '#F4F7FB';
    $pd = lighten($p, .18);
    return '<style>:root{--ny-accent:' . rgb_str($p) . ';--ny-accentink:' . rgb_str(ink_for($p)) . ';--ny-nav:' . rgb_str($n) . ';--ny-navink:' . rgb_str(ink_for($n)) . ';--ny-canvas:' . rgb_str($s) . ';--brand-hex:' . $p . '}'
        . '.dark{--ny-accent:' . rgb_str($pd) . ';--ny-accentink:' . rgb_str(ink_for($pd)) . '}</style>';
}
function account_logo(?array $acc, string $cls = 'h-9 w-9'): string {
    if (!empty($acc['logo_path'])) return '<img src="' . e(file_url($acc['logo_path'])) . '" class="' . $cls . ' object-contain rounded-md bg-white" alt="">';
    return '<span class="' . $cls . ' grid place-items-center rounded-md bg-accent text-accentink font-display font-extrabold text-sm">' . e(initials($acc['name'] ?? 'CG')) . '</span>';
}

/* ---------------- onboarding & counts ---------------- */
function onboarding_steps(?array $acc = null): array {
    $acc = $acc ?? account(); $id = (int)$acc['id'];
    $units = (int)val("SELECT COUNT(*) FROM ppt_units WHERE account_id = ?", [$id]);
    return [
        ['profile', 'Make it yours', 'Name, logo, slogan and colours', !empty($acc['slogan']) || !empty($acc['logo_path']) || $acc['palette'] !== 'battle', page('settings', ['tab' => 'brand'])],
        ['property', 'Add your building', 'Name, location and floors', (bool)val("SELECT 1 FROM ppt_properties WHERE account_id = ?", [$id]), page('property')],
        ['units', 'Add the houses', 'Generate every house with its rent', $units > 0, page('units')],
        ['tenants', 'Move tenants in', 'Who lives where and what they pay', (bool)val("SELECT 1 FROM ppt_tenancies WHERE account_id = ? AND status = 'active'", [$id]), page('move-in')],
        ['bills', 'Send this month\'s bills', 'One tap bills everyone', (bool)val("SELECT 1 FROM bil_invoices WHERE account_id = ? AND kind = 'rent'", [$id]), page('bills')],
    ];
}
