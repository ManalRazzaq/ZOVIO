<?php
// login.php - Customer Login with Validations
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    header("Location: customer-dashboard.php");
    exit;
}

$error       = '';
$redirect_to = safe_redirect_target($_GET['redirect'] ?? 'customer-dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $identifier     = trim($_POST['identifier'] ?? '');
    $password       = $_POST['password'] ?? '';
    $redirect_target = safe_redirect_target($_POST['redirect_to'] ?? 'customer-dashboard.php');

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh and try again.";
    } elseif (empty($identifier) || empty($password)) {
        $error = "Please enter your email/phone and password.";
    } elseif (!filter_var($identifier, FILTER_VALIDATE_EMAIL) && !preg_match('/^03[0-9]{9}$/', $identifier)) {
        $error = "Please enter a valid email address or 11-digit phone number (03XXXXXXXXX).";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR phone = ?");
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user['id'];
                $_SESSION['user_name']  = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_phone'] = $user['phone'];

                header("Location: " . $redirect_target);
                exit;
            } else {
                $error = "Invalid email/phone or password. Please try again.";
            }
        } catch (PDOException $e) {
            $error = "Login error: " . $e->getMessage();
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
    <!-- Dark Mode Theme & Preload -->
    <link rel="stylesheet" href="assets/css/dark-mode.css">
    <script src="assets/js/theme-toggle.js"></script>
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
            min-height: 100vh;
                        background: linear-gradient(135deg, #1a1e21 0%, #2d1414 60%, #941a1a 100%);

            display: flex; align-items: center; justify-content: center;
            padding: 30px 15px;
        }
        h1,h2,h3,h4,h5,h6 { font-family: 'Outfit', sans-serif; }
        .auth-card {
            background: #ffffff;
            border: 1px solid #ede8e3;
            border-radius: 24px;
            box-shadow: 0 12px 36px rgba(0,0,0,0.05);
            max-width: 440px; width: 100%; padding: 38px;
        }
        .brand-logo-badge {
            width: 60px; height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--fi-red) 0%, var(--fi-red-dark) 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem; margin: 0 auto 12px;
            box-shadow: 0 4px 14px rgba(148,26,26,0.3);
        }
        .btn-red {
            background-color: var(--fi-red); color: #fff;
            border: none; font-weight: 600; padding: 12px 24px;
            border-radius: 12px; transition: all 0.2s;
        }
        .btn-red:hover { background-color: var(--fi-red-dark); color: #fff; transform: translateY(-1px); }
        .form-control:focus { border-color: var(--fi-red); box-shadow: 0 0 0 3px rgba(148,26,26,0.12); }
        .form-control.is-valid { border-color: #198754; }
    </style>
</head>
<body>

<div class="auth-card position-relative">
    <button id="themeToggleBtn" type="button" class="btn btn-sm btn-light border rounded-circle p-2 text-dark position-absolute top-0 end-0 m-3" title="Toggle Theme" aria-label="Toggle Theme">
        <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
    </button>
    <div class="text-center mb-4">
        <a href="index.php" class="text-decoration-none">
            <div class="brand-logo-badge">
                <i class="bi bi-fire"></i>
            </div>
            <h3 class="fw-bold mb-1 text-dark">ZOVIO</h3>
        </a>
        <p class="text-muted small">Sign in to view your orders, live tracking &amp; reservations.</p>
    </div>

    <?php if (isset($_GET['reason']) && $_GET['reason'] === 'login_required'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-3 small p-3" role="alert">
            <i class="bi bi-shield-lock-fill me-1 text-danger"></i> <strong>Sign In Required:</strong> Please sign in to your account to proceed with checkout or book a table. Your cart items are safely preserved!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 small p-3" role="alert">
            <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST" id="loginForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirect_to) ?>">

        <div class="mb-3">
            <label class="form-label small fw-semibold">Email or Phone Number</label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                <input type="text" name="identifier" id="login_identifier"
                       class="form-control border-start-0 ps-0"
                       placeholder="name@email.com or 03001234567"
                       value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="invalid-feedback" id="identifierError"></div>
        </div>

        <div class="mb-4">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label small fw-semibold mb-1">Password</label>
                <a href="forgot-password.php" class="small text-decoration-none fw-semibold" style="color: var(--fi-red);">Forgot Password?</a>
            </div>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" name="password" id="login_password"
                       class="form-control border-start-0 ps-0"
                       placeholder="Your account password" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePass">
                    <i class="bi bi-eye" id="eyeIcon"></i>
                </button>
            </div>
            <div class="invalid-feedback" id="passwordError"></div>
        </div>

        <button type="submit" name="login" class="btn btn-red w-100 py-3 mb-3">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </button>

        <div class="text-center small text-muted">
            Don't have an account? <a href="register.php<?= !empty($redirect_to) ? '?redirect=' . urlencode($redirect_to) . '&reason=login_required' : '' ?>" class="fw-bold text-decoration-none" style="color: var(--fi-red);">Create Account</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Toggle password
document.getElementById('togglePass').addEventListener('click', function() {
    const f = document.getElementById('login_password');
    const i = document.getElementById('eyeIcon');
    f.type = f.type === 'password' ? 'text' : 'password';
    i.className = f.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
});

// Form validation
document.getElementById('loginForm').addEventListener('submit', function(e) {
    let valid = true;
    const id  = document.getElementById('login_identifier').value.trim();
    const pw  = document.getElementById('login_password').value;

    const emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const phoneReg = /^03[0-9]{9}$/;

    if (!id) {
        setInvalid('login_identifier','identifierError','Please enter your email or phone number.');
        valid = false;
    } else if (!emailReg.test(id) && !phoneReg.test(id)) {
        setInvalid('login_identifier','identifierError','Enter a valid email or 11-digit phone starting with 03.');
        valid = false;
    } else { clearInvalid('login_identifier','identifierError'); }

    if (!pw) {
        setInvalid('login_password','passwordError','Please enter your password.');
        valid = false;
    } else { clearInvalid('login_password','passwordError'); }

    if (!valid) e.preventDefault();
});

function setInvalid(fId, eId, msg) {
    document.getElementById(fId).classList.add('is-invalid');
    const eEl = document.getElementById(eId);
    eEl.textContent = msg;
    eEl.style.display = 'block';
}
function clearInvalid(fId, eId) {
    document.getElementById(fId).classList.remove('is-invalid');
    document.getElementById(eId).style.display = 'none';
}
</script>
</body>
</html>