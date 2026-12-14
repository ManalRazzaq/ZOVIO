# ZOVIO Design System

## 1. Brand Color Tokens (Observed in CSS)
- `--fi-red` / `--brand-red`: `#941a1a` (Primary brand red)
- `--fi-red-dark` / `--brand-red-dark`: `#731313` (Hover / gradient end)
- `--fi-red-light` / `--brand-red-light`: `#fceeee` (Subtle highlight)
- `--fi-gold`: `#e5a93b` (Accent)
- `--fi-cream`: `#faf9f6` (Light mode background)
- `--fi-ink`: `#1a1e21` (Light mode text)
- `--bg-body` (Admin): `#f7f8fa`, `--sidebar-width`: `260px`

## 2. Typography
Loaded via Google Fonts CDN:
- Customer pages: `Outfit`, `Plus Jakarta Sans`, `Inter`, `Bebas Neue`, `Bricolage Grotesque`.
- Admin pages: `Outfit` (headings) and `Plus Jakarta Sans` (body).

## 3. UI Frameworks & Components
- **Bootstrap 5.3.3** & **Bootstrap Icons 1.11.3** (CDN).
- **Theme System:** `assets/js/theme-toggle.js` + `assets/css/dark-mode.css` toggling `data-theme="dark"|"light"` on `<html>`.
- **Enhanced Drawer/Cart:** `assets/css/zovio-enhanced.css` + `#cartOffcanvas` Bootstrap Offcanvas.
- **ZOVIO AI Widget:** `includes/zovio-ai-widget.php` + `assets/css/zovio-ai.css` (`#zovioAiFab`, `#zovioAiWindow`, `#aiDishDetailModal`).
