<?php
// admin/ai-analytics.php - ZOVIO AI Recommendation Statistics & Menu Control
require_once __DIR__ . '/auth.php';
$page_title = "ZOVIO AI Recommendation Stats";
require_once '../config/db.php';
require_once '../includes/csrf.php';

// Quick availability toggle from AI Analytics (POST + CSRF only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_dish') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        header("Location: ai-analytics.php?msg=csrf_error");
        exit;
    }
    $d_id = (int)($_POST['id'] ?? 0);
    $pdo->prepare("UPDATE dishes SET is_available = IF(is_available = 1, 0, 1) WHERE id = ?")->execute([$d_id]);
    header("Location: ai-analytics.php?msg=toggled");
    exit;
}

// Fetch AI Analytics Stats
$total_ai_queries = (int)$pdo->query("SELECT COUNT(*) FROM ai_chat_logs")->fetchColumn();
$avg_budget = (float)$pdo->query("SELECT COALESCE(AVG(budget_max), 0) FROM ai_chat_logs WHERE budget_max > 0")->fetchColumn();
$combo_queries = (int)$pdo->query("SELECT COUNT(*) FROM ai_chat_logs WHERE user_message LIKE '%combo%' OR user_message LIKE '%complete%'")->fetchColumn();
$available_dishes_cnt = (int)$pdo->query("SELECT COUNT(*) FROM dishes WHERE is_available = 1")->fetchColumn();
$total_dishes_cnt = (int)$pdo->query("SELECT COUNT(*) FROM dishes")->fetchColumn();

