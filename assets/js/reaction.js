// =============================================================
// Reaction Timer - Reflex test mini-game
// Click when the color changes to green.
// =============================================================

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
