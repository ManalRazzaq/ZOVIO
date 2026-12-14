# ZOVIO Task & Feature Tracker

## 1. Implemented Features
- [x] **Auto-Setup Database & Seeding** (`config/db.php`) — 11 tables, default admin, 8 tables, 21 beverages, sample reviews.
- [x] **Customer Storefront & Menu** (`index.php`, `category.php`, `popular-dishes.php`) — dynamic categories, popular dishes, customizer modal, `foods_inn_cart` drawer.
- [x] **Live Coffee & Beverage Studio** (`make-beverage.php`) — DB-driven categories (`coffee`, `smoothie`, `juice`, `tea`) with cart integration.
- [x] **Customer Auth & Dashboard** (`register.php`, `login.php`, `logout.php`, `customer-dashboard.php`) — bcrypt hashing, phone/password validation, order & reservation history, profile update.
- [x] **COD Checkout & Order Tracking** (`checkout.php`, `order-success.php`) — transactional order creation, free delivery >= Rs. 1500, 6-stage status tracking.
- [x] **Table Reservations & Auto-Allocation** (`reservations.php`, `reservation-success.php`) — capacity, seating area preference + fallback, time-slot conflict check.
- [x] **Order Reviews & Ratings** (`submit-review.php`, `admin/reviews.php`) — overall/food/delivery ratings, tags, comments.
- [x] **ZOVIO AI Recommendation Engine** (`api/zovio-ai.php`, `assets/js/zovio-ai.js`, `includes/zovio-ai-widget.php`) — 5-step wizard, regex/NLP chat, Surprise Me, Smart Budget Combo Builder, `ai_chat_logs`.
- [x] **Admin Panel** (`admin/index.php`, `categories.php`, `dishes.php`, `beverages.php`, `orders.php`, `reservations.php`, `tables.php`, `reviews.php`, `ai-analytics.php`).
- [x] **Light/Dark Theme Toggle** (`assets/js/theme-toggle.js`, `assets/css/dark-mode.css`).

## 2. Partially Implemented Features
- [x] **Admin Auth Guard Enforcement** (`SEC-01`) — `admin/auth.php` enforced at line 1 of all `admin/*.php` management pages before `GET`/`POST` handlers (verified in Phase 5A).
- [x] **Server-Side Price Verification** (`SEC-04`) — Enforced in `checkout.php` for `dishes`, `beverage_studio_items` (`custom_bev_*`, `custom_*` + add-ons), and canonical upsell sides (`side_*`) (verified in Phase 5B).
- [x] **Order/Reservation Receipt & Review Access Control** (`SEC-02`, `SEC-03`) — `submit-review.php`, `order-success.php`, and `reservation-success.php` enforce authentication and ownership (verified in Phase 5B).

## 3. Missing Features (Not Present in Codebase)
- [x] **CSRF Protection & Open-Redirect Validation** (`SEC-06`, `SEC-07`) — `includes/csrf.php` (`hash_equals` + `safe_redirect_target`) enforced across customer & admin forms, `submit-review.php`, and POST-only admin delete/toggle actions (verified in Phase 5C).
- [x] **Externalized DB Config & HTTP Protection** (`SEC-05` code/config) — Credentials moved from `config/db.php` to `config/local.php`, protected by `config/.htaccess` (`403`) and `.gitignore`; static seeder password removed (verified in Phase 5D).
- [x] **Password Reset / Forgot Password Flow** — Session-based (no SMTP/email needed): Step 1 verifies email + phone, Step 2 sets new password with live strength meter and 15-min session expiry.
- [x] **Authenticated Review Ownership Check** in `submit-review.php` (`SEC-02`) — Verified: `user_id` session match enforced before insert/update, 403 returned on mismatch.
- [x] **Online Payment Gateway** — JazzCash, Easypaisa (wallet TID + account), Debit/Credit Card (Demo Mode) implemented in `checkout.php`. Admin verifies payment in `admin/orders.php` via payment status dropdown. Payment reference stored and shown in order detail modal.
- [ ] **Email / SMS Order & Reservation Notifications**.
- [ ] **External LLM Integration** (Gemini / OpenAI) for ZOVIO AI.
- [ ] **Automated Test Suite** (PHPUnit / integration / browser tests).
- ~~**Live Admin Password Rotation** (`config/rotate-admin-password.php`) — Script removed; admin password managed via DB directly.~~

## 4. Needs Runtime Verification
- [ ] Live MySQL connection & `restaurant_db` auto-creation/seeding on XAMPP.
- [ ] Write permissions for `uploads/categories/`, `uploads/dishes/`, and on-demand `uploads/beverages/`.
- [ ] End-to-end checkout, reservation, review submission, and ZOVIO AI chat flows in a live browser.
- [ ] Availability of external Unsplash image URLs and CDN assets (`bootstrap`, `bootstrap-icons`, Google Fonts).
