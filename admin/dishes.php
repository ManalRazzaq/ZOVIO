<?php
// admin/dishes.php - Dishes Management with Red Theme & Left Sidebar
require_once __DIR__ . '/auth.php';
$page_title = "Dishes & Menu Management";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

// Fetch all active categories for dropdown
$categories = $pdo->query("SELECT id, name FROM categories ORDER BY display_order ASC, name ASC")->fetchAll();

// CSRF Gate for all POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token. Please refresh and try again.";
    $message_type = "danger";
} else {

// ---------------------------------------------
// 1. ADD DISH
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $old_price = (!empty($_POST['old_price']) && (float)$_POST['old_price'] > 0) ? (float)$_POST['old_price'] : null;
    $tag = !empty($_POST['tag']) ? trim($_POST['tag']) : null;
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $image_url = '';

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image_file']['tmp_name'];
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image_file']['name']));
        $upload_dir = '../uploads/dishes/';
        
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $target_path = $upload_dir . $file_name;
        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if (in_array($mime_type, $allowed_types)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $image_url = 'uploads/dishes/' . $file_name;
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
    }

    if (empty($name)) {
        $message = "Dish name is required.";
        $message_type = "danger";
    } elseif ($category_id <= 0) {
        $message = "Please select a valid category.";
        $message_type = "danger";
    } elseif ($price <= 0) {
        $message = "Please enter a valid price.";
        $message_type = "danger";
    } elseif (empty($image_url) && empty($message)) {
        $message = "Please provide a dish photo (upload or URL).";
        $message_type = "danger";
    } elseif (empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO dishes (category_id, name, description, price, old_price, image_url, tag, is_popular, is_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$category_id, $name, $description, $price, $old_price, $image_url, $tag, $is_popular, $is_available]);
            $message = "Dish '<strong>" . htmlspecialchars($name) . "</strong>' added successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ---------------------------------------------
// 2. EDIT DISH
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $old_price = (!empty($_POST['old_price']) && (float)$_POST['old_price'] > 0) ? (float)$_POST['old_price'] : null;
    $tag = !empty($_POST['tag']) ? trim($_POST['tag']) : null;
    $is_popular = isset($_POST['is_popular']) ? 1 : 0;
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    $current_image = trim($_POST['current_image'] ?? '');
    $image_url = $current_image;

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image_file']['tmp_name'];
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image_file']['name']));
        $upload_dir = '../uploads/dishes/';
        $target_path = $upload_dir . $file_name;

        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if (in_array($mime_type, $allowed_types)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $image_url = 'uploads/dishes/' . $file_name;
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    }

    if (empty($name) || $category_id <= 0 || $price <= 0 || $id <= 0) {
        $message = "Please fill in all required fields (Name, Category, Price).";
        $message_type = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE dishes SET category_id = ?, name = ?, description = ?, price = ?, old_price = ?, image_url = ?, tag = ?, is_popular = ?, is_available = ? WHERE id = ?");
            $stmt->execute([$category_id, $name, $description, $price, $old_price, $image_url, $tag, $is_popular, $is_available, $id]);
            $message = "Dish '<strong>" . htmlspecialchars($name) . "</strong>' updated successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error updating dish: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// ---------------------------------------------
// 3. DELETE DISH (POST only)
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM dishes WHERE id = ?");
        $stmt->execute([$del_id]);
        $message = "Dish deleted successfully!";
        $message_type = "warning";
    } catch (PDOException $e) {
        $message = "Error deleting dish: " . $e->getMessage();
        $message_type = "danger";
    }
}

// ---------------------------------------------
// 4. TOGGLE AVAILABILITY (POST only)
// ---------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_avail') {
    $toggle_id = (int)($_POST['id'] ?? 0);
    $ret_cat = isset($_POST['cat']) ? (int)$_POST['cat'] : 0;
    try {
        $stmt = $pdo->prepare("UPDATE dishes SET is_available = NOT is_available WHERE id = ?");
        $stmt->execute([$toggle_id]);
        header("Location: dishes.php" . ($ret_cat > 0 ? '?cat=' . $ret_cat : ''));
        exit;
    } catch (PDOException $e) {
        $message = "Error toggling: " . $e->getMessage();
        $message_type = "danger";
    }
}

} // end CSRF gate

