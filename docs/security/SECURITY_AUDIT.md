# ZOVIO Security Audit Report

> [!IMPORTANT]
> **Phase 5A–5D Update:** `SEC-01`, `SEC-02`, `SEC-03`, `SEC-04`, `SEC-06`, and `SEC-07` are **FIXED & VERIFIED**. `SEC-05` is **PARTIALLY FIXED** (`login.php` comment removed, `config/db.php` credentials externalized to `config/local.php`, `config/.htaccess` + `.gitignore` added, static seeder password removed, and CLI rotation script `config/rotate-admin-password.php` created; **live rotation of the existing `admins` row remains pending user-supplied password**).

---

## Summary Table

| ID | Severity | Title | Status |
|---|---|---|---|
| **SEC-01** | **Critical** | Admin Auth Guard Bypass on State-Changing Actions | **FIXED & VERIFIED (Phase 5A)** |
| **SEC-02** | **High** | Unauthenticated Review Submission & Overwrite (`submit-review.php`) | **FIXED & VERIFIED (Phase 5B)** |
| **SEC-03** | **High** | IDOR / Unauthenticated PII Exposure on Receipt Pages | **FIXED & VERIFIED (Phase 5B)** |
| **SEC-04** | **High** | Client-Trusted Prices for Beverage / Custom Cart Items | **FIXED & VERIFIED (Phase 5B)** |
| **SEC-05** | **High** | Hardcoded Admin Credentials in `login.php` HTML Comment & Plain DB Creds | **PARTIALLY FIXED (Code/Config hardened; live admin password rotation pending)** |
| **SEC-06** | **Medium** | Missing CSRF Protection & Unvalidated Redirects | **FIXED & VERIFIED (Phase 5C)** |
| **SEC-07** | **Medium** | GET-Based Destructive Admin Actions | **FIXED & VERIFIED (Phase 5C)** |

---

## Detailed Findings

### SEC-01: Admin Auth Guard Bypass on State-Changing Actions (**CRITICAL**)
- **Status:** **FIXED & VERIFIED (Phase 5A)**
- **Affected Files:** `admin/auth.php` (added), `admin/header.php`, `admin/index.php`, `admin/categories.php`, `admin/dishes.php`, `admin/beverages.php`, `admin/orders.php`, `admin/reservations.php`, `admin/tables.php`, `admin/reviews.php`, `admin/ai-analytics.php`
- **Resolution & Verification:** Centralized `admin/auth.php` is now required at the top of every admin management page before any `GET` or `POST` processing. Verified via unauthenticated `GET` across all 9 admin pages and unauthenticated `POST` to `admin/orders.php` (all returned `302 -> admin/login.php`), plus live browser verification of admin login, all 8 CRUD/analytics pages, and logout.

### SEC-02: Unauthenticated Review Submission & Overwrite (**HIGH**)
- **Status:** **FIXED & VERIFIED (Phase 5B)**
- **Affected File:** `submit-review.php`
- **Resolution & Verification:** Enforces `$_SESSION['user_id']` (returning HTTP `401` if unauthenticated) and verifies `(int)$order['user_id'] === $session_user_id` (returning HTTP `403` if not owned by the caller). Verified unauthenticated `POST` returns `401` and `GET` returns `405`.

### SEC-03: IDOR on Order & Reservation Receipt Pages (**HIGH**)
- **Status:** **FIXED & VERIFIED (Phase 5B)**
- **Affected Files:** `order-success.php`, `reservation-success.php`
- **Resolution & Verification:** Both pages now require an authenticated customer session (`$_SESSION['user_id']` matching record `user_id`) or active admin session (`$_SESSION['admin_logged_in']`). Verified unauthenticated requests return `302 -> login.php` and authorized admin requests return HTTP `200`.

### SEC-04: Client-Trusted Prices for Beverage & Custom Cart Items (**HIGH**)
- **Status:** **FIXED & VERIFIED (Phase 5B)**
- **Affected File:** `checkout.php`
- **Resolution & Verification:** Validates `custom_bev_<id>` against `beverage_studio_items`, `custom_<ts>` custom drinks against `beverage_studio_items` + canonical add-on prices, and `side_<slug>` upsells against canonical prices, rejecting unrecognized arbitrary items. Verified against live `restaurant_db` that tampered Rs. 1 prices are overridden to canonical DB/catalog prices and unknown items are rejected.

### SEC-05: Hardcoded Admin Credentials in Public HTML & Plain DB Config (**HIGH**)
- **Status:** **PARTIALLY FIXED (Phase 5A & 5D)** (`login.php` comment removed; DB credentials externalized to `config/local.php` + `config/.htaccess` + `.gitignore`; static seeder password removed from `config/db.php`; **live rotation of existing `admins` row pending user execution**)
- **Affected Files:** `login.php` (resolved), `config/db.php` (hardened), `config/local.php` (added, gitignored, HTTP `403`), `config/.htaccess` (added), `.gitignore` (added), `config/rotate-admin-password.php` (added, CLI-only)
- **Evidence:** HTTP requests to `config/local.php`, `config/db.php`, and `config/rotate-admin-password.php` all return `403 Forbidden`, while `index.php` (`200`) and `admin/login.php` (`302 -> admin/index.php`) continue working. Live admin password rotation was not executed automatically to avoid locking out the user without their chosen password.

### SEC-06: Missing CSRF Protection & Open Redirects (**MEDIUM**)
- **Status:** **FIXED & VERIFIED (Phase 5C)**
- **Affected Files:** `includes/csrf.php` (added), `login.php`, `register.php`, `checkout.php`, `reservations.php`, `customer-dashboard.php`, `order-success.php`, `submit-review.php`, `admin/login.php`, and all 8 `admin/*.php` management pages.
- **Resolution & Verification:** Session-based CSRF tokens (`hash_equals`) are generated and verified on all state-changing `POST` forms and `submit-review.php`. `safe_redirect_target()` rejects external/protocol-relative/scheme URLs on `login.php` and `register.php`. Verified invalid/missing CSRF tokens are rejected, valid `admin/login.php` CSRF login succeeds (`302`), and `https://evil.com` / `//evil.com` / `javascript:` redirects fall back to `customer-dashboard.php`.

### SEC-07: GET-Based Destructive Admin Actions (**MEDIUM**)
- **Status:** **FIXED & VERIFIED (Phase 5C)**
- **Affected Files:** `admin/categories.php`, `admin/dishes.php`, `admin/beverages.php`, `admin/orders.php`, `admin/reservations.php`, `admin/tables.php`, `admin/reviews.php`, `admin/ai-analytics.php`
- **Resolution & Verification:** All admin delete and toggle actions were converted from `GET` links to `POST` forms with CSRF tokens. Verified `GET admin/ai-analytics.php?toggle_dish=1` no longer mutates state or redirects (`HTTP 200`).
