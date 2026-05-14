<?php
/**
 * sidebar.php - Collapsible sidebar component
 *
 * Renders the left sidebar with:
 * 1. Toggle button (hamburger)
 * 2. User profile section (PFP + name + dropdown)
 * 3. Navigation links (consolidated: 1 Security, 1 Repository)
 * 4. Flappy Bird mini-game link
 *
 * @package DBDashboard
 */

$current_page = basename($_SERVER['PHP_SELF']);
$admin_name  = $_SESSION['display_name'] ?? $_SESSION['username'] ?? 'Admin';
$admin_level = $_SESSION['access_level'] ?? 'semi';
$admin_pfp   = $_SESSION['pfp_base64'] ?? '';
$has_pfp = !empty($admin_pfp);

$security_pages = ['security.php','totp_setup.php','password.php','settings.php'];
$is_security = in_array($current_page, $security_pages, true);
?>

<aside class="sidebar" id="sidebar">
    <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle sidebar" aria-label="Toggle sidebar">
        <i class="bi bi-list"></i>
    </button>

    <!-- User profile -->
    <a href="profile.php" class="sidebar-profile" id="sidebar-profile">
        <?php if ($has_pfp):
            $pfp_mime = (strpos($admin_pfp, '/9j') === 0) ? 'image/jpeg' : 'image/png';
        ?>
            <img src="data:<?= $pfp_mime ?>;base64,<?= $admin_pfp ?>" alt="PFP" class="sidebar-pfp">
        <?php else: ?>
            <div class="sidebar-pfp sidebar-pfp-placeholder"><i class="bi bi-person-fill"></i></div>
        <?php endif; ?>
        <div class="sidebar-profile-text">
            <div class="sidebar-name"><?= e($admin_name) ?></div>
            <div class="sidebar-role"><?= e($admin_level) ?> access</div>
        </div>
    </a>

    <nav class="sidebar-nav">
        <div class="sidebar-section">Database</div>
        <a href="dashboard.php" class="sidebar-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i><span>Sprint Databases</span>
        </a>
        <a href="invites.php" class="sidebar-link <?= $current_page === 'invites.php' ? 'active' : '' ?>">
            <i class="bi bi-ticket-perforated"></i><span>Invite Codes</span>
        </a>

        <div class="sidebar-section">Admin</div>
        <a href="users.php" class="sidebar-link <?= $current_page === 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-people-fill"></i><span>Admin Users</span>
        </a>

        <div class="sidebar-section">Account</div>
        <a href="profile.php" class="sidebar-link <?= $current_page === 'profile.php' ? 'active' : '' ?>">
            <i class="bi bi-person-gear"></i><span>Edit Profile</span>
        </a>
        <a href="security.php" class="sidebar-link <?= $is_security ? 'active' : '' ?>">
            <i class="bi bi-shield-lock"></i><span>Security</span>
        </a>
        <a href="repository.php" class="sidebar-link <?= $current_page === 'repository.php' ? 'active' : '' ?>">
            <i class="bi bi-github"></i><span>Repository</span>
        </a>

        <div class="sidebar-section">Fun</div>
        <a href="flappy.php" class="sidebar-link <?= $current_page === 'flappy.php' ? 'active' : '' ?>">
            <i class="bi bi-joystick"></i><span>Flappy Bird</span>
        </a>
    </nav>

    <!-- Bottom: theme + logout -->
    <div class="sidebar-bottom">
        <button class="btn-theme" onclick="cycleTheme()" title="Cycle theme" aria-label="Cycle theme">
            <i id="theme-icon" class="bi bi-moon-fill"></i>
        </button>
        <a href="logout.php" class="btn-theme" title="Logout" aria-label="Logout" style="color:var(--red);">
            <i class="bi bi-box-arrow-left"></i>
        </a>
    </div>
</aside>
