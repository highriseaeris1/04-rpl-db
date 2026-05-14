<?php
/**
 * generate_user.php - Public invite code redemption page
 *
 * No login required. Users enter an invite code to:
 * 1. Create a new user account in a sprint database (if code unused)
 * 2. View existing user details (if code already used)
 *
 * @package DBDashboard
 */

$page_title   = 'Generate User - DB Dashboard';
$show_sidebar = false;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/database_master.php';

// Handle form submission
$step    = 'input'; // input | create | result
$code_data = null;
$message = '';
$msg_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $code = trim($_POST['code'] ?? '');

    // Look up invite code
    $stmt = $conn->prepare('SELECT * FROM invite_codes WHERE code = ?');
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $code_data = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$code_data) {
        $message = 'Invalid invite code.';
        $msg_type = 'danger';
    } elseif ($code_data['used'] && isset($_POST['username'])) {
        // Trying to create user with already-used code
        $message = 'This code has already been used.';
        $msg_type = 'danger';
        $step = 'result';
    } elseif ($code_data['used']) {
        // Code used - show existing user info
        $step = 'result';
    } elseif (isset($_POST['username'])) {
        // Create user in sprint database
        $username = trim($_POST['username']);
        $password = $_POST['password'] ?? '';
        $nip      = trim($_POST['nip'] ?? '');
        $fullname = trim($_POST['fullname'] ?? '');

        // --- INPUT VALIDATION ---
        if (empty($username) || empty($password) || empty($nip) || empty($fullname)) {
            $message = 'All fields are required.';
            $msg_type = 'danger';
            $step = 'create';
        } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username) || strlen($username) > 50) {
            // Username: alphanumeric + underscore only, max 50 chars
            $message = 'Username must be alphanumeric (a-z, 0-9, _) and max 50 characters.';
            $msg_type = 'danger';
            $step = 'create';
        } elseif (!preg_match('/^[0-9]+$/', $nip) || strlen($nip) > 20) {
            // NIP: digits only, max 20 chars
            $message = 'NIP must be numeric and max 20 characters.';
            $msg_type = 'danger';
            $step = 'create';
        } elseif (strlen($fullname) > 100) {
            $message = 'Full name must be max 100 characters.';
            $msg_type = 'danger';
            $step = 'create';
        } elseif (strlen($password) < 4) {
            $message = 'Password must be at least 4 characters.';
            $msg_type = 'danger';
            $step = 'create';
        } else {
            $db_name = resolve_db_name($code_data['target_db']);
            if (!$db_name) {
                $message = 'Target database not found.';
                $msg_type = 'danger';
            } else {
                $master = get_master_connection($db_name);
                $hashed = md5($password); // Sprint DBs use MD5 (legacy requirement)

                // Insert into users table (prepared statement - safe from SQLi)
                $stmt = $master->prepare('INSERT INTO users (username, password, role) VALUES (?, ?, ?)');
                $role = $code_data['target_role'];
                $stmt->bind_param('sss', $username, $hashed, $role);

                if ($stmt->execute()) {
                    $user_id = $master->insert_id;
                    $stmt->close();

                    // Insert into pegawai table (default jabatan: 7=Staf)
                    $jabatan_id = 7;
                    $stmt2 = $master->prepare('INSERT INTO pegawai (nip, nama, id_jabatan, id_user) VALUES (?, ?, ?, ?)');
                    $stmt2->bind_param('ssii', $nip, $fullname, $jabatan_id, $user_id);
                    $stmt2->execute();
                    $stmt2->close();

                    // Mark invite code as used
                    $stmt3 = $conn->prepare(
                        'UPDATE invite_codes SET used = 1, used_by_username = ?, used_by_password = ?, used_by_nip = ?, used_by_name = ?, used_at = NOW() WHERE id = ?'
                    );
                    $stmt3->bind_param('ssssi', $username, $password, $nip, $fullname, $code_data['id']);
                    $stmt3->execute();
                    $stmt3->close();

                    // Refresh code_data
                    $stmt4 = $conn->prepare('SELECT * FROM invite_codes WHERE id = ?');
                    $stmt4->bind_param('i', $code_data['id']);
                    $stmt4->execute();
                    $code_data = $stmt4->get_result()->fetch_assoc();
                    $stmt4->close();

                    $message = 'User created successfully!';
                    $msg_type = 'success';
                    $step = 'result';
                } else {
                    // SECURITY: Do not expose raw DB error to user
                    error_log('generate_user insert error: ' . $stmt->error);
                    $message = 'Failed to create user. Username may already exist.';
                    $msg_type = 'danger';
                    $step = 'create';
                    $stmt->close();
                }
                $master->close();
            }
        }
    } else {
        // Code is valid and unused - show create form
        $step = 'create';
    }
}

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../templates/generate_user_form.php';
require_once __DIR__ . '/../includes/footer.php';
