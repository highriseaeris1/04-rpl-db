<?php
/**
 * security.php - Consolidated security settings page
 *
 * Contains: 2FA setup, change password, session expiry settings.
 * All in one page with sections.
 *
 * @package DBDashboard
 */

$page_title   = 'Security - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../includes/totp.php';
require_once __DIR__ . '/../config/database.php';

require_admin();

$admin_id = $_SESSION['admin_id'];
$msg = '';
$msg_type = '';

// Fetch current admin data
$stmt = $conn->prepare('SELECT totp_secret, totp_enabled, session_expiry_hours, username FROM admins WHERE id = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$admin = $stmt->get_result()->fetch_assoc();
$stmt->close();

$totp_enabled = (bool) $admin['totp_enabled'];
$current_hours = $admin['session_expiry_hours'] ?? 24;
$pending_secret = $_SESSION['pending_totp_secret'] ?? null;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    // --- 2FA actions ---
    if ($action === 'totp_generate') {
        $new_secret = totp_generate_secret();
        $_SESSION['pending_totp_secret'] = $new_secret;
        $pending_secret = $new_secret;
        $msg = 'Scan the QR code with your authenticator app, then enter the code.';
        $msg_type = 'info';

    } elseif ($action === 'totp_enable') {
        $code = trim($_POST['totp_code'] ?? '');
        $secret = $_SESSION['pending_totp_secret'] ?? '';
        if (!$secret) {
            $msg = 'No pending secret. Generate a new one.';
            $msg_type = 'danger';
        } elseif (strlen($code) !== 6 || !ctype_digit($code)) {
            $msg = 'Enter a valid 6-digit code.';
            $msg_type = 'danger';
        } elseif (!totp_verify($secret, $code)) {
            $msg = 'Invalid code. Check your authenticator app.';
            $msg_type = 'danger';
        } else {
            $stmt = $conn->prepare('UPDATE admins SET totp_secret = ?, totp_enabled = 1 WHERE id = ?');
            $stmt->bind_param('si', $secret, $admin_id);
            $stmt->execute();
            $stmt->close();
            unset($_SESSION['pending_totp_secret']);
            $pending_secret = null;
            $totp_enabled = true;
            $msg = '2FA enabled successfully!';
            $msg_type = 'success';
        }

    } elseif ($action === 'totp_disable') {
        $code = trim($_POST['totp_code'] ?? '');
        if (!$totp_enabled) {
            $msg = '2FA is not enabled.';
            $msg_type = 'danger';
        } elseif (strlen($code) !== 6 || !ctype_digit($code) || !totp_verify($admin['totp_secret'], $code)) {
            $msg = 'Invalid code.';
            $msg_type = 'danger';
        } else {
            $stmt = $conn->prepare('UPDATE admins SET totp_secret = NULL, totp_enabled = 0 WHERE id = ?');
            $stmt->bind_param('i', $admin_id);
            $stmt->execute();
            $stmt->close();
            $totp_enabled = false;
            $msg = '2FA disabled.';
            $msg_type = 'success';
        }

    // --- Password change ---
    } elseif ($action === 'change_password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $stmt = $conn->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->bind_param('i', $admin_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!password_verify($current, $row['password_hash'])) {
            $msg = 'Current password is incorrect.';
            $msg_type = 'danger';
        } elseif (strlen($new) < 6) {
            $msg = 'New password must be at least 6 characters.';
            $msg_type = 'danger';
        } elseif ($new !== $confirm) {
            $msg = 'Passwords do not match.';
            $msg_type = 'danger';
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $admin_id);
            $stmt->execute();
            $stmt->close();
            $msg = 'Password changed successfully.';
            $msg_type = 'success';
        }

    // --- Session expiry ---
    } elseif ($action === 'update_expiry') {
        $hours = max(1, min(720, (int) ($_POST['session_expiry_hours'] ?? 24)));
        $stmt = $conn->prepare('UPDATE admins SET session_expiry_hours = ? WHERE id = ?');
        $stmt->bind_param('ii', $hours, $admin_id);
        $stmt->execute();
        $stmt->close();
        $current_hours = $hours;
        $msg = 'Session expiry updated to ' . $hours . ' hour(s).';
        $msg_type = 'success';

    // --- Delete account ---
    } elseif ($action === 'delete_account') {
        $confirm_pw = $_POST['confirm_password'] ?? '';
        $stmt = $conn->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->bind_param('i', $admin_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!password_verify($confirm_pw, $row['password_hash'])) {
            $msg = 'Incorrect password. Account not deleted.';
            $msg_type = 'danger';
        } else {
            $stmt = $conn->prepare('DELETE FROM remember_tokens WHERE admin_id = ?');
            $stmt->bind_param('i', $admin_id);
            $stmt->execute();
            $stmt->close();
            $stmt = $conn->prepare('DELETE FROM admins WHERE id = ?');
            $stmt->bind_param('i', $admin_id);
            $stmt->execute();
            $stmt->close();
            session_destroy();
            setcookie('remember_token', '', time() - 3600, '/');
            header('Location: login.php?deleted=1');
            exit;
        }
    }
}

