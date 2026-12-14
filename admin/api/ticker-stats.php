<?php
// admin/api/ticker-stats.php - Live sidebar ticker stats
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

// Admin only
if (empty($_SESSION['admin_logged_in'])) {
    http_response_code(401);
    echo json_encode(['success' => false]);
    exit;
}

require_once __DIR__ . '/../../config/db.php';

$total_orders       = (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders     = (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$total_revenue      = (float)$pdo->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE status != 'cancelled'")->fetchColumn();
$total_reservations = (int)$pdo->query("SELECT COUNT(*) FROM reservations")->fetchColumn();
$avg_rating         = (float)$pdo->query("SELECT COALESCE(AVG(rating),5.0) FROM order_reviews")->fetchColumn();
$total_ai_chats     = (int)$pdo->query("SELECT COUNT(*) FROM ai_chat_logs")->fetchColumn();

// Format revenue: 1200000 → 1.2M, 45000 → 45K
function fmtRevenue($n) {
    if ($n >= 1000000) return number_format($n / 1000000, 1) . 'M';
    if ($n >= 1000)    return number_format($n / 1000, 1) . 'K';
    return number_format($n, 0);
}

echo json_encode([
    'success'            => true,
    'total_orders'       => $total_orders,
    'pending_orders'     => $pending_orders,
    'revenue_formatted'  => fmtRevenue($total_revenue),
    'total_reservations' => $total_reservations,
    'avg_rating'         => number_format($avg_rating, 1),
    'total_ai_chats'     => $total_ai_chats,
]);
