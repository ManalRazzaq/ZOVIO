# ZOVIO System Architecture

## 1. Architectural Pattern
ZOVIO uses a **monolithic, page-controller PHP architecture** running on Apache + PHP + MySQL (XAMPP):
- Each `.php` file acts as both HTTP controller (handling `POST`/`GET` actions at the top) and HTML view template (rendering Bootstrap 5 UI with embedded `<style>` and `<script>`).
- Shared database initialization lives in `config/db.php`.
- Asynchronous JSON interactions are served by `api/zovio-ai.php` and `submit-review.php`.

## 2. Module Boundaries

```text
+-------------------------------------------------------------------+
|                        Customer Browser                           |
|  Bootstrap 5.3.3 | localStorage (foods_inn_cart, zovio_theme)     |
|  zovio-ai.js (Floating Widget) | theme-toggle.js                  |
+-----------------+-------------------------+-----------------------+
                  | HTML/Form POST          | fetch() JSON
                  v                         v
+---------------------------------+  +------------------------------+
|     Customer PHP Pages (/)      |  |       JSON Endpoints         |
|  index.php, category.php        |  |  api/zovio-ai.php            |
|  popular-dishes.php             |  |  submit-review.php           |
|  make-beverage.php              |  +--------------+---------------+
|  checkout.php, order-success.php|                 |
|  reservations.php               |                 |
|  customer-dashboard.php         |                 |
|  login.php, register.php        |                 |
+-----------------+---------------+                 |
                  |                                 |
+-----------------v---------------------------------v---------------+
|                    Admin Portal (/admin)                          |
|  index.php, categories.php, dishes.php, beverages.php             |
|  orders.php, reservations.php, tables.php, reviews.php            |
|  ai-analytics.php, login.php, logout.php, header.php, footer.php  |
+---------------------------------+---------------------------------+
                                  | PDO (utf8mb4)
                                  v
+-------------------------------------------------------------------+
|                  MySQL: restaurant_db (11 tables)                 |
|               Auto-provisioned & seeded by config/db.php          |
+-------------------------------------------------------------------+
```

## 3. Key Request Flows
- **Ordering Flow:** Customer adds items to `localStorage` (`foods_inn_cart`) -> `checkout.php` (requires `$_SESSION['user_id']`) -> validates `dishes` prices -> inserts `orders` + `order_items` in a PDO transaction -> redirects to `order-success.php?id=...` (which clears `foods_inn_cart`).
- **Reservation Flow:** Customer submits `reservations.php` (requires `$_SESSION['user_id']`) -> queries `restaurant_tables` for `capacity >= guest_count`, matching `seating_area` (with fallback), excluding booked `pending`/`confirmed` slots -> inserts `reservations` as `confirmed` -> redirects to `reservation-success.php?ref=...`.
- **ZOVIO AI Flow:** `assets/js/zovio-ai.js` sends JSON to `api/zovio-ai.php` -> fetches live `dishes` & `beverage_studio_items` -> parses NL/wizard preferences -> ranks/builds combo -> logs to `ai_chat_logs` -> returns JSON cards.
