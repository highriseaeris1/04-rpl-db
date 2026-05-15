(function() {
    var area = document.getElementById('zen-typing-area');
    var textDiv = document.getElementById('zen-text');
    var statsDiv = document.getElementById('zen-stats');
    var wpmSpan = document.getElementById('zen-wpm');
    var accSpan = document.getElementById('zen-acc');
    var radioGroup = document.getElementById('zen-radio-group');

    if (!area || !textDiv) return;

    var dict = (typeof ZEN_DICT !== 'undefined' && ZEN_DICT.length > 0) ? ZEN_DICT : ["hello", "world", "code", "database", "query", "system"];
    var paragraphList = (typeof ZEN_PARAGRAPHS !== 'undefined' && ZEN_PARAGRAPHS.length > 0) ? ZEN_PARAGRAPHS : ["The quick brown fox jumps over the lazy dog."];

    var isVisible = false;
    var currentMode = 'endless'; // default
    var isMobile = window.innerWidth <= 768;

    // Toggle button references
    var toggleBtn = document.getElementById('zen-toggle-btn');
    var toggleText = document.getElementById('zen-toggle-text');

    if (toggleBtn) {
        toggleBtn.style.display = 'inline-block';
        if (isMobile) toggleText.textContent = "Show Random Quote";
    }

    // Initialize state from localStorage
    if (localStorage.getItem('zen_typing_enabled') === '1') {
        isVisible = true;
    }

    // ============================================
    // MOBILE MODE LOGIC (Random Quote Viewer)
    // ============================================
    if (isMobile) {
        if (radioGroup) radioGroup.style.display = 'none';
        if (statsDiv) statsDiv.style.display = 'none';
        
        var refreshBtn = document.createElement('button');
        refreshBtn.className = 'btn btn-theme btn-sm';
        refreshBtn.innerHTML = '<i class="bi bi-arrow-clockwise"></i> Roll Another';
        refreshBtn.style.display = 'inline-block';
        refreshBtn.style.margin = '1rem auto 0 auto';
        refreshBtn.onclick = function(e) {
            e.preventDefault();
            showMobileQuote();
        };
        area.appendChild(refreshBtn);

        function showMobileQuote() {
            var randomQuote = paragraphList[Math.floor(Math.random() * paragraphList.length)];
            textDiv.innerHTML = '<span style="color:var(--text);">' + randomQuote + '</span>';
        }

        window.applyZenState = function() {
            if (isVisible) {
                showMobileQuote();
                area.classList.add('zen-visible');
                if(toggleText) toggleText.textContent = "Hide Random Quote";
            } else {
                area.classList.remove('zen-visible');
                if(toggleText) toggleText.textContent = "Show Random Quote";
            }
        };

        window.toggleZenState = function() {
            isVisible = !isVisible;
            localStorage.setItem('zen_typing_enabled', isVisible ? '1' : '0');
            applyZenState();
        };

        applyZenState();
        return; // Stop execution here for mobile
    }

    // ============================================
    // DESKTOP MODE LOGIC (Typing Test)
    // ============================================

    var currentText = "";
    var chars = [];
    var currentIndex = 0;
    var startTime = 0;
    var errors = 0;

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
                currentText = paragraphList[Math.floor(Math.random() * paragraphList.length)].trim();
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
        
        var startIdx = append ? chars.length : 0;
        for (var i = startIdx; i < currentText.length; i++) {
            var span = document.createElement('span');
            span.className = 'zen-char';
            span.textContent = currentText[i] === ' ' ? ' ' : currentText[i];
            textDiv.appendChild(span);
            chars.push(span);
        }
        if (!append && chars.length > 0) chars[0].classList.add('active');
    }

    window.applyZenState = function() {
        if (isVisible) {
            if (chars.length === 0) initGame(false);
            area.classList.add('zen-visible');
            if(toggleText) toggleText.textContent = "Hide Typing Test";
            textDiv.focus();
        } else {
            area.classList.remove('zen-visible');
            if(toggleText) toggleText.textContent = "Show Typing Test";
        }
    };

    window.toggleZenState = function() {
        isVisible = !isVisible;
        localStorage.setItem('zen_typing_enabled', isVisible ? '1' : '0');
        applyZenState();
    };

    applyZenState();

    function updateScroll() {
        if (currentIndex < chars.length) {
            var activeChar = chars[currentIndex];
            var lineHeight = parseFloat(window.getComputedStyle(textDiv).lineHeight) || 24;
            var offset = activeChar.offsetTop;
            // Scroll down if active character moves past the second line
            if (offset > lineHeight * 1.5) {
                textDiv.scrollTop = offset - lineHeight;
            } else {
                textDiv.scrollTop = 0;
            }
        }
    }

    document.addEventListener('keydown', function(e) {
        if (!isVisible) return;

        // Shift + Enter to randomly roll / reset
        if (e.key === 'Enter' && e.shiftKey) {
            e.preventDefault();
            initGame(false);
            return;
        }

        if (e.key.length > 1 && e.key !== 'Backspace') return;
        if (e.key === ' ') e.preventDefault();

        if (e.key === 'Backspace') {
            if (currentIndex > 0) {
                if (chars[currentIndex]) chars[currentIndex].classList.remove('active');
                currentIndex--;
                var char = chars[currentIndex];
                if (char.classList.contains('incorrect')) errors--; 
                char.className = 'zen-char active';
                updateScroll();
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

        if (currentMode === 'endless' && currentIndex >= chars.length - 10) {
            initGame(true); // append true
        }

        if (currentIndex < chars.length) {
            chars[currentIndex].classList.add('active');
            updateScroll();
        }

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
