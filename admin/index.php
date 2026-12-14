<?php
// admin/index.php - Modern Admin Dashboard
require_once __DIR__ . '/auth.php';
$page_title = "Overview Dashboard";
require_once '../config/db.php';

// Stats
$total_categories = $pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
$active_categories = $pdo->query("SELECT COUNT(*) FROM categories WHERE is_active = 1")->fetchColumn();

$total_dishes = $pdo->query("SELECT COUNT(*) FROM dishes")->fetchColumn();
$available_dishes = $pdo->query("SELECT COUNT(*) FROM dishes WHERE is_available = 1")->fetchColumn();

$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$total_revenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status != 'cancelled'")->fetchColumn();

$total_reservations = $pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$confirmed_reservations = $pdo->query("SELECT COUNT(*) FROM reservations WHERE status = 'confirmed'")->fetchColumn();

// Beverage Studio & Review & AI Stats
$total_beverages = (int)$pdo->query("SELECT COUNT(*) FROM beverage_studio_items")->fetchColumn();
$total_reviews = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews")->fetchColumn();
$avg_rating = (float)$pdo->query("SELECT COALESCE(AVG(rating), 5.0) FROM order_reviews")->fetchColumn();
$total_ai_chats = (int)$pdo->query("SELECT COUNT(*) FROM ai_chat_logs")->fetchColumn();

// Recent 5 orders
$recent_orders = $pdo->query("SELECT * FROM orders ORDER BY id DESC LIMIT 5")->fetchAll();

require_once 'header.php';
?>

<!-- Welcome Banner -->
<div class="card card-custom mb-4 p-4" style="background: linear-gradient(135deg, #941a1a 0%, #701212 65%, #1a1e24 100%); border-color: #3a1a1a !important;">
    <div class="row align-items-center">
        <div class="col-lg-8">
            <div class="d-flex align-items-center gap-3 mb-2">
                <span style="font-size:1.8rem;">👋</span>
                <div>
                    <h2 class="fw-bold mb-0" style="font-size:1.3rem;">Welcome back, <?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></h2>
                    <p class="mb-0" style="font-size:0.8rem;color:rgba(255,255,255,0.5);"><?= date('l, d F Y') ?> &bull; ZOVIO Management Suite</p>
                </div>
            </div>
        </div>
        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
            <a href="orders.php" class="btn btn-brand px-4 py-2 me-2">
                <i class="bi bi-bag-check-fill me-1"></i> Orders
            </a>
            <a href="reservations.php" class="btn btn-brand-outline px-4 py-2">
                <i class="bi bi-calendar-heart-fill me-1"></i> Bookings
            </a>
        </div>
    </div>
</div>

<!-- Stats Row -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left: 3px solid var(--red) !important;">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-label">Food Orders</div>
                    <div class="stat-value"><?= $total_orders ?></div>
                </div>
                <div class="stat-icon" style="background:rgba(224,53,53,0.12);color:var(--red);">
                    <i class="bi bi-bag-check-fill"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="stat-sub" style="color:#fde68a;"><i class="bi bi-clock-history me-1"></i><?= $pending_orders ?> pending</span>
                <a href="orders.php" class="stat-sub text-decoration-none" style="color:var(--red);">Manage →</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left: 3px solid #3b82f6 !important;">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-label">Table Bookings</div>
                    <div class="stat-value"><?= $total_reservations ?></div>
                </div>
                <div class="stat-icon" style="background:rgba(59,130,246,0.12);color:#60a5fa;">
                    <i class="bi bi-calendar-heart-fill"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="stat-sub" style="color:#86efac;"><i class="bi bi-check-circle me-1"></i><?= $confirmed_reservations ?> confirmed</span>
                <a href="reservations.php" class="stat-sub text-decoration-none" style="color:#60a5fa;">Manage →</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left: 3px solid #22c55e !important;">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-label">Total Revenue</div>
                    <div class="stat-value" style="font-size:1.3rem;">Rs. <?= number_format($total_revenue, 0) ?></div>
                </div>
                <div class="stat-icon" style="background:rgba(34,197,94,0.12);color:#4ade80;">
                    <i class="bi bi-cash-stack"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="stat-sub">Excl. cancelled orders</span>
                <a href="orders.php" class="stat-sub text-decoration-none" style="color:#4ade80;">View →</a>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="stat-card" style="border-left: 3px solid #f59e0b !important;">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <div class="stat-label">Menu Items</div>
                    <div class="stat-value"><?= $total_dishes ?></div>
                </div>
                <div class="stat-icon" style="background:rgba(245,158,11,0.12);color:#fbbf24;">
                    <i class="bi bi-egg-fried"></i>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="stat-sub" style="color:#86efac;"><i class="bi bi-check-circle me-1"></i><?= $available_dishes ?> available</span>
                <a href="dishes.php" class="stat-sub text-decoration-none" style="color:#fbbf24;">Catalog →</a>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:rgba(224,53,53,0.12);color:var(--red);">
                    <i class="bi bi-cup-hot-fill"></i>
                </div>
                <div>
                    <div class="stat-label">Beverages</div>
                    <div class="fw-700" style="font-size:1.1rem;font-weight:700;color:var(--text-primary);"><?= $total_beverages ?> Drinks</div>
                </div>
            </div>
            <a href="beverages.php" class="btn btn-brand px-3 py-1" style="font-size:0.78rem;">Manage</a>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:rgba(234,179,8,0.12);color:#fbbf24;">
                    <i class="bi bi-star-fill"></i>
                </div>
                <div>
                    <div class="stat-label">Customer Reviews</div>
                    <div class="fw-700" style="font-size:1.1rem;font-weight:700;color:var(--text-primary);">
                        <?= number_format($avg_rating, 1) ?> ★
                        <span style="font-size:0.8rem;color:var(--text-muted);">(<?= $total_reviews ?>)</span>
                    </div>
                </div>
            </div>
            <a href="reviews.php" class="btn btn-brand-outline px-3 py-1" style="font-size:0.78rem;">View</a>
        </div>
    </div>

    <div class="col-md-4">
        <div class="stat-card d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <div class="stat-icon" style="background:rgba(99,102,241,0.12);color:#818cf8;">
                    <i class="bi bi-stars"></i>
                </div>
                <div>
                    <div class="stat-label">AI Chats</div>
                    <div class="fw-700" style="font-size:1.1rem;font-weight:700;color:var(--text-primary);"><?= $total_ai_chats ?> Sessions</div>
                </div>
            </div>
            <a href="ai-analytics.php" class="btn btn-brand-outline px-3 py-1" style="font-size:0.78rem;">Analytics</a>
        </div>
    </div>
