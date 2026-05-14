(function() {
    // Only run on desktop
    if (window.innerWidth <= 768) return;

    var area = document.getElementById('zen-typing-area');
    var textDiv = document.getElementById('zen-text');
    var statsDiv = document.getElementById('zen-stats');
    var wpmSpan = document.getElementById('zen-wpm');
    var accSpan = document.getElementById('zen-acc');

    if (!area || !textDiv) return;

    var quotes = [
        "SELECT * FROM users WHERE status = 'active';",
        "UPDATE settings SET dark_mode = true;",
        "There is no place like 127.0.0.1",
        "sudo rm -rf node_modules",
        "It's not a bug, it's an undocumented feature.",
        "git commit -m 'fixed everything'",
        "DROP TABLE students; -- Bobby Tables",
        "console.log('Hello, World!');",
        "The quick brown fox jumps over the lazy dog."
    ];

    var currentText = "";
    var chars = [];
    var currentIndex = 0;
    var startTime = 0;
    var errors = 0;
    var isActive = false;
    var afkTimer = null;

    function initGame() {
        currentText = quotes[Math.floor(Math.random() * quotes.length)];
        textDiv.innerHTML = '';
        chars = [];
        currentIndex = 0;
        startTime = 0;
        errors = 0;
        statsDiv.classList.add('hidden');
        
        for (var i = 0; i < currentText.length; i++) {
            var span = document.createElement('span');
            span.className = 'zen-char';
            span.textContent = currentText[i];
            textDiv.appendChild(span);
            chars.push(span);
        }
        if (chars.length > 0) chars[0].classList.add('active');
    }

    function showZen() {
        if (isActive) return;
        isActive = true;
        initGame();
        area.classList.add('zen-visible');
    }

    function hideZen() {
        if (!isActive) return;
        isActive = false;
        area.classList.remove('zen-visible');
    }

    function resetAFK() {
        clearTimeout(afkTimer);
        hideZen();
        afkTimer = setTimeout(showZen, 8000); // 8 seconds AFK
    }

    // Detect mouse move outside the typing area (with jitter protection)
    var lastX = -1, lastY = -1;
    document.addEventListener('mousemove', function(e) {
        if (area.contains(e.target)) return;
        
        // Prevent high-DPI mouse micro-jitters from resetting the timer
        if (lastX !== -1) {
            var dx = Math.abs(e.clientX - lastX);
            var dy = Math.abs(e.clientY - lastY);
            if (dx < 3 && dy < 3) return; // Ignore movements smaller than 3 pixels
        }
        lastX = e.clientX;
        lastY = e.clientY;
        
        resetAFK();
    });
    
    document.addEventListener('click', function(e) {
        if (area.contains(e.target)) return;
        resetAFK();
    });

    // Start timer initially
    resetAFK();

    // Typing logic
    document.addEventListener('keydown', function(e) {
        if (!isActive) return;
        
        // Ignore modifiers like Shift, Control, Alt
        if (e.key.length > 1 && e.key !== 'Backspace') return;
        
        // Prevent scrolling if they press space
        if (e.key === ' ') e.preventDefault();

        if (e.key === 'Backspace') {
            if (currentIndex > 0) {
                if (chars[currentIndex]) chars[currentIndex].classList.remove('active');
                currentIndex--;
                var char = chars[currentIndex];
                if (char.classList.contains('incorrect')) errors--; 
                char.className = 'zen-char active';
            }
            return;
        }

        if (currentIndex === 0 && startTime === 0) {
            startTime = Date.now();
            statsDiv.classList.remove('hidden');
        }

        var expected = currentText[currentIndex];
        var span = chars[currentIndex];

        if (e.key === expected) {
            span.className = 'zen-char correct';
        } else {
            span.className = 'zen-char incorrect';
            errors++;
        }

        currentIndex++;

        if (currentIndex < chars.length) {
            chars[currentIndex].classList.add('active');
        } else {
            // Finished typing the quote
            statsDiv.classList.remove('hidden');
            setTimeout(initGame, 2000); // Load next quote after 2s
        }

        // Update stats
        if (startTime > 0) {
            var minutes = (Date.now() - startTime) / 60000;
            if (minutes > 0) {
                var words = currentIndex / 5;
                var wpm = Math.round(words / minutes);
                var accuracy = Math.round(((currentIndex - errors) / currentIndex) * 100);
                wpmSpan.textContent = wpm;
                accSpan.textContent = Math.max(0, accuracy) + '%';
            }
        }
    });
})();
