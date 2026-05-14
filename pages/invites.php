<?php
/**
 * invites.php - Admin invite code management
 * @package DBDashboard
 */

$page_title   = 'Invite Codes - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../config/database.php';

require_admin();

// Handle invite code generation
$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $target_db   = $_POST['target_db'] ?? '';
    $target_role = $_POST['target_role'] ?? '';

    if (in_array($target_db, ['prod1','prod2','prod3'], true) && in_array($target_role, ['Admin','Kades','Pegawai'], true)) {
        $code = strtoupper(bin2hex(random_bytes(4))); // 8-char hex code
        $admin_id = $_SESSION['admin_id'];
        $stmt = $conn->prepare('INSERT INTO invite_codes (code, target_db, target_role, created_by) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('sssi', $code, $target_db, $target_role, $admin_id);
        $stmt->execute();
        $stmt->close();
        $msg = 'Code generated: ' . $code;
        $msg_type = 'success';
    } else {
        $msg = 'Invalid parameters.';
        $msg_type = 'danger';
    }
}

// Fetch all invite codes
$codes = $conn->query('SELECT ic.*, a.username as creator FROM invite_codes ic LEFT JOIN admins a ON ic.created_by = a.id ORDER BY ic.created_at DESC');

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../templates/invite_manage.php';
require_once __DIR__ . '/../includes/footer.php';
