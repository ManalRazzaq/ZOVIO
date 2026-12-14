<?php
// admin/categories.php - Category Management with Red Theme & Left Sidebar
require_once __DIR__ . '/auth.php';
$page_title = "Category Management";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

function createSlug($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// CSRF Gate for all POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token. Please refresh and try again.";
    $message_type = "danger";
} else {

// 1. ADD CATEGORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $display_order = (int)($_POST['display_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $image_url = '';

    if (empty($slug)) {
        $slug = createSlug($name);
    }

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image_file']['tmp_name'];
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image_file']['name']));
        $upload_dir = '../uploads/categories/';
        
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
                $image_url = 'uploads/categories/' . $file_name;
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
        $message = "Category name is required.";
        $message_type = "danger";
    } elseif (empty($image_url) && empty($message)) {
        $message = "Please provide a category image (upload or URL).";
        $message_type = "danger";
    } elseif (empty($message)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name, slug, image_url, subtitle, display_order, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $slug, $image_url, $subtitle, $display_order, $is_active]);
            $message = "Category '<strong>" . htmlspecialchars($name) . "</strong>' added successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 2. EDIT CATEGORY
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $slug = trim($_POST['slug'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $display_order = (int)($_POST['display_order'] ?? 0);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $current_image = trim($_POST['current_image'] ?? '');
    $image_url = $current_image;

    if (empty($slug)) {
        $slug = createSlug($name);
    }

    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
        $file_tmp = $_FILES['image_file']['tmp_name'];
        $file_name = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', basename($_FILES['image_file']['name']));
        $upload_dir = '../uploads/categories/';
        $target_path = $upload_dir . $file_name;

        $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime_type = finfo_file($finfo, $file_tmp);
        finfo_close($finfo);

        if (in_array($mime_type, $allowed_types)) {
            if (move_uploaded_file($file_tmp, $target_path)) {
                $image_url = 'uploads/categories/' . $file_name;
            }
        }
    } elseif (!empty($_POST['image_url'])) {
        $image_url = trim($_POST['image_url']);
    }

    if (empty($name) || $id <= 0) {
        $message = "Category name and valid ID are required.";
        $message_type = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE categories SET name = ?, slug = ?, image_url = ?, subtitle = ?, display_order = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$name, $slug, $image_url, $subtitle, $display_order, $is_active, $id]);
            $message = "Category '<strong>" . htmlspecialchars($name) . "</strong>' updated successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 3. DELETE CATEGORY (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$del_id]);
        $message = "Category deleted successfully!";
        $message_type = "warning";
    } catch (PDOException $e) {
        $message = "Error deleting category: " . $e->getMessage();
        $message_type = "danger";
    }
}

// 4. TOGGLE STATUS (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $toggle_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE categories SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$toggle_id]);
        header("Location: categories.php");
        exit;
    } catch (PDOException $e) {
        $message = "Error toggling: " . $e->getMessage();
        $message_type = "danger";
    }
}

} // end CSRF gate

// 5. FETCH ALL CATEGORIES
$categories = $pdo->query("SELECT * FROM categories ORDER BY display_order ASC, id DESC")->fetchAll();

require_once 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Category</h4>
    </div>
    <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
        <i class="bi bi-plus-lg me-1"></i> Add Category
    </button>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Categories Table -->
