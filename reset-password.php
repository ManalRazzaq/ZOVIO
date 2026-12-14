<?php
// reset-password.php - Step 2: Set new password (session-based, no token URL needed)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';
require_once 'includes/csrf.php';

// Block direct access — must come from forgot-password.php verification
$reset_user_id = $_SESSION['pwd_reset_user_id'] ?? null;
$reset_email   = $_SESSION['pwd_reset_email']   ?? null;
$reset_expires = $_SESSION['pwd_reset_expires'] ?? 0;

$session_valid = $reset_user_id && $reset_email && (time() < $reset_expires);

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $new_pass = $_POST['password']         ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh and try again.";
    } elseif (!$session_valid) {
        $error = "Your session has expired. Please start over.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $new_pass)) {
        $error = "Password must be 8+ characters with uppercase, lowercase, a number, and a special character (@$!%*?&).";
    } elseif ($new_pass !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        try {
            $hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ? AND email = ?");
            $stmt->execute([$hash, $reset_user_id, $reset_email]);

            // Clear reset session keys immediately
            unset($_SESSION['pwd_reset_user_id'], $_SESSION['pwd_reset_email'], $_SESSION['pwd_reset_expires']);

            $success = true;
        } catch (PDOException $e) {
            $error = "Could not update password right now. Please try again.";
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
        .strength-bar { height: 5px; border-radius: 4px; transition: all 0.3s; background: #e9ecef; }
        .strength-bar .fill { height: 100%; border-radius: 4px; transition: all 0.3s; width: 0%; }
        .success-icon {
            width: 70px; height: 70px; border-radius: 50%;
            background: linear-gradient(135deg, #198754, #0d6e3f);
            color: #fff; display: flex; align-items: center; justify-content: center;
            font-size: 2rem; margin: 0 auto 16px;
            box-shadow: 0 4px 14px rgba(25,135,84,0.3);
            animation: popIn 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        @keyframes popIn {
            0% { transform: scale(0.5); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
    </style>
</head>
<body>
<div class="auth-card position-relative">
    <button id="themeToggleBtn" type="button" class="btn btn-sm btn-light border rounded-circle p-2 position-absolute top-0 end-0 m-3" title="Toggle Theme">
        <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
    </button>

    <?php if ($success): ?>
        <!-- SUCCESS STATE -->
        <div class="text-center py-2">
            <div class="success-icon"><i class="bi bi-check-lg"></i></div>
            <h3 class="fw-bold text-dark mb-2">Password Updated!</h3>
            <p class="text-muted small mb-4">Your password has been reset successfully. You can now sign in with your new password.</p>
            <a href="login.php" class="btn btn-red w-100 py-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In Now
            </a>
        </div>

    <?php elseif (!$session_valid): ?>
        <!-- INVALID / EXPIRED SESSION -->
        <div class="text-center py-2">
            <a href="index.php" class="text-decoration-none">
                <div class="brand-logo-badge"><i class="bi bi-fire"></i></div>
                <h3 class="fw-bold mb-1 text-dark">ZOVIO</h3>
            </a>
            <div class="alert alert-warning rounded-3 small mt-3 text-start">
                <i class="bi bi-clock-history me-1"></i>
                <strong>Session Expired</strong> — This page can only be reached after verifying your identity.
                Your 15-minute window may have passed.
            </div>
            <a href="forgot-password.php" class="btn btn-red w-100 py-3 mt-2">
                <i class="bi bi-arrow-repeat me-1"></i> Start Over
            </a>
            <div class="mt-3">
                <a href="login.php" class="small text-decoration-none fw-semibold" style="color: var(--fi-red);">
                    <i class="bi bi-arrow-left me-1"></i> Back to Sign In
                </a>
            </div>
        </div>

    <?php else: ?>
        <!-- RESET FORM -->
        <div class="text-center mb-4">
            <a href="index.php" class="text-decoration-none">
                <div class="brand-logo-badge"><i class="bi bi-fire"></i></div>
                <h3 class="fw-bold mb-1 text-dark">ZOVIO</h3>
            </a>
            <div class="d-flex justify-content-center">
                <span class="step-badge"><i class="bi bi-lock-fill"></i> Step 2 of 2 — Set New Password</span>
            </div>
            <p class="text-muted small mb-0">
                Resetting for <strong><?= htmlspecialchars($reset_email) ?></strong>
            </p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger small rounded-3">
                <i class="bi bi-exclamation-circle-fill me-1"></i> <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <!-- Expiry countdown -->
        <div class="d-flex align-items-center gap-2 mb-3 p-2 rounded-3" style="background:#fff8e1; border:1px solid #ffe082;">
            <i class="bi bi-clock text-warning"></i>
            <span class="small text-muted">Session expires in <strong id="countdown">15:00</strong></span>
        </div>

        <form action="reset-password.php" method="POST" id="resetForm" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label small fw-semibold">New Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                    <input type="password" name="password" id="new_pass"
                           class="form-control border-start-0 ps-0"
                           placeholder="8+ chars, A-Z, 0-9, @$!%*?&"
                           required autocomplete="new-password">
                    <button class="btn btn-outline-secondary" type="button" id="togglePass1">
                        <i class="bi bi-eye" id="eyeIcon1"></i>
                    </button>
                </div>
                <div class="strength-bar mt-1"><div class="fill" id="strengthFill"></div></div>
                <div class="d-flex justify-content-between mt-1">
                    <span class="small text-muted" id="strengthLabel"></span>
                </div>
                <div class="invalid-feedback" id="passError"></div>
            </div>

            <div class="mb-4">
                <label class="form-label small fw-semibold">Confirm New Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock-fill text-muted"></i></span>
                    <input type="password" name="confirm_password" id="conf_pass"
                           class="form-control border-start-0 ps-0"
                           placeholder="Re-enter your new password"
                           required autocomplete="new-password">
                    <button class="btn btn-outline-secondary" type="button" id="togglePass2">
                        <i class="bi bi-eye" id="eyeIcon2"></i>
                    </button>
                </div>
                <div class="invalid-feedback" id="confError"></div>
            </div>

            <!-- Password rules hint -->
            <div class="mb-3 p-3 rounded-3 small" style="background:#f8f9fa; border:1px solid #e9ecef;">
                <div class="fw-semibold mb-2 text-dark"><i class="bi bi-info-circle me-1"></i> Password must have:</div>
                <div class="d-flex flex-column gap-1">
                    <span id="rule_len"  class="text-muted"><i class="bi bi-x-circle me-1"></i> At least 8 characters</span>
                    <span id="rule_up"   class="text-muted"><i class="bi bi-x-circle me-1"></i> One uppercase letter (A-Z)</span>
                    <span id="rule_low"  class="text-muted"><i class="bi bi-x-circle me-1"></i> One lowercase letter (a-z)</span>
                    <span id="rule_num"  class="text-muted"><i class="bi bi-x-circle me-1"></i> One number (0-9)</span>
                    <span id="rule_spec" class="text-muted"><i class="bi bi-x-circle me-1"></i> One special character (@$!%*?&)</span>
                </div>
            </div>

            <button type="submit" name="reset_password" class="btn btn-red w-100 py-3 mb-3">
                <i class="bi bi-shield-check me-1"></i> Save New Password
            </button>

            <div class="text-center small">
                <a href="forgot-password.php" class="text-decoration-none fw-semibold" style="color: var(--fi-red);">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
            </div>
        </form>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password toggle
function toggleVis(btnId, iconId, fieldId) {
    const btn = document.getElementById(btnId);
    if (!btn) return;
    btn.addEventListener('click', function() {
        const f = document.getElementById(fieldId);
        const i = document.getElementById(iconId);
        f.type = f.type === 'password' ? 'text' : 'password';
        i.className = f.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
}
toggleVis('togglePass1','eyeIcon1','new_pass');
toggleVis('togglePass2','eyeIcon2','conf_pass');

// Live password rules checker
const passField = document.getElementById('new_pass');
if (passField) {
    passField.addEventListener('input', function() {
        const v = this.value;
        const rules = [
            { id: 'rule_len',  ok: v.length >= 8 },
            { id: 'rule_up',   ok: /[A-Z]/.test(v) },
            { id: 'rule_low',  ok: /[a-z]/.test(v) },
            { id: 'rule_num',  ok: /\d/.test(v) },
            { id: 'rule_spec', ok: /[@$!%*?&]/.test(v) },
        ];
        let passed = 0;
        rules.forEach(r => {
            const el = document.getElementById(r.id);
            const icon = r.ok ? 'bi-check-circle-fill text-success' : 'bi-x-circle text-muted';
            el.className = r.ok ? 'text-success' : 'text-muted';
            el.querySelector('i').className = 'bi ' + icon + ' me-1';
            if (r.ok) passed++;
        });
        // Strength bar
        const fill   = document.getElementById('strengthFill');
        const label  = document.getElementById('strengthLabel');
        const pct    = (passed / 5) * 100;
        fill.style.width = pct + '%';
        if (passed <= 2) { fill.style.background = '#dc3545'; label.textContent = 'Weak'; label.style.color = '#dc3545'; }
        else if (passed <= 3) { fill.style.background = '#fd7e14'; label.textContent = 'Fair'; label.style.color = '#fd7e14'; }
        else if (passed === 4) { fill.style.background = '#ffc107'; label.textContent = 'Good'; label.style.color = '#856404'; }
        else { fill.style.background = '#198754'; label.textContent = 'Strong'; label.style.color = '#198754'; }
    });
}

// Form submit validation
const resetForm = document.getElementById('resetForm');
if (resetForm) {
    resetForm.addEventListener('submit', function(e) {
        let valid = true;
        const pw  = document.getElementById('new_pass').value;
        const cpw = document.getElementById('conf_pass').value;
        const reg = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/;

        if (!reg.test(pw)) {
            setInvalid('new_pass','passError','Password does not meet all requirements above.');
            valid = false;
        } else { clearInvalid('new_pass','passError'); }

        if (pw !== cpw) {
            setInvalid('conf_pass','confError','Passwords do not match.');
            valid = false;
        } else { clearInvalid('conf_pass','confError'); }

        if (!valid) e.preventDefault();
    });
}

function setInvalid(fId, eId, msg) {
    document.getElementById(fId).classList.add('is-invalid');
    const el = document.getElementById(eId);
    el.textContent = msg; el.style.display = 'block';
}
function clearInvalid(fId, eId) {
    document.getElementById(fId).classList.remove('is-invalid');
    document.getElementById(eId).style.display = 'none';
}

// 15-minute countdown timer
const countdownEl = document.getElementById('countdown');
if (countdownEl) {
    let secs = 15 * 60;
    const timer = setInterval(function() {
        secs--;
        if (secs <= 0) {
            clearInterval(timer);
            countdownEl.textContent = '00:00';
            countdownEl.style.color = '#dc3545';
            return;
        }
        const m = String(Math.floor(secs / 60)).padStart(2, '0');
        const s = String(secs % 60).padStart(2, '0');
        countdownEl.textContent = m + ':' + s;
        if (secs <= 60) countdownEl.style.color = '#dc3545';
    }, 1000);
}
</script>
</body>
</html>
