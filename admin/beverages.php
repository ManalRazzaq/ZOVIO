<?php
// admin/beverages.php - Manage Live Coffee & Beverage Studio Items
require_once __DIR__ . '/auth.php';
$page_title = "Beverage Studio Management";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

// CSRF Gate for all POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token. Please refresh and try again.";
    $message_type = "danger";
} else {

// ---------------------------------------------
// 1. ADD BEVERAGE ITEM
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $category    = trim($_POST['category'] ?? 'coffee');
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $is_active   = isset($_POST['is_active']) ? 1 : 0;
    $image_url   = '';

    // Handle Image Upload or URL
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['image_file']['tmp_name'];
        $file_name  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image_file']['name']));
        $upload_dir = '../uploads/beverages/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $target_path   = $upload_dir . $file_name;
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo         = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type     = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if (in_array($mime_type, $allowed_types)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $image_url = 'uploads/beverages/' . $file_name;
            } else {
                $message = "Failed to upload image file.";
                $message_type = "danger";
            }
        } else {
            $message = "Invalid image type. Please upload JPG, PNG, or WEBP.";
            $message_type = "danger";
        }
    } elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    } else {
        $image_url = 'https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=400&q=80';
    }

    if (empty($name)) {
        $message = "Beverage name is required.";
        $message_type = "danger";
    } elseif ($price <= 0) {
        $message = "Please enter a valid price.";
        $message_type = "danger";
    } elseif (empty($message)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO beverage_studio_items (category, name, description, price, image_url, is_active)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$category, $name, $description, $price, $image_url, $is_active]);

            $message = "Beverage '<strong>" . htmlspecialchars($name) . "</strong>' added to Live Studio successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Database Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ---------------------------------------------
// 2. EDIT BEVERAGE ITEM
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id          = (int)($_POST['id'] ?? 0);
    $category    = trim($_POST['category'] ?? 'coffee');
    $name        = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price       = (float)($_POST['price'] ?? 0);
    $is_active   = isset($_POST['is_active']) ? 1 : 0;
    $image_url   = trim($_POST['existing_image'] ?? '');

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp   = $_FILES['image_file']['tmp_name'];
        $file_name  = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image_file']['name']));
        $upload_dir = '../uploads/beverages/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $target_path   = $upload_dir . $file_name;
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo         = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type     = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if (in_array($mime_type, $allowed_types)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $image_url = 'uploads/beverages/' . $file_name;
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    }

    if (empty($name)) {
        $message = "Beverage name is required.";
        $message_type = "danger";
    } elseif ($price <= 0) {
        $message = "Please enter a valid price.";
        $message_type = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE beverage_studio_items
                SET category = ?, name = ?, description = ?, price = ?, image_url = ?, is_active = ?
                WHERE id = ?
            ");
            $stmt->execute([$category, $name, $description, $price, $image_url, $is_active, $id]);

            $message = "Beverage '<strong>" . htmlspecialchars($name) . "</strong>' updated successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Database Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ---------------------------------------------
// 3. TOGGLE STATUS (POST only)
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $toggle_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE beverage_studio_items SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?");
        $stmt->execute([$toggle_id]);
        header("Location: beverages.php?msg=status_updated");
        exit;
    } catch (PDOException $e) {
        $message = "Error toggling status: " . $e->getMessage();
        $message_type = "danger";
    }
}

// ---------------------------------------------
// 4. DELETE BEVERAGE ITEM (POST only)
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $delete_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM beverage_studio_items WHERE id = ?");
        $stmt->execute([$delete_id]);
        header("Location: beverages.php?msg=deleted");
        exit;
    } catch (PDOException $e) {
        $message = "Error deleting beverage: " . $e->getMessage();
        $message_type = "danger";
    }
}

} // end CSRF gate

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'status_updated') {
        $message = "Beverage availability status toggled successfully!";
        $message_type = "success";
    } elseif ($_GET['msg'] === 'deleted') {
        $message = "Beverage deleted successfully!";
        $message_type = "success";
    }
}

