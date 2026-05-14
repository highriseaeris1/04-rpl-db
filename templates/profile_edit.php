<?php
/**
 * templates/profile_edit.php - Profile editor with image crop
 * @package DBDashboard
 */
$pfp_src = '';
if (!empty($profile['pfp_base64'])) {
    $b64 = $profile['pfp_base64'];
    // Auto-detect: JPEG starts with /9j, PNG with iVBOR
    $mime = (strpos($b64, '/9j') === 0) ? 'image/jpeg' : 'image/png';
    $pfp_src = 'data:' . $mime . ';base64,' . $b64;
}
?>

<div class="hero">
    <div class="hero-icon"><i class="bi bi-person-gear"></i></div>
    <h1>Edit Profile</h1>
</div>

<?php if ($msg): ?>
    <div class="alert alert-<?= $msg_type ?>"><?= e($msg) ?></div>
<?php endif; ?>

<div class="glass-card-sm" style="max-width:500px;margin:0 auto;">
    <form method="POST" enctype="multipart/form-data" id="profile-form">
        <?= csrf_field() ?>

        <!-- PFP Upload trigger -->
        <div class="text-center mb-2">
            <div class="pfp-upload-wrap" onclick="document.getElementById('pfp-file-input').click()">
                <?php if ($pfp_src): ?>
                    <img src="<?= $pfp_src ?>" alt="PFP" class="pfp-large" id="pfp-preview">
                <?php else: ?>
                    <div class="pfp-large" id="pfp-preview" style="background:var(--surface-1);display:flex;align-items:center;justify-content:center;font-size:2rem;color:var(--overlay);">
                        <i class="bi bi-person"></i>
                    </div>
                <?php endif; ?>
                <div class="pfp-upload-overlay"><i class="bi bi-camera"></i></div>
            </div>
            <!-- Hidden file input (triggers crop modal) -->
            <input type="file" id="pfp-file-input" accept="image/*" onchange="openCropModal(this)" style="display:none;">
            <!-- Cropped result sent as base64 -->
            <input type="hidden" name="pfp_cropped" id="pfp-cropped-data">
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

<!-- Crop Modal -->
<div class="modal-backdrop" id="crop-modal">
    <div class="modal-box" style="max-width:460px;">
        <h3 class="modal-title"><i class="bi bi-crop"></i> Crop Profile Picture</h3>
        <p class="text-sm text-muted mb-1">Drag to reposition. Scroll to zoom. The circular area will be your profile picture.</p>

        <div id="crop-container">
            <canvas id="crop-canvas"></canvas>
            <div id="crop-circle-overlay"></div>
        </div>

        <div class="gap-row mt-1" style="justify-content:center;">
            <button class="btn btn-ghost btn-sm" onclick="cropZoom(-0.1)" title="Zoom Out"><i class="bi bi-zoom-out"></i></button>
            <input type="range" id="crop-zoom-slider" min="0.5" max="4" step="0.05" value="1" oninput="cropSetZoom(parseFloat(this.value))" style="width:120px;">
            <button class="btn btn-ghost btn-sm" onclick="cropZoom(0.1)" title="Zoom In"><i class="bi bi-zoom-in"></i></button>
        </div>

        <div class="modal-actions">
            <button class="btn btn-ghost btn-sm" onclick="closeCropModal()">Cancel</button>
            <button class="btn btn-success btn-sm" onclick="applyCrop()"><i class="bi bi-check-lg"></i> Apply</button>
        </div>
    </div>
</div>

