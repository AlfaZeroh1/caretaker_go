<?php /** Public pages (landing, sign-up, sign-in). Vars: $title, $content, $wide */ ?><!doctype html><html lang="en" class="h-full"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?= e($title) ?> — Nyatta Ploti</title>
<meta name="description" content="Nyatta Ploti: free rent management for family-owned rental blocks in Kenya. Tenants, bills, M-Pesa and a tenant portal — Premium from KSh <?= e(az_price()) ?> per let house.">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>"><meta name="base-url" content="<?= e(root_path()) ?>"><meta name="theme-color" content="#111111"><link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"><script src="https://cdn.tailwindcss.com/3.4.16"></script>
<script>tailwind.config={theme:{extend:{fontFamily:{sans:['Figtree','sans-serif'],display:['"Bricolage Grotesque"','sans-serif']},colors:['canvas','surface','surface2','ink','inksoft','muted','line','accent','accentink','nav','navink'].reduce(function(o,k){o[k]='rgb(var(--ny-'+k+') / <alpha-value>)';return o},{})}}};</script>
<link rel="stylesheet" href="<?= asset('css/ploti.css') ?>"><?= brand_css($acc ?? null) ?></head>
<body class="min-h-full bg-canvas text-ink font-sans antialiased"><?= $content ?></body></html>
