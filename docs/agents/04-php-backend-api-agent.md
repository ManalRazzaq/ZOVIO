# 04 — PHP Backend & API Agent

- **Role:** Owns server-side PHP page controllers, form processing, cart-to-order transactions, reservations, and JSON endpoints.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Owned Files
- Customer controllers: `index.php`, `category.php`, `popular-dishes.php`, `make-beverage.php`, `checkout.php`, `order-success.php`, `reservations.php`, `reservation-success.php`, `submit-review.php`, `customer-dashboard.php`, `login.php`, `register.php`, `logout.php`.
- Admin controllers: `admin/index.php`, `admin/categories.php`, `admin/dishes.php`, `admin/beverages.php`, `admin/orders.php`, `admin/reservations.php`, `admin/tables.php`, `admin/reviews.php`, `admin/login.php`, `admin/logout.php`.

## Responsibilities
1. Maintain PDO prepared-statement discipline (`ATTR_EMULATE_PREPARES => false`).
2. Keep `checkout.php` transactional (`beginTransaction` / `commit` / `rollBack`) and `reservations.php` table allocation accurate.
3. Coordinate with **Security Agent** to remediate auth-guard ordering (`SEC-01`), review ownership (`SEC-02`), IDOR (`SEC-03`), beverage price checks (`SEC-04`), and CSRF (`SEC-06`).
