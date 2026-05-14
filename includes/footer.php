<?php
/**
 * footer.php - Shared footer component
 *
 * Closes layout containers opened by header.php,
 * renders copyright footer, and includes theme toggle JS.
 *
 * @package DBDashboard
 */

$show_sidebar = $show_sidebar ?? false;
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

<script>
/**
 * Theme toggle - cycles dark > light > xea > dark.
 * Updates data-theme attribute and persists to localStorage.
 */
function cycleTheme() {
    var h = document.documentElement;
    var c = h.getAttribute('data-theme') || 'dark';
    var next = c === 'dark' ? 'light' : c === 'light' ? 'xea' : 'dark';
    h.setAttribute('data-theme', next);
    localStorage.setItem('theme', next);
    // Update icon
    var icon = document.getElementById('theme-icon');
    if (icon) {
        icon.className = next === 'dark' ? 'bi bi-moon-fill'
                       : next === 'light' ? 'bi bi-sun-fill'
                       : 'bi bi-stars';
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

/**
 * Sidebar toggle - expands/collapses sidebar and adjusts main area.
 */
function toggleSidebar() {
    var sb = document.getElementById('sidebar');
    var ma = document.getElementById('main-area');
    if (sb) sb.classList.toggle('open');
    if (ma) ma.classList.toggle('sidebar-open');
    localStorage.setItem('sidebar', sb && sb.classList.contains('open') ? 'open' : 'closed');
}

// Restore sidebar state on load
document.addEventListener('DOMContentLoaded', function () {
    if (localStorage.getItem('sidebar') === 'open') {
        var sb = document.getElementById('sidebar');
        var ma = document.getElementById('main-area');
        if (sb) sb.classList.add('open');
        if (ma) ma.classList.add('sidebar-open');
    }
});

/**
 * Profile dropdown toggle.
 */
function toggleProfileMenu() {
    var dd = document.getElementById('profile-dropdown');
    if (dd) dd.classList.toggle('show');
}

// Close dropdown on outside click
document.addEventListener('click', function (e) {
    var dd = document.getElementById('profile-dropdown');
    var sp = document.getElementById('sidebar-profile');
    if (dd && sp && !sp.contains(e.target)) {
        dd.classList.remove('show');
    }
});
</script>
</body>
</html>