</div>

<!-- Recent Orders -->
<div class="card card-custom overflow-hidden">
    <div class="card-header py-3 px-4 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="fw-bold mb-0" style="color:var(--text-primary);">
                <i class="bi bi-clock-history me-2" style="color:var(--red);"></i>Recent Orders
            </h6>
            <small style="color:var(--text-muted);">Latest customer food delivery orders</small>
        </div>
        <a href="orders.php" class="btn btn-brand-outline px-3 py-1" style="font-size:0.78rem;">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Order #</th>
                    <th>Customer</th>
                    <th>Area</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recent_orders)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5">
                            <i class="bi bi-bag-x" style="font-size:2rem;color:var(--text-muted);display:block;margin-bottom:8px;"></i>
                            <span style="color:var(--text-muted);font-size:0.85rem;">No orders yet</span>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recent_orders as $o):
                        $sc = 'bg-secondary';
                        if ($o['status'] === 'pending')          $sc = 'bg-warning text-dark';
                        elseif ($o['status'] === 'confirmed')    $sc = 'bg-primary';
                        elseif ($o['status'] === 'preparing')    $sc = 'bg-info text-dark';
                        elseif ($o['status'] === 'delivered')    $sc = 'bg-success';
                        elseif ($o['status'] === 'cancelled')    $sc = 'bg-danger';
                    ?>
                    <tr>
                        <td class="ps-4">
                            <strong style="color:var(--red);font-family:monospace;font-size:0.85rem;"><?= htmlspecialchars($o['order_number']) ?></strong>
                            <span style="font-size:0.72rem;color:var(--text-muted);display:block;"><?= date('d M, h:i A', strtotime($o['created_at'])) ?></span>
                        </td>
                        <td>
                            <strong style="color:var(--text-primary);"><?= htmlspecialchars($o['customer_name']) ?></strong>
                            <span style="font-size:0.75rem;color:var(--text-muted);display:block;"><?= htmlspecialchars($o['customer_phone']) ?></span>
                        </td>
                        <td><span class="badge bg-light" style="font-size:0.72rem;"><?= htmlspecialchars(substr($o['delivery_area'], 0, 20)) ?></span></td>
                        <td><strong style="color:var(--text-primary);">Rs. <?= number_format($o['total_amount'], 0) ?></strong></td>
                        <td><span class="badge <?= $sc ?> px-2 py-1" style="font-size:0.7rem;"><?= strtoupper(str_replace('_', ' ', $o['status'])) ?></span></td>
                        <td class="text-end pe-4">
                            <a href="orders.php" class="btn btn-sm btn-brand-outline px-3" style="font-size:0.75rem;">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'footer.php'; ?>
