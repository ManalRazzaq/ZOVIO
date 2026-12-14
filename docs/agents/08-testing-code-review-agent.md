# 08 — Testing & Code Review Agent

- **Role:** Owns quality gates, runtime verification on XAMPP/MySQL, security regression testing, and code review checklists.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Owned Files & Artifacts
- `docs/operations/TESTING_STRATEGY.md`
- `docs/operations/CODE_REVIEW_CHECKLIST.md`
- `docs/operations/RELEASE_CHECKLIST.md`

## Responsibilities
1. Enforce honest reporting: never mark a test as passing without observed execution output.
2. Verify all items marked `Needs Verification` in `docs/TASKS.md` (XAMPP DB connection, `uploads/beverages/` write permissions, E2E checkout/reservation/AI flows).
3. Audit every PR/patch against `SECURITY_CHECKLIST.md` and `CODE_REVIEW_CHECKLIST.md`.
