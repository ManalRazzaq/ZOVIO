# ZOVIO System Requirements

## 1. Functional Requirements (Mapped to Actual Implementation)

| ID | Requirement | Status | Evidence |
|---|---|---|---|
| **FR-01** | Browse active food categories & dishes | **Implemented** | `index.php`, `category.php`, `popular-dishes.php` |
| **FR-02** | Customize dishes & manage persistent cart | **Implemented** | `openCustomizerModal()`, `foods_inn_cart` in `localStorage` |
| **FR-03** | Live Coffee & Beverage Studio | **Implemented** | `make-beverage.php`, `beverage_studio_items` table |
| **FR-04** | Customer registration, login & profile portal | **Implemented** | `register.php`, `login.php`, `logout.php`, `customer-dashboard.php` |
| **FR-05** | Authenticated COD checkout & order tracking | **Implemented** | `checkout.php` (free delivery >= Rs. 1500), `order-success.php` |
| **FR-06** | Dine-in table reservation with auto-allocation | **Implemented** | `reservations.php`, `reservation-success.php`, `restaurant_tables` |
| **FR-07** | Post-order customer ratings & reviews | **Implemented** | `submit-review.php`, `order_reviews`, `admin/reviews.php` |
| **FR-08** | ZOVIO AI food assistant (wizard, chat, combo, surprise) | **Implemented** | `api/zovio-ai.php`, `assets/js/zovio-ai.js`, `includes/zovio-ai-widget.php` |
| **FR-09** | Admin CRUD for categories, dishes, beverages, tables, orders, reservations, AI stats | **Implemented** | `admin/*.php` |
| **FR-10** | Light/Dark theme persistence | **Implemented** | `assets/js/theme-toggle.js`, `assets/css/dark-mode.css` |
| **FR-11** | Online payment gateway (Cards / JazzCash / Easypaisa) | **Missing** | Only `'Cash on Delivery (COD)'` exists in `checkout.php` |
| **FR-12** | Password reset & Email/SMS notifications | **Missing** | No recovery or SMTP/SMS integration present |
| **FR-13** | External LLM (Gemini / OpenAI) integration | **Missing** | ZOVIO AI is local regex/rule-based |

## 2. Non-Functional Requirements

| ID | Requirement | Status | Notes |
|---|---|---|---|
| **NFR-01** | SQL injection prevention | **Implemented** | PDO prepared statements with `ATTR_EMULATE_PREPARES => false` |
| **NFR-02** | Password hashing | **Implemented** | `PASSWORD_BCRYPT` (`password_hash` / `password_verify`) |
| **NFR-03** | Admin route & action authorization | **Partially Implemented** | `admin/header.php` guard runs *after* POST/GET handlers (`SEC-01`) |
| **NFR-04** | CSRF & IDOR protection | **Missing** | No CSRF tokens; receipt pages & `submit-review.php` lack ownership checks |
| **NFR-05** | Runtime environment verification | **Needs Verification** | Live XAMPP Apache/MySQL execution not yet verified |
