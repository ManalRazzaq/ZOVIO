# ZOVIO Performance Guidelines

## 1. Observed Strengths
- `customer-dashboard.php`, `admin/orders.php`, and `admin/index.php` batch-fetch `order_items` and `order_reviews` using `WHERE order_id IN (...)` instead of N+1 per-order queries.
- `api/zovio-ai.php` executes a single catalog query for `dishes` and one for `beverage_studio_items` per request.

## 2. Observed Bottlenecks & Guidelines
1. **Per-Request DDL in `config/db.php`:** Every page load runs `CREATE DATABASE IF NOT EXISTS`, 11 `CREATE TABLE IF NOT EXISTS`, 6 `ALTER TABLE` (caught in `try/catch`), and multiple `SELECT COUNT(*)` seed checks. Move schema provisioning to a one-time setup/migration script for production.
2. **Large Unoptimized Uploads:** `uploads/categories/` contains images up to ~4.18 MB (`b3.jpg`, `slider1.jpg`) and `uploads/dishes/` contains images up to ~2.38 MB (`1795272107_dishes1.png`). Compress images (WebP/optimized JPEG) and add `loading="lazy"` on below-the-fold cards.
3. **Missing Query Indexes:** Add explicit indexes on `orders(user_id, status)`, `reservations(reservation_date, reservation_time, status)`, and `ai_chat_logs(created_at, query_type)` as data grows.
4. **External CDN Dependency:** Bootstrap and Google Fonts rely on external CDNs; consider local vendoring or `preconnect` + `Cache-Control` headers in Apache.
