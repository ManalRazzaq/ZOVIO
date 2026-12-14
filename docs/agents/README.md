# ZOVIO AI Agent System — Overview & Handoff Protocol

> [!IMPORTANT]
> **Role Documentation vs. Active Antigravity Workspace Configurations**
> The files in `docs/agents/` are **role specifications and workflow blueprints** for AI-assisted development on ZOVIO. They are **not** active Antigravity IDE agent definitions, rules, or hooks. Currently, the ZOVIO repository contains **no** active Antigravity workspace configuration files (`.agent/`, `.gemini/`, etc.).

---

## Agent Roster

| # | Agent | Primary Ownership | Spec File |
|---|---|---|---|
| 01 | **Master Orchestrator Agent** | Task routing, rule enforcement, cross-agent handoffs | [01-master-orchestrator.md](01-master-orchestrator.md) |
| 02 | **Software Architect Agent** | System boundaries, modularity, dependency & migration design | [02-software-architect.md](02-software-architect.md) |
| 03 | **UI/UX Agent** | Bootstrap 5 views, `dark-mode.css`, `zovio-enhanced.css`, `theme-toggle.js` | [03-ui-ux-agent.md](03-ui-ux-agent.md) |
| 04 | **PHP Backend & API Agent** | Root & `admin/` PHP controllers, `checkout.php`, `reservations.php`, `submit-review.php` | [04-php-backend-api-agent.md](04-php-backend-api-agent.md) |
| 05 | **Database Agent** | `config/db.php`, `restaurant_db` schema (11 tables), PDO queries, migrations | [05-database-agent.md](05-database-agent.md) |
| 06 | **Security Agent** | Auth guards, CSRF, IDOR, price validation, `SECURITY_AUDIT.md` | [06-security-agent.md](06-security-agent.md) |
| 07 | **ZOVIO AI Agent** | `api/zovio-ai.php`, `assets/js/zovio-ai.js`, `includes/zovio-ai-widget.php`, `ai-analytics.php` | [07-zovio-ai-agent.md](07-zovio-ai-agent.md) |
| 08 | **Testing & Code Review Agent** | Verification plans, XAMPP runtime checks, code review gates | [08-testing-code-review-agent.md](08-testing-code-review-agent.md) |

---

## Standard Handoff Protocol
1. **Intake:** Master Orchestrator reads `docs/BRAIN.md`, `docs/TASKS.md`, and `docs/AGENT_RULES.md`.
2. **Design & Risk Check:** Software Architect + Security Agent review impact on boundaries and `SECURITY_AUDIT.md`.
3. **Implementation:** Domain agent(s) (UI/UX, PHP Backend, Database, ZOVIO AI) propose or apply scoped changes.
4. **Verification:** Testing & Code Review Agent runs checks against `docs/operations/CODE_REVIEW_CHECKLIST.md` and `docs/operations/TESTING_STRATEGY.md`.
5. **Documentation Sync:** Update `docs/TASKS.md` and `docs/DECISION_LOG.md` only after verified completion.
