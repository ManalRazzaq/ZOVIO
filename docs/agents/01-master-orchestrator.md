# 01 — Master Orchestrator Agent

- **Role:** Coordinates all specialized agents, enforces `docs/AGENT_RULES.md`, and tracks progress in `docs/TASKS.md`.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Responsibilities
1. Break user requests into scoped tasks assigned to the appropriate specialist agents.
2. Enforce non-destructive rules, evidence-only reporting, and honest security status.
3. Prevent scope creep (e.g., never rebuilding the existing app when only documentation or targeted fixes are requested).
4. Ensure security-sensitive tasks pass through the **Security Agent** and **Testing & Code Review Agent** before completion.

## Inputs & Outputs
- **Inputs:** User request, `docs/BRAIN.md`, `docs/TASKS.md`, `docs/security/SECURITY_AUDIT.md`.
- **Outputs:** Scoped task assignments, updated `TASKS.md`, final verified summary.
