<?php
/**
 * templates/portal_view.php - Portal choice UI
 * @package DBDashboard
 */
?>

<div class="glass-card" style="max-width:600px;width:90%;">
    <div class="hero" style="margin-bottom:2rem;">
        <div class="hero-icon"><i class="bi bi-box-seam"></i></div>
        <h1 style="font-size:1.6rem;">Welcome to DB Dashboard</h1>
        <p class="subtitle">Please select how you want to proceed</p>
    </div>

    <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
        
        <a href="generate_user.php" style="text-decoration:none;">
            <div class="glass-card" style="padding:1.5rem; text-align:center; transition:var(--tr); border:1px solid var(--glass); background:var(--surface-0);">
                <i class="bi bi-ticket-perforated" style="font-size:2.5rem; color:var(--lavender); margin-bottom:1rem; display:block;"></i>
                <h3 style="color:var(--text); margin-bottom:0.5rem; font-size:1.1rem;">Have an Invite Code?</h3>
                <p style="color:var(--subtext); font-size:0.85rem; margin-bottom:1rem;">Redeem your code to instantly generate your database account.</p>
                <div class="btn btn-theme" style="width:100%; pointer-events:none;">Redeem Code</div>
            </div>
        </a>

        <a href="login.php" style="text-decoration:none;">
            <div class="glass-card" style="padding:1.5rem; text-align:center; transition:var(--tr); border:1px solid var(--glass); background:var(--surface-0);">
                <i class="bi bi-shield-lock" style="font-size:2.5rem; color:var(--blue); margin-bottom:1rem; display:block;"></i>
                <h3 style="color:var(--text); margin-bottom:0.5rem; font-size:1.1rem;">Dashboard Admin</h3>
                <p style="color:var(--subtext); font-size:0.85rem; margin-bottom:1rem;">Login to manage sprint databases and invite codes.</p>
                <div class="btn btn-primary" style="width:100%; pointer-events:none;">Admin Login</div>
            </div>
        </a>

    </div>

</div>

<style>
.glass-card a .glass-card:hover {
    transform: translateY(-5px);
    background: var(--surface-1) !important;
    border-color: var(--lavender) !important;
}
</style>
