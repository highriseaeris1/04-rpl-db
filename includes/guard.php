<?php
/**
 * guard.php - Access control middleware with Remember Me support
 *
 * Functions:
 * - require_admin()       : Must be logged in (checks session + remember cookie)
 * - require_full_access() : Must have access_level = 'full'
 *
 * @package DBDashboard
 */

/**
 * Ensure the user is logged in as an admin.
 * Checks session first, then remember cookie for auto-login.
 * Redirects to login.php if not authenticated.
 */
function require_admin(): void
{
    init_session();

    // Already authenticated via session
    if (isset($_SESSION['admin_id'])) return;

    // Try auto-login via remember cookie
    // Need DB connection for token lookup
    require_once __DIR__ . '/../config/database.php';
    if (check_remember_token($conn)) return;

    header('Location: login.php');
    exit;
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
