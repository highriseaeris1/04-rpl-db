<?php
/**
 * templates/user_management.php - Admin user list + CRUD UI
 * @package DBDashboard
 */
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-people-fill"></i></div>
    <h1>Admin Users</h1>
    <p class="subtitle"><?= $is_full ? 'Manage dashboard admin accounts' : 'View dashboard admin accounts (read-only)' ?></p>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<?php if ($is_full): ?>
<!-- Create admin form -->
<details class="glass-card-sm mb-2">
    <summary style="cursor:pointer;font-weight:600;font-size:0.85rem;">
        <i class="bi bi-person-plus"></i> Create Admin
    </summary>
    <form method="POST" class="mt-1">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:0.5rem;">
            <div class="form-group" style="margin:0;">
                <label class="form-label">Username</label>
                <input type="text" class="form-control" name="username" required pattern="[a-zA-Z0-9_]+" maxlength="50">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Password</label>
                <input type="password" class="form-control" name="password" required>
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Display Name</label>
                <input type="text" class="form-control" name="display_name" maxlength="100">
            </div>
            <div class="form-group" style="margin:0;">
                <label class="form-label">Access Level</label>
                <select class="form-control" name="access_level">
                    <option value="semi">Semi (view only)</option>
                    <option value="full">Full (CRUD)</option>
                </select>
            </div>
        </div>
        <button type="submit" class="btn btn-success btn-sm mt-1"><i class="bi bi-plus"></i> Create</button>
    </form>
</details>
<?php endif; ?>

<!-- User list -->
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Display Name</th>
                <th>Access</th>
                <th>Created</th>
                <?php if ($is_full): ?><th>Actions</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php while ($a = $admins->fetch_assoc()): ?>
                <tr>
                    <td class="text-muted"><?= $a['id'] ?></td>
                    <td><strong><?= e($a['username']) ?></strong></td>
                    <td><?= e($a['display_name'] ?: '-') ?></td>
                    <td>
                        <span class="status-badge <?= $a['access_level'] === 'full' ? 'status-online' : 'status-offline' ?>" style="font-size:0.7rem;">
                            <?= e($a['access_level']) ?>
                        </span>
                    </td>
                    <td class="text-sm text-muted"><?= e($a['created_at']) ?></td>
                    <?php if ($is_full): ?>
                        <td>
                            <div class="gap-row">
                                <!-- Toggle access level -->
                                <form method="POST" style="display:inline;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_level">
                                    <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                                    <input type="hidden" name="access_level" value="<?= $a['access_level'] === 'full' ? 'semi' : 'full' ?>">
                                    <button type="submit" class="btn btn-warning btn-sm" title="Toggle access">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                </form>
                                <!-- Delete (not self) -->
                                <?php if ($a['id'] != $_SESSION['admin_id']): ?>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this admin?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="user_id" value="<?= $a['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
