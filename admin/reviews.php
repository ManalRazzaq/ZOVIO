<?php
// admin/reviews.php - Customer Reviews & Rating Management
require_once __DIR__ . '/auth.php';
$page_title = "Customer Reviews & Feedback";
require_once '../config/db.php';
require_once '../includes/csrf.php';

$message = '';
$message_type = 'success';

// Delete Review (POST + CSRF only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $message = "Invalid or expired security token. Please refresh and try again.";
        $message_type = "danger";
    } else {
        $delete_id = (int)($_POST['id'] ?? 0);
        try {
            $stmt = $pdo->prepare("DELETE FROM order_reviews WHERE id = ?");
            $stmt->execute([$delete_id]);
            header("Location: reviews.php?msg=deleted");
            exit;
        } catch (PDOException $e) {
            $message = "Error deleting review: " . $e->getMessage();
            $message_type = "danger";
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'deleted') {
    $message = "Customer review deleted successfully.";
    $message_type = "success";
}

// Fetch Review Stats
$total_reviews = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews")->fetchColumn();
$avg_rating = (float)$pdo->query("SELECT COALESCE(AVG(rating), 5.0) FROM order_reviews")->fetchColumn();
$avg_food = (float)$pdo->query("SELECT COALESCE(AVG(food_rating), 5.0) FROM order_reviews")->fetchColumn();
$avg_delivery = (float)$pdo->query("SELECT COALESCE(AVG(delivery_rating), 5.0) FROM order_reviews")->fetchColumn();

// Star Breakdown
$star_5 = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews WHERE rating = 5")->fetchColumn();
$star_4 = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews WHERE rating = 4")->fetchColumn();
$star_3 = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews WHERE rating = 3")->fetchColumn();
$star_2 = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews WHERE rating = 2")->fetchColumn();
$star_1 = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews WHERE rating = 1")->fetchColumn();

// Fetch All Reviews with Order Number
$stmt = $pdo->query("
    SELECT r.*, o.order_number, o.total_amount, o.delivery_area 
    FROM order_reviews r 
    LEFT JOIN orders o ON r.order_id = o.id 
    ORDER BY r.created_at DESC
");
$reviews = $stmt->fetchAll();

include 'header.php';
?>

<?php if (!empty($message)): ?>
    <div class="alert alert-<?= $message_type ?> alert-dismissible fade show rounded-3 mb-4 shadow-sm" role="alert">
        <i class="bi bi-<?= $message_type === 'success' ? 'check-circle-fill' : 'exclamation-circle-fill' ?> me-2"></i>
        <?= $message ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<!-- Overall Rating Stats Card -->
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card card-custom p-4 text-center h-100 d-flex flex-column justify-content-center">
            <span class="text-muted small text-uppercase fw-bold" style="letter-spacing: 1px;">Overall Customer Satisfaction</span>
            <div class="display-3 fw-bold text-dark my-2"><?= number_format($avg_rating, 1) ?></div>
            <div class="text-warning fs-5 mb-2">
                <?php 
                $full_stars = floor($avg_rating);
                for ($i = 0; $i < 5; $i++): ?>
                    <i class="bi bi-star<?= $i < $full_stars ? '-fill' : '' ?>"></i>
                <?php endfor; ?>
            </div>
            <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1 rounded-pill mx-auto fw-semibold">
                Based on <?= $total_reviews ?> Verified Orders
            </span>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-custom p-4 h-100">
            <h6 class="fw-bold mb-3 text-dark">Star Ratings Breakdown</h6>
            <div class="d-flex flex-column gap-2">
                <?php 
                $stars_data = [5 => $star_5, 4 => $star_4, 3 => $star_3, 2 => $star_2, 1 => $star_1];
                foreach ($stars_data as $s => $count): 
                    $pct = ($total_reviews > 0) ? round(($count / $total_reviews) * 100) : 0;
                ?>
                    <div class="d-flex align-items-center gap-2 small">
                        <span class="fw-semibold text-muted" style="width: 48px;"><?= $s ?> <i class="bi bi-star-fill text-warning"></i></span>
                        <div class="progress flex-grow-1" style="height: 8px;">
                            <div class="progress-bar bg-warning" role="progressbar" style="width: <?= $pct ?>%;"></div>
                        </div>
                        <span class="text-muted small text-end" style="width: 40px;"><?= $count ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-custom p-4 h-100 d-flex flex-column justify-content-between">
            <h6 class="fw-bold mb-3 text-dark">Service Quality Metrics</h6>
            
            <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light mb-2">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-egg-fried fs-4 text-danger"></i>
                    <div>
                        <strong class="d-block small text-dark">Food Taste &amp; Freshness</strong>
                        <span class="text-muted" style="font-size: 0.72rem;">Customer culinary rating</span>
                    </div>
                </div>
                <h5 class="fw-bold mb-0 text-dark"><?= number_format($avg_food, 1) ?> <span class="text-warning small fs-6">★</span></h5>
            </div>

            <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-bicycle fs-4 text-success"></i>
                    <div>
                        <strong class="d-block small text-dark">Delivery &amp; Packaging</strong>
                        <span class="text-muted" style="font-size: 0.72rem;">Rider speed &amp; packaging</span>
                    </div>
                </div>
                <h5 class="fw-bold mb-0 text-dark"><?= number_format($avg_delivery, 1) ?> <span class="text-warning small fs-6">★</span></h5>
            </div>
        </div>
    </div>
</div>

<!-- Reviews Table -->
<div class="card card-custom p-0 overflow-hidden">
    <div class="p-3 border-bottom d-flex align-items-center justify-content-between bg-light">
        <h6 class="fw-bold mb-0 text-dark">
            <i class="bi bi-chat-heart text-danger me-2"></i>All Customer Feedbacks (<?= count($reviews) ?>)
        </h6>
        <span class="badge bg-white text-muted border small">Live Synchronized</span>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">Customer</th>
                    <th>Order #</th>
                    <th>Rating</th>
                    <th>Compliments &amp; Tags</th>
                    <th>Customer Comment</th>
                    <th>Date &amp; Time</th>
                    <th class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($reviews)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-star fs-1 d-block mb-2 text-muted"></i>
                            No customer feedback submitted yet. Reviews will automatically appear here once customers rate their orders.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-2" style="width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                        <?= strtoupper(substr($rev['customer_name'], 0, 1)) ?>
                                    </div>
                                    <div>
                                        <strong class="d-block text-dark"><?= htmlspecialchars($rev['customer_name']) ?></strong>
                                        <?php if (!empty($rev['delivery_area'])): ?>
                                            <small class="text-muted" style="font-size: 0.72rem;"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($rev['delivery_area']) ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($rev['order_number'])): ?>
                                    <span class="badge bg-light text-dark border font-monospace">#<?= htmlspecialchars($rev['order_number']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted small">Order #<?= (int)$rev['order_id'] ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="text-warning small">
                                    <?php for ($i = 0; $i < (int)$rev['rating']; $i++): ?>
                                        <i class="bi bi-star-fill"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="badge bg-success bg-opacity-10 text-success small" style="font-size: 0.7rem;">
                                    <?= (int)$rev['rating'] ?>.0 / 5.0
                                </span>
                            </td>
                            <td>
                                <?php if (!empty($rev['feedback_tags'])): 
                                    $tags = explode(',', $rev['feedback_tags']);
                                    foreach ($tags as $t):
                                        $t = trim($t);
                                        if (empty($t)) continue;
                                ?>
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill small me-1 mb-1">
                                        <?= htmlspecialchars($t) ?>
                                    </span>
                                <?php endforeach; else: ?>
                                    <span class="text-muted small fst-italic">None</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($rev['comment'])): ?>
                                    <span class="small text-dark fst-italic">"<?= htmlspecialchars($rev['comment']) ?>"</span>
                                <?php else: ?>
                                    <span class="text-muted small fst-italic">No comment left</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <small class="text-muted"><?= date('d M Y, h:i A', strtotime($rev['created_at'])) ?></small>
                            </td>
                            <td class="text-end pe-4">
                                <form action="reviews.php" method="POST" class="d-inline" onsubmit="return confirm('Delete this customer feedback?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= $rev['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-light border rounded-pill px-2 py-1 text-danger" title="Delete Review">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>
