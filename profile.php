<?php
/**
 * profile.php - Edit profile page
 * @package DBDashboard
 */

$page_title   = 'Profile - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/config/database.php';

require_admin();

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $display = trim($_POST['display_name'] ?? '');
    $pronouns = trim($_POST['pronouns'] ?? '');
    $about = trim($_POST['about'] ?? '');

    // Handle PFP - prefer cropped base64 from canvas, fallback to file upload
    $pfp_b64 = $_SESSION['pfp_base64'] ?? '';
    $cropped = $_POST['pfp_cropped'] ?? '';
    if (!empty($cropped) && strpos($cropped, 'data:image/') === 0) {
        // Extract base64 from data URI (data:image/png;base64,xxxx)
        $parts = explode(',', $cropped, 2);
        if (count($parts) === 2) {
            $decoded = base64_decode($parts[1], true);
            if ($decoded !== false && strlen($decoded) <= 2 * 1024 * 1024) {
                $pfp_b64 = $parts[1];
            } else {
                $msg = 'Cropped image too large (max 2MB).';
                $msg_type = 'danger';
            }
        }
    } elseif (!empty($_FILES['pfp']['tmp_name']) && $_FILES['pfp']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $type = mime_content_type($_FILES['pfp']['tmp_name']);
        if (in_array($type, $allowed, true) && $_FILES['pfp']['size'] <= 2 * 1024 * 1024) {
            $pfp_b64 = base64_encode(file_get_contents($_FILES['pfp']['tmp_name']));
        } else {
            $msg = 'Invalid image. Max 2MB, JPG/PNG/GIF/WebP only.';
            $msg_type = 'danger';
        }
    }

    if (!$msg) {
        $id = $_SESSION['admin_id'];
        $stmt = $conn->prepare('UPDATE admins SET display_name = ?, pronouns = ?, about = ?, pfp_base64 = ? WHERE id = ?');
        $stmt->bind_param('ssssi', $display, $pronouns, $about, $pfp_b64, $id);
        $stmt->execute();
        $stmt->close();

        // Update session
        $_SESSION['display_name'] = $display ?: $_SESSION['username'];
        $_SESSION['pfp_base64'] = $pfp_b64;

        $msg = 'Profile updated.';
        $msg_type = 'success';
    }
}

// Fetch current profile
$stmt = $conn->prepare('SELECT * FROM admins WHERE id = ?');
$stmt->bind_param('i', $_SESSION['admin_id']);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();

require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/templates/profile_edit.php';
require_once __DIR__ . '/includes/footer.php';
