// =============================================================
// Flappy Bird - Canvas-based mini-game
// Catppuccin-themed colors. Click or Space to flap.
// =============================================================

(function () {
    var canvas = document.getElementById('game-canvas');
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var W = canvas.width;
    var H = canvas.height;

    // Catppuccin colors
    var BG      = '#1e1e2e';
    var BIRD    = '#cba6f7'; // mauve
    var PIPE    = '#a6e3a1'; // green
    var PIPE_D  = '#40a02b'; // darker green
    var TEXT_C  = '#cdd6f4';
    var GROUND  = '#313244';

    // Game state
    var bird = { x: 80, y: H / 2, w: 24, h: 18, vy: 0 };
    var gravity  = 0.35;
    var flapPow  = -6.5;
    var pipes    = [];
    var pipeW    = 48;
    var gap      = 135;
    var pipeFreq = 90; // frames between pipes
    var frame    = 0;
    var score    = 0;
    var state    = 'idle'; // idle | play | dead
    var groundY  = H - 30;
    var speed    = 2.8;
    var lastTime = 0;
    var accumulator = 0;
    var FIXED_DT = 1000 / 60;

    // Create a new pipe pair
    function spawnPipe() {
        var minTop = 60;
        var maxTop = groundY - gap - 60;
        var topH = minTop + Math.random() * (maxTop - minTop);
        pipes.push({
            x: W,
            topH: topH,
            scored: false
        });
    }

    // Draw rounded rectangle
    function roundRect(x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.lineTo(x + w - r, y);
        ctx.quadraticCurveTo(x + w, y, x + w, y + r);
        ctx.lineTo(x + w, y + h - r);
        ctx.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
        ctx.lineTo(x + r, y + h);
        ctx.quadraticCurveTo(x, y + h, x, y + h - r);
        ctx.lineTo(x, y + r);
        ctx.quadraticCurveTo(x, y, x + r, y);
        ctx.closePath();
        ctx.fill();
    }

    function draw() {
        // Background
        ctx.fillStyle = BG;
        ctx.fillRect(0, 0, W, H);

        // Ground
        ctx.fillStyle = GROUND;
        ctx.fillRect(0, groundY, W, H - groundY);

        // Pipes
        pipes.forEach(function (p) {
            // Top pipe
            ctx.fillStyle = PIPE;
            roundRect(p.x, 0, pipeW, p.topH, 6);
            ctx.fillStyle = PIPE_D;
            ctx.fillRect(p.x + 4, 0, pipeW - 8, p.topH - 4);

            // Bottom pipe
            var botY = p.topH + gap;
            ctx.fillStyle = PIPE;
            roundRect(p.x, botY, pipeW, groundY - botY, 6);
            ctx.fillStyle = PIPE_D;
            ctx.fillRect(p.x + 4, botY + 4, pipeW - 8, groundY - botY - 4);
        });

        // Bird (circle with wing)
        ctx.fillStyle = BIRD;
        ctx.beginPath();
        ctx.ellipse(bird.x, bird.y, bird.w / 2, bird.h / 2, 0, 0, Math.PI * 2);
        ctx.fill();
        // Eye
        ctx.fillStyle = '#11111b';
        ctx.beginPath();
        ctx.arc(bird.x + 6, bird.y - 3, 3, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = '#fff';
        ctx.beginPath();
        ctx.arc(bird.x + 7, bird.y - 4, 1.5, 0, Math.PI * 2);
        ctx.fill();

        // Score (in-game)
        if (state === 'play' || state === 'dead') {
            ctx.fillStyle = TEXT_C;
            ctx.font = 'bold 28px Outfit, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText(score, W / 2, 50);
        }

        // Idle text
        if (state === 'idle') {
            ctx.fillStyle = TEXT_C;
            ctx.font = '16px Outfit, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Click to Start', W / 2, H / 2 + 50);
        }

        // Game over
        if (state === 'dead') {
            ctx.fillStyle = 'rgba(0,0,0,0.5)';
            ctx.fillRect(0, 0, W, H);
            ctx.fillStyle = '#f38ba8';
            ctx.font = 'bold 32px Outfit, sans-serif';
            ctx.textAlign = 'center';
            ctx.fillText('Game Over', W / 2, H / 2 - 20);
            ctx.fillStyle = TEXT_C;
            ctx.font = '16px Outfit, sans-serif';
            ctx.fillText('Score: ' + score, W / 2, H / 2 + 15);
            ctx.fillText('Click to restart', W / 2, H / 2 + 45);
        }
    }

    function update() {
        if (state !== 'play') return;

        // Bird physics
        bird.vy += gravity;
        bird.y += bird.vy;

        // Spawn pipes
        frame++;
        if (frame % pipeFreq === 0) spawnPipe();

        // Move pipes
        pipes.forEach(function (p) {
            p.x -= speed;
            // Score check
            if (!p.scored && p.x + pipeW < bird.x) {
                p.scored = true;
                score++;
                document.getElementById('score').textContent = score;
            }
        });

        // Remove off-screen pipes
        pipes = pipes.filter(function (p) { return p.x + pipeW > -10; });

        // Collision: ground/ceiling
        if (bird.y + bird.h / 2 >= groundY || bird.y - bird.h / 2 <= 0) {
            die();
            return;
        }

        // Collision: pipes
        for (var i = 0; i < pipes.length; i++) {
            var p = pipes[i];
            if (bird.x + bird.w / 2 > p.x && bird.x - bird.w / 2 < p.x + pipeW) {
                if (bird.y - bird.h / 2 < p.topH || bird.y + bird.h / 2 > p.topH + gap) {
                    die();
                    return;
                }
            }
        }

        // Increase difficulty
        if (score > 0 && score % 5 === 0) {
            speed = 2.8 + (score / 5) * 0.3;
            if (gap > 110) gap = 135 - score * 0.8;
        }
    }

    function die() {
        state = 'dead';
        document.getElementById('game-msg').textContent = 'Game Over! Click to restart.';
    }

    function flap() {
        if (state === 'idle') {
            state = 'play';
            bird.vy = flapPow;
            frame = 0;
            document.getElementById('game-msg').textContent = '';
            return;
        }
        if (state === 'dead') {
            // Reset
            bird.y = H / 2;
            bird.vy = 0;
            pipes = [];
            score = 0;
            speed = 2.8;
            gap = 135;
            frame = 0;
            state = 'play';
            document.getElementById('score').textContent = '0';
            document.getElementById('game-msg').textContent = '';
            return;
        }
        if (state === 'play') {
            bird.vy = flapPow;
        }
    }

    // Input handlers
    canvas.addEventListener('click', flap);
    document.addEventListener('keydown', function (e) {
        if (e.code === 'Space') { e.preventDefault(); flap(); }
    });

    // Decoupled Game Loop (Fixed Timestep physics, Unlimited FPS rendering)
    function loop(ts) {
        if (!lastTime) lastTime = ts;
        var dt = ts - lastTime;
        lastTime = ts;

        if (dt > 250) dt = 250; // Prevent spiral of death if tab inactive

        accumulator += dt;
        while (accumulator >= FIXED_DT) {
            update();
            accumulator -= FIXED_DT;
        }
        draw();
        requestAnimationFrame(loop);
    }

    // Initial draw
    draw();
    requestAnimationFrame(loop);
})();
