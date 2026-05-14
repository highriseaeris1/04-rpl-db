<?php
/**
 * header.php - Shared HTML head, theme detection, and inline CSS
 *
 * Sends security headers, renders <head> with inline CSS via readfile()
 * for Anubis compatibility, and runs theme detection IIFE.
 *
 * Variables expected:
 * - $page_title (string) : Browser tab title
 * - $show_sidebar (bool) : Whether to include sidebar (default: false)
 *
 * @package DBDashboard
 */

init_session();

// Security headers
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');

$page_title   = $page_title   ?? 'DB Dashboard';
$show_sidebar = $show_sidebar ?? false;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($page_title) ?></title>

    <!-- Bootstrap Icons - icon font only, not the framework -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Google Fonts: Outfit - matches iamsochronically.online -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!--
        Theme detection - runs BEFORE paint to prevent FOUC.
        Three themes: dark (default), light (system), xea (manual only).
        Priority: localStorage > system preference > dark.
    -->
    <script>
    (function () {
        var h = document.documentElement;
        var s = localStorage.getItem('theme');
        if (s === 'light' || s === 'dark' || s === 'xea') {
            h.setAttribute('data-theme', s);
        } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches) {
            h.setAttribute('data-theme', 'light');
        } else {
            h.setAttribute('data-theme', 'dark');
        }
    })();
    </script>

    <!-- CSS inline via readfile() - critical for Anubis proxy compatibility -->
    <style>
<?php readfile(__DIR__ . '/../assets/css/style.css'); ?>
    </style>
</head>
<body>

<?php if ($show_sidebar): ?>
    <!-- Sidebar loaded for authenticated pages -->
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="page-wrapper">
        <div class="main-area" id="main-area">
            <div class="main-content">
<?php else: ?>
    <div class="page-centered">
<?php endif; ?>
