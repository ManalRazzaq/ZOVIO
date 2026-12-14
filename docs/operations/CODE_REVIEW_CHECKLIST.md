# ZOVIO Code Review Checklist

Every code change must pass this checklist before acceptance:

## 1. Security
- [ ] Auth guard executes **before** any `POST`/`GET` state-changing logic.
- [ ] Ownership check enforced for user-specific records (`orders`, `reservations`, `order_reviews`).
- [ ] All prices and totals calculated/verified server-side from MySQL.
- [ ] CSRF token validated on all `POST` endpoints.
- [ ] All HTML output escaped with `htmlspecialchars()`.
- [ ] No hardcoded credentials or sensitive comments in HTML/PHP.

## 2. Database & Backend
- [ ] PDO prepared statements used for all dynamic values.
- [ ] Multi-table writes (e.g., `orders` + `order_items`) wrapped in `beginTransaction()` / `commit()` / `rollBack()`.
- [ ] Error messages logged safely without leaking raw SQL/schema to users.

## 3. Frontend & Compatibility
- [ ] `foods_inn_cart` (`localStorage`) schema (`{ id, name, price, qty, img }`) preserved.
- [ ] `zovio_theme` dark/light mode styling intact.
- [ ] Bootstrap 5.3.3 responsive layout verified on mobile and desktop.

## 4. Documentation Sync
- [ ] `docs/TASKS.md`, `docs/security/SECURITY_AUDIT.md`, or `docs/architecture/DATABASE_SCHEMA.md` updated if scope changed.
