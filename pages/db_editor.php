<?php
/**
 * db_editor.php - Database editor page
 *
 * Allows admins to browse tables, view/edit/delete rows,
 * and reset a sprint database. Uses AJAX for real-time updates.
 *
 * SECURITY:
 * - Table names validated against SHOW TABLES whitelist
 * - All identifiers use whitelist, not user input directly
 * - Output escaped via e() in templates
 *
 * @package DBDashboard
 */

$page_title   = 'Database Editor - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../config/database_master.php';

require_admin();

// Validate db parameter via whitelist (resolve_db_name only allows prod1/2/3)
$db_short = $_GET['db'] ?? '';
$db_name  = resolve_db_name($db_short);

if (!$db_name) {
    header('Location: dashboard.php');
    exit;
}

// Get table list from the selected database (this is the whitelist)
$master = get_master_connection($db_name);
$tables_result = $master->query('SHOW TABLES');
$tables = [];
while ($row = $tables_result->fetch_row()) {
    $tables[] = $row[0];
}

// Validate selected table against the whitelist (strict comparison)
$selected_table = $_GET['table'] ?? ($tables[0] ?? '');
if (!in_array($selected_table, $tables, true)) {
    $selected_table = $tables[0] ?? '';
}

// Get table structure and data
$columns = [];
$rows = [];
if ($selected_table) {
    // Column info - table name is from SHOW TABLES whitelist, safe for query
    $col_result = $master->query('DESCRIBE `' . $master->real_escape_string($selected_table) . '`');
    while ($col = $col_result->fetch_assoc()) {
        $columns[] = $col;
    }

    // Row data - use prepared statement with LIMIT for safety
    $row_result = $master->query(
        'SELECT * FROM `' . $master->real_escape_string($selected_table) . '` LIMIT 200'
    );
    while ($r = $row_result->fetch_assoc()) {
        $rows[] = $r;
    }
}

$master->close();

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../templates/db_editor_view.php';
require_once __DIR__ . '/../includes/footer.php';