// ---------------------------------------------
// FETCH BEVERAGES WITH FILTER
// ---------------------------------------------
$filter_category = trim($_GET['category'] ?? 'all');
$query = "SELECT * FROM beverage_studio_items";
$params = [];

if ($filter_category !== 'all' && in_array($filter_category, ['coffee', 'smoothie', 'juice', 'tea'])) {
    $query .= " WHERE category = ?";
    $params[] = $filter_category;
}

$query .= " ORDER BY category ASC, id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$beverages = $stmt->fetchAll();

// Category counts for stats cards
$stats = [
    'total' => $pdo->query("SELECT COUNT(*) FROM beverage_studio_items")->fetchColumn(),
    'coffee' => $pdo->query("SELECT COUNT(*) FROM beverage_studio_items WHERE category = 'coffee' AND is_active = 1")->fetchColumn(),
    'smoothie' => $pdo->query("SELECT COUNT(*) FROM beverage_studio_items WHERE category = 'smoothie' AND is_active = 1")->fetchColumn(),
    'juice' => $pdo->query("SELECT COUNT(*) FROM beverage_studio_items WHERE category = 'juice' AND is_active = 1")->fetchColumn(),
    'tea' => $pdo->query("SELECT COUNT(*) FROM beverage_studio_items WHERE category = 'tea' AND is_active = 1")->fetchColumn()
];

include 'header.php';
?>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
        <i class="bi bi-<?= $message_type === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?> me-2"></i>
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Stats Overview Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 border-0 shadow-sm h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-danger bg-opacity-10 text-danger fs-4">
                    <i class="bi bi-cup-hot-fill"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark"><?= (int)$stats['coffee'] ?></h3>
                    <span class="text-muted small">Artisan Coffees</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 border-0 shadow-sm h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-warning bg-opacity-10 text-warning fs-4">
                    <i class="bi bi-cup-straw"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark"><?= (int)$stats['smoothie'] ?></h3>
                    <span class="text-muted small">Smoothies &amp; Shakes</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 border-0 shadow-sm h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-info bg-opacity-10 text-info fs-4">
                    <i class="bi bi-droplet-half"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark"><?= (int)$stats['juice'] ?></h3>
                    <span class="text-muted small">Fresh Juices</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 border-0 shadow-sm h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 p-3 bg-success bg-opacity-10 text-success fs-4">
                    <i class="bi bi-flower1"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark"><?= (int)$stats['tea'] ?></h3>
                    <span class="text-muted small">Chai &amp; Hot Teas</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Header Action Strip -->
<div class="card card-custom p-3 mb-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="beverages.php?category=all" class="btn btn-sm <?= $filter_category === 'all' ? 'btn-danger' : 'btn-light border' ?> rounded-pill px-3">
                All (<?= (int)$stats['total'] ?>)
            </a>
            <a href="beverages.php?category=coffee" class="btn btn-sm <?= $filter_category === 'coffee' ? 'btn-danger' : 'btn-light border' ?> rounded-pill px-3">
                <i class="bi bi-cup-hot me-1"></i> Coffees
            </a>
            <a href="beverages.php?category=smoothie" class="btn btn-sm <?= $filter_category === 'smoothie' ? 'btn-danger' : 'btn-light border' ?> rounded-pill px-3">
                <i class="bi bi-cup-straw me-1"></i> Smoothies
            </a>
            <a href="beverages.php?category=juice" class="btn btn-sm <?= $filter_category === 'juice' ? 'btn-danger' : 'btn-light border' ?> rounded-pill px-3">
                <i class="bi bi-droplet-half me-1"></i> Juices
            </a>
            <a href="beverages.php?category=tea" class="btn btn-sm <?= $filter_category === 'tea' ? 'btn-danger' : 'btn-light border' ?> rounded-pill px-3">
                <i class="bi bi-flower1 me-1"></i> Chai / Teas
            </a>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="../make-beverage.php" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="bi bi-eye me-1"></i> View Live Studio
            </a>
            <button class="btn btn-sm btn-brand rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addBeverageModal">
                <i class="bi bi-plus-circle me-1"></i> Add New Drink
            </button>
        </div>
    </div>
