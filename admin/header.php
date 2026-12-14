<?php
// admin/header.php - ZOVIO Admin Panel — Dark Professional Theme
require_once __DIR__ . '/auth.php';
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($page_title) ? htmlspecialchars($page_title) . ' — ' : '' ?>ZOVIO Admin</title>
   <link rel="icon" type="image/png" href="../uploads/dishes/LOGO.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ══════════════════════════════════════════════
           ZOVIO ADMIN — DARK PROFESSIONAL THEME
           Font: Inter | Palette: Dark slate + Red accent
        ══════════════════════════════════════════════ */
        :root {
            --red:          #e03535;
            --red-dark:     #b82424;
            --red-muted:    rgba(224,53,53,0.12);
            --bg-base:      #0f1117;
            --bg-surface:   #161b24;
            --bg-elevated:  #1c2333;
            --bg-hover:     #222a38;
            --border:       #252d3d;
            --border-light: #2a3347;
            --text-primary: #e8ecf0;
            --text-secondary: #8b96a7;
            --text-muted:   #5a6478;
            --sidebar-w:    256px;
            --topbar-h:     64px;
        }

        *, *::before, *::after { box-sizing: border-box; }

        html { overflow-x: hidden; }

        body {
            font-family: 'Inter', sans-serif;
            background-color: #0f1117;
            background-color: var(--bg-base);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
            font-size: 0.9rem;
        }

        /* ── Scrollbar ── */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: var(--border-light); border-radius: 3px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--text-muted); }

        /* ══════════════════════
           SIDEBAR TICKER
        ══════════════════════ */
        .sidebar-ticker {
            padding: 0;
            border-bottom: 1px solid var(--border);
            background: var(--bg-base);
            overflow: hidden;
            height: 36px;
            display: flex;
            align-items: center;
            position: relative;
        }

        /* fade edges */
        .sidebar-ticker::before,
        .sidebar-ticker::after {
            content: '';
            position: absolute;
            top: 0; bottom: 0;
            width: 24px;
            z-index: 2;
            pointer-events: none;
        }
        .sidebar-ticker::before { left: 0;  background: linear-gradient(to right, var(--bg-base), transparent); }
        .sidebar-ticker::after  { right: 0; background: linear-gradient(to left,  var(--bg-base), transparent); }

        @keyframes tickerScroll {
            0%   { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .ticker-track {
            display: flex;
            align-items: center;
            gap: 0;
            white-space: nowrap;
            animation: tickerScroll 22s linear infinite;
            will-change: transform;
        }

        .ticker-track:hover { animation-play-state: paused; }

        .ticker-item {
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--text-muted);
            padding: 0 10px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: color 0.2s;
        }
        .ticker-item i { color: var(--red); font-size: 0.65rem; }
        .ticker-item:hover { color: var(--text-secondary); }

        .ticker-dot {
            color: var(--border-light);
            font-size: 0.7rem;
            flex-shrink: 0;
        }

        /* ══════════════════════
           SIDEBAR
        ══════════════════════ */
        .admin-sidebar {
            width: var(--sidebar-w);
            height: 100vh;
            position: fixed;
            top: 0; left: 0;
            background: #161b24;
            background: var(--bg-surface);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            z-index: 1040;
            transition: transform 0.28s cubic-bezier(0.4,0,0.2,1);
            overflow: hidden;
            isolation: isolate;
        }

        /* Brand */
        .sidebar-brand {
            padding: 20px 20px 16px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .brand-sq {
            width: 40px; height: 40px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--red) 0%, var(--red-dark) 100%);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem; color: #fff;
            box-shadow: 0 4px 12px rgba(224,53,53,0.3);
            flex-shrink: 0;
        }

        .brand-text { line-height: 1.2; }
        .brand-title { font-size: 1rem; font-weight: 800; color: var(--text-primary); letter-spacing: 1px; }
        .brand-sub   { font-size: 0.65rem; font-weight: 500; color: var(--text-muted); letter-spacing: 1.5px; text-transform: uppercase; }

        /* Nav */
        .sidebar-nav { flex: 1; overflow-y: auto; padding: 12px 10px; }

        .nav-label {
            font-size: 0.62rem;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--text-muted);
            padding: 14px 10px 6px;
        }

        .s-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            color: var(--text-secondary);
            text-decoration: none;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 500;
            margin-bottom: 2px;
            transition: all 0.18s ease;
            position: relative;
        }

        .s-link i {
            font-size: 1rem;
            width: 20px;
            text-align: center;
            flex-shrink: 0;
            color: var(--text-muted);
            transition: color 0.18s;
        }

        .s-link:hover {
            background: var(--bg-hover);
            color: var(--text-primary);
        }
        .s-link:hover i { color: var(--text-primary); }

        .s-link.active {
            background: var(--red-muted);
            color: #ff7070;
            font-weight: 600;
        }
        .s-link.active i { color: var(--red); }
        .s-link.active::before {
            content: '';
            position: absolute;
            left: 0; top: 20%; height: 60%;
            width: 3px; border-radius: 0 2px 2px 0;
            background: var(--red);
        }

        /* Sidebar footer */
        .sidebar-footer {
            padding: 14px 16px;
            border-top: 1px solid var(--border);
        }

        .admin-user-pill {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 10px;
            border-radius: 10px;
            background: var(--bg-elevated);
            border: 1px solid var(--border);
        }

        .admin-avatar {
            width: 32px; height: 32px;
            border-radius: 8px;
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            display: flex; align-items: center; justify-content: center;
            font-size: 0.85rem; color: #fff; flex-shrink: 0;
        }

        .admin-user-pill .u-name  { font-size: 0.8rem; font-weight: 600; color: var(--text-primary); }
        .admin-user-pill .u-role  { font-size: 0.65rem; color: var(--text-muted); }

        .logout-btn {
            width: 28px; height: 28px;
            border-radius: 7px;
            border: 1px solid var(--border-light);
            background: transparent;
            color: var(--text-muted);
            display: flex; align-items: center; justify-content: center;
            font-size: 0.85rem;
            margin-left: auto;
            transition: all 0.18s;
            text-decoration: none;
            flex-shrink: 0;
        }
        .logout-btn:hover { background: rgba(224,53,53,0.15); border-color: var(--red); color: #ff7070; }

        /* ══════════════════════
           MAIN WRAPPER
        ══════════════════════ */
        .admin-main-wrap {
            margin-left: var(--sidebar-w);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.28s cubic-bezier(0.4,0,0.2,1);
            position: relative;
          
        }

        /* ── Topbar ── */
        .admin-topbar {
            height: var(--topbar-h);
            background: var(--bg-surface);
            border-bottom: 1px solid var(--border);
            padding: 0 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky; top: 0; z-index: 1020;
            background: #161b24;
            background: var(--bg-surface);
        }

        .topbar-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--text-primary);
        }

        .topbar-date {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        .topbar-btn {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 7px 14px;
            border-radius: 8px;
            font-size: 0.8rem; font-weight: 600;
            border: 1px solid var(--border-light);
            background: var(--bg-elevated);
            color: var(--text-secondary);
            text-decoration: none;
            transition: all 0.18s;
        }
        .topbar-btn:hover {
            border-color: var(--red);
            color: #ff7070;
            background: var(--red-muted);
        }

        .mobile-toggle {
            display: none;
            width: 36px; height: 36px;
            border-radius: 8px;
            border: 1px solid var(--border-light);
            background: var(--bg-elevated);
            color: var(--text-secondary);
            align-items: center; justify-content: center;
            cursor: pointer; font-size: 1.1rem;
        }

        /* ── Content ── */
        .admin-content {
            padding: 28px;
            flex-grow: 1;
            min-width: 0;
            overflow-x: hidden;
        }

        /* Prevent any card from bleeding into sidebar */
        .admin-content *,
        .admin-topbar * {
            max-width: 100%;
        }

        /* ══════════════════════
           COMPONENTS
        ══════════════════════ */

        /* Cards */
        .card-custom, .card {
            background: var(--bg-surface) !important;
            border: 1px solid var(--border) !important;
            border-radius: 12px !important;
            color: var(--text-primary) !important;
        }

        .card-header {
            background: var(--bg-surface) !important;
            border-bottom: 1px solid var(--border) !important;
            color: var(--text-primary) !important;
        }

        /* Tables */
        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text-primary);
            --bs-table-border-color: var(--border);
            color: var(--text-primary) !important;
        }

        .table > :not(caption) > * > * {
            background-color: transparent !important;
            color: var(--text-primary) !important;
            border-color: var(--border) !important;
        }

        .table thead th,
        .table-light th {
            background: var(--bg-elevated) !important;
            color: var(--text-secondary) !important;
            border-color: var(--border) !important;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
        }

        .table-hover > tbody > tr:hover > * {
            background-color: var(--bg-hover) !important;
        }

        /* Forms */
        .form-control, .form-select {
            background: var(--bg-elevated) !important;
            border: 1px solid var(--border-light) !important;
            color: var(--text-primary) !important;
            border-radius: 8px !important;
            font-size: 0.875rem;
        }
        .form-control:focus, .form-select:focus {
            background: var(--bg-elevated) !important;
            border-color: var(--red) !important;
            color: var(--text-primary) !important;
            box-shadow: 0 0 0 3px rgba(224,53,53,0.15) !important;
        }
        .form-control::placeholder { color: var(--text-muted) !important; }
        .form-label { color: var(--text-secondary) !important; font-size: 0.82rem; font-weight: 600; }
        .form-text  { color: var(--text-muted) !important; }

        .input-group-text {
            background: var(--bg-hover) !important;
            border-color: var(--border-light) !important;
            color: var(--text-muted) !important;
        }

        select option {
            background: var(--bg-elevated);
            color: var(--text-primary);
        }

        /* Buttons */
        .btn-brand {
            background: linear-gradient(135deg, var(--red), var(--red-dark));
            color: #fff; border: none;
            font-weight: 600; border-radius: 8px;
            padding: 8px 18px; font-size: 0.84rem;
            transition: all 0.2s;
        }
        .btn-brand:hover {
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(224,53,53,0.3);
            color: #fff;
        }

        .btn-brand-outline {
            background: transparent;
            border: 1px solid var(--red);
            color: var(--red);
            font-weight: 600; border-radius: 8px;
            padding: 8px 18px; font-size: 0.84rem;
            transition: all 0.2s;
        }
        .btn-brand-outline:hover {
            background: var(--red-muted);
            color: #ff7070;
        }

        .btn-light, .btn-outline-secondary, .btn-outline-dark {
            background: var(--bg-elevated) !important;
            border-color: var(--border-light) !important;
            color: var(--text-secondary) !important;
        }
        .btn-light:hover, .btn-outline-secondary:hover, .btn-outline-dark:hover {
            background: var(--bg-hover) !important;
            color: var(--text-primary) !important;
            border-color: var(--border) !important;
        }

        .btn-outline-danger {
            border-color: var(--red) !important;
            color: #ff7070 !important;
        }
        .btn-outline-danger:hover {
            background: var(--red-muted) !important;
        }

        .btn-close { filter: invert(1) grayscale(100%) brightness(200%); }

        /* Badges */
        .badge.bg-light {
            background: var(--bg-elevated) !important;
            color: var(--text-secondary) !important;
            border: 1px solid var(--border-light) !important;
        }
        .badge.text-dark { color: var(--text-primary) !important; }

        /* Alerts */
        .alert-success  { background: rgba(34,197,94,0.12) !important; color: #86efac !important; border-color: rgba(34,197,94,0.25) !important; }
        .alert-danger   { background: rgba(224,53,53,0.12) !important; color: #fca5a5 !important; border-color: rgba(224,53,53,0.25) !important; }
        .alert-warning  { background: rgba(234,179,8,0.12) !important; color: #fde68a !important; border-color: rgba(234,179,8,0.25) !important; }
        .alert-info     { background: rgba(59,130,246,0.12) !important; color: #93c5fd !important; border-color: rgba(59,130,246,0.25) !important; }

        /* Modal */
     /* Global Admin Modal Fix */
.modal {
    z-index: 1055 !important;
}

.modal-backdrop {
    z-index: 1050 !important;
}

.modal-content {
    position: relative;
    pointer-events: auto;
    background: var(--bg-surface) !important;
    border: 1px solid var(--border) !important;
    color: var(--text-primary) !important;
}

.modal-header,
.modal-footer {
    border-color: var(--border) !important;
    background: var(--bg-surface) !important;
}

.modal-title {
    color: var(--text-primary) !important;
}
@media (min-width: 992px) {
    .modal {
        padding-left: var(--sidebar-w) !important;
    }
}

        /* Misc */
        .text-dark    { color: var(--text-primary) !important; }
        .text-muted   { color: var(--text-muted) !important; }
        .text-secondary { color: var(--text-secondary) !important; }
        .bg-white     { background: var(--bg-surface) !important; }
        .bg-light     { background: var(--bg-elevated) !important; }
        .border       { border-color: var(--border) !important; }
        .border-top   { border-top-color: var(--border) !important; }
        .border-bottom { border-bottom-color: var(--border) !important; }
        hr            { border-color: var(--border) !important; opacity: 1; }

        .table-thumb-square {
            width: 48px; height: 48px;
            border-radius: 8px; object-fit: cover;
            border: 1px solid var(--border);
        }
        .table-thumb {
            width: 40px; height: 40px;
            border-radius: 50%; object-fit: cover;
            border: 2px solid var(--border);
        }

        /* Stat cards border accent */
        .stat-card {
            background: var(--bg-surface) !important;
            border: 1px solid var(--border) !important;
            border-radius: 12px !important;
            padding: 20px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.3);
        }
        .stat-icon {
            width: 44px; height: 44px;
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 1.2rem;
        }
        .stat-label {
            font-size: 0.7rem; font-weight: 700;
            letter-spacing: 0.8px; text-transform: uppercase;
            color: var(--text-muted);
        }
        .stat-value {
            font-size: 1.7rem; font-weight: 800;
            color: var(--text-primary);
            line-height: 1.1;
        }
        .stat-sub { font-size: 0.75rem; color: var(--text-muted); }

        /* Offcanvas overlay for mobile */
        .sidebar-overlay {
            display: none;
            position: fixed; inset: 0;
            background: rgba(0,0,0,0.6);
            z-index: 1039;
        }

        /* ── Responsive ── */
        @media (max-width: 991px) {
            .admin-sidebar { transform: translateX(-100%); }
            .admin-sidebar.show { transform: translateX(0); }
            .admin-sidebar.show ~ .sidebar-overlay { display: block; }
            .admin-main-wrap { margin-left: 0; }
            .mobile-toggle { display: flex; }
            .admin-content { padding: 18px; }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<aside class="admin-sidebar" id="adminSidebar">
    <a href="index.php" class="sidebar-brand">
        <div class="brand-sq"><i class="bi bi-fire"></i></div>
        <div class="brand-text">
            <div class="brand-title">ZOVIO</div>
            <div class="brand-sub">Management Suite</div>
        </div>
    </a>

    <!-- Live Stats Ticker -->
    <div class="sidebar-ticker">
        <div class="ticker-track" id="sidebarTicker">
            <span class="ticker-item"><i class="bi bi-bag-check-fill"></i> <span id="tk-orders">—</span> Orders</span>
            <span class="ticker-dot">·</span>
            <span class="ticker-item"><i class="bi bi-clock-history"></i> <span id="tk-pending">—</span> Pending</span>
            <span class="ticker-dot">·</span>
            <span class="ticker-item"><i class="bi bi-cash-stack"></i> Rs. <span id="tk-revenue">—</span></span>
            <span class="ticker-dot">·</span>
            <span class="ticker-item"><i class="bi bi-calendar-heart-fill"></i> <span id="tk-reservations">—</span> Bookings</span>
            <span class="ticker-dot">·</span>
            <span class="ticker-item"><i class="bi bi-star-fill"></i> <span id="tk-rating">—</span> Avg Rating</span>
            <span class="ticker-dot">·</span>
            <span class="ticker-item"><i class="bi bi-stars"></i> <span id="tk-ai">—</span> AI Chats</span>
            <span class="ticker-dot">·</span>
        </div>
    </div>

    <nav class="sidebar-nav">
        <div class="nav-label">Overview</div>
        <a href="index.php" class="s-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="bi bi-grid-1x2-fill"></i><span>Dashboard</span>
        </a>

        <div class="nav-label">Menu Catalog</div>
        <a href="categories.php" class="s-link <?= $current_page === 'categories.php' ? 'active' : '' ?>">
            <i class="bi bi-collection-fill"></i><span>Categories</span>
        </a>
        <a href="dishes.php" class="s-link <?= $current_page === 'dishes.php' ? 'active' : '' ?>">
            <i class="bi bi-egg-fried"></i><span>Dishes</span>
        </a>
        <a href="beverages.php" class="s-link <?= $current_page === 'beverages.php' ? 'active' : '' ?>">
            <i class="bi bi-cup-hot-fill"></i><span>Beverage Studio</span>
        </a>

        <div class="nav-label">Operations</div>
        <a href="orders.php" class="s-link <?= $current_page === 'orders.php' ? 'active' : '' ?>">
            <i class="bi bi-bag-check-fill"></i><span>Orders</span>
        </a>
        <a href="deals.php" class="s-link <?= $current_page === 'deals.php' ? 'active' : '' ?>">
            <i class="bi bi-tags-fill"></i><span>Deal of the Day</span>
        </a>
        <a href="reservations.php" class="s-link <?= $current_page === 'reservations.php' ? 'active' : '' ?>">
            <i class="bi bi-calendar-heart-fill"></i><span>Reservations</span>
        </a>
        <a href="tables.php" class="s-link <?= $current_page === 'tables.php' ? 'active' : '' ?>">
            <i class="bi bi-pin-map-fill"></i><span>Tables</span>
        </a>
        <a href="reviews.php" class="s-link <?= $current_page === 'reviews.php' ? 'active' : '' ?>">
            <i class="bi bi-star-fill"></i><span>Reviews</span>
        </a>
        <a href="ai-analytics.php" class="s-link <?= $current_page === 'ai-analytics.php' ? 'active' : '' ?>">
            <i class="bi bi-stars"></i><span>AI Analytics</span>
        </a>

        <div class="nav-label">Account</div>
        <a href="change-password.php" class="s-link <?= $current_page === 'change-password.php' ? 'active' : '' ?>">
            <i class="bi bi-shield-lock-fill"></i><span>Change Password</span>
        </a>
        <a href="../index.php" target="_blank" class="s-link">
            <i class="bi bi-box-arrow-up-right"></i><span>Live Website</span>
        </a>
    </nav>

    <div class="sidebar-footer">
        <div class="admin-user-pill">
            <div class="admin-avatar"><i class="bi bi-person-fill"></i></div>
            <div>
                <div class="u-name"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></div>
                <div class="u-role">Administrator</div>
            </div>
            <a href="logout.php" class="logout-btn" title="Logout"><i class="bi bi-box-arrow-right"></i></a>
        </div>
    </div>
</aside>

<!-- Mobile overlay -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Main wrapper -->
<div class="admin-main-wrap">

    <!-- Topbar -->
    <header class="admin-topbar">
        <div class="d-flex align-items-center gap-3">
            <button class="mobile-toggle" id="toggleSidebarBtn"><i class="bi bi-list"></i></button>
            <h1 class="topbar-title mb-0"><?= isset($page_title) ? htmlspecialchars($page_title) : 'Dashboard' ?></h1>
        </div>
        <div class="d-flex align-items-center gap-3">
            <span class="topbar-date d-none d-md-block"><i class="bi bi-calendar3 me-1"></i><?= date('D, d M Y') ?></span>
            <a href="../index.php" target="_blank" class="topbar-btn">
                <i class="bi bi-globe2"></i><span class="d-none d-sm-inline">Customer Site</span>
            </a>
        </div>
    </header>

    <!-- Page Content -->
    <main class="admin-content">