// ---------------------------------------------
// 5. FETCH DISHES WITH FILTER
// ---------------------------------------------
$filter_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
if ($filter_cat > 0) {
    $stmt = $pdo->prepare("
        SELECT d.*, c.name AS category_name 
        FROM dishes d 
        JOIN categories c ON d.category_id = c.id 
        WHERE d.category_id = ?
        ORDER BY d.id DESC
    ");
    $stmt->execute([$filter_cat]);
    $dishes = $stmt->fetchAll();
} else {
    $dishes = $pdo->query("
        SELECT d.*, c.name AS category_name 
        FROM dishes d 
        JOIN categories c ON d.category_id = c.id 
        ORDER BY d.id DESC
    ")->fetchAll();
}

require_once 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Menu Catalog</h4>
    </div>
    <div class="d-flex gap-2">
        <?php if (empty($categories)): ?>
            <a href="categories.php" class="btn btn-warning rounded-pill px-3">
                <i class="bi bi-exclamation-triangle me-1"></i> Add Category First
            </a>
        <?php else: ?>
            <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addDishModal">
                <i class="bi bi-plus-lg me-1"></i> Add New Dish
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Category Filter Strip -->
<div class="card card-custom mb-3 p-3">
    <form method="GET" action="dishes.php" class="row g-2 align-items-center">
        <div class="col-auto">
            <span class="small fw-semibold text-muted"><i class="bi bi-funnel me-1"></i>Filter Category:</span>
        </div>
        <div class="col-md-4">
            <select name="cat" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="0">All Categories (<?= count($dishes) ?> dishes)</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filter_cat == $c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php if ($filter_cat > 0): ?>
            <div class="col-auto">
                <a href="dishes.php" class="btn btn-sm btn-outline-secondary rounded-pill">Reset</a>
            </div>
        <?php endif; ?>
    </form>
</div>

<!-- Dishes Table -->
<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 80px;">Photo</th>
                        <th>Name &amp; Description</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Highlights</th>
                        <th>Availability</th>
                        <th class="text-end pe-4" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dishes)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-egg fs-1 text-muted d-block mb-2"></i>
                                <h6 class="fw-bold">No dishes found</h6>
                                <p class="text-muted small mb-3">
                                    <?= empty($categories) ? 'Please add a category first before creating dishes.' : 'Click "Add New Dish" to add items to your restaurant menu.' ?>
                                </p>
                                <?php if (!empty($categories)): ?>
                                    <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addDishModal">
                                        <i class="bi bi-plus-lg me-1"></i> Add Dish
                                    </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dishes as $d): 
                            $img_src = (strpos($d['image_url'], 'http') === 0) ? $d['image_url'] : '../' . $d['image_url'];
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <img src="<?= htmlspecialchars($img_src) ?>" alt="" class="table-thumb-square" onerror="this.src='https://via.placeholder.com/60?text=Food'">
                                </td>
                                <td>
                                    <strong class="d-block text-dark"><?= htmlspecialchars($d['name']) ?></strong>
                                    <span class="text-muted small"><?= htmlspecialchars(mb_strimwidth($d['description'] ?? '', 0, 60, '...')) ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= htmlspecialchars($d['category_name']) ?></span>
                                </td>
                                <td>
                                    <?php if ($d['old_price'] && $d['old_price'] > $d['price']): ?>
                                        <span class="text-muted text-decoration-line-through small d-block">Rs. <?= number_format($d['old_price'], 0) ?></span>
                                    <?php endif; ?>
                                    <strong style="color: var(--brand-red);">Rs. <?= number_format($d['price'], 0) ?></strong>
                                </td>
                                <td>
                                    <?php if (!empty($d['tag'])): ?>
                                        <span class="badge bg-warning text-dark me-1"><?= htmlspecialchars($d['tag']) ?></span>
                                    <?php endif; ?>
                                    <?php if ($d['is_popular']): ?>
                                        <span class="badge bg-danger">🔥 Popular</span>
                                    <?php endif; ?>
                                    <?php if (empty($d['tag']) && !$d['is_popular']): ?>
                                        <span class="text-muted small">—</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form action="dishes.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle_avail">
                                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                        <?php if ($filter_cat > 0): ?><input type="hidden" name="cat" value="<?= $filter_cat ?>"><?php endif; ?>
                                        <button type="submit" class="btn btn-link p-0 text-decoration-none border-0 bg-transparent">
                                            <?php if ($d['is_available']): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                    <i class="bi bi-check-circle me-1"></i> Available
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary bg-opacity-10 text-secondary border px-2 py-1">
                                                    <i class="bi bi-dash-circle me-1"></i> Sold Out
                                                </span>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border rounded-circle me-1 edit-dish-btn" 
                                            data-dish="<?= htmlspecialchars(json_encode($d), ENT_QUOTES, 'UTF-8') ?>" 
                                            title="Edit Dish">
                                        <i class="bi bi-pencil-fill text-primary"></i>
                                    </button>
                                    <form action="dishes.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this dish?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $d['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light border rounded-circle" title="Delete Dish">
                                            <i class="bi bi-trash-fill text-danger"></i>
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
</div>

