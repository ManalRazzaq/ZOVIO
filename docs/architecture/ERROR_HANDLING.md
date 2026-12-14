# ZOVIO Error Handling

## 1. Current Observed Patterns
- **Database Connection (`config/db.php`):** Uses `PDO::ERRMODE_EXCEPTION`. On connection failure, outputs a styled HTML error box displaying `$e->getMessage()` via `die(...)`.
- **Page Controllers (`checkout.php`, `login.php`, `register.php`, `reservations.php`, `admin/*.php`):** Catch `PDOException` / `Exception`, store `$error` or `$message` (often including `$e->getMessage()`), and render Bootstrap alerts.
- **Transactions (`checkout.php`):** Uses `$pdo->beginTransaction()`, `$pdo->commit()`, and `$pdo->inTransaction() -> $pdo->rollBack()` on failure.
- **JSON Endpoints:**
  - `api/zovio-ai.php`: Returns `{ success: false, reply: "...", dishes: [] }` on empty catalog/message; silently catches `ai_chat_logs` insert failures so chat responses still succeed.
  - `submit-review.php`: Returns `{ success: false, message: "..." }`.

## 2. Identified Gaps
1. Raw `$e->getMessage()` is exposed directly in HTML alerts and JSON responses, which can leak database schema/table details in production.
2. No centralized error logger (e.g., structured file logging) exists; errors are only shown in the UI or ignored in `logAiInteraction()`.
3. No custom `404` / `500` error pages or `.htaccess` error handling exist.
