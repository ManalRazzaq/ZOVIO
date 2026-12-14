# ZOVIO Security Verification Checklist

Use this checklist before any release or after applying security fixes. Do **not** check an item until verified in code and tested at runtime.

## Authentication & Authorization
- [ ] `admin/auth.php` (or equivalent) is required at line 1 of **all** `admin/*.php` files *before* any `POST` or `GET` action handler (`SEC-01`).
- [ ] Hardcoded admin credentials HTML comment removed from `login.php` (`SEC-05`).
- [ ] Default `ZovioAdmin` password rotated from `Admin@123`.
- [ ] `order-success.php` verifies `$_SESSION['user_id']` matches `orders.user_id` (or admin session) (`SEC-03`).
- [ ] `reservation-success.php` verifies `$_SESSION['user_id']` matches `reservations.user_id` (or admin session) (`SEC-03`).
- [ ] `submit-review.php` requires `$_SESSION['user_id']` and verifies order ownership (`SEC-02`).

## Input, Business Logic & CSRF
- [ ] `checkout.php` verifies prices of `beverage_studio_items` (`custom_bev_*`) and rejects arbitrary client-supplied prices (`SEC-04`).
- [ ] CSRF token generated per session and validated on all `POST` forms (`login.php`, `register.php`, `checkout.php`, `reservations.php`, `customer-dashboard.php`, `submit-review.php`, `admin/*.php`) (`SEC-06`).
- [ ] `redirect_to` in `login.php` and `register.php` restricted to relative local paths (`SEC-06`).
- [ ] Admin delete/toggle actions converted from `GET` to `POST` with CSRF protection (`SEC-07`).

## Data & Infrastructure
- [ ] DB credentials in `config/db.php` moved to environment/local non-committed config (`SEC-05`).
- [ ] Raw `PDOException::getMessage()` hidden from production UI/JSON responses.
- [ ] `uploads/` configured to block script execution (e.g., `.htaccess` `php_flag engine off` or equivalent).
