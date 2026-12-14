<?php
// admin/login.php - ZOVIO Admin Login — Dark Theme
if (session_status() === PHP_SESSION_NONE) session_start();
require_once '../config/db.php';
require_once '../includes/csrf.php';

if (!empty($_SESSION['admin_logged_in'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid or expired security token. Please refresh and try again.";
    } elseif (empty($identifier) || empty($password)) {
        $error = "Please enter your admin credentials.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? OR username = ? LIMIT 1");
            $stmt->execute([$identifier, $identifier]);
            $admin = $stmt->fetch();
            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id']        = $admin['id'];
                $_SESSION['admin_username']  = $admin['username'];
                $_SESSION['admin_email']     = $admin['email'];
                header("Location: index.php");
                exit;
            } else {
                $error = "Invalid credentials. Please try again.";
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
    <title>Admin Login ZOVIO</title>
      <link rel="icon" type="image/png" href="../uploads/dishes/LOGO.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --red:       #e03535;
            --red-dark:  #b82424;
            --bg-base:   #0f1117;
            --bg-surf:   #161b24;
            --bg-elev:   #1c2333;
            --border:    #252d3d;
            --blight:    #2a3347;
            --tp:        #e8ecf0;
            --ts:        #8b96a7;
            --tm:        #5a6478;
        }

        *, *::before, *::after { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg-base);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            position: relative;
            overflow: hidden;
        }

        /* Subtle background glow */
        body::before {
            content: '';
            position: fixed;
            top: -30%;
            left: -20%;
            width: 60%;
            height: 70%;
            background: radial-gradient(ellipse, rgba(224,53,53,0.07) 0%, transparent 70%);
            pointer-events: none;
        }
        body::after {
            content: '';
            position: fixed;
            bottom: -30%;
            right: -20%;
            width: 60%;
            height: 70%;
            background: radial-gradient(ellipse, rgba(224,53,53,0.05) 0%, transparent 70%);
            pointer-events: none;
        }

        .login-wrap { width: 100%; max-width: 400px; position: relative; z-index: 1; }

        /* Brand section */
        .login-brand {
            text-align: center;
            margin-bottom: 28px;
        }

        .login-icon {
            width: 56px; height: 56px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%);
            color: #fff;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.5rem;
            margin: 0 auto 14px;
            box-shadow: 0 8px 24px rgba(224,53,53,0.35);
        }

        .login-brand-name {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--tp);
            letter-spacing: 2px;
            margin-bottom: 4px;
        }

        .login-brand-sub {
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--tm);
        }

        /* Card */
        .login-card {
            background: var(--bg-surf);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 32px;
        }

        .login-card-header {
            margin-bottom: 24px;
        }

        .admin-access-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            background: rgba(224,53,53,0.1);
            border: 1px solid rgba(224,53,53,0.2);
            color: #ff7070;
            border-radius: 20px;
            padding: 3px 10px;
            font-size: 0.65rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .login-heading {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--tp);
            margin-bottom: 4px;
        }

        .login-subtext {
            font-size: 0.8rem;
            color: var(--ts);
        }

        /* Form */
        .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--ts);
            margin-bottom: 6px;
        }

        .form-control {
            background: var(--bg-elev);
            border: 1px solid var(--blight);
            border-radius: 8px;
            color: var(--tp);
            padding: 10px 14px;
            font-size: 0.875rem;
            font-family: 'Inter', sans-serif;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        .form-control:focus {
            background: var(--bg-elev);
            border-color: var(--red);
            color: var(--tp);
            box-shadow: 0 0 0 3px rgba(224,53,53,0.15);
        }
        .form-control::placeholder { color: var(--tm); }

        .input-group-text {
            background: var(--bg-elev);
            border: 1px solid var(--blight);
            border-right: none;
            border-radius: 8px 0 0 8px;
            color: var(--tm);
        }
        .input-group .form-control { border-left: none; border-radius: 0 8px 8px 0; }
        .input-group .btn {
            background: var(--bg-elev);
            border: 1px solid var(--blight);
            border-left: none;
            border-radius: 0 8px 8px 0;
            color: var(--tm);
            transition: color 0.18s;
        }
        .input-group .btn:hover { color: var(--tp); }

        .btn-login {
            background: linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            font-size: 0.875rem;
            padding: 11px;
            width: 100%;
            transition: all 0.2s;
            box-shadow: 0 4px 14px rgba(224,53,53,0.3);
            font-family: 'Inter', sans-serif;
        }
        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(224,53,53,0.4);
            color: #fff;
        }

        .alert-danger {
            background: rgba(224,53,53,0.1);
            border: 1px solid rgba(224,53,53,0.25);
            color: #fca5a5;
            border-radius: 8px;
            font-size: 0.82rem;
            padding: 10px 14px;
        }
        .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }

        .back-link {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            color: var(--tm);
            text-decoration: none;
            font-size: 0.78rem;
            margin-top: 20px;
            transition: color 0.18s;
        }
        .back-link:hover { color: var(--ts); }

        .divider {
            border: none;
            border-top: 1px solid var(--border);
            margin: 20px 0;
        }
    </style>
