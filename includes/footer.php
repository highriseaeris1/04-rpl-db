<?php
/**
 * footer.php - Shared footer, floating info bubble, theme/sidebar JS
 * @package DBDashboard
 */

$show_sidebar = $show_sidebar ?? false;

// Get IP for floating bubble
$_ip = $_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '-';
if (strpos($_ip, ',') !== false) $_ip = trim(explode(',', $_ip)[0]);
?>

<?php if ($show_sidebar): ?>
            </div><!-- /.main-content -->
            <footer class="site-footer">
                &copy; <?= date('Y') ?> DB Dashboard - rpl-db.iamsochronically.online
            </footer>
        </div><!-- /.main-area -->
    </div><!-- /.page-wrapper -->
<?php else: ?>
    </div><!-- /.page-centered -->
<?php endif; ?>

<!-- Floating network info bubble -->
<?php if ($show_sidebar): ?>
<div class="network-bar" id="network-bubble">
    <div class="info-item"><i class="bi bi-clock"></i> <span class="info-val" id="live-clock">--:--:--</span></div>
    <div class="info-item"><i class="bi bi-globe2"></i> <span class="info-val" id="user-ip"><?= e($_ip) ?></span></div>
    <div class="info-item"><i class="bi bi-geo-alt"></i> <span class="info-val" id="user-loc">detecting...</span></div>
</div>
<?php endif; ?>

<!-- Theme toast notification -->
<div class="theme-toast" id="theme-toast"></div>

<script>
// Theme toggle with toast notification
function cycleTheme() {
    var h = document.documentElement;
    var c = h.getAttribute('data-theme') || 'dark';
    var next = c === 'dark' ? 'light' : c === 'light' ? 'xea' : 'dark';
    h.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    var icon = document.getElementById('theme-icon');
    if (icon) {
        icon.className = next === 'dark' ? 'bi bi-moon-fill'
                       : next === 'light' ? 'bi bi-sun-fill'
                       : 'bi bi-stars';
    }
    // Show toast
    var labels = { dark:'Dark Mode', light:'Light Mode', xea:'Xea Theme' };
    var toast = document.getElementById('theme-toast');
    if (toast) {
        toast.textContent = labels[next] || next;
        toast.classList.add('show');
        clearTimeout(toast._tid);
        toast._tid = setTimeout(function(){ toast.classList.remove('show'); }, 1500);
    }
}

// Sync icon on load
document.addEventListener('DOMContentLoaded', function () {
    var icon = document.getElementById('theme-icon');
    var t = document.documentElement.getAttribute('data-theme') || 'dark';
    if (icon) {
        icon.className = t === 'dark' ? 'bi bi-moon-fill'
                       : t === 'light' ? 'bi bi-sun-fill'
                       : 'bi bi-stars';
    }
});

// Live clock
(function () {
    var el = document.getElementById('live-clock');
    if (!el) return;
    var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
    var opts = { hour:'2-digit', minute:'2-digit', second:'2-digit', hour12:false, timeZone:tz };
    function tick() { el.textContent = new Date().toLocaleTimeString('en-US', opts); }
    tick();
    setInterval(tick, 1000);
})();

// Geo detection (timezone fallback)
(function () {
    var loc = document.getElementById('user-loc');
    if (!loc) return;
    var tz = Intl.DateTimeFormat().resolvedOptions().timeZone;
    var city = tz.split('/').pop().replace(/_/g, ' ');
    if (city) loc.textContent = city;
})();

// Sidebar toggle
function toggleSidebar() {
    var sb = document.getElementById('sidebar');
    var ma = document.getElementById('main-area');
    if (sb) sb.classList.toggle('open');
    if (ma) ma.classList.toggle('sidebar-open');
    localStorage.setItem('sidebar', sb && sb.classList.contains('open') ? 'open' : 'closed');
}

// Restore sidebar state
document.addEventListener('DOMContentLoaded', function () {
    if (localStorage.getItem('sidebar') === 'open') {
        var sb = document.getElementById('sidebar');
        var ma = document.getElementById('main-area');
        if (sb) sb.classList.add('open');
        if (ma) ma.classList.add('sidebar-open');
    }
});
</script>
</body>
</html>
