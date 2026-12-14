# Phase 4 Prompt 01 — Security Remediation

Use this prompt when instructing an AI agent to fix the 7 open security vulnerabilities documented in `docs/security/SECURITY_AUDIT.md`.

---

```markdown
You are acting as the ZOVIO Security Agent and PHP Backend & API Agent.
Read `docs/AGENT_RULES.md`, `docs/security/SECURITY_AUDIT.md`, and `docs/security/SECURITY_CHECKLIST.md` first.

Task: Remediate the 7 OPEN / UNRESOLVED vulnerabilities in `c:\xampp\htdocs\restaurant_system`:
1. SEC-01: Create `admin/auth.php` with the `$_SESSION['admin_logged_in']` guard and `require_once` it at the top of EVERY `admin/*.php` file (except `admin/login.php`) BEFORE any POST/GET handler.
2. SEC-02: Update `submit-review.php` to require `$_SESSION['user_id']` and verify that the target order belongs to that user.
3. SEC-03: Update `order-success.php` and `reservation-success.php` to require login and verify ownership (or active admin session).
4. SEC-04: Update `checkout.php` so `custom_bev_*` and beverage items are price-verified against `beverage_studio_items` in MySQL, rejecting arbitrary client-supplied prices.
5. SEC-05: Remove the hardcoded admin credentials HTML comment from `login.php` (lines 229-231).
6. SEC-06: Add session-based CSRF token generation/verification to all POST forms and validate `redirect_to` in `login.php` and `register.php` to allow only safe local paths.
7. SEC-07: Convert GET-based destructive/toggle admin actions (`delete`, `delete_id`, `toggle`, `toggle_avail`, `toggle_dish`) to POST forms with CSRF tokens.

Constraints:
- Preserve all existing UI, cart (`foods_inn_cart`), and database behavior.
- Do not modify `restaurant_db` schema.
- After editing, verify every change and update `docs/security/SECURITY_AUDIT.md` and `docs/TASKS.md` ONLY for items verified as fixed.
```
