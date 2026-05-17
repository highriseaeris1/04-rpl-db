<?php
/**
 * api/poll.php - Polling endpoint for real-time change detection
 *
 * Client sends: db, table, since (unix timestamp)
 * Server returns: changes newer than 'since' from db_change_log
 *
 * SECURITY:
 * - Database name validated via resolve_db_name whitelist
 * - All queries use prepared statements
 * - Session authentication required
 *
 * @package DBDashboard
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_master.php';

init_session();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['changes' => [], 'server_time' => time()]);
    exit;
}
// Lepaskan lock session agar request CRUD tidak tertahan (hanging)
session_write_close();

$db_short = $_POST['db'] ?? '';
$table    = $_POST['table'] ?? '';
$since    = (int) ($_POST['since'] ?? 0);

// Validate database name via whitelist
$db_name = resolve_db_name($db_short);
if (!$db_name) {
    echo json_encode(['changes' => [], 'server_time' => time()]);
    exit;
}

// Validate table name - only allow alphanumeric + underscore
if (!preg_match('/^[a-zA-Z0-9_]+$/', $table)) {
    echo json_encode(['changes' => [], 'server_time' => time()]);
    exit;
}

$since_dt = date('Y-m-d H:i:s', $since);

// Use exact match (=) instead of LIKE to prevent wildcard injection
$stmt = $conn->prepare(
    'SELECT action, row_data, changed_by, changed_at
     FROM db_change_log
     WHERE target_db = ? AND table_name = ? AND changed_at > ?
     ORDER BY changed_at DESC
     LIMIT 20'
);
$stmt->bind_param('sss', $db_name, $table, $since_dt);
$stmt->execute();
$result = $stmt->get_result();

$changes = [];
while ($row = $result->fetch_assoc()) {
    $changes[] = $row;
}
$stmt->close();
$conn->close();

echo json_encode([
    'changes'     => $changes,
    'server_time' => time(),
]);

