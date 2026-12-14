<?php
// popular-dishes.php - Dedicated Page Displaying All Popular Dishes
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// Fetch all active categories for top strip
$all_cats_stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
$all_categories = $all_cats_stmt->fetchAll();

// Fetch ALL available popular dishes (no limit)
$pop_stmt = $pdo->query("
    SELECT d.*, c.name AS category_name, c.slug AS category_slug 
    FROM dishes d 
    JOIN categories c ON d.category_id = c.id 
    WHERE d.is_available = 1 AND c.is_active = 1 AND d.is_popular = 1 
    ORDER BY d.id DESC
");
$popular_dishes = $pop_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
   <title>ZOVIO</title>
  <link rel="icon" type="image/png" href="uploads/dishes/LOGO.png">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />

  <!-- Dark Mode & Animated Drawer/Cart -->
  <link rel="stylesheet" href="assets/css/dark-mode.css">
  <link rel="stylesheet" href="assets/css/zovio-enhanced.css">
  <script src="assets/js/theme-toggle.js"></script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&display=swap" rel="stylesheet">

  <style>
    :root {
      --fi-red: #941a1a;
      --fi-red-dark: #731313;
      --fi-red-light: #fceeee;
      --fi-gold: #e5a93b;
      --fi-cream: #faf9f6;
      --fi-ink: #1a1e21;
      --fi-card-border: #ede8e3;
    }

    body {
      font-family: "Bricolage Grotesque", sans-serif;
      background-color: var(--fi-cream);
      color: var(--fi-ink);
      scroll-behavior: smooth;
    }

    h1, h2, h3, h4, h5, h6, .brand-font {
      font-family: 'Outfit', sans-serif;
    }

    .top-announcement {
      background-color: var(--fi-red);
      color: #fff;
      font-size: 0.8rem;
      padding: 7px 0;
      font-weight: 500;
    }

    .main-navbar {
      background: #ffffff;
      border-bottom: 1px solid var(--fi-card-border);
      padding: 12px 0;
      position: sticky;
      top: 0;
      z-index: 1030;
      box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
    }


    .btn-red {
      background-color: var(--fi-red);
      color: #fff;
      border: none;
      font-weight: 600;
      transition: all 0.2s ease;
    }
      .brand-logo-center {
      text-decoration: none;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      line-height: 1;
    }

    .brand-logo-center strong {
      font-family: 'Outfit', sans-serif;
      font-size: 1.85rem;
      font-weight: 800;
      letter-spacing: 2.5px;
      color: var(--fi-red);
    }

    .brand-logo-center small {
      font-size: 0.62rem;
      letter-spacing: 2px;
      font-weight: 700;
      text-transform: uppercase;
      color: #6c757d;
      margin-top: 1px;
    }

    .btn-red:hover {
      background-color: var(--fi-red-dark);
      color: #fff;
    }

    .category-strip {
      background-color: var(--fi-red);
      position: sticky;
      top: 66px;
      z-index: 1020;
      padding: 10px 0;
      box-shadow: 0 4px 16px rgba(148, 26, 26, 0.2);
      overflow: hidden;
    }

    .cat-nav-wrap {
      position: relative;
      display: flex;
      align-items: center;
      overflow: hidden;
    }

    .cat-nav-wrap::before,
    .cat-nav-wrap::after {
      content: '';
      position: absolute;
      top: 0; bottom: 0;
      width: 60px;
      z-index: 2;
      pointer-events: none;
    }
    .cat-nav-wrap::before {
      left: 0;
      background: linear-gradient(to right, var(--fi-red) 0%, transparent 100%);
    }
    .cat-nav-wrap::after {
      right: 0;
      background: linear-gradient(to left, var(--fi-red) 0%, transparent 100%);
    }

    .category-scroll {
      display: flex;
      gap: 12px;
      overflow: hidden;
      padding: 4px 8px;
      cursor: grab;
      user-select: none;
      -webkit-user-select: none;
    }

    .category-scroll:active { cursor: grabbing; }

    .cat-track {
      display: flex;
      gap: 12px;
      animation: catInfiniteScroll 28s linear infinite;
      will-change: transform;
      flex-shrink: 0;
    }

    .category-scroll:hover .cat-track { animation-play-state: paused; }

    @keyframes catInfiniteScroll {
      0%   { transform: translateX(0); }
      100% { transform: translateX(-50%); }
    }

    .category-scroll::-webkit-scrollbar { display: none; }

    .cat-pill {
      flex: 0 0 auto;
      min-width: 106px;
      height: 70px;
      background-color: rgba(255, 255, 255, 0.1);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 16px;
      padding: 6px 10px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 5px;
      text-decoration: none;
      transition: all 0.22s ease;
    }

    .cat-pill .cat-img-thumb {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid rgba(255, 255, 255, 0.6);
    }

    .cat-pill .cat-text {
      font-size: 0.7rem;
      font-weight: 600;
      text-transform: uppercase;
      white-space: nowrap;
      line-height: 1;
    }

    .cat-pill:hover, .cat-pill.active {
      background-color: #ffffff;
      color: var(--fi-red);
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(0,0,0,0.18);
    }

    .popular-hero-banner {
      position: relative;
      background: linear-gradient(135deg, #941a1a 0%, #6d1010 50%, #2a0a0a 100%);
      border-radius: 24px;
      padding: 40px 28px;
      margin: 24px 0 28px;
      text-align: center;
      overflow: hidden;
      box-shadow: 0 12px 30px rgba(148, 26, 26, 0.24);
    }

    .popular-hero-banner::after {
      content: "";
      position: absolute;
      inset: 0;
      background-image: radial-gradient(rgba(255, 255, 255, 0.14) 1px, transparent 1px);
      background-size: 16px 16px;
      pointer-events: none;
    }

    .popular-hero-banner h1 {
      position: relative;
      z-index: 2;
      font-family: 'Bebas Neue', sans-serif;
      color: #ffffff;
      letter-spacing: 2.5px;
      font-size: 3.6rem;
      margin: 0;
    }

    .menu-item-card {
      background: #ffffff;
      border: 1px solid var(--fi-card-border);
      border-radius: 16px;
      padding: 16px;
      display: flex;
      justify-content: space-between;
      gap: 14px;
      height: 100%;
      box-shadow: 0 2px 8px rgba(0,0,0,0.02);
      transition: all 0.22s ease;
    }

    .menu-item-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 22px rgba(0,0,0,0.07);
      border-color: rgba(148, 26, 26, 0.25);
    }

    .menu-thumb-box {
      width: 118px;
      height: 118px;
      border-radius: 14px;
      overflow: hidden;
      flex-shrink: 0;
      position: relative;
      background-color: #f5f5f5;
    }

    .menu-thumb-box img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      transition: transform 0.3s ease;
    }

    .menu-item-card:hover .menu-thumb-box img {
      transform: scale(1.06);
    }

    .add-plus-btn {
      position: absolute;
      bottom: 6px;
      right: 6px;
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background-color: var(--fi-red);
      color: #fff;
      border: 2px solid #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.2rem;
      font-weight: 700;
      box-shadow: 0 2px 8px rgba(148, 26, 26, 0.4);
      transition: all 0.2s ease;
    }

    .add-plus-btn:hover {
      background-color: var(--fi-red-dark);
      transform: scale(1.1);
    }

    .fi-search-box {
      display: flex;
      align-items: center;
      background: #ffffff;
      border: 1.5px solid var(--fi-card-border);
      border-radius: 50rem;
      padding: 8px 16px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    }

    .fi-search-box input {
      border: none;
      outline: none;
      background: transparent;
      width: 100%;
      font-size: 0.92rem;
    }

    .whatsapp-float {
      position: fixed;
      bottom: 20px;
      right: 20px;
      width: 52px;
      height: 52px;
      border-radius: 50%;
      background-color: #25d366;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.65rem;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22);
      z-index: 1040;
      text-decoration: none;
      transition: transform 0.2s;
    }

    .whatsapp-float:hover {
      transform: scale(1.08);
      color: #fff;
    }
  </style>
