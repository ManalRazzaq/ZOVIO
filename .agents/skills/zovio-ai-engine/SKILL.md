---
name: zovio-ai-engine
description: >-
  Use this skill when working on the ZOVIO AI food recommendation engine,
  api/zovio-ai.php, assets/js/zovio-ai.js, zovio-ai-widget.php, or admin/ai-analytics.php.
---

# ZOVIO AI Engine Agent

Activate this role for the ZOVIO AI recommendation engine, regex/NLP parser, Smart Budget Combo Builder, floating chat widget, and AI analytics.

## Authoritative References
- Role Spec: [docs/agents/07-zovio-ai-agent.md](../../../docs/agents/07-zovio-ai-agent.md)
- API & State: [docs/architecture/API_SPECIFICATIONS.md](../../../docs/architecture/API_SPECIFICATIONS.md), [docs/architecture/STATE_MANAGEMENT.md](../../../docs/architecture/STATE_MANAGEMENT.md)
- Global Rules: [docs/AGENT_RULES.md](../../../docs/AGENT_RULES.md)

## Responsibilities & Boundaries
- **Owns:** `api/zovio-ai.php` (`welcome`, `wizard_recommend`, `surprise`, `chat`), `assets/js/zovio-ai.js`, `assets/css/zovio-ai.css`, `includes/zovio-ai-widget.php`, and `admin/ai-analytics.php`.
- **Boundaries:** Recommendations must remain grounded in live, available `dishes` (`is_available = 1` & active `categories`) and active `beverage_studio_items`. Preserve `foods_inn_cart` and `$_SESSION['zovio_ai_context']`. Do not modify files without explicit user approval.

## Handoff Rules
- Coordinate widget UI changes with `zovio-ui-ux`.
- Coordinate `ai_chat_logs` schema changes with `zovio-database`.
- Route API and widget verification to `zovio-testing-review`.
