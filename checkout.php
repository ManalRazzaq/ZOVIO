<?php
// checkout.php - Food Order Checkout Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';

// Auth Protection: Login required to checkout
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=checkout.php&reason=login_required");
    exit;
}

$error = '';
$user_id = (int)$_SESSION['user_id'];

// Handle Order Placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_email = trim($_POST['customer_email'] ?? '');
    $delivery_area = trim($_POST['delivery_area'] ?? 'Karachi');
    $delivery_address = trim($_POST['delivery_address'] ?? '');
    $order_notes = trim($_POST['order_notes'] ?? '');
    $raw_cart = $_POST['cart_data'] ?? '[]';
    $cart_items = json_decode($raw_cart, true);

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh the page and try again.";
    } elseif (empty($customer_name) || empty($customer_phone) || empty($delivery_address)) {
        $error = "Please fill in all required fields (Name, Phone number, and Delivery Address).";
    } elseif (!preg_match('/^03[0-9]{9}$/', $customer_phone)) {
        $error = "Phone number must be exactly 11 digits starting with 03 (e.g. 03001234567).";
    } elseif (!empty($customer_email) && !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address or leave the email field empty.";
    } elseif (empty($cart_items) || !is_array($cart_items)) {
        $error = "Your cart is empty. Please add dishes from the menu first.";
    } else {
        try {
            // Begin Transaction
            $pdo->beginTransaction();

            $subtotal = 0;
            $verified_items = [];

            // Security Validation: Verify prices from database dishes, beverage_studio_items, and canonical upsells
            $dish_stmt = $pdo->prepare("SELECT id, name, price, image_url, is_available FROM dishes WHERE id = ?");
            $bev_id_stmt = $pdo->prepare("SELECT id, name, price, image_url FROM beverage_studio_items WHERE id = ? AND is_active = 1");
            $bev_name_stmt = $pdo->prepare("SELECT id, name, price, image_url FROM beverage_studio_items WHERE name = ? AND is_active = 1 LIMIT 1");

            // Canonical prices for Cart Drawer upsell sides (index.php, category.php, popular-dishes.php)
            $allowed_upsells = [
                'side_gourmet_crispy_fries'     => ['name' => 'Gourmet Crispy Fries', 'price' => 190.00],
                'side_signature_garlic_mayo_dip'=> ['name' => 'Signature Garlic Mayo Dip', 'price' => 80.00],
                'side_chilled_coca_cola_1_5l'   => ['name' => 'Chilled Coca-Cola 1.5L', 'price' => 220.00],
                'side_warm_molten_lava_cake'    => ['name' => 'Warm Molten Lava Cake', 'price' => 380.00],
            ];

            // Canonical Beverage Studio add-on prices (make-beverage.php)
            $bev_addon_prices = [
                'Almond Milk' => 80.00,
                'Oat Milk' => 90.00,
                'Condensed Sweet Milk' => 50.00,
                'Blended Frappe' => 40.00,
                'Vanilla Syrup' => 60.00,
                'Salted Caramel' => 60.00,
                'Hazelnut' => 60.00,
                'Dark Mocha Chocolate' => 60.00,
                'Irish Cream' => 60.00,
                'Fresh Mint' => 50.00,
                'Whipped Cream' => 70.00,
                'Cocoa Dust' => 40.00,
                'Caramel Drizzle' => 50.00,
                'Crushed Oreo' => 60.00,
                'Boba Pearls' => 90.00,
            ];

            foreach ($cart_items as $item) {
                $raw_id = (string)($item['id'] ?? '');
                $qty = (int)($item['qty'] ?? 1);
                if ($qty <= 0) $qty = 1;

                $dish_id = 0;
                if (is_numeric($raw_id)) {
                    $dish_id = (int)$raw_id;
                } elseif (preg_match('/^cust_(\d+)_/', $raw_id, $matches)) {
                    $dish_id = (int)$matches[1];
                }

                if ($dish_id > 0) {
                    $dish_stmt->execute([$dish_id]);
                    $db_dish = $dish_stmt->fetch();

                    if ($db_dish) {
                        // Allow size/addon variation price if >= base DB price
                        $submitted_price = (float)($item['price'] ?? 0);
                        $base_price = (float)$db_dish['price'];
                        $item_price = ($submitted_price >= $base_price) ? $submitted_price : $base_price;
                        $item_name = !empty($item['name']) ? trim($item['name']) : $db_dish['name'];
                        $item_img = !empty($item['img']) ? trim($item['img']) : ($db_dish['image_url'] ?? '');
                        $item_total = $item_price * $qty;
                        $subtotal += $item_total;

                        $verified_items[] = [
                            'dish_id' => $db_dish['id'],
                            'dish_name' => $item_name,
                            'image_url' => $item_img,
                            'price' => $item_price,
                            'quantity' => $qty,
                            'total_price' => $item_total
                        ];
                        continue;
                    }
                }

                // ZOVIO AI Beverage Studio item (custom_bev_<id>)
                if (preg_match('/^custom_bev_(\d+)$/', $raw_id, $bev_m)) {
                    $bev_id_stmt->execute([(int)$bev_m[1]]);
                    $db_bev = $bev_id_stmt->fetch();
                    if ($db_bev) {
                        $submitted_price = (float)($item['price'] ?? 0);
                        $base_price = (float)$db_bev['price'];
                        $item_price = ($submitted_price >= $base_price) ? $submitted_price : $base_price;
                        $item_img = !empty($item['img']) ? trim($item['img']) : $db_bev['image_url'];
                        $item_total = $item_price * $qty;
                        $subtotal += $item_total;

                        $verified_items[] = [
                            'dish_id' => null,
                            'dish_name' => $db_bev['name'],
                            'image_url' => $item_img,
                            'price' => $item_price,
                            'quantity' => $qty,
                            'total_price' => $item_total
                        ];
                        continue;
                    }
                }

                // Live Beverage Studio custom drink (custom_<timestamp> from make-beverage.php)
                if (preg_match('/^custom_\d+$/', $raw_id) && !empty($item['name'])) {
                    $raw_name = trim((string)$item['name']);
                    $base_name = trim(explode('(', $raw_name, 2)[0]);
                    $bev_name_stmt->execute([$base_name]);
                    $db_bev = $bev_name_stmt->fetch();
                    if ($db_bev) {
                        $min_price = (float)$db_bev['price'];
                        foreach ($bev_addon_prices as $addon_label => $addon_cost) {
                            if (stripos($raw_name, $addon_label) !== false) {
                                $min_price += $addon_cost;
                            }
                        }
                        $submitted_price = (float)($item['price'] ?? 0);
                        $item_price = ($submitted_price >= $min_price) ? $submitted_price : $min_price;
                        $item_img = !empty($item['img']) ? trim($item['img']) : $db_bev['image_url'];
                        $item_total = $item_price * $qty;
                        $subtotal += $item_total;

                        $verified_items[] = [
                            'dish_id' => null,
                            'dish_name' => $raw_name,
                            'image_url' => $item_img,
                            'price' => $item_price,
                            'quantity' => $qty,
                            'total_price' => $item_total
                        ];
                        continue;
                    }
                }

                // Canonical Cart Drawer Upsell Sides (side_<slug>)
                if (isset($allowed_upsells[$raw_id])) {
                    $upsell = $allowed_upsells[$raw_id];
                    $item_price = (float)$upsell['price'];
                    $item_img = !empty($item['img']) ? trim($item['img']) : 'https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=200&q=80';
                    $item_total = $item_price * $qty;
                    $subtotal += $item_total;

                    $verified_items[] = [
                        'dish_id' => null,
                        'dish_name' => $upsell['name'],
                        'image_url' => $item_img,
                        'price' => $item_price,
                        'quantity' => $qty,
                        'total_price' => $item_total
                    ];
                }
            }

            if (empty($verified_items)) {
                throw new Exception("None of the selected items could be verified from our menu.");
            }

            // Calculate Delivery Fee (Free if subtotal >= 1500)
            $delivery_fee = ($subtotal >= 1500) ? 0.00 : 150.00;
            $grand_total = $subtotal + $delivery_fee;

            // Generate Unique Order Number e.g. ORD-2026-4891
            $order_number = 'ORD-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));

            // Allowlisted payment method & details
            $raw_pm = trim($_POST['payment_method'] ?? 'Cash on Delivery (COD)');
            if ($raw_pm === 'Online Payment (Demo Mode)') {
                $channel = trim($_POST['online_channel'] ?? 'JazzCash');
                if (!in_array($channel, ['JazzCash', 'Easypaisa', 'Card'], true)) {
                    $channel = 'JazzCash';
                }
                if ($channel === 'Card') {
                    $card_holder = trim($_POST['card_holder'] ?? '');
                    $card_digits = preg_replace('/\D/', '', (string)($_POST['card_number'] ?? ''));
                    if ($card_holder === '' || strlen($card_digits) < 12) {
                        throw new Exception("Please enter a valid Cardholder Name and Card Number for Online Card Payment.");
                    }
                    $payment_method    = 'Online - Card (Demo)';
                    $payment_status    = 'pending_verification';
                    $payment_reference = 'Card **** ' . substr($card_digits, -4) . ' (' . $card_holder . ')';
                } else {
                    $sender_acct = trim($_POST['wallet_account'] ?? '');
                    $txn_id      = trim($_POST['wallet_tid'] ?? '');
                    if (!preg_match('/^03[0-9]{9}$/', $sender_acct) || strlen($txn_id) < 4) {
                        throw new Exception("Please enter your 11-digit {$channel} account (03XXXXXXXXX) and Transaction ID (TID).");
                    }
                    $payment_method    = "Online - {$channel} (Demo)";
                    $payment_status    = 'pending_verification';
                    $payment_reference = "TID: {$txn_id} | Acct: {$sender_acct}";
                }
            } else {
                $payment_method    = 'Cash on Delivery (COD)';
                $payment_status    = 'unpaid';
                $payment_reference = null;
            }

            // Insert into orders table (with user_id & payment tracking)
            $insert_order = $pdo->prepare("
                INSERT INTO orders 
                (user_id, order_number, customer_name, customer_phone, customer_email, delivery_address, delivery_area, order_notes, subtotal, delivery_fee, total_amount, payment_method, payment_status, payment_reference, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            $insert_order->execute([
                $user_id,
                $order_number,
                $customer_name,
                $customer_phone,
                $customer_email,
                $delivery_address,
                $delivery_area,
                $order_notes,
                $subtotal,
                $delivery_fee,
                $grand_total,
                $payment_method,
                $payment_status,
                $payment_reference
            ]);

            $order_id = $pdo->lastInsertId();

            // Insert each item into order_items table with image_url
            $insert_item = $pdo->prepare("
                INSERT INTO order_items (order_id, dish_id, dish_name, image_url, price, quantity, total_price) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            foreach ($verified_items as $vi) {
                $insert_item->execute([
                    $order_id,
                    $vi['dish_id'],
                    $vi['dish_name'],
                    $vi['image_url'],
                    $vi['price'],
                    $vi['quantity'],
                    $vi['total_price']
                ]);
            }

            $pdo->commit();

            // Loyalty Points: 1 point per Rs.10 spent (rounded)
            if ($user_id > 0) {
                $points_earned = (int)floor($grand_total / 10);
                if ($points_earned > 0) {
                    $pdo->prepare("UPDATE users SET loyalty_points = loyalty_points + ? WHERE id = ?")
                        ->execute([$points_earned, $user_id]);
                    $pdo->prepare("UPDATE orders SET points_earned = ? WHERE id = ?")
                        ->execute([$points_earned, $order_id]);
                }
            }

            // Redirect to order success page
            header("Location: order-success.php?id=" . $order_id);
            exit;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = "Error processing your order: " . $e->getMessage();
        }
    }
}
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
    
    <!-- Dark Mode Styling & Preload Script -->
    <link rel="stylesheet" href="assets/css/dark-mode.css">
    <script src="assets/js/theme-toggle.js"></script>
    
    <!-- Modern Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --fi-red: #941a1a;
            --fi-red-dark: #731313;
            --fi-cream: #faf9f6;
            --fi-ink: #1a1e21;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: var(--fi-cream);
            color: var(--fi-ink);
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Outfit', sans-serif;
        }

        .checkout-navbar {
            background-color: #ffffff;
            border-bottom: 1px solid #ebe5df;
            padding: 16px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.03);
        }

        .brand-logo-badge {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--fi-red) 0%, var(--fi-red-dark) 100%);
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .card-custom {
            background: #ffffff;
            border: 1px solid #ede8e3;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.03);
        }

        .btn-red {
            background-color: var(--fi-red);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 12px;
            transition: all 0.2s;
        }

        .btn-red:hover {
            background-color: var(--fi-red-dark);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(148, 26, 26, 0.3);
        }

        .checkout-item-thumb {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            object-fit: cover;
        }
    </style>
