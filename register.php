<?php
// register.php - Customer Registration with Strong Validations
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

$error   = '';
$success = '';
$redirect_to = safe_redirect_target($_GET['redirect'] ?? 'customer-dashboard.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $password         = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $redirect_target  = safe_redirect_target($_POST['redirect_to'] ?? 'customer-dashboard.php');

    // === SERVER-SIDE VALIDATIONS ===
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh and try again.";
    } elseif (empty($name) || empty($email) || empty($phone) || empty($password)) {
        $error = "Please fill in all required fields.";
    } elseif (strlen($name) < 2) {
        $error = "Full name must be at least 2 characters.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address (e.g. name@example.com).";
    } elseif (!preg_match('/^03[0-9]{9}$/', $phone)) {
        $error = "Phone number must be exactly 11 digits starting with 03 (e.g. 03001234567).";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $password)) {
        $error = "Password must be at least 8 characters with uppercase, lowercase, a number, and a special character (@$!%*?&).";
    } elseif ($password !== $confirm_password) {
        $error = "Passwords do not match. Please try again.";
    } else {
        try {
            $check_stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $check_stmt->execute([$email]);
            if ($check_stmt->fetch()) {
                $error = "An account with this email already exists. Please sign in instead.";
            } else {
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
                $stmt->execute([$name, $email, $phone, $hashed_password]);

                $user_id = $pdo->lastInsertId();
                session_regenerate_id(true);
                $_SESSION['user_id']    = $user_id;
                $_SESSION['user_name']  = $name;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_phone'] = $phone;

                header("Location: " . $redirect_target);
                exit;
            }
        } catch (PDOException $e) {
            $error = "Registration error: " . $e->getMessage();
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
         background: linear-gradient(135deg, #1a1e21 0%, #2d1414 60%, #941a1a 100%);

            color: var(--fi-ink);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }
        h1,h2,h3,h4,h5,h6 { font-family: 'Outfit', sans-serif; }
        .auth-card {
            background: #ffffff;
            border: 1px solid #ede8e3;
            border-radius: 24px;
            box-shadow: 0 12px 36px rgba(0,0,0,0.05);
            max-width: 500px;
            width: 100%;
            padding: 38px;
        }
        .brand-logo-badge {
            width: 60px; height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--fi-red) 0%, var(--fi-red-dark) 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.7rem;
            margin: 0 auto 12px;
            box-shadow: 0 4px 14px rgba(148,26,26,0.3);
        }
        .btn-red {
            background-color: var(--fi-red);
            color: #fff; border: none;
            font-weight: 600; padding: 12px 24px;
            border-radius: 12px; transition: all 0.2s;
        }
        .btn-red:hover { background-color: var(--fi-red-dark); color: #fff; transform: translateY(-1px); }

        /* Password Strength Meter */
        .strength-bar { height: 4px; border-radius: 4px; transition: all 0.3s; margin-top: 6px; }
        .strength-weak   { background: #dc3545; width: 25%; }
        .strength-fair   { background: #fd7e14; width: 50%; }
        .strength-good   { background: #ffc107; width: 75%; }
        .strength-strong { background: #198754; width: 100%; }
        .strength-hint { font-size: 0.72rem; margin-top: 4px; }
        .req-item { font-size: 0.75rem; color: #6c757d; display: flex; align-items: center; gap: 4px; }
        .req-item.ok { color: #198754; }
        .req-item i { font-size: 0.7rem; }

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
        <p class="text-muted small">Create your account to order food &amp; track reservations.</p>
    </div>

    <?php if (isset($_GET['reason']) && $_GET['reason'] === 'login_required'): ?>
        <div class="alert alert-warning alert-dismissible fade show rounded-3 small p-3" role="alert">
            <i class="bi bi-shield-lock-fill me-1 text-danger"></i> <strong>Account Required:</strong> Please create an account or sign in to complete your order or table reservation. Your cart is preserved!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show rounded-3 small p-3" role="alert">
            <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST" id="registerForm" novalidate>
        <?= csrf_field() ?>
        <input type="hidden" name="redirect_to" value="<?= htmlspecialchars($redirect_to) ?>">

        <!-- Full Name -->
        <div class="mb-3">
            <label class="form-label small fw-semibold">Full Name <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                <input type="text" name="name" id="reg_name"
                       class="form-control border-start-0 ps-0"
                       placeholder="e.g. Minal Khan"
                       value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
            </div>
            <div class="invalid-feedback" id="nameError"></div>
        </div>

        <!-- Email -->
        <div class="mb-3">
            <label class="form-label small fw-semibold">Email Address <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-muted"></i></span>
                <input type="email" name="email" id="reg_email"
                       class="form-control border-start-0 ps-0"
                       placeholder="name@example.com"
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
            </div>
            <div class="invalid-feedback" id="emailError"></div>
        </div>

        <!-- Phone -->
        <div class="mb-3">
            <label class="form-label small fw-semibold">Phone Number <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-telephone text-muted"></i></span>
                <input type="tel" name="phone" id="reg_phone"
                       class="form-control border-start-0 ps-0"
                       placeholder="03001234567 (11 digits)"
                       maxlength="11"
                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
            </div>
            <div class="invalid-feedback" id="phoneError"></div>
            <div class="form-text small text-muted">Must start with 03 and be exactly 11 digits.</div>
        </div>

        <!-- Password -->
        <div class="mb-3">
            <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                <input type="password" name="password" id="reg_password"
                       class="form-control border-start-0 ps-0"
                       placeholder="Strong password required" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePass1">
                    <i class="bi bi-eye" id="eyeIcon1"></i>
                </button>
            </div>
            <div id="strengthBar" class="strength-bar" style="display:none;"></div>
            <div id="strengthLabel" class="strength-hint text-muted"></div>
            <!-- Requirements checklist -->
            <div class="mt-2 ps-1" id="passReqs">
                <div class="req-item" id="req_len"><i class="bi bi-circle"></i> At least 8 characters</div>
                <div class="req-item" id="req_upper"><i class="bi bi-circle"></i> One uppercase letter (A-Z)</div>
                <div class="req-item" id="req_lower"><i class="bi bi-circle"></i> One lowercase letter (a-z)</div>
                <div class="req-item" id="req_num"><i class="bi bi-circle"></i> One number (0-9)</div>
                <div class="req-item" id="req_special"><i class="bi bi-circle"></i> One special character (@$!%*?&)</div>
            </div>
            <div class="invalid-feedback" id="passError"></div>
        </div>

        <!-- Confirm Password -->
        <div class="mb-4">
            <label class="form-label small fw-semibold">Confirm Password <span class="text-danger">*</span></label>
            <div class="input-group">
                <span class="input-group-text bg-light border-end-0"><i class="bi bi-shield-check text-muted"></i></span>
                <input type="password" name="confirm_password" id="reg_confirm"
                       class="form-control border-start-0 ps-0"
                       placeholder="Repeat your password" required>
                <button class="btn btn-outline-secondary" type="button" id="togglePass2">
                    <i class="bi bi-eye" id="eyeIcon2"></i>
                </button>
            </div>
            <div class="invalid-feedback" id="confirmError"></div>
        </div>

        <button type="submit" name="register" class="btn btn-red w-100 py-3 mb-3">
            <i class="bi bi-person-plus me-1"></i> Create Account
        </button>

        <div class="text-center small text-muted">
            Already have an account? <a href="login.php<?= !empty($redirect_to) ? '?redirect=' . urlencode($redirect_to) . '&reason=login_required' : '' ?>" class="fw-bold text-decoration-none" style="color: var(--fi-red);">Sign In</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// === Toggle password visibility ===
function toggleVisibility(btnId, fieldId, iconId) {
    document.getElementById(btnId).addEventListener('click', function() {
        const f = document.getElementById(fieldId);
        const i = document.getElementById(iconId);
        f.type = f.type === 'password' ? 'text' : 'password';
        i.className = f.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
}
toggleVisibility('togglePass1', 'reg_password', 'eyeIcon1');
toggleVisibility('togglePass2', 'reg_confirm',  'eyeIcon2');

// === Password strength meter ===
const passField = document.getElementById('reg_password');
const bar = document.getElementById('strengthBar');
const label = document.getElementById('strengthLabel');

function checkReq(id, test) {
    const el = document.getElementById(id);
    if (test) {
        el.classList.add('ok');
        el.querySelector('i').className = 'bi bi-check-circle-fill';
    } else {
        el.classList.remove('ok');
        el.querySelector('i').className = 'bi bi-circle';
    }
    return test;
}

passField.addEventListener('input', function() {
    const v = this.value;
    bar.style.display = v ? 'block' : 'none';

    const hasLen     = checkReq('req_len',     v.length >= 8);
    const hasUpper   = checkReq('req_upper',   /[A-Z]/.test(v));
    const hasLower   = checkReq('req_lower',   /[a-z]/.test(v));
    const hasNum     = checkReq('req_num',     /\d/.test(v));
    const hasSpecial = checkReq('req_special', /[@$!%*?&]/.test(v));

    const score = [hasLen, hasUpper, hasLower, hasNum, hasSpecial].filter(Boolean).length;
    bar.className = 'strength-bar';
    if (score <= 1)      { bar.classList.add('strength-weak');   label.textContent = 'Weak'; label.style.color = '#dc3545'; }
    else if (score === 2){ bar.classList.add('strength-fair');   label.textContent = 'Fair'; label.style.color = '#fd7e14'; }
    else if (score === 3 || score === 4){ bar.classList.add('strength-good'); label.textContent = 'Good'; label.style.color = '#ffc107'; }
    else                 { bar.classList.add('strength-strong'); label.textContent = 'Strong ✓'; label.style.color = '#198754'; }
});

// === Phone: allow only digits ===
document.getElementById('reg_phone').addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9]/g, '').slice(0, 11);
});

// === Form submission validation ===
document.getElementById('registerForm').addEventListener('submit', function(e) {
    let valid = true;
    const name    = document.getElementById('reg_name').value.trim();
    const email   = document.getElementById('reg_email').value.trim();
    const phone   = document.getElementById('reg_phone').value.trim();
    const pass    = document.getElementById('reg_password').value;
    const confirm = document.getElementById('reg_confirm').value;

    // Name
    if (name.length < 2) {
        setInvalid('reg_name', 'nameError', 'Full name must be at least 2 characters.');
        valid = false;
    } else { clearInvalid('reg_name', 'nameError'); }

    // Email
    const emailReg = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailReg.test(email)) {
        setInvalid('reg_email', 'emailError', 'Please enter a valid email address.');
        valid = false;
    } else { clearInvalid('reg_email', 'emailError'); }

    // Phone
    const phoneReg = /^03[0-9]{9}$/;
    if (!phoneReg.test(phone)) {
        setInvalid('reg_phone', 'phoneError', 'Phone must be 11 digits starting with 03 (e.g. 03001234567).');
        valid = false;
    } else { clearInvalid('reg_phone', 'phoneError'); }

    // Password
    const passReg = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;
    if (!passReg.test(pass)) {
        setInvalid('reg_password', 'passError', 'Password does not meet security requirements.');
        valid = false;
    } else { clearInvalid('reg_password', 'passError'); }

    // Confirm password
    if (pass !== confirm) {
        setInvalid('reg_confirm', 'confirmError', 'Passwords do not match.');
        valid = false;
    } else { clearInvalid('reg_confirm', 'confirmError'); }

    if (!valid) e.preventDefault();
});

function setInvalid(fieldId, errorId, msg) {
    const f = document.getElementById(fieldId);
    f.classList.add('is-invalid');
    f.classList.remove('is-valid');
    document.getElementById(errorId).textContent = msg;
    document.getElementById(errorId).style.display = 'block';
}
function clearInvalid(fieldId, errorId) {
    const f = document.getElementById(fieldId);
    f.classList.remove('is-invalid');
    f.classList.add('is-valid');
    document.getElementById(errorId).style.display = 'none';
}
</script>
</body>
</html>
