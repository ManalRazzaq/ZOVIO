<?php
// api/order-status.php - Live order status polling endpoint
if (session_status() === PHP_SESSION_NONE) session_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';

$order_id      = (int)($_GET['id'] ?? 0);
$session_uid   = (int)($_SESSION['user_id'] ?? 0);
$is_admin      = !empty($_SESSION['admin_logged_in']);

if ($order_id <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid order ID.']);
    exit;
}

if ($session_uid <= 0 && !$is_admin) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Not authenticated.']);
    exit;
}

$stmt = $pdo->prepare("SELECT id, status, payment_status FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch();

if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit;
}

// Ownership check — admin can see all
if (!$is_admin && (int)$order['id'] !== $order_id) {
    // extra check: verify user owns it
    $own = $pdo->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
    $own->execute([$order_id, $session_uid]);
    if (!$own->fetch()) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied.']);
        exit;
    }
}

echo json_encode([
    'success'        => true,
    'status'         => $order['status'],
    'payment_status' => $order['payment_status'] ?? 'unpaid',
]);
