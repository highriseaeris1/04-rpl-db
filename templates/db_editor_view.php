<?php
/**
 * templates/db_editor_view.php - Database editor UI
 *
 * Table selector, data grid with inline editing,
 * add row form, delete buttons, and reset database button.
 * AJAX polling for real-time multi-user sync.
 *
 * Variables from db_editor.php:
 *   $db_short, $db_name, $tables, $selected_table, $columns, $rows
 *
 * @package DBDashboard
 */

// Find primary key column name
$pk_col = '';
foreach ($columns as $col) {
    if ($col['Key'] === 'PRI') {
        $pk_col = $col['Field'];
        break;
    }
}
?>

<div class="flex-between mb-2">
    <div class="hero" style="text-align:left;margin:0;">
        <h1 class="hero-title" style="font-size:1.3rem;"><?= e($db_name) ?></h1>
        <p class="subtitle text-sm">Database Editor</p>
    </div>
    <div class="gap-row">
        <a href="dashboard.php" class="btn btn-ghost btn-sm">
            <i class="bi bi-arrow-left"></i> Back
        </a>
        <button class="btn btn-danger btn-sm" onclick="showResetModal()">
            <i class="bi bi-arrow-clockwise"></i> Reset DB
        </button>
    </div>
</div>

<!-- Table selector -->
<div class="section-label"><i class="bi bi-table"></i> Tables</div>
<div class="gap-row mb-2" style="flex-wrap:wrap;">
    <?php foreach ($tables as $t): ?>
        <a href="db_editor.php?db=<?= urlencode($db_short) ?>&table=<?= urlencode($t) ?>"
           class="btn <?= $t === $selected_table ? 'btn-primary' : 'btn-ghost' ?> btn-sm">
            <?= e($t) ?>
        </a>
    <?php endforeach; ?>
</div>

<?php if ($selected_table && !empty($columns)): ?>

<!-- Add row form -->
<details class="glass-card-sm mb-2">
    <summary style="cursor:pointer;font-weight:600;font-size:0.85rem;">
        <i class="bi bi-plus-circle"></i> Add Row
    </summary>
    <form id="add-row-form" class="mt-1" onsubmit="return submitAddRow(event)">
        <input type="hidden" name="db" value="<?= e($db_short) ?>">
        <input type="hidden" name="table" value="<?= e($selected_table) ?>">
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:0.5rem;">
            <?php foreach ($columns as $col): ?>
                <?php if ($col['Extra'] === 'auto_increment') continue; ?>
                <div class="form-group" style="margin:0;">
                    <label class="form-label"><?= e($col['Field']) ?></label>
                    <input type="text" class="form-control" name="col_<?= e($col['Field']) ?>"
                           placeholder="<?= e($col['Type']) ?>"
                           <?= $col['Null'] === 'NO' && $col['Default'] === null ? 'required' : '' ?>>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="submit" class="btn btn-success btn-sm mt-1">
            <i class="bi bi-plus"></i> Insert
        </button>
        <span id="add-status" class="text-sm" style="margin-left:0.5rem;"></span>
    </form>
</details>

<!-- Data table -->
<div class="table-wrap">
    <table class="data-table" id="data-table">
        <thead>
            <tr>
                <?php foreach ($columns as $col): ?>
                    <th><?= e($col['Field']) ?></th>
                <?php endforeach; ?>
                <th style="width:100px;">Actions</th>
            </tr>
        </thead>
        <tbody id="table-body">
            <?php if (empty($rows)): ?>
                <tr><td colspan="<?= count($columns) + 1 ?>" class="text-center text-muted" style="padding:2rem;">
                    No data found.
                </td></tr>
            <?php else: ?>
                <?php foreach ($rows as $row): ?>
                    <tr data-pk="<?= e($row[$pk_col] ?? '') ?>" id="row-<?= e($row[$pk_col] ?? '') ?>">
                        <?php foreach ($columns as $col): ?>
                            <td>
                                <?php if ($col['Extra'] === 'auto_increment'): ?>
                                    <span class="text-muted"><?= e($row[$col['Field']] ?? '') ?></span>
                                <?php else: ?>
                                    <input type="text" class="cell-edit"
                                           name="<?= e($col['Field']) ?>"
                                           value="<?= e($row[$col['Field']] ?? '') ?>"
                                           data-original="<?= e($row[$col['Field']] ?? '') ?>">
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>
                        <td>
                            <div class="gap-row">
                                <button class="btn btn-primary btn-sm" onclick="saveRow(this)" title="Save">
                                    <i class="bi bi-check"></i>
                                </button>
                                <button class="btn btn-danger btn-sm" onclick="deleteRow(this)" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Row count -->
<div class="text-sm text-muted mt-1">
    <?= count($rows) ?> row(s) loaded &middot;
    <span id="sync-status">Synced</span>
</div>

