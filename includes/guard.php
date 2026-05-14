<?php
/**
 * guard.php - Access control middleware
 *
 * Functions:
 * - require_admin()       : Must be logged in as any admin
 * - require_full_access() : Must have access_level = 'full'
 *
 * @package DBDashboard
 */

/**
 * Ensure the user is logged in as an admin.
 * Redirects to login.php if not authenticated.
 */
function require_admin(): void
{
    init_session();
    if (!isset($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Ensure the user has full access level.
 * Redirects to dashboard.php with error if only semi access.
 */
function require_full_access(): void
{
    require_admin();
    if ($_SESSION['access_level'] !== 'full') {
        header('Location: dashboard.php?error=access_denied');
        exit;
    }
}
