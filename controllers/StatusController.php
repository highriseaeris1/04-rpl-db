<?php
/**
 * StatusController.php - TLS-level subdomain status check
 *
 * Uses fsockopen('ssl://...') to check TCP/TLS connectivity.
 * Operates at layer 4-5, bypassing Cloudflare/Anubis HTTP blocks.
 *
 * @package DBDashboard
 */

/**
 * Check if a hostname is reachable via TLS on port 443.
 *
 * @param  string $host Hostname without protocol
 * @return string 'online' | 'offline'
 */
function checkStatus(string $host): string
{
    $fp = @fsockopen('ssl://' . $host, 443, $errno, $errstr, 2);
    if ($fp) {
        fclose($fp);
        return 'online';
    }
    return 'offline';
}
