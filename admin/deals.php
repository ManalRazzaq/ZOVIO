<?php
// admin/deals.php - Deal of the Day Management
require_once __DIR__ . '/auth.php';
$page_title = "Deal of the Day";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token.";
    $message_type = "danger";
} else {

    // ── ADD ──────────────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
        $title          = trim($_POST['title'] ?? '');
        $subtitle       = trim($_POST['subtitle'] ?? '');
        $description    = trim($_POST['description'] ?? '');
        $original_price = (float)($_POST['original_price'] ?? 0);
        $deal_price     = (float)($_POST['deal_price'] ?? 0);
        $badge_text     = trim($_POST['badge_text'] ?? 'Deal of the Day');
        $image_url      = trim($_POST['image_url'] ?? '');
        $bg_color       = trim($_POST['bg_color'] ?? '#7f1d1d');
        $accent_color   = trim($_POST['accent_color'] ?? '#fbbf24');
        $display_order  = (int)($_POST['display_order'] ?? 0);
        // 24 hours from now
        $valid_until_dt = date('Y-m-d H:i:s', strtotime('+24 hours'));

        if (empty($title) || $deal_price <= 0 || empty($image_url)) {
            $message = "Title, Deal Price, and Image URL are required.";
            $message_type = "danger";
        } else {
            $pdo->prepare("INSERT INTO deals (title, subtitle, description, original_price, deal_price, badge_text, image_url, bg_color, accent_color, display_order, is_active, valid_until) VALUES (?,?,?,?,?,?,?,?,?,?,1,?)")
                ->execute([$title, $subtitle, $description, $original_price, $deal_price, $badge_text, $image_url, $bg_color, $accent_color, $display_order, $valid_until_dt]);
            $message = "Deal added successfully! Expires in 24 hours.";
        }
    }

    // ── TOGGLE ACTIVE ────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE deals SET is_active = IF(is_active=1,0,1) WHERE id = ?")->execute([$id]);
            $message = "Deal status updated.";
        }
    }

    // ── EXTEND 24H ──────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'extend') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("UPDATE deals SET valid_until = DATE_ADD(NOW(), INTERVAL 24 HOUR), is_active = 1 WHERE id = ?")
                ->execute([$id]);
            $message = "Deal extended by 24 hours!";
        }
    }

    // ── DELETE ───────────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare("DELETE FROM deals WHERE id = ?")->execute([$id]);
            $message = "Deal deleted.";
            $message_type = "warning";
        }
    }

    // ── EDIT ─────────────────────────────────────────────────
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'edit') {
        $id             = (int)($_POST['id'] ?? 0);
        $title          = trim($_POST['title'] ?? '');
        $subtitle       = trim($_POST['subtitle'] ?? '');
        $description    = trim($_POST['description'] ?? '');
        $original_price = (float)($_POST['original_price'] ?? 0);
        $deal_price     = (float)($_POST['deal_price'] ?? 0);
        $badge_text     = trim($_POST['badge_text'] ?? 'Deal of the Day');
        $image_url      = trim($_POST['image_url'] ?? '');
        $bg_color       = trim($_POST['bg_color'] ?? '#7f1d1d');
        $accent_color   = trim($_POST['accent_color'] ?? '#fbbf24');
        $display_order  = (int)($_POST['display_order'] ?? 0);

        if ($id > 0 && !empty($title) && $deal_price > 0 && !empty($image_url)) {
            $pdo->prepare("UPDATE deals SET title=?, subtitle=?, description=?, original_price=?, deal_price=?, badge_text=?, image_url=?, bg_color=?, accent_color=?, display_order=? WHERE id=?")
                ->execute([$title, $subtitle, $description, $original_price, $deal_price, $badge_text, $image_url, $bg_color, $accent_color, $display_order, $id]);
            $message = "Deal updated successfully!";
        }
    }

} // end CSRF gate

// Fetch all deals
$deals = $pdo->query("SELECT * FROM deals ORDER BY display_order ASC, id DESC")->fetchAll();

require_once 'header.php';
?>

