# ZOVIO API Specifications

ZOVIO exposes two JSON endpoints. No other REST or GraphQL APIs exist in the codebase.

---

## 1. ZOVIO AI Endpoint — `POST /api/zovio-ai.php`
- **Content-Type:** `application/json` (falls back to `$_POST` if JSON body is not an array).
- **Session:** Uses PHP session (`$_SESSION['zovio_ai_context']`, `$_SESSION['user_id']`, `session_id()`).
- **Data Source:** Live MySQL `dishes` (`is_available = 1` & `categories.is_active = 1`) + `beverage_studio_items` (`is_active = 1`).

### Supported `action` Values
1. **`welcome`**
   - Request: `{ "action": "welcome", "local_hour": 14 }`
   - Response: `{ "success": true, "auto_timing": "Lunch", "categories": [...], "welcome_message": "..." }`
2. **`wizard_recommend`**
   - Request: `{ "action": "wizard_recommend", "local_hour": 19, "mood": "Tired", "budget_min": 500, "budget_max": 1200, "meal_timing": "Dinner", "category": "Burgers", "diet": "any", "spice": "spicy", "avoid": "prawns", "meal_size": "full", "order_style": "combo" }`
   - Response: `{ "success": true, "reply": "...", "dishes": [...], "combo": {...}|null, "auto_timing": "...", "context": {...} }`
3. **`surprise`**
   - Request: `{ "action": "surprise", "budget_max": 1500, "local_hour": 20 }`
   - Response: 3 randomized available items within budget.
4. **`chat` (default)**
   - Request: `{ "action": "chat", "message": "I have Rs. 1000, suggest a complete dinner", "local_hour": 20 }`
   - Response: Ranked dishes (up to 4), optional `combo` object (`items`, `total_price`, `budget`, `remaining_budget`), and updated `context`.

---

## 2. Order Review Endpoint — `POST /submit-review.php`
- **Content-Type:** `application/x-www-form-urlencoded` / `multipart/form-data` (`$_POST`).
- **Parameters:**
  - `order_id` (`int`, required)
  - `rating` (`int`, 1–5, default 5)
  - `food_rating` (`int`, defaults to `rating`)
  - `delivery_rating` (`int`, defaults to `rating`)
  - `tags[]` (`array|string`, optional)
  - `comment` (`string`, optional)
- **Behavior:** Checks if `order_id` exists in `orders`; inserts into or updates `order_reviews`.
- **Response:** `{ "success": true|false, "message": "...", "rating": 5 }`
- **Security Note:** Currently **unauthenticated** (`SEC-02` in `SECURITY_AUDIT.md`).
