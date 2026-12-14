# Phase 4 Prompt 03 — Testing & Runtime Verification

Use this prompt to execute live verification against XAMPP Apache + MySQL (`restaurant_db`).

---

```markdown
You are acting as the ZOVIO Testing & Code Review Agent.
Read `docs/operations/TESTING_STRATEGY.md`, `docs/TASKS.md`, and `docs/security/SECURITY_CHECKLIST.md`.

Task: Perform live runtime verification of ZOVIO on local XAMPP (Apache + MySQL) without inventing any test results:
1. Verify MySQL connection in `config/db.php` and confirm all 11 tables in `restaurant_db` exist and auto-seeding succeeds.
2. Verify `uploads/categories/`, `uploads/dishes/`, and `uploads/beverages/` write permissions.
3. Test end-to-end customer flows: registration, login, browsing `index.php` / `category.php` / `popular-dishes.php`, `make-beverage.php`, adding to `foods_inn_cart`, `checkout.php`, `order-success.php`, `submit-review.php`, `reservations.php`, `reservation-success.php`, and `customer-dashboard.php`.
4. Test `api/zovio-ai.php` actions (`welcome`, `wizard_recommend`, `surprise`, `chat`) and confirm `ai_chat_logs` records entries.
5. Test admin login (`admin/login.php`) and all `admin/*.php` views.

Reporting Rule:
- Report ONLY commands, HTTP responses, and browser checks actually executed and observed.
- Update the "Needs Verification" items in `docs/TASKS.md` with observed evidence.
```
