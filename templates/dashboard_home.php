<?php
/**
 * templates/dashboard_home.php - Dashboard home template
 *
 * Renders sprint database selector grid with status badges.
 * Disabled cards for offline sprint websites.
 *
 * @package DBDashboard
 */
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-grid-1x2-fill"></i></div>
    <h1>Sprint Databases</h1>
    <p class="subtitle">Select a database to manage</p>
</div>

<?php if (isset($_GET['error']) && $_GET['error'] === 'access_denied'): ?>
    <div class="alert alert-danger">
        <i class="bi bi-shield-x"></i> Access denied. Full access required for this action.
    </div>
<?php endif; ?>

<div class="section-label flex-between" style="margin-bottom:1rem; align-items:center;">
    <div><i class="bi bi-database"></i> Available Databases</div>
    <button id="zen-toggle-btn" class="btn btn-ghost btn-sm" style="display:none;" onclick="toggleZenState()">
        <i class="bi bi-keyboard"></i> <span id="zen-toggle-text">Show Typing Test</span>
    </button>
</div>

<div class="dash-grid">
    <?php foreach ($sprint_cards as $i => $card): ?>
        <?php
            $is_online = ($card['status'] === 'online');
            $href = $is_online
                ? 'db_editor.php?db=' . urlencode($card['db_short'])
                : '#';
            $disabled_cls = $is_online ? '' : 'disabled';
        ?>
        <a href="<?= $href ?>"
           class="dash-card fade-in fade-d<?= $i + 1 ?> <?= $disabled_cls ?>"
           <?= $is_online ? '' : 'title="Sprint website is offline - database cannot be modified"' ?>>

            <div class="card-top">
                <div class="card-icon">
                    <i class="bi <?= e($card['icon']) ?>"></i>
                </div>
                <span class="card-label"><?= e($card['label']) ?></span>
            </div>

            <div class="card-body">
                <h3><?= e($card['title']) ?></h3>
                <p><?= e($card['desc']) ?></p>
            </div>

            <div class="flex-between">
                <span style="font-size:0.72rem;color:var(--overlay);font-family:monospace;">
                    <?= e($card['host']) ?>
                </span>
                <div class="status-badge status-<?= $card['status'] ?>">
                    <div class="status-dot"></div>
                    <?= $card['status'] ?>
                </div>
            </div>
        </a>
    <?php endforeach; ?>
</div>

<!-- Zen Mode Typing Test -->
<div id="zen-typing-area" class="zen-typing-hidden">
    <div id="zen-radio-group" style="margin-bottom:1rem; display:flex; justify-content:center;">
        <div class="zen-mode-selector">
            <label>
                <input type="radio" name="zen_mode" value="endless" checked onchange="changeZenMode(this.value)">
                <span>Endless</span>
            </label>
            <label>
                <input type="radio" name="zen_mode" value="paragraph" onchange="changeZenMode(this.value)">
                <span>Paragraph</span>
            </label>
            <label>
                <input type="radio" name="zen_mode" value="quote" onchange="changeZenMode(this.value)">
                <span>Quote Viewer</span>
            </label>
        </div>
    </div>
    <div class="zen-typing-text" id="zen-text" tabindex="0"></div>
    <div class="zen-typing-stats text-sm text-muted hidden" id="zen-stats">
        WPM: <span id="zen-wpm" style="color:var(--text)">0</span> &middot; 
        Acc: <span id="zen-acc" style="color:var(--text)">100%</span>
    </div>
    <div id="zen-quote-controls" style="display:none; text-align:center; margin-top:1rem;">
        <button class="btn btn-theme btn-sm" onclick="rollQuote()"><i class="bi bi-arrow-clockwise"></i> Roll Another</button>
    </div>
</div>

<script>
    // Inject dictionaries
    var ZEN_DICT = <?php echo json_encode(file(__DIR__ . '/../assets/data/typing_words.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES)); ?>;
    var ZEN_PARAGRAPHS = <?php 
        $para_file = __DIR__ . '/../assets/data/typing_paragraph.txt';
        echo json_encode(file_exists($para_file) ? file($para_file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : ["The quick brown fox jumps over the lazy dog."]); 
    ?>;
<?php readfile(__DIR__ . '/../assets/js/zentype.js'); ?>
</script>
