(function() {
    var area = document.getElementById('zen-typing-area');
    var textDiv = document.getElementById('zen-text');
    var statsDiv = document.getElementById('zen-stats');
    var wpmSpan = document.getElementById('zen-wpm');
    var accSpan = document.getElementById('zen-acc');
    var radioGroup = document.getElementById('zen-radio-group');
    var quoteControls = document.getElementById('zen-quote-controls');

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

    if (localStorage.getItem('zen_typing_enabled') === '1') {
        isVisible = true;
    }

    window.rollQuote = function() {
        var randomQuote = paragraphList[Math.floor(Math.random() * paragraphList.length)];
        textDiv.innerHTML = '<span style="color:var(--text);">' + randomQuote + '</span>';
        textDiv.scrollTop = 0;
    };

    function showQuoteMode() {
        statsDiv.classList.add('hidden');
        if (quoteControls) quoteControls.style.display = 'block';
        textDiv.style.cursor = 'text'; // allow selecting text to copy
        rollQuote();
    }

    // ============================================
    // MOBILE MODE LOGIC (Random Quote Viewer Only)
    // ============================================
    if (isMobile) {
        if (radioGroup) radioGroup.style.display = 'none';
        currentMode = 'quote';

        window.applyZenState = function() {
            if (isVisible) {
                showQuoteMode();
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
    // DESKTOP MODE LOGIC (Typing Test + Quote Viewer)
    // ============================================

    var currentText = "";
    var chars = [];
    var currentIndex = 0;
    var startTime = 0;
    var errors = 0;

    window.changeZenMode = function(mode) {
        currentMode = mode;
        if (isVisible) {
            if (currentMode === 'quote') {
                showQuoteMode();
            } else {
                if (quoteControls) quoteControls.style.display = 'none';
                textDiv.style.cursor = 'default';
                initGame(false);
                textDiv.focus();
            }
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
            if (currentMode === 'paragraph') return;
            currentText += " " + generateWords(10);
            var spaceSpan = document.createElement('span');
            spaceSpan.className = 'zen-char';
            spaceSpan.innerHTML = '&nbsp;';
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
            area.classList.add('zen-visible');
            if(toggleText) toggleText.textContent = "Hide Typing Test";
            
            // Check radio button state to sync currentMode on reload
            var selectedRadio = document.querySelector('input[name="zen_mode"]:checked');
            if (selectedRadio) currentMode = selectedRadio.value;

            if (currentMode === 'quote') {
                showQuoteMode();
            } else {
                if (quoteControls) quoteControls.style.display = 'none';
                textDiv.style.cursor = 'default';
                if (chars.length === 0) initGame(false);
                textDiv.focus();
            }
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
        if (!isVisible || currentMode === 'quote') return;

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