</head>
<body>

<div class="login-wrap">
    <div class="login-brand">
        <div class="login-icon"><i class="bi bi-fire"></i></div>
        <div class="login-brand-name">ZOVIO</div>
        <div class="login-brand-sub">Management Suite</div>
    </div>

    <div class="login-card">
        <div class="login-card-header">
            <div class="admin-access-pill"><i class="bi bi-shield-lock-fill"></i> Admin Access Only</div>
            <h2 class="login-heading">Sign in</h2>
            <p class="login-subtext mb-0">Restricted area. Authorized personnel only.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert-danger d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-exclamation-circle-fill flex-shrink-0"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form action="login.php" method="POST" id="adminLoginForm" novalidate>
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label">Email or Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                    <input type="text" name="identifier" id="admin_identifier"
                           class="form-control" placeholder="admin@zovio.com or ZovioAdmin"
                           value="<?= htmlspecialchars($_POST['identifier'] ?? '') ?>"
                           required autofocus autocomplete="username">
                </div>
                <div class="invalid-feedback" id="identifierErr"></div>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="admin_password"
                           class="form-control" placeholder="Admin password"
                           required autocomplete="current-password">
                    <button class="btn" type="button" id="togglePass" title="Show/Hide">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
                <div class="invalid-feedback" id="passwordErr"></div>
            </div>

            <button type="submit" name="admin_login" class="btn-login">
                <i class="bi bi-shield-check me-2"></i>Sign In to Admin Panel
            </button>
        </form>
    </div>

    <a href="../index.php" class="back-link">
        <i class="bi bi-arrow-left"></i> Back to Customer Website
    </a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('togglePass').addEventListener('click', function() {
    var f = document.getElementById('admin_password');
    var i = document.getElementById('eyeIcon');
    f.type = f.type === 'password' ? 'text' : 'password';
    i.className = f.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
});

document.getElementById('adminLoginForm').addEventListener('submit', function(e) {
    var ok = true;
    var id = document.getElementById('admin_identifier').value.trim();
    var pw = document.getElementById('admin_password').value;

    if (!id) {
        document.getElementById('admin_identifier').classList.add('is-invalid');
        document.getElementById('identifierErr').textContent = 'Please enter your email or username.';
        ok = false;
    } else { document.getElementById('admin_identifier').classList.remove('is-invalid'); }

    if (!pw) {
        document.getElementById('admin_password').classList.add('is-invalid');
        document.getElementById('passwordErr').textContent = 'Please enter your password.';
        ok = false;
    } else { document.getElementById('admin_password').classList.remove('is-invalid'); }

    if (!ok) e.preventDefault();
});
</script>
</body>
</html>