<?php endif; ?>

<!-- Reset modal -->
<div class="modal-backdrop" id="reset-modal">
    <div class="modal-box">
        <div class="modal-title" style="color:var(--red);">
            <i class="bi bi-exclamation-triangle"></i> Reset Database
        </div>
        <p class="text-sm">This will <strong>DROP ALL TABLES</strong> in <code><?= e($db_name) ?></code> and recreate them from the schema template. All data will be lost.</p>
        <p class="text-sm mt-1">Type <code>RESET</code> to confirm:</p>
        <input type="text" class="form-control mt-1" id="reset-confirm" placeholder="Type RESET">
        <div class="modal-actions">
            <button class="btn btn-ghost" onclick="hideResetModal()">Cancel</button>
            <button class="btn btn-danger" onclick="executeReset()">Reset Database</button>
        </div>
    </div>
</div>

<script>
// Configuration
var DB_SHORT = '<?= e($db_short) ?>';
var TABLE    = '<?= e($selected_table) ?>';
var PK_COL   = '<?= e($pk_col) ?>';
var CSRF     = '<?= csrf_token() ?>';
var lastPoll = Math.floor(Date.now() / 1000);

// --- CRUD Operations ---

function saveRow(btn) {
    var tr = btn.closest('tr');
    var pk = tr.dataset.pk;
    var data = new FormData();
    data.append('csrf_token', CSRF);
    data.append('action', 'update');
    data.append('db', DB_SHORT);
    data.append('table', TABLE);
    data.append('pk_col', PK_COL);
    data.append('pk_val', pk);

    tr.querySelectorAll('.cell-edit').forEach(function (inp) {
        data.append('col_' + inp.name, inp.value);
    });

    fetch('../api/table_edit.php', { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.ok) {
                tr.style.outline = '2px solid var(--green)';
                setTimeout(function () { tr.style.outline = ''; }, 1500);
                // Update original values
                tr.querySelectorAll('.cell-edit').forEach(function (inp) {
                    inp.dataset.original = inp.value;
                });
            } else {
                alert('Error: ' + (j.error || 'Unknown error'));
            }
        })
        .catch(function () { alert('Network error.'); });
}

function deleteRow(btn) {
    if (!confirm('Delete this row?')) return;
    var tr = btn.closest('tr');
    var pk = tr.dataset.pk;
    var data = new FormData();
    data.append('csrf_token', CSRF);
    data.append('action', 'delete');
    data.append('db', DB_SHORT);
    data.append('table', TABLE);
    data.append('pk_col', PK_COL);
    data.append('pk_val', pk);

    fetch('../api/table_edit.php', { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.ok) tr.remove();
            else alert('Error: ' + (j.error || 'Unknown error'));
        })
        .catch(function () { alert('Network error.'); });
}

function submitAddRow(e) {
    e.preventDefault();
    var form = document.getElementById('add-row-form');
    var data = new FormData(form);
    data.append('csrf_token', CSRF);
    data.append('action', 'insert');

    fetch('../api/table_edit.php', { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.ok) {
                document.getElementById('add-status').textContent = 'Inserted!';
                setTimeout(function () { location.reload(); }, 800);
            } else {
                document.getElementById('add-status').textContent = 'Error: ' + (j.error || 'Failed');
            }
        })
        .catch(function () {
            document.getElementById('add-status').textContent = 'Network error.';
        });
    return false;
}

// --- Reset Database ---
function showResetModal() { document.getElementById('reset-modal').classList.add('show'); }
function hideResetModal() { document.getElementById('reset-modal').classList.remove('show'); }
function executeReset() {
    if (document.getElementById('reset-confirm').value !== 'RESET') {
        alert('Please type RESET to confirm.');
        return;
    }
    var data = new FormData();
    data.append('csrf_token', CSRF);
    data.append('db', DB_SHORT);
    data.append('action', 'reset');

    fetch('../api/table_edit.php', { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.ok) {
                alert('Database reset successfully.');
                location.reload();
            } else {
                alert('Error: ' + (j.error || 'Reset failed'));
            }
        });
}

// --- Polling for real-time updates ---
function pollChanges() {
    var data = new FormData();
    data.append('csrf_token', CSRF);
    data.append('db', DB_SHORT);
    data.append('table', TABLE);
    data.append('since', lastPoll);

    fetch('../api/poll.php', { method: 'POST', body: data })
        .then(function (r) { return r.json(); })
        .then(function (j) {
            if (j.changes && j.changes.length > 0) {
                document.getElementById('sync-status').textContent = 'Changes detected - reloading...';
                setTimeout(function () { location.reload(); }, 1500);
            }
            lastPoll = j.server_time || lastPoll;
        })
        .catch(function () {});
}

// Poll every 3 seconds for multi-user sync
if (TABLE) setInterval(pollChanges, 3000);
</script>
