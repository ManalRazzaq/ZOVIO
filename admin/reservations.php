<?php
// admin/reservations.php - Table Reservations Management
require_once __DIR__ . '/auth.php';
$page_title = "Table Reservations Management";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

// CSRF Gate for all POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token. Please refresh and try again.";
    $message_type = "danger";
} else {

// 1. UPDATE RESERVATION STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $res_id = (int)($_POST['reservation_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');
    $valid_statuses = ['pending', 'confirmed', 'completed', 'cancelled', 'rejected', 'no_show'];

    if ($res_id > 0 && in_array($new_status, $valid_statuses)) {
        try {
            $stmt = $pdo->prepare("UPDATE reservations SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $res_id]);
            $message = "Reservation status updated to <strong>" . strtoupper($new_status) . "</strong>!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 2. DELETE RESERVATION (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM reservations WHERE id = ?");
        $stmt->execute([$del_id]);
        $message = "Reservation record deleted successfully!";
        $message_type = "warning";
    } catch (PDOException $e) {
        $message = "Error deleting: " . $e->getMessage();
        $message_type = "danger";
    }
}

} // end CSRF gate

// 3. FILTER BY STATUS & SEARCH QUERY
$status_filter = trim($_GET['status'] ?? 'all');
$search_q = trim($_GET['q'] ?? '');
$conditions = [];
$params = [];