</head>
<body>

  <!-- Top Announcement -->
  <div class="top-announcement text-center">
    <div class="container d-flex justify-content-between align-items-center">
      <span class="d-none d-md-inline"><i class="bi bi-clock me-1"></i> Opening Hours: 12:00 PM – 01:00 AM</span>
      <span class="mx-auto">Free Delivery on Orders Over Rs. 1,500 &bull; 100% Freshly Cooked</span>
      <span class="text-white small d-none d-md-inline"><i class="bi bi-telephone-fill me-1"></i> (021) 38899998</span>
    </div>
  </div>

  <!-- Navbar -->
  <nav class="navbar main-navbar">
    <div class="container position-relative d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3 d-inline-flex align-items-center gap-1">
          <i class="bi bi-arrow-left"></i> <span class="d-none d-sm-inline">Full Menu</span>
        </a>
        <button class="btn btn-sm btn-light border rounded-pill px-3 d-none d-md-inline-flex align-items-center" data-bs-toggle="modal" data-bs-target="#orderTypeModal">
          <i class="bi bi-geo-alt-fill text-danger me-1"></i>
          <span id="currentOrderLabel" class="small fw-semibold">Select Location</span>
        </button>
      </div>

     <a href="index.php" class="brand-logo-center position-absolute start-50 translate-middle-x">
        <strong>ZOVIO</strong>
        <small>Dine &amp; Delivery</small>
      </a>

      <div class="d-flex align-items-center gap-2">
        <button class="theme-toggle-btn" id="themeToggleBtn" title="Toggle Dark/Light Mode" aria-label="Toggle Theme">
          <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
        </button>

        <button class="btn btn-sm btn-light border position-relative rounded-circle p-2" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-label="Cart">
          <i class="bi bi-cart3 fs-6"></i>
          <span id="cartCountBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background-color: var(--fi-red);">0</span>
        </button>

        <button class="btn btn-sm btn-red rounded-3 px-2 py-1" data-bs-toggle="offcanvas" data-bs-target="#menuDrawer" aria-label="Menu">
          <i class="bi bi-list fs-4"></i>
        </button>
      </div>
    </div>
  </nav>

  <!-- Category Strip — Infinite Scroll Carousel -->
  <?php
    ob_start();
    // Popular pill first
    echo '<a href="popular-dishes.php" class="cat-pill active"><i class="bi bi-fire fs-4 text-warning"></i><span class="cat-text">Popular</span></a>';
    foreach ($all_categories as $c):
      echo '<a href="category.php?id=' . $c['id'] . '" class="cat-pill"><img src="' . htmlspecialchars($c['image_url']) . '" alt="' . htmlspecialchars($c['name']) . '" class="cat-img-thumb" onerror="this.src=\'https://via.placeholder.com/40?text=Food\'"><span class="cat-text">' . htmlspecialchars($c['name']) . '</span></a>';
    endforeach;
    $pop_items_html = ob_get_clean();
  ?>
  <div class="category-strip">
    <div class="container-fluid px-0">
      <div class="cat-nav-wrap">
        <div class="category-scroll" id="categoryScroll">
          <div class="cat-track"><?= $pop_items_html ?></div>
          <div class="cat-track" aria-hidden="true"><?= $pop_items_html ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <main class="container pb-5">
    <nav class="pt-3 pb-1" aria-label="breadcrumb">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-muted">Home</a></li>
        <li class="breadcrumb-item active text-danger fw-semibold" aria-current="page">Popular Dishes</li>
      </ol>
    </nav>

    <div class="popular-hero-banner">
      <div class="position-relative z-2">
       
        <h1>All Popular Dishes</h1>
        <span class="badge bg-white text-danger px-3 py-1 rounded-pill fw-semibold shadow-sm">
          <?= count($popular_dishes) ?> Popular Dishes Available Now
        </span>
      </div>
    </div>

    <!-- Search & Quick Filter -->
    <div class="row justify-content-between align-items-center mb-4 g-3">
      <div class="col-md-6">
        <div class="fi-search-box">
          <i class="bi bi-search text-muted me-2"></i>
          <input type="text" id="popSearchInput" placeholder="Search popular dishes (e.g. Burger, Deal, Chicken, Nachos)..." />
        </div>
      </div>
      <div class="col-md-6 text-md-end d-flex justify-content-md-end gap-2">
        <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold" onclick="window.openZovioAI && window.openZovioAI()">
          <i class="bi bi-stars me-1"></i> Ask ZOVIO AI
        </button>
        <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3">
          <i class="bi bi-grid me-1"></i> Browse All Categories
        </a>
      </div>
    </div>

    <!-- Dishes Grid -->
    <?php if (empty($popular_dishes)): ?>
      <div class="text-center py-5 bg-white rounded-4 border p-4 shadow-sm my-4">
        <i class="bi bi-fire fs-1 d-block mb-3 text-muted"></i>
        <h5 class="fw-bold">No popular dishes highlighted right now</h5>
        <p class="text-muted small mb-3">Explore our full menu to discover freshly cooked dishes.</p>
        <a href="index.php" class="btn btn-red rounded-pill px-4">Explore Full Menu</a>
      </div>
    <?php else: ?>
      <div class="row g-3" id="popularDishesGrid">
        <?php foreach ($popular_dishes as $item): 
          $item_img = $item['image_url'];
        ?>
          <div class="col-12 col-lg-6 dish-search-card" data-dish-name="<?= strtolower(htmlspecialchars($item['name'] . ' ' . ($item['description'] ?? '') . ' ' . $item['category_name'])) ?>">
            <div class="menu-item-card">
              <div class="d-flex flex-column justify-content-between flex-grow-1">
                <div>
                  <div class="d-flex flex-wrap align-items-center gap-1 mb-2">
                    <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill" style="font-size: 0.7rem;">
                      <i class="bi bi-fire me-1"></i>Popular
                    </span>
                    <span class="badge bg-light text-muted border rounded-pill" style="font-size: 0.7rem;">
                      <?= htmlspecialchars($item['category_name']) ?>
                    </span>
                    <?php if (!empty($item['tag'])): ?>
                      <span class="badge rounded-pill" style="background-color: #ffe082; color: #1e221b; font-size: 0.7rem;">
                        <?= htmlspecialchars($item['tag']) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                  <h5 class="fw-bold mb-1 text-dark text-uppercase"><?= htmlspecialchars($item['name']) ?></h5>
                  <p class="text-muted small mb-2" style="font-size: 0.82rem;"><?= htmlspecialchars($item['description'] ?? '') ?></p>
                </div>
                <div class="fw-bold small d-flex align-items-center justify-content-between mt-2">
                  <div>
                    <?php if ($item['old_price'] && $item['old_price'] > $item['price']): ?>
                      <span class="text-decoration-line-through text-muted me-2">Rs. <?= number_format($item['old_price'], 0) ?></span>
                    <?php endif; ?>
                    <span class="fs-6" style="color: var(--fi-red); font-weight: 700;">Rs. <?= number_format($item['price'], 0) ?></span>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 fw-semibold" style="font-size: 0.72rem;" onclick='openCustomizerModal(<?= json_encode(["id" => $item["id"], "name" => $item["name"], "price" => (float)$item["price"], "img" => $item_img, "desc" => $item["description"] ?? '']) ?>)'>
                    <i class="bi bi-eye"></i> See
                  </button>
                </div>
              </div>
              <div class="menu-thumb-box">
                <img src="<?= htmlspecialchars($item_img) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy" onerror="this.src='https://via.placeholder.com/200?text=Food'">
                <button type="button" class="add-plus-btn" title="Add to Cart" onclick='addToCart(<?= json_encode(["id" => $item["id"], "name" => $item["name"], "price" => (float)$item["price"], "img" => $item_img]) ?>)'>+</button>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>

  <!-- Dish Customizer Modal -->
  <div class="modal fade" id="dishCustomizerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0 shadow-lg">
        <div class="modal-header border-0 pb-0 position-relative">
          <button type="button" class="btn-close position-absolute top-0 end-0 m-3 z-3" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body pt-0">
          <div class="text-center mb-3">
            <img id="custDishImg" src="" alt="Dish Preview" class="rounded-4 mb-2 shadow-sm border" style="width: 100%; height: 180px; object-fit: cover;">
            <h5 class="fw-bold mb-1 text-dark" id="custDishName">Dish Name</h5>
            <p class="text-muted small mb-0" id="custDishDesc">Description</p>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold text-dark d-flex justify-content-between">
              <span>Choose Size / Portion:</span>
              <span class="badge bg-danger bg-opacity-10 text-danger">Required</span>
            </label>
            <div class="d-flex flex-column gap-2">
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer bg-light">
                <div class="d-flex align-items-center gap-2">
                  <input type="radio" name="cust_size" value="Regular" data-price="0" class="form-check-input mt-0" checked>
                  <strong class="small text-dark">Regular / Single</strong>
                </div>
                <span class="small text-muted">Standard</span>
              </label>
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer">
                <div class="d-flex align-items-center gap-2">
                  <input type="radio" name="cust_size" value="Large" data-price="350" class="form-check-input mt-0">
                  <strong class="small text-dark">Large / Double</strong>
                </div>
                <span class="small text-danger fw-bold">+Rs. 350</span>
              </label>
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer">
                <div class="d-flex align-items-center gap-2">
                  <input type="radio" name="cust_size" value="Family Feast" data-price="750" class="form-check-input mt-0">
                  <strong class="small text-dark">Family Feast / Jumbo</strong>
                </div>
                <span class="small text-danger fw-bold">+Rs. 750</span>
              </label>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-bold text-dark">Spice &amp; Crust Style:</label>
            <select id="custSpiceSelect" class="form-select form-select-sm">
              <option value="Chef Signature Spice">Chef's Signature Spice (Standard)</option>
              <option value="Mild & Subtle">Mild &amp; Non-Spicy</option>
              <option value="Extra Hot Peri-Peri">Extra Hot &amp; Fiery (+Rs. 0)</option>
              <option value="Cheese Stuffed Crust">Cheese Stuffed Edge (+Rs. 150)</option>
            </select>
          </div>
          <div class="mb-4">
            <label class="form-label small fw-bold text-dark mb-1">Add-ons &amp; Dips (Optional):</label>
            <div class="d-flex flex-column gap-2">
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer">
                <div class="d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input mt-0 cust-addon" data-name="Extra Melted Cheese" data-price="120">
                  <span class="small text-dark">Extra Melted Mozzarella Cheese</span>
                </div>
                <span class="small text-danger fw-semibold">+Rs. 120</span>
              </label>
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer">
                <div class="d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input mt-0 cust-addon" data-name="Garlic Mayo Dip" data-price="80">
                  <span class="small text-dark">Signature Garlic Mayo Dip</span>
                </div>
                <span class="small text-danger fw-semibold">+Rs. 80</span>
              </label>
            </div>
          </div>
          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
            <div>
              <span class="small text-muted d-block">Total Calculated:</span>
              <h4 class="fw-bold mb-0 text-danger" id="custModalFinalPrice">Rs. 0</h4>
            </div>
            <button type="button" id="confirmAddCustDishBtn" class="btn btn-red px-4 py-2 rounded-pill fw-bold">
              <i class="bi bi-cart-plus-fill me-1"></i> Add to Cart
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Slide-out Animated Navigation Drawer -->
  <div class="offcanvas offcanvas-end zovio-drawer" tabindex="-1" id="menuDrawer">
    <div class="zovio-drawer-header">
      <div class="d-flex justify-content-between align-items-center position-relative z-2">
        <div>
          <h4 class="fw-bold mb-0" style="font-family: 'Bebas Neue', sans-serif; letter-spacing: 2px; font-size: 1.8rem;">ZOVIO</h4>
          <small class="text-white-50" style="font-size: 0.72rem;">Your Mood. Your Budget. Your Meal.</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
      </div>
    </div>
    <div class="offcanvas-body p-0">
      <div class="zovio-drawer-tiles">
        <a href="make-beverage.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-cup-hot-fill"></i></div>
            <div>
              <strong class="d-block small text-dark">Make Your Coffee</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Live Barista &amp; Drink Studio</span>
            </div>
          </div>
          <span class="badge bg-success bg-opacity-10 text-success rounded-pill small"><span class="drawer-live-dot me-1"></span>LIVE</span>
        </a>

        <a href="popular-dishes.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-fire text-danger"></i></div>
            <div>
              <strong class="d-block small text-dark">Popular Dishes</strong>
              <span class="text-muted" style="font-size: 0.72rem;">All trending customer favorites</span>
            </div>
          </div>
          <span class="badge bg-danger rounded-pill"><?= count($popular_dishes) ?></span>
        </a>

        <button type="button" class="drawer-tile-item" onclick="bootstrap.Offcanvas.getInstance(document.getElementById('menuDrawer'))?.hide(); setTimeout(()=>window.openZovioAI && window.openZovioAI(), 220);">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon" style="background: linear-gradient(135deg, #941a1a, #e5a93b); color: #fff;"><i class="bi bi-stars"></i></div>
            <div>
              <strong class="d-block small text-dark">ZOVIO AI Assistant</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Mood &amp; budget food finder</span>
            </div>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </button>

        <a href="reservations.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-success bg-opacity-10 text-success"><i class="bi bi-calendar2-check"></i></div>
            <div>
              <strong class="d-block small text-dark">Book a Table</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Reserve dine-in table</span>
            </div>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
          <a href="customer-dashboard.php" class="drawer-tile-item">
            <div class="d-flex align-items-center gap-3">
              <div class="drawer-tile-icon bg-primary bg-opacity-10 text-primary"><i class="bi bi-person-check-fill"></i></div>
              <div>
                <strong class="d-block small text-dark">My Account</strong>
                <span class="text-muted" style="font-size: 0.72rem;"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
              </div>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
          </a>
          <a href="logout.php" class="drawer-tile-item">
            <div class="d-flex align-items-center gap-3">
              <div class="drawer-tile-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-box-arrow-right"></i></div>
              <div>
                <strong class="d-block small text-danger">Sign Out</strong>
                <span class="text-muted" style="font-size: 0.72rem;">Exit your session</span>
              </div>
            </div>
            <i class="bi bi-chevron-right text-danger"></i>
          </a>
        <?php else: ?>
          <a href="login.php" class="drawer-tile-item">
            <div class="d-flex align-items-center gap-3">
              <div class="drawer-tile-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-box-arrow-in-right"></i></div>
              <div>
                <strong class="d-block small text-dark">Sign In / Register</strong>
                <span class="text-muted" style="font-size: 0.72rem;">Access orders &amp; bookings</span>
              </div>
            </div>
            <i class="bi bi-chevron-right text-muted"></i>
          </a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- Animated Cart Offcanvas -->
  <div class="offcanvas offcanvas-end zovio-cart-drawer" tabindex="-1" id="cartOffcanvas">
    <div class="zovio-cart-header d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <i class="bi bi-bag-heart-fill fs-5 text-warning"></i>
        <h5 class="offcanvas-title fw-bold mb-0">Your Food Cart</h5>
      </div>
      <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column" id="cartBody"></div>
  </div>

  <!-- Floating WhatsApp Button -->
  <a href="https://wa.me/923000000000" target="_blank" rel="noopener" class="whatsapp-float" aria-label="WhatsApp">
    <i class="bi bi-whatsapp"></i>
  </a>

  <?php include 'includes/zovio-ai-widget.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    const IS_USER_LOGGED_IN = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    let cart = [];
    try {
      const savedCart = localStorage.getItem('foods_inn_cart');
      if (savedCart) cart = JSON.parse(savedCart);
    } catch (e) { cart = []; }

    let currentCustDish = null;

    function openCustomizerModal(dish) {
      currentCustDish = dish;
      document.getElementById('custDishName').textContent = dish.name;
      document.getElementById('custDishDesc').textContent = dish.desc || 'Prepared fresh upon order with our authentic ZOVIO recipe.';
      document.getElementById('custDishImg').src = dish.img;
      document.querySelectorAll('input[name="cust_size"]')[0].checked = true;
      document.getElementById('custSpiceSelect').selectedIndex = 0;
      document.querySelectorAll('.cust-addon').forEach(cb => cb.checked = false);
      updateCustomizerPrice();
      const modalEl = document.getElementById('dishCustomizerModal');
      (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }

    function updateCustomizerPrice() {
      if (!currentCustDish) return;
      let price = parseFloat(currentCustDish.price);
      const checkedSize = document.querySelector('input[name="cust_size"]:checked');
      if (checkedSize) price += parseFloat(checkedSize.getAttribute('data-price') || 0);
      const spiceSel = document.getElementById('custSpiceSelect');
      if (spiceSel && spiceSel.value.includes('Cheese Stuffed')) price += 150;
      document.querySelectorAll('.cust-addon:checked').forEach(cb => price += parseFloat(cb.getAttribute('data-price') || 0));
      document.getElementById('custModalFinalPrice').textContent = 'Rs. ' + Math.round(price).toLocaleString();
    }

    function addSideToCart(name, price, img) {
      addToCart({ id: 'side_' + name.toLowerCase().replace(/[^a-z0-9]/g, '_'), name: name, price: parseFloat(price), img: img });
    }

    document.addEventListener('DOMContentLoaded', function() {
      const confirmBtn = document.getElementById('confirmAddCustDishBtn');
      if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
          if (!currentCustDish) return;
          const checkedSize = document.querySelector('input[name="cust_size"]:checked');
          const sizeVal = checkedSize ? checkedSize.value : 'Regular';
          const spiceVal = document.getElementById('custSpiceSelect').value;
          const addons = [];
          document.querySelectorAll('.cust-addon:checked').forEach(cb => addons.push(cb.getAttribute('data-name')));
          let calculatedPrice = parseFloat(currentCustDish.price);
          if (checkedSize) calculatedPrice += parseFloat(checkedSize.getAttribute('data-price') || 0);
          if (spiceVal.includes('Cheese Stuffed')) calculatedPrice += 150;
          document.querySelectorAll('.cust-addon:checked').forEach(cb => calculatedPrice += parseFloat(cb.getAttribute('data-price') || 0));
          let customName = `${currentCustDish.name} (${sizeVal}`;
          if (spiceVal && !spiceVal.includes('Standard')) customName += `, ${spiceVal}`;
          if (addons.length > 0) customName += `, +${addons.join(', ')}`;
          customName += ')';
          addToCart({ id: 'cust_' + currentCustDish.id + '_' + Date.now(), name: customName, price: calculatedPrice, img: currentCustDish.img });
          bootstrap.Modal.getInstance(document.getElementById('dishCustomizerModal'))?.hide();
        });
      }
      document.querySelectorAll('input[name="cust_size"], .cust-addon').forEach(el => el.addEventListener('change', updateCustomizerPrice));
      document.getElementById('custSpiceSelect')?.addEventListener('change', updateCustomizerPrice);
    });

    function addToCart(product, silent = false) {
      const found = cart.find(i => i.id == product.id);
      if (found) found.qty += 1;
      else cart.push({ ...product, qty: 1 });
      updateCartUI();
      if (!silent) {
        const cartEl = document.getElementById('cartOffcanvas');
        (bootstrap.Offcanvas.getInstance(cartEl) || new bootstrap.Offcanvas(cartEl)).show();
      }
    }

    function changeQty(idx, delta) {
      cart[idx].qty += delta;
      if (cart[idx].qty <= 0) cart.splice(idx, 1);
      updateCartUI();
    }

    function clearCart() {
      cart = [];
      updateCartUI();
    }

    function updateCartUI() {
      try { localStorage.setItem('foods_inn_cart', JSON.stringify(cart)); } catch (e) {}
      const totalQty = cart.reduce((s, i) => s + i.qty, 0);
      const totalPrice = cart.reduce((s, i) => s + i.price * i.qty, 0);
      document.getElementById("cartCountBadge").textContent = totalQty;

      const cartBody = document.getElementById("cartBody");
      if (!cart.length) {
        cartBody.innerHTML = `
          <div class="text-center my-auto py-5 px-3">
            <div class="cart-empty-icon-wrap"><i class="bi bi-bag-heart"></i></div>
            <h5 class="fw-bold mb-1">Your cart is empty</h5>
            <p class="text-muted small mb-4">Pick your favorite popular dishes or ask ZOVIO AI to build a meal within your budget!</p>
            <div class="d-flex flex-column gap-2">
              <button class="btn btn-red rounded-pill px-4 py-2" data-bs-dismiss="offcanvas">Browse Popular Dishes</button>
              <button class="btn btn-outline-danger rounded-pill px-4 py-2 small fw-semibold" data-bs-dismiss="offcanvas" onclick="setTimeout(()=>window.openZovioAI && window.openZovioAI(), 220)">
                <i class="bi bi-stars me-1"></i> Ask ZOVIO AI
              </button>
            </div>
          </div>
        `;
        return;
      }

      const freeThreshold = 1500;
      const pct = Math.min(100, Math.round((totalPrice / freeThreshold) * 100));
      const remaining = Math.max(0, freeThreshold - totalPrice);

      cartBody.innerHTML = `
        <div class="cart-delivery-progress-box">
          <div class="d-flex justify-content-between align-items-center small">
            <span class="fw-semibold text-dark">
              ${remaining > 0 ? `<i class="bi bi-truck text-danger me-1"></i> Add <strong>Rs. ${remaining.toLocaleString()}</strong> for Free Delivery` : `<i class="bi bi-check-circle-fill text-success me-1"></i> <strong>Unlocked FREE Delivery!</strong>`}
            </span>
            <span class="badge bg-danger rounded-pill" style="font-size:0.65rem;">${pct}%</span>
          </div>
          <div class="cart-delivery-bar"><div class="cart-delivery-bar-fill" style="width: ${pct}%;"></div></div>
        </div>

        <div class="flex-grow-1 overflow-auto pe-1" style="max-height: 290px;">
          ${cart.map((item, idx) => `
            <div class="cart-item-card d-flex justify-content-between align-items-center" style="animation-delay: ${idx * 0.04}s;">
              <div class="d-flex align-items-center gap-2 overflow-hidden">
                <img src="${item.img}" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover; flex-shrink: 0;" onerror="this.src='https://via.placeholder.com/50?text=Food'">
                <div class="overflow-hidden" style="line-height: 1.25;">
                  <div class="fw-bold small text-dark text-truncate" style="max-width: 170px;">${item.name}</div>
                  <div class="text-danger fw-semibold small" style="font-size: 0.78rem;">Rs. ${(item.price * item.qty).toLocaleString()}</div>
                </div>
              </div>
              <div class="cart-qty-pill">
                <button class="cart-qty-circle" onclick="changeQty(${idx}, -1)">-</button>
                <span class="small fw-bold px-1">${item.qty}</span>
                <button class="cart-qty-circle" onclick="changeQty(${idx}, 1)">+</button>
              </div>
            </div>
          `).join("")}
        </div>

        <div class="pt-3 pb-2 border-top">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="small fw-bold text-dark text-uppercase" style="letter-spacing: 0.5px; font-size: 0.72rem;">
              <i class="bi bi-stars text-danger me-1"></i> Frequently Bought Together
            </span>
            <span class="badge bg-light text-muted small" style="font-size: 0.68rem;">1-Click Add</span>
          </div>
          <div class="d-flex gap-2 overflow-auto pb-1" style="scrollbar-width: none;">
            <div class="fbt-mini-card">
              <img src="uploads/dishes/pop_loaded_platter.jpg" style="width: 34px; height: 34px; border-radius: 8px; object-fit: cover;">
              <div class="flex-grow-1 overflow-hidden" style="line-height: 1.1;">
                <strong class="d-block text-truncate small" style="font-size: 0.76rem;">Crispy Fries</strong>
                <span class="text-danger small fw-bold" style="font-size: 0.75rem;">+Rs. 190</span>
              </div>
              <button class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideToCart('Gourmet Crispy Fries', 190, 'uploads/dishes/pop_loaded_platter.jpg')">+</button>
            </div>
            <div class="fbt-mini-card">
              <img src="https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=120&q=80" style="width: 34px; height: 34px; border-radius: 8px; object-fit: cover;">
              <div class="flex-grow-1 overflow-hidden" style="line-height: 1.1;">
                <strong class="d-block text-truncate small" style="font-size: 0.76rem;">Garlic Dip</strong>
                <span class="text-danger small fw-bold" style="font-size: 0.75rem;">+Rs. 80</span>
              </div>
              <button class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideToCart('Signature Garlic Mayo Dip', 80, 'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=120&q=80')">+</button>
            </div>
            <div class="fbt-mini-card">
              <img src="https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=120&q=80" style="width: 34px; height: 34px; border-radius: 8px; object-fit: cover;">
              <div class="flex-grow-1 overflow-hidden" style="line-height: 1.1;">
                <strong class="d-block text-truncate small" style="font-size: 0.76rem;">Coke 1.5L</strong>
                <span class="text-danger small fw-bold" style="font-size: 0.75rem;">+Rs. 220</span>
              </div>
              <button class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideToCart('Chilled Coca-Cola 1.5L', 220, 'https://images.unsplash.com/photo-1622483767028-3f66f32aef97?auto=format&fit=crop&w=120&q=80')">+</button>
            </div>
          </div>
        </div>

        <div class="border-top pt-3 mt-2">
          <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
              <span class="small text-muted d-block">Subtotal (${totalQty} items)</span>
              <span class="h5 fw-bold mb-0" style="color: var(--fi-red);">Rs. ${totalPrice.toLocaleString()}</span>
            </div>
            <button type="button" class="btn btn-sm btn-light border rounded-pill text-muted px-2" onclick="clearCart()" title="Clear Cart">
              <i class="bi bi-trash3"></i> Clear
            </button>
          </div>
          ${IS_USER_LOGGED_IN ? `
            <a href="checkout.php" class="btn cart-checkout-glow w-100 rounded-pill py-2 fw-bold text-center text-decoration-none d-block">
              Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
            </a>
          ` : `
            <a href="login.php?redirect=checkout.php&reason=login_required" class="btn cart-checkout-glow w-100 rounded-pill py-2 fw-bold text-center text-decoration-none d-block">
              <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Proceed
            </a>
          `}
        </div>
      `;
    }

    document.getElementById("popSearchInput")?.addEventListener("input", e => {
      const q = e.target.value.toLowerCase().trim();
      document.querySelectorAll(".dish-search-card").forEach(c => {
        const text = c.getAttribute("data-dish-name") || "";
        c.style.display = (q === "" || text.includes(q)) ? "" : "none";
      });
    });

    // Infinite Scroll Carousel
    (function() {
      var scroll = document.getElementById('categoryScroll');
      if (!scroll) return;
      scroll.addEventListener('mouseenter', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) { t.style.animationPlayState = 'paused'; });
      });
      scroll.addEventListener('mouseleave', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) { t.style.animationPlayState = 'running'; });
      });
      var isDragging = false, startX = 0, scrollStart = 0;
      scroll.addEventListener('mousedown', function(e) {
        isDragging = true; startX = e.pageX; scrollStart = scroll.scrollLeft;
        scroll.querySelectorAll('.cat-track').forEach(function(t) { t.style.animationPlayState = 'paused'; });
      });
      window.addEventListener('mousemove', function(e) {
        if (!isDragging) return; scroll.scrollLeft = scrollStart - (e.pageX - startX);
      });
      window.addEventListener('mouseup', function() {
        if (!isDragging) return; isDragging = false;
        scroll.querySelectorAll('.cat-track').forEach(function(t) { t.style.animationPlayState = 'running'; });
      });
      scroll.addEventListener('touchstart', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) { t.style.animationPlayState = 'paused'; });
      }, { passive: true });
      scroll.addEventListener('touchend', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) { t.style.animationPlayState = 'running'; });
      });
    })();

    (function() {
      var savedMode = localStorage.getItem('zovio_order_mode');
      var savedArea = localStorage.getItem('zovio_delivery_area');
      var el = document.getElementById('currentOrderLabel');
      if (el) {
        if (savedMode === 'PICK-UP') el.textContent = 'Pick-Up: ZOVIO SMCHS';
        else if (savedMode === 'DELIVERY' && savedArea) el.textContent = 'Delivery: ' + savedArea;
      }
    })();

    updateCartUI();
  </script>
</body>
</html>
