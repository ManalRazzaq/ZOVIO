# Phase 4 Prompt 02 — Maintenance & Bug Fixes

Use this prompt for routine maintenance, UI fixes, or backend bug fixes on ZOVIO.

---

```markdown
You are maintaining the existing ZOVIO Restaurant Ordering, Dine-In & AI Assistant System (`c:\xampp\htdocs\restaurant_system`).
Read `docs/BRAIN.md`, `docs/AGENT_RULES.md`, and `docs/operations/CODE_REVIEW_CHECKLIST.md` before making changes.

Task: [Describe the specific bug or maintenance item here]

Constraints:
- Do not rebuild or restructure existing working pages.
- Preserve `foods_inn_cart` (`localStorage`), `zovio_theme` (`localStorage`), and `api/zovio-ai.php` JSON contracts.
- Use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) and `htmlspecialchars()` for all output.
- Do not introduce new Composer/npm dependencies unless explicitly approved.
- After fixing, test the affected flow and update `docs/TASKS.md` if status changed.
```
