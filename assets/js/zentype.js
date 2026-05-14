(function() {
    // Only run on desktop
    if (window.innerWidth <= 768) return;

    var area = document.getElementById('zen-typing-area');
    var textDiv = document.getElementById('zen-text');
    var statsDiv = document.getElementById('zen-stats');
    var wpmSpan = document.getElementById('zen-wpm');
    var accSpan = document.getElementById('zen-acc');

    if (!area || !textDiv) return;

    // Use ZEN_DICT if available, fallback to basic words
    var dict = (typeof ZEN_DICT !== 'undefined' && ZEN_DICT.length > 0) ? ZEN_DICT : ["hello", "world", "code", "database", "query", "system"];
    var paragraphText = (typeof ZEN_PARAGRAPH !== 'undefined') ? ZEN_PARAGRAPH : "The quick brown fox jumps over the lazy dog.";

    var currentText = "";
    var chars = [];
    var currentIndex = 0;
    var startTime = 0;
    var errors = 0;
    var isVisible = false;
    var currentMode = 'endless'; // default

    // Toggle button references
    var toggleBtn = document.getElementById('zen-toggle-btn');
    var toggleText = document.getElementById('zen-toggle-text');

    if (toggleBtn) toggleBtn.style.display = 'inline-block';

    window.changeZenMode = function(mode) {
        currentMode = mode;
        if (isVisible) {
            initGame(false);
            textDiv.focus();
        }
    };

    function generateWords(count) {
        var res = [];
        for (var i = 0; i < count; i++) {
            res.push(dict[Math.floor(Math.random() * dict.length)]);
        }
        return res.join(" ");
    }

    function initGame(append) {
        if (!append) {
            if (currentMode === 'paragraph') {
                currentText = paragraphText.trim();
            } else {
                currentText = generateWords(15);
            }
            textDiv.innerHTML = '';
            chars = [];
            currentIndex = 0;
            startTime = 0;
            errors = 0;
            statsDiv.classList.add('hidden');
        } else {
            if (currentMode === 'paragraph') return; // Do not append in paragraph mode
            currentText += " " + generateWords(10);
            var spaceSpan = document.createElement('span');
            spaceSpan.className = 'zen-char';
            spaceSpan.innerHTML = '&nbsp;'; // render trailing space before new words
            textDiv.appendChild(spaceSpan);
            chars.push(spaceSpan);
        }
        
        // Build the spans (if appending, only build the new ones)
        var startIdx = append ? chars.length : 0;
        for (var i = startIdx; i < currentText.length; i++) {
            var span = document.createElement('span');
            span.className = 'zen-char';
            // handle spaces correctly in HTML
            span.textContent = currentText[i] === ' ' ? ' ' : currentText[i];
            textDiv.appendChild(span);
            chars.push(span);
        }
        if (!append && chars.length > 0) chars[0].classList.add('active');
    }

    window.toggleZenState = function() {
        isVisible = !isVisible;
        localStorage.setItem('zen_typing_enabled', isVisible ? '1' : '0');
        applyZenState();
    };

    function applyZenState() {
        if (isVisible) {
            if (chars.length === 0) initGame(false);
            area.classList.add('zen-visible');
            if(toggleText) toggleText.textContent = "Hide Typing Test";
            // focus the area so it can immediately receive keystrokes without clicking
            textDiv.focus();
        } else {
            area.classList.remove('zen-visible');
            if(toggleText) toggleText.textContent = "Show Typing Test";
        }
    }

    // Initialize state from localStorage
    if (localStorage.getItem('zen_typing_enabled') === '1') {
        isVisible = true;
    }
    applyZenState();

    // Typing logic
    document.addEventListener('keydown', function(e) {
        if (!isVisible) return;
        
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

        // Endless mode: if we are near the end (last 10 chars), append more words!
        if (currentIndex >= chars.length - 10) {
            initGame(true); // append true
        }

        if (currentIndex < chars.length) {
            chars[currentIndex].classList.add('active');
            
            // Keep active character visible by scrolling the text container if needed
            // (assuming textDiv has max-height, though we didn't specify one, it wraps)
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
