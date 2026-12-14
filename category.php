<?php
// category.php - Dedicated Category View Page
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

$cat_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$cat_slug = trim($_GET['slug'] ?? '');

// Fetch Requested Category
if ($cat_id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? AND is_active = 1");
    $stmt->execute([$cat_id]);
} elseif (!empty($cat_slug)) {
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
    $stmt->execute([$cat_slug]);
} else {
    header("Location: index.php");
    exit;
}

$category = $stmt->fetch();
if (!$category) {
    header("Location: index.php");
    exit;
}

// Fetch all active categories for the top sticky strip
$all_cats_stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
$all_categories = $all_cats_stmt->fetchAll();

// Fetch all dishes in this category
$dish_stmt = $pdo->prepare("
    SELECT * FROM dishes 
    WHERE category_id = ? AND is_available = 1 
    ORDER BY is_popular DESC, id ASC
");
$dish_stmt->execute([$category['id']]);
$dishes = $dish_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ZOVIO</title>
  <link rel="icon" type="image/png" href="uploads/dishes/LOGO.png">
  <!-- Bootstrap 5 CSS & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" />
  
  <!-- Dark Mode Theme & Preload + Enhanced Drawer/Cart -->
  <link rel="stylesheet" href="assets/css/dark-mode.css">
  <link rel="stylesheet" href="assets/css/zovio-enhanced.css">
  <script src="assets/js/theme-toggle.js"></script>
  
  <!-- Modern Google Fonts -->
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
/*      font-family: 'Bebas Neue', sans-serif; */
font-family: 'Bebas Neue', sans-serif;
    }

    /* Top Announcement Bar */
    .top-announcement {
      background-color: var(--fi-red);
      color: #fff;
      font-size: 0.8rem;
      padding: 7px 0;
      font-weight: 500;
    }

    /* Main Navbar */
    .main-navbar {
      background: #ffffff;
      border-bottom: 1px solid var(--fi-card-border);
      padding: 12px 0;
      position: sticky;
      top: 0;
      z-index: 1030;
      box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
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

    @media (max-width: 991.98px) {
      .main-navbar .container { gap: 8px; flex-wrap: wrap; }
      .brand-logo-center { position: static !important; transform: none !important; }
    }

    .btn-red {
      background-color: var(--fi-red);
      color: #fff;
      border: none;
      font-weight: 600;
      transition: all 0.2s ease;
    }

    .btn-red:hover {
      background-color: var(--fi-red-dark);
      color: #fff;
    }

    /* Category Strip */
    .category-strip {
      background-color: var(--fi-red);
      position: sticky;
      top: 73px;
      z-index: 1025;
      padding: 10px 0;
      box-shadow: 0 4px 16px rgba(148,26,26,0.2);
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
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px 6px 8px;
      background: rgba(255,255,255,0.12);
      border: 1px solid rgba(255,255,255,0.2);
      border-radius: 50rem;
      color: #fff;
      text-decoration: none;
      font-size: 0.82rem;
      font-weight: 600;
      white-space: nowrap;
      transition: all 0.2s ease;
      cursor: pointer;
    }

    .cat-pill:hover,
    .cat-pill.active {
      background-color: #ffffff;
      color: var(--fi-red);
      border-color: #ffffff;
      box-shadow: 0 4px 12px rgba(0,0,0,0.18);
      transform: translateY(-1px);
    }

    .cat-img-thumb {
      width: 30px;
      height: 30px;
      border-radius: 50%;
      object-fit: cover;
      border: 1.5px solid rgba(255,255,255,0.6);
      background-color: #fff;
    }

    .cat-pill.active .cat-img-thumb,
    .cat-pill:hover .cat-img-thumb {
      border-color: var(--fi-red);
    }

    /* Graphic Crimson Botanical Category Banner */
    .graphic-section-banner {
      position: relative;
      background: linear-gradient(135deg, #941a1a 0%, #751414 50%, #540c0c 100%);
      border-radius: 24px;
      padding: 42px 28px;
      margin: 24px 0 32px;
      text-align: center;
      overflow: hidden;
      box-shadow: 0 10px 28px rgba(148, 26, 26, 0.22);
    }

    .graphic-section-banner::after {
      content: "";
      position: absolute;
      inset: 0;
      background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px);
      background-size: 18px 18px;
      pointer-events: none;
    }

    .graphic-section-banner h1 {
      position: relative;
      z-index: 2;
      font-family: 'Bebas Neue', sans-serif;
      color: #ffffff;
      letter-spacing: 2.5px;
      font-size: 4rem;
      font-weight: 800;
      margin: 0;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    }

    .graphic-section-banner p {
      position: relative;
      z-index: 2;
      color: #ffd8d8;
      font-size: 1rem;
      margin: 6px 0 0;
    }

    .leaf-decor-left,
    .leaf-decor-right {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 140px;
      height: 140px;
      opacity: 0.35;
      pointer-events: none;
      z-index: 1;
    }
    .leaf-decor-left { left: -14px; }
    .leaf-decor-right { right: -14px; transform: translateY(-50%) scaleX(-1); }

    /* Dish Cards */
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
      transition: all 0.2s ease;
    }

    .menu-item-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 18px rgba(0,0,0,0.06);
      border-color: rgba(148, 26, 26, 0.2);
    }

    .menu-thumb-box {
      width: 110px;
      height: 110px;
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
      transform: scale(1.05);
    }

    .add-plus-btn {
      position: absolute;
      bottom: 6px;
      right: 6px;
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background-color: var(--fi-red);
      color: #fff;
      border: none;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      font-weight: 700;
      box-shadow: 0 2px 6px rgba(148, 26, 26, 0.4);
      transition: all 0.2s ease;
    }

    .add-plus-btn:hover {
      background-color: var(--fi-red-dark);
      transform: scale(1.1);
    }

    /* Search Box */
    .fi-search-box {
      display: flex;
      align-items: center;
      background: #ffffff;
      border: 1.5px solid var(--fi-card-border);
      border-radius: 50rem;
      padding: 6px 14px;
      box-shadow: 0 2px 10px rgba(0,0,0,0.02);
    }

    .fi-search-box input {
      border: none;
      outline: none;
      background: transparent;
      width: 100%;
      font-size: 0.92rem;
    }

    /* Cart Quantity Controls */
    .cart-qty-btn {
      width: 28px;
      height: 28px;
      border-radius: 50%;
      border: 1px solid #ddd;
      background: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: bold;
      font-size: 0.9rem;
      color: var(--fi-ink);
    }

    .cart-qty-btn:hover {
      background-color: var(--fi-red);
      color: #fff;
      border-color: var(--fi-red);
    }

    @media (max-width: 768px) {
      .graphic-section-banner h1 {
        font-size: 2.6rem;
      }
      .graphic-section-banner {
        padding: 30px 16px;
      }
      .menu-thumb-box {
        width: 90px;
        height: 90px;
      }
    }
  </style>
