<?php
/**
 * totp_setup.php - 2FA TOTP setup page
 *
 * Allows admins to:
 * - Enable 2FA by generating a new TOTP secret + QR code
 * - Verify the code before enabling (prevents lockout)
 * - Disable 2FA (requires current TOTP code)
 *
 * @package DBDashboard
 */

$page_title   = '2FA Setup - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../includes/totp.php';
require_once __DIR__ . '/../config/database.php';

require_admin();

$msg = '';
$msg_type = '';
$admin_id = $_SESSION['admin_id'];

// Fetch current 2FA state
$stmt = $conn->prepare('SELECT totp_secret, totp_enabled, username FROM admins WHERE id = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totp_enabled = (bool) $admin['totp_enabled'];
$pending_secret = $_SESSION['pending_totp_secret'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'generate') {
        // Generate a new TOTP secret and store temporarily in session
        $new_secret = totp_generate_secret();
        $_SESSION['pending_totp_secret'] = $new_secret;
        $pending_secret = $new_secret;
        $msg = 'Scan the QR code below with your authenticator app, then enter the code to verify.';
        $msg_type = 'info';

    } elseif ($action === 'verify_enable') {
        // Verify the code against pending secret and enable 2FA
        $code = trim($_POST['totp_code'] ?? '');
        $secret = $_SESSION['pending_totp_secret'] ?? '';

        if (!$secret) {
            $msg = 'No pending secret. Please generate a new one.';
            $msg_type = 'danger';
        } elseif (strlen($code) !== 6 || !ctype_digit($code)) {
            $msg = 'Please enter a valid 6-digit code.';
            $msg_type = 'danger';
        } elseif (!totp_verify($secret, $code)) {
            $msg = 'Invalid code. Make sure your authenticator shows the current code.';
            $msg_type = 'danger';
        } else {
            // Code valid - save secret and enable 2FA
            $stmt = $conn->prepare('UPDATE admins SET totp_secret = ?, totp_enabled = 1 WHERE id = ?');
            $stmt->bind_param('si', $secret, $admin_id);
            $stmt->execute();
            $stmt->close();

            unset($_SESSION['pending_totp_secret']);
            $pending_secret = null;
            $totp_enabled = true;

            $msg = '2FA has been enabled successfully!';
            $msg_type = 'success';
        }

    } elseif ($action === 'disable') {
        // Disable 2FA - requires current valid code
        $code = trim($_POST['totp_code'] ?? '');
        $secret = $admin['totp_secret'] ?? '';

        if (!$secret || !$totp_enabled) {
            $msg = '2FA is not enabled.';
            $msg_type = 'danger';
        } elseif (strlen($code) !== 6 || !ctype_digit($code)) {
            $msg = 'Please enter a valid 6-digit code.';
            $msg_type = 'danger';
        } elseif (!totp_verify($secret, $code)) {
            $msg = 'Invalid code. Cannot disable 2FA without a valid code.';
            $msg_type = 'danger';
        } else {
            $stmt = $conn->prepare('UPDATE admins SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?');
            $stmt->bind_param('i', $admin_id);
            $stmt->execute();
            $stmt->close();

            $totp_enabled = false;
            $pending_secret = null;

            $msg = '2FA has been disabled.';
            $msg_type = 'success';
        }
    }
}

// Build QR code data if we have a pending secret
$qr_url = null;
$totp_uri = null;
if ($pending_secret) {
    $totp_uri = totp_get_uri($pending_secret, $admin['username']);
    $qr_url = totp_get_qr_url($totp_uri);
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../templates/totp_setup_view.php';
require_once __DIR__ . '/../includes/footer.php';
