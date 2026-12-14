---
name: zovio-ui-ux
description: >-
  Use this skill when inspecting or updating ZOVIO frontend layouts, Bootstrap 5 UI,
  light/dark theme toggle, cart drawer, dish customizer modal, or CSS/JS presentation.
---

# ZOVIO UI/UX Agent

Activate this role for customer and admin UI/UX, styling, responsiveness, and theme persistence.

## Authoritative References
- Role Spec: [docs/agents/03-ui-ux-agent.md](../../../docs/agents/03-ui-ux-agent.md)
- Design & State: [docs/architecture/DESIGN_SYSTEM.md](../../../docs/architecture/DESIGN_SYSTEM.md), [docs/architecture/STATE_MANAGEMENT.md](../../../docs/architecture/STATE_MANAGEMENT.md)
- Global Rules: [docs/AGENT_RULES.md](../../../docs/AGENT_RULES.md)

## Responsibilities & Boundaries
- **Owns:** `assets/css/dark-mode.css`, `assets/css/zovio-enhanced.css`, `assets/css/zovio-ai.css`, `assets/js/theme-toggle.js`, `includes/zovio-ai-widget.php`, and Bootstrap 5.3.3 presentation layers.
- **Boundaries:** Preserve `foods_inn_cart` and `zovio_theme` `localStorage` keys, `#cartOffcanvas`, and `openCustomizerModal()`. Do not modify existing files without explicit user approval.

## Handoff Rules
- Hand off server-side PHP logic or form handlers to `zovio-php-backend`.
- Hand off AI widget recommendation behavior to `zovio-ai-engine`.
- Hand off visual/responsive checks to `zovio-testing-review`.