// QR code data
$qr_url = null;
if ($pending_secret) {
    $uri = totp_get_uri($pending_secret, $admin['username']);
    $qr_url = totp_get_qr_url($uri);
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-shield-lock-fill"></i></div>
    <h1>Security</h1>
    <p class="subtitle">Manage your account security settings</p>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?> text-center" style="max-width:600px; margin:0 auto 2rem auto;"><?= e($msg) ?></div>
<?php endif; ?>

<div class="security-grid">

    <!-- 2FA Section -->
    <div class="glass-card-sm">
        <div class="section-header">
            <i class="bi bi-shield-check"></i>
            <h2>Two-Factor Authentication</h2>
            <?php if ($totp_enabled): ?>
                <span class="status-badge status-online" style="font-size:0.65rem;margin-left:auto;"><div class="status-dot"></div>Enabled</span>
            <?php else: ?>
                <span class="status-badge status-offline" style="font-size:0.65rem;margin-left:auto;"><div class="status-dot"></div>Disabled</span>
            <?php endif; ?>
        </div>

        <?php if (!$totp_enabled && !$pending_secret): ?>
            <p class="text-sm text-muted mb-1">Add an extra layer of security with a TOTP authenticator app.</p>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="totp_generate">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-qr-code"></i> Set Up 2FA</button>
            </form>

        <?php elseif (!$totp_enabled && $pending_secret): ?>
            <div class="text-center mb-1">
                <img src="<?= e($qr_url) ?>" alt="TOTP QR Code" class="qr-img">
            </div>
            <div class="secret-copy-box">
                <code id="totp-secret"><?= e($pending_secret) ?></code>
                <button type="button" onclick="copyToClip('totp-secret')" class="btn btn-ghost btn-sm" title="Copy"><i class="bi bi-clipboard" id="copy-icon"></i></button>
            </div>
            <p class="text-sm text-muted text-center mb-1">Copy and paste this key if you cannot scan the QR code</p>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="totp_enable">
                <div class="form-group" style="text-align:center;">
                    <label class="form-label">6-digit code from your app</label>
                    <input type="text" class="form-control totp-input" name="totp_code" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autofocus autocomplete="one-time-code">
                </div>
                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check-circle"></i> Verify & Enable</button>
            </form>

        <?php else: ?>
            <p class="text-sm text-muted mb-1">Your account is protected. Enter a code to disable.</p>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="totp_disable">
                <div class="form-group" style="text-align:center;">
                    <label class="form-label">Current 2FA Code</label>
                    <input type="text" class="form-control totp-input" name="totp_code" placeholder="000000" maxlength="6" pattern="[0-9]{6}" required autocomplete="one-time-code" style="max-width:180px;">
                </div>
                <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-shield-x"></i> Disable 2FA</button>
            </form>
        <?php endif; ?>
    </div>

    <!-- Password Section -->
    <div class="glass-card-sm">
        <div class="section-header">
            <i class="bi bi-key-fill"></i>
            <h2>Change Password</h2>
        </div>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
                <label class="form-label">Current Password</label>
                <input type="password" class="form-control" name="current_password" required>
            </div>
            <div class="form-group">
                <label class="form-label">New Password</label>
                <input type="password" class="form-control" name="new_password" required minlength="6">
            </div>
            <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <input type="password" class="form-control" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check"></i> Update Password</button>
        </form>
    </div>

    <!-- Session Expiry Section -->
    <div class="glass-card-sm">
        <div class="section-header">
            <i class="bi bi-clock-history"></i>
            <h2>Session Expiry</h2>
        </div>
        <p class="text-sm text-muted mb-1">How long your "Remember Me" login stays active (1-720 hours).</p>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update_expiry">
            <div class="gap-row" style="flex-wrap:wrap;">
                <input type="number" class="form-control" name="session_expiry_hours" value="<?= $current_hours ?>" min="1" max="720" required style="max-width:120px;">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-check"></i> Save</button>
            </div>
        </form>
        <div class="gap-row mt-1" style="flex-wrap:wrap;">
            <span class="text-sm text-muted">Presets:</span>
            <?php foreach ([1=>'1h',12=>'12h',24=>'24h',168=>'7d',720=>'30d'] as $v=>$l): ?>
                <button class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=session_expiry_hours]').value=<?= $v ?>"><?= $l ?></button>
            <?php endforeach; ?>
        </div>
    </div>

</div>

<!-- Delete Account (Danger Zone) -->
<div class="glass-card-sm security-danger-zone" style="max-width:600px;margin:2rem auto 0;border:1px solid var(--red);">
    <div class="section-header">
        <i class="bi bi-exclamation-triangle-fill" style="color:var(--red);"></i>
        <h2 style="color:var(--red);">Delete Account</h2>
    </div>
    <p class="text-sm text-muted mb-1">This action is permanent and cannot be undone. All your data will be erased.</p>
    <details>
        <summary style="font-size:0.82rem;cursor:pointer;color:var(--red);font-weight:600;">I understand, delete my account</summary>
        <form method="POST" class="mt-1" onsubmit="return confirm('Are you absolutely sure? This cannot be undone.');">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_account">
            <div class="form-group">
                <label class="form-label">Confirm your password</label>
                <input type="password" class="form-control" name="confirm_password" required placeholder="Enter your password" style="max-width:250px;">
            </div>
            <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Delete My Account</button>
        </form>
    </details>
</div>

<script>
function copyToClip(id) {
    var el = document.getElementById(id);
    var text = el.textContent.trim();
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(function() {
            document.getElementById('copy-icon').className = 'bi bi-clipboard-check';
            setTimeout(function() { document.getElementById('copy-icon').className = 'bi bi-clipboard'; }, 2000);
        });
    } else {
        var range = document.createRange();
        range.selectNodeContents(el);
        window.getSelection().removeAllRanges();
        window.getSelection().addRange(range);
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