<?php if ($message): ?>
<div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
    <i class="bi bi-<?= $message_type === 'success' ? 'check-circle' : ($message_type === 'warning' ? 'exclamation-triangle' : 'x-circle') ?>-fill me-2"></i>
    <?= htmlspecialchars($message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
    <div>
        <h4 class="fw-bold mb-0" style="color:var(--text-primary);">Deal of the Day</h4>
        <small style="color:var(--text-muted);">Active deals auto-expire after 24 hours. Max 2 shown on homepage.</small>
    </div>
    <button class="btn btn-brand px-4" data-bs-toggle="modal" data-bs-target="#addDealModal">
        <i class="bi bi-plus-lg me-1"></i> Add New Deal
    </button>
</div>

<!-- Deals Grid -->
<?php if (empty($deals)): ?>
<div class="card card-custom p-5 text-center">
    <i class="bi bi-tags" style="font-size:2.5rem;color:var(--text-muted);display:block;margin-bottom:12px;"></i>
    <h5 style="color:var(--text-primary);">No deals yet</h5>
    <p style="color:var(--text-muted);font-size:0.85rem;">Click "Add New Deal" to create your first deal.</p>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($deals as $deal):
        $expires    = $deal['valid_until'] ? strtotime($deal['valid_until']) : null;
        $now        = time();
        $is_expired = $expires && $expires < $now;
        $remaining  = $expires ? max(0, $expires - $now) : null;
        $disc       = ($deal['original_price'] > 0) ? round((1 - $deal['deal_price'] / $deal['original_price']) * 100) : 0;
    ?>
    <div class="col-md-6">
        <div class="card card-custom overflow-hidden">
            <!-- Coloured top bar -->
            <div style="height:5px;background:<?= htmlspecialchars($deal['accent_color']) ?>;"></div>

            <div class="p-3">
                <!-- Header row -->
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <img src="<?= htmlspecialchars($deal['image_url']) ?>"
                             style="width:52px;height:52px;border-radius:10px;object-fit:cover;border:1px solid var(--border);"
                             onerror="this.src='https://via.placeholder.com/60?text=Deal'">
                        <div>
                            <div class="fw-bold small" style="color:var(--text-primary);"><?= htmlspecialchars($deal['title']) ?></div>
                            <div style="font-size:0.72rem;color:var(--text-muted);"><?= htmlspecialchars($deal['subtitle']) ?></div>
                        </div>
                    </div>
                    <div class="d-flex flex-column align-items-end gap-1">
                        <?php if ($deal['is_active'] && !$is_expired): ?>
                            <span class="badge bg-success" style="font-size:0.65rem;">● Live</span>
                        <?php elseif ($is_expired): ?>
                            <span class="badge bg-secondary" style="font-size:0.65rem;">Expired</span>
                        <?php else: ?>
                            <span class="badge bg-warning text-dark" style="font-size:0.65rem;">Paused</span>
                        <?php endif; ?>
                        <span class="badge" style="background:<?= htmlspecialchars($deal['accent_color']) ?>;color:#1a1a1a;font-size:0.65rem;">
                            <?= htmlspecialchars($deal['badge_text']) ?>
                        </span>
                    </div>
                </div>

                <!-- Pricing row -->
                <div class="d-flex align-items-center gap-2 mb-2">
                    <?php if ($deal['original_price'] > 0): ?>
                        <span style="font-size:0.78rem;color:var(--text-muted);text-decoration:line-through;">Rs. <?= number_format($deal['original_price'], 0) ?></span>
                    <?php endif; ?>
                    <span class="fw-bold" style="font-size:1.1rem;color:<?= htmlspecialchars($deal['accent_color']) ?>;">Rs. <?= number_format($deal['deal_price'], 0) ?></span>
                    <?php if ($disc > 0): ?>
                        <span class="badge bg-danger" style="font-size:0.65rem;"><?= $disc ?>% OFF</span>
                    <?php endif; ?>
                </div>

                <!-- Timer -->
                <?php if ($expires && !$is_expired): ?>
                <div class="d-flex align-items-center gap-1 mb-2 p-2 rounded-2" style="background:rgba(224,53,53,0.08);border:1px solid rgba(224,53,53,0.15);">
                    <i class="bi bi-clock" style="color:#ef4444;font-size:0.75rem;"></i>
                    <span class="admin-deal-timer small fw-semibold" style="color:#ef4444;font-size:0.75rem;"
                          data-expires="<?= $deal['valid_until'] ?>">
                        Calculating...
                    </span>
                </div>
                <?php elseif ($is_expired): ?>
                <div class="mb-2 p-2 rounded-2 small" style="background:rgba(100,100,100,0.1);color:var(--text-muted);">
                    <i class="bi bi-clock-history me-1"></i> Expired
                </div>
                <?php endif; ?>

                <!-- Action buttons -->
                <div class="d-flex gap-2 flex-wrap">
                    <!-- Edit -->
                    <button class="btn btn-brand px-3 py-1" style="font-size:0.76rem;"
                            onclick="openEditModal(<?= htmlspecialchars(json_encode($deal), ENT_QUOTES) ?>)">
                        <i class="bi bi-pencil-fill me-1"></i>Edit
                    </button>

                    <!-- Extend 24h -->
                    <form method="POST" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="extend">
                        <input type="hidden" name="id" value="<?= $deal['id'] ?>">
                        <button type="submit" class="btn btn-brand-outline px-3 py-1" style="font-size:0.76rem;">
                            <i class="bi bi-arrow-clockwise me-1"></i>+24h
                        </button>
                    </form>

                    <!-- Toggle -->
                    <form method="POST" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?= $deal['id'] ?>">
                        <button type="submit" class="btn px-3 py-1" style="font-size:0.76rem;background:var(--bg-elevated);border:1px solid var(--border-light);color:var(--text-secondary);">
                            <i class="bi bi-<?= $deal['is_active'] ? 'pause' : 'play' ?>-fill me-1"></i>
                            <?= $deal['is_active'] ? 'Pause' : 'Activate' ?>
                        </button>
                    </form>

                    <!-- Delete -->
                    <form method="POST" class="d-inline"
                          onsubmit="return confirm('Delete this deal permanently?');">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= $deal['id'] ?>">
                        <button type="submit" class="btn px-3 py-1" style="font-size:0.76rem;background:rgba(224,53,53,0.12);border:1px solid rgba(224,53,53,0.25);color:#ff7070;">
                            <i class="bi bi-trash-fill"></i>
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>


<!-- ── ADD DEAL MODAL ──────────────────────────────── -->
<div class="modal fade" id="addDealModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-tags-fill me-2" style="color:var(--red);"></i>Add New Deal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Deal Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" placeholder="e.g. Zinger Burger + Fries Combo" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subtitle / Tagline</label>
                            <input type="text" name="subtitle" class="form-control" placeholder="e.g. Crispy, Juicy & Loaded!">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Badge Text</label>
                            <input type="text" name="badge_text" class="form-control" placeholder="e.g. 🔥 32% OFF" value="Deal of the Day">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Short deal description..."></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Original Price (Rs.)</label>
                            <input type="number" name="original_price" class="form-control" placeholder="0" min="0" step="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Deal Price (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="deal_price" class="form-control" placeholder="0" min="1" step="1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Display Order</label>
                            <input type="number" name="display_order" class="form-control" value="0" min="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Image URL <span class="text-danger">*</span></label>
                            <input type="url" name="image_url" class="form-control" id="addImgUrl"
                                   placeholder="https://images.unsplash.com/..." required
                                   oninput="document.getElementById('addImgPreview').src=this.value">
                            <div class="mt-2">
                                <img id="addImgPreview" src="" alt="Preview"
                                     style="height:70px;border-radius:10px;object-fit:cover;display:none;border:1px solid var(--border);"
                                     onerror="this.style.display='none'" onload="this.style.display='block'">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Background Color</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" id="addBgPicker" value="#7f1d1d"
                                       style="width:48px;height:38px;padding:2px;border-radius:6px;border:1px solid var(--border-light);background:var(--bg-elevated);cursor:pointer;"
                                       oninput="document.getElementById('addBgTxt').value=this.value">
                                <input type="text" name="bg_color" id="addBgTxt" class="form-control form-control-sm" value="#7f1d1d"
                                       oninput="document.getElementById('addBgPicker').value=this.value">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Accent Color (badge + price)</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" id="addAccPicker" value="#fbbf24"
                                       style="width:48px;height:38px;padding:2px;border-radius:6px;border:1px solid var(--border-light);background:var(--bg-elevated);cursor:pointer;"
                                       oninput="document.getElementById('addAccTxt').value=this.value">
                                <input type="text" name="accent_color" id="addAccTxt" class="form-control form-control-sm" value="#fbbf24"
                                       oninput="document.getElementById('addAccPicker').value=this.value">
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="p-2 rounded-2 small" style="background:rgba(251,191,36,0.1);border:1px solid rgba(251,191,36,0.25);color:#fbbf24;">
                                <i class="bi bi-clock me-1"></i>
                                <strong>Auto-expires in 24 hours</strong> from time of creation. Use "+24h" button to extend.
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand px-4">
                        <i class="bi bi-plus-lg me-1"></i>Add Deal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- ── EDIT DEAL MODAL ────────────────────────────── -->
<div class="modal fade" id="editDealModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold"><i class="bi bi-pencil-fill me-2" style="color:var(--red);"></i>Edit Deal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Deal Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" id="editTitle" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Subtitle</label>
                            <input type="text" name="subtitle" id="editSubtitle" class="form-control">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Badge Text</label>
                            <input type="text" name="badge_text" id="editBadge" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" id="editDesc" class="form-control" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Original Price (Rs.)</label>
                            <input type="number" name="original_price" id="editOriginal" class="form-control" min="0" step="1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Deal Price (Rs.) <span class="text-danger">*</span></label>
                            <input type="number" name="deal_price" id="editDeal" class="form-control" min="1" step="1" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Display Order</label>
                            <input type="number" name="display_order" id="editOrder" class="form-control" min="0">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Image URL <span class="text-danger">*</span></label>
                            <input type="url" name="image_url" id="editImg" class="form-control" required
                                   oninput="document.getElementById('editImgPreview').src=this.value">
                            <div class="mt-2">
                                <img id="editImgPreview" src="" style="height:70px;border-radius:10px;object-fit:cover;border:1px solid var(--border);"
                                     onerror="this.style.display='none'" onload="this.style.display='block'">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Background Color</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" id="editBgPicker" value="#7f1d1d"
                                       style="width:48px;height:38px;padding:2px;border-radius:6px;border:1px solid var(--border-light);background:var(--bg-elevated);cursor:pointer;"
                                       oninput="document.getElementById('editBgTxt').value=this.value">
                                <input type="text" name="bg_color" id="editBgTxt" class="form-control form-control-sm"
                                       oninput="document.getElementById('editBgPicker').value=this.value">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Accent Color</label>
                            <div class="d-flex gap-2 align-items-center">
                                <input type="color" id="editAccPicker" value="#fbbf24"
                                       style="width:48px;height:38px;padding:2px;border-radius:6px;border:1px solid var(--border-light);background:var(--bg-elevated);cursor:pointer;"
                                       oninput="document.getElementById('editAccTxt').value=this.value">
                                <input type="text" name="accent_color" id="editAccTxt" class="form-control form-control-sm"
                                       oninput="document.getElementById('editAccPicker').value=this.value">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-brand-outline" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand px-4">
                        <i class="bi bi-check-lg me-1"></i>Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
/* Keep Deal modals above every admin-page overlay. */
#addDealModal,
#editDealModal {
    z-index: 1060 !important;
}

