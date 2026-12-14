<?php
// make-beverage.php - ZOVIO Live Coffee & Beverage Crafting Studio
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// Fetch active beverage items from database
$bev_items_stmt = $pdo->query("SELECT * FROM beverage_studio_items WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
$all_bev_items = $bev_items_stmt->fetchAll();

$db_blends = [
    'coffee' => [],
    'smoothie' => [],
    'juice' => [],
    'tea' => []
];

foreach ($all_bev_items as $item) {
    $cat = $item['category'];
    if (isset($db_blends[$cat])) {
        $db_blends[$cat][] = [
            'name' => $item['name'],
            'price' => (float)$item['price'],
            'img' => $item['image_url'],
            'desc' => $item['description'] ?? ''
        ];
    }
}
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
  
  <!-- Modern Google Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700;800&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&display=swap" rel="stylesheet">
      <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">

  <!-- ZOVIO Dark Mode CSS -->
  <link rel="stylesheet" href="assets/css/dark-mode.css" />
  <script src="assets/js/theme-toggle.js"></script>

  <style>
    :root {
      --fi-red: #941a1a;
      --fi-red-dark: #731313;
      --fi-red-light: #fceeee;
      --fi-cream: #faf9f6;
      --fi-ink: #1a1e21;
      --fi-card-border: #ede8e3;
    }

    body {
      font-family: "Bricolage Grotesque", sans-serif;
      background-color: var(--fi-cream);
      color: var(--fi-ink);
      min-height: 100vh;
    }

    h1, h2, h3, h4, h5, h6 {
      /* font-family: 'Outfit', sans-serif; */
        font-family: "Inter", sans-serif;
    }

    .studio-navbar {
      background: #ffffff;
      border-bottom: 1px solid var(--fi-card-border);
      padding: 14px 0;
      position: sticky;
      top: 0;
      z-index: 1030;
      box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
    }

    .brand-logo-badge {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--fi-red) 0%, var(--fi-red-dark) 100%);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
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
      transform: translateY(-1px);
    }

    /* Live Studio Left Visual Screen */
    .studio-screen-card {
      position: sticky;
      top: 90px;
      background: #111418;
      border-radius: 28px;
      overflow: hidden;
      border: 1px solid rgba(255, 255, 255, 0.1);
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
      color: #fff;
    }

    .video-viewport {
      position: relative;
      width: 100%;
      height: 380px;
      overflow: hidden;
      background: #000;
    }

    .video-viewport video {
      width: 100%;
      height: 100%;
      object-fit: cover;
      opacity: 0.65;
    }

    .live-drink-overlay {
      position: absolute;
      inset: 0;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      background: linear-gradient(to top, rgba(17, 20, 24, 0.95) 0%, rgba(17, 20, 24, 0.2) 60%, rgba(17, 20, 24, 0.7) 100%);
      padding: 20px;
      text-align: center;
    }

    .drink-preview-img {
      width: 180px;
      height: 180px;
      object-fit: cover;
      border-radius: 50%;
      border: 4px solid rgba(255, 255, 255, 0.2);
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.6);
      transition: transform 0.3s ease, filter 0.3s ease;
      animation: floatCup 3s ease-in-out infinite alternate;
    }

    @keyframes floatCup {
      0% { transform: translateY(0px) scale(1); }
      100% { transform: translateY(-8px) scale(1.02); }
    }

    .live-badge {
      position: absolute;
      top: 16px;
      left: 16px;
      background: rgba(0, 0, 0, 0.75);
      border: 1px solid rgba(255, 255, 255, 0.2);
      backdrop-filter: blur(8px);
      padding: 5px 14px;
      border-radius: 50rem;
      font-size: 0.75rem;
      font-weight: 700;
      letter-spacing: 1px;
      display: flex;
      align-items: center;
      gap: 6px;
    }

    .pulse-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background-color: #22c55e;
      box-shadow: 0 0 10px #22c55e;
      animation: pulseAnim 1.5s infinite;
    }

    @keyframes pulseAnim {
      0% { opacity: 0.4; transform: scale(0.9); }
      50% { opacity: 1; transform: scale(1.2); }
      100% { opacity: 0.4; transform: scale(0.9); }
    }

    /* Option Tabs */
    .drink-type-tab {
      flex: 1;
      padding: 12px 14px;
      border-radius: 16px;
      border: 2px solid var(--fi-card-border);
      background: #ffffff;
      color: var(--fi-ink);
      font-weight: 700;
      text-align: center;
      cursor: pointer;
      transition: all 0.2s ease;
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
    }

    .drink-type-tab i {
      font-size: 1.5rem;
    }

    .drink-type-tab:hover {
      border-color: var(--fi-red);
      transform: translateY(-2px);
    }

    .drink-type-tab.active {
      background: var(--fi-red);
      color: #fff;
      border-color: var(--fi-red);
      box-shadow: 0 6px 18px rgba(148, 26, 26, 0.28);
    }

    /* Option Chips */
    .option-card {
      border: 1.5px solid var(--fi-card-border);
      border-radius: 14px;
      padding: 12px;
      cursor: pointer;
      background: #ffffff;
      transition: all 0.2s ease;
      position: relative;
    }

    .option-card:hover {
      border-color: var(--fi-red);
      background-color: rgba(148, 26, 26, 0.03);
    }

    .option-card.selected {
      border-color: var(--fi-red);
      background-color: rgba(148, 26, 26, 0.06);
    }

    .option-card.selected::after {
      content: "✓";
      position: absolute;
      top: 6px;
      right: 8px;
      width: 20px;
      height: 20px;
      border-radius: 50%;
      background: var(--fi-red);
      color: #fff;
      font-size: 0.72rem;
      font-weight: bold;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .addon-chip {
      border: 1.5px solid var(--fi-card-border);
      border-radius: 50rem;
      padding: 8px 16px;
      cursor: pointer;
      font-size: 0.85rem;
      font-weight: 600;
      background: #fff;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.2s;
    }

    .addon-chip.selected {
      background-color: var(--fi-red);
      color: #fff;
      border-color: var(--fi-red);
    }

    /* Summary Bar */
    .summary-spec-badge {
      display: inline-block;
      background: rgba(255, 255, 255, 0.12);
      border-radius: 8px;
      padding: 4px 10px;
      font-size: 0.75rem;
      margin: 2px;
    }

    /* Cart Offcanvas */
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
  </style>
</head>
<body>

  <!-- Studio Navbar -->
  <nav class="studio-navbar">
    <div class="container d-flex justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-3">
        <a href="index.php" class="btn btn-sm btn-outline-dark rounded-pill px-3 d-inline-flex align-items-center gap-1">
          <i class="bi bi-arrow-left"></i> <span>Back to Menu</span>
        </a>
        <div class="d-none d-md-flex align-items-center gap-2">
          <div class="brand-logo-badge">
            <i class="bi bi-cup-hot-fill"></i>
          </div>
          <div>
            <strong class="d-block text-dark h6 mb-0">ZOVIO Brew &amp; Beverage Studio</strong>
            <small class="text-muted" style="font-size: 0.75rem;">Craft Your Own Custom Drink Live</small>
          </div>
        </div>
      </div>

      <div class="d-flex align-items-center gap-2">
        <!-- Theme Toggle -->
        <button id="themeToggleBtn" class="theme-toggle-btn" title="Toggle Dark/Light Mode" aria-label="Toggle Theme">
          <i id="themeToggleIcon" class="bi bi-moon-stars-fill"></i>
        </button>

        <!-- Cart Button -->
        <button class="btn btn-sm btn-light border position-relative rounded-circle p-2" data-bs-toggle="offcanvas" data-bs-target="#cartOffcanvas" aria-label="Cart">
          <i class="bi bi-cart3 fs-6"></i>
          <span id="cartCountBadge" class="position-absolute top-0 start-100 translate-middle badge rounded-pill" style="background-color: var(--fi-red);">0</span>
        </button>
      </div>
    </div>
  </nav>

  <div class="container py-4">
    <!-- Header Banner -->
    <div class="text-center mb-4">
     
      <h2 class="fw-bold mt-2 mb-1" style="font-family: 'Bebas Neue', sans-serif; font-size: 2.8rem; letter-spacing: 1px;">
         Order &amp; Make Your Own Drink Live
      </h2>
    
    </div>

    <!-- Main Studio Row -->
    <div class="row g-4">
      
      <!-- Left Column: Live Visual Screen & Live Summary -->
      <div class="col-lg-5">
        <div class="studio-screen-card">
          <div class="video-viewport">
            <div class="live-badge">
              <span class="pulse-dot"></span> LIVE CRAFTING
            </div>
            <!-- Video Loop Background -->
            <video autoplay loop muted playsinline id="studioBgVideo">
              <source src="https://assets.mixkit.co/videos/preview/mixkit-barista-pouring-coffee-into-a-cup-40840-large.mp4" type="video/mp4">
            </video>

            <div class="live-drink-overlay">
              <img id="liveDrinkImage" 
                   src="https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=400&q=80" 
                   alt="Drink Preview" 
                   class="drink-preview-img mb-3">
              <h4 class="fw-bold mb-1 text-white" id="liveDrinkTitle">Custom Caramel Latte</h4>
              <div id="liveDrinkSubtitle" class="text-white-50 small mb-2">Artisan Espresso &bull; Dairy Milk &bull; Iced</div>
            </div>
          </div>

          <!-- Live Recipe Ingredients & Price Box -->
          <div class="p-4" style="background: #16191f; border-top: 1px solid rgba(255,255,255,0.08);">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <div>
                <span class="text-white-50 small d-block">Real-time Calculated Price</span>
                <h3 class="fw-bold mb-0 text-white" id="liveDisplayPrice" style="color: #ff9800 !important;">Rs. 380</h3>
              </div>
              <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-2 rounded-pill small">
                <i class="bi bi-patch-check-fill me-1"></i> Freshly Handcrafted
              </span>
            </div>

            <!-- Specs Chips -->
            <div class="mb-3" id="liveSpecsBox">
              <span class="summary-spec-badge" id="specCategory">Category: Coffee</span>
              <span class="summary-spec-badge" id="specMilk">Milk: Dairy</span>
              <span class="summary-spec-badge" id="specTemp">Temp: Iced</span>
              <span class="summary-spec-badge" id="specSugar">Sugar: 50%</span>
              <span class="summary-spec-badge" id="specSyrups">Syrup: None</span>
              <span class="summary-spec-badge" id="specToppings">Toppings: None</span>
            </div>

            <!-- Big Add to Cart Button -->
            <button type="button" id="addCustomDrinkBtn" class="btn btn-red w-100 py-3 rounded-pill fw-bold fs-6 shadow-lg d-flex align-items-center justify-content-center gap-2">
              <i class="bi bi-cart-plus-fill fs-5"></i>
              <span>Add Custom Brew to Cart</span>
            </button>
            <div class="text-center text-white-50 small mt-2" style="font-size: 0.75rem;">
              <i class="bi bi-shield-check me-1"></i> Added to your persistent cart. Ready for delivery or pick-up.
            </div>
          </div>
        </div>
      </div>

      <!-- Right Column: Interactive Step-by-Step Customizer Form -->
      <div class="col-lg-7">
        <div class="card card-custom p-4 p-md-5">

          <!-- Step 1: Select Main Drink Category -->
          <div class="mb-4">
            <label class="form-label fw-bold text-dark d-flex align-items-center gap-2 mb-3">
              <span class="badge bg-danger rounded-circle p-2" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;">1</span>
              <span>Select Beverage Type:</span>
            </label>
            <div class="d-flex flex-wrap gap-2">
              <div class="drink-type-tab active" data-category="coffee">
                <i class="bi bi-cup-hot"></i>
                <span>Artisan Coffee</span>
              </div>
              <div class="drink-type-tab" data-category="smoothie">
                <i class="bi bi-cup-straw"></i>
                <span>Smoothie / Shake</span>
              </div>
              <div class="drink-type-tab" data-category="juice">
                <i class="bi bi-droplet-half"></i>
                <span>Fresh Juice</span>
              </div>
              <div class="drink-type-tab" data-category="tea">
                <i class="bi bi-flower1"></i>
                <span>Chai &amp; Tea</span>
              </div>
            </div>
          </div>

          <hr class="my-4">

          <!-- Step 2: Choose Specific Blend / Flavor -->
          <div class="mb-4">
            <label class="form-label fw-bold text-dark d-flex align-items-center gap-2 mb-2">
              <span class="badge bg-danger rounded-circle p-2" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;">2</span>
              <span>Choose Drink Style &amp; Base Flavor:</span>
            </label>
            <div class="row g-2" id="blendOptionsGrid">
              <!-- Dynamically populated based on category -->
            </div>
          </div>

          <hr class="my-4">

          <!-- Step 3: Choose Milk / Base Liquid -->
          <div class="mb-4" id="milkStepContainer">
            <label class="form-label fw-bold text-dark d-flex align-items-center gap-2 mb-2">
              <span class="badge bg-danger rounded-circle p-2" style="width:24px;height:24px;display:flex;align-items:center;justify-content:center;">3</span>
              <span>Choose Milk / Base Liquid:</span>
            </label>
            <div class="row g-2" id="milkOptionsGrid">
              <div class="col-6 col-md-4">
                <div class="option-card selected" data-type="milk" data-name="Full Cream Dairy" data-price="0">
                  <strong class="d-block small text-dark">Fresh Dairy Milk</strong>
                  <span class="text-muted small">Standard (+Rs. 0)</span>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="option-card" data-type="milk" data-name="Low-Fat Skimmed" data-price="0">
                  <strong class="d-block small text-dark">Skimmed Milk</strong>
                  <span class="text-muted small">Light (+Rs. 0)</span>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="option-card" data-type="milk" data-name="Almond Milk" data-price="80">
                  <strong class="d-block small text-dark">Almond Milk</strong>
                  <span class="text-danger small fw-semibold">+Rs. 80</span>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="option-card" data-type="milk" data-name="Oat Milk" data-price="90">
                  <strong class="d-block small text-dark">Creamy Oat Milk</strong>
                  <span class="text-danger small fw-semibold">+Rs. 90</span>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="option-card" data-type="milk" data-name="Coconut Milk" data-price="90">
                  <strong class="d-block small text-dark">Coconut Milk</strong>
                  <span class="text-danger small fw-semibold">+Rs. 90</span>
                </div>
              </div>
              <div class="col-6 col-md-4">
                <div class="option-card" data-type="milk" data-name="Condensed Sweet Milk" data-price="50">
                  <strong class="d-block small text-dark">Condensed Milk</strong>
                  <span class="text-danger small fw-semibold">+Rs. 50</span>
                </div>
              </div>
            </div>
          </div>

          <hr class="my-4">

          <!-- Step 4: Temperature & Sweetness -->
          <div class="mb-4">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label fw-bold text-dark mb-2">Temperature &amp; Style:</label>
                <div class="d-flex flex-column gap-2" id="tempOptions">
                  <div class="option-card selected" data-type="temp" data-name="Chilled Over Ice" data-price="0">
                    <strong class="small text-dark"> Chilled on the Rocks</strong>
                  </div>
                  <div class="option-card" data-type="temp" data-name="Hot Steaming " data-price="0">
                    <strong class="small text-dark">Hot &amp; Steaming</strong>
                  </div>
                  <div class="option-card" data-type="temp" data-name="Blended Frappe" data-price="40">
                    <strong class="small text-dark">Blended Ice Frappe (+Rs. 40)</strong>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <label class="form-label fw-bold text-dark mb-2">Sweetness Level:</label>
                <div class="d-flex flex-column gap-2" id="sugarOptions">
                  <div class="option-card selected" data-type="sugar" data-name="Standard (50%)">
                    <strong class="small text-dark">Normal Sweetness (50%)</strong>
                  </div>
                  <div class="option-card" data-type="sugar" data-name="Less Sweet (25%)">
                    <strong class="small text-dark">Mild / Less Sweet (25%)</strong>
                  </div>
                  <div class="option-card" data-type="sugar" data-name="Sugar Free (0%)">
                    <strong class="small text-dark">Zero Sugar (0%)</strong>
                  </div>
                  <div class="option-card" data-type="sugar" data-name="Extra Sweet (100%)">
                    <strong class="small text-dark">Sweet Tooth (100%)</strong>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <hr class="my-4">

          <!-- Step 5: Flavor Syrups (+Rs. 60) -->
          <div class="mb-4">
            <label class="form-label fw-bold text-dark mb-2">
              Artisan Syrups &amp; Drizzles <span class="badge bg-light text-muted fw-normal ms-1">+Rs. 60 each</span>:
            </label>
            <div class="d-flex flex-wrap gap-2" id="syrupChips">
              <span class="addon-chip" data-name="Vanilla Syrup" data-price="60"><i class="bi bi-plus"></i> French Vanilla</span>
              <span class="addon-chip selected" data-name="Salted Caramel" data-price="60"><i class="bi bi-check2"></i> Salted Caramel</span>
              <span class="addon-chip" data-name="Hazelnut" data-price="60"><i class="bi bi-plus"></i> Roasted Hazelnut</span>
              <span class="addon-chip" data-name="Dark Mocha Chocolate" data-price="60"><i class="bi bi-plus"></i> Dark Mocha</span>
              <span class="addon-chip" data-name="Irish Cream" data-price="60"><i class="bi bi-plus"></i> Irish Cream</span>
              <span class="addon-chip" data-name="Fresh Mint" data-price="50"><i class="bi bi-plus"></i> Fresh Mint Shot</span>
            </div>
          </div>

          <hr class="my-4">

          <!-- Step 6: Premium Toppings (+Rs. 50-70) -->
          <div class="mb-4">
            <label class="form-label fw-bold text-dark mb-2">
              Signature Toppings:
            </label>
            <div class="d-flex flex-wrap gap-2" id="toppingChips">
              <span class="addon-chip selected" data-name="Whipped Cream" data-price="70"><i class="bi bi-check2"></i> Whipped Cream (+Rs. 70)</span>
              <span class="addon-chip" data-name="Cocoa Dust" data-price="40"><i class="bi bi-plus"></i> Cocoa Dust (+Rs. 40)</span>
              <span class="addon-chip" data-name="Caramel Drizzle" data-price="50"><i class="bi bi-plus"></i> Caramel Drizzle (+Rs. 50)</span>
              <span class="addon-chip" data-name="Crushed Oreo" data-price="60"><i class="bi bi-plus"></i> Crushed Oreos (+Rs. 60)</span>
              <span class="addon-chip" data-name="Boba Pearls" data-price="90"><i class="bi bi-plus"></i> Boba Pearls (+Rs. 90)</span>
            </div>
          </div>

          <!-- Step 7: Barista Notes -->
          <div class="mb-4">
            <label class="form-label small fw-semibold text-dark">Special Barista Instructions (Optional):</label>
            <input type="text" id="baristaNotes" class="form-control rounded-3" placeholder="e.g. Extra hot milk, double shot espresso, less ice...">
          </div>

          <button type="button" id="addCustomDrinkBtn2" class="btn btn-red w-100 py-3 rounded-pill fw-bold fs-6">
            <i class="bi bi-bag-plus-fill me-1"></i> Add My Custom Drink to Cart
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Cart Offcanvas -->
  <div class="offcanvas offcanvas-end" tabindex="-1" id="cartOffcanvas">
    <div class="offcanvas-header border-bottom">
      <h5 class="offcanvas-title fw-bold">Your Food Cart</h5>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column" id="cartBody"></div>
  </div>

  <!-- Bootstrap 5 JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <?php include 'includes/zovio-ai-widget.php'; ?>

  <script>
    // Dynamic Database Blends for Live Switching
    const DB_BLENDS = <?= json_encode($db_blends) ?>;

    const BEVERAGE_DATA = {
      coffee: {
        title: "Artisan Coffee",
        video: "https://assets.mixkit.co/videos/preview/mixkit-barista-pouring-coffee-into-a-cup-40840-large.mp4",
        blends: (DB_BLENDS.coffee && DB_BLENDS.coffee.length > 0) ? DB_BLENDS.coffee : [
          { name: "Caramel Macchiato", price: 380, img: "https://images.unsplash.com/photo-1514432324607-a09d9b4aefdd?auto=format&fit=crop&w=400&q=80", desc: "Rich espresso with vanilla & thick caramel" }
        ],
        hasMilk: true
      },
      smoothie: {
        title: "Smoothies & Shakes",
        video: "https://assets.mixkit.co/videos/preview/mixkit-pouring-milkshake-in-a-glass-41619-large.mp4",
        blends: (DB_BLENDS.smoothie && DB_BLENDS.smoothie.length > 0) ? DB_BLENDS.smoothie : [
          { name: "Belgian Chocolate Shake", price: 420, img: "https://images.unsplash.com/photo-1572490122747-3968b75cc699?auto=format&fit=crop&w=400&q=80", desc: "Decadent melted chocolate with vanilla cream" }
        ],
        hasMilk: true
      },
      juice: {
        title: "Fresh Juices & Mocktails",
        video: "https://assets.mixkit.co/videos/preview/mixkit-pouring-orange-juice-into-a-glass-41680-large.mp4",
        blends: (DB_BLENDS.juice && DB_BLENDS.juice.length > 0) ? DB_BLENDS.juice : [
          { name: "Fresh Mint Lemonade", price: 280, img: "https://images.unsplash.com/photo-1513558161293-cdaf765ed2fd?auto=format&fit=crop&w=400&q=80", desc: "Crushed mint leaves with fresh lime & black salt" }
        ],
        hasMilk: false
      },
      tea: {
        title: "Chai & Artisan Teas",
        video: "https://assets.mixkit.co/videos/preview/mixkit-pouring-tea-from-a-teapot-41682-large.mp4",
        blends: (DB_BLENDS.tea && DB_BLENDS.tea.length > 0) ? DB_BLENDS.tea : [
          { name: "Royal Karak Chai", price: 160, img: "https://images.unsplash.com/photo-1576092768241-dec231879fc3?auto=format&fit=crop&w=400&q=80", desc: "Strong slow-cooked tea with cardamom & condensed milk" }
        ],
        hasMilk: true
      }
    };

    // State Tracking
    let currentCategory = 'coffee';
    let currentBlend = BEVERAGE_DATA.coffee.blends[0];
    let selectedMilk = { name: "Full Cream Dairy", price: 0 };
    let selectedTemp = { name: "Chilled Over Ice ", price: 0 };
    let selectedSugar = "Standard (50%)";
    let selectedSyrups = [{ name: "Salted Caramel", price: 60 }];
    let selectedToppings = [{ name: "Whipped Cream", price: 70 }];

    // Render Blends for current category
    function renderBlends(catKey) {
      const data = BEVERAGE_DATA[catKey];
      const grid = document.getElementById('blendOptionsGrid');
      grid.innerHTML = data.blends.map((b, idx) => `
        <div class="col-md-6">
          <div class="option-card ${idx === 0 ? 'selected' : ''}" data-idx="${idx}">
            <div class="d-flex align-items-center gap-2">
              <img src="${b.img}" style="width: 48px; height: 48px; border-radius: 10px; object-fit: cover;" onerror="this.src='https://via.placeholder.com/50?text=Drink'">
              <div>
                <strong class="d-block small text-dark">${b.name}</strong>
                <span class="text-danger fw-bold small">Rs. ${b.price}</span>
              </div>
            </div>
            <p class="text-muted mb-0 mt-1" style="font-size: 0.72rem;">${b.desc}</p>
          </div>
        </div>
      `).join('');

      currentBlend = data.blends[0];

      // Update video & milk visibility
      const vid = document.getElementById('studioBgVideo');
      if (vid && data.video) {
        vid.src = data.video;
        vid.load();
        vid.play().catch(() => {});
      }

      document.getElementById('milkStepContainer').style.display = data.hasMilk ? 'block' : 'none';
      if (!data.hasMilk) {
        selectedMilk = { name: "Pure Water/Juice Base", price: 0 };
      } else {
        selectedMilk = { name: "Full Cream Dairy", price: 0 };
      }

      // Bind click events on blend cards
      grid.querySelectorAll('.option-card').forEach(card => {
        card.addEventListener('click', function() {
          grid.querySelectorAll('.option-card').forEach(c => c.classList.remove('selected'));
          this.classList.add('selected');
          const idx = parseInt(this.getAttribute('data-idx'));
          currentBlend = data.blends[idx];
          updateLiveStudio();
        });
      });

      updateLiveStudio();
    }

    // Category Tabs Switching
    document.querySelectorAll('.drink-type-tab').forEach(tab => {
      tab.addEventListener('click', function() {
        document.querySelectorAll('.drink-type-tab').forEach(t => t.classList.remove('active'));
        this.classList.add('active');
        currentCategory = this.getAttribute('data-category');
        renderBlends(currentCategory);
      });
    });

    // Milk selection
    document.querySelectorAll('#milkOptionsGrid .option-card').forEach(card => {
      card.addEventListener('click', function() {
        document.querySelectorAll('#milkOptionsGrid .option-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        selectedMilk = {
          name: this.getAttribute('data-name'),
          price: parseInt(this.getAttribute('data-price') || 0)
        };
        updateLiveStudio();
      });
    });

    // Temperature selection
    document.querySelectorAll('#tempOptions .option-card').forEach(card => {
      card.addEventListener('click', function() {
        document.querySelectorAll('#tempOptions .option-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        selectedTemp = {
          name: this.getAttribute('data-name'),
          price: parseInt(this.getAttribute('data-price') || 0)
        };
        updateLiveStudio();
      });
    });

    // Sugar selection
    document.querySelectorAll('#sugarOptions .option-card').forEach(card => {
      card.addEventListener('click', function() {
        document.querySelectorAll('#sugarOptions .option-card').forEach(c => c.classList.remove('selected'));
        this.classList.add('selected');
        selectedSugar = this.getAttribute('data-name');
        updateLiveStudio();
      });
    });

    // Syrups Multi-selection
    document.querySelectorAll('#syrupChips .addon-chip').forEach(chip => {
      chip.addEventListener('click', function() {
        this.classList.toggle('selected');
        const icon = this.querySelector('i');
        if (this.classList.contains('selected')) {
          icon.className = 'bi bi-check2';
        } else {
          icon.className = 'bi bi-plus';
        }
        recalculateAddons();
      });
    });

    // Toppings Multi-selection
    document.querySelectorAll('#toppingChips .addon-chip').forEach(chip => {
      chip.addEventListener('click', function() {
        this.classList.toggle('selected');
        const icon = this.querySelector('i');
        if (this.classList.contains('selected')) {
          icon.className = 'bi bi-check2';
        } else {
          icon.className = 'bi bi-plus';
        }
        recalculateAddons();
      });
    });

    function recalculateAddons() {
      selectedSyrups = [];
      document.querySelectorAll('#syrupChips .addon-chip.selected').forEach(c => {
        selectedSyrups.push({
          name: c.getAttribute('data-name'),
          price: parseInt(c.getAttribute('data-price') || 60)
        });
      });

      selectedToppings = [];
      document.querySelectorAll('#toppingChips .addon-chip.selected').forEach(c => {
        selectedToppings.push({
          name: c.getAttribute('data-name'),
          price: parseInt(c.getAttribute('data-price') || 70)
        });
      });

      updateLiveStudio();
    }

    // Update Live Studio Preview & Calculation
    function updateLiveStudio() {
      if (!currentBlend) return;

      document.getElementById('liveDrinkImage').src = currentBlend.img;
      document.getElementById('liveDrinkTitle').textContent = currentBlend.name;
      document.getElementById('liveDrinkSubtitle').textContent = `${BEVERAGE_DATA[currentCategory].title} • ${selectedMilk.name} • ${selectedTemp.name}`;

      // Calculate Price
      let total = currentBlend.price + selectedMilk.price + selectedTemp.price;
      selectedSyrups.forEach(s => total += s.price);
      selectedToppings.forEach(t => total += t.price);

      document.getElementById('liveDisplayPrice').textContent = `Rs. ${total}`;

      // Update Spec Badges
      document.getElementById('specCategory').textContent = `Category: ${BEVERAGE_DATA[currentCategory].title}`;
      document.getElementById('specMilk').textContent = `Base/Milk: ${selectedMilk.name}`;
      document.getElementById('specTemp').textContent = `Style: ${selectedTemp.name}`;
      document.getElementById('specSugar').textContent = `Sweetness: ${selectedSugar}`;
      document.getElementById('specSyrups').textContent = selectedSyrups.length ? `Syrup: ${selectedSyrups.map(s => s.name).join(', ')}` : 'Syrup: None';
      document.getElementById('specToppings').textContent = selectedToppings.length ? `Toppings: ${selectedToppings.map(t => t.name).join(', ')}` : 'Toppings: None';
    }

    // Add to Cart
    function addCustomDrinkToCart() {
      let total = currentBlend.price + selectedMilk.price + selectedTemp.price;
      selectedSyrups.forEach(s => total += s.price);
      selectedToppings.forEach(t => total += t.price);

      const notes = document.getElementById('baristaNotes').value.trim();
      let customSpecs = [selectedMilk.name, selectedTemp.name, selectedSugar];
      if (selectedSyrups.length) customSpecs.push(selectedSyrups.map(s => s.name).join('+'));
      if (selectedToppings.length) customSpecs.push(selectedToppings.map(t => t.name).join('+'));
      if (notes) customSpecs.push(notes);

      const fullName = `${currentBlend.name} (${customSpecs.join(', ')})`;

      const customItem = {
        id: 'custom_' + Date.now(),
        name: fullName,
        price: total,
        img: currentBlend.img,
        qty: 1,
        is_custom: true
      };

      // Add to global cart
      addToCart(customItem);
    }

    document.getElementById('addCustomDrinkBtn').addEventListener('click', addCustomDrinkToCart);
    document.getElementById('addCustomDrinkBtn2').addEventListener('click', addCustomDrinkToCart);

    // Initial render
    renderBlends('coffee');

    // Cart Logic for Studio
    const IS_USER_LOGGED_IN = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    let cart = [];
    try {
      const savedCart = localStorage.getItem('foods_inn_cart');
      if (savedCart) cart = JSON.parse(savedCart);
    } catch(e) { cart = []; }

    function addToCart(product) {
      const found = cart.find(i => i.name === product.name);
      if (found) {
        found.qty += 1;
      } else {
        cart.push({ ...product, qty: 1 });
      }
      updateCartUI();

      // Open Cart Offcanvas automatically
      const cartEl = document.getElementById('cartOffcanvas');
      const bsOffcanvas = bootstrap.Offcanvas.getInstance(cartEl) || new bootstrap.Offcanvas(cartEl);
      bsOffcanvas.show();
    }

    function changeQty(idx, delta) {
      cart[idx].qty += delta;
      if (cart[idx].qty <= 0) cart.splice(idx, 1);
      updateCartUI();
    }

    function updateCartUI() {
      try {
        localStorage.setItem('foods_inn_cart', JSON.stringify(cart));
      } catch (e) {}

      const totalQty = cart.reduce((s, i) => s + i.qty, 0);
      const totalPrice = cart.reduce((s, i) => s + i.price * i.qty, 0);
      const badge = document.getElementById("cartCountBadge");
      if (badge) badge.textContent = totalQty;

      const cartBody = document.getElementById("cartBody");
      if (!cartBody) return;

      if (cart.length === 0) {
        cartBody.innerHTML = `
          <div class="text-center my-auto py-5">
            <i class="bi bi-bag-x fs-1 text-muted d-block mb-3"></i>
            <h6 class="fw-bold">Your cart is empty</h6>
            <p class="text-muted small">Craft your custom beverage to get started.</p>
          </div>
        `;
        return;
      }

      cartBody.innerHTML = `
        <div class="flex-grow-1 overflow-auto pe-1">
          ${cart.map((item, idx) => `
            <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
              <div class="d-flex align-items-center gap-2">
                <img src="${item.img}" style="width: 48px; height: 48px; border-radius: 8px; object-fit: cover;" onerror="this.src='https://via.placeholder.com/50?text=Drink'">
                <div>
                  <strong class="d-block small text-dark">${item.name}</strong>
                  <span class="text-muted small">Rs. ${item.price.toLocaleString()}</span>
                </div>
              </div>
              <div class="d-flex align-items-center gap-2">
                <button class="cart-qty-btn" onclick="changeQty(${idx}, -1)">-</button>
                <span class="small fw-bold px-1">${item.qty}</span>
                <button class="cart-qty-btn" onclick="changeQty(${idx}, 1)">+</button>
              </div>
            </div>
          `).join("")}
        </div>
        <div class="border-top pt-3 mt-3">
          <div class="d-flex justify-content-between fw-bold mb-3">
            <span>Subtotal</span>
            <span style="color: var(--fi-red);">Rs. ${totalPrice.toLocaleString()}</span>
          </div>
          ${IS_USER_LOGGED_IN ? `
            <a href="checkout.php" class="btn btn-red w-100 rounded-pill py-2 fw-semibold text-center text-decoration-none d-block shadow-sm">
              Proceed to Checkout <i class="bi bi-arrow-right ms-1"></i>
            </a>
          ` : `
            <a href="login.php?redirect=checkout.php&reason=login_required" class="btn btn-red w-100 rounded-pill py-2 fw-semibold text-center text-decoration-none d-block shadow-sm">
              <i class="bi bi-box-arrow-in-right me-1"></i> Sign In to Proceed
            </a>
            <div class="text-center small text-muted mt-2" style="font-size: 0.76rem;">
              <i class="bi bi-shield-lock text-danger me-1"></i> Sign in required to complete order. Cart is saved!
            </div>
          `}
        </div>
      `;
    }

    updateCartUI();
  </script>
</body>
</html>
