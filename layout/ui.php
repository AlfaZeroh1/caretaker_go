<?php
/** UI building blocks (server-rendered Tailwind) shared by the account app, tenant portal and Azania. */

function ui_stat(string $icon, string $label, string $value, string $tone = 'accent', ?string $sub = null, ?string $href = null): string {
    $tones = ['accent' => 'text-accent', 'green' => 'text-emerald-600', 'red' => 'text-rose-600', 'blue' => 'text-sky-600', 'violet' => 'text-violet-600', 'slate' => 'text-stone-500'];
    $tag = $href ? 'a href="' . e($href) . '"' : 'div';
    return '<' . $tag . ' class="ny-panel ny-stat block p-4 ' . ($href ? 'hover:border-ink/40 transition' : '') . '">'
        . '<div class="flex items-start gap-2"><p class="flex-1 min-w-0 text-[10.5px] leading-tight font-extrabold uppercase tracking-[.1em] text-muted line-clamp-2">' . e($label) . '</p><i class="fa-solid ' . e($icon) . ' text-sm ' . ($tones[$tone] ?? $tones['accent']) . '"></i></div>'
        . '<p class="mt-1.5 font-display text-[1.35rem] 2xl:text-2xl font-extrabold tracking-tight whitespace-nowrap leading-none">' . $value . '</p>'
        . ($sub ? '<p class="mt-1 text-xs text-muted truncate">' . $sub . '</p>' : '') . '</' . ($href ? 'a' : 'div') . '>';
}
function ui_options(array $rows, string $valKey, string $labelKey, $selected = null, ?string $placeholder = null): string {
    $h = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    $sel = is_array($selected) ? array_map('strval', $selected) : [(string)$selected];
    foreach ($rows as $r) { $v = is_array($r) ? $r[$valKey] : $r; $l = is_array($r) ? $r[$labelKey] : $r; $h .= '<option value="' . e($v) . '"' . (in_array((string)$v, $sel, true) ? ' selected' : '') . '>' . e($l) . '</option>'; }
    return $h;
}
function ui_kv_options(array $map, $selected = null, ?string $placeholder = null): string {
    $h = $placeholder !== null ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($map as $k => $v) $h .= '<option value="' . e($k) . '"' . ((string)$selected === (string)$k ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h;
}
function ui_empty(string $icon, string $title, string $text = '', string $cta = ''): string {
    return '<div class="py-12 text-center"><div class="relative mx-auto h-16 w-16"><span class="absolute -inset-3 rounded-full border border-dashed border-accent/30"></span><span class="absolute -right-2 top-1/2 -translate-y-1/2 h-3 w-3 rounded-full bg-accent2 shadow-[0_0_10px_rgb(255_118_6/.7)]"></span><span class="relative grid h-16 w-16 place-items-center rounded-full bg-black text-accent text-xl ring-2 ring-accent/40 shadow-[0_10px_28px_-12px_rgb(13_152_255/.9)]"><i class="fa-solid ' . e($icon) . '"></i></span></div><p class="mt-4 font-display text-lg font-extrabold">' . e($title) . '</p>'
        . ($text ? '<p class="text-sm text-muted max-w-md mx-auto mt-0.5">' . e($text) . '</p>' : '') . ($cta ? '<div class="mt-4">' . $cta . '</div>' : '') . '</div>';
}
function ui_tabs(array $tabs, string $active, string $param = 'tab', array $keep = []): string {
    $h = '<div class="flex gap-1 overflow-x-auto no-scrollbar border-b border-line mb-5">';
    foreach ($tabs as $k => $t) {
        [$label, $icon, $count] = array_pad((array)$t, 3, null);
        $h .= '<a href="' . e(here_url($keep + [$param => $k])) . '" class="ny-tab ' . ($k === $active ? 'is-active' : '') . '">' . ($icon ? '<i class="fa-solid ' . $icon . '"></i>' : '') . e($label)
            . ($count !== null ? '<span class="ny-tab-count">' . $count . '</span>' : '') . '</a>';
    }
    return $h . '</div>';
}
/** Pagination: returns [limit, offset, html] */
function ui_paginate(int $total, int $per = 25): array {
    $page = max(1, (int)($_GET['page'] ?? 1)); $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
    $h = '';
    if ($pages > 1) {
        $q = $_GET; $link = function ($p) use ($q) { $q['page'] = $p; return '?' . http_build_query($q); };
        $h = '<div class="flex items-center justify-between gap-2 px-4 py-3 border-t border-line text-sm"><span class="text-muted">' . num($total) . ' records · page ' . $page . ' of ' . $pages . '</span><div class="flex gap-1">';
        if ($page > 1) $h .= '<a class="ny-btn-ghost !py-1.5 !px-3" href="' . e($link($page - 1)) . '"><i class="fa-solid fa-chevron-left"></i></a>';
        foreach (array_unique([1, max(1, $page - 1), $page, min($pages, $page + 1), $pages]) as $p) $h .= '<a class="' . ($p === $page ? 'ny-btn-dark' : 'ny-btn-ghost') . ' !py-1.5 !px-3" href="' . e($link($p)) . '">' . $p . '</a>';
        if ($page < $pages) $h .= '<a class="ny-btn-ghost !py-1.5 !px-3" href="' . e($link($page + 1)) . '"><i class="fa-solid fa-chevron-right"></i></a>';
        $h .= '</div></div>';
    }
    return [$per, ($page - 1) * $per, $h];
}
/** Filter bar wrapper: echo ui_filter_open(); …fields…; echo ui_filter_close(); */
function ui_filter_open(): string { $r = e($_GET['r'] ?? ($_GET['p'] ?? '')); return '<form method="get" class="ny-panel p-3 mb-4 flex flex-wrap items-end gap-2" data-autosubmit><input type="hidden" name="r" value="' . $r . '">'; }
function ui_filter_close(): string { return '<button class="ny-btn-dark !py-2.5"><i class="fa-solid fa-filter"></i>Filter</button><a href="' . e(here_url([], true)) . '" class="ny-btn-ghost !py-2.5">Reset</a></form>'; }
function ui_field(string $label, string $control, string $cls = ''): string { return '<label class="block ' . $cls . '" data-field-wrap><span class="ny-label">' . $label . '</span>' . $control . '</label>'; }
function ui_input(string $name, $value = '', string $type = 'text', string $extra = ''): string { return '<input type="' . $type . '" name="' . $name . '" value="' . e($value) . '" class="ny-input" ' . $extra . '>'; }
function ui_select(string $name, string $options, string $extra = ''): string { return '<select name="' . $name . '" class="ny-select" ' . $extra . '>' . $options . '</select>'; }
function ui_money_cell($v, bool $red = false): string { return '<span class="font-semibold tabular-nums ' . ($red && (float)$v > 0 ? 'text-rose-600' : '') . '">' . money($v, false) . '</span>'; }
function ui_avatar(string $name, string $size = 'h-9 w-9'): string { return '<span class="ny-avatar ' . $size . '">' . e(initials($name)) . '</span>'; }
function ui_timeline(array $items): string {
    // items: [icon, tone, title, body, when, who]
    $h = '<ol class="relative border-l-2 border-line ml-3 space-y-5">';
    foreach ($items as $it) {
        [$icon, $tone, $title, $body, $when, $who] = array_pad($it, 6, null);
        $h .= '<li class="ml-6"><span class="absolute -left-[15px] grid h-7 w-7 place-items-center rounded-full ring-4 ring-surface ' . (PILL_TONES[$tone] ?? PILL_TONES['slate']) . '"><i class="fa-solid ' . e($icon) . ' text-[11px]"></i></span>'
            . '<p class="font-semibold text-sm">' . $title . '</p>' . ($body ? '<div class="text-sm text-muted">' . $body . '</div>' : '') . '<p class="text-[11px] text-muted mt-0.5">' . e($when) . ($who ? ' · ' . e($who) : '') . '</p></li>';
    }
    return $h . '</ol>';
}
/** Current page URL in whichever area we're in, with extra query params. */
function here_url(array $q = [], bool $bare = false): string {
    $keep = $bare ? [] : array_diff_key($_GET, ['page' => 1]);
    if (NY_APP === 'azania') return az_page($_GET['r'] ?? 'dashboard', $q + array_diff_key($keep, ['r' => 1]));
    if (NY_APP === 'tenant') return t_page($_GET['p'] ?? 'home', $q + array_diff_key($keep, ['p' => 1]));
    return page($_GET['r'] ?? 'home', $q + array_diff_key($keep, ['r' => 1]));
}
function tenant_options(?int $selected = null, bool $activeOnly = false): string {
    $rows = all("SELECT t.id, CONCAT(t.name, COALESCE(CONCAT(' · ', u.unit_no), '')) AS label FROM ppt_tenants t LEFT JOIN ppt_tenancies tc ON tc.tenant_id = t.id AND tc.status = 'active' LEFT JOIN ppt_units u ON u.id = tc.unit_id
        WHERE t.account_id = ?" . ($activeOnly ? " AND tc.id IS NOT NULL" : '') . " ORDER BY t.name", [acc_id()]);
    return ui_options($rows, 'id', 'label', $selected, 'Choose tenant…');
}
function vacant_unit_options(?int $selected = null): string {
    return ui_options(all("SELECT u.id, CONCAT(u.unit_no, ' · ', p.name, ' · ', FORMAT(u.rent, 0)) label FROM ppt_units u JOIN ppt_properties p ON p.id = u.property_id WHERE u.account_id = ? AND u.status = 'vacant' ORDER BY p.name, u.floor_no, u.unit_no", [acc_id()]), 'id', 'label', $selected, 'Choose a vacant house…');
}
/* ---------------- Premium helpers ---------------- */
function pl_badge(string $txt = 'Premium'): string { return '<span class="pl-badge"><i class="fa-solid fa-crown"></i>' . e($txt) . '</span>'; }
/** A button that works on Premium and opens the upgrade sheet on Free. $attrs are the real button attributes. */
function premium_button(string $feature, string $label, string $icon, string $attrs, string $cls = 'ny-btn-ghost'): string {
    if (feature($feature)) return '<button type="button" class="' . $cls . '" ' . $attrs . '><i class="fa-solid ' . $icon . '"></i>' . e($label) . '</button>';
    $f = FEATURES[$feature];
    return '<button type="button" class="' . $cls . ' opacity-90" data-premium="' . e($feature) . '" data-premium-title="' . e($f[0]) . '" data-premium-pitch="' . e($f[2]) . '"><i class="fa-solid ' . $icon . '"></i>' . e($label) . ' <i class="fa-solid fa-crown pl-crown text-xs"></i></button>';
}
/** Free accounts see the real thing, blurred, with an upgrade card on top. */
function premium_wall(string $feature, string $inner, string $cta = ''): string {
    if (feature($feature)) return $inner;
    $f = FEATURES[$feature];
    return '<div class="pl-wall"><div class="pl-wall-blur" aria-hidden="true">' . $inner . '</div><div class="pl-wall-card"><div class="ny-panel max-w-md w-full p-6 text-center shadow-lift">'
        . '<span class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-[#FFF1E6] text-[#B84F00] text-lg"><i class="fa-solid ' . e($f[1]) . '"></i></span>'
        . '<p class="mt-3">' . pl_badge() . '</p><h3 class="font-display text-xl font-extrabold mt-2">' . e($f[0]) . '</h3><p class="text-sm text-muted mt-1">' . e($f[2]) . '</p>'
        . '<button type="button" class="ny-btn-accent mt-4" data-modal-open="#m-upgrade"><i class="fa-solid fa-crown"></i>See Premium</button>' . $cta . '</div></div></div>';
}
function premium_note(string $feature, string $text): string {
    if (feature($feature)) return '';
    return '<div class="pl-banner bg-[#FFF1E6] text-[#9A4200] border border-[#FF7606] dark:bg-[#2E1704] dark:text-accent2 mb-4"><i class="fa-solid fa-crown"></i><span class="flex-1">' . $text . '</span><button type="button" class="font-bold underline underline-offset-2" data-modal-open="#m-upgrade">Go Premium</button></div>';
}
function ui_modal(string $id, string $title, string $body, string $action = '', string $submit = 'Save', string $size = 'max-w-2xl', string $icon = 'fa-pen'): string {
    $form = $action ? '<form data-ajax="' . e($action) . '" class="contents" enctype="multipart/form-data">' : '<div class="contents">';
    return '<div id="' . e($id) . '" class="ny-modal hidden" role="dialog" aria-modal="true"><div class="ny-modal-backdrop" data-modal-close></div>'
        . '<div class="ny-modal-card ' . $size . '">' . $form . '<div class="flex items-center gap-3 px-6 py-4 border-b border-line"><span class="grid h-9 w-9 place-items-center rounded-md bg-accent/10 text-accent"><i class="fa-solid ' . e($icon) . '"></i></span><h3 class="font-display text-lg font-bold" data-modal-title>' . e($title) . '</h3>'
        . '<button type="button" class="ml-auto ny-icon-btn" data-modal-close aria-label="Close"><i class="fa-solid fa-xmark"></i></button></div>'
        . '<div class="px-6 py-5 max-h-[70vh] overflow-y-auto space-y-4">' . $body . '</div>'
        . ($action ? '<div class="flex justify-end gap-2 px-6 py-4 border-t border-line bg-surface2/40"><button type="button" class="ny-btn-ghost" data-modal-close>Cancel</button><button class="ny-btn-accent"><i class="fa-solid fa-check"></i>' . e($submit) . '</button></div>' : '')
        . ($action ? '</form>' : '</div>') . '</div></div>';
}
function csv_download(string $filename, array $header, array $rows): never {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF"); fputcsv($out, $header);
    foreach ($rows as $r) fputcsv($out, array_values($r));
    fclose($out); exit;
}
/** Queue a <script> block to print after the core libraries. */
function page_script(string $html): void { $GLOBALS['page_scripts'] = ($GLOBALS['page_scripts'] ?? '') . $html; }