</head>
<body>

  <!-- Top Announcement -->
  <div class="top-announcement text-center">
    <div class="container d-flex justify-content-between align-items-center">
      <span class="d-none d-md-inline"><i class="bi bi-clock me-1"></i> Opening Hours: 12:00 PM – 01:00 AM</span>
      <span class="mx-auto">Free Delivery on Orders Over Rs. 1,500 &bull; 100% Freshly Cooked</span>
      <span class="text-white small d-none d-md-inline">
        <i class="bi bi-telephone-fill me-1"></i> (021) 38899998
      </span>
    </div>
  </div>

  <!-- Navbar with Centered Logo -->
  <nav class="navbar main-navbar">
    <div class="container position-relative d-flex align-items-center justify-content-between">
      <!-- Left: Back to Home & Location -->
      <div class="d-flex align-items-center gap-2">
        <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3 d-inline-flex align-items-center gap-1">
          <i class="bi bi-arrow-left"></i> <span class="d-none d-sm-inline">All Menu</span>
        </a>
        <button class="btn btn-sm btn-light border rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#orderTypeModal">
          <i class="bi bi-geo-alt-fill text-danger me-1"></i>
          <span id="currentOrderLabel" class="small fw-semibold">Select Location</span>
        </button>
      </div>

      <!-- Center Logo -->
      <a href="index.php" class="brand-logo-center position-absolute start-50 translate-middle-x">
        <strong>ZOVIO</strong>
        <small>Dine &amp; Delivery</small>
      </a>

      <!-- Right: User & Cart -->
      <div class="d-flex align-items-center gap-2">
        <!-- Live Coffee Bar Link -->
      

        <!-- Dark / Light Mode Toggle Button -->
        <button id="themeToggleBtn" type="button" class="btn btn-sm btn-light border rounded-circle p-2 text-dark" title="Toggle Dark/Light Mode" aria-label="Toggle Theme">
          <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
        </button>

        <?php if (isset($_SESSION['user_id'])): ?>
          <div class="dropdown d-none d-sm-inline-block">
            <button class="btn btn-sm btn-light border rounded-pill px-3 dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle text-danger"></i>
              <span class="small fw-semibold"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-4 mt-2 p-2">
              <li><a class="dropdown-item small py-2 rounded-3" href="customer-dashboard.php"><i class="bi bi-speedometer2 me-2 text-danger"></i> Dashboard</a></li>
              <li><a class="dropdown-item small py-2 rounded-3" href="customer-dashboard.php"><i class="bi bi-bag-check me-2 text-danger"></i> My Orders</a></li>
              <li><a class="dropdown-item small py-2 rounded-3" href="customer-dashboard.php"><i class="bi bi-calendar-check me-2 text-danger"></i> My Bookings</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item small py-2 rounded-3 text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i> Sign Out</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="login.php" class="btn btn-sm btn-light border rounded-pill px-3 d-none d-sm-inline-flex align-items-center gap-1 text-decoration-none">
            <i class="bi bi-person-circle"></i>
            <span class="small fw-semibold">Sign In</span>
          </a>
        <?php endif; ?>

        <!-- Cart Button -->
        <button class="btn btn-sm btn-light border position-relative rounded-circle p-2" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-label="Cart">
          <i class="bi bi-cart3 fs-6"></i>
          <span id="cartCountBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background-color: var(--fi-red);">0</span>
        </button>

        <!-- Mobile Drawer -->
        <button class="btn btn-sm btn-red rounded-3 px-2 py-1" data-bs-toggle="offcanvas" data-bs-target="#menuDrawer" aria-label="Menu">
          <i class="bi bi-list fs-4"></i>
        </button>
      </div>
    </div>
  </nav>

  <!-- Horizontal Categories Strip — Infinite Scroll -->
  <?php
    ob_start();
    echo '<a href="index.php" class="cat-pill"><i class="bi bi-grid-fill me-1"></i><span class="cat-text">All Items</span></a>';
    foreach ($all_categories as $c):
      $is_curr = ($c['id'] == $category['id']);
      echo '<a href="category.php?id=' . $c['id'] . '" class="cat-pill ' . ($is_curr ? 'active' : '') . '">'
         . '<img src="' . htmlspecialchars($c['image_url']) . '" alt="' . htmlspecialchars($c['name']) . '" class="cat-img-thumb" onerror="this.src=\'https://via.placeholder.com/40?text=Food\'">'
         . '<span class="cat-text">' . htmlspecialchars($c['name']) . '</span></a>';
    endforeach;
    $cat_items_html = ob_get_clean();
  ?>
  <div class="category-strip">
    <div class="container-fluid px-0">
      <div class="cat-nav-wrap">
        <div class="category-scroll" id="categoryScroll">
          <div class="cat-track"><?= $cat_items_html ?></div>
          <div class="cat-track" aria-hidden="true"><?= $cat_items_html ?></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Category Main Content -->
  <main class="container pb-5">
    
    <!-- Breadcrumb -->
    <nav class="pt-3 pb-1" aria-label="breadcrumb">
      <ol class="breadcrumb small">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-muted">Home</a></li>
        <li class="breadcrumb-item"><a href="index.php#menuSectionsContainer" class="text-decoration-none text-muted">Categories</a></li>
        <li class="breadcrumb-item active text-danger fw-semibold" aria-current="page"><?= htmlspecialchars($category['name']) ?></li>
      </ol>
    </nav>

    <!-- Graphic Banner -->
    <div class="graphic-section-banner">
      <div class="leaf-decor-left">
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 108C34 74 62 46 105 18" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round"/>
          <path d="M40 78C24 68 18 52 24 38C38 44 46 58 40 78Z" fill="#ffffff"/>
          <path d="M62 58C46 48 40 32 46 18C60 24 68 38 62 58Z" fill="#ffffff"/>
          <path d="M52 68C68 78 84 74 94 60C80 54 64 56 52 68Z" fill="#ffffff"/>
          <path d="M76 44C92 52 106 48 114 34C100 28 86 32 76 44Z" fill="#ffffff"/>
        </svg>
      </div>
      <div class="leaf-decor-right">
        <svg viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
          <path d="M12 108C34 74 62 46 105 18" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round"/>
          <path d="M40 78C24 68 18 52 24 38C38 44 46 58 40 78Z" fill="#ffffff"/>
          <path d="M62 58C46 48 40 32 46 18C60 24 68 38 62 58Z" fill="#ffffff"/>
          <path d="M52 68C68 78 84 74 94 60C80 54 64 56 52 68Z" fill="#ffffff"/>
          <path d="M76 44C92 52 106 48 114 34C100 28 86 32 76 44Z" fill="#ffffff"/>
        </svg>
      </div>
      <h1><?= htmlspecialchars($category['name']) ?></h1>
      <p><?= htmlspecialchars($category['subtitle'] ?? 'Freshly Prepared with Authentic Spices &amp; Premium Taste') ?></p>
      <div class="mt-3">
        <span class="badge bg-white text-danger px-3 py-1 rounded-pill fw-semibold shadow-sm">
          <?= count($dishes) ?> Dishes Available
        </span>
      </div>
    </div>

    <!-- Search in Category -->
    <div class="row justify-content-between align-items-center mb-4 g-3">
      <div class="col-md-6">
        <div class="fi-search-box">
          <i class="bi bi-search text-muted me-2"></i>
          <input type="text" id="catSearchInput" placeholder="Search dishes in <?= htmlspecialchars($category['name']) ?>..." />
        </div>
      </div>
      
    </div>

    <!-- Dishes Grid -->
    <?php if (empty($dishes)): ?>
      <div class="text-center py-5 bg-white rounded-4 border p-4 shadow-sm my-4">
        <i class="bi bi-inbox fs-1 d-block mb-3 text-muted"></i>
        <h5 class="fw-bold">No dishes currently available in this category</h5>
        <p class="text-muted small mb-3">Please explore other delicious options from our menu.</p>
        <a href="index.php" class="btn btn-red rounded-pill px-4">Back to Full Menu</a>
      </div>
    <?php else: ?>
      <div class="row g-3" id="dishesGrid">
        <?php foreach ($dishes as $item): 
          $item_img = (strpos($item['image_url'], 'http') === 0) ? $item['image_url'] : $item['image_url'];
        ?>
          <div class="col-12 col-lg-6 dish-search-card" data-dish-name="<?= strtolower(htmlspecialchars($item['name'] . ' ' . $item['description'])) ?>">
            <div class="menu-item-card">
              <div class="d-flex flex-column justify-content-between">
                <div>
                  <div class="d-flex align-items-center gap-1 mb-2">
                    <?php if (!empty($item['tag'])): ?>
                      <span class="badge rounded-pill" style="background-color: #ffe082; color: #1e221b; font-size: 0.72rem;">
                        <?= htmlspecialchars($item['tag']) ?>
                      </span>
                    <?php endif; ?>
                    <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 rounded-pill" style="font-size: 0.68rem; font-weight: 700;">
                      <i class="bi bi-star-fill text-warning"></i> 4.9 ★
                    </span>
                  </div>
                  <h5 class=" mb-1 text-dark text-uppercase"><?= htmlspecialchars($item['name']) ?></h5>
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

    <!-- Footer -->
    <footer class="mt-5 pt-4 border-top">
