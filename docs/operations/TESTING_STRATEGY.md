# ZOVIO Testing Strategy

> [!NOTE]
> **Current Test Status:** No automated test suite exists in the repository, and no runtime tests have been executed yet. All runtime behaviors remain **Needs Verification**.

## 1. Testing Layers

### Layer 1 — Environment & Database Smoke Tests
- Verify Apache & MySQL are running in XAMPP.
- Hit `index.php` and confirm `config/db.php` connects to `127.0.0.1`, creates `restaurant_db`, provisions all 11 tables, and seeds default records (`admins`, `restaurant_tables`, `beverage_studio_items`).
- Verify `uploads/categories/`, `uploads/dishes/`, and `uploads/beverages/` permissions for image uploads.

### Layer 2 — Customer Functional E2E Flows
1. **Auth:** Register (`03XXXXXXXXX` phone + strong password), login, update profile/password in `customer-dashboard.php`, logout.
2. **Ordering:** Add dishes + custom beverage (`make-beverage.php`) to `foods_inn_cart` -> `checkout.php` -> verify subtotal, Rs. 150 delivery fee (< Rs. 1500) or free (>= Rs. 1500) -> `order-success.php` clears cart.
3. **Reservations:** Book table in `reservations.php` -> verify `restaurant_tables` allocation and slot conflict prevention on duplicate date/time.
4. **Reviews:** Submit rating via `order-success.php` -> `submit-review.php` -> verify in `admin/reviews.php`.
5. **ZOVIO AI:** Test `welcome`, `wizard_recommend`, `surprise`, and `chat` (including follow-ups and combo builder) -> verify `ai_chat_logs`.

### Layer 3 — Security Regression Tests (After Remediation)
- Verify unauthenticated `POST`/`GET` requests to `admin/*.php` return `302` to `admin/login.php` with **zero** DB mutations (`SEC-01`).
- Verify `submit-review.php` and receipt pages reject unauthorized users (`SEC-02`, `SEC-03`).
- Verify tampered beverage prices in `checkout.php` are rejected or overridden from `beverage_studio_items` (`SEC-04`).
- Verify CSRF rejection on missing/invalid tokens (`SEC-06`).
