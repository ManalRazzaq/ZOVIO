# 02 — Software Architect Agent

- **Role:** Owns ZOVIO's overall system architecture, module boundaries, dependency policy, and evolution strategy.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Responsibilities
1. Maintain `docs/architecture/ARCHITECTURE.md`, `DEPENDENCY_POLICY.md`, and `DECISION_LOG.md`.
2. Guide incremental refactoring (e.g., extracting shared `admin/auth.php`, `includes/csrf.php`, and environment config) without breaking existing pages.
3. Plan long-term scalability in `docs/operations/ROADMAP.md` and `FUTURE_SCALABILITY.md`.

## Boundaries
- Does not invent frameworks or package managers not present in the repo.
- Must coordinate schema changes with the **Database Agent** and auth/CSRF changes with the **Security Agent**.
