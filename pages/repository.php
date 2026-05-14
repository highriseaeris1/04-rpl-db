<?php
/**
 * repository.php - Repository links page
 * @package DBDashboard
 */

$page_title   = 'Repository - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_admin();

$repos = [
    ['branch'=>'main',     'icon'=>'bi-github',  'desc'=>'Active development branch', 'color'=>'var(--green)'],
    ['branch'=>'sprint-1', 'icon'=>'bi-git',     'desc'=>'Sprint 1 release (stable)', 'color'=>'var(--blue)'],
    ['branch'=>'sprint-2', 'icon'=>'bi-git',     'desc'=>'Sprint 2 release (stable)', 'color'=>'var(--mauve)'],
    ['branch'=>'sprint-3', 'icon'=>'bi-git',     'desc'=>'Sprint 3 release (stable)', 'color'=>'var(--peach)'],
    ['branch'=>'legacy',   'icon'=>'bi-archive', 'desc'=>'Legacy codebase (archived)', 'color'=>'var(--overlay)'],
];

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-github"></i></div>
    <h1>Repository</h1>
    <p class="subtitle">Proyek-Rekayasa-Perangkat-Lunak branches</p>
</div>

<div class="dash-grid">
    <?php foreach ($repos as $r): ?>
        <a href="https://github.com/Noot002/Proyek-Rekayasa-Perangkat-Lunak/tree/<?= e($r['branch']) ?>"
           class="dash-card" target="_blank" rel="noopener">
            <div class="card-top">
                <i class="<?= $r['icon'] ?>" style="font-size:1.4rem;color:<?= $r['color'] ?>;"></i>
                <span class="status-badge status-online" style="font-size:0.6rem;"><div class="status-dot"></div>branch</span>
            </div>
            <div class="card-body">
                <h3><?= e($r['branch']) ?></h3>
                <p><?= e($r['desc']) ?></p>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
