<?php
// admin/tables.php - Restaurant Table & Seating Capacity Management
require_once __DIR__ . '/auth.php';
$page_title = "Tables & Seating Management";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

// CSRF Gate for all POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token. Please refresh and try again.";
    $message_type = "danger";
} else {

// 1. ADD TABLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $table_number = trim($_POST['table_number'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 2);
    $seating_area = trim($_POST['seating_area'] ?? 'Indoor Dining');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($table_number) || $capacity <= 0) {
        $message = "Please provide a valid table name and seating capacity.";
        $message_type = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO restaurant_tables (table_number, capacity, seating_area, is_active) VALUES (?, ?, ?, ?)");
            $stmt->execute([$table_number, $capacity, $seating_area, $is_active]);
            $message = "Table '<strong>" . htmlspecialchars($table_number) . "</strong>' added successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 2. EDIT TABLE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit') {
    $id = (int)($_POST['id'] ?? 0);
    $table_number = trim($_POST['table_number'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 2);
    $seating_area = trim($_POST['seating_area'] ?? 'Indoor Dining');
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($table_number) || $capacity <= 0 || $id <= 0) {
        $message = "Please fill in all required fields.";
        $message_type = "danger";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE restaurant_tables SET table_number = ?, capacity = ?, seating_area = ?, is_active = ? WHERE id = ?");
            $stmt->execute([$table_number, $capacity, $seating_area, $is_active, $id]);
            $message = "Table updated successfully!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 3. DELETE TABLE (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM restaurant_tables WHERE id = ?");
        $stmt->execute([$del_id]);
        $message = "Table deleted successfully!";
        $message_type = "warning";
    } catch (PDOException $e) {
        $message = "Error deleting table: " . $e->getMessage();
        $message_type = "danger";
    }
}

// 4. TOGGLE STATUS (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle') {
    $toggle_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("UPDATE restaurant_tables SET is_active = NOT is_active WHERE id = ?");
        $stmt->execute([$toggle_id]);
        header("Location: tables.php");
        exit;
    } catch (PDOException $e) {
        $message = "Error toggling: " . $e->getMessage();
        $message_type = "danger";
    }
}

} // end CSRF gate

// 5. FETCH ALL TABLES
$tables = $pdo->query("SELECT * FROM restaurant_tables ORDER BY capacity ASC, id ASC")->fetchAll();

require_once 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Tables &amp; Seating Capacity</h4>
    </div>
    <div class="d-flex gap-2">
        <a href="reservations.php" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-calendar-heart me-1"></i> View Bookings
        </a>
        <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addTableModal">
            <i class="bi bi-plus-lg me-1"></i> Add New Table
        </button>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Tables Grid / Table -->
<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Table Name / ID</th>
                        <th>Seating Capacity</th>
                        <th>Area</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tables)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-5">
                                <i class="bi bi-pin-map fs-1 text-muted d-block mb-2"></i>
                                <h6 class="fw-bold">No tables added yet</h6>
                                <p class="text-muted small mb-3">Add your restaurant tables so guests can book them.</p>
                                <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addTableModal">Add Table</button>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($tables as $t): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-3 p-2 bg-light text-danger border" style="font-size: 1.2rem;">
                                            <i class="bi bi-pin-map-fill"></i>
                                        </div>
                                        <div>
                                            <strong class="d-block text-dark"><?= htmlspecialchars($t['table_number']) ?></strong>
                                            <span class="text-muted small">ID: #<?= $t['id'] ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-secondary rounded-pill px-3 py-2 fs-6">
                                        <i class="bi bi-people-fill me-1"></i> <?= (int)$t['capacity'] ?> Persons
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border px-2 py-1">
                                        <?= htmlspecialchars($t['seating_area']) ?>
                                    </span>
                                </td>
                                <td>
                                    <form action="tables.php" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="toggle">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="btn btn-link p-0 text-decoration-none border-0 bg-transparent">
                                            <?php if ($t['is_active']): ?>
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                                    <i class="bi bi-check-circle me-1"></i> Active
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1">
                                                    <i class="bi bi-x-circle me-1"></i> Maintenance
                                                </span>
                                            <?php endif; ?>
                                        </button>
                                    </form>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border rounded-circle me-1 edit-table-btn" 
                                            data-table="<?= htmlspecialchars(json_encode($t), ENT_QUOTES, 'UTF-8') ?>" 
                                            title="Edit Table">
                                        <i class="bi bi-pencil-fill text-primary"></i>
                                    </button>
                                    <form action="tables.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this table?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $t['id'] ?>">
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

<!-- Modal: Add Table -->
<div class="modal fade" id="addTableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="tables.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-plus-circle me-2" style="color: var(--brand-red);"></i>Add Restaurant Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Table Label / Identifier <span class="text-danger">*</span></label>
                        <input type="text" name="table_number" class="form-control" placeholder="e.g. Table 09 - Window Bay" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Maximum Seating Capacity (Persons) <span class="text-danger">*</span></label>
                        <input type="number" name="capacity" class="form-control" min="1" max="50" value="4" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Seating Area / Zone</label>
                        <select name="seating_area" class="form-select">
                            <option value="Indoor Dining" selected>Indoor Dining (Main Hall)</option>
                            <option value="Outdoor Terrace">Outdoor Garden / Terrace</option>
                            <option value="Family Lounge">Family Lounge</option>
                            <option value="VIP Lounge">VIP Private Lounge</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="add_table_active" checked>
                        <label class="form-check-label small fw-semibold" for="add_table_active">Available for Customer Bookings</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Save Table</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Table -->
<div class="modal fade" id="editTableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="tables.php" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_table_id">

                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-dark"><i class="bi bi-pencil-square me-2" style="color: var(--brand-red);"></i>Edit Table</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Table Label / Identifier <span class="text-danger">*</span></label>
                        <input type="text" name="table_number" id="edit_table_number" class="form-control" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Maximum Seating Capacity (Persons) <span class="text-danger">*</span></label>
                        <input type="number" name="capacity" id="edit_table_capacity" class="form-control" min="1" max="50" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Seating Area / Zone</label>
                        <select name="seating_area" id="edit_table_area" class="form-select">
                            <option value="Indoor Dining">Indoor Dining (Main Hall)</option>
                            <option value="Outdoor Terrace">Outdoor Garden / Terrace</option>
                            <option value="Family Lounge">Family Lounge</option>
                            <option value="VIP Lounge">VIP Private Lounge</option>
                        </select>
                    </div>

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="edit_table_active">
                        <label class="form-check-label small fw-semibold" for="edit_table_active">Available for Bookings</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand rounded-pill px-4">Update Table</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.edit-table-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var raw = this.getAttribute('data-table');
            if (!raw) return;
            var t = JSON.parse(raw);

            document.getElementById('edit_table_id').value = t.id;
            document.getElementById('edit_table_number').value = t.table_number;
            document.getElementById('edit_table_capacity').value = t.capacity;
            document.getElementById('edit_table_area').value = t.seating_area;
            document.getElementById('edit_table_active').checked = (t.is_active == 1);

            var modalEl = document.getElementById('editTableModal');
            var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        });
    });
});
</script>

<?php require_once 'footer.php'; ?>
