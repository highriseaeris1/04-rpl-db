<?php
/**
 * logout.php - Destroy session, clear remember token, and redirect
 * @package DBDashboard
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

init_session();

// Clear remember token from DB and cookie
if (isset($_SESSION['admin_id'])) {
    clear_remember_token($conn, $_SESSION['admin_id']);
}

// Clear all session data
$_SESSION = [];

// Destroy session cookie
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']
    );
}

session_destroy();
$conn->close();
header('Location: landing.php');
exit;
