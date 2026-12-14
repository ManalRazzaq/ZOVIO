# ZOVIO Threat Model

## 1. Trust Boundaries
1. **Browser <-> Public Storefront / JSON APIs:** Untrusted input (`localStorage` `foods_inn_cart`, `cart_data` JSON, `api/zovio-ai.php` chat messages, `submit-review.php`, URL query params `?id=`, `?ref=`, `?redirect=`).
2. **Authenticated Customer <-> Customer Portal:** Authenticated via `$_SESSION['user_id']`, but receipt pages (`order-success.php`, `reservation-success.php`) and `submit-review.php` currently lack ownership enforcement.
3. **Unauthenticated Internet <-> `/admin/*`:** Admin actions execute before `admin/header.php` auth check (`SEC-01`).
4. **PHP Application <-> MySQL (`restaurant_db`):** Protected against SQLi via PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), except raw exception messages can leak schema info on error.

## 2. Primary Threats & Mitigations

| Threat | Current Exposure | Recommended Mitigation |
|---|---|---|
| **Unauthenticated Admin Takeover/Data Wipe** | **Critical** (`SEC-01`, `SEC-05`) | Move admin auth check to line 1 of every `admin/*.php` file; remove credentials comment from `login.php`; rotate default admin password. |
| **Order Price Tampering** | **High** (`SEC-04`) | Validate `custom_bev_*` prices against `beverage_studio_items` in `checkout.php`; reject unknown non-catalog items. |
| **PII Leakage (IDOR)** | **High** (`SEC-03`) | Enforce `$_SESSION['user_id'] === $order['user_id']` (or admin session) on `order-success.php` and `reservation-success.php`. |
| **Review Spoofing / Overwrite** | **High** (`SEC-02`) | Require `$_SESSION['user_id']` and verify order ownership in `submit-review.php`. |
| **CSRF & Phishing Redirects** | **Medium** (`SEC-06`, `SEC-07`) | Add per-session CSRF tokens to all forms; convert `GET` deletes/toggles to `POST`; allowlist `redirect_to` paths. |
| **Image Upload Abuse** | **Low** | Already uses `finfo_file` MIME check + sanitized filename; additionally enforce max file size and disable PHP execution in `uploads/`. |
