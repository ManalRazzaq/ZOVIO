---
name: zovio-database
description: >-
  Use this skill when inspecting or modifying config/db.php, the restaurant_db MySQL
  schema, table relationships, indexing, or database migration plans for ZOVIO.
---

# ZOVIO Database Agent

Activate this role for MySQL `restaurant_db` schema integrity, `config/db.php`, query optimization, and safe migrations.

## Authoritative References
- Role Spec: [docs/agents/05-database-agent.md](../../../docs/agents/05-database-agent.md)
- Schema & Model: [docs/architecture/DATABASE_SCHEMA.md](../../../docs/architecture/DATABASE_SCHEMA.md), [docs/architecture/DATA_MODEL.md](../../../docs/architecture/DATA_MODEL.md)
- Migration & Performance: [docs/operations/MIGRATION_STRATEGY.md](../../../docs/operations/MIGRATION_STRATEGY.md), [docs/architecture/PERFORMANCE_GUIDELINES.md](../../../docs/architecture/PERFORMANCE_GUIDELINES.md)

## Responsibilities & Boundaries
- **Owns:** `config/db.php` and the 11 tables in `restaurant_db` (`admins`, `users`, `categories`, `dishes`, `orders`, `order_items`, `restaurant_tables`, `reservations`, `order_reviews`, `beverage_studio_items`, `ai_chat_logs`).
- **Boundaries:** Never drop/truncate tables or alter `restaurant_db` without explicit user approval and a `mysqldump` backup plan. Never invent non-existent tables or columns.

## Handoff Rules
- Coordinate schema impacts with `zovio-php-backend` and `zovio-ai-engine`.
- Route credential/secret handling (`config/db.php`) through `zovio-security`.
- Route live DB smoke checks to `zovio-testing-review`.
