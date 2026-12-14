<?php
// admin/orders.php - Order Management Dashboard
require_once __DIR__ . '/auth.php';
$page_title = "Customer Orders Management";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

// CSRF Gate for all POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !verify_csrf_token($_POST['csrf_token'] ?? '')) {
    $message = "Invalid or expired security token. Please refresh and try again.";
    $message_type = "danger";
} else {

// 1. UPDATE ORDER STATUS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = trim($_POST['status'] ?? '');
    $valid_statuses = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'];

    if ($order_id > 0 && in_array($new_status, $valid_statuses)) {
        try {
            if ($new_status === 'cancelled') {
                $stmt = $pdo->prepare("UPDATE orders SET status = 'cancelled', payment_status = IF(payment_status = 'paid', 'refund_pending', payment_status) WHERE id = ?");
                $stmt->execute([$order_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
                $stmt->execute([$new_status, $order_id]);
            }
            $message = "Order status updated to <strong>" . strtoupper(str_replace('_', ' ', $new_status)) . "</strong>!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error updating order: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 1b. UPDATE PAYMENT STATUS (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_payment_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_pay  = trim($_POST['payment_status'] ?? '');
    $valid_pay = ['unpaid', 'pending_verification', 'paid', 'refund_pending', 'refunded'];

    if ($order_id > 0 && in_array($new_pay, $valid_pay, true)) {
        try {
            $pdo->prepare("UPDATE orders SET payment_status = ? WHERE id = ?")->execute([$new_pay, $order_id]);
            $message = "Payment status updated to <strong>" . strtoupper(str_replace('_', ' ', $new_pay)) . "</strong>!";
            $message_type = "success";
        } catch (PDOException $e) {
            $message = "Error updating payment status: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// 2. DELETE ORDER (POST only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $del_id = (int)($_POST['id'] ?? 0);
    try {
        $stmt = $pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$del_id]);
        $message = "Order deleted successfully!";
        $message_type = "warning";
    } catch (PDOException $e) {
        $message = "Error deleting order: " . $e->getMessage();
        $message_type = "danger";
    }
}

} // end CSRF gate

// 3. FILTER BY STATUS & SEARCH QUERY
$status_filter = trim($_GET['status'] ?? 'all');
$search_q = trim($_GET['q'] ?? '');
$conditions = [];
$params = [];

if ($status_filter !== 'all' && in_array($status_filter, ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered', 'cancelled'])) {
    $conditions[] = "status = ?";
    $params[] = $status_filter;
}
if ($search_q !== '') {
    $conditions[] = "(order_number LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ?)";
    $like = '%' . $search_q . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
$where_clause = !empty($conditions) ? ('WHERE ' . implode(' AND ', $conditions)) : '';

$stmt = $pdo->prepare("SELECT * FROM orders $where_clause ORDER BY id DESC");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Fetch items grouped by order_id for quick preview
$all_order_ids = array_column($orders, 'id');
$items_by_order = [];

if (!empty($all_order_ids)) {
    $in_clause = implode(',', array_fill(0, count($all_order_ids), '?'));
    $items_stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($in_clause)");
    $items_stmt->execute($all_order_ids);
    $raw_items = $items_stmt->fetchAll();

    foreach ($raw_items as $item) {
        $items_by_order[$item['order_id']][] = $item;
    }
}

// Quick Counts
$count_pending = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$count_confirmed = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'confirmed'")->fetchColumn();
$count_preparing = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'preparing'")->fetchColumn();
$count_delivered = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'delivered'")->fetchColumn();

require_once 'header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h4 class="fw-bold mb-1 text-dark">Live Food Orders</h4>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="orders.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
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

<!-- Status Pills & Search Bar -->
<div class="card card-custom p-3 mb-4">
    <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
        <div class="d-flex flex-wrap gap-2 align-items-center">
        <span class="small fw-semibold text-muted me-2"><i class="bi bi-funnel me-1"></i>Filter:</span>
        <a href="orders.php?status=all" class="btn btn-sm rounded-pill <?= $status_filter === 'all' ? 'btn-dark' : 'btn-light border' ?>">
            All Orders (<?= count($orders) ?>)
        </a>
        <a href="orders.php?status=pending" class="btn btn-sm rounded-pill <?= $status_filter === 'pending' ? 'btn-warning text-dark' : 'btn-light border' ?>">
            <i class="bi bi-clock-history me-1"></i> Pending (<?= $count_pending ?>)
        </a>
        <a href="orders.php?status=confirmed" class="btn btn-sm rounded-pill <?= $status_filter === 'confirmed' ? 'btn-primary' : 'btn-light border' ?>">
            <i class="bi bi-check2-circle me-1"></i> Confirmed (<?= $count_confirmed ?>)
        </a>
        <a href="orders.php?status=preparing" class="btn btn-sm rounded-pill <?= $status_filter === 'preparing' ? 'btn-info text-dark' : 'btn-light border' ?>">
            <i class="bi bi-fire me-1"></i> Cooking (<?= $count_preparing ?>)
        </a>
        <a href="orders.php?status=delivered" class="btn btn-sm rounded-pill <?= $status_filter === 'delivered' ? 'btn-success' : 'btn-light border' ?>">
            <i class="bi bi-bag-check-fill me-1"></i> Delivered (<?= $count_delivered ?>)
        </a>
        </div>
        <form method="GET" action="orders.php" class="d-flex gap-2">
            <input type="hidden" name="status" value="<?= htmlspecialchars($status_filter) ?>">
            <input type="text" name="q" class="form-control form-control-sm rounded-pill px-3" placeholder="Search Order #, Name, Phone..." value="<?= htmlspecialchars($search_q) ?>">
            <button type="submit" class="btn btn-sm btn-dark rounded-pill px-3"><i class="bi bi-search"></i></button>
        </form>
    </div>
</div>

<!-- Orders Table -->
<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Order ID &amp; Time</th>
                        <th>Customer Info</th>
                        <th>Delivery Address</th>
                        <th>Items Ordered</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5">
                                <i class="bi bi-inbox fs-1 text-muted d-block mb-2"></i>
                                <h6 class="fw-bold">No orders found</h6>
                                <p class="text-muted small mb-0">No food delivery orders have been received under this filter yet.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $ord): 
                            $ord_items = $items_by_order[$ord['id']] ?? [];
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <strong class="d-block" style="color: var(--brand-red); font-family: monospace; font-size: 0.95rem;">
                                        <?= htmlspecialchars($ord['order_number']) ?>
                                    </strong>
                                    <span class="text-muted small" style="font-size: 0.75rem;">
                                        <i class="bi bi-calendar-event me-1"></i><?= date('d M, h:i A', strtotime($ord['created_at'])) ?>
                                    </span>
                                </td>
                                <td>
                                    <strong class="text-dark d-block"><?= htmlspecialchars($ord['customer_name']) ?></strong>
                                    <a href="tel:<?= htmlspecialchars($ord['customer_phone']) ?>" class="small text-muted text-decoration-none">
                                        <i class="bi bi-telephone-fill text-success me-1"></i><?= htmlspecialchars($ord['customer_phone']) ?>
                                    </a>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border mb-1"><?= htmlspecialchars($ord['delivery_area']) ?></span>
                                    <div class="small text-muted" style="max-width: 260px;">
                                        <?= htmlspecialchars(mb_strimwidth($ord['delivery_address'], 0, 45, '...')) ?>
                                    </div>
                                    <?php if (!empty($ord['order_notes'])): ?>
                                        <span class="badge bg-warning bg-opacity-25 text-dark mt-1" style="font-size: 0.7rem;">
                                            Note: <?= htmlspecialchars(mb_strimwidth($ord['order_notes'], 0, 25, '...')) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="small">
                                        <?php foreach ($ord_items as $item): ?>
                                            <span class="d-block text-dark">
                                                <strong><?= $item['quantity'] ?>x</strong> <?= htmlspecialchars($item['dish_name']) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <strong class="d-block text-dark">Rs. <?= number_format($ord['total_amount'], 0) ?></strong>
                                    <span class="badge bg-light text-secondary border d-inline-block mb-1" style="font-size: 0.68rem;"><?= htmlspecialchars($ord['payment_method'] ?? 'COD') ?></span>
                                    <?php if (!empty($ord['payment_reference'])): ?>
                                        <div class="text-muted" style="font-size: 0.68rem;"><?= htmlspecialchars($ord['payment_reference']) ?></div>
                                    <?php endif; ?>
                                    <form action="orders.php" method="POST" class="mt-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_payment_status">
                                        <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                        <select name="payment_status" class="form-select form-select-sm" onchange="this.form.submit()" style="font-size: 0.72rem; border-radius: 8px;">
                                            <option value="unpaid" <?= ($ord['payment_status'] ?? 'unpaid') === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                                            <option value="pending_verification" <?= ($ord['payment_status'] ?? '') === 'pending_verification' ? 'selected' : '' ?>>Pending Verification</option>
                                            <option value="paid" <?= ($ord['payment_status'] ?? '') === 'paid' ? 'selected' : '' ?>>Paid / Received</option>
                                            <option value="refund_pending" <?= ($ord['payment_status'] ?? '') === 'refund_pending' ? 'selected' : '' ?>>Refund Pending</option>
                                            <option value="refunded" <?= ($ord['payment_status'] ?? '') === 'refunded' ? 'selected' : '' ?>>Refunded</option>
                                        </select>
                                    </form>
                                </td>
                                <td>
                                    <!-- Status Update Form -->
                                    <form action="orders.php" method="POST" class="d-inline-block">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                        <select name="status" class="form-select form-select-sm fw-semibold" onchange="this.form.submit()" style="font-size: 0.8rem; border-radius: 8px;">
                                            <option value="pending" <?= $ord['status'] === 'pending' ? 'selected' : '' ?>>⏳ Pending</option>
                                            <option value="confirmed" <?= $ord['status'] === 'confirmed' ? 'selected' : '' ?>>✔️ Confirmed</option>
                                            <option value="preparing" <?= $ord['status'] === 'preparing' ? 'selected' : '' ?>>🔥 Cooking / Prep</option>
                                            <option value="out_for_delivery" <?= $ord['status'] === 'out_for_delivery' ? 'selected' : '' ?>>🚲 On the Way</option>
                                            <option value="delivered" <?= $ord['status'] === 'delivered' ? 'selected' : '' ?>>✅ Delivered</option>
                                            <option value="cancelled" <?= $ord['status'] === 'cancelled' ? 'selected' : '' ?>>❌ Cancelled</option>
                                        </select>
                                    </form>
                                </td>
                                <td class="text-end pe-4">
                                    <button class="btn btn-sm btn-light border rounded-circle me-1" 
                                            onclick='viewOrderDetails(<?= json_encode($ord) ?>, <?= json_encode($ord_items) ?>)' 
                                            title="View Details">
                                        <i class="bi bi-eye-fill text-primary"></i>
                                    </button>
                                    <form action="orders.php" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this order record?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $ord['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-light border rounded-circle" title="Delete Order">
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

<!-- Order Details Modal -->
<div class="modal fade" id="orderDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <div class="modal-header border-0 pb-0">
                <div>
                    <span class="badge rounded-pill mb-1" style="background-color: var(--brand-red);">ORDER DETAILS</span>
                    <h5 class="modal-title fw-bold text-dark" id="modalOrderNumber"></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="bg-light rounded-3 p-3 mb-3">
                    <div class="row g-2 small">
                        <div class="col-6">
                            <span class="text-muted d-block">Customer:</span>
                            <strong id="modalCustomerName" class="text-dark"></strong>
                        </div>
                        <div class="col-6">
                            <span class="text-muted d-block">Phone:</span>
                            <strong id="modalCustomerPhone" class="text-dark"></strong>
                        </div>
                        <div class="col-12 mt-2">
                            <span class="text-muted d-block">Full Address:</span>
                            <span id="modalCustomerAddress" class="text-dark"></span>
                        </div>
                        <div class="col-12 mt-1" id="modalNotesWrap">
                            <span class="text-muted d-block">Special Instructions:</span>
                            <em id="modalOrderNotes" class="text-dark"></em>
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold mb-2">Dishes Breakdown</h6>
                <div id="modalItemsList" class="border-top border-bottom py-2 mb-3"></div>

                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Subtotal</span>
                    <strong id="modalSubtotal"></strong>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Delivery Charges</span>
                    <strong id="modalDeliveryFee"></strong>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Payment Method</span>
                    <strong id="modalPaymentMethod"></strong>
                </div>
                <div id="modalPaymentRefRow" class="d-flex justify-content-between mb-1 small d-none">
                    <span class="text-muted">Payment Reference</span>
                    <strong id="modalPaymentRef" class="text-break" style="max-width:60%;text-align:right;"></strong>
                </div>
                <div class="d-flex justify-content-between mb-1 small">
                    <span class="text-muted">Payment Status</span>
                    <strong id="modalPaymentStatus"></strong>
                </div>
                <div class="d-flex justify-content-between pt-2 border-top h6 fw-bold mb-0">
                    <span>Total Amount</span>
                    <span id="modalGrandTotal" style="color: var(--brand-red);"></span>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
function viewOrderDetails(ord, items) {
    document.getElementById('modalOrderNumber').textContent = ord.order_number;
    document.getElementById('modalCustomerName').textContent = ord.customer_name;
    document.getElementById('modalCustomerPhone').textContent = ord.customer_phone;
    document.getElementById('modalCustomerAddress').textContent = ord.delivery_address + ' (' + ord.delivery_area + ')';
    
    if (ord.order_notes) {
        document.getElementById('modalNotesWrap').style.display = 'block';
        document.getElementById('modalOrderNotes').textContent = ord.order_notes;
    } else {
        document.getElementById('modalNotesWrap').style.display = 'none';
    }

    var itemsHtml = items.map(function(item) {
        return `
            <div class="d-flex justify-content-between py-1 small">
                <span><strong>${item.quantity}x</strong> ${item.dish_name}</span>
                <strong>Rs. ${Number(item.total_price).toLocaleString()}</strong>
            </div>
        `;
    }).join('');

    document.getElementById('modalItemsList').innerHTML = itemsHtml;
    document.getElementById('modalSubtotal').textContent = 'Rs. ' + Number(ord.subtotal).toLocaleString();
    document.getElementById('modalDeliveryFee').textContent = Number(ord.delivery_fee) > 0 ? 'Rs. ' + Number(ord.delivery_fee).toLocaleString() : 'FREE';
    document.getElementById('modalGrandTotal').textContent = 'Rs. ' + Number(ord.total_amount).toLocaleString();

    // Payment info
    document.getElementById('modalPaymentMethod').textContent = ord.payment_method || 'Cash on Delivery';
    var payStatus = (ord.payment_status || 'unpaid').replace(/_/g, ' ').toUpperCase();
    document.getElementById('modalPaymentStatus').textContent = payStatus;

    var refRow = document.getElementById('modalPaymentRefRow');
    if (ord.payment_reference) {
        document.getElementById('modalPaymentRef').textContent = ord.payment_reference;
        refRow.classList.remove('d-none');
    } else {
        refRow.classList.add('d-none');
    }

    new bootstrap.Modal(document.getElementById('orderDetailsModal')).show();
}
</script>

<?php require_once 'footer.php'; ?>