</head>
<body>

<!-- Header -->
<nav class="checkout-navbar sticky-top">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
            <div class="brand-logo-badge">
                <i class="bi bi-fire"></i>
            </div>
            <div>
                <strong class="d-block h5 mb-0 fw-bold">ZOVIO</strong>
                <small class="text-muted" style="font-size: 0.75rem;">Secure Food Ordering</small>
            </div>
        </a>
        <div class="d-flex align-items-center gap-2">
            <button id="themeToggleBtn" type="button" class="btn btn-sm btn-light border rounded-circle p-2 text-dark" title="Toggle Dark/Light Mode" aria-label="Toggle Theme">
                <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
            </button>
            <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Back to Menu
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <!-- Breadcrumb -->
    <div class="mb-4">
        <h3 class="fw-bold mb-1">Finalize Your Delivery Order</h3>
        <p class="text-muted small">Please verify your delivery address and contact information to confirm your order.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3" role="alert">
            <i class="bi bi-exclamation-circle-fill me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Checkout Main Content -->
    <div id="checkoutEmptyMessage" class="text-center py-5 d-none">
        <div class="card card-custom p-5 mx-auto" style="max-width: 500px;">
            <i class="bi bi-bag-x fs-1 text-muted d-block mb-3"></i>
            <h5 class="fw-bold">Your cart is empty!</h5>
            <p class="text-muted small mb-4">Please return to the menu and select your favorite dishes before proceeding to checkout.</p>
            <a href="index.php" class="btn btn-red rounded-pill px-4">Browse Delicious Menu</a>
        </div>
    </div>

    <form action="checkout.php" method="POST" id="checkoutForm">
        <?= csrf_field() ?>
        <!-- Hidden input storing verified JSON cart items -->
        <input type="hidden" name="cart_data" id="cartDataField">

        <div class="row g-4" id="checkoutContentRow">
            <!-- Left Column: Delivery Form -->
            <div class="col-lg-7">
                <div class="card card-custom p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-geo-alt-fill" style="color: var(--fi-red);"></i> 1. Delivery Details
                        </h5>
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 small">
                                <i class="bi bi-person-check me-1"></i> Logged in as <?= htmlspecialchars($_SESSION['user_name']) ?>
                            </span>
                        <?php else: ?>
                            <span class="small text-muted">
                                Have an account? <a href="login.php?redirect=checkout.php" class="fw-bold text-danger text-decoration-none">Sign in</a>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" id="co_name"
                                   class="form-control" placeholder="e.g. Minal Khan"
                                   value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required>
                            <div class="invalid-feedback" id="coNameError"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="customer_phone" id="co_phone"
                                   class="form-control" placeholder="03001234567 (11 digits)"
                                   maxlength="11"
                                   value="<?= htmlspecialchars($_SESSION['user_phone'] ?? '') ?>" required>
                            <div class="invalid-feedback" id="coPhoneError"></div>
                            <div class="form-text small text-muted">Must start with 03, exactly 11 digits.</div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Email Address (Optional)</label>
                            <input type="email" name="customer_email" id="co_email"
                                   class="form-control" placeholder="name@example.com"
                                   value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>">
                            <div class="invalid-feedback" id="coEmailError"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Delivery Area <span class="text-danger">*</span></label>
                            <select name="delivery_area" id="co_area" class="form-select" required>
                                <option value="">— Select Karachi Area —</option>
                                <option value="SMCHS (Sindhi Muslim CHS)">SMCHS (Sindhi Muslim CHS)</option>
                                <option value="PECHS & Tariq Road">PECHS &amp; Tariq Road</option>
                                <option value="Gulshan-e-Iqbal">Gulshan-e-Iqbal</option>
                                <option value="Gulistan-e-Jauhar">Gulistan-e-Jauhar</option>
                                <option value="Clifton (Blocks 1-9)">Clifton (Blocks 1–9)</option>
                                <option value="DHA Phase 1-2">DHA Phase 1–2</option>
                                <option value="DHA Phase 4-6">DHA Phase 4–6</option>
                                <option value="DHA Phase 7-8">DHA Phase 7–8</option>
                                <option value="Bahadurabad & Dhoraji">Bahadurabad &amp; Dhoraji</option>
                                <option value="Amil Colony & Jamshed Road">Amil Colony &amp; Jamshed Road</option>
                                <option value="North Nazimabad">North Nazimabad</option>
                                <option value="Nazimabad">Nazimabad</option>
                                <option value="Federal B Area">Federal B Area</option>
                                <option value="Malir Cantt">Malir Cantt</option>
                                <option value="KDA Scheme 1 & Tipu Sultan">KDA Scheme 1 &amp; Tipu Sultan</option>
                                <option value="Saddar & Civil Lines">Saddar &amp; Civil Lines</option>
                                <option value="Bufferzone & Shadman Town">Bufferzone &amp; Shadman Town</option>
                                <option value="North Karachi">North Karachi</option>
                                <option value="Garden East & West">Garden East &amp; West</option>
                                <option value="Askari 4 & Cantt">Askari 4 &amp; Cantt</option>
                            </select>
                            <div class="invalid-feedback" id="coAreaError"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Complete Street Address / House / Flat # <span class="text-danger">*</span></label>
                            <textarea name="delivery_address" class="form-control" rows="3" placeholder="e.g. House # 45-B, Street 7, Block 3, near XYZ Mosque..." required></textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Delivery Instructions / Order Notes (Optional)</label>
                            <input type="text" name="order_notes" class="form-control" placeholder="e.g. Please send extra mint raita / ring the bell twice">
                        </div>
                    </div>
                </div>

                <!-- Payment Method -->
                <div class="card card-custom p-4">
                    <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-wallet2" style="color: var(--fi-red);"></i> 2. Payment Method
                    </h5>
                    
                    <label class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between mb-2" style="cursor:pointer;">
                        <div class="d-flex align-items-center gap-3">
                            <input type="radio" name="payment_method" value="Cash on Delivery (COD)" class="form-check-input mt-0 fs-5 pm-radio" checked>
                            <div>
                                <strong class="d-block text-dark">Cash on Delivery (COD)</strong>
                                <span class="text-muted small">Pay in cash when our rider delivers food to your doorstep.</span>
                            </div>
                        </div>
                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2">Available</span>
                    </label>

                    <label class="border rounded-3 p-3 bg-light d-flex align-items-center justify-content-between" style="cursor:pointer;">
                        <div class="d-flex align-items-center gap-3">
                            <input type="radio" name="payment_method" value="Online Payment" class="form-check-input mt-0 fs-5 pm-radio">
                            <div>
                                <strong class="d-block text-dark">Online Payment (JazzCash / Easypaisa / Card)</strong>
                                <span class="text-muted small">Enter wallet TID or card details for admin payment verification.</span>
                            </div>
                        </div>
                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 px-3 py-2">Available</span>
                    </label>

                    <!-- Dynamic Online Payment Details -->
                    <div id="onlinePaymentBox" class="mt-3 p-3 rounded-3 border bg-white d-none">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Select Payment Channel</label>
                            <select name="online_channel" id="onlineChannelSelect" class="form-select form-select-sm">
                                <option value="JazzCash">JazzCash</option>
                                <option value="Easypaisa">Easypaisa</option>
                                <option value="Card">Debit / Credit Card</option>
                            </select>
                        </div>

                        <div id="walletFields" class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Your Wallet Account # <span class="text-danger">*</span></label>
                                <input type="tel" name="wallet_account" id="walletAccountInp" class="form-control form-control-sm" placeholder="03001234567" maxlength="11">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Transaction ID (TID) <span class="text-danger">*</span></label>
                                <input type="text" name="wallet_tid" id="walletTidInp" class="form-control form-control-sm" placeholder="e.g. TXN-849201">
                            </div>
                        </div>

                        <div id="cardFields" class="row g-2 d-none">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Cardholder Name <span class="text-danger">*</span></label>
                                <input type="text" name="card_holder" id="cardHolderInp" class="form-control form-control-sm" placeholder="e.g. Ayesha Khan">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Card Number (Last 4 stored) <span class="text-danger">*</span></label>
                                <input type="text" name="card_number" id="cardNumberInp" class="form-control form-control-sm" placeholder="4242 4242 4242 4242" maxlength="19">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Summary -->
            <div class="col-lg-5">
                <div class="card card-custom p-4 sticky-top" style="top: 100px;">
                    <h5 class="fw-bold mb-3 text-dark d-flex align-items-center justify-content-between">
                        <span>Order Summary</span>
                        <span class="badge rounded-pill" id="summaryTotalBadge" style="background-color: var(--fi-red);">0 items</span>
                    </h5>

                    <!-- Cart Items List -->
                    <div id="checkoutItemsList" class="mb-3 overflow-auto" style="max-height: 280px;"></div>

                    <!-- Frequently Bought Together / Add-ons (Broadway style) -->
                    <div class="p-2 rounded-3 bg-light border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 px-1">
                            <span class="small fw-bold text-dark text-uppercase" style="letter-spacing: 0.5px; font-size: 0.72rem;">
                                <i class="bi bi-stars text-danger me-1"></i> Frequently Bought Together
                            </span>
                            <span class="badge bg-white text-muted border small" style="font-size: 0.65rem;">1-Click Add</span>
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <div class="d-flex align-items-center justify-content-between bg-white p-2 rounded-2 border">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="https://images.unsplash.com/photo-1715709423062-1adf599d18ee?q=80&w=387&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D" style="width: 32px; height: 32px; border-radius: 6px; object-fit: cover;">
                                    <div>
                                        <div class="small fw-bold text-dark" style="font-size: 0.78rem;">Gourmet Crispy Fries</div>
                                        <div class="text-danger small fw-semibold" style="font-size: 0.72rem;">+Rs. 190</div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideInCheckout('Gourmet Crispy Fries', 190, 'https://images.unsplash.com/photo-1576107232684-1279f3908594?auto=format&fit=crop&w=120&q=80')">+</button>
                            </div>

                            <div class="d-flex align-items-center justify-content-between bg-white p-2 rounded-2 border">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=120&q=80" style="width: 32px; height: 32px; border-radius: 6px; object-fit: cover;">
                                    <div>
                                        <div class="small fw-bold text-dark" style="font-size: 0.78rem;">Signature Garlic Mayo Dip</div>
                                        <div class="text-danger small fw-semibold" style="font-size: 0.72rem;">+Rs. 80</div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideInCheckout('Signature Garlic Mayo Dip', 80, 'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=120&q=80')">+</button>
                            </div>

                            <div class="d-flex align-items-center justify-content-between bg-white p-2 rounded-2 border">
                                <div class="d-flex align-items-center gap-2">
                                    <img src="https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=120&q=80" style="width: 32px; height: 32px; border-radius: 6px; object-fit: cover;">
                                    <div>
                                        <div class="small fw-bold text-dark" style="font-size: 0.78rem;">Chilled Coca-Cola 1.5L</div>
                                        <div class="text-danger small fw-semibold" style="font-size: 0.72rem;">+Rs. 220</div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideInCheckout('Chilled Coca-Cola 1.5L', 220, 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=120&q=80')">+</button>
                            </div>
                        </div>
                    </div>

                    <!-- Price Calculations -->
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted small">Subtotal</span>
                        <strong class="text-dark" id="displaySubtotal">Rs. 0</strong>
                    </div>

                    <div class="d-flex justify-content-between mb-2">
                        <div>
                            <span class="text-muted small">Delivery Fee</span>
                            <span class="d-block text-success" id="freeDeliveryNotice" style="font-size: 0.72rem;">Free on orders over Rs. 1,500</span>
                        </div>
                        <strong class="text-dark" id="displayDeliveryFee">Rs. 150</strong>
                    </div>

                    <div class="d-flex justify-content-between pt-3 border-top mt-2 mb-4">
                        <span class="h5 fw-bold mb-0">Total Payable</span>
                        <span class="h4 fw-bold mb-0" id="displayGrandTotal" style="color: var(--fi-red);">Rs. 0</span>
                    </div>

                    <button type="submit" name="place_order" id="placeOrderBtn" class="btn btn-red w-100 py-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-bag-check-fill fs-5"></i>
                        <span class="fs-6" id="placeOrderBtnText">Place Order — Cash on Delivery</span>
                    </button>
                    <small class="text-center text-muted d-block mt-2" style="font-size: 0.75rem;">
                        <i class="bi bi-shield-check me-1"></i> 100% Satisfaction &amp; Freshly Cooked Guarantee
                    </small>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
var cart = [];

function renderCheckout() {
    var rawCart = localStorage.getItem('foods_inn_cart');
    cart = rawCart ? JSON.parse(rawCart) : [];

    var emptyMsg    = document.getElementById('checkoutEmptyMessage');
    var contentRow  = document.getElementById('checkoutContentRow');
    var itemsList   = document.getElementById('checkoutItemsList');
    var cartDataField = document.getElementById('cartDataField');

    if (!cart || cart.length === 0) {
        emptyMsg.classList.remove('d-none');
        contentRow.classList.add('d-none');
        return;
    }

    emptyMsg.classList.add('d-none');
    contentRow.classList.remove('d-none');

    // Set cart data in hidden form field
    cartDataField.value = JSON.stringify(cart);

    // Calculate totals
    var subtotal = 0;
    var totalQty = 0;

    var itemsHtml = cart.map(function(item) {
        var itemTotal = item.price * item.qty;
        subtotal += itemTotal;
        totalQty += item.qty;

        return `
            <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <img src="${item.img}" class="checkout-item-thumb" onerror="this.src='https://via.placeholder.com/50?text=Food'">
                    <div>
                        <strong class="d-block small text-dark">${item.name}</strong>
                        <span class="text-muted small">${item.qty} &times; Rs. ${item.price.toLocaleString()}</span>
                    </div>
                </div>
                <strong class="small text-dark">Rs. ${itemTotal.toLocaleString()}</strong>
            </div>
        `;
    }).join('');

    itemsList.innerHTML = itemsHtml;
    document.getElementById('summaryTotalBadge').textContent = totalQty + (totalQty === 1 ? ' item' : ' items');

    var deliveryFee = (subtotal >= 1500) ? 0 : 150;
    var grandTotal  = subtotal + deliveryFee;

    document.getElementById('displaySubtotal').textContent     = 'Rs. ' + subtotal.toLocaleString();
    var feeEl = document.getElementById('displayDeliveryFee');
    feeEl.textContent  = deliveryFee === 0 ? 'FREE' : 'Rs. ' + deliveryFee;
    if (deliveryFee === 0) {
        feeEl.classList.add('text-success');
    } else {
        feeEl.classList.remove('text-success');
    }
    document.getElementById('displayGrandTotal').textContent = 'Rs. ' + grandTotal.toLocaleString();
}

function addSideInCheckout(name, price, img) {
    var rawCart = localStorage.getItem('foods_inn_cart');
    cart = rawCart ? JSON.parse(rawCart) : [];
    
    var sideId = 'side_' + name.toLowerCase().replace(/[^a-z0-9]/g, '_');
    var found = cart.find(function(i) { return i.name === name || i.id === sideId; });
    if (found) {
        found.qty += 1;
    } else {
        cart.push({
            id: sideId,
            name: name,
            price: parseFloat(price),
            img: img,
            qty: 1
        });
    }
    localStorage.setItem('foods_inn_cart', JSON.stringify(cart));
    renderCheckout();
}

document.addEventListener('DOMContentLoaded', function() {
    renderCheckout();

    // Auto-select delivery area from localStorage if saved
    var savedArea = localStorage.getItem('zovio_delivery_area');
    if (savedArea) {
        var areaSelect = document.getElementById('co_area');
        if (areaSelect) {
            for (var i = 0; i < areaSelect.options.length; i++) {
                if (areaSelect.options[i].value === savedArea) {
                    areaSelect.selectedIndex = i;
                    break;
                }
            }
        }
    }
});

// Toggle Online Payment fields
document.querySelectorAll('.pm-radio').forEach(function(r) {
    r.addEventListener('change', function() {
        var box = document.getElementById('onlinePaymentBox');
        if (box) box.classList.toggle('d-none', this.value !== 'Online Payment (Demo Mode)');

        // Update place order button text
        var btnText = document.getElementById('placeOrderBtnText');
        if (btnText) {
            if (this.value === 'Online Payment (Demo Mode)') {
                btnText.textContent = 'Place Order — Online Payment';
            } else {
                btnText.textContent = 'Place Order — Cash on Delivery';
            }
        }
    });
});
var chSel = document.getElementById('onlineChannelSelect');
if (chSel) {
    chSel.addEventListener('change', function() {
        var isCard = this.value === 'Card';
        document.getElementById('walletFields').classList.toggle('d-none', isCard);
        document.getElementById('cardFields').classList.toggle('d-none', !isCard);
    });
}

// Phone: allow only digits
var coPhone = document.getElementById('co_phone');
if (coPhone) {
    coPhone.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
    });
}

