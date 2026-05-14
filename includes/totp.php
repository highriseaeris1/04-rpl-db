<?php
/**
 * totp.php - Pure PHP TOTP (Time-based One-Time Password) implementation
 *
 * No external dependencies. Uses PHP's built-in hash_hmac() for HMAC-SHA1.
 * Implements RFC 6238 (TOTP) and RFC 4226 (HOTP) algorithms.
 *
 * Functions:
 * - totp_generate_secret()  : Create random base32-encoded secret
 * - totp_get_code()         : Calculate current 6-digit TOTP code
 * - totp_verify()           : Verify a code with +/- 1 step tolerance
 * - totp_get_uri()          : Build otpauth:// URI for QR code
 * - totp_get_qr_url()       : Get QR code image URL from external API
 *
 * @package DBDashboard
 */

// Base32 alphabet (RFC 4648)
define('BASE32_ALPHABET', 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567');

/**
 * Encode binary data to base32.
 *
 * @param  string $data Raw binary data
 * @return string Base32-encoded string
 */
function base32_encode(string $data): string
{
    $binary = '';
    foreach (str_split($data) as $char) {
        $binary .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
    }

    $result = '';
    $chunks = str_split($binary, 5);
    foreach ($chunks as $chunk) {
        // Pad last chunk to 5 bits if needed
        $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
        $result .= BASE32_ALPHABET[bindec($chunk)];
    }

    return $result;
}

/**
 * Decode base32-encoded string to binary data.
 *
 * @param  string $encoded Base32-encoded string
 * @return string Raw binary data
 */
function base32_decode(string $encoded): string
{
    $encoded = strtoupper(trim($encoded));
    $encoded = rtrim($encoded, '=');

    $binary = '';
    foreach (str_split($encoded) as $char) {
        $pos = strpos(BASE32_ALPHABET, $char);
        if ($pos === false) continue; // Skip invalid chars
        $binary .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
    }

    $result = '';
    $bytes = str_split($binary, 8);
    foreach ($bytes as $byte) {
        if (strlen($byte) < 8) break; // Discard incomplete byte
        $result .= chr(bindec($byte));
    }

    return $result;
}

/**
 * Generate a random TOTP secret (base32-encoded, 20 bytes = 160 bits).
 *
 * @return string 32-character base32 string
 */
function totp_generate_secret(): string
{
    // 20 random bytes = 160 bits of entropy (standard for TOTP)
    return base32_encode(random_bytes(20));
}

/**
 * Calculate the TOTP code for a given time step.
 *
 * @param  string $secret   Base32-encoded secret
 * @param  int    $counter  Time counter (floor(time / period))
 * @param  int    $digits   Number of digits (default 6)
 * @return string Zero-padded TOTP code
 */
function hotp_code(string $secret, int $counter, int $digits = 6): string
{
    // Decode the base32 secret to raw bytes
    $key = base32_decode($secret);

    // Pack counter as 8-byte big-endian
    $msg = pack('N*', 0, $counter);

    // HMAC-SHA1
    $hash = hash_hmac('sha1', $msg, $key, true);

    // Dynamic truncation (RFC 4226 section 5.4)
    $offset = ord($hash[19]) & 0x0F;
    $code = (
        ((ord($hash[$offset])     & 0x7F) << 24) |
        ((ord($hash[$offset + 1]) & 0xFF) << 16) |
        ((ord($hash[$offset + 2]) & 0xFF) <<  8) |
        ((ord($hash[$offset + 3]) & 0xFF))
    ) % pow(10, $digits);

    return str_pad((string) $code, $digits, '0', STR_PAD_LEFT);
}

/**
 * Get current TOTP code.
 *
 * @param  string $secret Base32-encoded secret
 * @param  int    $period Time period in seconds (default 30)
 * @return string 6-digit TOTP code
 */
function totp_get_code(string $secret, int $period = 30): string
{
    $counter = (int) floor(time() / $period);
    return hotp_code($secret, $counter);
}

/**
 * Verify a TOTP code with tolerance for clock drift.
 * Checks current step, 1 step before, and 1 step after.
 *
 * @param  string $secret    Base32-encoded secret
 * @param  string $code      User-provided code to verify
 * @param  int    $tolerance Number of steps to check before/after (default 1)
 * @param  int    $period    Time period in seconds (default 30)
 * @return bool   True if code matches any valid window
 */
function totp_verify(string $secret, string $code, int $tolerance = 1, int $period = 30): bool
{
    $current_step = (int) floor(time() / $period);

    for ($i = -$tolerance; $i <= $tolerance; $i++) {
        $check = hotp_code($secret, $current_step + $i);
        if (hash_equals($check, $code)) {
            return true;
        }
    }

    return false;
}

/**
 * Build an otpauth:// URI for QR code generation.
 *
 * @param  string $secret  Base32-encoded secret
 * @param  string $label   User identifier (e.g. username)
 * @param  string $issuer  Service name (e.g. "DB Dashboard")
 * @return string otpauth:// URI
 */
function totp_get_uri(string $secret, string $label, string $issuer = 'DB Dashboard'): string
{
    return 'otpauth://totp/' . rawurlencode($issuer . ':' . $label)
         . '?secret=' . $secret
         . '&issuer=' . rawurlencode($issuer)
         . '&algorithm=SHA1'
         . '&digits=6'
         . '&period=30';
}

/**
 * Get a QR code image URL for the TOTP URI.
 * Uses the free api.qrserver.com service (no API key needed).
 *
 * @param  string $uri  otpauth:// URI
 * @param  int    $size QR code size in pixels (default 200)
 * @return string Image URL for <img src="...">
 */
function totp_get_qr_url(string $uri, int $size = 200): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/'
         . '?size=' . $size . 'x' . $size
         . '&data=' . urlencode($uri)
         . '&format=png'
         . '&margin=8';
}
