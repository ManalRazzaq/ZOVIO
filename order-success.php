<?php
// order-success.php - Order Confirmation & Receipt Screen
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';
require_once 'includes/route_estimator.php';

$is_admin = !empty($_SESSION['admin_logged_in']);
$session_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($session_user_id <= 0 && !$is_admin) {
    header("Location: login.php?redirect=customer-dashboard.php&reason=login_required");
    exit;
}

$order_id = (int)($_GET['id'] ?? 0);
if ($order_id <= 0) {
    header("Location: index.php");
    exit;
}

// Fetch order
$stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order || (!$is_admin && (int)$order['user_id'] !== $session_user_id)) {
    header("Location: customer-dashboard.php");
    exit;
}

// Fetch user loyalty points
$user_points = 0;
if ($session_user_id > 0) {
    $pts_stmt = $pdo->prepare("SELECT loyalty_points FROM users WHERE id = ?");
    $pts_stmt->execute([$session_user_id]);
    $user_points = (int)($pts_stmt->fetchColumn() ?: 0);
}
$points_earned_this_order = (int)($order['points_earned'] ?? 0);

// Fetch order items with thumbnail image
$item_stmt = $pdo->prepare("
    SELECT oi.*, COALESCE(oi.image_url, d.image_url) AS item_thumb 
    FROM order_items oi 
    LEFT JOIN dishes d ON oi.dish_id = d.id 
    WHERE oi.order_id = ?
");
$item_stmt->execute([$order_id]);
$items = $item_stmt->fetchAll();

// Fetch existing feedback for this order if submitted
$rev_stmt = $pdo->prepare("SELECT * FROM order_reviews WHERE order_id = ?");
$rev_stmt->execute([$order_id]);
$existing_review = $rev_stmt->fetch();

// Compute delivery timing & A* route estimation linked with Live Delivery Dispatch
$total_items = 0;
foreach ($items as $it) {
    $total_items += max(1, (int)($it['quantity'] ?? 1));
}
$total_items = max(1, $total_items);
$eta = zovioEstimateOrderTiming(
    (string)($order['delivery_area'] ?? ''),
    $total_items,
    $order['created_at'] ?? null,
    (string)($order['status'] ?? 'pending')
);
$live_route_url = 'ai-route-planner.php?' . http_build_query([
    'goal'     => $eta['goal'],
    'items'    => min(20, $total_items),
    'order'    => $order['order_number'],
    'order_id' => (int)$order['id'],
    'auto'     => 1,
]);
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
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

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
            /* font-family: 'Plus Jakarta Sans', sans-serif; */
             /* font-family: "Bricolage Grotesque", sans-serif; */
              font-family: "Inter", sans-serif;
            background-color: var(--fi-cream);
            color: var(--fi-ink);
        }

        h1, h2, h3, h4, h5, h6 {
             /* font-family: 'Bricolage Grotesque', sans-serif; */
             font-family: "Inter", sans-serif;
        }

        .card-custom {
            background: #ffffff;
            border: 1px solid #ede8e3;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.04);
        }

        .success-icon-box {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background-color: #e8f5e9;
            color: #2e7d32;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.8rem;
            margin: 0 auto 16px;
        }

        .btn-red {
            background-color: var(--fi-red);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 10px 24px;
            border-radius: 12px;
            transition: all 0.2s;
        }

        .btn-red:hover {
            background-color: var(--fi-red-dark);
            color: #fff;
        }

        /* Order Tracking Steps */
        .track-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
            flex: 1;
            text-align: center;
        }

        .track-step:not(:last-child)::after {
            content: '';
            position: absolute;
            top: 18px;
            left: 50%;
            width: 100%;
            height: 3px;
            background-color: #e0e0e0;
            z-index: 1;
        }

        .track-step.active:not(:last-child)::after {
            background-color: var(--fi-red);
        }

        .step-circle {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            position: relative;
            z-index: 2;
            margin-bottom: 8px;
        }

        .track-step.active .step-circle {
            background-color: var(--fi-red);
            color: #fff;
            box-shadow: 0 4px 12px rgba(148, 26, 26, 0.35);
        }

        .step-label {
            font-size: 0.75rem;
            font-weight: 600;
            color: #6c757d;
        }

        .track-step.active .step-label {
            color: var(--fi-red);
            
        }

        /* Feedback card */
        #feedbackCard {
            background: linear-gradient(135deg, rgba(148,26,26,0.04) 0%, rgba(255,255,255,1) 100%);
        }

        /* Refresh button spin */
        @keyframes spin { to { transform: rotate(360deg); } }
        .spin { display: inline-block; animation: spin 0.6s linear; }

        /* Route Simulation Card */
        .route-sim-card {
            background: linear-gradient(135deg, #fff8f8 0%, #fff 100%);
        }
        .route-sim-header {
            background: rgba(148,26,26,0.06);
            border-bottom: 1px solid #f0dada;
        }

        /* ── Dark Mode Overrides (order-success specific) ── */
        [data-theme="dark"] body {
            background-color: #121417;
            color: #e2e8f0;
        }
        [data-theme="dark"] .card-custom {
            background-color: #1a1e24 !important;
            border-color: #282c34 !important;
        }
        /* "MISSION ACCOMPLISHED" italic text */
        [data-theme="dark"] .mission-text {
            color: #f1f5f9 !important;
        }
        /* Order reference dashed box */
        [data-theme="dark"] .order-ref-box {
            background-color: #22272e !important;
            border-color: #3e4652 !important;
        }
        /* Tracking step connector line */
        [data-theme="dark"] .track-step:not(:last-child)::after {
            background-color: #333a44 !important;
        }
        [data-theme="dark"] .track-step.active:not(:last-child)::after {
            background-color: var(--fi-red) !important;
        }
        [data-theme="dark"] .step-circle {
            background: #2d333b !important;
            color: #94a3b8 !important;
        }
        [data-theme="dark"] .track-step.active .step-circle {
            background-color: var(--fi-red) !important;
            color: #fff !important;
        }
        [data-theme="dark"] .step-label {
            color: #94a3b8 !important;
        }
        [data-theme="dark"] .track-step.active .step-label {
            color: #fca5a5 !important;
        }
        /* Table inside card */
        [data-theme="dark"] .table {
            color: #e2e8f0 !important;
            border-color: #282c34 !important;
        }
        [data-theme="dark"] .table thead th,
        [data-theme="dark"] .table-light th {
            background-color: #22272e !important;
            color: #f8f9fa !important;
            border-color: #282c34 !important;
        }
        [data-theme="dark"] .table td,
        [data-theme="dark"] .table tfoot td {
            border-color: #282c34 !important;
            color: #e2e8f0 !important;
        }
        [data-theme="dark"] .table tbody tr {
            background-color: #1a1e24 !important;
        }
        [data-theme="dark"] .table tbody tr td {
            background-color: #1a1e24 !important;
            color: #e2e8f0 !important;
            border-color: #282c34 !important;
        }
        [data-theme="dark"] .table tfoot tr td {
            background-color: #1a1e24 !important;
            color: #e2e8f0 !important;
            border-color: #282c34 !important;
        }
        [data-theme="dark"] .table strong {
            color: #f8f9fa !important;
        }
        [data-theme="dark"] .table small {
            color: #94a3b8 !important;
        }
        /* Delivery info row (bg-light) */
        [data-theme="dark"] .delivery-info-box {
            background-color: #22272e !important;
        }
        /* Feedback card gradient */
        [data-theme="dark"] #feedbackCard {
            background: #1e2228 !important;
            border-color: #282c34 !important;
        }
        /* Feedback tag chips */
        [data-theme="dark"] .feedback-chip {
            background-color: #22272e !important;
            color: #e2e8f0 !important;
            border-color: #3e4652 !important;
        }
        [data-theme="dark"] .feedback-chip.active-chip {
            background-color: #941a1a !important;
            color: #fff !important;
            border-color: #941a1a !important;
        }
        /* Feedback modal star picker bg */
        [data-theme="dark"] #modalStarPicker ~ * ,
        [data-theme="dark"] .bg-light.rounded-3 {
            background-color: #22272e !important;
            color: #e2e8f0 !important;
        }
        /* Route sim card */
        [data-theme="dark"] .route-sim-card {
            background: #1a1e24 !important;
            border-color: #282c34 !important;
        }
        [data-theme="dark"] .route-sim-header {
            background: rgba(148,26,26,0.18) !important;
            border-bottom-color: #3a1a1a !important;
        }
        /* Sim step pills — pending state */
        [data-theme="dark"] #routeStepsRow .rounded-pill[style*="background:#f1f5f9"] {
            background: #2d333b !important;
            color: #94a3b8 !important;
            border-color: #3e4652 !important;
        }
        /* Sim stats boxes */
        [data-theme="dark"] #routeStatsRow .bg-light {
            background-color: #22272e !important;
            border-color: #333a44 !important;
        }
        /* Bottom action buttons area */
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
        /* "Open full route lab" link */
        [data-theme="dark"] .route-sim-card a[style*="color:#941a1a"] {
            color: #fca5a5 !important;
        }
        /* Delivery ETA Timing Card */
        .eta-timing-card {
            background: linear-gradient(135deg, rgba(148, 26, 26, 0.05) 0%, #fffaf5 100%);
            border: 1px solid rgba(148, 26, 26, 0.18);
            border-radius: 16px;
            padding: 16px 18px;
            text-align: left;
        }
        .eta-icon-badge {
            width: 46px;
            height: 46px;
            border-radius: 14px;
            background: rgba(148, 26, 26, 0.12);
            color: var(--fi-red);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
        }
        .eta-meta-pill {
            background: #ffffff;
            border: 1px solid #eadfd6;
            border-radius: 999px;
            padding: 4px 10px;
            font-size: 0.74rem;
            font-weight: 600;
            color: #374151;
        }
        [data-theme="dark"] .eta-timing-card {
            background: linear-gradient(135deg, rgba(148, 26, 26, 0.18) 0%, #1e232a 100%) !important;
            border-color: #3d2424 !important;
        }
        [data-theme="dark"] .eta-icon-badge {
            background: rgba(148, 26, 26, 0.3) !important;
            color: #fca5a5 !important;
        }
        [data-theme="dark"] .eta-meta-pill {
            background: #22272e !important;
            border-color: #374151 !important;
            color: #e2e8f0 !important;
        }
        /* hr divider */
        [data-theme="dark"] hr {
            border-color: #282c34 !important;
            opacity: 1;
        }
    </style>
</head>
<body>

<div class="container py-5">
    <div class="mx-auto" style="max-width: 720px;">
        <div class="card card-custom p-4 p-md-5 text-center mb-4">
            <div class="success-icon-box">
                <i class="bi bi-check-circle-fill"></i>
            </div>
            
            <span class="px-3 py-1 mb-2 mission-text" style="font-size: 1.2rem; font-style: italic; font-weight: 800; color: #0c100c;">
                MISSION ACCOMPLISHED!
            </span>
            <h2 class="fw-bold mb-1 text-dark" style="font-family: 'Bebas Neue', sans-serif;">Thank You for Your Order!</h2>
            <p class="text-muted small mb-3">Your delicious food is being freshly prepared in our kitchen.</p>

            <div class="order-ref-box p-3 rounded-4 mb-4" style="border: 1.5px dashed #ded8d2;">
                <span class="text-muted small d-block mb-1">Your Order Reference Number</span>
                <h3 class="fw-bold mb-0" style="color: var(--fi-red); letter-spacing: 1px; font-family: 'Bebas Neue', sans-serif;"><?= htmlspecialchars($order['order_number']) ?></h3>
            </div>

            <!-- Loyalty Points Banner -->
            <?php if ($points_earned_this_order > 0): ?>
            <div class="d-flex align-items-center justify-content-between rounded-3 px-3 py-2 mb-3"
                 style="background:linear-gradient(135deg,rgba(234,179,8,0.12),rgba(251,191,36,0.06));border:1px solid rgba(234,179,8,0.3);">
                <div class="d-flex align-items-center gap-2">
                    <span style="font-size:1.4rem;">🎖️</span>
                    <div class="text-start">
                        <div class="fw-bold small" style="color:#92400e;">+<?= $points_earned_this_order ?> Points Earned!</div>
                        <div class="text-muted" style="font-size:0.72rem;">1 point per Rs. 10 spent</div>
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold" style="color:#b45309;font-size:1.05rem;"><?= number_format($user_points) ?></div>
                    <div class="text-muted" style="font-size:0.68rem;">Total Points</div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Live Status Tracker -->
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">                <span id="liveStatusPill" class="d-inline-flex align-items-center px-3 py-1 rounded-pill fw-semibold small"
                      style="background:rgba(245,158,11,0.13);color:#f59e0b;border:1px solid rgba(245,158,11,0.3);transition:all 0.3s;">
                    <i class="bi bi-receipt me-1"></i> Order Received
                </span>
                <div class="d-flex align-items-center gap-2">
                    <span id="liveRefreshTimer" class="text-muted" style="font-size:0.72rem;"></span>
                    <button id="manualRefreshBtn" type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" style="font-size:0.72rem;">
                        <i class="bi bi-arrow-clockwise me-1"></i> Refresh
                    </button>
                </div>
            </div>

            <!-- Order Timeline / Tracking -->
            <div class="d-flex justify-content-between mb-4 mt-2 px-2">
                <div class="track-step active">
                    <div class="step-circle"><i class="bi bi-receipt"></i></div>
                    <span class="step-label">Received</span>
                </div>
                <div class="track-step <?= in_array($order['status'], ['confirmed', 'preparing', 'out_for_delivery', 'delivered']) ? 'active' : '' ?>">
                    <div class="step-circle"><i class="bi bi-check2"></i></div>
                    <span class="step-label">Confirmed</span>
                </div>
                <div class="track-step <?= in_array($order['status'], ['preparing', 'out_for_delivery', 'delivered']) ? 'active' : '' ?>">
                    <div class="step-circle"><i class="bi bi-fire"></i></div>
                    <span class="step-label">Cooking</span>
                </div>
                <div class="track-step <?= in_array($order['status'], ['out_for_delivery', 'delivered']) ? 'active' : '' ?>">
                    <div class="step-circle"><i class="bi bi-bicycle"></i></div>
                    <span class="step-label">On the Way</span>
                </div>
                <div class="track-step <?= $order['status'] === 'delivered' ? 'active' : '' ?>">
                    <div class="step-circle"><i class="bi bi-house-door-fill"></i></div>
                    <span class="step-label">Delivered</span>
                </div>
            </div>

            <!-- Estimated Delivery Timing & Live Route Link -->
            <?php
                $st = $order['status'];
                if ($st === 'delivered') {
                    $eta_headline = 'Order Delivered!';
                    $eta_sub = 'Delivered to ' . ($order['delivery_area'] ?: $eta['goal']) . ' via ' . implode(' → ', $eta['path']);
                } elseif ($st === 'cancelled') {
                    $eta_headline = 'Order Cancelled';
                    $eta_sub = 'This order was cancelled and will not be dispatched.';
                } else {
                    $eta_headline = 'Estimated Delivery: ' . $eta['eta_min'] . '–' . $eta['eta_max'] . ' mins';
                    $eta_sub = 'Expected by ' . $eta['expected_time_formatted'] . ' (Karachi Time)';
                }
            ?>
            <div class="eta-timing-card mb-4" id="deliveryTimingCard">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="eta-icon-badge">
                            <i class="bi bi-clock-history"></i>
                        </div>
                        <div>
                            <div class="fw-bold text-dark" id="etaHeadline" style="font-size: 1.05rem;">
                                <?= htmlspecialchars($eta_headline) ?>
                            </div>
                            <div class="small text-muted" id="etaStatusMessage">
                                <?= htmlspecialchars($eta_sub) ?>
                            </div>
                        </div>
                    </div>
                    <div class="text-md-end">
                        <span id="etaCountdownBadge" class="badge rounded-pill px-3 py-2 fw-semibold"
                              style="background: rgba(148, 26, 26, 0.12); color: var(--fi-red); font-size: 0.78rem;">
                            <?php if ($st === 'delivered'): ?>
                                ✅ Completed
                            <?php elseif ($st === 'cancelled'): ?>
                                ❌ Cancelled
                            <?php else: ?>
                                ~<?= (int)$eta['total_min'] ?> mins total
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top align-items-center justify-content-between">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <span class="eta-meta-pill"><i class="bi bi-fire text-danger me-1"></i>Prep ~<?= (int)$eta['prep_min'] ?> min</span>
                        <span class="eta-meta-pill"><i class="bi bi-bicycle text-primary me-1"></i>Ride ~<?= (int)$eta['travel_min'] ?> min (<?= number_format($eta['distance_km'], 1) ?> km)</span>
                        <span class="eta-meta-pill"><i class="bi bi-speedometer2 text-warning me-1"></i><?= htmlspecialchars($eta['traffic_label']) ?></span>
                    </div>
                    <a href="<?= htmlspecialchars($live_route_url) ?>" class="btn btn-sm btn-red rounded-pill px-3 py-1" style="font-size: 0.78rem;">
                        <i class="bi bi-geo-alt-fill me-1"></i> Track on Live Route Map
                    </a>
                </div>
                <div class="small text-muted mt-2">
                    <i class="bi bi-signpost-split me-1 text-danger"></i>
                    <strong>A* Route:</strong> <?= htmlspecialchars(implode(' → ', $eta['path'])) ?>
                </div>
            </div>

            <hr class="my-4">

            <!-- Order Details Table -->
            <div class="text-start">
                <h6 class="fw-bold mb-3 text-dark text-uppercase" style=" ">Order Summary &amp; Bill</h6>
                <div class="table-responsive mb-3">
                    <table class="table align-middle">
                        <thead class="table-light">
                            <tr>
                                <th class="text-uppercase" style="font-family: "Inter", sans-serif;">Item</th>
                                <th class="text-center text-uppercase" style="style="font-family: "Inter", sans-serif;"">Qty</th>
                                <th class="text-end text-uppercase "; ">Price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): 
                                $thumb = !empty($item['item_thumb']) ? $item['item_thumb'] : 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=120&q=80';
                            ?>
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= htmlspecialchars($thumb) ?>" 
                                                 alt="<?= htmlspecialchars($item['dish_name']) ?>" 
                                                 class="rounded-3 shadow-sm border flex-shrink-0" 
                                                 style="width: 52px; height: 52px; object-fit: cover;" 
                                                 onerror="this.src='https://via.placeholder.com/60?text=Food'">
                                            <div>
                                                <strong class="text-dark d-block"><?= htmlspecialchars($item['dish_name']) ?></strong>
                                                <small class="text-muted">Unit: Rs. <?= number_format($item['price'], 0) ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center fw-bold"><?= (int)$item['quantity'] ?></td>
                                    <td class="text-end fw-bold" style="color: var(--fi-red);">Rs. <?= number_format($item['total_price'], 0) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2" class="text-muted small">Subtotal</td>
                                <td class="text-end small">Rs. <?= number_format($order['subtotal'], 0) ?></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="text-muted small">Delivery Charges</td>
                                <td class="text-end small"><?= $order['delivery_fee'] > 0 ? 'Rs. ' . number_format($order['delivery_fee'], 0) : 'FREE' ?></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="fw-bold h6 mb-0">Total Payable (<?= htmlspecialchars($order['payment_method'] ?? 'COD') ?>)</td>
                                <td class="text-end fw-bold h5 mb-0" style="color: var(--fi-red);">Rs. <?= number_format($order['total_amount'], 0) ?></td>
                            </tr>
                            <tr>
                                <td colspan="2" class="text-muted small">Payment Status</td>
                                <td class="text-end small fw-semibold">
                                    <?= htmlspecialchars(strtoupper(str_replace('_', ' ', $order['payment_status'] ?? 'unpaid'))) ?>
                                    <?php if (!empty($order['payment_reference'])): ?>
                                        <span class="text-muted fw-normal"> (<?= htmlspecialchars($order['payment_reference']) ?>)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="delivery-info-box row g-3 bg-light rounded-3 p-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Deliver To:</small>
                        <strong class="text-dark"><?= htmlspecialchars($order['customer_name']) ?></strong>
                        <div class="small text-muted"><?= htmlspecialchars($order['customer_phone']) ?></div>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Delivery Address:</small>
                        <span class="small text-dark"><?= nl2br(htmlspecialchars($order['delivery_address'])) ?> (<?= htmlspecialchars($order['delivery_area']) ?>)</span>
                    </div>
                </div>

                <div class="card border rounded-4 p-4 mt-4 text-center shadow-sm" id="feedbackCard">                    
                    <h5 class="fw-bold mb-1 text-dark">How Was Your Order Experience?</h5>
                    <p class="text-muted small mb-3">Your rating helps us cook better and deliver faster!</p>

                    <div id="feedbackResultBox">
                        <?php if ($existing_review): ?>
                            <div class="alert alert-success d-inline-block px-4 py-2 rounded-pill mb-0 shadow-sm">
                                <span class="fw-bold text-success">
                                    ⭐ You Rated <?= (int)$existing_review['rating'] ?>/5 Stars — Thank you for your feedback!
                                </span>
                                <?php if (!empty($existing_review['feedback_tags'])): ?>
                                    <div class="small text-muted mt-1">Tags: <?= htmlspecialchars($existing_review['feedback_tags']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <!-- Interactive 5-Star Selector -->
                            <div class="d-flex justify-content-center gap-2 mb-3" id="quickStarRating">
                                <?php for ($s = 1; $s <= 5; $s++): ?>
                                    <i class="bi bi-star-fill fs-2 rating-star" data-rating="<?= $s ?>" style="cursor: pointer; color: #ffc107; transition: transform 0.15s ease;"></i>
                                <?php endfor; ?>
                            </div>
                            <button type="button" class="btn btn-red rounded-pill px-4 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#feedbackModal">
                                <i class="bi bi-chat-heart-fill me-1"></i> Give Order Feedback
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Feedback Modal -->
            <div class="modal fade" id="feedbackModal" tabindex="-1">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content rounded-4 border-0 shadow-lg">
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title fw-bold text-dark"><i class="bi bi-star-half text-warning me-2"></i>Rate Order (#<?= htmlspecialchars($order['order_number']) ?>)</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body pt-2 text-start">
                            <form id="orderFeedbackForm">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <input type="hidden" name="rating" id="modalRatingVal" value="5">

                                <!-- Star Picker Box -->
                                <div class="text-center py-3 mb-3 bg-light rounded-3">
                                    <span class="d-block small text-muted mb-1">Your Overall Rating</span>
                                    <div class="d-flex justify-content-center gap-2 fs-3 mb-1" id="modalStarPicker">
                                        <i class="bi bi-star-fill text-warning modal-star" data-val="1" style="cursor:pointer;"></i>
                                        <i class="bi bi-star-fill text-warning modal-star" data-val="2" style="cursor:pointer;"></i>
                                        <i class="bi bi-star-fill text-warning modal-star" data-val="3" style="cursor:pointer;"></i>
                                        <i class="bi bi-star-fill text-warning modal-star" data-val="4" style="cursor:pointer;"></i>
                                        <i class="bi bi-star-fill text-warning modal-star" data-val="5" style="cursor:pointer;"></i>
                                    </div>
                                    <span class="small fw-bold text-dark" id="ratingMoodText">5.0 - Exceptional &amp; Delicious!</span>
                                </div>

                                <!-- Quick Broadway Tag Chips -->
                                <label class="form-label small fw-semibold text-dark">What did you love most?</label>
                                <div class="d-flex flex-wrap gap-2 mb-3" id="feedbackTagChips">
                                    <span class="badge rounded-pill border p-2 text-dark feedback-chip active-chip" data-tag="Hot & Fresh" style="cursor:pointer;"><i class="bi bi-check2 me-1"></i> Hot &amp; Fresh</span>
                                    <span class="badge rounded-pill border p-2 text-dark feedback-chip active-chip" data-tag="Delicious Taste" style="cursor:pointer;"><i class="bi bi-check2 me-1"></i>Delicious Taste</span>
                                    <span class="badge rounded-pill border p-2 text-dark feedback-chip active-chip" data-tag="Fast Delivery" style="cursor:pointer;"><i class="bi bi-check2 me-1"></i>Fast Delivery</span>
                                    <span class="badge rounded-pill border p-2 text-dark feedback-chip" data-tag="Great Packaging" style="cursor:pointer;"><i class="bi bi-plus me-1"></i>Great Packaging</span>
                                    <span class="badge rounded-pill border p-2 text-dark feedback-chip" data-tag="Value for Money" style="cursor:pointer;"><i class="bi bi-plus me-1"></i>Value for Money</span>
                                    <span class="badge rounded-pill border p-2 text-dark feedback-chip" data-tag="Generous Portion" style="cursor:pointer;"><i class="bi bi-plus me-1"></i>Generous Portion</span>
                                </div>

                                <!-- Comments -->
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold text-dark">Review Comments / Suggestions</label>
                                    <textarea name="comment" id="feedbackComment" class="form-control rounded-3" rows="3" placeholder="Tell us how the food and service was..."></textarea>
                                </div>

                                <button type="submit" id="submitFeedbackBtn" class="btn btn-red w-100 rounded-pill py-2 fw-semibold">
                                    <i class="bi bi-send-fill me-1"></i> Submit My Feedback
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 d-flex flex-wrap gap-2 justify-content-center">
                <a href="index.php" class="btn btn-red px-4">
                    <i class="bi bi-arrow-left me-1"></i> Order More Food
                </a>
                <a href="<?= htmlspecialchars($live_route_url) ?>" class="btn btn-outline-danger rounded-pill px-4">
                    <i class="bi bi-map-fill me-1"></i> Live Route Estimation
                </a>
                <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-4">
                    <i class="bi bi-printer me-1"></i> Print Receipt
                </button>
            </div>
        </div>

        <!-- AI Route Simulation (Inline — linked with Live Delivery Dispatch) -->
        <div class="card card-custom route-sim-card overflow-hidden mb-4" id="routeSimCard">
            <div class="route-sim-header px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h6 class="fw-bold mb-0 text-dark">
                        <i class="bi bi-diagram-3-fill text-danger me-2"></i>AI Live Route Estimation (A* Search)
                    </h6>
                    <small class="text-muted">
                        SMCHS Kitchen → <?= htmlspecialchars($eta['goal']) ?> (<?= htmlspecialchars($order['delivery_area'] ?: $eta['goal']) ?>)
                    </small>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" id="simPlayBtn" class="btn btn-sm btn-red rounded-pill px-3 py-1" style="font-size:0.75rem;">
                        <i class="bi bi-play-fill me-1"></i> Animate
                    </button>
                    <button type="button" id="simResetBtn" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-1" style="font-size:0.75rem;">
                        <i class="bi bi-arrow-counterclockwise"></i>
                    </button>
                    <a href="<?= htmlspecialchars($live_route_url) ?>" class="small fw-semibold text-decoration-none ms-1" style="color:#941a1a;">
                        Open full route lab <i class="bi bi-box-arrow-up-right ms-1"></i>
                    </a>
                </div>
            </div>
            <div class="p-4">
                <div id="routeStepsRow" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <span class="text-muted small"><i class="bi bi-clock me-1"></i> Loading A* optimal route…</span>
                </div>
                <div id="routeStatsRow" class="row g-2 text-center">
                    <div class="col-4">
                        <div class="bg-light border rounded-3 p-2">
                            <div class="small text-muted" style="font-size:0.7rem;">Distance</div>
                            <div class="fw-bold text-dark" id="statKm"><?= number_format($eta['distance_km'], 1) ?> km</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-light border rounded-3 p-2">
                            <div class="small text-muted" style="font-size:0.7rem;">Est. Delivery</div>
                            <div class="fw-bold text-danger" id="statTime">~<?= (int)$eta['total_min'] ?> min</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="bg-light border rounded-3 p-2">
                            <div class="small text-muted" style="font-size:0.7rem;">A* Expanded</div>
                            <div class="fw-bold text-dark" id="statNodes"><?= (int)$eta['nodes_expanded'] ?> nodes</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Automatically wipe client cart from localStorage after successful order placement
    localStorage.removeItem('foods_inn_cart');

    // =============================================
    // LIVE ORDER STATUS REFRESH (every 30 seconds)
    // =============================================
    (function() {
        var ORDER_ID     = <?= (int)$order['id'] ?>;
        var CURRENT_STATUS = <?= json_encode($order['status']) ?>;

        var STATUS_CONFIG = {
            'pending':          { step: 0, label: 'Order Received',   icon: 'bi-receipt',       color: '#f59e0b' },
            'confirmed':        { step: 1, label: 'Order Confirmed',   icon: 'bi-check2',        color: '#0d6efd' },
            'preparing':        { step: 2, label: 'Cooking Now',       icon: 'bi-fire',          color: '#f97316' },
            'out_for_delivery': { step: 3, label: 'On the Way!',       icon: 'bi-bicycle',       color: '#8b5cf6' },
            'delivered':        { step: 4, label: 'Delivered!',        icon: 'bi-house-door-fill', color: '#22c55e' },
            'cancelled':        { step: -1, label: 'Cancelled',        icon: 'bi-x-circle',      color: '#ef4444' }
        };

        var STEP_KEYS = ['pending', 'confirmed', 'preparing', 'out_for_delivery', 'delivered'];

        // Status pill & ETA timing elements
        var pillEl = document.getElementById('liveStatusPill');
        var timerEl = document.getElementById('liveRefreshTimer');
        var etaHeadlineEl = document.getElementById('etaHeadline');
        var etaMsgEl = document.getElementById('etaStatusMessage');
        var etaBadgeEl = document.getElementById('etaCountdownBadge');
        var ETA_DATA = <?= json_encode($eta) ?>;
        var countdown = 30;
        var intervalId = null;

        function refreshEtaBanner(status) {
            if (!etaHeadlineEl || !etaMsgEl || !etaBadgeEl) return;
            if (status === 'delivered') {
                etaHeadlineEl.textContent = 'Order Delivered!';
                etaMsgEl.textContent = 'Delivered to ' + ETA_DATA.area + ' via ' + ETA_DATA.path.join(' → ');
                etaBadgeEl.textContent = '✅ Completed';
                etaBadgeEl.style.background = 'rgba(34, 197, 94, 0.14)';
                etaBadgeEl.style.color = '#16a34a';
                return;
            }
            if (status === 'cancelled') {
                etaHeadlineEl.textContent = 'Order Cancelled';
                etaMsgEl.textContent = 'This order was cancelled and will not be dispatched.';
                etaBadgeEl.textContent = '❌ Cancelled';
                etaBadgeEl.style.background = 'rgba(239, 68, 68, 0.14)';
                etaBadgeEl.style.color = '#dc2626';
                return;
            }

            var minsLeft = Math.ceil((ETA_DATA.eta_ts_ms - Date.now()) / 60000);
            if (status === 'out_for_delivery') {
                etaHeadlineEl.textContent = minsLeft > 1
                    ? 'Rider On The Way · Arriving in ~' + minsLeft + ' mins'
                    : 'Rider Arriving Any Moment!';
                etaMsgEl.textContent = 'En route via ' + ETA_DATA.path.join(' → ') + ' · Expected by ' + ETA_DATA.expected_time_formatted;
            } else if (status === 'preparing') {
                etaHeadlineEl.textContent = 'Cooking Now · Est. Delivery ' + ETA_DATA.eta_min + '–' + ETA_DATA.eta_max + ' mins';
                etaMsgEl.textContent = 'Freshly preparing in SMCHS kitchen · Expected by ' + ETA_DATA.expected_time_formatted;
            } else {
                etaHeadlineEl.textContent = 'Estimated Delivery: ' + ETA_DATA.eta_min + '–' + ETA_DATA.eta_max + ' mins';
                etaMsgEl.textContent = 'Expected by ' + ETA_DATA.expected_time_formatted + ' (Karachi Time)';
            }

            if (minsLeft > 1) {
                etaBadgeEl.textContent = '~' + minsLeft + ' min left · By ' + ETA_DATA.expected_time_formatted;
            } else if (minsLeft >= 0) {
                etaBadgeEl.textContent = 'Arriving shortly · By ' + ETA_DATA.expected_time_formatted;
            } else {
                etaBadgeEl.textContent = 'Arriving soon';
            }
        }

        function updateStatusUI(newStatus) {
            var cfg = STATUS_CONFIG[newStatus] || STATUS_CONFIG['pending'];

            // Update pill
            if (pillEl) {
                pillEl.innerHTML = '<i class="bi ' + cfg.icon + ' me-1"></i>' + cfg.label;
                pillEl.style.background = cfg.color + '22';
                pillEl.style.color = cfg.color;
                pillEl.style.borderColor = cfg.color + '55';
            }

            // Update tracker steps
            var trackSteps = document.querySelectorAll('.track-step');
            if (trackSteps.length && newStatus !== 'cancelled') {
                var activeIndex = STEP_KEYS.indexOf(newStatus);
                trackSteps.forEach(function(step, i) {
                    if (i <= activeIndex) {
                        step.classList.add('active');
                    } else {
                        step.classList.remove('active');
                    }
                });
            }

            CURRENT_STATUS = newStatus;
            refreshEtaBanner(newStatus);

            // If delivered or cancelled — stop polling
            if (newStatus === 'delivered' || newStatus === 'cancelled') {
                if (intervalId) clearInterval(intervalId);
                if (timerEl) timerEl.textContent = newStatus === 'delivered' ? '✅ Delivered!' : '❌ Cancelled';
                return;
            }
        }

        function pollStatus() {
            var xhr = new XMLHttpRequest();
            xhr.open('GET', 'api/order-status.php?id=' + ORDER_ID, true);
            xhr.onreadystatechange = function() {
                if (xhr.readyState !== 4) return;
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.success && data.status !== CURRENT_STATUS) {
                        updateStatusUI(data.status);
                        // Flash the pill to show update
                        if (pillEl) {
                            pillEl.style.transform = 'scale(1.08)';
                            setTimeout(function() { pillEl.style.transform = 'scale(1)'; }, 300);
                        }
                    }
                } catch(e) {}
            };
            xhr.send();
        }

        function startCountdown() {
            countdown = 30;
            if (timerEl) timerEl.textContent = 'Refreshing in ' + countdown + 's';
            intervalId = setInterval(function() {
                countdown--;
                if (timerEl) timerEl.textContent = 'Refreshing in ' + countdown + 's';
                if (countdown <= 0) {
                    countdown = 30;
                    pollStatus();
                }
            }, 1000);
        }

        // Initial ETA banner render & periodic countdown refresh
        refreshEtaBanner(CURRENT_STATUS);
        if (CURRENT_STATUS !== 'delivered' && CURRENT_STATUS !== 'cancelled') {
            startCountdown();
            setInterval(function() { refreshEtaBanner(CURRENT_STATUS); }, 15000);
        }

        // Manual refresh button
        var manualBtn = document.getElementById('manualRefreshBtn');
        if (manualBtn) {
            manualBtn.onclick = function() {
                clearInterval(intervalId);
                pollStatus();
                startCountdown();
                manualBtn.innerHTML = '<i class="bi bi-arrow-clockwise me-1 spin"></i> Refreshed!';
                setTimeout(function() {
                    manualBtn.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Refresh';
                }, 1500);
            };
        }
    })();

    // =============================================
    // INLINE A* ROUTE SIMULATION
    // =============================================
    const SIM_GOAL = <?= json_encode($eta['goal']) ?>;
    const SIM_ITEMS = <?= (int)min(20, $total_items) ?>;
    const SIM_ETA_MIN = <?= (int)$eta['total_min'] ?>;

    let simData = null;
    let simTimers = [];

    function clearSimTimers() {
        simTimers.forEach(t => clearTimeout(t));
        simTimers = [];
    }

    async function loadSimData() {
        if (simData) return true;
        try {
            const res = await fetch('api/ai-route-search.php?action=search&goal=' + encodeURIComponent(SIM_GOAL) + '&items=' + SIM_ITEMS);
            const json = await res.json();
            if (json.success) { simData = json; return true; }
        } catch(e) {}
        return false;
    }

    function renderStepPill(label, state) {
        // state: 'pending' | 'active' | 'done' | 'goal'
        const colors = {
            pending: 'background:#f1f5f9;color:#64748b;border:1px solid #e2e8f0;',
            active:  'background:#0d6efd;color:#fff;border:1px solid #0d6efd;',
            done:    'background:#198754;color:#fff;border:1px solid #198754;',
            goal:    'background:#941a1a;color:#fff;border:1px solid #941a1a;'
        };
        return `<span class="rounded-pill px-2 py-1 small fw-semibold" style="font-size:0.75rem;${colors[state]}">${label}</span>`;
    }

    function renderArrow() {
        return `<i class="bi bi-arrow-right small text-muted"></i>`;
    }

    function renderOptimalRouteSummary() {
        if (!simData || !simData.results || !simData.results.astar) return;
        const astar = simData.results.astar;
        const path = astar.path || [];
        const estMin = (simData.eta_summary && simData.eta_summary.total_min) ? simData.eta_summary.total_min : SIM_ETA_MIN;

        document.getElementById('statKm').textContent    = astar.total_cost_km + ' km';
        document.getElementById('statTime').textContent  = '~' + estMin + ' min';
        document.getElementById('statNodes').textContent = astar.nodes_expanded + ' nodes';

        let html = '<span class="text-muted" style="font-size:0.72rem;margin-right:4px;"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Optimal Path:</span> ';
        path.forEach((n, j) => {
            if (j > 0) html += renderArrow();
            const isGoal = j === path.length - 1;
            html += renderStepPill(n, isGoal ? 'goal' : 'done');
        });
        document.getElementById('routeStepsRow').innerHTML = html;
        document.getElementById('routeStatsRow').classList.remove('d-none');
    }

    async function playSim() {
        clearSimTimers();
        const btn = document.getElementById('simPlayBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>';

        const ok = await loadSimData();
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-play-fill me-1"></i> Animate';

        if (!ok || !simData) return;

        const astar = simData.results.astar;
        const path = astar.path || [];
        const traversal = astar.traversal_order || [];
        const stepsRow = document.getElementById('routeStepsRow');
        const statsRow = document.getElementById('routeStatsRow');
        const estMin = (simData.eta_summary && simData.eta_summary.total_min) ? simData.eta_summary.total_min : SIM_ETA_MIN;

        // Show stats
        document.getElementById('statKm').textContent    = astar.total_cost_km + ' km';
        document.getElementById('statTime').textContent  = '~' + estMin + ' min';
        document.getElementById('statNodes').textContent = astar.nodes_expanded + ' nodes';

        // Phase 1 — show traversal (nodes being explored)
        stepsRow.innerHTML = '<span class="text-muted small"><i class="bi bi-cpu me-1"></i> Exploring nodes…</span>';

        traversal.forEach((node, i) => {
            const t = setTimeout(() => {
                let html = '<span class="text-muted" style="font-size:0.72rem;margin-right:4px;">Exploring:</span> ';
                traversal.forEach((n, j) => {
                    if (j > 0) html += renderArrow();
                    if (j < i) html += renderStepPill(n, 'done');
                    else if (j === i) html += renderStepPill(n, 'active');
                    else html += renderStepPill(n, 'pending');
                });
                stepsRow.innerHTML = html;
            }, i * 400);
            simTimers.push(t);
        });

        // Phase 2 — show final path after traversal
        const phase2 = traversal.length * 400 + 300;
        const tPath = setTimeout(() => {
            path.forEach((node, i) => {
                const t2 = setTimeout(() => {
                    let html = '<span class="text-muted" style="font-size:0.72rem;margin-right:4px;"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Optimal Path:</span> ';
                    path.forEach((n, j) => {
                        if (j > 0) html += renderArrow();
                        const isGoal = j === path.length - 1;
                        if (j < i) html += renderStepPill(n, 'done');
                        else if (j === i) html += renderStepPill(n, isGoal ? 'goal' : 'active');
                        else html += renderStepPill(n, 'pending');
                    });
                    stepsRow.innerHTML = html;

                    if (i === path.length - 1) {
                        statsRow.classList.remove('d-none');
                        stepsRow.innerHTML += '<div class="mt-2 small text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Optimal route &amp; timing linked!</div>';
                    }
                }, i * 500);
                simTimers.push(t2);
            });
        }, phase2);
        simTimers.push(tPath);
    }

    document.getElementById('simPlayBtn')?.addEventListener('click', playSim);
    document.getElementById('simResetBtn')?.addEventListener('click', () => {
        clearSimTimers();
        renderOptimalRouteSummary();
    });

    // Auto-load & render optimal route immediately on page load
    document.addEventListener('DOMContentLoaded', async () => {
        const ok = await loadSimData();
        if (ok) renderOptimalRouteSummary();
    });

    // Quick star rating on card opens modal with that rating
    const moodTexts = {
        1: "1.0 - Very Disappointed",
        2: "2.0 - Below Expectations",
        3: "3.0 - Good / Average",
        4: "4.0 - Very Tasty & Satisfied",
        5: "5.0 - Exceptional & Delicious!"
    };

    function setModalStars(val) {
        document.getElementById('modalRatingVal').value = val;
        document.querySelectorAll('#modalStarPicker .modal-star').forEach(star => {
            const sVal = parseInt(star.getAttribute('data-val'));
            if (sVal <= val) {
                star.className = 'bi bi-star-fill text-warning modal-star';
            } else {
                star.className = 'bi bi-star text-muted modal-star';
            }
        });
        document.getElementById('ratingMoodText').textContent = moodTexts[val] || (val + ".0");
    }

    document.querySelectorAll('#quickStarRating .rating-star').forEach(star => {
        star.addEventListener('click', function() {
            const val = parseInt(this.getAttribute('data-rating'));
            setModalStars(val);
            const modalEl = document.getElementById('feedbackModal');
            const bsModal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            bsModal.show();
        });
    });

    document.querySelectorAll('#modalStarPicker .modal-star').forEach(star => {
        star.addEventListener('click', function() {
            const val = parseInt(this.getAttribute('data-val'));
            setModalStars(val);
        });
    });

    // Tag chip toggles
    document.querySelectorAll('#feedbackTagChips .feedback-chip').forEach(chip => {
        chip.addEventListener('click', function() {
            this.classList.toggle('active-chip');
            const icon = this.querySelector('i');
            if (this.classList.contains('active-chip')) {
                icon.className = 'bi bi-check2 me-1';
                this.classList.add('bg-danger', 'text-white');
            } else {
                icon.className = 'bi bi-plus me-1';
                this.classList.remove('bg-danger', 'text-white');
            }
        });
    });

    // Submit Feedback via AJAX
    document.getElementById('orderFeedbackForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const btn = document.getElementById('submitFeedbackBtn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Submitting...';

        const formData = new FormData();
        formData.append('order_id', <?= $order['id'] ?>);
        formData.append('rating', document.getElementById('modalRatingVal').value);
        formData.append('comment', document.getElementById('feedbackComment').value);
        formData.append('csrf_token', <?= json_encode(csrf_token()) ?>);

        const selectedTags = [];
        document.querySelectorAll('#feedbackTagChips .active-chip').forEach(c => {
            selectedTags.push(c.getAttribute('data-tag'));
        });
        selectedTags.forEach(t => formData.append('tags[]', t));

        fetch('submit-review.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                // Close modal
                const modalEl = document.getElementById('feedbackModal');
                const bsModal = bootstrap.Modal.getInstance(modalEl);
                if (bsModal) bsModal.hide();

                // Update UI on page
                document.getElementById('feedbackResultBox').innerHTML = `
                    <div class="alert alert-success d-inline-block px-4 py-2 rounded-pill mb-0 shadow-sm animate__animated animate__fadeIn">
                        <span class="fw-bold text-success">
                            ⭐ You Rated ${data.rating}/5 Stars — ${data.message}
                        </span>
                    </div>
                `;
            } else {
                alert(data.message || 'Error submitting feedback.');
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-send-fill me-1"></i> Submit My Feedback';
            }
        })
        .catch(err => {
            alert('Could not submit feedback at this moment.');
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-send-fill me-1"></i> Submit My Feedback';
        });
    });
</script>
</body>
</html>
