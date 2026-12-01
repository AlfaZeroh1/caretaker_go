<?php /** <head> shared by every tenant-portal page. Needs $acc and $title. */ ?><!doctype html><html lang="en" class="h-full"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"><title><?= e($title) ?> — <?= e($acc['name'] ?? 'Tenant portal') ?></title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(root_path()) ?>"><meta name="api-url" content="<?= e(url('t/api.php')) ?>"><meta name="login-url" content="<?= e(url('t/login.php', ['a' => $acc['code'] ?? ''])) ?>">
<meta name="theme-color" content="<?= e($acc['color_nav'] ?? '#000000') ?>"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="<?= e($acc['name'] ?? 'My home') ?>">
<link rel="manifest" href="<?= e(url('t/manifest.php', ['a' => $acc['code'] ?? ''])) ?>">
<link rel="icon" href="<?= !empty($acc['logo_path']) ? e(file_url($acc['logo_path'])) : asset('img/favicon.png') ?>"><link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Exo+2:wght@500;600;700;800&family=Montserrat:wght@400;500;600;700;800&family=Orbitron:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={darkMode:'class',theme:{extend:{fontFamily:{sans:['Montserrat','system-ui','sans-serif'],display:['"Exo 2"','Montserrat','sans-serif'],brand:['Orbitron','"Exo 2"','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accent2','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{})}}};</script>
<link rel="stylesheet" href="<?= asset('css/caretaker.css') ?>"><?= brand_css($acc) ?></head>
