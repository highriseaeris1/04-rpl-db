<?php
/**
 * templates/invite_manage.php - Invite code management template
 * @package DBDashboard
 */
$db_labels = ['prod1' => 'Sprint 1', 'prod2' => 'Sprint 2', 'prod3' => 'Sprint 3'];
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-ticket-perforated-fill"></i></div>
    <h1>Invite Codes</h1>
    <p class="subtitle">Generate and manage invite codes</p>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<!-- Generate form -->
<div class="glass-card-sm mb-2">
    <h3 style="font-size:0.95rem;margin-bottom:0.75rem;"><i class="bi bi-plus-circle"></i> Generate New Code</h3>
    <form method="POST" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:flex-end;">
        <?= csrf_field() ?>
        <div class="form-group" style="margin:0;flex:1;min-width:140px;">
            <label class="form-label">Target Database</label>
            <select class="form-control" name="target_db" required>
                <option value="prod1">Sprint 1 (prod1)</option>
                <option value="prod2">Sprint 2 (prod2)</option>
                <option value="prod3">Sprint 3 (prod3)</option>
            </select>
        </div>
        <div class="form-group" style="margin:0;flex:1;min-width:140px;">
            <label class="form-label">User Role</label>
            <select class="form-control" name="target_role" required>
                <option value="Pegawai">Pegawai</option>
                <option value="Kades">Kades</option>
                <option value="Admin">Admin</option>
            </select>
        </div>
        <button type="submit" class="btn btn-success btn-sm">
            <i class="bi bi-plus"></i> Generate
        </button>
    </form>
</div>

<!-- Invite codes table -->
<div class="section-label"><i class="bi bi-list-ul"></i> All Codes</div>
<div class="table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Code</th>
                <th>Database</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created By</th>
                <th>Used By</th>
                <th>Created</th>
            </tr>
        </thead>
        <tbody>
            <?php while ($row = $codes->fetch_assoc()): ?>
                <tr>
                    <td><code style="color:var(--lavender);font-weight:600;"><?= e($row['code']) ?></code></td>
                    <td><?= e($db_labels[$row['target_db']] ?? $row['target_db']) ?></td>
                    <td><?= e($row['target_role']) ?></td>
                    <td>
                        <?php if ($row['used']): ?>
                            <span class="status-badge status-offline" style="font-size:0.7rem;">used</span>
                        <?php else: ?>
                            <span class="status-badge status-online" style="font-size:0.7rem;">available</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted"><?= e($row['creator'] ?? '-') ?></td>
                    <td><?= $row['used_by_username'] ? e($row['used_by_username']) : '<span class="text-muted">-</span>' ?></td>
                    <td class="text-sm text-muted"><?= e($row['created_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>
