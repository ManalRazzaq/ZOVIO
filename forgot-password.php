<?php
// forgot-password.php - Step 1: Verify email + phone, then allow password reset (no email/SMTP needed)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';

if (isset($_SESSION['user_id'])) {
    header("Location: customer-dashboard.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (!preg_match('/^03[0-9]{9}$/', $phone)) {
        $error = "Phone must be 11 digits starting with 03 (e.g. 03001234567).";
    } else {
        $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ? AND phone = ? LIMIT 1");
        $stmt->execute([$email, $phone]);
        $user = $stmt->fetch();

        if (!$user) {
            // Generic message — don't reveal which field is wrong
            $error = "No account found with that email and phone combination.";
        } else {
            // Store a short-lived reset permission in session — no token URL, no email needed
            $_SESSION['pwd_reset_user_id']  = $user['id'];
            $_SESSION['pwd_reset_email']    = $user['email'];
            $_SESSION['pwd_reset_expires']  = time() + 900; // 15 minutes
            header("Location: reset-password.php");
            exit;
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
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/dark-mode.css">
    <script src="assets/js/theme-toggle.js"></script>
    <style>
        :root { --fi-red: #941a1a; --fi-red-dark: #731313; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: linear-gradient(135deg, #1a1e21 0%, #2d1414 60%, #941a1a 100%);
            min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 30px 15px;
        }
        h1,h2,h3,h4,h5,h6 { font-family: 'Outfit', sans-serif; }
        .auth-card {
            background: #fff; border-radius: 24px; max-width: 440px; width: 100%;
            padding: 38px; box-shadow: 0 12px 36px rgba(0,0,0,0.12);
        }
        .brand-logo-badge {
            width: 60px; height: 60px; border-radius: 50%;
            background: linear-gradient(135deg, var(--fi-red) 0%, var(--fi-red-dark) 100%);
            color: #fff; display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem; margin: 0 auto 12px;
            box-shadow: 0 4px 14px rgba(148,26,26,0.3);
        }
        .btn-red { background-color: var(--fi-red); color: #fff; border: none; font-weight: 600; padding: 12px 24px; border-radius: 12px; transition: all 0.2s; }
        .btn-red:hover { background-color: var(--fi-red-dark); color: #fff; transform: translateY(-1px); }
        .form-control:focus { border-color: var(--fi-red); box-shadow: 0 0 0 3px rgba(148,26,26,0.12); }
        .step-badge {
            display: inline-flex; align-items: center; gap: 6px;
            background: #fff3f3; color: var(--fi-red); border: 1px solid #f5c6c6;
            border-radius: 20px; padding: 4px 14px; font-size: 0.78rem; font-weight: 600; margin-bottom: 16px;
        }
    </style>
</head>
<body>
<div class="auth-card position-relative">
    <button id="themeToggleBtn" type="button" class="btn btn-sm btn-light border rounded-circle p-2 position-absolute top-0 end-0 m-3" title="Toggle Theme">
        <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
    </button>

    <div class="text-center mb-4">
        <a href="index.php" class="text-decoration-none">
            <div class="brand-logo-badge"><i class="bi bi-fire"></i></div>
            <h3 class="fw-bold mb-1 text-dark">ZOVIO</h3>
        </a>
        <div class="d-flex justify-content-center">
            <span class="step-badge"><i class="bi bi-shield-lock-fill"></i> Step 1 of 2 — Verify Identity</span>
        </div>
        <p class="text-muted small mb-0">Enter your registered email and phone number to proceed.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger small rounded-3">
            <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form action="forgot-password.php" method="POST" id="forgotForm" novalidate>
        <?= csrf_field() ?>

        <div class="mb-3">
            <label class="form-label small fw-semibold">Registered Email Address</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" name="email" id="fp_email"
                       class="form-control border-start-0 ps-0"
                       placeholder="name@email.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="invalid-feedback" id="emailError"></div>
        </div>

        <div class="mb-4">
            <label class="form-label small fw-semibold">Registered Phone Number</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-phone text-muted"></i></span>
                <input type="tel" name="phone" id="fp_phone"
                       class="form-control border-start-0 ps-0"
                       placeholder="03001234567" maxlength="11"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>"
                       required>
            </div>
            <div class="invalid-feedback" id="phoneError"></div>
        </div>

        <button type="submit" name="request_reset" class="btn btn-red w-100 py-3 mb-3">
            <i class="bi bi-shield-check me-1"></i> Verify &amp; Continue
        </button>

        <div class="text-center small">
            <a href="login.php" class="text-decoration-none fw-semibold" style="color: var(--fi-red);">
                <i class="bi bi-arrow-left me-1"></i> Back to Sign In
            </a>
        </div>
    </form>

    <div class="mt-4 p-3 rounded-3" style="background:#f8f9fa; border:1px solid #e9ecef;">
        <p class="small text-muted mb-0">
            <i class="bi bi-info-circle me-1"></i>
            Enter the email and phone number you used when creating your account. Both must match to continue.
        </p>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('forgotForm').addEventListener('submit', function(e) {
    let valid = true;
    const email = document.getElementById('fp_email').value.trim();
    const phone = document.getElementById('fp_phone').value.trim();
    const emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phoneReg = /^03[0-9]{9}$/;

    if (!email || !emailReg.test(email)) {
        setInvalid('fp_email', 'emailError', 'Please enter a valid email address.');
        valid = false;
    } else { clearInvalid('fp_email', 'emailError'); }

    if (!phone || !phoneReg.test(phone)) {
        setInvalid('fp_phone', 'phoneError', 'Phone must be 11 digits starting with 03.');
        valid = false;
    } else { clearInvalid('fp_phone', 'phoneError'); }

    if (!valid) e.preventDefault();
});

function setInvalid(fId, eId, msg) {
    document.getElementById(fId).classList.add('is-invalid');
    const el = document.getElementById(eId);
    el.textContent = msg; el.style.display = 'block';
}
function clearInvalid(fId, eId) {
    document.getElementById(fId).classList.remove('is-invalid');
    document.getElementById(eId).style.display = 'none';
}
</script>
</body>
</html>