<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4" style="width: 70px;">Order</th>
                        <th style="width: 80px;">Image</th>
                        <th>Category Name</th>
                        <th>Tagline</th>
                        <th>Status</th>
                        <th class="text-end pe-4" style="width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($categories)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-5">
                                <i class="bi bi-collection fs-1 text-muted d-block mb-2"></i>
                                <h6 class="fw-bold">No categories found</h6>
                                <p class="text-muted small mb-3">Click the button below to add your first food category.</p>
                                <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
                                    <i class="bi bi-plus-lg me-1"></i> Add Category
                                </button>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categories as $cat): 
                            $img_src = (strpos($cat['image_url'], 'http') === 0) ? $cat['image_url'] : '../' . $cat['image_url'];
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1"><?= (int)$cat['display_order'] ?></span>
                                </td>
                                <td>
                                    <img src="<?= htmlspecialchars($img_src) ?>" alt="" class="table-thumb" onerror="this.src='https://via.placeholder.com/60?text=Food'">
                                </td>
                                <td>
                                    <strong class="d-block text-dark"><?= htmlspecialchars($cat['name']) ?></strong>
                                    <span class="text-muted small">Slug: <code><?= htmlspecialchars($cat['slug']) ?></code></span>
                                </td>
                                <td>
                                    <span class="small text-muted"><?= htmlspecialchars($cat['subtitle'] ?? '—') ?></span>
                                </td>
                                <td>
                                    <form action="categories.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn btn-link p-0 text-decoration-none border-0 bg-transparent">
                                            <?php if ($cat['is_active']): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                    <i class="bi bi-check-circle me-1"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                                    <i class="bi bi-x-circle me-1"></i> Inactive
                                                </span>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border rounded-circle me-1 edit-cat-btn" 
                                            data-cat="<?= htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8') ?>" 
                                            title="Edit Category">
                                        <i class="bi bi-pencil-fill text-primary"></i>
                                    </button>
                                    <form action="categories.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this category? All dishes in this category will also be deleted!');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $cat['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light border rounded-circle" title="Delete">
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

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="categories.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-plus-circle me-2" style="color: var(--brand-red);"></i>Add New Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Burgers, Karahi, Chinese, Desserts" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Slug (Optional, auto-generated)</label>
                        <input type="text" name="slug" class="form-control" placeholder="e.g. burgers, desi-karahi">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Subtitle / Tagline</label>
                        <input type="text" name="subtitle" class="form-control" placeholder="e.g. Juicy Gourmet &amp; Crispy Burgers">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Display Order</label>
                            <input type="number" name="display_order" class="form-control" value="0">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="add_active" checked>
                                <label class="form-check-label small fw-semibold" for="add_active">Active Status</label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">
                    <label class="form-label small fw-semibold">Category Thumbnail Photo <span class="text-danger">*</span></label>
                    <div class="mb-2">
                        <label class="text-muted small d-block mb-1">Option A: Upload Image File</label>
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                    </div>
                    <div>
                        <label class="text-muted small d-block mb-1">Option B: OR Paste Direct Image URL</label>
                        <input type="url" name="image_url" class="form-control" placeholder="https://images.unsplash.com/...">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="categories.php" method="POST" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="current_image" id="edit_current_image">

                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2" style="color: var(--brand-red);"></i>Edit Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="edit_name" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Slug</label>
                        <input type="text" name="slug" id="edit_slug" class="form-control">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Subtitle / Tagline</label>
                        <input type="text" name="subtitle" id="edit_subtitle" class="form-control">
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Display Order</label>
                            <input type="number" name="display_order" id="edit_order" class="form-control">
                        </div>
                        <div class="col-6 d-flex align-items-end">
                            <div class="form-check form-switch mb-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="edit_active">
                                <label class="form-check-label small fw-semibold" for="edit_active">Active Status</label>
                            </div>
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <img id="edit_preview_img" src="" class="table-thumb" alt="Preview">
                        <span class="small text-muted">Current thumbnail shown on left.</span>
                    </div>

                    <div class="mb-2">
                        <label class="text-muted small d-block mb-1">Replace via File Upload</label>
                        <input type="file" name="image_file" class="form-control" accept="image/*">
                    </div>
                    <div>
                        <label class="text-muted small d-block mb-1">OR Replace Image URL</label>
                        <input type="url" name="image_url" id="edit_image_url" class="form-control" placeholder="https://...">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Update Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-cat-btn').forEach(function(button) {
        button.addEventListener('click', function() {
            var rawData = this.getAttribute('data-cat');
            if (!rawData) return;
            
            var cat = JSON.parse(rawData);

            document.getElementById('edit_id').value = cat.id;
            document.getElementById('edit_name').value = cat.name;
            document.getElementById('edit_slug').value = cat.slug;
            document.getElementById('edit_subtitle').value = cat.subtitle || '';
            document.getElementById('edit_order').value = cat.display_order;
            document.getElementById('edit_active').checked = (cat.is_active == 1);
            document.getElementById('edit_current_image').value = cat.image_url || '';
            
            var imgUrl = cat.image_url || '';
            document.getElementById('edit_image_url').value = imgUrl.startsWith('http') ? imgUrl : '';
            
            var previewSrc = imgUrl.startsWith('http') 
                ? imgUrl 
                : (imgUrl ? '../' + imgUrl : 'https://via.placeholder.com/60?text=Food');
                
            document.getElementById('edit_preview_img').src = previewSrc;

            var modalEl = document.getElementById('editCategoryModal');
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        });
    });
});
</script>

<?php require_once 'footer.php'; ?>
