# ZOVIO Product & Engineering Roadmap

## Phase 1 — Security & Stability (Immediate Priority)
- Remediate `SEC-01` through `SEC-07` (`docs/security/SECURITY_AUDIT.md`).
- Execute full XAMPP/MySQL runtime verification (`docs/operations/TESTING_STRATEGY.md`).
- Optimize oversized images in `uploads/categories/` and `uploads/dishes/`.

## Phase 2 — Core Customer & Operations Enhancements
- **Password Recovery:** Forgot/reset password flow via tokenized email links.
- **Notifications:** Order status & table reservation confirmations via SMTP email / SMS gateway.
- **Online Payments:** Integrate JazzCash, Easypaisa, or Stripe alongside Cash on Delivery (COD).
- **Admin RBAC:** Separate roles (Super Admin, Kitchen Staff, Host/Reception).

## Phase 3 — ZOVIO AI & Analytics Enhancements
- Optional hybrid LLM integration (Gemini / OpenAI) with strict menu-catalog grounding (`dishes` + `beverage_studio_items`).
- Personalized recommendations based on past `orders` history for logged-in customers.
- Conversion tracking in `admin/ai-analytics.php` (AI-recommended items -> actual `order_items`).
