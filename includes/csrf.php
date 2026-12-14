<?php
// includes/csrf.php - Session-based CSRF Protection & Safe Local Redirect Helper

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }
}

if (!function_exists('verify_csrf_token')) {
    function verify_csrf_token(?string $token): bool {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('safe_redirect_target')) {
    function safe_redirect_target(?string $target, string $default = 'customer-dashboard.php'): string {
        $target = trim((string)$target);
        if ($target === '') {
            return $default;
        }
        // Reject control chars, backslashes, protocol-relative URLs, or any URI scheme
        if (preg_match('/[\r\n\\\\]/', $target) || strpos($target, '//') === 0 || preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $target)) {
            return $default;
        }
        // Allow only relative local PHP paths (optionally with query string)
        if (!preg_match('/^[a-zA-Z0-9_\/-]+\.php(\?[a-zA-Z0-9_=&%+-]*)?$/', $target)) {
            return $default;
        }
        return $target;
    }
}
