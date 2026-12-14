# ZOVIO State Management

## 1. Client-Side State (`localStorage`)
| Key | Used By | Format & Purpose |
|---|---|---|
| `foods_inn_cart` | `index.php`, `category.php`, `popular-dishes.php`, `make-beverage.php`, `checkout.php`, `order-success.php`, `assets/js/zovio-ai.js` | JSON array of `{ id, name, price, qty, img }`. Cleared on `order-success.php`. |
| `zovio_theme` | `assets/js/theme-toggle.js` | `'light'` or `'dark'`, applied to `document.documentElement.setAttribute('data-theme', theme)`. |

## 2. Server-Side State (`$_SESSION`)
- **Customer Session Keys:** `user_id`, `user_name`, `user_email`, `user_phone` (set in `login.php` and `register.php`, cleared in `logout.php`).
- **Admin Session Keys:** `admin_logged_in`, `admin_id`, `admin_username`, `admin_email` (set in `admin/login.php`, cleared in `admin/logout.php`).
- **ZOVIO AI Conversation Context:** `$_SESSION['zovio_ai_context']` in `api/zovio-ai.php` stores `mood`, `budget_min`, `budget_max`, `meal_timing`, `category`, `diet`, `spice`, `avoid`, `meal_size`, `order_style`, `exclude_ids`, `last_ids`, `last_min_price` across multi-turn follow-ups.

## 3. In-Memory JS State
- `wizardState` inside `assets/js/zovio-ai.js` tracks the 5-step guided wizard selections before posting to `api/zovio-ai.php`.
