<?php
/**
 * login.php - Admin login page
 *
 * Authenticates against rpl_db_admin.admins table.
 * Redirects to dashboard.php on success.
 *
 * @package DBDashboard
 */

$page_title   = 'Login - DB Dashboard';
$show_sidebar = false;

require_once __DIR__ . '/../includes/auth.php';

// If already logged in, redirect to dashboard
init_session();
if (isset($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Handle login errors from proses_login.php
$error = $_GET['error'] ?? '';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../templates/login_form.php';
require_once __DIR__ . '/../includes/footer.php';
