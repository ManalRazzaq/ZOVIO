<?php
// submit-review.php - Handle Customer Order Feedback & Rating
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
require_once 'config/db.php';
require_once 'includes/csrf.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Authentication required to submit a review.']);
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh and try again.']);
    exit;
}

$session_user_id = (int)$_SESSION['user_id'];
$order_id = (int)($_POST['order_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 5);
if ($rating < 1) $rating = 1;
if ($rating > 5) $rating = 5;

$food_rating = (int)($_POST['food_rating'] ?? $rating);
$delivery_rating = (int)($_POST['delivery_rating'] ?? $rating);
$comment = trim($_POST['comment'] ?? '');
$raw_tags = $_POST['tags'] ?? [];
$feedback_tags = is_array($raw_tags) ? implode(', ', array_map('trim', $raw_tags)) : trim($raw_tags);

if ($order_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Order ID is required.']);
    exit;
}

try {
    // Verify Order & Ownership
    $stmt = $pdo->prepare("SELECT id, user_id, customer_name FROM orders WHERE id = ?");
    $stmt->execute([$order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Order not found.']);
        exit;
    }

    if ((int)$order['user_id'] !== $session_user_id) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'You are not authorized to review this order.']);
        exit;
    }

    $user_id = $session_user_id;
    $customer_name = $_SESSION['user_name'] ?? $order['customer_name'];

    // Check if review already exists for this order
    $check_stmt = $pdo->prepare("SELECT id FROM order_reviews WHERE order_id = ?");
    $check_stmt->execute([$order_id]);
    $existing = $check_stmt->fetch();

    if ($existing) {
        // Update review
        $update_stmt = $pdo->prepare("
            UPDATE order_reviews 
            SET rating = ?, food_rating = ?, delivery_rating = ?, feedback_tags = ?, comment = ? 
            WHERE id = ?
        ");
        $update_stmt->execute([$rating, $food_rating, $delivery_rating, $feedback_tags, $comment, $existing['id']]);
    } else {
        // Insert new review
        $insert_stmt = $pdo->prepare("
            INSERT INTO order_reviews 
            (order_id, user_id, customer_name, rating, food_rating, delivery_rating, feedback_tags, comment) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $insert_stmt->execute([$order_id, $user_id, $customer_name, $rating, $food_rating, $delivery_rating, $feedback_tags, $comment]);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Thank you for your valuable feedback! Your rating helps us serve you better.',
        'rating' => $rating
    ]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error saving feedback: ' . $e->getMessage()]);
}
