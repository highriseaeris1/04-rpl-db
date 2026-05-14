<?php
/**
 * templates/dashboard_home.php - Dashboard home template
 *
 * Renders sprint database selector grid with status badges.
 * Disabled cards for offline sprint websites.
 *
 * @package DBDashboard
 */
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-grid-1x2-fill"></i></div>
    <h1>Sprint Databases</h1>
    <p class="subtitle">Select a database to manage</p>
</div>

<?php if (isset($_GET['error']) && $_GET['error'] === 'access_denied'): ?>
    <div class="alert alert-danger">
        <i class="bi bi-shield-x"></i> Access denied. Full access required for this action.
    </div>
<?php endif; ?>

<div class="section-label">
    <i class="bi bi-database"></i> Available Databases
</div>

<div class="dash-grid">
    <?php foreach ($sprint_cards as $i => $card): ?>
        <?php
            $is_online = ($card['status'] === 'online');
            $href = $is_online
                ? 'db_editor.php?db=' . urlencode($card['db_short'])
                : '#';
            $disabled_cls = $is_online ? '' : 'disabled';
        ?>
        <a href="<?= $href ?>"
           class="dash-card fade-in fade-d<?= $i + 1 ?> <?= $disabled_cls ?>"
           <?= $is_online ? '' : 'title="Sprint website is offline - database cannot be modified"' ?>>

            <div class="card-top">
                <div class="card-icon">
                    <i class="bi <?= e($card['icon']) ?>"></i>
                </div>
                <span class="card-label"><?= e($card['label']) ?></span>
            </div>

            <div class="card-body">
                <h3><?= e($card['title']) ?></h3>
                <p><?= e($card['desc']) ?></p>
            </div>

            <div class="flex-between">
                <span style="font-size:0.72rem;color:var(--overlay);font-family:monospace;">
                    <?= e($card['host']) ?>
                </span>
                <div class="status-badge status-<?= $card['status'] ?>">
                    <div class="status-dot"></div>
                    <?= $card['status'] ?>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
</div>
