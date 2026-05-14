<?php
/**
 * index.php - Landing page for DB Dashboard
 *
 * Public page with two navigation options (in Indonesian):
 * - [Dashboard Database] -> login.php (requires auth)
 * - [Generate User]      -> generate_user.php (public)
 *
 * No session/login required. Bot protection via .htaccess.
 *
 * @package DBDashboard
 */

$page_title   = 'rpl database tools';
$show_sidebar = false;

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/templates/landing.php';
require_once __DIR__ . '/includes/footer.php';