if ($status_filter !== 'all' && in_array($status_filter, ['pending', 'confirmed', 'completed', 'cancelled', 'rejected', 'no_show'])) {
    $conditions[] = "r.status = ?";
    $params[] = $status_filter;
}
if ($search_q !== '') {
    $conditions[] = "(r.booking_reference LIKE ? OR r.customer_name LIKE ? OR r.customer_phone LIKE ?)";
    $like = '%' . $search_q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$where_clause = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$stmt = $pdo->prepare("
    SELECT r.*, t.table_number, t.seating_area, t.capacity 
    FROM reservations r 
    LEFT JOIN restaurant_tables t ON r.table_id = t.id 
    $where_clause 
    ORDER BY r.reservation_date DESC, r.reservation_time ASC, r.id DESC
");
$stmt->execute($params);
$reservations = $stmt->fetchAll();

// Quick Counts
$count_confirmed = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'confirmed'")->fetchColumn();
$count_pending = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'pending'")->fetchColumn();
$count_completed = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'completed'")->fetchColumn();

require_once 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Table Reservations</h4>
    </div>
    <div class="d-flex gap-2">
        <a href="tables.php" class="btn btn-brand-outline rounded-pill px-3">
            <i class="bi bi-pin-map-fill me-1"></i> Manage Restaurant Tables
        </a>
        <a href="reservations.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-clockwise me-1"></i> Refresh
        </a>
    </div>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3" role="alert">
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Status Filters & Search Bar -->
<div class="card card-custom p-3 mb-4">
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="small fw-semibold text-muted me-2"><i class="bi bi-funnel me-1"></i>Filter:</span>
        <a href="reservations.php?status=all" class="btn btn-sm rounded-pill <?= $status_filter === 'all' ? 'btn-dark' : 'btn-light border' ?>">
            All Bookings (<?= count($reservations) ?>)
        </a>
        <a href="reservations.php?status=confirmed" class="btn btn-sm rounded-pill <?= $status_filter === 'confirmed' ? 'btn-primary' : 'btn-light border' ?>">
            <i class="bi bi-check-circle me-1"></i> Confirmed (<?= $count_confirmed ?>)
        </a>
        <a href="reservations.php?status=pending" class="btn btn-sm rounded-pill <?= $status_filter === 'pending' ? 'btn-warning text-dark' : 'btn-light border' ?>">
            <i class="bi bi-clock-history me-1"></i> Pending (<?= $count_pending ?>)
        </a>
        <a href="reservations.php?status=completed" class="btn btn-sm rounded-pill <?= $status_filter === 'completed' ? 'btn-success' : 'btn-light border' ?>">
            <i class="bi bi-award-fill me-1"></i> Completed (<?= $count_completed ?>)
        </a>
        </div>
        <form method="GET" action="reservations.php" class="d-flex gap-2">
            <input type="hidden" name="status" value="<?= htmlspecialchars($status_q ?? $status_filter) ?>">
            <input type="text" name="q" class="form-control form-control-sm rounded-pill px-3" placeholder="Search Ref #, Name, Phone..." value="<?= htmlspecialchars($search_q) ?>">
            <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<!-- Reservations Table -->
<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Booking Ref</th>
                        <th>Name &amp; Contact</th>
                        <th>Date &amp; Time</th>
                        <th>Guests</th>
                        <th>Allocated Table</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($reservations)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-calendar-x fs-1 text-muted d-block mb-2"></i>
                                <h6 class="fw-bold">No reservations found</h6>
                                <p class="text-muted small mb-0">Customer table bookings will appear here in real-time.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($reservations as $r): ?>
                            <tr>
                                <td class="ps-4">
                                    <strong class="d-block" style="color: var(--brand-red); font-family: monospace; font-size: 0.95rem;">
                                        <?= htmlspecialchars($r['booking_reference']) ?>
                                    </strong>
                                    <span class="text-muted small" style="font-size: 0.75rem;">
                                        Booked on <?= date('d M Y', strtotime($r['created_at'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($r['customer_name']) ?></strong>
                                    <a href="tel:<?= htmlspecialchars($r['customer_phone']) ?>" class="small text-muted text-decoration-none">
                                        <i class="bi bi-telephone-fill text-success me-1"></i><?= htmlspecialchars($r['customer_phone']) ?>
                                    </a>
                                </td>
                                <td>
                                    <strong class="text-dark d-block">
                                        <i class="bi bi-calendar3 me-1 text-danger"></i><?= date('D, d M Y', strtotime($r['reservation_date'])) ?>
                                    </strong>
                                    <span class="badge bg-light text-dark border">
                                        <i class="bi bi-clock me-1"></i><?= htmlspecialchars($r['reservation_time']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-secondary rounded-pill px-2 py-1">
                                        <i class="bi bi-people-fill me-1"></i><?= (int)$r['guest_count'] ?> Persons
                                    </span>
                                </td>
                                <td>
                                    <strong class="d-block text-dark small"><?= htmlspecialchars($r['table_number'] ?? 'Auto Assigned') ?></strong>
                                    <span class="badge bg-light text-secondary border" style="font-size: 0.7rem;">
                                        <?= htmlspecialchars($r['seating_area'] ?? 'Indoor Dining') ?>
                                    </span>
                                </td>
                                <td>
                                    <!-- Status Selector Form -->
                                    <form action="reservations.php" method="POST" class="d-inline-block">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="reservation_id" value="<?= $r['id'] ?>">
                                        <select name="status" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()" style="font-size: 0.8rem; border-radius: 8px;">
                                            <option value="confirmed" <?= $r['status'] === 'confirmed' ? 'selected' : '' ?>>✔️ Confirmed</option>
                                            <option value="pending" <?= $r['status'] === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                            <option value="completed" <?= $r['status'] === 'completed' ? 'selected' : '' ?>>✅ Completed</option>
                                            <option value="cancelled" <?= $r['status'] === 'cancelled' ? 'selected' : '' ?>>🚫 Cancelled</option>
                                            <option value="rejected" <?= $r['status'] === 'rejected' ? 'selected' : '' ?>>❌ Rejected</option>
                                            <option value="no_show" <?= $r['status'] === 'no_show' ? 'selected' : '' ?>>⚠️ No-Show</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border rounded-circle me-1" 
                                            onclick='viewResDetails(<?= json_encode($r) ?>)' 
                                            title="View Details">
                                        <i class="bi bi-eye-fill text-primary"></i>
                                    </button>
                                    <form action="reservations.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this reservation record?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $r['id'] ?>">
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

<!-- Modal: View Details -->
<div class="modal fade" id="resModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge rounded-pill mb-1" style="background-color: var(--brand-red);">RESERVATION DETAIL</span>
                    <h5 class="modal-title fw-bold text-dark" id="modalResRef"></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="bg-light rounded-3 p-3 mb-3">
                    <div class="row g-2 small">
                        <div class="col-6">
                            <span class="text-muted d-block">Guest Name:</span>
                            <strong id="modalResName" class="text-dark"></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Phone:</span>
                            <strong id="modalResPhone" class="text-dark"></strong>
                        </div>
                        <div class="col-6 mt-2">
                            <span class="text-muted d-block">Date:</span>
                            <strong id="modalResDate" class="text-dark"></strong>
                        </div>
                        <div class="col-6 mt-2">
                            <span class="text-muted d-block">Time:</span>
                            <strong id="modalResTime" class="text-dark"></strong>
                        </div>
                        <div class="col-6 mt-2">
                            <span class="text-muted d-block">Party Size:</span>
                            <span id="modalResGuests" class="badge bg-secondary"></span>
                        </div>
                        <div class="col-6 mt-2">
                            <span class="text-muted d-block">Allocated Table:</span>
                            <strong id="modalResTable" class="text-danger"></strong>
                        </div>
                        <div class="col-12 mt-2" id="modalResNotesWrap">
                            <span class="text-muted d-block">Special Request / Celebration:</span>
                            <em id="modalResNotes" class="text-dark"></em>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewResDetails(r) {
    document.getElementById('modalResRef').textContent = r.booking_reference;
    document.getElementById('modalResName').textContent = r.customer_name;
    document.getElementById('modalResPhone').textContent = r.customer_phone;
    document.getElementById('modalResDate').textContent = r.reservation_date;
    document.getElementById('modalResTime').textContent = r.reservation_time;
    document.getElementById('modalResGuests').textContent = r.guest_count + ' Persons';
    document.getElementById('modalResTable').textContent = (r.table_number || 'Auto Assigned') + ' (' + (r.seating_area || 'Indoor') + ')';

    if (r.special_request) {
        document.getElementById('modalResNotesWrap').style.display = 'block';
        document.getElementById('modalResNotes').textContent = r.special_request;
    } else {
        document.getElementById('modalResNotesWrap').style.display = 'none';
    }

    new bootstrap.Modal(document.getElementById('resModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>
