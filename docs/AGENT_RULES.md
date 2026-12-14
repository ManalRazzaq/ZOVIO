# ZOVIO Global Agent Rules & Constraints

> [!NOTE]
> **Documentation vs. Active Workspace Configuration**
> This file (`docs/AGENT_RULES.md`) defines the governance rules for the ZOVIO documentation and agent system. It is **project documentation**, not an active Antigravity IDE sidecar/rule file. Active Antigravity workspace rules (if added later) would reside in Antigravity's designated configuration paths.

---

## 1. Evidence-Only Rule
- Every claim about files, symbols, database tables, columns, API endpoints, or behavior **must** be backed by direct inspection of the source code in `c:\xampp\htdocs\restaurant_system`.
- **Never** invent tables, endpoints, dependencies, or features that do not exist in the repository.
- Mark any runtime behavior that has not been executed against live Apache/MySQL as **Needs Verification**.

## 2. Preservation & Non-Destructive Rule
- Do not overwrite, delete, or refactor existing application source files (`.php`, `.js`, `.css`, `uploads/`) unless explicitly instructed and approved by the user for a specific task.
- Do not alter the live MySQL database (`restaurant_db`) during documentation or analysis phases.

## 3. Honest Security & Status Reporting
- Unresolved security vulnerabilities **must** remain documented as `OPEN / UNRESOLVED` until code changes are both implemented and verified.
- Never claim tests or checks have passed without actually running them and observing the results.
- Separate features strictly into:
  - **Implemented**
  - **Partially Implemented**
  - **Missing**
  - **Needs Verification**

## 4. Consistency Across Agents
- All 8 agents defined in `docs/agents/` must reference the exact same:
  - Table names (`admins`, `users`, `categories`, `dishes`, `orders`, `order_items`, `restaurant_tables`, `reservations`, `order_reviews`, `beverage_studio_items`, `ai_chat_logs`).
  - Cart storage key (`foods_inn_cart`) and theme storage key (`zovio_theme`).
  - API endpoints (`api/zovio-ai.php`, `submit-review.php`).
  - Security audit findings (`SEC-01` through `SEC-07` in [security/SECURITY_AUDIT.md](security/SECURITY_AUDIT.md)).

## 5. Code Quality Standards (For Future Implementation Phases)
- Use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) for all database queries.
- Escape all HTML output with `htmlspecialchars()`.
- Enforce authentication, authorization, and CSRF validation **before** executing any state-changing `POST` or `GET` logic.
- Keep `config/db.php` credentials out of version control or public templates.
