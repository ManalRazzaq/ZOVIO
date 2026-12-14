<?php
// reservations.php - Customer Table Reservation Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';

// Auth Protection: Login required to book a table
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=reservations.php&reason=login_required");
    exit;
}

$error = '';
$success_ref = '';
$user_id = (int)$_SESSION['user_id'];

// Handle Reservation Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_table'])) {
    $customer_name = trim($_POST['customer_name'] ?? '');
    $customer_phone = trim($_POST['customer_phone'] ?? '');
    $customer_email = trim($_POST['customer_email'] ?? '');
    $reservation_date = trim($_POST['reservation_date'] ?? '');
    $reservation_time = trim($_POST['reservation_time'] ?? '');
    $guest_count = (int)($_POST['guest_count'] ?? 2);
    $seating_preference = trim($_POST['seating_preference'] ?? 'Any');
    $special_request = trim($_POST['special_request'] ?? '');

    // Validation
    $today = date('Y-m-d');
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh the page and try again.";
    } elseif (empty($customer_name) || empty($customer_phone) || empty($reservation_date) || empty($reservation_time)) {
        $error = "Please fill in all required fields (Name, Phone, Date, and Time).";
    } elseif (!preg_match('/^03[0-9]{9}$/', $customer_phone)) {
        $error = "Phone number must be exactly 11 digits starting with 03 (e.g. 03001234567).";
    } elseif (!empty($customer_email) && !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address or leave the field empty.";
    } elseif ($reservation_date < $today) {
        $error = "You cannot reserve a table for a past date.";
    } elseif ($guest_count <= 0) {
        $error = "Number of guests must be at least 1.";
    } else {
        try {
            // Intelligent Table Allocation Algorithm:
            // Find active table with capacity >= guest_count that does not have an active booking at the same date & time
            $query = "
                SELECT id, table_number, capacity, seating_area 
                FROM restaurant_tables 
                WHERE is_active = 1 
                  AND capacity >= ?
            ";
            $params = [$guest_count];

            if ($seating_preference !== 'Any') {
                $query .= " AND seating_area = ?";
                $params[] = $seating_preference;
            }

            // Exclude tables already booked for this slot
            $query .= " 
                AND id NOT IN (
                    SELECT table_id FROM reservations 
                    WHERE reservation_date = ? 
                      AND reservation_time = ? 
                      AND status IN ('pending', 'confirmed') 
                      AND table_id IS NOT NULL
                )
                ORDER BY capacity ASC 
                LIMIT 1
            ";
            $params[] = $reservation_date;
            $params[] = $reservation_time;

            $table_stmt = $pdo->prepare($query);
            $table_stmt->execute($params);
            $allocated_table = $table_stmt->fetch();

            if (!$allocated_table) {
                // If specific seating preference was chosen, try checking any other area as fallback
                if ($seating_preference !== 'Any') {
                    $fallback_stmt = $pdo->prepare("
                        SELECT id, table_number, capacity, seating_area 
                        FROM restaurant_tables 
                        WHERE is_active = 1 
                          AND capacity >= ?
                          AND id NOT IN (
                              SELECT table_id FROM reservations 
                              WHERE reservation_date = ? 
                                AND reservation_time = ? 
                                AND status IN ('pending', 'confirmed') 
                                AND table_id IS NOT NULL
                          )
                        ORDER BY capacity ASC 
                        LIMIT 1
                    ");
                    $fallback_stmt->execute([$guest_count, $reservation_date, $reservation_time]);
                    $allocated_table = $fallback_stmt->fetch();
                }
            }

            if (!$allocated_table) {
                $error = "Sorry, all tables for <strong>{$guest_count} guests</strong> at <strong>{$reservation_time}</strong> on <strong>" . date('d M Y', strtotime($reservation_date)) . "</strong> are currently fully booked! Please select another time slot or date.";
            } else {
                // Generate Booking Reference (e.g. RES-2026-784A)
                $booking_reference = 'RES-' . date('Y') . '-' . strtoupper(substr(uniqid(), -5));

                $insert_stmt = $pdo->prepare("
                    INSERT INTO reservations 
                    (user_id, booking_reference, table_id, customer_name, customer_phone, customer_email, reservation_date, reservation_time, guest_count, seating_preference, special_request, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')
                ");
                $insert_stmt->execute([
                    $user_id,
                    $booking_reference,
                    $allocated_table['id'],
                    $customer_name,
                    $customer_phone,
                    $customer_email,
                    $reservation_date,
                    $reservation_time,
                    $guest_count,
                    $seating_preference,
                    $special_request
                ]);

                header("Location: reservation-success.php?ref=" . $booking_reference);
                exit;
            }

        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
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
    
    <!-- Dark Mode Theme & Preload -->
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

        .booking-navbar {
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
            border-radius: 20px;
            box-shadow: 0 6px 24px rgba(0,0,0,0.03);
        }

        .btn-red {
            background-color: var(--fi-red);
            color: #fff;
            border: none;
            font-weight: 600;
            padding: 12px 28px;
            border-radius: 12px;
            transition: all 0.2s;
        }

        .btn-red:hover {
            background-color: var(--fi-red-dark);
            color: #fff;
            transform: translateY(-1px);
            box-shadow: 0 4px 14px rgba(148, 26, 26, 0.3);
        }

        .banner-booking {
            background: linear-gradient(rgba(30, 8, 8, 0.8), rgba(30, 8, 8, 0.85)), url('https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?auto=format&fit=crop&w=1200&q=80') center/cover;
            border-radius: 24px;
            padding: 48px 32px;
            color: #ffffff;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.12);
        }
    </style>
</head>
<body>

<!-- Header -->
<nav class="booking-navbar sticky-top">
    <div class="container d-flex justify-content-between align-items-center">
        <a href="index.php" class="d-flex align-items-center gap-2 text-decoration-none text-dark">
            <div class="brand-logo-badge">
                <i class="bi bi-fire"></i>
            </div>
            <div>
                <strong class="d-block h5 mb-0 fw-bold">ZOVIO</strong>
                <small class="text-muted" style="font-size: 0.75rem;">Dine-In Table Reservations</small>
            </div>
        </a>
        <div class="d-flex align-items-center gap-2">
            <button id="themeToggleBtn" type="button" class="btn btn-sm btn-light border rounded-circle p-2 text-dark" title="Toggle Dark/Light Mode" aria-label="Toggle Theme">
                <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
            </button>
            <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Back to Home
            </a>
        </div>
    </div>
</nav>

<div class="container py-4">
    <!-- Hero Banner -->
    <div class="banner-booking text-center">
        <span class="badge px-3 py-1 rounded-pill mb-2" style="background-color: rgba(255,255,255,0.2); color: #fff; letter-spacing: 1px;">
            FINE DINING &bull; ZERO WAITING TIME
        </span>
        <h1 class="fw-bold mb-2">Reserve Your Table at ZOVIO</h1>
        <p class="text-white-50 mx-auto mb-0" style="max-width: 600px;">
            Experience exquisite culinary flavors with our comfortable family dining, cozy couple booths, and VIP lounge seating.
        </p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 p-3 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i><?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-4">
        <!-- Left: Form -->
        <div class="col-lg-8">
            <div class="card card-custom p-4 p-md-5">
                <h4 class="fw-bold text-dark mb-1">Table Reservation Form</h4>
                <p class="text-muted small mb-4">Please select your preferred date, time slot, and guest count.</p>

                <form action="reservations.php" method="POST" id="reserveForm" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <!-- Date -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Reservation Date <span class="text-danger">*</span></label>
                            <input type="date" name="reservation_date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <!-- Time Slot -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Preferred Time Slot <span class="text-danger">*</span></label>
                            <select name="reservation_time" class="form-select" required>
                                <optgroup label="Lunch Hours">
                                    <option value="01:00 PM">01:00 PM</option>
                                    <option value="02:00 PM">02:00 PM</option>
                                    <option value="03:00 PM">03:00 PM</option>
                                </optgroup>
                                <optgroup label="Dinner Hours">
                                    <option value="07:00 PM">07:00 PM</option>
                                    <option value="08:00 PM">08:00 PM</option>
                                    <option value="08:30 PM" selected>08:30 PM (Peak)</option>
                                    <option value="09:30 PM">09:30 PM</option>
                                    <option value="10:30 PM">10:30 PM</option>
                                    <option value="11:30 PM">11:30 PM</option>
                                </optgroup>
                            </select>
                        </div>

                        <!-- Guests -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Number of Guests <span class="text-danger">*</span></label>
                            <select name="guest_count" class="form-select" required>
                                <option value="1">1 Person</option>
                                <option value="2">2 Persons (Couple)</option>
                                <option value="3">3 Persons</option>
                                <option value="4" selected>4 Persons (Family)</option>
                                <option value="5">5 Persons</option>
                                <option value="6">6 Persons (Family Feast)</option>
                                <option value="8">8 Persons (Executive)</option>
                                <option value="10">10 Persons (Celebration)</option>
                                <option value="12">12+ Persons (Grand Table)</option>
                            </select>
                        </div>

                        <!-- Seating Preference -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Seating Area Preference</label>
                            <select name="seating_preference" class="form-select">
                                <option value="Any" selected>Any Available Area</option>
                                <option value="Indoor Dining">Indoor Dining (AC)</option>
                                <option value="Outdoor Terrace">Outdoor Garden / Terrace</option>
                                <option value="Family Lounge">Family Lounge</option>
                                <option value="VIP Lounge">VIP Private Lounge</option>
                            </select>
                        </div>

                        <div class="col-12"><hr class="my-2"></div>

                        <!-- Contact Details -->
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Your Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" class="form-control" placeholder="e.g. Minal Khan" value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contact Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" name="customer_phone" id="res_phone"
                                   class="form-control" placeholder="03001234567 (11 digits)"
                                   maxlength="11"
                                   value="<?= htmlspecialchars($_SESSION['user_phone'] ?? '') ?>" required>
                            <div class="invalid-feedback" id="resPhoneError"></div>
                            <div class="form-text small text-muted">Must start with 03, exactly 11 digits.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Email Address (Optional)</label>
                            <input type="email" name="customer_email" id="res_email"
                                   class="form-control" placeholder="name@example.com"
                                   value="<?= htmlspecialchars($_SESSION['user_email'] ?? '') ?>">
                            <div class="invalid-feedback" id="resEmailError"></div>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-semibold">Special Request / Celebration Occasion (Optional)</label>
                            <textarea name="special_request" class="form-control" rows="2" placeholder="e.g. Celebrating anniversary / need high chair for toddler / quiet corner please"></textarea>
                        </div>

                        <div class="col-12 pt-2">
                            <button type="submit" name="book_table" class="btn btn-red w-100 py-3 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-calendar2-check-fill fs-5"></i>
                                <span>Confirm Table Reservation</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Right: Information & Policy Card -->
        <div class="col-lg-4">
            <div class="card card-custom p-4 mb-4">
                <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history" style="color: var(--fi-red);"></i> Operating Hours
                </h5>
                <ul class="list-unstyled small mb-0">
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Monday – Friday:</span>
                        <strong class="text-dark">12:30 PM – 01:00 AM</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Saturday &bull; Sunday:</span>
                        <strong class="text-dark">08:00 AM – 01:30 AM</strong>
                    </li>
                    <li class="d-flex justify-content-between py-2">
                        <span class="text-muted">Weekend Breakfast:</span>
                        <strong class="text-success">08:00 AM – 12:00 PM</strong>
                    </li>
                </ul>
            </div>

            <div class="card card-custom p-4" style="background-color: #faf7f5;">
                <h6 class="fw-bold mb-2 text-dark"><i class="bi bi-shield-check me-2" style="color: var(--fi-red);"></i>Reservation Policy</h6>
                <p class="small text-muted mb-2">
                    &bull; Reserved tables are held for a maximum of <strong>15 minutes</strong> past your booking time.
                </p>
                <p class="small text-muted mb-2">
                    &bull; Double booking is strictly prevented: each physical table is locked to your reservation slot.
                </p>
                <p class="small text-muted mb-0">
                    &bull; For party bookings of more than 15 guests, please call our branch directly at <strong>(021) 38899998</strong>.
                </p>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Phone: digits only, max 11
var resPhone = document.getElementById('res_phone');
if (resPhone) {
    resPhone.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
    });
}

// Form validation
document.getElementById('reserveForm').addEventListener('submit', function(e) {
    var valid = true;
    var phone = resPhone ? resPhone.value.trim() : '';
    var email = document.getElementById('res_email') ? document.getElementById('res_email').value.trim() : '';

    // Phone check
    if (!/^03[0-9]{9}$/.test(phone)) {
        document.getElementById('res_phone').classList.add('is-invalid');
        document.getElementById('resPhoneError').textContent = 'Phone must be 11 digits starting with 03 (e.g. 03001234567).';
        valid = false;
    } else {
        document.getElementById('res_phone').classList.remove('is-invalid');
    }

    // Email check (optional)
    if (email) {
        var emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailReg.test(email)) {
            document.getElementById('res_email').classList.add('is-invalid');
            document.getElementById('resEmailError').textContent = 'Please enter a valid email address.';
            valid = false;
        } else {
            document.getElementById('res_email').classList.remove('is-invalid');
        }
    }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
