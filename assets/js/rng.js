(function() {
    var btn = document.getElementById('rng-btn');
    var res = document.getElementById('rng-result');
    var minInp = document.getElementById('rng-min');
    var maxInp = document.getElementById('rng-max');

    if (!btn) return;

    btn.addEventListener('click', function() {
        var min = parseInt(minInp.value) || 0;
        var max = parseInt(maxInp.value) || 0;
        
        if (min > max) {
            var t = min; min = max; max = t;
            minInp.value = min; maxInp.value = max;
        }

        // Rolling animation
        var duration = 1000;
        var start = Date.now();
        btn.disabled = true;

        var timer = setInterval(function() {
            var now = Date.now();
            if (now - start >= duration) {
                clearInterval(timer);
                var finalNum = Math.floor(Math.random() * (max - min + 1)) + min;
                res.textContent = finalNum;
                btn.disabled = false;
            } else {
                res.textContent = Math.floor(Math.random() * (max - min + 1)) + min;
            }
        }, 50);
    });
})();
