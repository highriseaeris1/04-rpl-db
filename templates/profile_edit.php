<?php
/**
 * templates/profile_edit.php - Profile editor template
 * @package DBDashboard
 */
$pfp_src = !empty($profile['pfp_base64'])
    ? 'data:image/png;base64,' . $profile['pfp_base64']
    : '';
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-person-gear"></i></div>
    <h1>Edit Profile</h1>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<div class="glass-card-sm" style="max-width:500px;margin:0 auto;">
    <form method="POST" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <!-- PFP Upload -->
        <div class="text-center mb-2">
            <div class="pfp-upload-wrap">
                <?php if ($pfp_src): ?>
                    <img src="<?= $pfp_src ?>" alt="PFP" class="pfp-large" id="pfp-preview">
                <?php else: ?>
                    <div class="pfp-large" id="pfp-preview" style="background:var(--surface-1);display:flex;align-items:center;justify-content:center;font-size:2rem;color:var(--overlay);">
                        <i class="bi bi-person"></i>
                    </div>
                <?php endif; ?>
                <div class="pfp-upload-overlay"><i class="bi bi-camera"></i></div>
                <input type="file" name="pfp" accept="image/*" onchange="previewPfp(this)">
            </div>
        </div>

        <!-- Username (read-only) -->
        <div class="form-group">
            <label class="form-label">Username</label>
            <input type="text" class="form-control" value="<?= e($profile['username']) ?>" disabled>
        </div>

        <div class="form-group">
            <label class="form-label">Display Name</label>
            <input type="text" class="form-control" name="display_name" value="<?= e($profile['display_name'] ?? '') ?>" maxlength="100">
        </div>

        <div class="form-group">
            <label class="form-label">Pronouns</label>
            <input type="text" class="form-control" name="pronouns" value="<?= e($profile['pronouns'] ?? '') ?>" placeholder="e.g. she/her, he/him, they/them" maxlength="50">
        </div>

        <div class="form-group">
            <label class="form-label">About</label>
            <textarea class="form-control" name="about" rows="3" maxlength="500" placeholder="A short bio..."><?= e($profile['about'] ?? '') ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
            <i class="bi bi-check-lg"></i> Save Changes
        </button>
    </form>
</div>

<script>
function previewPfp(input) {
    if (!input.files || !input.files[0]) return;
    var reader = new FileReader();
    reader.onload = function (e) {
        var el = document.getElementById('pfp-preview');
        if (el.tagName === 'IMG') {
            el.src = e.target.result;
        } else {
            var img = document.createElement('img');
            img.src = e.target.result;
            img.className = 'pfp-large';
            img.id = 'pfp-preview';
            el.replaceWith(img);
        }
    };
    reader.readAsDataURL(input.files[0]);
}
</script>
