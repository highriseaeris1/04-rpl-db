<?php
/**
 * templates/login_form.php - Login form template
 * @package DBDashboard
 */
?>

<div class="glass-card" style="max-width:400px;width:90%;">
    <div class="hero" style="margin-bottom:1.5rem;">
        <div class="hero-icon"><i class="bi bi-shield-lock-fill"></i></div>
        <h1 style="font-size:1.4rem;">admin login</h1>
        <p class="subtitle">DB Dashboard access</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle"></i>
            <?= $error === 'invalid' ? 'Invalid username or password.' : e($error) ?>
        </div>
    <?php endif; ?>

    <form action="proses_login.php" method="POST" autocomplete="off">
        <?= csrf_field() ?>

        <div class="form-group">
            <label class="form-label" for="username">Username</label>
            <div class="input-icon-wrap">
                <input type="text" class="form-control" id="username" name="username"
                       placeholder="Enter username" required maxlength="50" autofocus>
                <i class="bi bi-person input-icon"></i>
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="password">Password</label>
            <div class="input-icon-wrap">
                <input type="password" class="form-control" id="password" name="password"
                       placeholder="Enter password" required>
                <i class="bi bi-lock input-icon"></i>
            </div>
        </div>

        <!-- Remember Me checkbox -->
        <div class="form-group" style="display:flex;align-items:center;gap:0.5rem;">
            <input type="checkbox" id="remember_me" name="remember_me" value="1"
                   style="width:16px;height:16px;accent-color:var(--lavender);cursor:pointer;">
            <label for="remember_me" style="font-size:0.82rem;color:var(--subtext);cursor:pointer;">
                Remember me
            </label>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">
            <i class="bi bi-box-arrow-in-right"></i> Login
        </button>
    </form>

    <div class="text-center mt-2">
        <a href="landing.php" style="font-size:0.82rem;">
            <i class="bi bi-arrow-left"></i> Back to home
        </a>
    </div>
</div>
