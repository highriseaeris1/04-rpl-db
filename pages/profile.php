<?php
/**
 * profile.php - Edit profile page
 * @package DBDashboard
 */

$page_title   = 'Profile - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_once __DIR__ . '/../config/database.php';

require_admin();

$msg = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $display = trim($_POST['display_name'] ?? '');
    $pronouns = trim($_POST['pronouns'] ?? '');
    $about = trim($_POST['about'] ?? '');

    // Handle PFP - cropped base64 from canvas
    $pfp_b64 = $_SESSION['pfp_base64'] ?? '';
    $cropped = $_POST['pfp_cropped'] ?? '';
    if (!empty($cropped)) {
        // Accept data:image/jpeg;base64,... or data:image/png;base64,...
        if (preg_match('#^data:image/(jpeg|png|webp);base64,(.+)$#s', $cropped, $m)) {
            $raw_b64 = $m[2];
            $decoded = base64_decode($raw_b64, true);
            if ($decoded !== false && strlen($decoded) <= 2 * 1024 * 1024) {
                $pfp_b64 = $raw_b64;
            } else {
                $msg = 'Cropped image too large (max 2MB).';
                $msg_type = 'danger';
            }
        } else {
            $msg = 'Invalid image data.';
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

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../templates/profile_edit.php';
require_once __DIR__ . '/../includes/footer.php';
