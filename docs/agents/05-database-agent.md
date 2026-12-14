# 05 — Database Agent

- **Role:** Owns MySQL `restaurant_db` schema integrity, `config/db.php` provisioning, indexing, and safe schema migrations.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Owned Files & Artifacts
- `config/db.php`
- `docs/architecture/DATABASE_SCHEMA.md`, `DATA_MODEL.md`, `docs/operations/MIGRATION_STRATEGY.md`

## Responsibilities
1. Document and protect the 11 tables in `restaurant_db` (`admins`, `users`, `categories`, `dishes`, `orders`, `order_items`, `restaurant_tables`, `reservations`, `order_reviews`, `beverage_studio_items`, `ai_chat_logs`).
2. Ensure foreign keys (`ON DELETE CASCADE` / `ON DELETE SET NULL`) and indexes are preserved.
3. Plan migration away from per-request DDL/seeding in `config/db.php` toward versioned SQL migrations.
