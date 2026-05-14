<?php
/**
 * templates/totp_setup_view.php - 2FA setup UI
 *
 * Shows current 2FA status, QR code for setup, and
 * enable/disable forms.
 *
 * Variables from totp_setup.php:
 *   $totp_enabled, $pending_secret, $qr_url, $totp_uri, $msg, $msg_type
 *
 * @package DBDashboard
 */
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-shield-lock-fill"></i></div>
    <h1>Two-Factor Authentication</h1>
    <p class="subtitle">Secure your account with TOTP-based 2FA</p>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<!-- Current status -->
<div class="glass-card-sm mb-2" style="max-width:520px;">
    <div class="flex-between mb-1">
        <span style="font-weight:600;">2FA Status</span>
        <?php if ($totp_enabled): ?>
            <span class="status-badge status-online"><div class="status-dot"></div>Enabled</span>
        <?php else: ?>
            <span class="status-badge status-offline"><div class="status-dot"></div>Disabled</span>
        <?php endif; ?>
    </div>

    <?php if (!$totp_enabled && !$pending_secret): ?>
        <!-- Step 1: Generate secret -->
        <p class="text-sm text-muted mb-1">
            Enable 2FA to add an extra layer of security. You will need an authenticator app
            (Google Authenticator, Authy, or similar).
        </p>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="generate">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-qr-code"></i> Set Up 2FA
            </button>
        </form>

    <?php elseif (!$totp_enabled && $pending_secret): ?>
        <!-- Step 2: Scan QR and verify -->
        <div class="text-center mt-2 mb-2">
            <p class="text-sm mb-1">Scan this QR code with your authenticator app:</p>
            <img src="<?= e($qr_url) ?>" alt="TOTP QR Code"
                 style="border-radius:var(--radius-md);border:2px solid var(--glass);background:#fff;padding:8px;">
        </div>

        <!-- Manual entry / copy-paste (always visible per user request) -->
        <div class="mb-2" style="border-top:1px solid var(--glass);padding-top:1rem;margin-top:0.5rem;">
            <p class="text-sm text-muted mb-1" style="text-align:center;">
                Or copy this secret key and paste it into your authenticator app:
            </p>
            <div style="position:relative;">
                <div class="invite-code-display" id="totp-secret-display"
                     style="font-size:0.9rem;letter-spacing:0.2em;word-break:break-all;padding-right:3rem;">
                    <?= e($pending_secret) ?>
                </div>
                <button type="button" onclick="copySecret()" id="copy-btn"
                        class="btn btn-ghost btn-sm"
                        style="position:absolute;right:8px;top:50%;transform:translateY(-50%);"
                        title="Copy to clipboard">
                    <i class="bi bi-clipboard" id="copy-icon"></i>
                </button>
            </div>
            <p class="text-sm text-muted text-center mt-1" id="copy-status"></p>
        </div>

        <script>
        function copySecret() {
            var secret = '<?= e($pending_secret) ?>';
            if (navigator.clipboard) {
                navigator.clipboard.writeText(secret).then(function () {
                    document.getElementById('copy-icon').className = 'bi bi-clipboard-check';
                    document.getElementById('copy-status').textContent = 'Copied!';
                    setTimeout(function () {
                        document.getElementById('copy-icon').className = 'bi bi-clipboard';
                        document.getElementById('copy-status').textContent = '';
                    }, 2000);
                });
            } else {
                // Fallback: select text for manual copy
                var el = document.getElementById('totp-secret-display');
                var range = document.createRange();
                range.selectNodeContents(el);
                var sel = window.getSelection();
                sel.removeAllRanges();
                sel.addRange(range);
                document.getElementById('copy-status').textContent = 'Press Ctrl+C to copy';
            }
        }
        </script>

        <!-- Verify code to enable -->
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="verify_enable">
            <div class="form-group">
                <label class="form-label">Enter the 6-digit code from your app</label>
                <input type="text" class="form-control" name="totp_code"
                       placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                       required autofocus autocomplete="one-time-code"
                       style="text-align:center;font-family:monospace;font-size:1.5rem;letter-spacing:0.3em;">
            </div>
            <div class="gap-row">
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check-circle"></i> Verify & Enable
                </button>
                <!-- Regenerate -->
                <form method="POST" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="generate">
                    <button type="submit" class="btn btn-ghost btn-sm">
                        <i class="bi bi-arrow-clockwise"></i> New Code
                    </button>
                </form>
            </div>
        </form>

    <?php elseif ($totp_enabled): ?>
        <!-- 2FA is enabled - show disable option -->
        <p class="text-sm text-muted mb-1">
            Your account is protected with 2FA. Enter your current authenticator code to disable it.
        </p>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="disable">
            <div class="form-group">
                <label class="form-label">Current 2FA Code</label>
                <input type="text" class="form-control" name="totp_code"
                       placeholder="000000" maxlength="6" pattern="[0-9]{6}"
                       required autocomplete="one-time-code"
                       style="text-align:center;font-family:monospace;font-size:1.2rem;letter-spacing:0.2em;max-width:200px;">
            </div>
            <button type="submit" class="btn btn-danger btn-sm">
                <i class="bi bi-shield-x"></i> Disable 2FA
            </button>
        </form>
    <?php endif; ?>
</div>
