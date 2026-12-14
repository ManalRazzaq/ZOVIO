<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once 'config/db.php';

// Fetch active categories
$categories_stmt = $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY display_order ASC, id ASC");
$categories = $categories_stmt->fetchAll();

// Fetch active deals (max 2, not expired)
$deals = [];
try {
    $deals_stmt = $pdo->query("SELECT * FROM deals WHERE is_active = 1 AND (valid_until IS NULL OR valid_until > NOW()) ORDER BY display_order ASC LIMIT 2");
    $deals = $deals_stmt->fetchAll();
} catch (Exception $e) { $deals = []; }

// Fetch popular dishes (all available popular dishes)
$popular_stmt = $pdo->query("
    SELECT d.*, c.name AS category_name, c.slug AS category_slug 
    FROM dishes d 
    JOIN categories c ON d.category_id = c.id 
    WHERE d.is_available = 1 AND c.is_active = 1 AND d.is_popular = 1 
    ORDER BY d.id DESC
");
$popular_items = $popular_stmt->fetchAll();

// Fetch all available dishes
$dishes_stmt = $pdo->query("
    SELECT d.*, c.name AS category_name, c.slug AS category_slug 
    FROM dishes d 
    JOIN categories c ON d.category_id = c.id 
    WHERE d.is_available = 1 AND c.is_active = 1 
    ORDER BY d.id ASC
");
$all_dishes = $dishes_stmt->fetchAll();

// Group dishes by category_id
$dishes_by_category = [];
foreach ($all_dishes as $dish) {
    $dishes_by_category[$dish['category_id']][] = $dish;
}

// Fetch verified customer reviews for display
$user_reviews_stmt = $pdo->query("SELECT * FROM order_reviews ORDER BY id DESC LIMIT 6");
$customer_reviews = $user_reviews_stmt->fetchAll();
$total_review_count = (int)$pdo->query("SELECT COUNT(*) FROM order_reviews")->fetchColumn();
$overall_avg_rating = (float)$pdo->query("SELECT COALESCE(AVG(rating), 5.0) FROM order_reviews")->fetchColumn();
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
  
  <!-- Modern Google Fonts: Plus Jakarta Sans & Outfit -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,200..800&display=swap" rel="stylesheet">
      <link href="https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&display=swap" rel="stylesheet">


  <!-- ZOVIO Dark Mode CSS & JS + Enhanced Drawer/Cart -->
  <link rel="stylesheet" href="assets/css/dark-mode.css" />
  <link rel="stylesheet" href="assets/css/zovio-enhanced.css" />
  <script src="assets/js/theme-toggle.js"></script>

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
      /* font-family: 'Plus Jakarta Sans', sans-serif; */
       font-family: "Inter", sans-serif;

      background-color: var(--fi-cream);
      color: var(--fi-ink);
      scroll-behavior: smooth;
    }

    h1, h2, h3, h4, h5, h6, .brand-font {
       font-family: "Inter", sans-serif;
    }

    /* Top Announcement Bar */
    .top-announcement {
      background-color: var(--fi-red);
      color: #fff;
      font-size: 0.8rem;
      padding: 7px 0;
      font-weight: 500;
      letter-spacing: 0.3px;
    }

    /* Main Navbar */
    .main-navbar {
      background-color: #ffffff;
      border-bottom: 1px solid #ebe5df;
      height: 78px;
      z-index: 1030;
      box-shadow: 0 2px 14px rgba(0, 0, 0, 0.03);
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
      box-shadow: 0 4px 12px rgba(148, 26, 26, 0.25);
    }

    /* Hero Banner */
  
/* HERO SECTION */
.hero-wrapper {
    padding: 16px 0 20px;
}

.hero-rounded-box {
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 12px 35px rgba(0,0,0,0.10);
}

/* Carousel */
.hero-carousel {
    position: relative;
    overflow: hidden;
}

/* Smooth Fade Transition */
.hero-carousel .carousel-item {
    transition: opacity 1s ease-in-out;
}

/* Hero Image */
.hero-slide {
    height: 440px;
    background-size: cover;
    background-position: center;
    position: relative;
    overflow: hidden;
    transform: scale(1);
    display: flex;
    align-items: center;
}

/* Soft Red Cinematic Overlay for Crisp Readable Text */
.hero-slide::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
        95deg,
        rgba(20, 5, 6, 0.88) 0%,
        rgba(148, 26, 26, 0.72) 48%,
        rgba(148, 26, 26, 0.22) 100%
    );
    z-index: 1;
    pointer-events: none;
}

.hero-caption-wrap {
    position: relative;
    z-index: 3;
    max-width: 600px;
    padding: 0 56px;
    color: #ffffff;
}

.hero-kicker-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(229, 169, 59, 0.95);
    color: #1a1e21;
    font-size: 0.74rem;
    font-weight: 800;
    letter-spacing: 1.4px;
    text-transform: uppercase;
    padding: 6px 14px;
    border-radius: 999px;
    margin-bottom: 14px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.28);
}

.hero-slide-title {
    font-family: 'Bebas Neue', sans-serif;
    font-size: 3.7rem;
    line-height: 0.98;
    letter-spacing: 1.5px;
    color: #ffffff !important;
    text-shadow: 0 4px 18px rgba(0,0,0,0.45);
    margin-bottom: 12px;
}

.hero-slide-title span.gold-accent {
    color: #ffd54f;
}

.hero-slide-subtitle {
    font-size: 0.98rem;
    color: rgba(255, 255, 255, 0.9);
    line-height: 1.45;
    margin-bottom: 20px;
    max-width: 480px;
}

@media (max-width: 991.98px) {
    .main-navbar {
        height: auto !important;
        min-height: 64px;
        padding: 10px 0;
    }
    .main-navbar .container {
        gap: 8px;
        flex-wrap: wrap;
    }
    .brand-logo-center {
        position: static !important;
        transform: none !important;
    }
    .brand-logo-center strong {
        font-size: 1.45rem;
    }
    #currentOrderLabel {
        max-width: 115px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        display: inline-block;
        vertical-align: middle;
    }
}

@media (max-width: 767.98px) {
    .hero-wrapper {
        padding: 10px 0 14px;
    }
    .hero-rounded-box {
        border-radius: 16px;
    }
    .hero-slide {
        height: auto;
        min-height: 310px;
        padding: 28px 0;
    }
    .hero-caption-wrap {
        padding: 0 20px;
        max-width: 100%;
    }
    .hero-kicker-badge {
        font-size: 0.66rem;
        padding: 4px 10px;
        margin-bottom: 10px;
    }
    .hero-slide-title {
        font-size: 2.2rem;
        line-height: 1.05;
    }
    .hero-slide-subtitle {
        font-size: 0.88rem;
        margin-bottom: 14px;
    }
}

