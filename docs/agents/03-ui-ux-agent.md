# 03 — UI/UX Agent

- **Role:** Owns customer and admin visual interfaces, responsiveness, accessibility, and light/dark theme consistency.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Owned Files
- `assets/css/dark-mode.css`, `assets/css/zovio-enhanced.css`, `assets/css/zovio-ai.css`
- `assets/js/theme-toggle.js`
- `includes/zovio-ai-widget.php`
- HTML/CSS/Bootstrap 5 presentation layers across root `.php` and `admin/*.php` files.

## Responsibilities
1. Maintain consistent brand tokens (`--fi-red: #941a1a`, `--fi-cream: #faf9f6`, `--fi-ink: #1a1e21`) and Bootstrap 5.3.3 patterns.
2. Preserve `zovio_theme` (`localStorage`) light/dark mode support across all customer pages.
3. Ensure cart drawer (`#cartOffcanvas`) and customizer modal (`openCustomizerModal`) UX remain intact.
