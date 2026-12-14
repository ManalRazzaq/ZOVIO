# ZOVIO Database & Code Migration Strategy

## 1. Current State
Currently, `config/db.php` performs runtime schema provisioning (`CREATE DATABASE IF NOT EXISTS`, `CREATE TABLE IF NOT EXISTS`, `ALTER TABLE` wrapped in `try/catch`) and auto-seeding on every request.

## 2. Safe Migration Principles
1. **Never drop or truncate existing tables** (`restaurant_db`) during application updates.
2. **Separate Schema from Runtime:** Gradually move DDL (`CREATE TABLE`, `ALTER TABLE`) and seeders out of `config/db.php` into dedicated, versioned SQL files (e.g., `database/migrations/001_initial_schema.sql`, `002_security_indexes.sql`).
3. **Backup First:** Always export `restaurant_db` via `mysqldump` before running any schema alteration.
4. **Backward-Compatible Alterations:** Add new columns as `NULL` or with safe `DEFAULT` values so existing PHP controllers continue working during incremental updates.
5. **Code Refactoring Order:** Extract shared helpers (`admin/auth.php`, `includes/csrf.php`) first without altering URL routes so bookmarks and form actions remain intact.
