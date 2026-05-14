<?php
/**
 * users.php - Admin user management
 * @package DBDashboard
 */

$page_title   = 'Admin Users - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/config/database.php';

require_admin();

$is_full = ($_SESSION['access_level'] === 'full');
$msg = '';
$msg_type = '';

// Handle CRUD operations (full access only)
if ($is_full && $_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        $d = trim($_POST['display_name'] ?? '');
        $l = $_POST['access_level'] ?? 'semi';
        if ($u && $p) {
            $h = password_hash($p, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('INSERT INTO admins (username, password_hash, display_name, access_level) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $u, $h, $d, $l);
            if ($stmt->execute()) {
                $msg = 'Admin created.';
                $msg_type = 'success';
            } else {
                $msg = 'Error: ' . $stmt->error;
                $msg_type = 'danger';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['user_id'] ?? 0);
        if ($id && $id !== $_SESSION['admin_id']) {
            $stmt = $conn->prepare('DELETE FROM admins WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $msg = 'Admin deleted.';
            $msg_type = 'success';
        }
    } elseif ($action === 'update_level') {
        $id = (int) ($_POST['user_id'] ?? 0);
        $level = $_POST['access_level'] ?? 'semi';
        if ($id && in_array($level, ['full','semi'], true)) {
            $stmt = $conn->prepare('UPDATE admins SET access_level = ? WHERE id = ?');
            $stmt->bind_param('si', $level, $id);
            $stmt->execute();
            $stmt->close();
            $msg = 'Access level updated.';
            $msg_type = 'success';
        }
    }
}

$admins = $conn->query('SELECT id, username, display_name, access_level, created_at FROM admins ORDER BY id');

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/templates/user_management.php';
require_once __DIR__ . '/includes/footer.php';
