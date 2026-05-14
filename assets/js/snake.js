// =============================================================
// Snake - Canvas-based mini-game
// Arrow keys / WASD to move. Click to start.
// =============================================================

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

    // Mobile swipe controls
    var touchStartX=0, touchStartY=0;
    canvas.addEventListener('touchstart', function(e) {
        var t=e.touches[0]; touchStartX=t.clientX; touchStartY=t.clientY;
    }, {passive:true});
    canvas.addEventListener('touchend', function(e) {
        var t=e.changedTouches[0];
        var dx=t.clientX-touchStartX, dy=t.clientY-touchStartY;
        if (Math.abs(dx)<15 && Math.abs(dy)<15) return; // tap, not swipe
        var d;
        if (Math.abs(dx)>Math.abs(dy)) { d=dx>0?{x:1,y:0}:{x:-1,y:0}; }
        else { d=dy>0?{x:0,y:1}:{x:0,y:-1}; }
        if (!(d.x===-dir.x && d.y===-dir.y)) nextDir=d;
    }, {passive:true});

    // On-screen d-pad for mobile
    var panel = document.getElementById('panel-snake');
    if (panel && 'ontouchstart' in window) {
        var dpad = document.createElement('div');
        dpad.className = 'snake-dpad';
        dpad.innerHTML = '<button data-dx="0" data-dy="-1"><i class="bi bi-caret-up-fill"></i></button>'
            + '<div class="snake-dpad-row">'
            + '<button data-dx="-1" data-dy="0"><i class="bi bi-caret-left-fill"></i></button>'
            + '<button data-dx="1" data-dy="0"><i class="bi bi-caret-right-fill"></i></button>'
            + '</div>'
            + '<button data-dx="0" data-dy="1"><i class="bi bi-caret-down-fill"></i></button>';
        panel.querySelector('.game-container').appendChild(dpad);
        dpad.querySelectorAll('button').forEach(function(btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                var d = {x:parseInt(btn.dataset.dx), y:parseInt(btn.dataset.dy)};
                if (state==='idle'||state==='dead') { init(); state='play'; document.getElementById('snake-msg').textContent=''; loopId=setInterval(tick, SPEED); }
                if (!(d.x===-dir.x && d.y===-dir.y)) nextDir=d;
            });
        });
    }

    init();
})();
