<?php
/**
 * LoginController.php - Authentication logic with 2FA + Remember Me
 *
 * Flow:
 * 1. Validate CSRF + sanitize input
 * 2. Verify password (bcrypt)
 * 3. If 2FA enabled: store admin_id in pending_2fa session, redirect to totp_verify.php
 * 4. If 2FA disabled: complete login immediately
 * 5. If "Remember Me" checked: create persistent cookie token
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
$username    = trim($_POST['username'] ?? '');
$password    = $_POST['password'] ?? '';
$remember_me = !empty($_POST['remember_me']);

// Validate format
if (empty($username) || empty($password)) {
    header('Location: login.php?error=invalid');
    exit;
}
if (!preg_match('/^[a-zA-Z0-9_]+$/', $username) || strlen($username) > 50) {
    header('Location: login.php?error=invalid');
    exit;
}

// Query admin account (include 2FA and session expiry fields)
$stmt = $conn->prepare(
    'SELECT id, username, password_hash, display_name, access_level, pfp_base64,
            totp_enabled, totp_secret, session_expiry_hours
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

// Check if 2FA is enabled
if ($admin['totp_enabled'] && $admin['totp_secret']) {
    // Password correct, but 2FA required
    // Store admin ID in session for the 2FA verification step
    init_session();
    $_SESSION['pending_2fa_admin_id'] = $admin['id'];

    // Carry remember_me preference to the 2FA step
    if ($remember_me) {
        $_SESSION['pending_remember_me'] = true;
    }

    $conn->close();
    header('Location: totp_verify.php');
    exit;
}

// No 2FA - complete login directly
session_regenerate_id(true);

$_SESSION['admin_id']     = $admin['id'];
$_SESSION['username']     = $admin['username'];
$_SESSION['display_name'] = $admin['display_name'] ?: $admin['username'];
$_SESSION['access_level'] = $admin['access_level'];
$_SESSION['pfp_base64']   = $admin['pfp_base64'] ?? '';

// Handle "Remember Me" - create persistent browser token
if ($remember_me) {
    $expiry_hours = $admin['session_expiry_hours'] ?: 24;
    create_remember_token($conn, $admin['id'], $expiry_hours);
}

$conn->close();

header('Location: dashboard.php');
exit;
