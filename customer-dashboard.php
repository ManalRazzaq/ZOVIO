<?php
// customer-dashboard.php - Customer Account & History Portal
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';

// Auth Protection: If not logged in, redirect to login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=customer-dashboard.php");
    exit;
}

$user_id = (int)$_SESSION['user_id'];
$message = '';
$message_type = 'success';

// Handle Customer Order Cancellation (pending orders owned by user only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_order'])) {
    $cancel_id = (int)($_POST['order_id'] ?? 0);
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $message = "Invalid or expired security token. Please refresh and try again.";
        $message_type = "danger";
    } elseif ($cancel_id > 0) {
        $chk = $pdo->prepare("SELECT payment_status FROM orders WHERE id = ? AND user_id = ? AND status = 'pending' LIMIT 1");
        $chk->execute([$cancel_id, $user_id]);
        $row = $chk->fetch();
        if ($row) {
            $new_pay_status = (($row['payment_status'] ?? 'unpaid') === 'paid') ? 'refund_pending' : ($row['payment_status'] ?? 'unpaid');
            $pdo->prepare("UPDATE orders SET status = 'cancelled', payment_status = ? WHERE id = ? AND user_id = ?")
                ->execute([$new_pay_status, $cancel_id, $user_id]);
            $message = ($new_pay_status === 'refund_pending')
                ? "Your pending order has been cancelled. Payment status is now marked as Refund Pending."
                : "Your pending order has been cancelled.";
            $message_type = "warning";
        } else {
            $message = "Only your own pending orders can be cancelled.";
            $message_type = "danger";
        }
    }
}

