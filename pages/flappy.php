<?php
/**
 * flappy.php - Flappy Bird mini-game page
 * @package DBDashboard
 */

$page_title   = 'Flappy Bird - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_admin();

require_once __DIR__ . '/../includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-joystick"></i></div>
    <h1>Flappy Bird</h1>
    <p class="subtitle">Click or press Space to fly!</p>
</div>

<div class="game-container">
    <div class="game-score">Score: <span id="score">0</span></div>
    <canvas id="game-canvas" class="game-canvas" width="400" height="500"></canvas>
    <div id="game-msg" class="text-muted text-sm">Click canvas to start</div>
</div>

<script>
<?php readfile(__DIR__ . '/../assets/js/flappy.js'); ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
