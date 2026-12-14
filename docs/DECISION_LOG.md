# ZOVIO Architecture & Project Decision Log

This log records technical decisions observed directly in the existing ZOVIO codebase.

| ID | Decision | Observed Implementation | Rationale / Trade-off |
|---|---|---|---|
| **DEC-01** | Vanilla PHP + PDO without framework | Root `.php` controllers + `admin/*.php` + `config/db.php` | Zero dependency overhead on XAMPP; fast to deploy, but lacks built-in routing, CSRF middleware, and centralized auth guards. |
| **DEC-02** | Auto-provisioning DB schema in `config/db.php` | `CREATE DATABASE IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS`, and auto-seeding run on request | Enables instant local setup without manual `.sql` import; adds minor per-request DDL/count overhead and should be separated into migrations for production. |
| **DEC-03** | Client-side cart in `localStorage` | `foods_inn_cart` key shared across storefront, beverage studio, ZOVIO AI, and checkout | Works without server-side cart sessions before login; requires strict server-side price/item validation at `checkout.php`. |
| **DEC-04** | Deterministic rule-based ZOVIO AI | Regex NLP + weighted scoring + greedy combo builder in `api/zovio-ai.php` | Zero API cost, instant response, 100% grounded in live MySQL `dishes` & `beverage_studio_items`; limited to predefined keyword/regex patterns. |
| **DEC-05** | Cash on Delivery (COD) only | Hardcoded `'Cash on Delivery (COD)'` in `checkout.php` | Simplifies initial launch without payment gateway compliance; online payments remain a future enhancement. |
| **DEC-06** | CDN-hosted UI libraries & Google Fonts | Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Google Fonts loaded via CDN | Zero local asset bundling needed; requires internet access for styling/icons unless vendored locally. |
| **DEC-07** | Single-admin model with auto-seeded default | `admins` table seeded with `ZovioAdmin` / `admin@zovio.com` | Simple admin access; lacks RBAC (e.g., kitchen staff vs. super-admin) and requires immediate password rotation in production. |
