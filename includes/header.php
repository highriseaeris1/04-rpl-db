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

// Security headers (centralized here, not duplicated in .htaccess)
// Cache-Control: prevent Chrome from caching error pages after Anubis challenge
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
// Prevent MIME sniffing
header('X-Content-Type-Options: nosniff');
// Allow framing only from same origin
header('X-Frame-Options: SAMEORIGIN');
// Referrer: 'same-origin' is Anubis-compatible (no referrer sent cross-origin)
header('Referrer-Policy: same-origin');
// Anti-crawl
header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet, noimageindex');
// CSP: explicitly allow same-origin form submissions and inline styles/scripts
// This prevents Chrome from blocking form posts after Anubis challenge redirects
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; font-src 'self' https://fonts.gstatic.com https://cdn.jsdelivr.net; img-src 'self' data: https://api.qrserver.com; form-action 'self'; frame-ancestors 'self';");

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
    <?php require_once __DIR__ . '/sidebar.php'; ?>
    <div class="page-wrapper">
        <div class="main-area" id="main-area">
            <!-- Network info bar -->
            <div class="network-bar">
                <div class="info-item"><i class="bi bi-clock"></i> <span class="info-val" id="live-clock">--:--:--</span></div>
                <div class="info-item"><i class="bi bi-globe2"></i> <span class="info-val" id="user-ip"><?= e($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '-') ?></span></div>
                <div class="info-item"><i class="bi bi-geo-alt"></i> <span class="info-val" id="user-loc">detecting...</span></div>
                <div class="info-item" style="margin-left:auto;"><i class="bi bi-person-fill"></i> <span class="info-val"><?= e($_SESSION['username'] ?? '-') ?></span></div>
            </div>
            <div class="main-content">
<?php else: ?>
    <div class="page-centered">
<?php endif; ?>