// Client-side checkout form validation
document.getElementById('checkoutForm').addEventListener('submit', function(e) {
    var valid = true;
    var phone = document.getElementById('co_phone') ? document.getElementById('co_phone').value.trim() : '';
    var email = document.getElementById('co_email') ? document.getElementById('co_email').value.trim() : '';
    var area  = document.getElementById('co_area')  ? document.getElementById('co_area').value  : '';

    // Phone validation
    if (coPhone && !/^03[0-9]{9}$/.test(phone)) {
        document.getElementById('co_phone').classList.add('is-invalid');
        document.getElementById('coPhoneError').textContent = 'Phone must be 11 digits starting with 03 (e.g. 03001234567).';
        valid = false;
    } else if (coPhone) {
        document.getElementById('co_phone').classList.remove('is-invalid');
    }

    // Email validation (optional but if entered must be valid)
    if (email) {
        var emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailReg.test(email)) {
            document.getElementById('co_email').classList.add('is-invalid');
            document.getElementById('coEmailError').textContent = 'Please enter a valid email address.';
            valid = false;
        } else {
            document.getElementById('co_email').classList.remove('is-invalid');
        }
    }

    // Area validation
    if (!area) {
        document.getElementById('co_area').classList.add('is-invalid');
        document.getElementById('coAreaError').textContent = 'Please select your delivery area.';
        valid = false;
    } else {
        document.getElementById('co_area').classList.remove('is-invalid');
        // Save to localStorage
        localStorage.setItem('zovio_delivery_area', area);
    }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