.hero-cta-btn {
    background: linear-gradient(135deg, #ffffff 0%, #fff4f4 100%);
    color: #941a1a !important;
    border: none;
    border-radius: 999px;
    padding: 11px 24px;
    font-weight: 800;
    font-size: 0.9rem;
    box-shadow: 0 8px 22px rgba(0, 0, 0, 0.28);
    transition: all 0.25s ease;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
}

.hero-cta-btn:hover {
    transform: translateY(-2px) scale(1.03);
    background: #ffd54f;
    color: #1a1e21 !important;
}

@media (max-width: 768px) {
    .hero-slide { height: 350px; }
    .hero-caption-wrap { padding: 0 24px; }
    .hero-slide-title { font-size: 2.35rem; }
    .hero-slide-subtitle { font-size: 0.85rem; }
}



/* Modern Indicators */
.hero-carousel .carousel-indicators {
    bottom: 18px;
    gap: 8px;
    align-items: center;
    z-index: 5;
}

.hero-carousel .carousel-indicators button {
    width: 9px;
    height: 9px;
    border-radius: 20px;
    border: none;
    background-color: rgba(255,255,255,0.65);
    opacity: 1;
    margin: 0;
    transition: all 0.4s ease;
}

.hero-carousel .carousel-indicators button.active {
    width: 32px;
    background-color: #fff;
    box-shadow: 0 0 10px rgba(255,255,255,0.5);
}

/* Navigation Arrows */
.hero-carousel .carousel-control-prev,
.hero-carousel .carousel-control-next {
    width: 46px;
    height: 46px;
    top: 50%;
    bottom: auto;
    transform: translateY(-50%);
    opacity: 1;
    z-index: 5;
}

.hero-carousel .carousel-control-prev {
    left: 20px;
}

.hero-carousel .carousel-control-next {
    right: 20px;
}

/* Arrow Circle */
.arrow-circle {
    width: 46px;
    height: 46px;
    display: flex;
    align-items: center;
    justify-content: center;

    background: rgba(255,255,255,0.92);
    color: #d71935;
    border-radius: 50%;

    font-size: 19px;
    box-shadow: 0 5px 18px rgba(0,0,0,0.18);

    transition: all 0.3s ease;
}

.carousel-control-prev:hover .arrow-circle,
.carousel-control-next:hover .arrow-circle {
    background: #d71935;
    color: white;
    transform: scale(1.12);
}

/* Mobile Responsive */
@media(max-width: 768px) {
    .hero-slide {
        height: 280px;
    }

    .hero-rounded-box {
        border-radius: 16px;
    }

    .hero-carousel .carousel-control-prev {
        left: 10px;
    }

    .hero-carousel .carousel-control-next {
        right: 10px;
    }

    .arrow-circle {
        width: 36px;
        height: 36px;
        font-size: 15px;
    }
}


    /* Category Strip with Images */
    .category-strip {
      background-color: var(--fi-red);
      position: sticky;
      top: 78px;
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

    /* Fade edges */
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

    /* Infinite scroll track */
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

    .category-scroll:hover .cat-track,
    .category-scroll.paused .cat-track {
      animation-play-state: paused;
    }

    @keyframes catInfiniteScroll {
      0%   { transform: translateX(0); }
      100% { transform: translateX(-50%); }
    }

    .category-scroll::-webkit-scrollbar { display: none; }

    .cat-pill {
      flex: 0 0 auto;
      min-width: 106px;
      height: 74px;
      background-color: rgba(255, 255, 255, 0.1);
      color: #ffffff;
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 16px;
      padding: 6px 10px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 6px;
      cursor: pointer;
      text-decoration: none;
      transition: all 0.22s ease;
    }

    .cat-pill .cat-img-thumb {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      object-fit: cover;
      border: 2px solid rgba(255, 255, 255, 0.6);
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.25);
      transition: transform 0.2s ease;
    }

    .cat-pill .cat-text {
      font-size: 0.7rem;
      font-weight: 600;
      letter-spacing: 0.4px;
      text-transform: uppercase;
      white-space: nowrap;
      line-height: 1;
    }

    .cat-pill:hover,
    .cat-pill.active {
      background-color: #ffffff;
      color: var(--fi-red);
      border-color: #ffffff;
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(0, 0, 0, 0.18);
    }

    .cat-pill:hover .cat-img-thumb,
    .cat-pill.active .cat-img-thumb {
      border-color: var(--fi-red);
      transform: scale(1.1);
    }

    /* ══════════════════════════════
       DEAL OF THE DAY
    ══════════════════════════════ */
    .deal-section-header { }

    .deal-flame-icon { font-size: 1.8rem; line-height: 1; }

    .deal-section-title {
      font-size: 1.9rem;
      font-weight: 800;
      color: var(--fi-ink);
       font-family: 'Bebas Neue', sans-serif;
    }

    .deal-section-sub {
      font-size: 0.8rem;
      color: #6c757d;
    }

    /* Card */
    .deal-card {
      position: relative;
      background: var(--deal-bg, #7f1d1d);
      border-radius: 24px;
      overflow: hidden;
      padding: 28px 24px;
      min-height: 220px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      transition: transform 0.3s cubic-bezier(0.22,1,0.36,1), box-shadow 0.3s;
      box-shadow: 0 8px 32px rgba(0,0,0,0.18);
    }

    .deal-card:hover {
      transform: translateY(-6px) scale(1.01);
      box-shadow: 0 20px 48px rgba(0,0,0,0.28);
    }

    /* Animated background blobs */
    .deal-blob {
      position: absolute;
      border-radius: 50%;
      background: rgba(255,255,255,0.05);
      animation: dealBlobFloat 6s ease-in-out infinite;
      pointer-events: none;
    }

    .deal-blob-1 {
      width: 180px; height: 180px;
      top: -60px; right: -40px;
      animation-delay: 0s;
    }

    .deal-blob-2 {
      width: 120px; height: 120px;
      bottom: -30px; left: 10%;
      animation-delay: 3s;
    }

    @keyframes dealBlobFloat {
      0%, 100% { transform: translateY(0) scale(1); }
      50%       { transform: translateY(-16px) scale(1.08); }
    }

    /* Badge */
    .deal-badge {
      position: absolute;
      top: 16px; left: 16px;
      background: var(--deal-acc, #fbbf24);
      z-index: 3;
      animation: dealBadgePulse 2.5s ease-in-out infinite;
      white-space: nowrap;
    color: #1a1e21;
    font-size: 0.74rem;
    font-weight: 800;
    letter-spacing: 1.4px;
    text-transform: uppercase;
    padding: 6px 14px;
    border-radius: 999px;
    margin-bottom: 16px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.28);
    }

    @keyframes dealBadgePulse {
      0%, 100% { box-shadow: 0 0 0 0 rgba(251,191,36,0.5); }
      50%       { box-shadow: 0 0 0 7px rgba(251,191,36,0); }
    }

    /* Inner layout */
    .deal-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      position: relative;
      z-index: 2;
      margin-top: 20px;
    }

    /* Text side */
    .deal-text { flex: 1; color: #fff; }

    .deal-title {
      font-size: 1.15rem;
      font-weight: 800;
      color: #fff;
      line-height: 1.2;
      margin-bottom: 4px;
      margin-top: 4px;
      text-transform: uppercase;
      font-family: 'Inter', sans-serif;
    }

    .deal-subtitle {
      font-size: 0.78rem;
      color: var(--deal-acc, #fbbf24);
      font-weight: 500;
      margin-bottom: 4px;
    }

    .deal-desc {
      font-size: 0.75rem;
      color: rgba(255,255,255,0.65);
      margin-bottom: 10px;
      line-height: 1.4;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    /* Pricing */
    .deal-pricing {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 14px;
    }

    .deal-original {
      font-size: 0.82rem;
      color: rgba(255,255,255,0.45);
      text-decoration: line-through;
      font-weight: 500;
    }

    .deal-price {
      font-size: 1.5rem;
      font-weight: 800;
      color: var(--deal-acc, #fbbf24);
      font-family: 'Outfit', sans-serif;
      line-height: 1;
    }

    .deal-save-pill {
      background: rgba(255,255,255,0.15);
      color: #fff;
      font-size: 0.68rem;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 20px;
      border: 1px solid rgba(255,255,255,0.25);
    }

    /* Countdown Timer */
    .deal-timer-wrap {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 14px;
      flex-wrap: wrap;
    }

    .deal-timer-icon {
      color: var(--deal-acc, #fbbf24);
      font-size: 0.8rem;
      animation: timerPulse 1s ease-in-out infinite;
    }

    @keyframes timerPulse {
      0%, 100% { opacity: 1; }
      50%       { opacity: 0.4; }
    }

    .deal-timer-label {
      font-size: 0.72rem;
      color: rgba(255,255,255,0.6);
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .deal-timer-blocks {
      display: flex;
      align-items: center;
      gap: 4px;
    }

    .timer-block {
      display: flex;
      flex-direction: column;
      align-items: center;
      background: rgba(0,0,0,0.3);
      border: 1px solid rgba(255,255,255,0.1);
      border-radius: 8px;
      padding: 4px 8px;
      min-width: 40px;
    }

    .timer-num {
      font-size: 1rem;
      font-weight: 800;
      color: var(--deal-acc, #fbbf24);
      line-height: 1;
      font-family: 'Outfit', monospace;
    }

    .timer-unit {
      font-size: 0.55rem;
      color: rgba(255,255,255,0.5);
      text-transform: uppercase;
      letter-spacing: 0.5px;
    }

    .timer-sep {
      font-size: 1rem;
      font-weight: 800;
      color: rgba(255,255,255,0.4);
      margin-bottom: 10px;
    }

    /* CTA Button */
    .deal-cta-btn {      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: var(--deal-acc, #fbbf24);
      color: #1a1a1a;
      border: none;
      border-radius: 12px;
      padding: 10px 20px;
      font-size: 0.84rem;
      font-weight: 700;
      cursor: pointer;
      transition: all 0.2s;
      box-shadow: 0 4px 14px rgba(0,0,0,0.2);
    }

    .deal-cta-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0,0,0,0.3);
      filter: brightness(1.08);
    }

    .deal-cta-btn:active { transform: scale(0.97); }

    /* Image side */
    .deal-img-wrap {
      position: relative;
      flex-shrink: 0;
      width: 150px;
      height: 150px;
    }

    .deal-img {
      width: 150px;
      height: 150px;
      object-fit: cover;
      border-radius: 18px;
      position: relative;
      z-index: 2;
      animation: dealImgFloat 4s ease-in-out infinite;
      box-shadow: 0 12px 32px rgba(0,0,0,0.3);
    }

    @keyframes dealImgFloat {
      0%, 100% { transform: translateY(0) rotate(-2deg); }
      50%       { transform: translateY(-10px) rotate(2deg); }
    }

    .deal-img-glow {
      position: absolute;
      inset: 10px;
      background: var(--deal-acc, #fbbf24);
      opacity: 0.25;
      border-radius: 50%;
      filter: blur(20px);
      z-index: 1;
      animation: dealGlowPulse 4s ease-in-out infinite;
    }

    @keyframes dealGlowPulse {
      0%, 100% { opacity: 0.2; transform: scale(1); }
      50%       { opacity: 0.4; transform: scale(1.15); }
    }

    /* Dark mode */
    [data-theme="dark"] .deal-section-title { color: var(--fi-ink); }
    [data-theme="dark"] .deal-section-sub   { color: #94a3b8; }
    [data-theme="dark"] .deal-card {
      box-shadow: 0 8px 32px rgba(0,0,0,0.4);
    }

    /* Responsive */
    @media (max-width: 480px) {
      .deal-img-wrap { width: 110px; height: 110px; }
      .deal-img      { width: 110px; height: 110px; }
      .deal-title    { font-size: 1rem; }
      .deal-price    { font-size: 1.2rem; }
      .deal-card     { padding: 22px 16px; }
    }

    /* Search Bar */
    .search-bar-container {
      max-width: 600px;
      margin: 26px auto 14px;
    }

    .fi-search-box {
      background: #ffffff;
      border: 1.5px solid #e3ded8;
      border-radius: 999px;
      padding: 6px 10px 6px 20px;
      display: flex;
      align-items: center;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.04);
      transition: border-color 0.2s;
    }

    .fi-search-box:focus-within {
      border-color: var(--fi-red);
    }

    .fi-search-box input {
      border: none;
      outline: none;
      width: 100%;
      font-size: 0.92rem;
      background: transparent;
      color: var(--fi-ink);
    }

    .fi-search-submit {
      width: 38px;
      height: 38px;
      border-radius: 50%;
      border: none;
      background-color: var(--fi-red);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      transition: 0.2s;
    }

    .fi-search-submit:hover {
      background-color: var(--fi-red-dark);
    }

    /* Graphic Crimson Botanical Category Banner */
    .graphic-section-banner {
      position: relative;
      background: linear-gradient(135deg, #941a1a 0%, #751414 50%, #540c0c 100%);
      border-radius: 20px;
      padding: 34px 24px;
      margin: 36px 0 22px;
      text-align: center;
      overflow: hidden;
      box-shadow: 0 8px 24px rgba(148, 26, 26, 0.18);
      cursor: pointer;
      transition: transform 0.25s ease, box-shadow 0.25s ease;
    }

    .graphic-section-banner:hover {
      transform: translateY(-3px);
      box-shadow: 0 12px 32px rgba(148, 26, 26, 0.32);
    }

    .graphic-section-banner::after {
      content: "";
      position: absolute;
      inset: 0;
      background-image: radial-gradient(rgba(255, 255, 255, 0.12) 1px, transparent 1px);
      background-size: 18px 18px;
      pointer-events: none;
    }

    .graphic-section-banner h2 {
      position: relative;
      z-index: 2;
      font-family: 'Bebas Neue', sans-serif;
      color: #ffffff;
      letter-spacing: 2px;
      font-size: 3.5rem;
      font-weight: 800;
      margin: 0;
      text-shadow: 0 2px 10px rgba(0, 0, 0, 0.3);
    }

    .graphic-section-banner p {
      position: relative;
      z-index: 2;
      color: #ffd8d8;
      font-size: 0.9rem;
      margin: 5px 0 0;
    }

    .leaf-decor-left,
    .leaf-decor-right {
      position: absolute;
      top: 50%;
      transform: translateY(-50%);
      width: 140px;
      height: 140px;
      opacity: 0.4;
      pointer-events: none;
      z-index: 1;
    }

    .leaf-decor-left { left: -14px; }
    .leaf-decor-right { right: -14px; transform: translateY(-50%) scaleX(-1); }

    /* Horizontal Menu Card */
    .menu-item-card {
      background: #ffffff;
      border: 1px solid var(--fi-card-border);
      border-radius: 18px;
      padding: 16px;
      height: 100%;
      display: flex;
      justify-content: space-between;
      gap: 16px;
      transition: all 0.22s ease;
    }
    .menu-item-card h5 {
            font-family: 'Bebas Neue', sans-serif;

    }

    .menu-item-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 24px rgba(0, 0, 0, 0.07);
      border-color: #dfd7cf;
    }

    .menu-thumb-box {
      position: relative;
      width: 130px;
      height: 130px;
      flex-shrink: 0;
      border-radius: 14px;
      overflow: hidden;
      background-color: #f5f2ed;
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
      bottom: 8px;
      right: 8px;
      width: 36px;
      height: 36px;
      border-radius: 50%;
      background-color: var(--fi-red);
      color: #fff;
      border: 2px solid #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.25rem;
      font-weight: 700;
      transition: all 0.2s ease;
      box-shadow: 0 4px 10px rgba(148, 26, 26, 0.35);
    }

    .add-plus-btn:hover {
      background-color: var(--fi-red-dark);
      transform: scale(1.1);
    }

    /* Popular Card */
    .popular-card {
      background: #ffffff;
      border: 1px solid var(--fi-card-border);
      border-radius: 18px;
      
      overflow: hidden;
      height: 100%;
      transition: all 0.22s ease;
    }

    .popular-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 24px rgba(0, 0, 0, 0.07);
    }
    .popular-card h6 {
            font-family: 'Bebas Neue', sans-serif;
              font-size: 20px;
              font-weight: 500;
    }

    .popular-img {
      position: relative;
      height: 170px;
    }

    .popular-img img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }

    /* Floating WhatsApp */
    .whatsapp-float {
      position: fixed;
      bottom: 24px;
      right: 24px;
      width: 54px;
      height: 54px;
      border-radius: 50%;
      background-color: #25d366;
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.22);
      z-index: 1040;
      text-decoration: none;
      transition: transform 0.2s;
    }

    .whatsapp-float:hover {
      transform: scale(1.08);
      color: #fff;
    }


.zovio-footer {
    background-color: #1b1f24;
    border-top: 1px solid #343a40;
}

.footer-info {
    color: #9caec5;
    font-size: 16px;
    margin-bottom: 12px;
    line-height: 1.7;
}

.footer-info i {
    color: #ff304f;
}

.social-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 45px;
    height: 45px;
    border: 1px solid #46515e;
    border-radius: 50%;
    color: white;
    text-decoration: none;
    margin-left: 8px;
    transition: 0.3s;
}

.social-icon:hover {
    background-color: #ff304f;
    border-color: #ff304f;
    color: white;
}

.copyright {
    border-top: 1px solid #343a40;
    color: #9caec5;
    font-size: 14px;
}

  </style>
</head>
<body>

  <!-- Top Announcement -->
  <div class="top-announcement text-center">
    <div class="container d-flex justify-content-between align-items-center">
      <span class="d-none d-md-inline"><i class="bi bi-clock me-1"></i> Opening Hours: 12:00 PM – 01:00 AM</span>
      <span class="mx-auto">Free Delivery on Orders Over Rs. 1,500 &bull; All Prices Exclusive of GST</span>
      <span class="text-white small d-none d-md-inline">
        <i class="bi bi-telephone-fill me-1"></i> (021) 38899998
      </span>
    </div>
  </div>

  <!-- Navbar with Centered Logo -->
  <nav class="navbar main-navbar sticky-top">
    <div class="container position-relative d-flex align-items-center justify-content-between">
      <!-- Left Info -->
      <div class="d-flex align-items-center gap-2">
        <button class="btn btn-sm btn-light border rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#orderTypeModal">
          <i class="bi bi-geo-alt-fill text-danger me-1"></i>
          <span id="currentOrderLabel" class="small fw-semibold">Select Location</span>
        </button>
        <!-- <a href="make-beverage.php" class="btn btn-sm btn-outline-danger rounded-pill px-3 d-none d-lg-inline-flex align-items-center gap-1 text-decoration-none">
          <i class="bi bi-cup-hot-fill"></i> <span>Live Coffee Bar</span>
        </a> -->
        <!-- <a href="reservations.php" class="btn btn-sm btn-red rounded-pill px-3 d-none d-md-inline-flex align-items-center small text-decoration-none">
          <i class="bi bi-calendar2-check me-1"></i> Book Table
        </a> -->
      </div>

      <!-- Exact Center Logo -->
      <a href="index.php" class="brand-logo-center position-absolute start-50 translate-middle-x">
        <strong>ZOVIO</strong>
        <small>Dine &amp; Delivery</small>
      </a>

      <!-- Right Actions -->
      <div class="d-flex align-items-center gap-2">
        <?php if (isset($_SESSION['user_id'])): ?>
          <div class="dropdown d-none d-sm-inline-block">
            <button class="btn btn-sm btn-light border rounded-pill px-3 dropdown-toggle d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle text-danger"></i>
              <span class="small fw-semibold"><?= htmlspecialchars($_SESSION['user_name']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow rounded-4 mt-2 p-2 user-dropdown-menu">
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

        <!-- Theme Toggle -->
        <button class="theme-toggle-btn me-1" title="Toggle Dark/Light Mode">
          <i class="bi bi-moon-stars-fill"></i>
        </button>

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

  <!-- Hero Banner Carousel -->
  
<section id="top" class="hero-wrapper">
  <div class="container">
    <div class="hero-rounded-box">

      <div id="heroCarousel"
           class="carousel slide hero-carousel"
           data-bs-ride="carousel"
           data-bs-interval="4500"
           data-bs-pause="false">

        <!-- Modern Indicators -->
        <div class="carousel-indicators">
          <button type="button" data-bs-target="#heroCarousel"
            data-bs-slide-to="0" class="active"
            aria-current="true"></button>

          <button type="button" data-bs-target="#heroCarousel"
            data-bs-slide-to="1"></button>

          <button type="button" data-bs-target="#heroCarousel"
            data-bs-slide-to="2"></button>
        </div>

        <div class="carousel-inner">

          <div class="carousel-item active">
            <div class="hero-slide"
              style="background-image:url('uploads/categories/slider1.jpg');">
              <div class="hero-caption-wrap">
                <span class="hero-kicker-badge"><i class="bi bi-fire"></i> ZOVIO Signature Flavors</span>
                <h1 class="hero-slide-title">SIZZLING <span class="gold-accent">DEALS</span> &amp; GOURMET BITES</h1>
                <p class="hero-slide-subtitle">Handcrafted smash burgers, smoky BBQ platters &amp; crispy hot appetizers delivered piping hot across Karachi.</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="popular-dishes.php" class="hero-cta-btn">
                    <i class="bi bi-bag-heart-fill"></i> Order Popular Deals
                  </a>
                  <button type="button" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold" onclick="window.openZovioAI && window.openZovioAI()">
                    <i class="bi bi-stars text-warning me-1"></i> Ask ZOVIO AI
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div class="carousel-item">
            <div class="hero-slide"
              style="background-image:url('uploads/categories/slider2.jpg');">
              <div class="hero-caption-wrap">
                <span class="hero-kicker-badge"><i class="bi bi-lightning-charge-fill"></i> Flat 25% OFF Family Combos</span>
                <h1 class="hero-slide-title">BRICK-OVEN <span class="gold-accent">PIZZA</span> &amp; CHARCOAL BBQ</h1>
                <p class="hero-slide-subtitle">Freshly pulled mozzarella pizzas &amp; authentic malai boti straight from the grill. Free delivery on orders over Rs. 1,500!</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="#menuSectionsContainer" class="hero-cta-btn">
                    <i class="bi bi-grid-fill"></i> Explore Full Menu
                  </a>
                </div>
              </div>
            </div>
          </div>

          <div class="carousel-item">
            <div class="hero-slide"
              style="background-image:url('uploads/categories/slider3.jpg');">
              <div class="hero-caption-wrap">
                <span class="hero-kicker-badge"><i class="bi bi-cup-hot-fill"></i> Zero Queue &bull; Custom Crafted</span>
                <h1 class="hero-slide-title">CRAFT YOUR <span class="gold-accent">COFFEE</span> &amp; DESSERTS</h1>
                <p class="hero-slide-subtitle">Skip the counter line! Customize your Caramel Macchiato, thickshakes &amp; warm molten lava cake in our Live Studio.</p>
                <div class="d-flex flex-wrap gap-2">
                  <a href="make-beverage.php" class="hero-cta-btn">
                    <i class="bi bi-cup-straw"></i> Open Live Studio
                  </a>
                  <a href="reservations.php" class="btn btn-outline-light rounded-pill px-4 py-2 fw-semibold">
                    <i class="bi bi-calendar2-check me-1"></i> Book a Table
                  </a>
                </div>
              </div>
            </div>
          </div>

        </div>

        <!-- Previous Arrow -->
        <button class="carousel-control-prev"
          type="button"
          data-bs-target="#heroCarousel"
          data-bs-slide="prev">

          <span class="arrow-circle">
            <i class="bi bi-chevron-left"></i>
          </span>
        </button>

        <!-- Next Arrow -->
        <button class="carousel-control-next"
          type="button"
          data-bs-target="#heroCarousel"
          data-bs-slide="next">

          <span class="arrow-circle">
            <i class="bi bi-chevron-right"></i>
          </span>
        </button>

      </div>
    </div>
  </div>
</section>


  <!-- Category Strip (Dynamic from Database with Images) -->
  <?php if (!empty($categories)): ?>
  <?php
    // Build category items HTML once — reuse for duplication
    ob_start();
    foreach ($categories as $cat):
      $cat_img = htmlspecialchars($cat['image_url']);
  ?>
    <a href="category.php?id=<?= $cat['id'] ?>" class="cat-pill" aria-label="<?= htmlspecialchars($cat['name']) ?>">
      <img src="<?= $cat_img ?>" alt="<?= htmlspecialchars($cat['name']) ?>" class="cat-img-thumb" onerror="this.src='https://via.placeholder.com/40?text=Food'" loading="lazy">
      <span class="cat-text"><?= htmlspecialchars($cat['name']) ?></span>
    </a>
  <?php endforeach;
    $cat_items_html = ob_get_clean();
  ?>
  <div class="category-strip">
    <div class="container-fluid px-0">
      <div class="cat-nav-wrap">
        <div class="category-scroll" id="categoryScroll">
          <!-- Track 1 (original) -->
          <div class="cat-track" id="catTrack">
            <?= $cat_items_html ?>
          </div>
          <!-- Track 2 (clone for seamless loop) -->
          <div class="cat-track" aria-hidden="true">
            <?= $cat_items_html ?>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- Main Content -->
  <main class="container pb-5">

    <!-- Deal of the Day -->
    <?php if (!empty($deals)): ?>
    <section class="deal-section my-4">
      <div class="deal-section-header mb-3">
        <div class="d-flex align-items-center gap-2">
          <div>
            <h2 class="deal-section-title mb-0">Deal of the Day</h2>
          </div>
        </div>
      </div>

      <div class="row g-3">
        <?php foreach ($deals as $deal):
          $discount_pct = ($deal['original_price'] > 0)
            ? round((1 - $deal['deal_price'] / $deal['original_price']) * 100)
            : 0;
          $bg  = htmlspecialchars($deal['bg_color'] ?? '#7f1d1d');
          $acc = htmlspecialchars($deal['accent_color'] ?? '#fbbf24');
        ?>
        <div class="col-md-6">
          <div class="deal-card" style="--deal-bg: <?= $bg ?>; --deal-acc: <?= $acc ?>;">

            <!-- Animated bg blobs -->
            <div class="deal-blob deal-blob-1"></div>
            <div class="deal-blob deal-blob-2"></div>

            <!-- Badge -->
            <div class="deal-badge"><?= htmlspecialchars($deal['badge_text'] ?? 'Deal') ?></div>

            <!-- Content row -->
            <div class="deal-inner">
              <!-- Left: Text -->
              <div class="deal-text">
                <h3 class="deal-title"><?= htmlspecialchars($deal['title']) ?></h3>
                <?php if (!empty($deal['subtitle'])): ?>
                  <p class="deal-subtitle"><?= htmlspecialchars($deal['subtitle']) ?></p>
                <?php endif; ?>
                <?php if (!empty($deal['description'])): ?>
                  <p class="deal-desc"><?= htmlspecialchars($deal['description']) ?></p>
                <?php endif; ?>

                <div class="deal-pricing">
                  <?php if ($deal['original_price'] > 0 && $deal['original_price'] != $deal['deal_price']): ?>
                    <span class="deal-original">Rs. <?= number_format($deal['original_price'], 0) ?></span>
                  <?php endif; ?>
                  <span class="deal-price">Rs. <?= number_format($deal['deal_price'], 0) ?></span>
                  <?php if ($discount_pct > 0): ?>
                    <span class="deal-save-pill">Save <?= $discount_pct ?>%</span>
                  <?php endif; ?>
                </div>

                <!-- Countdown Timer -->
                <?php if (!empty($deal['valid_until'])): ?>
                <div class="deal-timer-wrap">
                  <i class="bi bi-clock-fill deal-timer-icon"></i>
                  <span class="deal-timer-label">Ends in:</span>
                  <div class="deal-timer-blocks">
                    <div class="timer-block"><span class="timer-num" id="dh-<?= $deal['id'] ?>">00</span><span class="timer-unit">hrs</span></div>
                    <span class="timer-sep">:</span>
                    <div class="timer-block"><span class="timer-num" id="dm-<?= $deal['id'] ?>">00</span><span class="timer-unit">min</span></div>
                    <span class="timer-sep">:</span>
                    <div class="timer-block"><span class="timer-num" id="ds-<?= $deal['id'] ?>">00</span><span class="timer-unit">sec</span></div>
                  </div>
                </div>
                <?php endif; ?>

                <button type="button" class="deal-cta-btn"
                  onclick="addDealToCart(<?= htmlspecialchars(json_encode([
                    'id'    => 'deal_' . $deal['id'],
                    'name'  => $deal['title'],
                    'price' => (float)$deal['deal_price'],
                    'img'   => $deal['image_url']
                  ]), ENT_QUOTES) ?>)">
                  <i class="bi bi-bag-plus-fill me-1"></i> Add to Cart
                </button>
              </div>

              <!-- Right: Image -->
              <div class="deal-img-wrap">
                <img src="<?= htmlspecialchars($deal['image_url']) ?>"
                     alt="<?= htmlspecialchars($deal['title']) ?>"
                     class="deal-img"
                     onerror="this.src='https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=400&q=80'">
                <div class="deal-img-glow"></div>
              </div>
            </div>

          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- Search Bar -->
    <div class="search-bar-container">
      <div class="fi-search-box">
        <i class="bi bi-search text-muted me-2"></i>
        <input type="text" id="menuSearchInput" placeholder="Search for Zinger, Biryani, Karahi, Tikka, Pasta..." autocomplete="off" />
        <button type="button" id="searchClearBtn" class="fi-search-submit d-none" title="Clear search" style="background:transparent;color:#941a1a;">
          <i class="bi bi-x-lg"></i>
        </button>
        <button type="button" class="fi-search-submit" title="Search">
          <i class="bi bi-arrow-right"></i>
        </button>
      </div>
      <!-- Search results count -->
      <div id="searchResultsInfo" class="text-center mt-2 d-none">
        <span class="badge rounded-pill px-3 py-2" style="background:rgba(148,26,26,0.1);color:#941a1a;font-size:0.8rem;" id="searchResultsText"></span>
      </div>
    </div>

    <!-- No search results message -->
    <div id="searchNoResults" class="d-none text-center py-5 my-3">
      <i class="bi bi-search fs-1 text-muted d-block mb-3"></i>
      <h5 class="fw-bold text-dark">No dishes found</h5>
      <p class="text-muted small mb-3">No results for "<span id="searchNoResultsQuery" class="fw-semibold text-danger"></span>"</p>
      <button type="button" onclick="document.getElementById('menuSearchInput').value=''; triggerSearch();" class="btn btn-sm btn-outline-danger rounded-pill px-4">
        Clear Search
      </button>
    </div>

    <!-- Empty Database Notification -->
    <?php if (empty($categories)): ?>
      <div class="text-center py-5 my-4 bg-white rounded-4 border p-4 shadow-sm">
        <i class="bi bi-egg-fried fs-1 d-block mb-3" style="color: var(--fi-red);"></i>
        <h4 class="fw-bold">No Categories in Database Yet</h4>
        <p class="text-muted small mb-3">Add food categories and dishes from the Admin Panel to show them here live!</p>
        <a href="admin/login.php" class="btn btn-red rounded-pill px-4">
          <i class="bi bi-shield-lock me-1"></i> Go to Admin Panel
        </a>
      </div>
    <?php endif; ?>

    <!-- Live Coffee & Beverage Studio Feature Banner (Skip The Counter Line) -->
    <div class="mb-4 mt-2">
      <div class="rounded-4 p-4 text-white position-relative overflow-hidden shadow-lg" 
           style="background: linear-gradient(135deg, #1f1412 0%, #3e1b17 50%, #941a1a 100%); border: 1px solid rgba(229,169,59,0.3);">
        <div class="position-absolute end-0 top-0 bottom-0 d-none d-md-block opacity-25" style="width: 45%; background: url('https://images.unsplash.com/photo-1509042239860-f550ce710b93?auto=format&fit=crop&w=600&q=80') center/cover no-repeat; mask-image: linear-gradient(to right, transparent, black);"></div>
        <div class="row align-items-center position-relative z-2">
          <div class="col-md-8">
          
            <h3 class="fw-bold mb-1 brand-font" style="letter-spacing: 0.5px;">Live Coffee &amp; Beverage Studio</h3>
            <p class="text-white-50 small mb-3" style="max-width: 540px;">
              Skip the queue! Craft your own personalized Latte, Cappuccino, Smoothie, or Mocktail live with custom milk, sweetness, syrups, and toppings.
            </p>
            <!-- <div class="d-flex flex-wrap gap-2">
              <a href="make-beverage.php" class="btn btn-light rounded-pill px-4 py-2 fw-bold text-danger d-inline-flex align-items-center gap-2 shadow-sm">
              
                <span style="font-family: 'Bebas Neue', sans-serif; letter-spacing: 1px; " >Open Live Beverage Studio</span>
              </a>
            
            </div> -->

            <div class="d-flex flex-wrap gap-2">

    <a href="make-beverage.php"
       style="
       position: relative;
       display: inline-flex;
       align-items: center;
       justify-content: center;
       padding: 13px 28px;
       border-radius: 50px;
       background: #000;
       color: white;
       text-decoration: none;
       overflow: hidden;
       isolation: isolate;
       ">

        <!-- Rotating Animation -->
        <span style="
        position: absolute;
        width: 200%;
        aspect-ratio: 1 / 1;
        top: 50%;
        left: 50%;
        background: conic-gradient(
            #915115,
            #000 10%,
            #540808 35%,
            #ff004c 60%,
            #e95f5f
        );
        border-radius: 50%;
        transform: translate(-50%, -50%);
        animation: beverageSpin 2s linear infinite;
        z-index: -2;
        "></span>

        <!-- Inner Background -->
        <span style="
        position: absolute;
        inset: 3px;
        background: #171717;
        border-radius: 50px;
        z-index: -1;
        "></span>

        <!-- Button Text -->
        <span style="
        position: relative;
        font-family: 'Bebas Neue', sans-serif;
        font-size: 19px;
        letter-spacing: 1.5px;
        color: white;
        white-space: nowrap;
        ">
            Open Live Beverage Studio
        </span>

    </a>

</div>

<style>
@keyframes beverageSpin {
    0% {
        transform: translate(-50%, -50%) rotate(0deg);
    }

    100% {
        transform: translate(-50%, -50%) rotate(360deg);
    }
}
</style>
          </div>
          
        </div>
      </div>
    </div>

    <!-- Popular Items (Dynamic from Database) -->
    <?php if (!empty($popular_items)): ?>
    <section class="pt-3" id="popularSection">
      <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
          <h2 class="h5 fw-bold mb-0" style="font-family: 'Bebas Neue', sans-serif; letter-spacing: 1px;   font-size: 1.9rem;
      font-weight: 800;">Popular Items</h2>
          <p class="text-muted small mb-0">Most ordered right now</p>
        </div>
        <a href="popular-dishes.php" class="btn btn-sm btn-outline-danger rounded-pill px-3 fw-semibold">
          View All (<?= count($popular_items) ?>) <i class="bi bi-arrow-right ms-1"></i>
        </a>
      </div>
      <div class="row g-3" id="popularItemsGrid">
        <?php foreach ($popular_items as $item): 
          $item_img = (strpos($item['image_url'], 'http') === 0) ? $item['image_url'] : $item['image_url'];
        ?>
          <div class="col-6 col-md-3 dish-search-card" data-dish-name="<?= strtolower(htmlspecialchars($item['name'])) ?>" data-category="<?= strtolower(htmlspecialchars($item['category_name'] ?? '')) ?>">
            <div class="popular-card">
              <div class="popular-img">
                <img src="<?= htmlspecialchars($item_img) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy" onerror="this.src='https://via.placeholder.com/200?text=Food'">
                <button type="button" class="add-plus-btn" onclick='addToCart(<?= json_encode(["id" => $item["id"], "name" => $item["name"], "price" => (float)$item["price"], "img" => $item_img]) ?>)'>+</button>
              </div>
              <div class="p-3">
                <h6 class="small mb-1 text-truncate"><?= htmlspecialchars($item['name']) ?></h6>
                <div class="small d-flex justify-content-between align-items-center">
                  <div>
                    <?php if ($item['old_price'] && $item['old_price'] > $item['price']): ?>
                      <span class="text-decoration-line-through text-muted me-1 small">Rs. <?= number_format($item['old_price'], 0) ?></span>
                    <?php endif; ?>
                    <strong style="color: var(--fi-red);">Rs. <?= number_format($item['price'], 0) ?></strong>
                  </div>
                  <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 fw-semibold" style="font-size: 0.7rem;" onclick='openCustomizerModal(<?= htmlspecialchars(json_encode(["id" => $item["id"], "name" => $item["name"], "price" => (float)$item["price"], "img" => $item_img, "desc" => ($item["description"] ?? "")]), ENT_QUOTES) ?>)'>
                    Options
                  </button>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- All Categories & Dishes (Dynamic from Database) -->
    <div id="menuSectionsContainer">
      <?php foreach ($categories as $cat): 
        $cat_dishes = $dishes_by_category[$cat['id']] ?? [];
        if (empty($cat_dishes)) continue;
      ?>
        <section id="sec-<?= htmlspecialchars($cat['slug']) ?>" class="category-block category-menu-section">
          <a href="category.php?id=<?= $cat['id'] ?>" class="graphic-section-banner d-block text-decoration-none">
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
            <h2><?= htmlspecialchars($cat['name']) ?></h2>
            <p><?= htmlspecialchars($cat['subtitle'] ?? '') ?></p>
            <div class="mt-2">
            
            </div>
          </a>

          <div class="row g-3">
            <?php foreach ($cat_dishes as $item): 
              $item_img = (strpos($item['image_url'], 'http') === 0) ? $item['image_url'] : $item['image_url'];
            ?>
              <div class="col-12 col-lg-6 dish-search-card" data-dish-name="<?= strtolower(htmlspecialchars($item['name'] . ' ' . $item['description'] . ' ' . $cat['name'])) ?>" data-category="<?= strtolower(htmlspecialchars($cat['name'])) ?>">
                <div class="menu-item-card">
                  <div class="d-flex flex-column justify-content-between">
                    <div>
                      <div class="d-flex align-items-center gap-1 mb-2">
                        <?php if (!empty($item['tag'])): ?>
                          <span class="badge rounded-pill" style="background-color: #ffe082; color: #1e221b; font-size: 0.72rem;"><?= htmlspecialchars($item['tag']) ?></span>
                        <?php endif; ?>
                        <span class="badge bg-warning bg-opacity-10 text-dark border border-warning border-opacity-25 rounded-pill" style="font-size: 0.68rem; font-weight: 700;">
                          <i class="bi bi-star-fill text-warning"></i> 4.9 ★
                        </span>
                      </div>
                      <h5 class="mb-1 text-dark text-uppercase"><?= htmlspecialchars($item['name']) ?></h5>
                      <p class="text-muted small mb-2" style="font-size: 0.82rem;"><?= htmlspecialchars($item['description'] ?? '') ?></p>
                    </div>
                    <div class="fw-bold small d-flex align-items-center gap-2">
                      <?php if ($item['old_price'] && $item['old_price'] > $item['price']): ?>
                        <span class="text-decoration-line-through text-muted me-1">Rs. <?= number_format($item['old_price'], 0) ?></span>
                      <?php endif; ?>
                      <span class="fs-6 me-2" style="color: var(--fi-red); font-weight: 700;">Rs. <?= number_format($item['price'], 0) ?></span>
                      <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-2 py-0 fw-semibold" style="font-size: 0.72rem;" onclick='openCustomizerModal(<?= htmlspecialchars(json_encode(["id" => $item["id"], "name" => $item["name"], "price" => (float)$item["price"], "img" => $item_img, "desc" => ($item["description"] ?? "")]), ENT_QUOTES) ?>)'>
                        <i class="bi bi-eye"></i> See
                      </button>
                    </div>
                  </div>
                  <div class="menu-thumb-box">
                    <img src="<?= htmlspecialchars($item_img) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy" onerror="this.src='https://via.placeholder.com/200?text=Food'">
                    <button type="button" class="add-plus-btn" onclick='addToCart(<?= json_encode(["id" => $item["id"], "name" => $item["name"], "price" => (float)$item["price"], "img" => $item_img]) ?>)'>+</button>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endforeach; ?>
    </div>

    <!-- Verified Customer Reviews & Ratings Section -->
    <section class="mt-5 pt-3 mb-4" id="customerReviewsSection">
      <div class="card card-custom p-4 p-md-5 border-0 shadow-sm" style="background: linear-gradient(135deg, rgba(148, 26, 26, 0.04) 0%, rgba(229, 169, 59, 0.05) 100%);">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
          <div>
            <span class="badge bg-danger bg-opacity-10 text-danger px-3 py-1 rounded-pill small fw-bold text-uppercase" style="letter-spacing: 1px;">
              <i class="bi bi-patch-check-fill me-1"></i> Verified Customer Feedback
            </span>
            <h3 class="fw-bold mb-1 mt-2 text-dark">What Our Foodies Say About ZOVIO</h3>
          </div>
          <div class="text-md-end">
            <div class="d-flex align-items-center gap-2">
              <span class="display-6 fw-bold text-dark"><?= number_format($overall_avg_rating, 1) ?></span>
              <div>
                <div class="text-warning fs-6">
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                  <i class="bi bi-star-fill"></i>
                </div>
                <small class="text-muted" style="font-size: 0.75rem;"><?= $total_review_count ?>+ Verified Ratings</small>
              </div>
            </div>
          </div>
        </div>

        <!-- Review Cards Grid -->
        <div class="row g-3">
          <?php if (empty($customer_reviews)): ?>
            <div class="col-12 text-center py-4">
              <p class="text-muted small mb-0">Be the first to rate your order after checkout!</p>
            </div>
          <?php else: ?>
            <?php foreach ($customer_reviews as $cr): ?>
              <div class="col-md-6 col-lg-4">
                <div class="card p-3 rounded-4 border h-100 bg-white shadow-sm d-flex flex-column justify-content-between">
                  <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-2 fw-bold" style="width: 34px; height: 34px; display: flex; align-items: center; justify-content: center; font-size: 0.8rem;">
                          <?= strtoupper(substr($cr['customer_name'], 0, 1)) ?>
                        </div>
                        <div>
                          <strong class="d-block small text-dark"><?= htmlspecialchars($cr['customer_name']) ?></strong>
                        </div>
                      </div>
                      <div class="text-warning small" style="font-size: 0.8rem;">
                        <?php for ($i = 0; $i < (int)$cr['rating']; $i++): ?>
                          <i class="bi bi-star-fill"></i>
                        <?php endfor; ?>
                      </div>
                    </div>

                    <?php if (!empty($cr['feedback_tags'])): 
                      $chips = explode(',', $cr['feedback_tags']);
                    ?>
                      <div class="d-flex flex-wrap gap-1 mb-2">
                        <?php foreach ($chips as $ch): 
                          $ch = trim($ch);
                          if (empty($ch)) continue;
                        ?>
                          <span class="badge bg-light text-dark border small" style="font-size: 0.68rem; font-weight: 500;">
                            <?= htmlspecialchars($ch) ?>
                          </span>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>

                    <p class="small text-muted mb-0 fst-italic" style="font-size: 0.84rem; line-height: 1.35;">
                      "<?= htmlspecialchars(!empty($cr['comment']) ? $cr['comment'] : 'Food was delicious, hot and packed perfectly! Highly recommended.') ?>"
                    </p>
                  </div>
                  <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center text-muted" style="font-size: 0.7rem;">
                    <span>ZOVIO Delivery Order</span>
                    <span><?= date('M d, Y', strtotime($cr['created_at'])) ?></span>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </section>

    <!-- Footer Info -->

<footer class="zovio-footer mt-5">
  <div class="container-fluid px-4 px-md-5 py-4">
    <div class="row gy-4 align-items-center">

      <!-- Contact Information -->
      <div class="col-md-8">
        <h4 class="fw-bold text-white mb-3">ZOVIO</h4>

        <p class="footer-info">
          <i class="bi bi-telephone me-2"></i>
          Phone: (021) 38899998
        </p>

        <p class="footer-info">
          <i class="bi bi-envelope me-2"></i>
          Email: info@zovio.pk
        </p>

        <p class="footer-info mb-0">
          <i class="bi bi-geo-alt me-2"></i>
          Address: Plot # 21-22, Allama Qazi Chowk,
          Sindhi Muslim CHS (SMCHS), Karachi
        </p>
      </div>

      <!-- Social Media -->
      <div class="col-md-4 text-md-end">
        <h6 class="fw-bold text-white mb-3">Follow Us:</h6>

        <a href="#top" class="social-icon">
          <i class="bi bi-facebook"></i>
        </a>

        <a href="#top" class="social-icon">
          <i class="bi bi-instagram"></i>
        </a>
      </div>

    </div>
  </div>

  <!-- Copyright -->
  <div class="copyright text-center py-3">
    <p class="mb-0">
      © 2026 ZOVIO. All Rights Reserved.
    </p>
  </div>
</footer>

  </main>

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

  <!-- Order Type & Location Modal -->
  <div class="modal fade" id="orderTypeModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-geo-alt-fill text-danger me-2"></i>Delivery or Pick-Up?</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">

          <!-- Order Mode Toggle -->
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

          <!-- DELIVERY section -->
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
            <div class="form-text small text-muted mb-3">
              <i class="bi bi-info-circle me-1"></i> We deliver only within Karachi. Free delivery on orders over Rs. 1,500.
            </div>
          </div>

          <!-- PICK-UP section (hidden by default) -->
          <div id="pickupSection" style="display:none;">
            <div class="alert alert-light border rounded-3 p-3 mb-3">
              <div class="d-flex align-items-start gap-2">
                <i class="bi bi-shop-window fs-4 text-danger mt-1"></i>
                <div>
                  <strong class="d-block text-dark">ZOVIO Restaurant — SMCHS Branch</strong>
                  <span class="small text-muted">Plot # 21-22, Allama Qazi Chowk,<br>Sindhi Muslim CHS (SMCHS), Karachi</span>
                  <div class="mt-2 small text-muted">
                    <i class="bi bi-clock me-1"></i> Open: 12:00 PM – 01:00 AM
                  </div>
                </div>
              </div>
            </div>
            <div class="text-muted small">
              <i class="bi bi-check-circle-fill text-success me-1"></i> No delivery fee for pick-up orders.
            </div>
          </div>

          <button id="saveLocationBtn" class="btn btn-red w-100 py-2 rounded-pill fw-semibold mt-3" data-bs-dismiss="modal">
            <i class="bi bi-check2-circle me-1"></i> Confirm & Continue
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Book a Table Modal -->
  <div class="modal fade" id="bookTableModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content rounded-4 border-0">
        <div class="modal-header border-0 pb-0">
          <h5 class="modal-title fw-bold"><i class="bi bi-calendar2-check text-danger me-2"></i>Book a Table</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <p class="small text-muted">Reserve your dine-in table in advance for comfortable family dining.</p>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Date</label>
            <input type="date" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6">
              <label class="form-label small fw-semibold">Time Slot</label>
              <select class="form-select">
                <option>01:00 PM</option>
                <option>03:00 PM</option>
                <option>07:00 PM</option>
                <option selected>08:30 PM</option>
                <option>10:00 PM</option>
              </select>
            </div>
            <div class="col-6">
              <label class="form-label small fw-semibold">Guests</label>
              <select class="form-select">
                <option>2 Persons</option>
                <option selected>4 Persons</option>
                <option>6 Persons</option>
                <option>8+ Persons (Family)</option>
              </select>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label small fw-semibold">Your Contact Details</label>
            <input type="text" class="form-control mb-2" placeholder="Full Name">
            <input type="tel" class="form-control" placeholder="Phone Number">
          </div>
          <button type="button" class="btn btn-red w-100 rounded-pill py-2 fw-semibold" onclick="alert('Table Reservation Module will be connected in Phase 5!')">
            Submit Reservation Request
          </button>
        </div>
      </div>
    </div>
  </div>

  <!-- Sign In Prompt Modal -->
  <div class="modal fade" id="loginPromptModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-sm">
      <div class="modal-content rounded-4 border-0 text-center p-3">
        <div class="modal-header border-0 pb-0 justify-content-end">
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body pt-0">
          <div class="rounded-circle d-inline-flex p-3 mb-3" style="background-color: var(--fi-red-light); color: var(--fi-red);">
            <i class="bi bi-person-fill fs-2"></i>
          </div>
          <h5 class="fw-bold mb-1">Customer Account</h5>
          <p class="text-muted small mb-4">Customer authentication (Login / Signup) will be connected in the upcoming phase!</p>
          <button class="btn btn-red w-100 rounded-pill py-2 mb-2 fw-semibold" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Slide-out Animated Tile Navigation Drawer -->
  <div class="offcanvas offcanvas-end zovio-drawer" tabindex="-1" id="menuDrawer">
    <div class="zovio-drawer-header">
      <div class="d-flex justify-content-between align-items-center position-relative z-2">
        <div>
          <h4 class="fw-bold mb-0" style="font-family: 'Bebas Neue', sans-serif; letter-spacing: 2px; font-size: 1.85rem;">ZOVIO</h4>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
      </div>
    </div>
    <div class="offcanvas-body p-0">
      <div class="zovio-drawer-tiles">
        <a href="make-beverage.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon  bg-warning bg-opacity-10"><i class="bi bi-cup-hot-fill"></i></div>
            <div>
              <strong class="d-block small text-dark">Make Your Coffee</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Live Barista &amp; Drink Studio</span>
            </div>
          </div>
          <span class="badge bg-success bg-opacity-10 text-success rounded-pill small"><span class="drawer-live-dot me-1"></span>LIVE</span>
        </a>

        <a href="popular-dishes.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-warning bg-opacity-10 "><i class="bi bi-fire"></i></div>
            <div>
              <strong class="d-block small text-dark">Popular Dishes</strong>
              <span class="text-muted" style="font-size: 0.72rem;">View all trending popular items</span>
            </div>
          </div>
          <span class="badge bg-secondary rounded-pill"><?= count($popular_items) ?></span>
        </a>

        <button type="button" class="drawer-tile-item" onclick="bootstrap.Offcanvas.getInstance(document.getElementById('menuDrawer'))?.hide(); setTimeout(()=>window.openZovioAI && window.openZovioAI(), 220);">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon  bg-warning bg-opacity-10"  color: #fff;"><i class="bi bi-stars"></i></div>
            <div>
              <strong class="d-block small text-dark">ZOVIO AI Assistant</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Mood &amp; budget food finder</span>
            </div>
          </div>
          <span class="badge bg-secondary text-dark rounded-pill" style="font-size: 0.65rem;">AI</span>
        </button>

        <a href="reservations.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon  bg-warning bg-opacity-10 "><i class="bi bi-calendar2-check"></i></div>
            <div>
              <strong class="d-block small text-dark">Book a Table</strong>
              <span class="text-muted" style="font-size: 0.72rem;">Reserve dine-in table</span>
            </div>
          </div>
          <i class="bi bi-chevron-right text-muted"></i>
        </a>

        <a href="ai-route-planner.php" class="drawer-tile-item">
          <div class="d-flex align-items-center gap-3">
            <div class="drawer-tile-icon bg-warning bg-opacity-10"><i class="bi bi-diagram-3-fill"></i></div>
            <div>
              <strong class="d-block small text-dark">AI Delivery Route Search</strong>
              <span class="text-muted" style="font-size: 0.72rem;">BFS, DFS, UCS &amp; A* Planner</span>
            </div>
          </div>
          <span class="badge bg-danger bg-opacity-10 text-danger rounded-pill" style="font-size: 0.65rem;">AI</span>
        </a>

        <?php if (isset($_SESSION['user_id'])): ?>
          <a href="customer-dashboard.php" class="drawer-tile-item">
            <div class="d-flex align-items-center gap-3">
              <div class="drawer-tile-icon  bg-warning bg-opacity-10"><i class="bi bi-person-check-fill"></i></div>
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
              <div class="drawer-tile-icon  bg-warning bg-opacity-10"><i class="bi bi-box-arrow-in-right"></i></div>
              <div>
                <strong class="d-block small text-dark">Customer Sign In / Register</strong>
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

 

  <?php include 'includes/zovio-ai-widget.php'; ?>

  <!-- Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // ── Infinite Scrolling Category Carousel ──────────────────
    (function() {
      var scroll = document.getElementById('categoryScroll');
      if (!scroll) return;

      // Pause on hover
      scroll.addEventListener('mouseenter', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) {
          t.style.animationPlayState = 'paused';
        });
      });
      scroll.addEventListener('mouseleave', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) {
          t.style.animationPlayState = 'running';
        });
      });

      // Touch / mouse drag support
      var isDragging = false, startX = 0, scrollStart = 0;

      scroll.addEventListener('mousedown', function(e) {
        isDragging = true;
        startX = e.pageX;
        scrollStart = scroll.scrollLeft;
        scroll.querySelectorAll('.cat-track').forEach(function(t) {
          t.style.animationPlayState = 'paused';
        });
      });

      window.addEventListener('mousemove', function(e) {
        if (!isDragging) return;
        scroll.scrollLeft = scrollStart - (e.pageX - startX);
      });

      window.addEventListener('mouseup', function() {
        if (!isDragging) return;
        isDragging = false;
        scroll.querySelectorAll('.cat-track').forEach(function(t) {
          t.style.animationPlayState = 'running';
        });
      });

      // Touch
      var touchStartX = 0;
      scroll.addEventListener('touchstart', function(e) {
        touchStartX = e.touches[0].clientX;
        scroll.querySelectorAll('.cat-track').forEach(function(t) {
          t.style.animationPlayState = 'paused';
        });
      }, { passive: true });

      scroll.addEventListener('touchend', function() {
        scroll.querySelectorAll('.cat-track').forEach(function(t) {
          t.style.animationPlayState = 'running';
        });
      });
    })();

    // Active pill highlight on click
    document.querySelectorAll('#categoryScroll .cat-pill').forEach(function(pill) {
      pill.addEventListener('click', function() {
        document.querySelectorAll('#categoryScroll .cat-pill').forEach(function(p) {
          p.classList.remove('active');
        });
        // mark all pills with same href as active (both original + clone)
        var href = this.getAttribute('href');
        document.querySelectorAll('#categoryScroll .cat-pill[href="' + href + '"]').forEach(function(p) {
          p.classList.add('active');
        });
      });
    });

    // Deal of the Day — Add to Cart
    function addDealToCart(deal) {
      addToCart({ id: deal.id, name: deal.name, price: deal.price, img: deal.img });
    }

    // Deal Countdown Timers
    <?php foreach ($deals as $deal): if (empty($deal['valid_until'])) continue; ?>
    (function() {
      var expires = <?= strtotime($deal['valid_until']) * 1000 ?>;
      var hEl = document.getElementById('dh-<?= $deal['id'] ?>');
      var mEl = document.getElementById('dm-<?= $deal['id'] ?>');
      var sEl = document.getElementById('ds-<?= $deal['id'] ?>');
      if (!hEl || !mEl || !sEl) return;

      function tick() {
        var diff = expires - Date.now();
        if (diff <= 0) {
          hEl.textContent = '00'; mEl.textContent = '00'; sEl.textContent = '00';
          // Hide deal card when expired
          var card = hEl.closest('.deal-card');
          if (card) {
            card.style.opacity = '0.5';
            var btn = card.querySelector('.deal-cta-btn');
            if (btn) { btn.disabled = true; btn.textContent = 'Deal Expired'; }
          }
          return;
        }
        var h = Math.floor(diff / 3600000);
        var m = Math.floor((diff % 3600000) / 60000);
        var s = Math.floor((diff % 60000) / 1000);
        hEl.textContent = String(h).padStart(2, '0');
        mEl.textContent = String(m).padStart(2, '0');
        sEl.textContent = String(s).padStart(2, '0');

        // Warning color in last 1 hour
        if (diff < 3600000) {
          hEl.style.color = '#ef4444';
          mEl.style.color = '#ef4444';
          sEl.style.color = '#ef4444';
        }
      }
      tick();
      setInterval(tick, 1000);
    })();
    <?php endforeach; ?>

    // Live Search Filter for Dishes — Enhanced
    const searchInput = document.getElementById("menuSearchInput");
    const searchClearBtn = document.getElementById("searchClearBtn");
    const searchResultsInfo = document.getElementById("searchResultsInfo");
    const searchResultsText = document.getElementById("searchResultsText");
    const searchNoResults = document.getElementById("searchNoResults");
    const searchNoResultsQuery = document.getElementById("searchNoResultsQuery");

    function triggerSearch() {
      if (!searchInput) return;
      const query = searchInput.value.toLowerCase().trim();
      const cards = document.querySelectorAll(".dish-search-card");
      let visibleCount = 0;

      cards.forEach(card => {
        const name = (card.getAttribute("data-dish-name") || "").toLowerCase();
        const cat  = (card.getAttribute("data-category") || "").toLowerCase();
        const match = query === "" || name.includes(query) || cat.includes(query);
        card.style.display = match ? "" : "none";
        if (match) visibleCount++;
      });

      // Show/hide section headers based on visible cards
      document.querySelectorAll(".category-menu-section").forEach(section => {
        const hasVisible = Array.from(section.querySelectorAll(".dish-search-card"))
          .some(c => c.style.display !== "none");
        section.style.display = hasVisible ? "" : "none";
      });

      // Clear button
      if (searchClearBtn) searchClearBtn.classList.toggle("d-none", query === "");

      // Results info
      if (query !== "") {
        if (searchResultsInfo) searchResultsInfo.classList.remove("d-none");
        if (searchResultsText) {
          searchResultsText.textContent = visibleCount > 0
            ? visibleCount + " dish" + (visibleCount > 1 ? "es" : "") + ' found for "' + searchInput.value.trim() + '"'
            : "";
        }
        if (searchNoResults) searchNoResults.classList.toggle("d-none", visibleCount > 0);
        if (searchNoResultsQuery) searchNoResultsQuery.textContent = searchInput.value.trim();
      } else {
        if (searchResultsInfo) searchResultsInfo.classList.add("d-none");
        if (searchNoResults) searchNoResults.classList.add("d-none");
      }
    }

    window.triggerSearch = triggerSearch;

    if (searchInput) {
      searchInput.addEventListener("input", triggerSearch);
      searchInput.addEventListener("keydown", function(e) {
        if (e.key === "Escape") {
          searchInput.value = "";
          triggerSearch();
          searchInput.blur();
        }
      });
    }

    if (searchClearBtn) {
      searchClearBtn.addEventListener("click", function() {
        searchInput.value = "";
        triggerSearch();
        searchInput.focus();
      });
    }

    // User Authentication Status for Cart Actions
    const IS_USER_LOGGED_IN = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;

    // Cart Logic with LocalStorage Persistence
    let cart = [];
    try {
      const savedCart = localStorage.getItem('foods_inn_cart');
      if (savedCart) {
        cart = JSON.parse(savedCart);
      }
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

    function addToCart(product) {
      const found = cart.find(i => i.id == product.id);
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

    function clearCart() {
      cart = [];
      updateCartUI();
    }

    function updateCartUI() {
      // Save cart state to localStorage
      try {
        localStorage.setItem('foods_inn_cart', JSON.stringify(cart));
      } catch (e) {}

      const totalQty = cart.reduce((s, i) => s + i.qty, 0);
      const totalPrice = cart.reduce((s, i) => s + i.price * i.qty, 0);
      document.getElementById("cartCountBadge").textContent = totalQty;

      const cartBody = document.getElementById("cartBody");
      if (!cart.length) {
        cartBody.innerHTML = `
          <div class="text-center my-auto py-5 px-3">
            <div class="cart-empty-icon-wrap">
              <i class="bi bi-bag-heart"></i>
            </div>
            <h5 class="fw-bold mb-1">Your cart is empty</h5>
            <p class="text-muted small mb-4">Looks like you haven't added anything yet. Browse our menu or ask ZOVIO AI!</p>
            <div class="d-flex flex-column gap-2">
              <button class="btn btn-red rounded-pill px-4 py-2" data-bs-dismiss="offcanvas">Browse Menu</button>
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
          <div class="cart-delivery-bar">
            <div class="cart-delivery-bar-fill" style="width: ${pct}%;"></div>
          </div>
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

    // ========== Location / Order Type Modal Logic ==========
    // Show/hide delivery vs pickup sections on toggle
    document.querySelectorAll('input[name="orderMode"]').forEach(function(radio) {
      radio.addEventListener('change', function() {
        const isPickup = this.value === 'PICK-UP';
        document.getElementById('deliverySection').style.display = isPickup ? 'none' : 'block';
        document.getElementById('pickupSection').style.display   = isPickup ? 'block' : 'none';
      });
    });

    // Restore saved mode and area on modal open
    var orderTypeModal = document.getElementById('orderTypeModal');
    if (orderTypeModal) {
      orderTypeModal.addEventListener('show.bs.modal', function() {
        var savedMode = localStorage.getItem('zovio_order_mode') || 'DELIVERY';
        var savedArea = localStorage.getItem('zovio_delivery_area') || '';
        // Set radio
        var radioEl = document.querySelector('input[name="orderMode"][value="' + savedMode + '"]');
        if (radioEl) radioEl.checked = true;
        // Toggle sections
        var isPickup = (savedMode === 'PICK-UP');
        document.getElementById('deliverySection').style.display = isPickup ? 'none' : 'block';
        document.getElementById('pickupSection').style.display   = isPickup ? 'block' : 'none';
        // Set area dropdown
        if (savedArea) {
          var sel = document.getElementById('locationSelect');
          for (var i = 0; i < sel.options.length; i++) {
            if (sel.options[i].value === savedArea) { sel.selectedIndex = i; break; }
          }
        }
      });
    }

    // Save on confirm
    const saveLocBtn = document.getElementById("saveLocationBtn");
    if (saveLocBtn) {
      saveLocBtn.addEventListener("click", function() {
        const mode = document.querySelector('input[name="orderMode"]:checked').value;
        let label = '';
        if (mode === 'PICK-UP') {
          label = 'Pick-Up: ZOVIO Restaurant SMCHS';
          localStorage.setItem('zovio_order_mode', 'PICK-UP');
          localStorage.removeItem('zovio_delivery_area');
        } else {
          const loc = document.getElementById("locationSelect").value;
          if (!loc) { alert('Please select your delivery area.'); return; }
          label = 'Delivery: ' + loc;
          localStorage.setItem('zovio_order_mode', 'DELIVERY');
          localStorage.setItem('zovio_delivery_area', loc);
        }
        document.getElementById("currentOrderLabel").textContent = label;
      });
    }

    // On page load: show saved location in navbar button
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