<!-- Add Dish Modal -->
<div class="modal fade" id="addDishModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0">
            <form action="dishes.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-plus-circle me-2" style="color: var(--brand-red);"></i>Add New Dish</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category...</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $filter_cat == $c['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Dish Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. Crispy Zinger Burger" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description / Serving details</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="e.g. Serves 1 -- Crispy boneless chicken fillet with secret mayo sauce and fresh iceberg."></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Sale Price (PKR) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="price" class="form-control" placeholder="e.g. 484" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Original Price (For Discount Cut-Price)</label>
                            <input type="number" step="0.01" name="old_price" class="form-control" placeholder="e.g. 645 (leave empty if no discount)">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Badge / Tag (Optional)</label>
                            <input type="text" name="tag" class="form-control" placeholder="e.g. Chef's Special, New Arrival, 25% OFF">
                        </div>
                        <div class="col-md-6 d-flex align-items-center gap-4 pt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_popular" id="add_popular">
                                <label class="form-check-label small fw-semibold" for="add_popular">🔥 Popular Item</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_available" id="add_available" checked>
                                <label class="form-check-label small fw-semibold" for="add_available">Available / In Stock</label>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Dish Photo <span class="text-danger">*</span></label>
                            <div class="mb-2">
                                <label class="text-muted small d-block mb-1">Option A: Upload Image File</label>
                                <input type="file" name="image_file" class="form-control" accept="image/*">
                            </div>
                            <div>
                                <label class="text-muted small d-block mb-1">Option B: OR Direct Image URL</label>
                                <input type="url" name="image_url" class="form-control" placeholder="https://images.unsplash.com/...">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Save Dish</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Dish Modal -->
<div class="modal fade" id="editDishModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0">
            <form action="dishes.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_dish_id">
                <input type="hidden" name="current_image" id="edit_dish_current_image">

                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2" style="color: var(--brand-red);"></i>Edit Dish</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category_id" id="edit_dish_cat" class="form-select" required>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Dish Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="edit_dish_name" class="form-control" required>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Description</label>
                            <textarea name="description" id="edit_dish_desc" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Sale Price (PKR) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="price" id="edit_dish_price" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Original Price</label>
                            <input type="number" step="0.01" name="old_price" id="edit_dish_old_price" class="form-control">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Badge / Tag</label>
                            <input type="text" name="tag" id="edit_dish_tag" class="form-control">
                        </div>
                        <div class="col-md-6 d-flex align-items-center gap-4 pt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_popular" id="edit_dish_popular">
                                <label class="form-check-label small fw-semibold" for="edit_dish_popular">🔥 Popular</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="is_available" id="edit_dish_available">
                                <label class="form-check-label small fw-semibold" for="edit_dish_available">Available</label>
                            </div>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>

                        <div class="col-12">
                            <div class="d-flex align-items-center gap-3 mb-2">
                                <img id="edit_dish_preview_img" src="" class="table-thumb-square" alt="Preview">
                                <span class="small text-muted">Current photo. Upload a file or change URL below to replace it.</span>
                            </div>
                            <div class="mb-2">
                                <label class="text-muted small d-block mb-1">Replace via File Upload</label>
                                <input type="file" name="image_file" class="form-control" accept="image/*">
                            </div>
                            <div>
                                <label class="text-muted small d-block mb-1">OR Replace Image URL</label>
                                <input type="url" name="image_url" id="edit_dish_img_url" class="form-control" placeholder="https://...">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Update Dish</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Robust event listener for edit dish buttons
    document.querySelectorAll('.edit-dish-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            var rawData = this.getAttribute('data-dish');
            if (!rawData) return;
            
            var dish = JSON.parse(rawData);

            document.getElementById('edit_dish_id').value = dish.id;
            document.getElementById('edit_dish_cat').value = dish.category_id;
            document.getElementById('edit_dish_name').value = dish.name;
            document.getElementById('edit_dish_desc').value = dish.description || '';
            document.getElementById('edit_dish_price').value = dish.price;
            document.getElementById('edit_dish_old_price').value = dish.old_price || '';
            document.getElementById('edit_dish_tag').value = dish.tag || '';
            document.getElementById('edit_dish_popular').checked = (dish.is_popular == 1);
            document.getElementById('edit_dish_available').checked = (dish.is_available == 1);
            document.getElementById('edit_dish_current_image').value = dish.image_url || '';
            
            var imgUrl = dish.image_url || '';
            document.getElementById('edit_dish_img_url').value = imgUrl.startsWith('http') ? imgUrl : '';

            var previewSrc = imgUrl.startsWith('http') 
                ? imgUrl 
                : (imgUrl ? '../' + imgUrl : 'https://via.placeholder.com/60?text=Food');
                
            document.getElementById('edit_dish_preview_img').src = previewSrc;

            var modalEl = document.getElementById('editDishModal');
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        });
    });
});
</script>

<?php require_once 'footer.php'; ?>
