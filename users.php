<?php
/**
 * users.php - Admin user management with clickable profiles
 *
 * - Full access: CRUD admins (cannot edit admins with equal 'full' privilege)
 * - Semi access: view-only list + click to see profiles
 *
 * @package DBDashboard
 */

$page_title   = 'Admin Users - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guard.php';
require_once __DIR__ . '/config/database.php';

require_admin();

$is_full = ($_SESSION['access_level'] === 'full');
$my_id   = $_SESSION['admin_id'];
$msg = '';
$msg_type = '';

// Handle CRUD (full access only)
if ($is_full && $_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $u = trim($_POST['username'] ?? '');
        $p = $_POST['password'] ?? '';
        $d = trim($_POST['display_name'] ?? '');
        $l = $_POST['access_level'] ?? 'semi';

        if (!preg_match('/^[a-zA-Z0-9_]+$/', $u) || strlen($u) > 50) {
            $msg = 'Username must be alphanumeric, max 50 chars.';
            $msg_type = 'danger';
        } elseif (strlen($p) < 6) {
            $msg = 'Password must be at least 6 characters.';
            $msg_type = 'danger';
        } elseif (!in_array($l, ['full', 'semi'], true)) {
            $msg = 'Invalid access level.';
            $msg_type = 'danger';
        } else {
            $h = password_hash($p, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('INSERT INTO admins (username, password_hash, display_name, access_level) VALUES (?, ?, ?, ?)');
            $stmt->bind_param('ssss', $u, $h, $d, $l);
            if ($stmt->execute()) {
                $msg = 'Admin created.';
                $msg_type = 'success';
            } else {
                error_log('users.php create: ' . $stmt->error);
                $msg = 'Failed. Username may already exist.';
                $msg_type = 'danger';
            }
            $stmt->close();
        }
    } elseif ($action === 'delete') {
        $id = (int) ($_POST['user_id'] ?? 0);
        // Cannot delete self or other full-access admins
        $stmt = $conn->prepare('SELECT access_level FROM admins WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($id && $id !== $my_id && $target && $target['access_level'] !== 'full') {
            $stmt = $conn->prepare('DELETE FROM admins WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            $msg = 'Admin deleted.';
            $msg_type = 'success';
        } else {
            $msg = 'Cannot delete this admin.';
            $msg_type = 'danger';
        }
    } elseif ($action === 'update_level') {
        $id = (int) ($_POST['user_id'] ?? 0);
        $level = $_POST['access_level'] ?? 'semi';
        // Cannot change another full-access admin
        $stmt = $conn->prepare('SELECT access_level FROM admins WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($id && in_array($level, ['full','semi'], true) && ($id === $my_id || $target['access_level'] !== 'full')) {
            $stmt = $conn->prepare('UPDATE admins SET access_level = ? WHERE id = ?');
            $stmt->bind_param('si', $level, $id);
            $stmt->execute();
            $stmt->close();
            $msg = 'Access level updated.';
            $msg_type = 'success';
        }
    } elseif ($action === 'reset_password') {
        $id = (int) ($_POST['user_id'] ?? 0);
        $new_pw = $_POST['new_password'] ?? '';
        $stmt = $conn->prepare('SELECT access_level FROM admins WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $target = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($id && $target && $target['access_level'] === 'semi' && strlen($new_pw) >= 6) {
            $hash = password_hash($new_pw, PASSWORD_BCRYPT);
            $stmt = $conn->prepare('UPDATE admins SET password_hash = ? WHERE id = ?');
            $stmt->bind_param('si', $hash, $id);
            $stmt->execute();
            $stmt->close();
            $msg = 'Password reset successfully.';
            $msg_type = 'success';
        } else {
            $msg = 'Cannot reset password (min 6 chars, semi-access only).';
            $msg_type = 'danger';
        }
    }
}

// Fetch all admins
$admins = $conn->query('SELECT id, username, display_name, pronouns, about, access_level, pfp_base64, totp_enabled, created_at FROM admins ORDER BY id');
$admin_list = [];
while ($a = $admins->fetch_assoc()) {
    $admin_list[] = $a;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-people-fill"></i></div>
    <h1>Admin Users</h1>
    <p class="subtitle"><?= $is_full ? 'Manage admin accounts' : 'View admin accounts' ?></p>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<?php if ($is_full): ?>
<details class="glass-card-sm mb-2">
    <summary style="font-weight:600;font-size:0.8rem;"><i class="bi bi-person-plus"></i> Create Admin</summary>
    <form method="POST" class="mt-1">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:0.5rem;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" required pattern="[a-zA-Z0-9_]+" maxlength="50">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" required minlength="6">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Display Name</label>
                <input type="text" class="form-control" name="display_name" maxlength="100">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Access</label>
                <select class="form-control" name="access_level">
                    <option value="semi">Semi</option>
                    <option value="full">Full</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-success btn-sm mt-1"><i class="bi bi-plus"></i> Create</button>
    </form>
</details>
<?php endif; ?>

<!-- Admin cards grid -->
<div class="dash-grid">
    <?php foreach ($admin_list as $a):
        $has_pic = !empty($a['pfp_base64']);
        $can_edit = $is_full && ($a['access_level'] !== 'full' || $a['id'] == $my_id);
    ?>
    <div class="dash-card" style="cursor:pointer;" onclick="showAdmin(<?= $a['id'] ?>)">
        <div class="card-top">
            <?php if ($has_pic):
                $card_mime = (strpos($a['pfp_base64'], '/9j') === 0) ? 'image/jpeg' : 'image/png';
            ?>
                <img src="data:<?= $card_mime ?>;base64,<?= $a['pfp_base64'] ?>" style="width:36px;height:36px;border-radius:50%;object-fit:cover;border:2px solid var(--glass);">
            <?php else: ?>
                <div style="width:36px;height:36px;border-radius:50%;background:var(--surface-1);border:2px solid var(--glass);display:flex;align-items:center;justify-content:center;color:var(--overlay);font-size:1.1rem;">
                    <i class="bi bi-person-fill"></i>
                </div>
            <?php endif; ?>
            <span class="status-badge <?= $a['access_level'] === 'full' ? 'status-online' : 'status-offline' ?>" style="font-size:0.6rem;">
                <div class="status-dot"></div><?= e($a['access_level']) ?>
            </span>
        </div>
        <div class="card-body">
            <h3><?= e($a['display_name'] ?: $a['username']) ?></h3>
            <p>@<?= e($a['username']) ?><?= $a['pronouns'] ? ' &middot; ' . e($a['pronouns']) : '' ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Admin detail modal -->
<div class="modal-backdrop" id="admin-modal">
    <div class="modal-box" id="admin-modal-content"></div>
</div>

<!-- PFP fullscreen lightbox -->
<div id="pfp-lightbox" style="position:fixed;inset:0;background:rgba(0,0,0,0.85);backdrop-filter:blur(8px);z-index:1080;display:none;align-items:center;justify-content:center;cursor:pointer;" onclick="this.style.display='none'">
    <img id="pfp-lightbox-img" style="max-width:90vw;max-height:90vh;border-radius:50%;border:3px solid var(--glass);box-shadow:0 0 60px rgba(0,0,0,0.5);">
</div>

<script>
var admins = <?= json_encode(array_map(function($a) {
    return [
        'id' => (int)$a['id'],
        'username' => $a['username'],
        'display_name' => $a['display_name'] ?: $a['username'],
        'pronouns' => $a['pronouns'] ?? '',
        'about' => $a['about'] ?? '',
        'access_level' => $a['access_level'],
        'totp_enabled' => (bool)$a['totp_enabled'],
        'created_at' => $a['created_at'],
        'has_pfp' => !empty($a['pfp_base64']),
        'pfp' => !empty($a['pfp_base64']) ? 'data:' . ((strpos($a['pfp_base64'], '/9j') === 0) ? 'image/jpeg' : 'image/png') . ';base64,' . $a['pfp_base64'] : ''
    ];
}, $admin_list), JSON_HEX_TAG) ?>;

var isFull = <?= $is_full ? 'true' : 'false' ?>;
var myId = <?= (int)$my_id ?>;
var csrfField = '<?= csrf_field() ?>';

function showAdmin(id) {
    id = parseInt(id);
    var a = null;
    for (var i = 0; i < admins.length; i++) {
        if (admins[i].id == id) { a = admins[i]; break; }
    }
    if (!a) return;

    // full-access can edit semi admins (not other full admins, not self)
    var canEdit = isFull && a.access_level === 'semi' && a.id !== myId;

    var pfpHtml = a.has_pfp
        ? '<img src="' + a.pfp + '" class="pfp-large" style="cursor:pointer;" onclick="showPfpFull(\'' + a.pfp.replace(/'/g, "\\'") + '\')" title="Click to view full">'
        : '<div class="pfp-large" style="display:flex;align-items:center;justify-content:center;background:var(--surface-1);color:var(--overlay);font-size:2rem;"><i class="bi bi-person-fill"></i></div>';

    var html = '<div class="text-center">' + pfpHtml + '</div>'
        + '<h2 style="text-align:center;font-size:1.1rem;margin:0.5rem 0 0.2rem;">' + esc(a.display_name) + '</h2>'
        + '<p class="text-center text-muted text-sm">@' + esc(a.username)
        + (a.pronouns ? ' &middot; ' + esc(a.pronouns) : '') + '</p>';

    if (a.about) {
        html += '<p class="text-sm" style="margin:0.75rem 0;padding:0.5rem;background:var(--surface-1);border-radius:var(--radius-sm);">' + esc(a.about) + '</p>';
    }

    html += '<div style="margin:0.75rem 0;">';
    html += '<div class="invite-detail"><span class="label">Access</span><span class="value">' + esc(a.access_level) + '</span></div>';
    html += '<div class="invite-detail"><span class="label">2FA</span><span class="value">' + (a.totp_enabled ? '<span style="color:var(--green);">Enabled</span>' : '<span style="color:var(--red);">Disabled</span>') + '</span></div>';
    html += '<div class="invite-detail"><span class="label">Joined</span><span class="value text-sm">' + esc(a.created_at) + '</span></div>';
    html += '</div>';

    if (canEdit) {
        html += '<div class="section-label">Admin Actions</div>';
        // Toggle access level
        html += '<div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-bottom:0.5rem;">';
        html += '<form method="POST" style="display:inline;">' + csrfField + '<input type="hidden" name="action" value="update_level"><input type="hidden" name="user_id" value="' + a.id + '"><input type="hidden" name="access_level" value="full"><button class="btn btn-warning btn-sm"><i class="bi bi-arrow-up-circle"></i> Promote to Full</button></form>';
        html += '<form method="POST" style="display:inline;" onsubmit="return confirm(\'Delete ' + esc(a.username) + '?\');"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="' + a.id + '">' + csrfField + '<button class="btn btn-danger btn-sm"><i class="bi bi-trash"></i> Delete</button></form>';
        html += '</div>';
        // Reset password
        html += '<form method="POST" style="margin-top:0.5rem;">' + csrfField + '<input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="' + a.id + '">';
        html += '<div class="form-group"><label class="form-label">Reset Password</label><input type="password" class="form-control" name="new_password" placeholder="New password" minlength="6" required style="max-width:250px;"></div>';
        html += '<button class="btn btn-primary btn-sm"><i class="bi bi-key"></i> Reset Password</button></form>';
    }

    html += '<div class="text-center mt-2"><button class="btn btn-ghost btn-sm" onclick="closeAdmin()"><i class="bi bi-x-lg"></i> Close</button></div>';

    document.getElementById('admin-modal-content').innerHTML = html;
    document.getElementById('admin-modal').classList.add('show');
}

function closeAdmin() { document.getElementById('admin-modal').classList.remove('show'); }
document.getElementById('admin-modal').addEventListener('click', function(e) { if (e.target === this) closeAdmin(); });

function esc(s) { var d = document.createElement('div'); d.textContent = s || ''; return d.innerHTML; }

function showPfpFull(src) {
    var lb = document.getElementById('pfp-lightbox');
    document.getElementById('pfp-lightbox-img').src = src;
    lb.style.display = 'flex';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

