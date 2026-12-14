<?php
// admin/logout.php - Admin Session Destroyer
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Clear only admin session keys (keep user session intact if any)
unset($_SESSION['admin_logged_in']);
unset($_SESSION['admin_id']);
unset($_SESSION['admin_username']);
unset($_SESSION['admin_email']);

// Destroy entire session
session_destroy();

header("Location: login.php?logged_out=1");
exit;