.modal-backdrop {
    z-index: 1050 !important;
}

#addDealModal .modal-dialog,
#editDealModal .modal-dialog,
#addDealModal .modal-content,
#editDealModal .modal-content {
    position: relative;
    pointer-events: auto !important;
}
</style>

<script>
// Place modals directly under <body> so parent overflow/transform/stacking
// contexts in the admin layout cannot cover the modal or block its controls.
(function () {
    ['addDealModal', 'editDealModal'].forEach(function (modalId) {
        var modalElement = document.getElementById(modalId);
        if (modalElement && modalElement.parentElement !== document.body) {
            document.body.appendChild(modalElement);
        }
    });
})();

// Populate edit modal
function openEditModal(deal) {
    document.getElementById('editId').value        = deal.id;
    document.getElementById('editTitle').value     = deal.title;
    document.getElementById('editSubtitle').value  = deal.subtitle || '';
    document.getElementById('editBadge').value     = deal.badge_text || '';
    document.getElementById('editDesc').value      = deal.description || '';
    document.getElementById('editOriginal').value  = deal.original_price;
    document.getElementById('editDeal').value      = deal.deal_price;
    document.getElementById('editOrder').value     = deal.display_order;
    document.getElementById('editImg').value       = deal.image_url;
    document.getElementById('editImgPreview').src  = deal.image_url;
    var bg  = deal.bg_color || '#7f1d1d';
    var acc = deal.accent_color || '#fbbf24';
    document.getElementById('editBgPicker').value  = bg;
    document.getElementById('editBgTxt').value     = bg;
    document.getElementById('editAccPicker').value = acc;
    document.getElementById('editAccTxt').value    = acc;
    var editModalElement = document.getElementById('editDealModal');
    bootstrap.Modal.getOrCreateInstance(editModalElement).show();
}

// Admin countdown timers
document.querySelectorAll('.admin-deal-timer').forEach(function(el) {
    var expires = new Date(el.dataset.expires).getTime();
    function tick() {
        var diff = expires - Date.now();
        if (diff <= 0) { el.textContent = 'Expired'; el.style.color = '#94a3b8'; return; }
        var h = Math.floor(diff / 3600000);
        var m = Math.floor((diff % 3600000) / 60000);
        var s = Math.floor((diff % 60000) / 1000);
        el.textContent = 'Expires in ' + h + 'h ' + String(m).padStart(2,'0') + 'm ' + String(s).padStart(2,'0') + 's';
    }
    tick();
    setInterval(tick, 1000);
});
</script>

<?php require_once 'footer.php'; ?>
