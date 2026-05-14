<?php
/**
 * api/table_edit.php - AJAX endpoint for table CRUD + reset
 *
 * Actions: insert, update, delete, reset
 * All require valid session and CSRF token.
 * Changes logged to db_change_log for real-time sync.
 *
 * @package DBDashboard
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_master.php';

init_session();
if (!isset($_SESSION['admin_id'])) {
    echo json_encode(['ok' => false, 'error' => 'Not authenticated']);
    exit;
}

// CSRF check
if (!verify_csrf($_POST['csrf_token'] ?? '')) {
    echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token']);
    exit;
}

$action   = $_POST['action'] ?? '';
$db_short = $_POST['db'] ?? '';
$db_name  = resolve_db_name($db_short);

if (!$db_name) {
    echo json_encode(['ok' => false, 'error' => 'Invalid database']);
    exit;
}

$master = get_master_connection($db_name);
$admin_user = $_SESSION['username'] ?? 'unknown';

try {
    if ($action === 'insert') {
        $table = $_POST['table'] ?? '';
        // Build column/value lists from POST data
        $cols = [];
        $vals = [];
        $types = '';
        foreach ($_POST as $key => $val) {
            if (strpos($key, 'col_') === 0) {
                $col_name = substr($key, 4);
                $cols[] = '`' . $master->real_escape_string($col_name) . '`';
                $vals[] = $val;
                $types .= 's';
            }
        }
        if (empty($cols)) {
            echo json_encode(['ok' => false, 'error' => 'No data']);
            exit;
        }
        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $sql = 'INSERT INTO `' . $master->real_escape_string($table) . '` (' . implode(',', $cols) . ') VALUES (' . $placeholders . ')';
        $stmt = $master->prepare($sql);
        $stmt->bind_param($types, ...$vals);
        $stmt->execute();
        $stmt->close();

        // Log change
        log_change($conn, $db_name, $table, 'INSERT', '', $admin_user);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'update') {
        $table  = $_POST['table'] ?? '';
        $pk_col = $_POST['pk_col'] ?? '';
        $pk_val = $_POST['pk_val'] ?? '';
        $sets = [];
        $vals = [];
        $types = '';
        foreach ($_POST as $key => $val) {
            if (strpos($key, 'col_') === 0) {
                $col_name = substr($key, 4);
                $sets[] = '`' . $master->real_escape_string($col_name) . '` = ?';
                $vals[] = $val;
                $types .= 's';
            }
        }
        $vals[] = $pk_val;
        $types .= 's';
        $sql = 'UPDATE `' . $master->real_escape_string($table) . '` SET ' . implode(',', $sets) . ' WHERE `' . $master->real_escape_string($pk_col) . '` = ?';
        $stmt = $master->prepare($sql);
        $stmt->bind_param($types, ...$vals);
        $stmt->execute();
        $stmt->close();

        log_change($conn, $db_name, $table, 'UPDATE', $pk_val, $admin_user);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'delete') {
        $table  = $_POST['table'] ?? '';
        $pk_col = $_POST['pk_col'] ?? '';
        $pk_val = $_POST['pk_val'] ?? '';
        $sql = 'DELETE FROM `' . $master->real_escape_string($table) . '` WHERE `' . $master->real_escape_string($pk_col) . '` = ?';
        $stmt = $master->prepare($sql);
        $stmt->bind_param('s', $pk_val);
        $stmt->execute();
        $stmt->close();

        log_change($conn, $db_name, $table, 'DELETE', $pk_val, $admin_user);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'reset') {
        // Read schema from database.txt in the main project
        $schema_path = '[REDACTED]Distrobox/Arch-College/Proyek-Rekayasa-Perangkat-Lunak/database.txt';
        if (!file_exists($schema_path)) {
            echo json_encode(['ok' => false, 'error' => 'Schema file not found']);
            exit;
        }
        $sql_content = file_get_contents($schema_path);
        // Replace the original database name with the target
        $sql_content = str_replace('catatan_kehadiran', $db_name, $sql_content);

        // Disable FK checks, drop all tables, then run schema
        $master->query('SET FOREIGN_KEY_CHECKS = 0');
        $tables_r = $master->query('SHOW TABLES');
        while ($t = $tables_r->fetch_row()) {
            $master->query('DROP TABLE IF EXISTS `' . $master->real_escape_string($t[0]) . '`');
        }
        $master->query('SET FOREIGN_KEY_CHECKS = 1');

        // Execute multi-statement schema
        $master->multi_query($sql_content);
        // Flush all results
        do {
            if ($r = $master->store_result()) $r->free();
        } while ($master->more_results() && $master->next_result());

        log_change($conn, $db_name, '*', 'RESET', '', $admin_user);
        echo json_encode(['ok' => true]);

    } else {
        echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    }
} catch (Exception $ex) {
    echo json_encode(['ok' => false, 'error' => $ex->getMessage()]);
}

$master->close();
$conn->close();

/**
 * Log a database change for real-time polling.
 */
function log_change($conn, $db, $table, $action, $row_data, $user)
{
    $stmt = $conn->prepare(
        'INSERT INTO db_change_log (target_db, table_name, action, row_data, changed_by) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('sssss', $db, $table, $action, $row_data, $user);
    $stmt->execute();
    $stmt->close();
}
