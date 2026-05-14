<?php
/**
 * sidebar.php - Collapsible sidebar component
 *
 * Renders the left sidebar with:
 * 1. Toggle button (hamburger)
 * 2. User profile section (PFP + name + dropdown)
 * 3. Navigation links grouped by section
 * 4. Flappy Bird mini-game link
 *
 * Requires active session with admin data.
 *
 * @package DBDashboard
 */

// Current page for active state highlighting
$current_page = basename($_SERVER['PHP_SELF']);

// Admin display info from session
$admin_name  = $_SESSION['display_name'] ?? $_SESSION['username'] ?? 'Admin';
$admin_level = $_SESSION['access_level'] ?? 'semi';
$admin_pfp   = $_SESSION['pfp_base64'] ?? '';

// Default PFP placeholder (1x1 transparent pixel)
$pfp_src = $admin_pfp
    ? 'data:image/png;base64,' . $admin_pfp
    : 'data:image/svg+xml,' . rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" width="36" height="36"><circle cx="18" cy="18" r="18" fill="%236c7086"/><text x="18" y="24" text-anchor="middle" fill="%23cdd6f4" font-size="16" font-family="sans-serif">' . strtoupper(substr($admin_name, 0, 1)) . '</text></svg>');
?>

<aside class="sidebar" id="sidebar">
    <!-- Toggle button -->
    <button class="sidebar-toggle" onclick="toggleSidebar()" title="Toggle sidebar" aria-label="Toggle sidebar">
        <i class="bi bi-list"></i>
    </button>

    <!-- User profile -->
    <div class="sidebar-profile" id="sidebar-profile" onclick="toggleProfileMenu()">
        <img src="<?= $pfp_src ?>" alt="PFP" class="sidebar-pfp">
        <div>
            <div class="sidebar-name"><?= e($admin_name) ?></div>
            <div class="sidebar-role"><?= e($admin_level) ?> access</div>
        </div>
        <!-- Dropdown menu -->
        <div class="profile-dropdown" id="profile-dropdown">
            <a href="profile.php"><i class="bi bi-person-gear"></i> Edit Profile</a>
            <a href="password.php"><i class="bi bi-key"></i> Change Password</a>
            <a href="totp_setup.php"><i class="bi bi-shield-lock"></i> 2FA Setup</a>
            <a href="settings.php"><i class="bi bi-gear"></i> Settings</a>
            <a href="logout.php" class="danger"><i class="bi bi-box-arrow-left"></i> Logout</a>
        </div>
    </div>

    <!-- Navigation -->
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

        <div class="sidebar-section">Security</div>
        <a href="totp_setup.php" class="sidebar-link <?= $current_page === 'totp_setup.php' ? 'active' : '' ?>">
            <i class="bi bi-shield-lock"></i><span>2FA Setup</span>
        </a>
        <a href="settings.php" class="sidebar-link <?= $current_page === 'settings.php' ? 'active' : '' ?>">
            <i class="bi bi-gear"></i><span>Session Settings</span>
        </a>

        <div class="sidebar-section">Repository</div>
        <a href="https://github.com/Noot002/Proyek-Rekayasa-Perangkat-Lunak/tree/main" class="sidebar-link" target="_blank" rel="noopener">
            <i class="bi bi-github"></i><span>main</span>
        </a>
        <a href="https://github.com/Noot002/Proyek-Rekayasa-Perangkat-Lunak/tree/sprint-1" class="sidebar-link" target="_blank" rel="noopener">
            <i class="bi bi-git"></i><span>sprint-1</span>
        </a>
        <a href="https://github.com/Noot002/Proyek-Rekayasa-Perangkat-Lunak/tree/sprint-2" class="sidebar-link" target="_blank" rel="noopener">
            <i class="bi bi-git"></i><span>sprint-2</span>
        </a>
        <a href="https://github.com/Noot002/Proyek-Rekayasa-Perangkat-Lunak/tree/sprint-3" class="sidebar-link" target="_blank" rel="noopener">
            <i class="bi bi-git"></i><span>sprint-3</span>
        </a>
        <a href="https://github.com/Noot002/Proyek-Rekayasa-Perangkat-Lunak/tree/legacy" class="sidebar-link" target="_blank" rel="noopener">
            <i class="bi bi-git"></i><span>legacy</span>
        </a>

        <div class="sidebar-section">Fun</div>
        <a href="flappy.php" class="sidebar-link <?= $current_page === 'flappy.php' ? 'active' : '' ?>">
            <i class="bi bi-joystick"></i><span>Flappy Bird</span>
        </a>
    </nav>

    <!-- Theme toggle at bottom -->
    <div style="padding:0.75rem;text-align:center;border-top:1px solid var(--glass);">
        <button class="btn-theme" onclick="cycleTheme()" title="Cycle theme" aria-label="Cycle theme">
            <i id="theme-icon" class="bi bi-moon-fill"></i>
        </button>
    </div>
</aside>