</div>

<!-- Beverages Table -->
<div class="card card-custom p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Drink Photo &amp; Details</th>
                    <th>Category</th>
                    <th>Base Price</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($beverages)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-muted"></i>
                            No beverages found for this category. Click <strong>"Add New Drink"</strong> to create one!
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($beverages as $bev): 
                        $img = (strpos($bev['image_url'], 'http') === 0 || strpos($bev['image_url'], 'uploads/') === 0) 
                               ? (strpos($bev['image_url'], 'http') === 0 ? $bev['image_url'] : '../' . $bev['image_url']) 
                               : $bev['image_url'];
                    ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?= htmlspecialchars($img) ?>" class="rounded-3 shadow-sm border" style="width: 50px; height: 50px; object-fit: cover;" onerror="this.src='https://via.placeholder.com/60?text=Drink'">
                                    <div>
                                        <strong class="d-block text-dark fw-bold"><?= htmlspecialchars($bev['name']) ?></strong>
                                        <small class="text-muted d-block text-truncate" style="max-width: 320px; font-size: 0.78rem;">
                                            <?= htmlspecialchars($bev['description'] ?? 'Artisan hand-blended beverage') ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php
                                    $cat_badges = [
                                        'coffee'   => ['bg' => 'bg-danger bg-opacity-10 text-danger', 'icon' => 'bi-cup-hot', 'label' => 'Artisan Coffee'],
                                        'smoothie' => ['bg' => 'bg-warning bg-opacity-10 text-warning', 'icon' => 'bi-cup-straw', 'label' => 'Smoothie / Shake'],
                                        'juice'    => ['bg' => 'bg-info bg-opacity-10 text-info', 'icon' => 'bi-droplet-half', 'label' => 'Fresh Juice'],
                                        'tea'      => ['bg' => 'bg-success bg-opacity-10 text-success', 'icon' => 'bi-flower1', 'label' => 'Chai & Tea']
                                    ];
                                    $b_info = $cat_badges[$bev['category']] ?? ['bg' => 'bg-light text-dark', 'icon' => 'bi-cup', 'label' => $bev['category']];
                                ?>
                                <span class="badge <?= $b_info['bg'] ?> border px-2 py-1 rounded-pill small">
                                    <i class="bi <?= $b_info['icon'] ?> me-1"></i><?= $b_info['label'] ?>
                                </span>
                            </td>
                            <td>
                                <strong class="text-danger fw-bold">Rs. <?= number_format($bev['price'], 0) ?></strong>
                            </td>
                            <td>
                                <form action="beverages.php" method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= $bev['id'] ?>">
                                    <button type="submit" class="btn btn-link p-0 text-decoration-none border-0 bg-transparent" title="Click to toggle availability">
                                        <?php if ($bev['is_active']): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">
                                                <i class="bi bi-check-circle-fill me-1"></i> Active
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-2 py-1 rounded-pill">
                                                <i class="bi bi-x-circle-fill me-1"></i> Inactive
                                            </span>
                                        <?php endif; ?>
                                    </button>
                                </form>
                            </td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-light border rounded-pill px-2 py-1 me-1" 
                                        onclick='openEditModal(<?= json_encode($bev) ?>)' title="Edit Drink">
                                    <i class="bi bi-pencil-square text-primary"></i>
                                </button>
                                <form action="beverages.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this beverage from the studio?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $bev['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-light border rounded-pill px-2 py-1 text-danger" title="Delete Drink">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ==========================================
     MODAL: ADD NEW BEVERAGE
