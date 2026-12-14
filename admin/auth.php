<?php
// admin/auth.php - Centralized Admin Session Authentication Guard
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$current_page = basename($_SERVER['PHP_SELF'] ?? '');
if (empty($_SESSION['admin_logged_in']) && !in_array($current_page, ['login.php', 'logout.php'], true)) {
    header('Location: login.php');
    exit;
}
