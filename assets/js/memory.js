// =============================================================
// Memory Cards - Match pairs mini-game
// Click cards to flip. Match all 8 pairs.
// =============================================================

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
                if (matched.length===cards.length) {
                    document.getElementById('memory-msg').textContent='🎉 You won in '+moves+' moves! Click any card to play again.';
                    locked=false;
                    grid.addEventListener('click', function restart(){ grid.removeEventListener('click',restart); init(); }, {once:true});
                }
            } else {
                setTimeout(function(){ flipped=[]; locked=false; render(); }, 800);
            }
        }
    }
    init();
})();