// Handle Profile & Password Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name = trim($_POST['name'] ?? '');
    $new_phone = trim($_POST['phone'] ?? '');
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $message = "Invalid or expired security token. Please refresh and try again.";
        $message_type = "danger";
    } elseif (empty($new_name) || empty($new_phone)) {
        $message = "Name and Phone number are required.";
        $message_type = "danger";
    } elseif (strlen($new_name) < 2) {
        $message = "Full name must be at least 2 characters.";
        $message_type = "danger";
    } elseif (!preg_match('/^03[0-9]{9}$/', $new_phone)) {
        $message = "Phone must be exactly 11 digits starting with 03 (e.g. 03001234567).";
        $message_type = "danger";
    } else {
        try {
            // Update basic info
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            $stmt->execute([$new_name, $new_phone, $user_id]);
            $_SESSION['user_name']  = $new_name;
            $_SESSION['user_phone'] = $new_phone;
            $message = "Profile details updated successfully!";

            // Handle password change if filled
            if (!empty($new_pass)) {
                $passReg = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';
                if (!preg_match($passReg, $new_pass)) {
                    $message = "New password must be 8+ chars with uppercase, lowercase, number & special char (@$!%*?&).";
                    $message_type = "danger";
                } else {
                    $user_stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                    $user_stmt->execute([$user_id]);
                    $curr_hash = $user_stmt->fetchColumn();

                    if (!password_verify($old_pass, $curr_hash)) {
                        $message = "Current password is incorrect. Profile was updated, but password was NOT changed.";
                        $message_type = "warning";
                    } else {
                        $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
                        $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([$new_hash, $user_id]);
                        $message = "Profile and password updated successfully!";
                        $message_type = "success";
                    }
                }
            }
        } catch (PDOException $e) {
            $message = "Update error: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

// Fetch user's current data
$user_stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$user_stmt->execute([$user_id]);
$user = $user_stmt->fetch();

// Fetch user's orders (matched by user_id OR phone OR email)
$orders_stmt = $pdo->prepare("
    SELECT * FROM orders 
    WHERE user_id = ? OR customer_phone = ? OR customer_email = ?
    ORDER BY id DESC
");
$orders_stmt->execute([$user_id, $user['phone'], $user['email']]);
$my_orders = $orders_stmt->fetchAll();

// Fetch items for these orders with photos
$all_order_ids = array_column($my_orders, 'id');
$items_by_order = [];
$reviews_by_order = [];

if (!empty($all_order_ids)) {
    $in_clause = implode(',', array_fill(0, count($all_order_ids), '?'));
    $items_stmt = $pdo->prepare("
        SELECT oi.*, COALESCE(oi.image_url, d.image_url) AS item_thumb 
        FROM order_items oi 
        LEFT JOIN dishes d ON oi.dish_id = d.id 
        WHERE oi.order_id IN ($in_clause)
    ");
    $items_stmt->execute($all_order_ids);
    $raw_items = $items_stmt->fetchAll();
    foreach ($raw_items as $item) {
        $items_by_order[$item['order_id']][] = $item;
    }

    // Fetch order reviews
    $rev_stmt = $pdo->prepare("SELECT * FROM order_reviews WHERE order_id IN ($in_clause)");
    $rev_stmt->execute($all_order_ids);
    $raw_reviews = $rev_stmt->fetchAll();
    foreach ($raw_reviews as $rev) {
        $reviews_by_order[$rev['order_id']] = $rev;
    }
}

// Fetch user's reservations
$res_stmt = $pdo->prepare("
    SELECT r.*, t.table_number, t.seating_area 
    FROM reservations r 
    LEFT JOIN restaurant_tables t ON r.table_id = t.id 
    WHERE r.user_id = ? OR r.customer_phone = ? OR r.customer_email = ?
    ORDER BY r.reservation_date DESC, r.id DESC
");
$res_stmt->execute([$user_id, $user['phone'], $user['email']]);
$my_reservations = $res_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
      <title>ZOVIO</title>
  <link rel="icon" type="image/png" href="uploads/dishes/LOGO.png">
    <!-- Bootstrap 5 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    
    <!-- Modern Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">

    <!-- ZOVIO Dark Mode CSS & JS -->
    <link rel="stylesheet" href="assets/css/dark-mode.css" />
    <script src="assets/js/theme-toggle.js"></script>


    <style>
        :root {
            --fi-red: #941a1a;
            --fi-red-dark: #731313;
            --fi-cream: #faf9f6;
            --fi-ink: #1a1e21;
        }

        body {
              font-family: "Inter", sans-serif;
            background-color: var(--fi-cream);
            color: var(--fi-ink);
        }

        h1, h2, h3, h4, h5, h6 {
              font-family: "Inter", sans-serif;
        }

        .dashboard-navbar {
            background-color: #ffffff;
            border-bottom: 1px solid #ebe5df;
            padding: 14px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }

        .brand-logo-badge {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--fi-red) 0%, var(--fi-red-dark) 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
        }

        .card-custom {
            background: #ffffff;
            border: 1px solid #ede8e3;
            border-radius: 20px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.03);
        }

        .nav-pills-custom .nav-link {
            color: #495057;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 12px;
            margin-right: 8px;
            transition: all 0.2s;
        }

        .nav-pills-custom .nav-link:hover {
            color: var(--fi-red);
            background-color: #fceeee;
        }

        .nav-pills-custom .nav-link.active {
            background-color: var(--fi-red);
            color: #fff;
            box-shadow: 0 4px 12px rgba(148, 26, 26, 0.25);
        }

        .btn-red {
            background-color: var(--fi-red);
            color: #fff;
            border: none;
            font-weight: 600;
            border-radius: 10px;
        }

        .btn-red:hover {
            background-color: var(--fi-red-dark);
            color: #fff;
        }

        .req-item { font-size: 0.75rem; color: #6c757d; display: flex; align-items: center; gap: 5px; margin-bottom: 2px; }
        .req-item.ok { color: #198754; }
        .req-item i { font-size: 0.7rem; }

        /* ── Dark Mode ── */
        [data-theme="dark"] body { background-color: #121417; color: #e2e8f0; }

        [data-theme="dark"] .dashboard-navbar {
            background-color: #1a1e24 !important;
            border-bottom-color: #282c34 !important;
        }
        [data-theme="dark"] .card-custom {
            background-color: #1a1e24 !important;
            border-color: #282c34 !important;
        }
        /* Nav pills */
        [data-theme="dark"] .nav-pills-custom .nav-link {
            color: #94a3b8 !important;
        }
        [data-theme="dark"] .nav-pills-custom .nav-link:hover {
            background-color: rgba(148,26,26,0.15) !important;
            color: #fca5a5 !important;
        }
        [data-theme="dark"] .nav-pills-custom .nav-link.active {
            background-color: #941a1a !important;
            color: #fff !important;
        }
        /* Order items list inside card */
        [data-theme="dark"] .border-bottom { border-color: #282c34 !important; }
        [data-theme="dark"] .border-light { border-color: #282c34 !important; }
        /* Item thumbnail border */
        [data-theme="dark"] img.border { border-color: #333a44 !important; }
        /* Payment badge */
        [data-theme="dark"] .badge.bg-light {
            background-color: #22272e !important;
            color: #e2e8f0 !important;
            border-color: #3e4652 !important;
        }
        /* Order action buttons */
        [data-theme="dark"] .btn-outline-dark {
            border-color: #4a5568 !important;
            color: #e2e8f0 !important;
        }
        [data-theme="dark"] .btn-outline-dark:hover {
            background-color: #2d3748 !important;
            color: #fff !important;
        }
        [data-theme="dark"] .btn-outline-secondary {
            border-color: #4a5568 !important;
            color: #94a3b8 !important;
        }
        [data-theme="dark"] .btn-outline-secondary:hover {
            background-color: #22272e !important;
            color: #e2e8f0 !important;
        }
        /* Special request box in reservations */
        [data-theme="dark"] .bg-light.rounded-3 {
            background-color: #22272e !important;
            color: #94a3b8 !important;
        }
        /* Profile form */
        [data-theme="dark"] .form-control {
            background-color: #22272e !important;
            color: #f1f5f9 !important;
            border-color: #333a44 !important;
        }
        [data-theme="dark"] .form-control:focus {
            background-color: #252b33 !important;
            color: #fff !important;
            border-color: #941a1a !important;
        }
        [data-theme="dark"] .form-control[readonly] {
            background-color: #1a1e24 !important;
            color: #6b7280 !important;
        }
        [data-theme="dark"] .input-group-text {
            background-color: #22272e !important;
            border-color: #333a44 !important;
            color: #94a3b8 !important;
        }
        [data-theme="dark"] .btn-outline-secondary.btn {
            border-color: #4a5568 !important;
            color: #94a3b8 !important;
        }
        /* Password requirements */
        [data-theme="dark"] .req-item { color: #64748b !important; }
        [data-theme="dark"] .req-item.ok { color: #6ee7b7 !important; }
        /* HR */
        [data-theme="dark"] hr { border-color: #282c34 !important; opacity: 1; }
        /* form-text */
        [data-theme="dark"] .form-text { color: #6b7280 !important; }
        /* Reservation status badge variants */
        [data-theme="dark"] .badge.bg-success.bg-opacity-10 {
            background-color: rgba(25,135,84,0.2) !important;
            color: #6ee7b7 !important;
        }
        [data-theme="dark"] .badge.bg-warning.bg-opacity-10 {
            background-color: rgba(234,179,8,0.2) !important;
            color: #fde047 !important;
        }
        [data-theme="dark"] .badge.bg-primary { background-color: #1d4ed8 !important; }
        [data-theme="dark"] .badge.bg-info.text-dark {
            background-color: rgba(6,182,212,0.2) !important;
            color: #67e8f9 !important;
        }
        [data-theme="dark"] .badge.bg-dark { background-color: #374151 !important; }
        [data-theme="dark"] .badge.bg-secondary { background-color: #374151 !important; }
        /* Alert */
        [data-theme="dark"] .alert-success {
            background-color: #0d2e1a !important;
            color: #6ee7b7 !important;
            border-color: #134e2a !important;
        }
        [data-theme="dark"] .alert-danger {
            background-color: #2e0d0d !important;
            color: #fca5a5 !important;
            border-color: #4e1313 !important;
        }
        /* Empty state icons */
        [data-theme="dark"] .text-muted { color: #6b7280 !important; }
        /* Theme toggle button */
        [data-theme="dark"] .theme-toggle-btn {
            background: #252b33 !important;
            color: #f6e05e !important;
            border-color: #3e4652 !important;
        }
    </style>
</head>
<body>

<!-- Header -->
<nav class="dashboard-navbar sticky-top">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
            <div class="brand-logo-badge">
                <i class="bi bi-fire"></i>
            </div>
            <div>
                <strong class="d-block h5 mb-0 fw-bold">ZOVIO</strong>
                <small class="text-muted" style="font-size: 0.72rem;">Customer Portal</small>
            </div>
        </a>
        <div class="d-flex align-items-center gap-2">
            <!-- Theme Toggle -->
            <button class="theme-toggle-btn" title="Toggle Dark/Light Mode">
                <i class="bi bi-moon-stars-fill"></i>
            </button>
            <a href="make-beverage.php" class="btn btn-sm btn-outline-danger rounded-pill px-3 d-none d-sm-inline-flex align-items-center gap-1">
                <i class="bi bi-cup-hot-fill"></i> <span>Live Coffee</span>
            </a>
            <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Order Food
            </a>
            <a href="logout.php" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                <i class="bi bi-box-arrow-right me-1"></i> Sign Out
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <!-- Welcome Card -->
    <div class="card card-custom p-4 mb-4" style="background: linear-gradient(135deg, #941a1a 0%, #751414 100%); color: #fff;">
        <div class="row align-items-center">
            <div class="col-md-8">
                <span class="badge bg-white text-danger px-3 py-1 rounded-pill mb-2 fw-semibold">CUSTOMER DASHBOARD</span>
                <h2 class="fw-bold mb-1" style="font-family: 'Bebas Neue', sans-serif;">Welcome, <?= htmlspecialchars($user['name']) ?></h2>
                <p class="mb-0 text-white-50 small">
                    <i class="bi bi-envelope me-1"></i> <?= htmlspecialchars($user['email']) ?> &bull;
                    <i class="bi bi-telephone ms-2 me-1"></i> <?= htmlspecialchars($user['phone']) ?>
                </p>
            </div>
            <div class="col-md-4 text-md-end mt-3 mt-md-0">
                <!-- Loyalty Points Badge -->
                <div class="d-inline-flex align-items-center gap-2 rounded-3 px-3 py-2 mb-2"
                     style="background:rgba(255,255,255,0.15);border:1px solid rgba(255,255,255,0.25);">
                    <span style="font-size:1.3rem;">🎖️</span>
                    <div class="text-start">
                        <div class="fw-bold text-white" style="font-size:1.1rem;line-height:1.1;">
                            <?= number_format((int)($user['loyalty_points'] ?? 0)) ?>
                        </div>
                        <div class="text-white-50" style="font-size:0.68rem;">ZOVIO Points</div>
                    </div>
                </div>
                <div>
                    <a href="index.php" class="btn btn-light fw-bold px-4 py-2 rounded-pill shadow-sm" style="color: var(--fi-red);">
                        <i class="bi bi-bag-plus me-1"></i> Order Food Now
                    </a>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3 p-3 mb-4" role="alert">
            <?= $message ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Navigation Tabs -->
    <ul class="nav nav-pills nav-pills-custom mb-4" id="pills-tab" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="pills-orders-tab" data-bs-toggle="pill" data-bs-target="#pills-orders" type="button">
                <i class="bi bi-bag-check-fill me-1"></i> My Food Orders (<?= count($my_orders) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="pills-res-tab" data-bs-toggle="pill" data-bs-target="#pills-res" type="button">
                <i class="bi bi-calendar-heart-fill me-1"></i> My Table Bookings (<?= count($my_reservations) ?>)
            </button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="pills-profile-tab" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button">
                <i class="bi bi-gear-fill me-1"></i> Profile &amp; Password
            </button>
        </li>
    </ul>

    <!-- Tab Contents -->
    <div class="tab-content" id="pills-tabContent">
        <!-- 1. MY ORDERS TAB -->
        <div class="tab-pane fade show active" id="pills-orders" role="tabpanel">
            <?php if (empty($my_orders)): ?>
                <div class="card card-custom p-5 text-center">
                    <i class="bi bi-bag-x fs-1 text-muted d-block mb-3"></i>
                    <h5 class="fw-bold">No orders placed yet</h5>
                    <p class="text-muted small mb-4">You haven't ordered any meals yet. Explore our delicious menu today!</p>
                    <a href="index.php" class="btn btn-red px-4 rounded-pill mx-auto">Explore Menu</a>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($my_orders as $ord): 
                        $items = $items_by_order[$ord['id']] ?? [];
                    ?>
                        <div class="col-12">
                            <div class="card card-custom p-4">
                                <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-3 gap-2">
                                    <div>
                                        <strong class="d-block text-dark h5 mb-0" style="color: var(--fi-red) !important; font-family: monospace;">
                                            <?= htmlspecialchars($ord['order_number']) ?>
                                        </strong>
                                        <span class="text-muted small">
                                            Placed on <?= date('d M Y, h:i A', strtotime($ord['created_at'])) ?>
                                        </span>
                                    </div>
                                    <div class="text-end">
                                        <?php 
                                            $badge_class = 'bg-secondary';
                                            $status_text = strtoupper(str_replace('_', ' ', $ord['status']));
                                            if ($ord['status'] === 'pending') $badge_class = 'bg-warning text-dark';
                                            elseif ($ord['status'] === 'confirmed') $badge_class = 'bg-primary';
                                            elseif ($ord['status'] === 'preparing') $badge_class = 'bg-info text-dark';
                                            elseif ($ord['status'] === 'out_for_delivery') $badge_class = 'bg-dark';
                                            elseif ($ord['status'] === 'delivered') $badge_class = 'bg-success';
                                        ?>
                                        <span class="badge <?= $badge_class ?> px-3 py-2 rounded-pill"><?= $status_text ?></span>
                                    </div>
                                </div>

                                <div class="row g-3 align-items-center">
                                    <div class="col-md-7">
                                        <h6 class="fw-bold small text-muted text-uppercase mb-2">Dishes in this Order:</h6>
                                        <div class="small">
                                            <?php foreach ($items as $it): 
                                                $thumb = !empty($it['item_thumb']) ? $it['item_thumb'] : 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=120&q=80';
                                            ?>
                                                <div class="d-flex align-items-center justify-content-between py-2 border-bottom border-light gap-2">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <img src="<?= htmlspecialchars($thumb) ?>" 
                                                             alt="<?= htmlspecialchars($it['dish_name']) ?>" 
                                                             class="rounded-3 shadow-sm border flex-shrink-0" 
                                                             style="width: 44px; height: 44px; object-fit: cover;" 
                                                             onerror="this.src='https://via.placeholder.com/50?text=Food'">
                                                        <div>
                                                            <strong class="d-block text-dark small"><?= htmlspecialchars($it['dish_name']) ?></strong>
                                                            <span class="text-muted" style="font-size: 0.75rem;"><?= (int)$it['quantity'] ?>x &bull; Rs. <?= number_format($it['price'], 0) ?></span>
                                                        </div>
                                                    </div>
                                                    <strong class="small text-dark">Rs. <?= number_format($it['total_price'], 0) ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="mt-2 text-muted small">
                                            <i class="bi bi-geo-alt-fill text-danger me-1"></i> Deliver to: <?= htmlspecialchars($ord['delivery_address']) ?>
                                        </div>
                                    </div>
                                    <div class="col-md-5 text-md-end border-start-md">
                                        <span class="text-muted small d-block">Grand Total (<?= htmlspecialchars($ord['payment_method'] ?? 'COD') ?>):</span>
                                        <h4 class="fw-bold mb-1" style="color: var(--fi-red);">Rs. <?= number_format($ord['total_amount'], 0) ?></h4>
                                        <div class="mb-2">
                                            <span class="badge bg-light text-dark border small">Payment: <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $ord['payment_status'] ?? 'unpaid'))) ?></span>
                                        </div>
                                        <div class="d-flex flex-wrap gap-2 justify-content-md-end">
                                            <a href="order-success.php?id=<?= $ord['id'] ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                                <i class="bi bi-receipt me-1"></i> View Receipt
                                            </a>
                                            <?php if ($ord['status'] === 'pending'): ?>
                                                <form action="customer-dashboard.php" method="POST" class="d-inline" onsubmit="return confirm('Cancel this pending order?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="cancel_order" value="1">
                                                    <input type="hidden" name="order_id" value="<?= $ord['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                                        <i class="bi bi-x-circle me-1"></i> Cancel Order
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (isset($reviews_by_order[$ord['id']])): ?>
                                                <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-2 py-2 rounded-pill small d-inline-flex align-items-center gap-1">
                                                    <i class="bi bi-star-fill text-warning"></i> <?= (int)$reviews_by_order[$ord['id']]['rating'] ?>/5 Rated
                                                </span>
                                            <?php else: ?>
                                                <a href="order-success.php?id=<?= $ord['id'] ?>#feedbackCard" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                    <i class="bi bi-star me-1"></i> Rate Order
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 2. MY RESERVATIONS TAB -->
        <div class="tab-pane fade" id="pills-res" role="tabpanel">
            <?php if (empty($my_reservations)): ?>
                <div class="card card-custom p-5 text-center">
                    <i class="bi bi-calendar-x fs-1 text-muted d-block mb-3"></i>
                    <h5 class="fw-bold">No table reservations found</h5>
                    <p class="text-muted small mb-4">Book your table in advance for zero waiting time and comfortable dining.</p>
                    <a href="reservations.php" class="btn btn-red px-4 rounded-pill mx-auto">Book a Table</a>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($my_reservations as $r): ?>
                        <div class="col-md-6">
                            <div class="card card-custom p-4 h-100">
                                <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                                    <strong style="color: var(--fi-red); font-family: monospace; font-size: 1.05rem;">
                                        <?= htmlspecialchars($r['booking_reference']) ?>
                                    </strong>
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1">
                                        <?= strtoupper($r['status']) ?>
                                    </span>
                                </div>

                                <div class="mb-2">
                                    <small class="text-muted d-block">Reserved Date &amp; Time:</small>
                                    <strong class="text-dark">
                                        <i class="bi bi-calendar3 me-1 text-danger"></i> <?= date('D, d M Y', strtotime($r['reservation_date'])) ?> &bull; <?= htmlspecialchars($r['reservation_time']) ?>
                                    </strong>
                                </div>

                                <div class="mb-2">
                                    <small class="text-muted d-block">Party Size &amp; Table:</small>
                                    <span class="small text-dark">
                                        <strong><?= (int)$r['guest_count'] ?> Guests</strong> &bull; <?= htmlspecialchars($r['table_number'] ?? 'Auto Allocated') ?> (<?= htmlspecialchars($r['seating_area'] ?? 'Indoor') ?>)
                                    </span>
                                </div>

                                <?php if (!empty($r['special_request'])): ?>
                                    <div class="small bg-light rounded-3 p-2 text-muted fst-italic mt-2">
                                        "<?= htmlspecialchars($r['special_request']) ?>"
                                    </div>
                                <?php endif; ?>

                                <div class="mt-auto pt-3 text-end">
                                    <a href="reservation-success.php?ref=<?= htmlspecialchars($r['booking_reference']) ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                        View Pass
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- 3. PROFILE & PASSWORD TAB -->
        <div class="tab-pane fade" id="pills-profile" role="tabpanel">
            <div class="card card-custom p-4 p-md-5" style="max-width: 600px;">
                <h5 class="fw-bold text-dark mb-1">Update Profile &amp; Password</h5>
                <p class="text-muted small mb-4">Keep your contact details updated for swift order delivery.</p>

                <form action="customer-dashboard.php" method="POST" id="profileForm" novalidate>
                    <?= csrf_field() ?>
                    <input type="hidden" name="update_profile" value="1">

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" id="prof_name" class="form-control"
                               value="<?= htmlspecialchars($user['name']) ?>" required>
                        <div class="invalid-feedback" id="profNameError"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address (Read-only)</label>
                        <input type="email" class="form-control bg-light"
                               value="<?= htmlspecialchars($user['email']) ?>" readonly>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="tel" name="phone" id="prof_phone" class="form-control"
                               value="<?= htmlspecialchars($user['phone']) ?>"
                               maxlength="11" placeholder="03001234567" required>
                        <div class="invalid-feedback" id="profPhoneError"></div>
                        <div class="form-text small text-muted">Must be 11 digits starting with 03.</div>
                    </div>

                    <hr class="my-4">
                    <h6 class="fw-bold mb-3">Change Password <span class="text-muted fw-normal small">(Optional)</span></h6>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="old_password" id="prof_old_pass"
                               class="form-control" placeholder="Enter current password">
                    </div>

                    <div class="mb-1">
                        <label class="form-label small fw-semibold">New Password</label>
                        <div class="input-group">
                            <input type="password" name="new_password" id="prof_new_pass"
                                   class="form-control" placeholder="Strong new password">
                            <button class="btn btn-outline-secondary" type="button" id="profTogglePass">
                                <i class="bi bi-eye" id="profEyeIcon"></i>
                            </button>
                        </div>
                        <div class="invalid-feedback" id="profPassError"></div>
                        <div class="form-text small text-muted">Min 8 chars, uppercase, lowercase, number &amp; special char.</div>
                    </div>

                    <div class="mb-4 mt-2" id="profPassReqs" style="display:none;">
                        <div class="req-item" id="preq_len"><i class="bi bi-circle"></i> At least 8 characters</div>
                        <div class="req-item" id="preq_upper"><i class="bi bi-circle"></i> One uppercase (A-Z)</div>
                        <div class="req-item" id="preq_lower"><i class="bi bi-circle"></i> One lowercase (a-z)</div>
                        <div class="req-item" id="preq_num"><i class="bi bi-circle"></i> One number (0-9)</div>
                        <div class="req-item" id="preq_special"><i class="bi bi-circle"></i> One special char (@$!%*?&)</div>
                    </div>

                    <button type="submit" class="btn btn-red px-4 py-2">
                        <i class="bi bi-check2-circle me-1"></i> Save Profile Changes
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Phone: digits only
document.getElementById('prof_phone').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
});

// Password toggle
document.getElementById('profTogglePass').addEventListener('click', function() {
    const f = document.getElementById('prof_new_pass');
    const i = document.getElementById('profEyeIcon');
    f.type = f.type === 'password' ? 'text' : 'password';
    i.className = f.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
});

// Password requirements checker
document.getElementById('prof_new_pass').addEventListener('input', function() {
    const v = this.value;
    const reqBox = document.getElementById('profPassReqs');
    reqBox.style.display = v ? 'block' : 'none';
    checkReq2('preq_len',     v.length >= 8);
    checkReq2('preq_upper',   /[A-Z]/.test(v));
    checkReq2('preq_lower',   /[a-z]/.test(v));
    checkReq2('preq_num',     /\d/.test(v));
    checkReq2('preq_special', /[@$!%*?&]/.test(v));
});

function checkReq2(id, test) {
    const el = document.getElementById(id);
    el.classList.toggle('ok', test);
    el.querySelector('i').className = test ? 'bi bi-check-circle-fill' : 'bi bi-circle';
}

// Form validation
document.getElementById('profileForm').addEventListener('submit', function(e) {
    let valid = true;
    const name  = document.getElementById('prof_name').value.trim();
    const phone = document.getElementById('prof_phone').value.trim();
    const newPw = document.getElementById('prof_new_pass').value;
    const oldPw = document.getElementById('prof_old_pass').value;

    if (name.length < 2) {
        setI('prof_name',  'profNameError',  'Name must be at least 2 characters.');
        valid = false;
    } else { clrI('prof_name', 'profNameError'); }

    if (!/^03[0-9]{9}$/.test(phone)) {
        setI('prof_phone', 'profPhoneError', 'Phone must be 11 digits starting with 03.');
        valid = false;
    } else { clrI('prof_phone', 'profPhoneError'); }

    if (newPw) {
        const passReg = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
        if (!passReg.test(newPw)) {
            setI('prof_new_pass', 'profPassError', 'Password does not meet security requirements above.');
            valid = false;
        } else { clrI('prof_new_pass', 'profPassError'); }
    }

    if (!valid) e.preventDefault();
});

function setI(fId, eId, msg) {
    document.getElementById(fId).classList.add('is-invalid');
    const eEl = document.getElementById(eId);
    eEl.textContent = msg;
    eEl.style.display = 'block';
}
function clrI(fId, eId) {
    document.getElementById(fId).classList.remove('is-invalid');
    document.getElementById(eId).style.display = 'none';
}
</script>
<?php include 'includes/zovio-ai-widget.php'; ?>
</body>
</html>
