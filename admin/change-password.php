<?php
// admin/change-password.php - Authenticated Admin Password Change UI
require_once __DIR__ . '/auth.php';
$page_title = "Change Admin Password";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_admin_password'])) {
    $current_pass = $_POST['current_password'] ?? '';
    $new_pass     = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $message = "Invalid or expired security token. Please refresh and try again.";
        $message_type = "danger";
    } elseif ($current_pass === '' || $new_pass === '' || $confirm_pass === '') {
        $message = "All password fields are required.";
        $message_type = "danger";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/', $new_pass)) {
        $message = "New password must be at least 8 characters with uppercase, lowercase, number, and special character (@$!%*?&).";
        $message_type = "danger";
    } elseif ($new_pass !== $confirm_pass) {
        $message = "New passwords do not match.";
        $message_type = "danger";
    } else {
        $admin_id = (int)($_SESSION['admin_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT password FROM admins WHERE id = ? LIMIT 1");
        $stmt->execute([$admin_id]);
        $curr_hash = $stmt->fetchColumn();

        if (!$curr_hash || !password_verify($current_pass, $curr_hash)) {
            $message = "Current password is incorrect.";
            $message_type = "danger";
        } else {
            $new_hash = password_hash($new_pass, PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE admins SET password = ? WHERE id = ?")->execute([$new_hash, $admin_id]);
            $message = "Admin password updated successfully!";
            $message_type = "success";
        }
    }
}

require_once 'header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0 text-dark">Account Security &amp; Password</h4>
    <a href="index.php" class="btn btn-sm btn-outline-secondary rounded-pill px-3">&larr; Back to Dashboard</a>
</div>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3" role="alert">
        <?= htmlspecialchars($message) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom p-4" style="max-width: 520px;">
    <h6 class="fw-bold mb-3 text-dark"><i class="bi bi-shield-lock-fill text-danger me-2"></i>Update Admin Password</h6>
    <form action="change-password.php" method="POST">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label small fw-semibold">Current Password</label>
            <input type="password" name="current_password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label small fw-semibold">New Password</label>
            <input type="password" name="new_password" class="form-control" placeholder="8+ chars, upper, lower, number, @$!%*?&" required>
        </div>
        <div class="mb-4">
            <label class="form-label small fw-semibold">Confirm New Password</label>
            <input type="password" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" name="change_admin_password" class="btn btn-brand rounded-pill px-4">
            <i class="bi bi-check2-circle me-1"></i> Save New Password
        </button>
    </form>
</div>

<?php include 'footer.php'; ?>
