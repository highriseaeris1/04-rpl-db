<?php
/**
 * templates/generate_user_form.php - Invite code redemption UI
 *
 * Three steps: input code -> create user -> show result
 *
 * @package DBDashboard
 */

$db_labels = ['prod1' => 'Sprint 1', 'prod2' => 'Sprint 2', 'prod3' => 'Sprint 3'];
?>

<div class="glass-card" style="max-width:500px;width:90%;">
    <div class="hero" style="margin-bottom:1.5rem;">
        <div class="hero-icon"><i class="bi bi-person-plus-fill"></i></div>
        <h1 style="font-size:1.4rem;">Generate User</h1>
        <p class="subtitle">Enter your invite code</p>
    </div>

    <!-- Theme toggle -->
    <div style="text-align:center;margin-bottom:1rem;">
        <button class="btn-theme" onclick="cycleTheme()" title="Cycle theme">
            <i id="theme-icon" class="bi bi-moon-fill"></i>
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-<?= $msg_type ?>"><?= e($message) ?></div>
    <?php endif; ?>

    <?php if ($step === 'input'): ?>
        <!-- Step 1: Enter invite code -->
        <form method="POST">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label">Invite Code</label>
                <input type="text" class="form-control" name="code" placeholder="Enter code" required autofocus
                       style="text-align:center;font-family:monospace;font-size:1.2rem;letter-spacing:0.1em;">
            </div>
            <button type="submit" class="btn btn-primary btn-block">
                <i class="bi bi-arrow-right"></i> Continue
            </button>
        </form>

    <?php elseif ($step === 'create' && $code_data): ?>
        <!-- Step 2: Create user -->
        <div class="alert alert-info">
            <strong>Target:</strong> <?= e($db_labels[$code_data['target_db']] ?? $code_data['target_db']) ?>
            &middot;
            <strong>Role:</strong> <?= e($code_data['target_role']) ?>
        </div>
        <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="code" value="<?= e($code_data['code']) ?>">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" name="fullname" required placeholder="John Doe">
            </div>
            <div class="form-group">
                <label class="form-label">NIP (Employee ID)</label>
                <input type="text" class="form-control" name="nip" required placeholder="200501001" maxlength="20">
            </div>
            <div class="form-group">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" required placeholder="johndoe" maxlength="50"
                       pattern="[a-zA-Z0-9_]+">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="text" class="form-control" name="password" required placeholder="Choose a password">
            </div>
            <button type="submit" class="btn btn-success btn-block">
                <i class="bi bi-person-check"></i> Create Account
            </button>
        </form>

    <?php elseif ($step === 'result' && $code_data && $code_data['used']): ?>
        <!-- Step 3: Show result -->
        <div class="invite-code-display"><?= e($code_data['code']) ?></div>
        <div style="background:var(--surface-1);border-radius:var(--radius-md);padding:1rem;border:1px solid var(--glass);">
            <div class="invite-detail"><span class="label">Database</span><span class="value"><?= e($db_labels[$code_data['target_db']] ?? $code_data['target_db']) ?></span></div>
            <div class="invite-detail"><span class="label">Role</span><span class="value"><?= e($code_data['target_role']) ?></span></div>
            <div class="invite-detail"><span class="label">Name</span><span class="value"><?= e($code_data['used_by_name'] ?? '-') ?></span></div>
            <div class="invite-detail"><span class="label">NIP</span><span class="value"><?= e($code_data['used_by_nip'] ?? '-') ?></span></div>
            <div class="invite-detail"><span class="label">Username</span><span class="value"><?= e($code_data['used_by_username'] ?? '-') ?></span></div>
            <div class="invite-detail"><span class="label">Password</span><span class="value"><?= e($code_data['used_by_password'] ?? '-') ?></span></div>
            <div class="invite-detail"><span class="label">Created</span><span class="value"><?= e($code_data['used_at'] ?? '-') ?></span></div>
        </div>
    <?php endif; ?>

    <div class="text-center mt-2">
        <a href="landing.php" style="font-size:0.82rem;"><i class="bi bi-arrow-left"></i> Back to home</a>
    </div>
</div>
