<?php
/**
 * games.php - Minigames hub (single page, tab-based)
 *
 * Each game lives in its own JS file under assets/js/:
 *   - flappy.js  (Flappy Bird)
 *   - snake.js   (Snake)
 *   - memory.js  (Memory Cards)
 *   - reaction.js (Reaction Timer)
 *   - spinwheel.js (Spinwheel)
 *   - rng.js     (Random Number Generator)
 *   - coinflip.js (Coin Flip)
 *
 * @package DBDashboard
 */

$page_title   = 'Minigames - DB Dashboard';
$show_sidebar = true;

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/guard.php';
require_admin();

require_once __DIR__ . '/../includes/header.php';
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
    <button class="game-tab" data-game="spinwheel"><i class="bi bi-pie-chart-fill"></i> Spinwheel</button>
    <button class="game-tab" data-game="rng"><i class="bi bi-123"></i> RNG</button>
    <button class="game-tab" data-game="coinflip"><i class="bi bi-coin"></i> Coin Flip</button>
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

<!-- ===== SPINWHEEL ===== -->
<div class="game-panel" id="panel-spinwheel">
    <div class="game-container">
        <canvas id="spinwheel-canvas" class="game-canvas" width="400" height="400" style="border-radius:50%; background:var(--surface-1); margin-bottom:1rem;"></canvas>
        <div class="form-group" style="max-width:300px; margin:0 auto 1rem auto;">
            <label class="form-label text-center">Options (Comma separated)</label>
            <input type="text" id="spinwheel-options" class="form-control text-center" value="Option 1, Option 2, Option 3">
        </div>
        <button id="spinwheel-btn" class="btn btn-primary" style="margin-bottom:1rem;"><i class="bi bi-play-fill"></i> Spin!</button>
        <div class="game-score">Result: <span id="spinwheel-result">---</span></div>
    </div>
</div>

<!-- ===== RNG ===== -->
<div class="game-panel" id="panel-rng">
    <div class="game-container">
        <div class="rng-box glass-card-sm" style="max-width:300px; margin:0 auto 1rem auto; padding:2rem;">
            <div id="rng-result" style="font-size:3rem; font-weight:700; color:var(--lavender); margin-bottom:1rem; font-family:monospace; text-align:center;">---</div>
            <div class="gap-row mb-2">
                <div class="form-group" style="flex:1; margin:0;">
                    <label class="form-label text-center">Min</label>
                    <input type="number" id="rng-min" class="form-control text-center" value="1">
                </div>
                <div class="form-group" style="flex:1; margin:0;">
                    <label class="form-label text-center">Max</label>
                    <input type="number" id="rng-max" class="form-control text-center" value="100">
                </div>
            </div>
            <button id="rng-btn" class="btn btn-primary" style="width:100%;"><i class="bi bi-shuffle"></i> Generate</button>
        </div>
    </div>
</div>

<!-- ===== COIN FLIP ===== -->
<div class="game-panel" id="panel-coinflip">
    <div class="game-container">
        <div class="coin-scene">
            <div id="coin" class="coin">
                <div class="coin-face coin-front"><i class="bi bi-currency-bitcoin"></i><br>HEADS</div>
                <div class="coin-face coin-back"><i class="bi bi-shield-fill"></i><br>TAILS</div>
            </div>
        </div>
        <button id="coinflip-btn" class="btn btn-primary mt-3"><i class="bi bi-arrow-repeat"></i> Flip Coin</button>
        <div class="game-score mt-2">Result: <span id="coinflip-result">---</span></div>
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
<?php readfile(__DIR__ . '/../assets/js/flappy.js'); ?>

// --- Snake ---
<?php readfile(__DIR__ . '/../assets/js/snake.js'); ?>

// --- Memory Cards ---
<?php readfile(__DIR__ . '/../assets/js/memory.js'); ?>

// --- Reaction Timer ---
<?php readfile(__DIR__ . '/../assets/js/reaction.js'); ?>

// --- Spinwheel ---
<?php readfile(__DIR__ . '/../assets/js/spinwheel.js'); ?>

// --- RNG ---
<?php readfile(__DIR__ . '/../assets/js/rng.js'); ?>

// --- Coin Flip ---
<?php readfile(__DIR__ . '/../assets/js/coinflip.js'); ?>
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
