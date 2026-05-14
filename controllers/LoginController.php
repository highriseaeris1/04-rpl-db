<?php
/**
 * LoginController.php - Authentication logic
 *
 * Handles POST login: CSRF validation, input sanitization,
 * bcrypt password verification, session setup with regeneration.
 *
 * @package DBDashboard
 */

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: login.php');
    exit;
}

// Validate CSRF
$csrf = $_POST['csrf_token'] ?? '';
if (!verify_csrf($csrf)) {
    header('Location: login.php?error=invalid');
    exit;
}

// Sanitize input
$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Validate format
if (empty($username) || empty($password)) {
    header('Location: login.php?error=invalid');
    exit;
}
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username) || strlen($username) > 50) {
    header('Location: login.php?error=invalid');
    exit;
}

// Query admin account
$stmt = $conn->prepare(
    'SELECT id, username, password_hash, display_name, access_level, pfp_base64
     FROM admins WHERE username = ?'
);
$stmt->bind_param('s', $username);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Verify password (bcrypt)
if (!$admin || !password_verify($password, $admin['password_hash'])) {
    header('Location: login.php?error=invalid');
    exit;
}

// Success - regenerate session ID to prevent fixation
session_regenerate_id(true);

// Store admin data in session
$_SESSION['admin_id']     = $admin['id'];
$_SESSION['username']     = $admin['username'];
$_SESSION['display_name'] = $admin['display_name'] ?: $admin['username'];
$_SESSION['access_level'] = $admin['access_level'];
$_SESSION['pfp_base64']   = $admin['pfp_base64'] ?? '';

$conn->close();

header('Location: dashboard.php');
exit;