<script>
(function() {
    var cropImg = new Image();
    var canvas, ctx;
    var scale = 1, offsetX = 0, offsetY = 0;
    var dragging = false, dragStartX = 0, dragStartY = 0;
    var CANVAS_SIZE = 300;
    var CIRCLE_R = 120; // crop circle radius

    window.openCropModal = function(input) {
        if (!input.files || !input.files[0]) return;
        var reader = new FileReader();
        reader.onload = function(e) {
            cropImg.onload = function() {
                // Reset state
                scale = 1;
                offsetX = 0;
                offsetY = 0;

                canvas = document.getElementById('crop-canvas');
                canvas.width = CANVAS_SIZE;
                canvas.height = CANVAS_SIZE;
                ctx = canvas.getContext('2d');

                // Fit image to canvas
                var fitScale = Math.max(CANVAS_SIZE / cropImg.width, CANVAS_SIZE / cropImg.height);
                scale = fitScale;
                offsetX = (CANVAS_SIZE - cropImg.width * scale) / 2;
                offsetY = (CANVAS_SIZE - cropImg.height * scale) / 2;

                document.getElementById('crop-zoom-slider').value = 1;
                drawCrop();
                document.getElementById('crop-modal').classList.add('show');
            };
            cropImg.src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    };

    function drawCrop() {
        if (!ctx) return;
        ctx.clearRect(0, 0, CANVAS_SIZE, CANVAS_SIZE);

        // Draw image
        ctx.drawImage(cropImg, offsetX, offsetY, cropImg.width * scale, cropImg.height * scale);

        // Dark overlay outside circle
        ctx.save();
        ctx.fillStyle = 'rgba(0,0,0,0.55)';
        ctx.fillRect(0, 0, CANVAS_SIZE, CANVAS_SIZE);
        ctx.globalCompositeOperation = 'destination-out';
        ctx.beginPath();
        ctx.arc(CANVAS_SIZE / 2, CANVAS_SIZE / 2, CIRCLE_R, 0, Math.PI * 2);
        ctx.fill();
        ctx.restore();

        // Circle border
        ctx.strokeStyle = 'rgba(180,190,254,0.6)';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.arc(CANVAS_SIZE / 2, CANVAS_SIZE / 2, CIRCLE_R, 0, Math.PI * 2);
        ctx.stroke();
    }

    // Drag to pan
    document.addEventListener('DOMContentLoaded', function() {
        var c = document.getElementById('crop-canvas');
        c.addEventListener('mousedown', function(e) { startDrag(e.clientX, e.clientY); e.preventDefault(); });
        c.addEventListener('mousemove', function(e) { moveDrag(e.clientX, e.clientY); });
        c.addEventListener('mouseup', endDrag);
        c.addEventListener('mouseleave', endDrag);
        // Touch
        c.addEventListener('touchstart', function(e) { var t = e.touches[0]; startDrag(t.clientX, t.clientY); e.preventDefault(); }, {passive:false});
        c.addEventListener('touchmove', function(e) { var t = e.touches[0]; moveDrag(t.clientX, t.clientY); e.preventDefault(); }, {passive:false});
        c.addEventListener('touchend', endDrag);
        // Scroll to zoom
        c.addEventListener('wheel', function(e) { e.preventDefault(); cropZoom(e.deltaY < 0 ? 0.08 : -0.08); }, {passive:false});
    });

    function startDrag(x, y) { dragging = true; dragStartX = x - offsetX; dragStartY = y - offsetY; }
    function moveDrag(x, y) { if (!dragging) return; offsetX = x - dragStartX; offsetY = y - dragStartY; drawCrop(); }
    function endDrag() { dragging = false; }

    window.cropZoom = function(delta) {
        var baseScale = Math.max(CANVAS_SIZE / cropImg.width, CANVAS_SIZE / cropImg.height);
        var oldScale = scale;
        scale = Math.max(baseScale * 0.5, Math.min(baseScale * 4, scale + delta * baseScale));
        // Zoom toward center
        var cx = CANVAS_SIZE / 2, cy = CANVAS_SIZE / 2;
        offsetX = cx - (cx - offsetX) * (scale / oldScale);
        offsetY = cy - (cy - offsetY) * (scale / oldScale);
        document.getElementById('crop-zoom-slider').value = scale / baseScale;
        drawCrop();
    };

    window.cropSetZoom = function(val) {
        var baseScale = Math.max(CANVAS_SIZE / cropImg.width, CANVAS_SIZE / cropImg.height);
        var newScale = baseScale * val;
        var cx = CANVAS_SIZE / 2, cy = CANVAS_SIZE / 2;
        offsetX = cx - (cx - offsetX) * (newScale / scale);
        offsetY = cy - (cy - offsetY) * (newScale / scale);
        scale = newScale;
        drawCrop();
    };

    window.applyCrop = function() {
        // Extract the visible region as a square crop (no circular clip for storage)
        var out = document.createElement('canvas');
        var outSize = CIRCLE_R * 2;
        out.width = outSize;
        out.height = outSize;
        var oc = out.getContext('2d');

        // Fill with solid background (avoids transparent PNG issues)
        oc.fillStyle = '#1e1e2e';
        oc.fillRect(0, 0, outSize, outSize);

        // Clip to circle
        oc.beginPath();
        oc.arc(CIRCLE_R, CIRCLE_R, CIRCLE_R, 0, Math.PI * 2);
        oc.closePath();
        oc.clip();

        // Draw image in the clipped region
        var sx = offsetX - (CANVAS_SIZE / 2 - CIRCLE_R);
        var sy = offsetY - (CANVAS_SIZE / 2 - CIRCLE_R);
        oc.drawImage(cropImg, sx, sy, cropImg.width * scale, cropImg.height * scale);

        // Output as JPEG (much smaller than PNG, no transparency issues)
        var dataUrl = out.toDataURL('image/jpeg', 0.85);
        document.getElementById('pfp-cropped-data').value = dataUrl;

        // Update preview
        var el = document.getElementById('pfp-preview');
        if (el.tagName === 'IMG') {
            el.src = dataUrl;
        } else {
            var img = document.createElement('img');
            img.src = dataUrl;
            img.className = 'pfp-large';
            img.id = 'pfp-preview';
            el.replaceWith(img);
        }

        closeCropModal();
    };

    window.closeCropModal = function() {
        document.getElementById('crop-modal').classList.remove('show');
        document.getElementById('pfp-file-input').value = '';
    };

    document.getElementById('crop-modal').addEventListener('click', function(e) {
        if (e.target === this) closeCropModal();
    });
})();
</script>
