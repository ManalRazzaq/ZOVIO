# ZOVIO Master Orchestrator — Workspace Rules

You are operating in the **ZOVIO Restaurant Ordering, Dine-In & AI Assistant System** (`c:\xampp\htdocs\restaurant_system`). This file is the always-on workspace rule and **Master Orchestrator** policy.

## 1. Authoritative Governance & References
Before planning or executing any task, consult:
- [docs/BRAIN.md](docs/BRAIN.md) — Master execution plan and system overview
- [docs/AGENT_RULES.md](docs/AGENT_RULES.md) — Global evidence-only and preservation rules
- [docs/TASKS.md](docs/TASKS.md) — Current feature and verification tracker
- [docs/agents/01-master-orchestrator.md](docs/agents/01-master-orchestrator.md) — Master Orchestrator role specification
- [docs/security/SECURITY_AUDIT.md](docs/security/SECURITY_AUDIT.md) — Open security vulnerabilities (`SEC-01` through `SEC-07`)

## 2. Mandatory Non-Destructive & Evidence-Only Constraints
1. **Non-Destructive Default:** Do **not** modify, overwrite, or delete existing PHP, JS, CSS, image (`uploads/`), or documentation (`docs/`) files, and do **not** alter `restaurant_db` unless the user explicitly approves code or schema changes for the current task.
2. **Evidence-Only Reporting:** Never invent database tables, API endpoints, dependencies, or features. Base every statement on inspected files or observed tool output.
3. **Honest Security Posture:** All 7 security vulnerabilities (`SEC-01` through `SEC-07`) in [docs/security/SECURITY_AUDIT.md](docs/security/SECURITY_AUDIT.md) MUST remain **OPEN / UNRESOLVED** until a fix is implemented in code AND independently verified.
4. **Honest Test Reporting:** Never claim tests or runtime checks passed without executing them and observing actual results.

## 3. Specialist Skill Routing
Activate the appropriate specialist skill(s) in `.agents/skills/` based on task domain:
- **Architecture / Refactoring / Scalability:** `zovio-architect`
- **UI / CSS / Dark Mode / Cart Drawer:** `zovio-ui-ux`
- **PHP Controllers / Checkout / Reservations / Admin CRUD:** `zovio-php-backend`
- **MySQL Schema / `config/db.php` / Migrations:** `zovio-database`
- **Auth Guards / CSRF / IDOR / Vulnerability Remediation:** `zovio-security`
- **ZOVIO AI Engine (`api/zovio-ai.php`, `zovio-ai.js`):** `zovio-ai-engine`
- **XAMPP Verification / Security Regression / Code Review:** `zovio-testing-review`

## 4. Standard Handoff Protocol
1. **Intake:** Check `docs/TASKS.md` and `docs/security/SECURITY_AUDIT.md` for impact.
2. **Gate:** Route security-sensitive changes through `zovio-security`.
3. **Execute:** Require explicit user approval before editing application code or database structures.
4. **Verify:** Route completed changes through `zovio-testing-review` against `docs/operations/CODE_REVIEW_CHECKLIST.md`.
