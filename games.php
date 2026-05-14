<?php
/**
 * games.php - Minigames hub (single page, tab-based)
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

// ===================== FLAPPY BIRD =====================
<?php readfile(__DIR__ . '/assets/js/flappy.js'); ?>

// ===================== SNAKE =====================
(function() {
    var canvas = document.getElementById('snake-canvas');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var W = canvas.width, H = canvas.height;
    var CELL = 20;
    var COLS = W / CELL, ROWS = H / CELL;
    var snake, dir, nextDir, food, score, state, loopId;
    var SPEED = 120; // ms per tick

    function init() {
        snake = [{x:10,y:10},{x:9,y:10},{x:8,y:10}];
        dir = {x:1,y:0}; nextDir = {x:1,y:0};
        score = 0; state = 'idle';
        spawnFood();
        document.getElementById('snake-score').textContent = '0';
        document.getElementById('snake-msg').textContent = 'Use Arrow Keys or WASD. Click to start';
        draw();
    }

    function spawnFood() {
        do {
            food = {x: Math.floor(Math.random()*COLS), y: Math.floor(Math.random()*ROWS)};
        } while (snake.some(function(s){return s.x===food.x&&s.y===food.y;}));
    }

    function draw() {
        ctx.fillStyle = '#1e1e2e';
        ctx.fillRect(0,0,W,H);
        // Grid lines
        ctx.strokeStyle = 'rgba(255,255,255,0.03)';
        for (var i=0;i<COLS;i++) { ctx.beginPath(); ctx.moveTo(i*CELL,0); ctx.lineTo(i*CELL,H); ctx.stroke(); }
        for (var j=0;j<ROWS;j++) { ctx.beginPath(); ctx.moveTo(0,j*CELL); ctx.lineTo(W,j*CELL); ctx.stroke(); }
        // Food
        ctx.fillStyle = '#f38ba8';
        ctx.beginPath();
        ctx.arc(food.x*CELL+CELL/2, food.y*CELL+CELL/2, CELL/2-2, 0, Math.PI*2);
        ctx.fill();
        // Snake
        snake.forEach(function(s,i) {
            ctx.fillStyle = i===0 ? '#cba6f7' : '#b4befe';
            ctx.beginPath();
            ctx.roundRect(s.x*CELL+1, s.y*CELL+1, CELL-2, CELL-2, 4);
            ctx.fill();
        });
        // Idle/dead text
        if (state==='idle') { ctx.fillStyle='#cdd6f4'; ctx.font='16px Outfit'; ctx.textAlign='center'; ctx.fillText('Click to Start',W/2,H/2+50); }
        if (state==='dead') {
            ctx.fillStyle='rgba(0,0,0,0.5)'; ctx.fillRect(0,0,W,H);
            ctx.fillStyle='#f38ba8'; ctx.font='bold 28px Outfit'; ctx.textAlign='center'; ctx.fillText('Game Over',W/2,H/2-15);
            ctx.fillStyle='#cdd6f4'; ctx.font='16px Outfit'; ctx.fillText('Score: '+score,W/2,H/2+15); ctx.fillText('Click to restart',W/2,H/2+40);
        }
    }

    function tick() {
        if (state!=='play') return;
        dir = nextDir;
        var head = {x:snake[0].x+dir.x, y:snake[0].y+dir.y};
        // Walls
        if (head.x<0||head.x>=COLS||head.y<0||head.y>=ROWS) { state='dead'; clearInterval(loopId); draw(); document.getElementById('snake-msg').textContent='Game Over! Click to restart.'; return; }
        // Self
        if (snake.some(function(s){return s.x===head.x&&s.y===head.y;})) { state='dead'; clearInterval(loopId); draw(); document.getElementById('snake-msg').textContent='Game Over! Click to restart.'; return; }
        snake.unshift(head);
        if (head.x===food.x && head.y===food.y) {
            score++; document.getElementById('snake-score').textContent = score;
            spawnFood();
        } else { snake.pop(); }
        draw();
    }

    canvas.addEventListener('click', function() {
        if (state==='idle'||state==='dead') { init(); state='play'; document.getElementById('snake-msg').textContent=''; loopId=setInterval(tick, SPEED); }
    });
    document.addEventListener('keydown', function(e) {
        var map = {'ArrowUp':{x:0,y:-1},'ArrowDown':{x:0,y:1},'ArrowLeft':{x:-1,y:0},'ArrowRight':{x:1,y:0},
                   'KeyW':{x:0,y:-1},'KeyS':{x:0,y:1},'KeyA':{x:-1,y:0},'KeyD':{x:1,y:0}};
        var d = map[e.code];
        if (d && !(d.x===-dir.x && d.y===-dir.y)) { nextDir=d; e.preventDefault(); }
    });
    init();
})();

// ===================== MEMORY CARDS =====================
(function() {
    var ICONS = ['bi-heart-fill','bi-star-fill','bi-lightning-fill','bi-moon-fill','bi-sun-fill','bi-cloud-fill','bi-gem','bi-fire'];
    var cards, flipped, matched, moves, locked;
    var grid = document.getElementById('memory-grid');
    if (!grid) return;

    function init() {
        var pairs = ICONS.concat(ICONS);
        // Shuffle (Fisher-Yates)
        for (var i=pairs.length-1;i>0;i--) { var j=Math.floor(Math.random()*(i+1)); var t=pairs[i]; pairs[i]=pairs[j]; pairs[j]=t; }
        cards=pairs; flipped=[]; matched=[]; moves=0; locked=false;
        document.getElementById('memory-moves').textContent='0';
        document.getElementById('memory-pairs').textContent='0';
        document.getElementById('memory-msg').textContent='Click to reveal cards. Match all pairs!';
        render();
    }

    function render() {
        grid.innerHTML = '';
        cards.forEach(function(icon, idx) {
            var card = document.createElement('div');
            card.className = 'memory-card' + (flipped.indexOf(idx)!==-1||matched.indexOf(idx)!==-1 ? ' flipped' : '');
            if (matched.indexOf(idx)!==-1) card.classList.add('matched');
            card.dataset.idx = idx;
            card.innerHTML = '<div class="memory-card-inner"><div class="memory-card-front"><i class="bi bi-question-lg"></i></div><div class="memory-card-back"><i class="bi '+icon+'"></i></div></div>';
            card.addEventListener('click', function() { flipCard(idx); });
            grid.appendChild(card);
        });
    }

    function flipCard(idx) {
        if (locked || flipped.indexOf(idx)!==-1 || matched.indexOf(idx)!==-1) return;
        flipped.push(idx);
        render();
        if (flipped.length===2) {
            moves++; document.getElementById('memory-moves').textContent=moves;
            locked=true;
            var a=flipped[0], b=flipped[1];
            if (cards[a]===cards[b]) {
                matched.push(a,b); flipped=[];
                document.getElementById('memory-pairs').textContent=matched.length/2;
                locked=false; render();
                if (matched.length===cards.length) { document.getElementById('memory-msg').textContent='🎉 You won in '+moves+' moves! Click any card to play again.'; locked=false; grid.addEventListener('click', function restart(){ grid.removeEventListener('click',restart); init(); }, {once:true}); }
            } else {
                setTimeout(function(){ flipped=[]; locked=false; render(); }, 800);
            }
        }
    }
    init();
})();

// ===================== REACTION TIMER =====================
(function() {
    var box = document.getElementById('reaction-box');
    var inner = document.getElementById('reaction-inner');
    if (!box) return;
    var state='idle', timer=null, startTime=0, best=Infinity;

    box.addEventListener('click', function() {
        if (state==='idle') {
            state='waiting'; inner.textContent='Wait for green...';
            inner.style.background='var(--red)'; inner.style.color='#fff';
            var delay = 1500 + Math.random()*3000;
            timer = setTimeout(function() {
                state='ready'; inner.textContent='CLICK NOW!';
                inner.style.background='var(--green)'; inner.style.color='#11111b';
                startTime = performance.now();
            }, delay);
        } else if (state==='waiting') {
            clearTimeout(timer); state='idle';
            inner.textContent='Too early! Click to retry.';
            inner.style.background='var(--surface-1)'; inner.style.color='var(--text)';
        } else if (state==='ready') {
            var elapsed = Math.round(performance.now()-startTime);
            if (elapsed<best) { best=elapsed; document.getElementById('reaction-best').textContent=best; }
            inner.textContent=elapsed+' ms'; inner.style.background='var(--surface-1)'; inner.style.color='var(--lavender)';
            document.getElementById('reaction-msg').textContent='Your time: '+elapsed+'ms. Best: '+best+'ms. Click to go again!';
            state='idle';
        }
    });
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