// Top Moods
$top_moods = $pdo->query("
    SELECT detected_mood, COUNT(*) AS cnt 
    FROM ai_chat_logs 
    WHERE detected_mood IS NOT NULL AND detected_mood != '' 
    GROUP BY detected_mood 
    ORDER BY cnt DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Top Categories Requested
$top_cats = $pdo->query("
    SELECT preferred_category, COUNT(*) AS cnt 
    FROM ai_chat_logs 
    WHERE preferred_category IS NOT NULL AND preferred_category != '' 
    GROUP BY preferred_category 
    ORDER BY cnt DESC LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

// Recent AI Queries
$recent_logs = $pdo->query("
    SELECT * FROM ai_chat_logs 
    ORDER BY id DESC LIMIT 20
")->fetchAll(PDO::FETCH_ASSOC);

// Count dish recommendation frequency from logs + load all dishes for quick availability control
$all_dishes = $pdo->query("
    SELECT d.*, c.name AS category_name 
    FROM dishes d 
    JOIN categories c ON d.category_id = c.id 
    ORDER BY d.is_available DESC, d.is_popular DESC, d.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

$dish_rec_counts = [];
$all_rec_rows = $pdo->query("SELECT recommended_dish_ids FROM ai_chat_logs WHERE recommended_dish_ids IS NOT NULL AND recommended_dish_ids != ''")->fetchAll(PDO::FETCH_COLUMN);
foreach ($all_rec_rows as $id_str) {
    foreach (explode(',', $id_str) as $raw_id) {
        $raw_id = trim($raw_id);
        if (is_numeric($raw_id)) {
            $dish_rec_counts[(int)$raw_id] = ($dish_rec_counts[(int)$raw_id] ?? 0) + 1;
        }
    }
}

include 'header.php';
?>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'toggled'): ?>
  <div class="alert alert-success alert-dismissible fade show rounded-3 mb-4">
    <i class="bi bi-check-circle-fill me-2"></i>Dish availability for ZOVIO AI &amp; Menu updated!
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
<?php endif; ?>

<!-- Top KPI Cards -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="card card-custom p-3 border-start border-danger border-4 h-100">
      <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Total AI Recommendations</span>
      <h2 class="fw-bold text-dark mt-1 mb-0"><?= $total_ai_queries ?></h2>
      <small class="text-muted">Live chatbot interactions</small>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card card-custom p-3 border-start border-success border-4 h-100">
      <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Average Customer Budget</span>
      <h2 class="fw-bold text-success mt-1 mb-0">Rs. <?= number_format($avg_budget, 0) ?></h2>
      <small class="text-muted">Targeted meal spend</small>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card card-custom p-3 border-start border-warning border-4 h-100">
      <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">AI-Ready Dishes</span>
      <h2 class="fw-bold text-dark mt-1 mb-0"><?= $available_dishes_cnt ?> / <?= $total_dishes_cnt ?></h2>
      <small class="text-muted">Available for recommendations</small>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="card card-custom p-3 border-start border-primary border-4 h-100">
      <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">Combo Requests</span>
      <h2 class="fw-bold text-primary mt-1 mb-0"><?= $combo_queries ?></h2>
      <small class="text-muted">Budget optimizer combos</small>
    </div>
  </div>
</div>

<!-- Mood & Category Insights -->
<div class="row g-3 mb-4">
  <div class="col-md-6">
    <div class="card card-custom p-4 h-100">
      <h6 class="fw-bold text-dark mb-3"><i class="bi bi-emoji-smile text-danger me-2"></i>Top Customer Moods</h6>
      <?php if (empty($top_moods)): ?>
        <p class="text-muted small mb-0">No mood data logged yet. Customer mood selections will appear here.</p>
      <?php else: ?>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($top_moods as $tm): ?>
            <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-2 rounded-pill">
              <?= htmlspecialchars(ucwords($tm['detected_mood'])) ?> &bull; <strong><?= (int)$tm['cnt'] ?></strong>
            </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card card-custom p-4 h-100">
      <h6 class="fw-bold text-dark mb-3"><i class="bi bi-tags-fill text-warning me-2"></i>Most Requested Cravings</h6>
      <?php if (empty($top_cats)): ?>
        <p class="text-muted small mb-0">No craving category data logged yet.</p>
      <?php else: ?>
        <div class="d-flex flex-wrap gap-2">
          <?php foreach ($top_cats as $tc): ?>
            <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 px-3 py-2 rounded-pill">
              <?= htmlspecialchars($tc['preferred_category']) ?> &bull; <strong><?= (int)$tc['cnt'] ?></strong>
            </span>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- AI Menu Availability Control Table -->
<div class="card card-custom p-0 overflow-hidden mb-4">
  <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
    <div>
      <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-sliders text-danger me-2"></i>AI Menu Recommendations Control</h6>
      <small class="text-muted">Only "Available" dishes are ever recommended by ZOVIO AI. Toggle status or manage prices below.</small>
    </div>
    <a href="dishes.php" class="btn btn-sm btn-brand rounded-pill px-3">Edit Prices &amp; Dishes</a>
  </div>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="ps-4">Dish</th>
          <th>Category</th>
          <th>Current Price</th>
          <th>AI Recommended Count</th>
          <th class="text-end pe-4">AI Eligibility Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($all_dishes as $dish): 
          $rec_cnt = $dish_rec_counts[(int)$dish['id']] ?? 0;
        ?>
          <tr>
            <td class="ps-4 fw-bold text-dark"><?= htmlspecialchars($dish['name']) ?></td>
            <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($dish['category_name']) ?></span></td>
            <td class="fw-bold text-danger">Rs. <?= number_format($dish['price'], 0) ?></td>
            <td>
              <span class="badge bg-primary bg-opacity-10 text-primary rounded-pill px-2">
                <?= $rec_cnt ?> times
              </span>
            </td>
            <td class="text-end pe-4">
              <form action="ai-analytics.php" method="POST" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle_dish">
                <input type="hidden" name="id" value="<?= $dish['id'] ?>">
                <button type="submit" class="btn btn-sm rounded-pill px-3 <?= $dish['is_available'] ? 'btn-success' : 'btn-secondary' ?>">
                  <?= $dish['is_available'] ? '<i class="bi bi-check-circle me-1"></i>Available for AI' : '<i class="bi bi-slash-circle me-1"></i>Hidden from AI' ?>
                </button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Recent AI Chat Queries -->
<div class="card card-custom p-0 overflow-hidden">
  <div class="p-3 border-bottom bg-light">
    <h6 class="fw-bold mb-0 text-dark"><i class="bi bi-chat-dots-fill text-danger me-2"></i>Recent AI Customer Queries</h6>
  </div>
  <div class="table-responsive">
    <table class="table align-middle mb-0">
      <thead class="table-light">
        <tr>
          <th class="ps-4">Type</th>
          <th>Query / Prompt</th>
          <th>Mood</th>
          <th>Budget</th>
          <th>Timing</th>
          <th>Category</th>
          <th>Time</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($recent_logs)): ?>
          <tr>
            <td colspan="7" class="text-center py-4 text-muted">No AI chat logs recorded yet.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($recent_logs as $log): ?>
            <tr>
              <td class="ps-4"><span class="badge bg-danger bg-opacity-10 text-danger text-uppercase" style="font-size:0.68rem;"><?= htmlspecialchars($log['query_type']) ?></span></td>
              <td class="small text-dark" style="max-width: 260px;"><?= htmlspecialchars($log['user_message'] ?? '') ?></td>
              <td class="small"><?= htmlspecialchars($log['detected_mood'] ?: '—') ?></td>
              <td class="small fw-bold text-danger"><?= $log['budget_max'] ? 'Rs. ' . number_format($log['budget_max'], 0) : '—' ?></td>
              <td class="small"><?= htmlspecialchars($log['meal_timing'] ?: '—') ?></td>
              <td class="small"><?= htmlspecialchars($log['preferred_category'] ?: '—') ?></td>
              <td class="small text-muted"><?= date('d M, h:i A', strtotime($log['created_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include 'footer.php'; ?>
