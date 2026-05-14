<?php
/**
 * auth.php - Authentication, CSRF, and sanitization utilities
 *
 * Functions:
 * - init_session()  : Start session with secure config
 * - csrf_token()    : Get/create CSRF token
 * - csrf_field()    : Render hidden CSRF input
 * - verify_csrf()   : Validate CSRF token from POST
 * - e()             : Escape string for HTML output (XSS prevention)
 *
 * @package DBDashboard
 */

/**
 * Start PHP session with strict security settings.
 */
function init_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Strict');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }
}

/**
 * Get or create a CSRF token stored in session.
 * @return string 64-char hex token
 */
function csrf_token(): string
{
    init_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden input containing the CSRF token.
 * Usage: <?= csrf_field() ?> inside any <form>.
 */
function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validate a CSRF token from POST data.
 * Uses hash_equals() to prevent timing attacks.
 */
function verify_csrf(string $token): bool
{
    init_session();
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Escape a string for safe HTML output.
 * Prevents XSS by converting special chars to HTML entities.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}


// =============================================================
// REMEMBER ME - Persistent browser login tokens
// =============================================================

/** Cookie name for remember token */
define('REMEMBER_COOKIE', 'rpl_db_remember');

/**
 * Create a persistent login token and set browser cookie.
 *
 * @param mysqli $conn    Database connection (rpl_db_admin)
 * @param int    $admin_id  Admin user ID
 * @param int    $hours     Expiry in hours (from admin's settings)
 */
function create_remember_token(mysqli $conn, int $admin_id, int $hours = 24): void
{
    // Generate a cryptographically secure random token
    $token = bin2hex(random_bytes(32));
    $hash  = hash('sha256', $token);
    $expires_at = date('Y-m-d H:i:s', time() + ($hours * 3600));

    // Remove any existing token for this admin (max 1 active)
    $stmt = $conn->prepare('DELETE FROM remember_tokens WHERE admin_id = ?');
    $stmt->bind_param('i', $admin_id);
    $stmt->execute();
    $stmt->close();

    // Store hashed token in DB
    $stmt = $conn->prepare('INSERT INTO remember_tokens (admin_id, token_hash, expires_at) VALUES (?, ?, ?)');
    $stmt->bind_param('iss', $admin_id, $hash, $expires_at);
    $stmt->execute();
    $stmt->close();

    // Set cookie (raw token, not hash) with matching expiry
    setcookie(REMEMBER_COOKIE, $token, [
        'expires'  => time() + ($hours * 3600),
        'path'     => '/',
        'secure'   => true,
        'httponly'  => true,
        'samesite' => 'Strict',
    ]);
}

/**
 * Check for a valid remember cookie and auto-login if found.
 * Call this early in guard.php before redirecting to login.
 *
 * @param  mysqli $conn Database connection (rpl_db_admin)
 * @return bool   True if auto-login succeeded
 */
function check_remember_token(mysqli $conn): bool
{
    if (isset($_SESSION['admin_id'])) return true; // Already logged in

    $token = $_COOKIE[REMEMBER_COOKIE] ?? '';
    if (empty($token)) return false;

    $hash = hash('sha256', $token);

    // Look up token hash in DB
    $stmt = $conn->prepare(
        'SELECT rt.admin_id, rt.expires_at, a.username, a.display_name, a.access_level, a.pfp_base64, a.totp_enabled
         FROM remember_tokens rt
         JOIN admins a ON rt.admin_id = a.id
         WHERE rt.token_hash = ?'
    );
    $stmt->bind_param('s', $hash);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$result) {
        // Invalid token - clear cookie
        clear_remember_cookie();
        return false;
    }

    // Check expiry
    if (strtotime($result['expires_at']) < time()) {
        // Expired - clean up
        $stmt = $conn->prepare('DELETE FROM remember_tokens WHERE token_hash = ?');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $stmt->close();
        clear_remember_cookie();
        return false;
    }

    // Token valid - auto-login (2FA already verified when token was created)
    session_regenerate_id(true);
    $_SESSION['admin_id']     = $result['admin_id'];
    $_SESSION['username']     = $result['username'];
    $_SESSION['display_name'] = $result['display_name'] ?: $result['username'];
    $_SESSION['access_level'] = $result['access_level'];
    $_SESSION['pfp_base64']   = $result['pfp_base64'] ?? '';

    return true;
}

/**
 * Remove the remember cookie and delete tokens from DB.
 *
 * @param mysqli|null $conn Database connection (optional)
 * @param int|null    $admin_id Admin ID (optional, cleans specific admin)
 */
function clear_remember_token(?mysqli $conn = null, ?int $admin_id = null): void
{
    // Delete from DB if connection available
    if ($conn && $admin_id) {
        $stmt = $conn->prepare('DELETE FROM remember_tokens WHERE admin_id = ?');
        $stmt->bind_param('i', $admin_id);
        $stmt->execute();
        $stmt->close();
    }

    clear_remember_cookie();
}

/**
 * Clear the remember me cookie from browser.
 */
function clear_remember_cookie(): void
{
    setcookie(REMEMBER_COOKIE, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'secure'   => true,
        'httponly'  => true,
        'samesite' => 'Strict',
    ]);
}

