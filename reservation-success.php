<?php
// reservation-success.php - Reservation Confirmation Screen
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

$is_admin = !empty($_SESSION['admin_logged_in']);
$session_user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;

if ($session_user_id <= 0 && !$is_admin) {
    header("Location: login.php?redirect=customer-dashboard.php&reason=login_required");
    exit;
}

$ref = trim($_GET['ref'] ?? '');
if (empty($ref)) {
    header("Location: index.php");
    exit;
}

// Fetch reservation details joining with restaurant_tables
$stmt = $pdo->prepare("
    SELECT r.*, t.table_number, t.seating_area, t.capacity 
    FROM reservations r 
    LEFT JOIN restaurant_tables t ON r.table_id = t.id 
    WHERE r.booking_reference = ?
");
$stmt->execute([$ref]);
$res = $stmt->fetch();

if (!$res || (!$is_admin && (int)$res['user_id'] !== $session_user_id)) {
    header("Location: customer-dashboard.php");
    exit;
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

        .card-custom {
            background: #ffffff;
            border: 1px solid #ede8e3;
            border-radius: 24px;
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
    </style>
</head>
<body>

<div class="container py-5">
    <div class="mx-auto" style="max-width: 680px;">
        <div class="card card-custom p-4 p-md-5 text-center">
            <div class="success-icon-box">
                <i class="bi bi-calendar-check-fill"></i>
            </div>

            <span class="badge px-3 py-1 rounded-pill mb-2" style="background-color: #e8f5e9; color: #2e7d32; font-size: 0.8rem; font-weight: 600;">
                TABLE RESERVED &bull; CONFIRMED
            </span>
            <h2 class="fw-bold mb-1 text-dark">Table Reserved Successfully!</h2>
            <p class="text-muted small mb-4">We look forward to hosting you and your guests at ZOVIO.</p>

            <div class="p-3 rounded-4 mb-4" style="background-color: var(--fi-cream); border: 1.5px dashed #ded8d2;">
                <span class="text-muted small d-block mb-1">Your Booking Reference Number</span>
                <h3 class="fw-bold mb-0" style="color: var(--fi-red); letter-spacing: 1px;"><?= htmlspecialchars($res['booking_reference']) ?></h3>
            </div>

            <!-- Booking Summary Card -->
            <div class="bg-light rounded-4 p-4 text-start mb-4">
                <h6 class="fw-bold mb-3 text-dark border-bottom pb-2">Reservation Details</h6>
                <div class="row g-3">
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Reservation Date:</small>
                        <strong class="text-dark"><i class="bi bi-calendar3 me-1 text-danger"></i> <?= date('l, d F Y', strtotime($res['reservation_date'])) ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Time Slot:</small>
                        <strong class="text-dark"><i class="bi bi-clock me-1 text-danger"></i> <?= htmlspecialchars($res['reservation_time']) ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Number of Guests:</small>
                        <strong class="text-dark"><i class="bi bi-people-fill me-1 text-danger"></i> <?= (int)$res['guest_count'] ?> Persons</strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Allocated Table &amp; Area:</small>
                        <strong class="text-dark"><i class="bi bi-pin-map-fill me-1 text-danger"></i> <?= htmlspecialchars($res['table_number'] ?? 'Assigned by Host') ?> (<?= htmlspecialchars($res['seating_area'] ?? 'Indoor') ?>)</strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Guest Name:</small>
                        <strong class="text-dark"><?= htmlspecialchars($res['customer_name']) ?></strong>
                    </div>
                    <div class="col-sm-6">
                        <small class="text-muted d-block">Contact Phone:</small>
                        <strong class="text-dark"><?= htmlspecialchars($res['customer_phone']) ?></strong>
                    </div>
                    <?php if (!empty($res['special_request'])): ?>
                        <div class="col-12">
                            <small class="text-muted d-block">Special Request / Note:</small>
                            <span class="text-dark fst-italic">"<?= htmlspecialchars($res['special_request']) ?>"</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="alert alert-warning border-0 small text-start p-3 mb-4 rounded-3" style="background-color: #fff9e6; color: #856404;">
                <i class="bi bi-info-circle-fill me-2"></i><strong>Important Note:</strong> Please present your booking reference <code><?= htmlspecialchars($res['booking_reference']) ?></code> to the reception host upon arrival. Reserved tables are held for up to 15 minutes past the reserved time.
            </div>

            <div class="d-flex flex-wrap gap-2 justify-content-center">
                <a href="index.php" class="btn btn-red px-4">
                    <i class="bi bi-house-door me-1"></i> Back to Homepage
                </a>
                <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-4">
                    <i class="bi bi-printer me-1"></i> Print Confirmation
                </button>
            </div>
        </div>
    </div>
</div>

</body>
</html>
