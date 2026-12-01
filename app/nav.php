<?php
/** Account app navigation. [route => [label, icon, section, premium feature|null]] */
const APP_NAV = [
    'home'     => ['Home', 'fa-house', 'main', null],
    'units'    => ['Houses', 'fa-door-open', 'main', null],
    'tenants'  => ['Tenants', 'fa-users', 'main', null],
    'bills'    => ['Bills', 'fa-file-invoice', 'main', null],
    'payments' => ['Payments', 'fa-money-bill-wave', 'main', null],
    'arrears'  => ['Who owes', 'fa-scale-unbalanced', 'main', null],
    'meters'   => ['Water meters', 'fa-droplet', 'more', 'meters'],
    'repairs'  => ['Repairs', 'fa-screwdriver-wrench', 'more', 'repairs'],
    'notices'  => ['Notices', 'fa-bullhorn', 'more', 'notices'],
    'expenses' => ['Expenses', 'fa-receipt', 'more', 'expenses'],
    'reports'  => ['Reports', 'fa-chart-line', 'more', 'reports'],
    'property' => ['My building', 'fa-building', 'setup', null],
    'settings' => ['Settings', 'fa-sliders', 'setup', null],
    'plan'     => ['Plan & billing', 'fa-crown', 'setup', null],
    'help'     => ['Help & support', 'fa-life-ring', 'setup', null],
];
const APP_DETAIL = ['unit' => 'units', 'tenant' => 'tenants', 'bill' => 'bills', 'payment' => 'payments', 'move-in' => 'tenants', 'setup' => 'home', 'notifications' => 'home', 'ticket' => 'help', 'profile' => 'home'];
function nav_meta(string $r): ?array {
    if (isset(APP_NAV[$r])) return ['label' => APP_NAV[$r][0], 'active' => $r, 'feature' => APP_NAV[$r][3]];
    return isset(APP_DETAIL[$r]) ? ['label' => ucfirst(str_replace('-', ' ', $r)), 'active' => APP_DETAIL[$r], 'feature' => null] : null;
}
