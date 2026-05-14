<?php
/**
 * database_master.php - Connection factory for sprint databases
 *
 * Uses the rpl_master MariaDB user which has DML+DDL privileges
 * on catatan_kehadiran_prod1/prod2/prod3.
 *
 * Usage:
 *   $master_conn = get_master_connection('catatan_kehadiran_prod1');
 *
 * @package DBDashboard
 */

/**
 * Create a MySQLi connection to a sprint database.
 *
 * @param  string $db_name One of: catatan_kehadiran_prod1/2/3
 * @return mysqli Connected database handle
 */
function get_master_connection(string $db_name): mysqli
{
    // Whitelist of allowed database names - prevents injection
    $allowed = [
        'catatan_kehadiran_prod1',
        'catatan_kehadiran_prod2',
        'catatan_kehadiran_prod3',
    ];

    if (!in_array($db_name, $allowed, true)) {
        http_response_code(400);
        die('Invalid database name.');
    }

    $host = 'localhost';
    $user = 'rpl_master';
    $pass = '';  // Set your password here

    date_default_timezone_set('Asia/Jakarta');

    $conn = new mysqli($host, $user, $pass, $db_name);

    if ($conn->connect_error) {
        http_response_code(500);
        die('Sprint database connection failed.');
    }

    $conn->set_charset('utf8mb4');
    return $conn;
}

/**
 * Map short name (prod1/prod2/prod3) to full database name.
 */
function resolve_db_name(string $short): string
{
    $map = [
        'prod1' => 'catatan_kehadiran_prod1',
        'prod2' => 'catatan_kehadiran_prod2',
        'prod3' => 'catatan_kehadiran_prod3',
    ];
    return $map[$short] ?? '';
}
