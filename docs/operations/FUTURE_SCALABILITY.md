# ZOVIO Future Scalability & Architecture Evolution

This document outlines how ZOVIO can scale beyond a single XAMPP instance while preserving existing functionality.

## 1. Codebase Modularization
- **Shared Core:** Extract `includes/auth_customer.php`, `admin/auth.php`, `includes/csrf.php`, and `includes/logger.php` to eliminate duplicated boilerplate across page controllers.
- **Separation of Concerns:** Gradually separate HTML templates from `POST`/`GET` business logic (or adopt a lightweight router/MVC structure) without breaking existing URLs.

## 2. Database & Storage Scaling
- **Eliminate Per-Request DDL:** Move table creation and seeding out of `config/db.php` into standalone migration scripts (`docs/operations/MIGRATION_STRATEGY.md`).
- **Indexing:** Add composite indexes on `orders(user_id, status, created_at)`, `reservations(reservation_date, reservation_time, status)`, and `ai_chat_logs(created_at, query_type)`.
- **Media & CDN:** Move `uploads/` to object storage / CDN and generate WebP thumbnails on upload; self-host or cache-pin Bootstrap/icon assets.

## 3. Session, Concurrency & Multi-Branch Readiness
- **Reservation Concurrency:** Wrap `reservations.php` table lookup + insert in a database transaction (`SELECT ... FOR UPDATE` or unique slot constraint) to prevent race conditions under concurrent bookings.
- **Session Store:** Move PHP sessions from local files to Redis/database if scaling horizontally behind a load balancer.
- **Multi-Branch Support:** Introduce a `branches` table linked to `restaurant_tables`, `orders`, `reservations`, and `admins` if ZOVIO expands to multiple locations.
