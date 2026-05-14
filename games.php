<?php
/**
 * games.php - Minigames hub (single page, tab-based)
 *
 * Each game lives in its own JS file under assets/js/:
 *   - flappy.js  (Flappy Bird)
 *   - snake.js   (Snake)
 *   - memory.js  (Memory Cards)
 *   - reaction.js (Reaction Timer)
 *
 * @package DBDashboard
 */

$page_title   = 'Minigames - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/guard.php';
require_admin();

require_once __DIR__ . '/includes/header.php';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-controller"></i></div>
    <h1>Minigames</h1>
    <p class="subtitle">Take a break! Pick a game below.</p>
</div>

<!-- Game selector tabs -->
<div class="game-tabs" id="game-tabs">
    <button class="game-tab active" data-game="flappy"><i class="bi bi-twitter"></i> Flappy Bird</button>
    <button class="game-tab" data-game="snake"><i class="bi bi-bezier2"></i> Snake</button>
    <button class="game-tab" data-game="memory"><i class="bi bi-grid-3x3-gap-fill"></i> Memory</button>
    <button class="game-tab" data-game="reaction"><i class="bi bi-lightning-charge-fill"></i> Reaction</button>
</div>

<!-- ===== FLAPPY BIRD ===== -->
<div class="game-panel active" id="panel-flappy">
    <div class="game-container">
        <div class="game-score">Score: <span id="score">0</span></div>
        <canvas id="game-canvas" class="game-canvas" width="400" height="500"></canvas>
        <div id="game-msg" class="text-muted text-sm">Click canvas or press Space to start</div>
    </div>
</div>

<!-- ===== SNAKE ===== -->
<div class="game-panel" id="panel-snake">
    <div class="game-container">
        <div class="game-score">Score: <span id="snake-score">0</span></div>
        <canvas id="snake-canvas" class="game-canvas" width="400" height="400"></canvas>
        <div id="snake-msg" class="text-muted text-sm">Use Arrow Keys or WASD. Click to start</div>
    </div>
</div>

<!-- ===== MEMORY CARDS ===== -->
<div class="game-panel" id="panel-memory">
    <div class="game-container">
        <div class="game-score">Moves: <span id="memory-moves">0</span> &middot; Pairs: <span id="memory-pairs">0</span>/8</div>
        <div id="memory-grid" class="memory-grid"></div>
        <div id="memory-msg" class="text-muted text-sm">Click to reveal cards. Match all pairs!</div>
    </div>
</div>

<!-- ===== REACTION TIMER ===== -->
<div class="game-panel" id="panel-reaction">
    <div class="game-container">
        <div class="game-score">Best: <span id="reaction-best">---</span> ms</div>
        <div id="reaction-box" class="reaction-box">
            <div class="reaction-inner" id="reaction-inner">Click to start</div>
        </div>
        <div id="reaction-msg" class="text-muted text-sm">Test your reflexes! Click when the color changes to green.</div>
    </div>
</div>

<script>
// Tab switching
document.querySelectorAll('.game-tab').forEach(function(tab) {
    tab.addEventListener('click', function() {
        document.querySelectorAll('.game-tab').forEach(function(t) { t.classList.remove('active'); });
        document.querySelectorAll('.game-panel').forEach(function(p) { p.classList.remove('active'); });
        tab.classList.add('active');
        document.getElementById('panel-' + tab.dataset.game).classList.add('active');
    });
});

// --- Flappy Bird ---
<?php readfile(__DIR__ . '/assets/js/flappy.js'); ?>

// --- Snake ---
<?php readfile(__DIR__ . '/assets/js/snake.js'); ?>

// --- Memory Cards ---
<?php readfile(__DIR__ . '/assets/js/memory.js'); ?>

// --- Reaction Timer ---
<?php readfile(__DIR__ . '/assets/js/reaction.js'); ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