========================================== -->
<div class="modal fade" id="addBeverageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="beverages.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-cup-hot-fill text-danger me-2"></i>Add Beverage to Studio
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Beverage Category <span class="text-danger">*</span></label>
                        <select name="category" class="form-select" required>
                            <option value="coffee">☕ Artisan Coffee (Espresso, Latte, Cappuccino)</option>
                            <option value="smoothie">🥤 Smoothies &amp; Thickshakes</option>
                            <option value="juice">🍊 Fresh Juices &amp; Sparkling Mocktails</option>
                            <option value="tea">🫖 Chai, Karak Doodh Patti &amp; Teas</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Drink Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Hazelnut Iced Frappuccino" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Base Price (Rs.) <span class="text-danger">*</span></label>
                        <input type="number" step="10" name="price" class="form-control" placeholder="380" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Rich espresso blended with hazelnut & creamy froth"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Drink Photo / Image URL</label>
                        <input type="url" name="image_url" class="form-control mb-2" placeholder="https://images.unsplash.com/... (or choose file below)">
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                        <small class="text-muted" style="font-size: 0.72rem;">Provide an online image URL or upload JPG/PNG from your computer.</small>
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="add_active" checked>
                        <label class="form-check-label small fw-semibold" for="add_active">Active &amp; Available in Live Studio</label>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">
                        <i class="bi bi-check2-circle me-1"></i> Add Drink
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ==========================================
     MODAL: EDIT BEVERAGE
========================================== -->
<div class="modal fade" id="editBeverageModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow-lg">
            <form action="beverages.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="existing_image" id="edit_existing_image">
                
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark">
                        <i class="bi bi-pencil-square text-danger me-2"></i>Edit Beverage Details
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Beverage Category <span class="text-danger">*</span></label>
                        <select name="category" id="edit_category" class="form-select" required>
                            <option value="coffee">☕ Artisan Coffee (Espresso, Latte, Cappuccino)</option>
                            <option value="smoothie">🥤 Smoothies &amp; Thickshakes</option>
                            <option value="juice">🍊 Fresh Juices &amp; Sparkling Mocktails</option>
                            <option value="tea">🫖 Chai, Karak Doodh Patti &amp; Teas</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Drink Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Base Price (Rs.) <span class="text-danger">*</span></label>
                        <input type="number" step="10" name="price" id="edit_price" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Description</label>
                        <textarea name="description" id="edit_description" class="form-control" rows="2"></textarea>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-dark">Update Drink Photo</label>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <img id="edit_preview_img" src="" class="rounded-3 border" style="width: 44px; height: 44px; object-fit: cover;">
                            <input type="url" name="image_url" id="edit_image_url" class="form-control" placeholder="Image URL">
                        </div>
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                    </div>

                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_active">
                        <label class="form-check-label small fw-semibold" for="edit_active">Active &amp; Available in Live Studio</label>
                    </div>
                </div>

                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">
                        <i class="bi bi-check2-circle me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(bev) {
    document.getElementById('edit_id').value = bev.id;
    document.getElementById('edit_category').value = bev.category;
    document.getElementById('edit_name').value = bev.name;
    document.getElementById('edit_price').value = bev.price;
    document.getElementById('edit_description').value = bev.description || '';
    document.getElementById('edit_existing_image').value = bev.image_url;
    document.getElementById('edit_image_url').value = bev.image_url;
    document.getElementById('edit_active').checked = (parseInt(bev.is_active) === 1);
    
    var imgUrl = bev.image_url;
    if (imgUrl.indexOf('http') !== 0 && imgUrl.indexOf('uploads/') === 0) {
        imgUrl = '../' + imgUrl;
    }
    document.getElementById('edit_preview_img').src = imgUrl;

    var editModal = new bootstrap.Modal(document.getElementById('editBeverageModal'));
    editModal.show();
}
</script>

<?php include 'footer.php'; ?>
