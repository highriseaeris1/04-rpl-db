<?php
/**
 * database.php - Connection to rpl_db_admin database
 *
 * Used for dashboard admin accounts, invite codes,
 * and the change log. NOT for sprint application data.
 *
 * @package DBDashboard
 */

$db_host = 'localhost';
$db_user = 'rpl_db_admin';
$db_pass = '';  // Set your password here
$db_name = 'rpl_db_admin';

// Set timezone before connecting
date_default_timezone_set('Asia/Jakarta');

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    http_response_code(500);
    die('Database connection failed.');
}

$conn->set_charset('utf8mb4');
