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

        // Input validation
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $u) || strlen($u) > 50) {
            $msg = 'Username must be alphanumeric (a-z, 0-9, _), max 50 chars.';
            $msg_type = 'danger';
        } elseif (strlen($p) < 6) {
            $msg = 'Password must be at least 6 characters.';
            $msg_type = 'danger';
        } elseif (!in_array($l, ['full', 'semi'], true)) {
            $msg = 'Invalid access level.';
            $msg_type = 'danger';
        } elseif (strlen($d) > 100) {
            $msg = 'Display name max 100 characters.';
            $msg_type = 'danger';
        } else {
            $h = password_hash($p, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('INSERT INTO admins (username, password_hash, display_name, access_level) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $u, $h, $d, $l);
            if ($stmt->execute()) {
                $msg = 'Admin created.';
                $msg_type = 'success';
            } else {
                // Do not expose raw DB error
                error_log('users.php create error: ' . $stmt->error);
                $msg = 'Failed to create admin. Username may already exist.';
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
