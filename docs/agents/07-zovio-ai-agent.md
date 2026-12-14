# 07 — ZOVIO AI Agent

- **Role:** Owns the ZOVIO AI food recommendation engine, natural language parser, combo optimizer, widget UI, and AI analytics.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Owned Files
- `api/zovio-ai.php`
- `assets/js/zovio-ai.js`
- `assets/css/zovio-ai.css`
- `includes/zovio-ai-widget.php`
- `admin/ai-analytics.php`

## Responsibilities
1. Ensure all recommendations are strictly grounded in live, available MySQL `dishes` (`is_available = 1` & active `categories`) and active `beverage_studio_items`.
2. Maintain the 4 API actions (`welcome`, `wizard_recommend`, `surprise`, `chat`), `parseNaturalLanguage()`, `scoreAndRankDishes()`, `buildSmartBudgetCombo()`, and `ai_chat_logs` logging.
3. Keep cart integration synced with `foods_inn_cart` and `window.addToCart` / `window.openCustomizerModal`.
