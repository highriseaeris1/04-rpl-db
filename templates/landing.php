<?php
/**
 * templates/landing.php - Landing page template
 *
 * Glass card with project title and two action buttons.
 * Button labels in Indonesian as specified.
 *
 * @package DBDashboard
 */
?>

<div class="glass-card" style="max-width:500px;width:90%;text-align:center;">
    <!-- Hero -->
    <div class="hero">
        <div class="hero-icon"><i class="bi bi-database-fill-gear"></i></div>
        <h1>rpl database tools</h1>
        <p class="subtitle">internal management dashboard</p>
    </div>

    <!-- Theme toggle -->
    <div style="margin-bottom:1.5rem;">
        <button class="btn-theme" onclick="cycleTheme()" title="Cycle theme">
            <i id="theme-icon" class="bi bi-moon-fill"></i>
        </button>
    </div>

    <!-- Action buttons (Indonesian labels per requirement) -->
    <div style="display:flex;flex-direction:column;gap:0.75rem;">
        <a href="login.php" class="btn btn-primary btn-block">
            <i class="bi bi-shield-lock"></i> Dashboard Database
        </a>
        <a href="generate_user.php" class="btn btn-ghost btn-block">
            <i class="bi bi-person-plus"></i> Generate User
        </a>
    </div>

    <!-- Footer -->
    <div style="margin-top:2rem;padding-top:1rem;border-top:1px solid var(--glass);font-size:0.75rem;color:var(--overlay);">
        rpl-db.iamsochronically.online
    </div>
</div>
