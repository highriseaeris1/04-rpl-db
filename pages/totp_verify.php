<?php
/**
 * totp_verify.php - 2FA verification after password login
 *
 * This page is shown when a user has 2FA enabled and has just
 * passed password authentication. The admin_id is stored in
 * $_SESSION['pending_2fa_admin_id'] until 2FA is verified.
 *
 * @package DBDashboard
 */

$page_title   = '2FA Verification - DB Dashboard';
$show_sidebar = false;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/totp.php';
require_once __DIR__ . '/../config/database.php';

init_session();

// Must have pending 2FA
if (!isset($_SESSION['pending_2fa_admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_id = $_SESSION['pending_2fa_admin_id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $code = trim($_POST['totp_code'] ?? '');

    // Fetch admin's TOTP secret
    $stmt = $conn->prepare(
        'SELECT id, username, totp_secret, display_name, access_level, pfp_base64, session_expiry_hours
         FROM admins WHERE id = ? AND totp_enabled = 1'
    );
    $stmt->bind_param('i', $admin_id);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$admin || !$admin['totp_secret']) {
        header('Location: login.php');
        exit;
    }

    if (strlen($code) !== 6 || !ctype_digit($code)) {
        $error = 'Please enter a valid 6-digit code.';
    } elseif (!totp_verify($admin['totp_secret'], $code)) {
        $error = 'Invalid code. Please try again.';
    } else {
        // 2FA verified - complete login
        unset($_SESSION['pending_2fa_admin_id']);
        session_regenerate_id(true);

        $_SESSION['admin_id']     = $admin['id'];
        $_SESSION['username']     = $admin['username'];
        $_SESSION['display_name'] = $admin['display_name'] ?: $admin['username'];
        $_SESSION['access_level'] = $admin['access_level'];
        $_SESSION['pfp_base64']   = $admin['pfp_base64'] ?? '';

        // Handle "Remember Me" from login step
        if (!empty($_SESSION['pending_remember_me'])) {
            $expiry_hours = $admin['session_expiry_hours'] ?: 24;
            create_remember_token($conn, $admin['id'], $expiry_hours);
            unset($_SESSION['pending_remember_me']);
        }

        $conn->close();
        header('Location: dashboard.php');
        exit;
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="glass-card" style="max-width:400px;width:90%;text-align:center;">
    <div class="hero" style="margin-bottom:1.5rem;">
        <div class="hero-icon"><i class="bi bi-shield-check"></i></div>
        <h1 style="font-size:1.4rem;">2FA Verification</h1>
        <p class="subtitle">Enter the code from your authenticator app</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-x-circle"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <div class="form-group">
            <input type="text" class="form-control" name="totp_code"
                   placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                   required autofocus autocomplete="one-time-code"
                   style="text-align:center;font-family:monospace;font-size:1.8rem;letter-spacing:0.4em;">
        </div>
        <button type="submit" class="btn btn-primary btn-block">
            <i class="bi bi-check-circle"></i> Verify
        </button>
    </form>

    <div class="text-center mt-2">
        <a href="login.php" style="font-size:0.82rem;"><i class="bi bi-arrow-left"></i> Back to login</a>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
