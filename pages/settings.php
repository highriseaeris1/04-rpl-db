<?php
/**
 * settings.php - Per-user session expiry settings
 *
 * Each admin can configure how long their login session lasts
 * (applies to the "Remember Me" cookie expiry).
 *
 * @package DBDashboard
 */

$page_title   = 'Settings - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../config/database.php';

require_admin();

$msg = '';
$msg_type = '';
$admin_id = $_SESSION['admin_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $hours = (int) ($_POST['session_expiry_hours'] ?? 24);

    // Clamp to sane range: 1 hour to 720 hours (30 days)
    if ($hours < 1) $hours = 1;
    if ($hours > 720) $hours = 720;

    $stmt = $conn->prepare('UPDATE admins SET session_expiry_hours = ? WHERE id = ?');
    $stmt->bind_param('ii', $hours, $admin_id);
    $stmt->execute();
    $stmt->close();

    $msg = 'Session expiry updated to ' . $hours . ' hour(s).';
    $msg_type = 'success';
}

// Fetch current setting
$stmt = $conn->prepare('SELECT session_expiry_hours, totp_enabled FROM admins WHERE id = ?');
$stmt->bind_param('i', $admin_id);
$stmt->execute();
$settings = $stmt->get_result()->fetch_assoc();
$stmt->close();

$current_hours = $settings['session_expiry_hours'] ?? 24;
$totp_on = (bool) $settings['totp_enabled'];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-gear-fill"></i></div>
    <h1>Settings</h1>
    <p class="subtitle">Configure your account preferences</p>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<!-- Session expiry -->
<div class="glass-card-sm mb-2" style="max-width:520px;">
    <h3 style="font-size:0.95rem;margin-bottom:0.75rem;">
        <i class="bi bi-clock-history"></i> Login Session Expiry
    </h3>
    <p class="text-sm text-muted mb-1">
        How long your "Remember Me" login stays active. After this duration,
        you will be prompted to log in again. Range: 1 to 720 hours (30 days).
    </p>
    <form method="POST">
        <?= csrf_field() ?>
        <div class="gap-row" style="flex-wrap:wrap;">
            <div class="form-group" style="margin:0;flex:1;min-width:120px;">
                <label class="form-label">Expiry (hours)</label>
                <input type="number" class="form-control" name="session_expiry_hours"
                       value="<?= $current_hours ?>" min="1" max="720" required>
            </div>
            <button type="submit" class="btn btn-primary btn-sm" style="align-self:flex-end;">
                <i class="bi bi-check"></i> Save
            </button>
        </div>
    </form>

    <!-- Quick presets -->
    <div class="gap-row mt-1" style="flex-wrap:wrap;">
        <span class="text-sm text-muted">Presets:</span>
        <button class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=session_expiry_hours]').value=1">1h</button>
        <button class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=session_expiry_hours]').value=12">12h</button>
        <button class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=session_expiry_hours]').value=24">24h</button>
        <button class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=session_expiry_hours]').value=168">7d</button>
        <button class="btn btn-ghost btn-sm" onclick="document.querySelector('[name=session_expiry_hours]').value=720">30d</button>
    </div>
</div>

<!-- Security overview -->
<div class="glass-card-sm" style="max-width:520px;">
    <h3 style="font-size:0.95rem;margin-bottom:0.75rem;">
        <i class="bi bi-shield-check"></i> Security Overview
    </h3>
    <div class="invite-detail">
        <span class="label">2FA</span>
        <span class="value">
            <?php if ($totp_on): ?>
                <span class="status-badge status-online" style="font-size:0.7rem;">
                    <div class="status-dot"></div>Enabled
                </span>
            <?php else: ?>
                <span class="status-badge status-offline" style="font-size:0.7rem;">
                    <div class="status-dot"></div>Disabled
                </span>
                <a href="totp_setup.php" class="text-sm" style="margin-left:0.5rem;">Enable</a>
            <?php endif; ?>
        </span>
    </div>
    <div class="invite-detail">
        <span class="label">Session</span>
        <span class="value"><?= $current_hours ?> hour(s)</span>
    </div>
    <div class="invite-detail">
        <span class="label">Access</span>
        <span class="value"><?= e($_SESSION['access_level']) ?></span>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
