<?php
/**
 * dashboard.php - Main dashboard page (after login)
 *
 * Shows a grid of sprint databases with online/offline status.
 * Databases are only clickable when their sprint website is online.
 *
 * @package DBDashboard
 */

$page_title   = 'Dashboard - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../controllers/StatusController.php';

require_admin();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../controllers/DashboardController.php';
require_once __DIR__ . '/../templates/dashboard_home.php';
require_once __DIR__ . '/../includes/footer.php';
