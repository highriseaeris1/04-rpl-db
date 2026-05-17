<?php
/**
 * api/table_edit.php - AJAX endpoint for table CRUD + reset
 *
 * Actions: insert, update, delete, reset
 * All require valid session and CSRF token.
 * Changes logged to db_change_log for real-time sync.
 *
 * SECURITY:
 * - Table/column names validated against SHOW TABLES / DESCRIBE whitelist
 * - All values use prepared statements with bind_param
 * - CSRF validated on every request
 * - Session authentication required
 * - Error messages sanitized (no internal details leaked)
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

// ---------------------------------------------------------------
// SECURITY: Build whitelist of valid table names from the database.
// This prevents SQL injection through table/column name manipulation.
// real_escape_string() is NOT safe for identifiers, only for values.
// ---------------------------------------------------------------
$valid_tables = [];
$tables_r = $master->query('SHOW TABLES');
while ($t = $tables_r->fetch_row()) {
    $valid_tables[] = $t[0];
}

/**
 * Validate a table name against the whitelist.
 * Returns true only if the name exists as an actual table.
 */
function is_valid_table(string $name, array $valid): bool
{
    return in_array($name, $valid, true);
}

/**
 * Get valid column names for a table (whitelist).
 * Returns an array of allowed column names.
 */
function get_valid_columns(mysqli $conn, string $table): array
{
    $cols = [];
    $result = $conn->query('DESCRIBE `' . $conn->real_escape_string($table) . '`');
    while ($row = $result->fetch_assoc()) {
        $cols[] = $row['Field'];
    }
    return $cols;
}

/**
 * Validate a column name against a whitelist of valid columns.
 */
function is_valid_column(string $name, array $valid_cols): bool
{
    return in_array($name, $valid_cols, true);
}

