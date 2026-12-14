# ZOVIO Security Hardening Summary

This document summarizes the implemented and verified security hardening controls applied across **Phases 5A–5D**.

## 1. Access Control & Authentication Hardening
- **Centralized Admin Guard (`admin/auth.php`):** Enforces `$_SESSION['admin_logged_in']` before any `GET` or `POST` handler executes across all 9 admin management pages (`SEC-01`).
- **Review Ownership (`submit-review.php`):** Enforces `$_SESSION['user_id']` (`401`) and verifies `orders.user_id === $_SESSION['user_id']` (`403`) before inserting or updating `order_reviews` (`SEC-02`).
- **Receipt Ownership (`order-success.php`, `reservation-success.php`):** Restricts receipt access to the owning customer (`user_id`) or an authenticated admin (`SEC-03`).

## 2. Business Logic & Input Hardening
- **Server-Side Cart Price Validation (`checkout.php`):** Validates `dishes` IDs, `custom_bev_<id>` (`beverage_studio_items`), `custom_<ts>` custom studio drinks + canonical add-ons, and `side_<slug>` upsells against server-side prices; rejects unrecognized items (`SEC-04`).
- **CSRF Protection & Safe Redirects (`includes/csrf.php`):** Enforces `hash_equals()` session CSRF tokens across all customer/admin `POST` forms and `submit-review.php`, and restricts `redirect_to` via `safe_redirect_target()` (`SEC-06`).
- **POST-Only Admin Mutations:** Converted all admin delete and toggle links from `GET` to `POST` + CSRF forms (`SEC-07`).

## 3. Configuration & Credential Hygiene
- **Removed Exposed Credentials (`login.php`):** Deleted the HTML comment containing default admin credentials (`SEC-05`).
- **Externalized DB Config (`config/local.php`, `config/db.php`):** Moved DB credentials out of `config/db.php` with `getenv()` support, added `config/.htaccess` (`403 Forbidden`), `config/local.example.php`, and `.gitignore` (`SEC-05`).
- **CLI Password Rotation (`config/rotate-admin-password.php`):** Provided a CLI-only rotation script (`403` over HTTP). *Operational action:* run via CLI with `ZOVIO_NEW_ADMIN_PASSWORD` when ready to rotate the existing `admins` row.
