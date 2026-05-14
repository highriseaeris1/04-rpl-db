<?php
/**
 * password.php - Change password page
 * @package DBDashboard
 */

$page_title   = 'Change Password - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../config/database.php';

require_admin();

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Fetch current hash
    $stmt = $conn->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $stmt->bind_param('i', $_SESSION['admin_id']);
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
        $stmt->bind_param('si', $hash, $_SESSION['admin_id']);
        $stmt->execute();
        $stmt->close();
        $msg = 'Password changed successfully.';
        $msg_type = 'success';
    }
}

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-key-fill"></i></div>
    <h1>Change Password</h1>
</div>

<?php if ($msg): ?><div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div><?php endif; ?>

<div class="glass-card-sm" style="max-width:400px;">
    <form method="POST">
        <?= csrf_field() ?>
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
        <button type="submit" class="btn btn-primary btn-block"><i class="bi bi-check"></i> Change Password</button>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