try {
    if ($action === 'insert') {
        $table = $_POST['table'] ?? '';

        // Validate table name against whitelist
        if (!is_valid_table($table, $valid_tables)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid table']);
            exit;
        }

        // Get valid columns for this table
        $valid_cols = get_valid_columns($master, $table);

        // Build column/value lists from POST data - validate each column
        $cols = [];
        $vals = [];
        $types = '';
        foreach ($_POST as $key => $val) {
            if (strpos($key, 'col_') === 0) {
                $col_name = substr($key, 4);
                // Reject column names not in the whitelist
                if (!is_valid_column($col_name, $valid_cols)) {
                    echo json_encode(['ok' => false, 'error' => 'Invalid column: ' . $col_name]);
                    exit;
                }
                $cols[] = '`' . $col_name . '`'; // Safe: validated against whitelist
                $vals[] = $val;
                $types .= 's';
            }
        }
        if (empty($cols)) {
            echo json_encode(['ok' => false, 'error' => 'No data provided']);
            exit;
        }

        $placeholders = implode(',', array_fill(0, count($cols), '?'));
        $sql = 'INSERT INTO `' . $table . '` (' . implode(',', $cols) . ') VALUES (' . $placeholders . ')';
        $stmt = $master->prepare($sql);
        if (!$stmt) {
            echo json_encode(['ok' => false, 'error' => 'Query preparation failed']);
            exit;
        }
        $stmt->bind_param($types, ...$vals);
        $stmt->execute();
        $stmt->close();

        log_change($conn, $db_name, $table, 'INSERT', '', $admin_user);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'update') {
        $table  = $_POST['table'] ?? '';
        $pk_col = $_POST['pk_col'] ?? '';
        $pk_val = $_POST['pk_val'] ?? '';

        // Validate table and PK column
        if (!is_valid_table($table, $valid_tables)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid table']);
            exit;
        }
        $valid_cols = get_valid_columns($master, $table);
        if (!is_valid_column($pk_col, $valid_cols)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid primary key column']);
            exit;
        }

        $sets = [];
        $vals = [];
        $types = '';
        foreach ($_POST as $key => $val) {
            if (strpos($key, 'col_') === 0) {
                $col_name = substr($key, 4);
                if (!is_valid_column($col_name, $valid_cols)) {
                    echo json_encode(['ok' => false, 'error' => 'Invalid column: ' . $col_name]);
                    exit;
                }
                $sets[] = '`' . $col_name . '` = ?'; // Safe: validated
                $vals[] = $val;
                $types .= 's';
            }
        }
        if (empty($sets)) {
            echo json_encode(['ok' => false, 'error' => 'No data to update']);
            exit;
        }

        $vals[] = $pk_val;
        $types .= 's';
        $sql = 'UPDATE `' . $table . '` SET ' . implode(',', $sets) . ' WHERE `' . $pk_col . '` = ? LIMIT 1';
        $stmt = $master->prepare($sql);
        if (!$stmt) {
            echo json_encode(['ok' => false, 'error' => 'Query preparation failed']);
            exit;
        }
        $stmt->bind_param($types, ...$vals);
        $stmt->execute();
        $stmt->close();

        log_change($conn, $db_name, $table, 'UPDATE', $pk_val, $admin_user);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'delete') {
        $table  = $_POST['table'] ?? '';
        $pk_col = $_POST['pk_col'] ?? '';
        $pk_val = $_POST['pk_val'] ?? '';

        // Validate table and PK column
        if (!is_valid_table($table, $valid_tables)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid table']);
            exit;
        }
        $valid_cols = get_valid_columns($master, $table);
        if (!is_valid_column($pk_col, $valid_cols)) {
            echo json_encode(['ok' => false, 'error' => 'Invalid primary key column']);
            exit;
        }

        $sql = 'DELETE FROM `' . $table . '` WHERE `' . $pk_col . '` = ? LIMIT 1';
        $stmt = $master->prepare($sql);
        if (!$stmt) {
            echo json_encode(['ok' => false, 'error' => 'Query preparation failed']);
            exit;
        }
        $stmt->bind_param('s', $pk_val);
        $stmt->execute();
        $stmt->close();

        log_change($conn, $db_name, $table, 'DELETE', $pk_val, $admin_user);
        echo json_encode(['ok' => true]);

    } elseif ($action === 'reset') {
        // Read schema from database.txt in the local repository
        $schema_path = __DIR__ . '/../database.txt';
        if (!file_exists($schema_path)) {
            echo json_encode(['ok' => false, 'error' => 'Schema file not found']);
            exit;
        }

        // Validate path is not a symlink (prevent path traversal)
        $real_path = realpath($schema_path);
        if ($real_path === false || strpos($real_path, '[REDACTED]Distrobox/Arch-College/') !== 0) {
            echo json_encode(['ok' => false, 'error' => 'Invalid schema path']);
            exit;
        }

        $sql_content = file_get_contents($real_path);
        // Remove CREATE DATABASE and USE statements to prevent permission errors
        $sql_content = preg_replace('/CREATE DATABASE[^;]+;/i', '', $sql_content);
        $sql_content = preg_replace('/USE[^;]+;/i', '', $sql_content);
        
        // Replace the original database name with the target (just in case it is still mentioned somewhere else)
        $sql_content = str_replace('catatan_kehadiran', $db_name, $sql_content);

        // Disable FK checks, drop all tables, then run schema
        $master->query('SET FOREIGN_KEY_CHECKS = 0');
        // Drop existing tables (names come from DB, not user input)
        foreach ($valid_tables as $tbl) {
            $master->query('DROP TABLE IF EXISTS `' . $master->real_escape_string($tbl) . '`');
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
    // SECURITY: Never expose internal error details to the client.
    // Log the real error server-side, return generic message.
    error_log('DB Dashboard table_edit error: ' . $ex->getMessage());
    echo json_encode(['ok' => false, 'error' => 'An internal error occurred']);
}

$master->close();
$conn->close();

/**
 * Log a database change for real-time polling.
 * Uses prepared statement to prevent SQL injection.
 */
function log_change(mysqli $conn, string $db, string $table, string $action, string $row_data, string $user): void
{
    $stmt = $conn->prepare(
        'INSERT INTO db_change_log (target_db, table_name, action, row_data, changed_by) VALUES (?, ?, ?, ?, ?)'
    );
    $stmt->bind_param('sssss', $db, $table, $action, $row_data, $user);
    $stmt->execute();
    $stmt->close();
}