<div class="container-fluid px-4 px-md-5 py-4">
        <div class="row g-4 align-items-center pb-4">
        <div class="col-md-6">
          <h5 class="fw-bold mb-2 text-dark">ZOVIO</h5>
          <p class="small text-muted mb-1"><i class="bi bi-telephone me-2 text-danger"></i>Phone: (021) 38899998</p>
          <p class="small text-muted mb-1"><i class="bi bi-envelope me-2 text-danger"></i>Email: info@zovio.pk</p>
          <p class="small text-muted mb-0"><i class="bi bi-geo-alt me-2 text-danger"></i>Address: Plot # 21-22, Allama Qazi Chowk, Sindhi Muslim CHS (SMCHS), Karachi</p>
        </div>
        <div class="col-md-6 text-md-end">
          <a href="index.php" class="btn btn-outline-dark rounded-pill px-4">
            <i class="bi bi-arrow-left me-1"></i> Back to Main Menu
          </a>
        </div>
      </div>
</div>
    </footer>
  </main>

  <!-- Broadway-Style Dish Customization Modal (Size, Crust, Extra Cheese, Dips) -->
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

          <!-- 1. Portion / Size Selection (Broadway style) -->
          <div class="mb-3">
            <label class="form-label small fw-bold text-dark d-flex justify-content-between">
              <span>Choose Size / Portion:</span>
              <span class="badge bg-danger bg-opacity-10 text-danger">Required</span>
            </label>
            <div class="d-flex flex-column gap-2" id="custSizeOptions">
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

          <!-- 2. Crust / Spice Level -->
          <div class="mb-3">
            <label class="form-label small fw-bold text-dark">Spice &amp; Crust Style:</label>
            <select id="custSpiceSelect" class="form-select form-select-sm">
              <option value="Chef Signature Spice">Chef's Signature Spice (Standard)</option>
              <option value="Mild & Subtle">Mild &amp; Non-Spicy</option>
              <option value="Extra Hot Peri-Peri">Extra Hot &amp; Fiery (+Rs. 0)</option>
              <option value="Cheese Stuffed Crust">Cheese Stuffed Edge (+Rs. 150)</option>
            </select>
          </div>

          <!-- 3. Add-ons & Extra Dips -->
          <div class="mb-4">
            <label class="form-label small fw-bold text-dark mb-1">Add-ons &amp; Dips (Optional):</label>
            <div class="d-flex flex-column gap-2" id="custAddonCheckboxes">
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
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer">
                <div class="d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input mt-0 cust-addon" data-name="Crispy Fries Side" data-price="180">
                  <span class="small text-dark">Crispy French Fries Side</span>
                </div>
                <span class="small text-danger fw-semibold">+Rs. 180</span>
              </label>
              <label class="border rounded-3 p-2 d-flex justify-content-between align-items-center cursor-pointer">
                <div class="d-flex align-items-center gap-2">
                  <input type="checkbox" class="form-check-input mt-0 cust-addon" data-name="Cold Drink Can" data-price="140">
                  <span class="small text-dark">Chilled Soft Drink Can 250ml</span>
                </div>
                <span class="small text-danger fw-semibold">+Rs. 140</span>
              </label>
            </div>
          </div>

          <!-- Total & Confirm -->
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

  <!-- Location Modal -->
  <div class="modal fade" id="orderTypeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Delivery or Pick-Up?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="btn-group w-100 mb-4" role="group">
            <input type="radio" class="btn-check" name="orderMode" id="modeDelivery" value="DELIVERY" checked />
            <label class="btn btn-outline-danger fw-semibold" for="modeDelivery">
              <i class="bi bi-bicycle me-1"></i> Home Delivery
            </label>
            <input type="radio" class="btn-check" name="orderMode" id="modePickup" value="PICK-UP" />
            <label class="btn btn-outline-danger fw-semibold" for="modePickup">
              <i class="bi bi-bag-check me-1"></i> Pick-Up / Takeaway
            </label>
          </div>

          <div id="deliverySection">
            <label class="form-label small fw-semibold">Select Your Karachi Delivery Area <span class="text-danger">*</span></label>
            <select id="locationSelect" class="form-select mb-1">
              <option value="">— Choose your area —</option>
              <option value="SMCHS (Sindhi Muslim CHS)">SMCHS (Sindhi Muslim CHS)</option>
              <option value="PECHS & Tariq Road">PECHS &amp; Tariq Road</option>
              <option value="Gulshan-e-Iqbal">Gulshan-e-Iqbal</option>
              <option value="Gulistan-e-Jauhar">Gulistan-e-Jauhar</option>
              <option value="Clifton (Blocks 1-9)">Clifton (Blocks 1–9)</option>
              <option value="DHA Phase 1-2">DHA Phase 1–2</option>
              <option value="DHA Phase 4-6">DHA Phase 4–6</option>
              <option value="DHA Phase 7-8">DHA Phase 7–8</option>
              <option value="Bahadurabad & Dhoraji">Bahadurabad &amp; Dhoraji</option>
              <option value="Amil Colony & Jamshed Road">Amil Colony &amp; Jamshed Road</option>
              <option value="North Nazimabad">North Nazimabad</option>
              <option value="Nazimabad">Nazimabad</option>
              <option value="Federal B Area">Federal B Area</option>
              <option value="Malir Cantt">Malir Cantt</option>
              <option value="KDA Scheme 1 & Tipu Sultan">KDA Scheme 1 &amp; Tipu Sultan</option>
              <option value="Saddar & Civil Lines">Saddar &amp; Civil Lines</option>
              <option value="Bufferzone & Shadman Town">Bufferzone &amp; Shadman Town</option>
              <option value="North Karachi">North Karachi</option>
              <option value="Garden East & West">Garden East &amp; West</option>
              <option value="Askari 4 & Cantt">Askari 4 &amp; Cantt</option>
            </select>
          </div>

          <div id="pickupSection" style="display:none;">
            <div class="alert alert-light border rounded-3 p-3 mb-2">
              <strong class="d-block text-dark">ZOVIO Restaurant — SMCHS Branch</strong>
              <span class="small text-muted">Plot # 21-22, Allama Qazi Chowk, SMCHS, Karachi</span>
            </div>
          </div>

          <button id="saveLocationBtn" class="btn btn-red w-100 py-2 rounded-pill fw-semibold mt-3" data-bs-dismiss="modal">
            Confirm Location
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Mobile Animated Tile Drawer -->
  <div class="offcanvas offcanvas-end zovio-drawer" tabindex="-1" id="menuDrawer">
    <div class="zovio-drawer-header">
      <div class="d-flex justify-content-between align-items-center position-relative z-2">
        <div>
          <h4 class="fw-bold mb-0" style="font-family: 'Bebas Neue', sans-serif; letter-spacing: 2px; font-size: 1.85rem;">ZOVIO</h4>
          <small class="text-white-50" style="font-size: 0.72rem;">Your Mood. Your Budget. Your Meal.</small>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
      </div>
    </div>
    <div class="offcanvas-body p-0">
      <div class="zovio-drawer-tiles">
        <a href="index.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-danger bg-opacity-10 text-danger"><i class="bi bi-house-door"></i></div>
            <div>
              <strong class="d-block small text-dark">Home Menu</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Browse all categories</span>
            </div>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <a href="popular-dishes.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-warning bg-opacity-10 text-warning"><i class="bi bi-fire text-danger"></i></div>
            <div>
              <strong class="d-block small text-dark">Popular Dishes</strong>
              <span class="text-muted" style="font-size: 0.72rem;">All trending customer favorites</span>
            </div>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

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

        <button type="button" class="drawer-tile-item" onclick="bootstrap.Offcanvas.getInstance(document.getElementById('menuDrawer'))?.hide(); setTimeout(()=>window.openZovioAI && window.openZovioAI(), 220);">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon" style="background: linear-gradient(135deg, #941a1a, #e5a93b); color: #fff;"><i class="bi bi-stars"></i></div>
            <div>
              <strong class="d-block small text-dark">ZOVIO AI Assistant</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Mood &amp; budget food finder</span>
            </div>
          </div>
          <span class="badge bg-warning text-dark rounded-pill" style="font-size: 0.65rem;">AI</span>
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
                <span class="text-muted" style="font-size: 0.72rem;">Track orders &amp; bookings</span>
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

  <!-- Bootstrap 5 JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?php include 'includes/zovio-ai-widget.php'; ?>

  <script>
    // User Authentication Status for Cart Actions
    const IS_USER_LOGGED_IN = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

    // Cart Logic with LocalStorage Persistence
    let cart = [];
    try {
      const savedCart = localStorage.getItem('foods_inn_cart');
      if (savedCart) cart = JSON.parse(savedCart);
    } catch (e) {
      cart = [];
    }

    let currentCustDish = null;

    function openCustomizerModal(dish) {
      currentCustDish = dish;
      document.getElementById('custDishName').textContent = dish.name;
      document.getElementById('custDishDesc').textContent = dish.desc || 'Prepared fresh upon order with our authentic ZOVIO recipe.';
      document.getElementById('custDishImg').src = dish.img;
      
      const sizeRadios = document.querySelectorAll('input[name="cust_size"]');
      if (sizeRadios.length) sizeRadios[0].checked = true;

      const spiceSel = document.getElementById('custSpiceSelect');
      if (spiceSel) spiceSel.selectedIndex = 0;

      document.querySelectorAll('.cust-addon').forEach(cb => cb.checked = false);

      updateCustomizerPrice();

      const modalEl = document.getElementById('dishCustomizerModal');
      const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
      modal.show();
    }

    function updateCustomizerPrice() {
      if (!currentCustDish) return;
      let price = parseFloat(currentCustDish.price);

      const checkedSize = document.querySelector('input[name="cust_size"]:checked');
      if (checkedSize) {
        price += parseFloat(checkedSize.getAttribute('data-price') || 0);
      }

      const spiceSel = document.getElementById('custSpiceSelect');
      if (spiceSel && spiceSel.value.includes('Cheese Stuffed')) {
        price += 150;
      }

      document.querySelectorAll('.cust-addon:checked').forEach(cb => {
        price += parseFloat(cb.getAttribute('data-price') || 0);
      });

      const finalPriceEl = document.getElementById('custModalFinalPrice');
      if (finalPriceEl) {
        finalPriceEl.textContent = 'Rs. ' + Math.round(price).toLocaleString();
      }
    }

    function addSideToCart(name, price, img) {
      const sideItem = {
        id: 'side_' + name.toLowerCase().replace(/[^a-z0-9]/g, '_'),
        name: name,
        price: parseFloat(price),
        img: img
      };
      addToCart(sideItem);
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
          document.querySelectorAll('.cust-addon:checked').forEach(cb => {
            addons.push(cb.getAttribute('data-name'));
          });

          let calculatedPrice = parseFloat(currentCustDish.price);
          if (checkedSize) calculatedPrice += parseFloat(checkedSize.getAttribute('data-price') || 0);
          if (spiceVal.includes('Cheese Stuffed')) calculatedPrice += 150;
          document.querySelectorAll('.cust-addon:checked').forEach(cb => {
            calculatedPrice += parseFloat(cb.getAttribute('data-price') || 0);
          });

          let customName = `${currentCustDish.name} (${sizeVal}`;
          if (spiceVal && !spiceVal.includes('Standard')) {
            customName += `, ${spiceVal}`;
          }
          if (addons.length > 0) {
            customName += `, +${addons.join(', ')}`;
          }
          customName += ')';

          const customItem = {
            id: 'cust_' + currentCustDish.id + '_' + Date.now(),
            name: customName,
            price: calculatedPrice,
            img: currentCustDish.img
          };

          addToCart(customItem);

          const modalEl = document.getElementById('dishCustomizerModal');
          const modal = bootstrap.Modal.getInstance(modalEl);
          if (modal) modal.hide();
        });
      }

      document.querySelectorAll('input[name="cust_size"]').forEach(r => {
        r.addEventListener('change', updateCustomizerPrice);
      });

      const spiceSel = document.getElementById('custSpiceSelect');
      if (spiceSel) {
        spiceSel.addEventListener('change', updateCustomizerPrice);
      }

      document.querySelectorAll('.cust-addon').forEach(cb => {
        cb.addEventListener('change', updateCustomizerPrice);
      });
    });

    function addToCart(product, silent = false) {
      const found = cart.find(i => i.id == product.id);
      if (found) {
        found.qty += 1;
      } else {
        cart.push({ ...product, qty: 1 });
      }
      updateCartUI();

      if (!silent) {
        const cartEl = document.getElementById('cartOffcanvas');
        const bsOffcanvas = bootstrap.Offcanvas.getInstance(cartEl) || new bootstrap.Offcanvas(cartEl);
        bsOffcanvas.show();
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
      try {
        localStorage.setItem('foods_inn_cart', JSON.stringify(cart));
      } catch (e) {}

      const totalQty = cart.reduce((s, i) => s + i.qty, 0);
      const totalPrice = cart.reduce((s, i) => s + i.price * i.qty, 0);
      document.getElementById("cartCountBadge").textContent = totalQty;

      const cartBody = document.getElementById("cartBody");
      if (cart.length === 0) {
        cartBody.innerHTML = `
          <div class="text-center my-auto py-5 px-3">
            <div class="cart-empty-icon-wrap"><i class="bi bi-bag-heart"></i></div>
            <h5 class="fw-bold mb-1">Your cart is empty</h5>
            <p class="text-muted small mb-4">Add your favorite dishes from this category or ask ZOVIO AI!</p>
            <div class="d-flex flex-column gap-2">
              <button class="btn btn-red rounded-pill px-4 py-2" data-bs-dismiss="offcanvas">Browse Category</button>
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
                  <strong class="d-block small text-dark text-truncate" style="max-width: 170px;">${item.name}</strong>
                  <span class="text-danger fw-semibold small" style="font-size: 0.78rem;">Rs. ${(item.price * item.qty).toLocaleString()}</span>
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

        <!-- Frequently Bought Together (Broadway Pizza Style) -->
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

            <div class="fbt-mini-card">
              <img src="https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=120&q=80" style="width: 34px; height: 34px; border-radius: 8px; object-fit: cover;">
              <div class="flex-grow-1 overflow-hidden" style="line-height: 1.1;">
                <strong class="d-block text-truncate small" style="font-size: 0.76rem;">Molten Lava</strong>
                <span class="text-danger small fw-bold" style="font-size: 0.75rem;">+Rs. 380</span>
              </div>
              <button class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill fw-bold" onclick="addSideToCart('Warm Molten Lava Cake', 380, 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?auto=format&fit=crop&w=120&q=80')">+</button>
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
            <div class="text-center small text-muted mt-2" style="font-size: 0.76rem;">
              <i class="bi bi-shield-lock text-danger me-1"></i> Sign in required to complete order. Your cart items will remain saved!
            </div>
          `}
        </div>
      `;
    }

    // Dish Search in Category
    const searchInput = document.getElementById("catSearchInput");
    if (searchInput) {
      searchInput.addEventListener("input", (e) => {
        const query = e.target.value.toLowerCase().trim();
        document.querySelectorAll(".dish-search-card").forEach((card) => {
          const text = card.getAttribute("data-dish-name") || "";
          card.style.display = (query === "" || text.includes(query)) ? "" : "none";
        });
      });
    }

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

    // Location synchronization
    (function() {
      var savedMode = localStorage.getItem('zovio_order_mode');
      var savedArea = localStorage.getItem('zovio_delivery_area');
      var label = '';
      if (savedMode === 'PICK-UP') {
        label = 'Pick-Up: ZOVIO SMCHS';
      } else if (savedMode === 'DELIVERY' && savedArea) {
        label = 'Delivery: ' + savedArea;
      }
      if (label) {
        var el = document.getElementById('currentOrderLabel');
        if (el) el.textContent = label;
      }
    })();

    updateCartUI();
  </script>
</body>
</html>
