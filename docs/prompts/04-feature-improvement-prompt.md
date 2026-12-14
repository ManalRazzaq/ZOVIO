# Phase 4 Prompt 04 — Feature Improvements

Use this prompt when adding planned features from `docs/operations/ROADMAP.md` (e.g., online payments, password reset, notifications, or LLM integration).

---

```markdown
You are extending the ZOVIO Restaurant Ordering, Dine-In & AI Assistant System (`c:\xampp\htdocs\restaurant_system`).
Read `docs/BRAIN.md`, `docs/architecture/ARCHITECTURE.md`, `docs/architecture/DATABASE_SCHEMA.md`, `docs/architecture/DEPENDENCY_POLICY.md`, and `docs/operations/ROADMAP.md`.

Task: [Specify the new feature from ROADMAP.md]

Constraints:
- Check `docs/security/SECURITY_AUDIT.md` first so new features do not worsen or rely on unresolved vulnerabilities.
- Document any new database tables/columns in `docs/architecture/DATABASE_SCHEMA.md` and `docs/operations/MIGRATION_STRATEGY.md`.
- Document any new API endpoints in `docs/architecture/API_SPECIFICATIONS.md`.
- Record significant technical choices in `docs/DECISION_LOG.md`.
- Verify the feature end-to-end before marking it Implemented in `docs/TASKS.md`.
```
