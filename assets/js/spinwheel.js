(function() {
    var canvas = document.getElementById('spinwheel-canvas');
    var btn = document.getElementById('spinwheel-btn');
    var inp = document.getElementById('spinwheel-options');
    var res = document.getElementById('spinwheel-result');
    
    if (!canvas) return;
    var ctx = canvas.getContext('2d');
    var W = canvas.width, H = canvas.height;
    var centerX = W/2, centerY = H/2;
    var radius = Math.min(W, H)/2 - 10;
    
    var options = [];
    var currentAngle = 0;
    var isSpinning = false;
    var spinVel = 0;

    // Catppuccin color palette
    var colors = ['#f38ba8', '#fab387', '#f9e2af', '#a6e3a1', '#89b4fa', '#cba6f7', '#f5c2e7', '#94e2d5'];

    function parseOptions() {
        var val = inp.value;
        if (!val.trim()) val = "A,B,C";
        options = val.split(',').map(function(s){ return s.trim(); }).filter(function(s){ return s.length>0; });
        if(options.length===0) options = ["A", "B", "C"];
    }

    function drawWheel() {
        ctx.clearRect(0,0,W,H);
        var sliceAngle = (Math.PI * 2) / options.length;

        for (var i=0; i<options.length; i++) {
            var startAngle = currentAngle + i * sliceAngle;
            var endAngle = startAngle + sliceAngle;
            
            // Draw slice
            ctx.beginPath();
            ctx.moveTo(centerX, centerY);
            ctx.arc(centerX, centerY, radius, startAngle, endAngle);
            ctx.closePath();
            ctx.fillStyle = colors[i % colors.length];
            ctx.fill();
            ctx.strokeStyle = '#1e1e2e';
            ctx.lineWidth = 2;
            ctx.stroke();

            // Draw text
            ctx.save();
            ctx.translate(centerX, centerY);
            ctx.rotate(startAngle + sliceAngle/2);
            ctx.textAlign = 'right';
            ctx.textBaseline = 'middle';
            ctx.fillStyle = '#11111b';
            ctx.font = 'bold 18px Outfit, sans-serif';
            ctx.fillText(options[i], radius - 20, 0);
            ctx.restore();
        }

        // Draw center dot
        ctx.beginPath();
        ctx.arc(centerX, centerY, 20, 0, Math.PI*2);
        ctx.fillStyle = '#1e1e2e';
        ctx.fill();
        ctx.beginPath();
        ctx.arc(centerX, centerY, 12, 0, Math.PI*2);
        ctx.fillStyle = '#cdd6f4';
        ctx.fill();

        // Draw pointer (top center)
        ctx.beginPath();
        ctx.moveTo(centerX - 15, 15);
        ctx.lineTo(centerX + 15, 15);
        ctx.lineTo(centerX, 45);
        ctx.closePath();
        ctx.fillStyle = '#cdd6f4';
        ctx.fill();
        ctx.strokeStyle = '#1e1e2e';
        ctx.lineWidth = 2;
        ctx.stroke();
    }

    function updatePhysics() {
        if (!isSpinning) return;
        currentAngle += spinVel;
        spinVel *= 0.985; // friction/deceleration

        if (spinVel < 0.002) {
            isSpinning = false;
            spinVel = 0;
            btn.disabled = false;
            determineWinner();
        }
        drawWheel();
        if(isSpinning) requestAnimationFrame(updatePhysics);
    }

    function determineWinner() {
        // Pointer is at the top (angle Math.PI * 1.5 in standard canvas coords)
        // We normalize currentAngle to positive
        var sliceAngle = (Math.PI * 2) / options.length;
        var offset = (Math.PI * 1.5 - currentAngle) % (Math.PI * 2);
        if (offset < 0) offset += Math.PI * 2;
        
        var winningIndex = Math.floor(offset / sliceAngle);
        res.textContent = options[winningIndex];
        res.style.color = colors[winningIndex % colors.length];
    }

    inp.addEventListener('input', function() {
        if (!isSpinning) {
            parseOptions();
            drawWheel();
        }
    });

    btn.addEventListener('click', function() {
        if (isSpinning) return;
        parseOptions();
        if (options.length < 2) {
            alert('Need at least 2 options');
            return;
        }
        isSpinning = true;
        btn.disabled = true;
        res.textContent = 'Spinning...';
        res.style.color = 'var(--text)';
        
        // Random spin velocity
        spinVel = 0.3 + Math.random() * 0.4;
        requestAnimationFrame(updatePhysics);
    });

    // Initial draw
    parseOptions();
    drawWheel();
})();
