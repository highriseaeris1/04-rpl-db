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
