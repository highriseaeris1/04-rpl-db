<?php
/**
 * api/poll.php - Polling endpoint for real-time change detection
 *
 * Client sends: db, table, since (unix timestamp)
 * Server returns: changes newer than 'since' from db_change_log
 *
 * @package DBDashboard
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

init_session();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['changes' => [], 'server_time' => time()]);
    exit;
}

$db    = $_POST['db'] ?? '';
$table = $_POST['table'] ?? '';
$since = (int) ($_POST['since'] ?? 0);

$since_dt = date('Y-m-d H:i:s', $since);

$stmt = $conn->prepare(
    'SELECT action, row_data, changed_by, changed_at
     FROM db_change_log
     WHERE target_db LIKE CONCAT("%", ?) AND table_name = ? AND changed_at > ?
     ORDER BY changed_at DESC
     LIMIT 20'
);
$stmt->bind_param('sss', $db, $table, $since_dt);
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
