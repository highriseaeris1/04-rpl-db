(function() {
    var btn = document.getElementById('coinflip-btn');
    var coin = document.getElementById('coin');
    var resultText = document.getElementById('coinflip-result');
    var isFlipping = false;
    var flips = 0;

    if (!btn || !coin) return;

    btn.addEventListener('click', function() {
        if (isFlipping) return;
        isFlipping = true;
        btn.disabled = true;
        resultText.textContent = 'Flipping...';
        resultText.style.color = 'var(--text)';

        var isHeads = Math.random() < 0.5;
        // We want to spin multiple times (e.g. 5 full rotations = 1800deg)
        // Heads = 0deg, Tails = 180deg
        flips += 5; 
        var rotateY = (flips * 360) + (isHeads ? 0 : 180);

        coin.style.transform = 'rotateY(' + rotateY + 'deg)';

        setTimeout(function() {
            isFlipping = false;
            btn.disabled = false;
            resultText.textContent = isHeads ? 'HEADS' : 'TAILS';
            resultText.style.color = isHeads ? 'var(--yellow)' : 'var(--lavender)';
        }, 3000); // matches the 3s css transition
    });
})();
