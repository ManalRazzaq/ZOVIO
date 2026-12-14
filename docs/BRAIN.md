# ZOVIO Brain & Master Execution Plan

## 1. Project Identity
- **System Name:** ZOVIO Restaurant Ordering, Dine-In & AI Assistant System
- **Workspace Root:** `c:\xampp\htdocs\restaurant_system`
- **Tech Stack:** Vanilla PHP (PDO MySQL), MySQL/MariaDB (`restaurant_db`), HTML5, CSS3, Bootstrap 5.3.3, Bootstrap Icons 1.11.3, Vanilla JavaScript (`localStorage` + `fetch`).
- **Current Status:** Existing application already developed and functional at the code level; runtime verification against live XAMPP/MySQL has **not** yet been executed in this documentation phase.

---

## 2. Core System Capabilities (Observed)
1. **Customer Storefront & Menu:** Dynamic category browsing (`index.php`, `category.php`, `popular-dishes.php`) with dish customizer modal and `localStorage` cart (`foods_inn_cart`).
2. **Live Coffee & Beverage Studio:** Interactive drink builder (`make-beverage.php`) backed by `beverage_studio_items` (`coffee`, `smoothie`, `juice`, `tea`).
3. **COD Ordering & Tracking:** Transactional checkout (`checkout.php`), order confirmation & status tracker (`order-success.php`), and customer order reviews (`submit-review.php`).
4. **Dine-In Table Reservations:** Automated table allocation by guest count, seating area preference, and time-slot availability (`reservations.php`, `reservation-success.php`).
5. **Customer Portal:** Registration, login, profile/password management, and order/reservation history (`register.php`, `login.php`, `customer-dashboard.php`, `logout.php`).
6. **ZOVIO AI Recommendation Engine:** Deterministic rule-based & regex NLP food assistant (`api/zovio-ai.php`, `assets/js/zovio-ai.js`, `includes/zovio-ai-widget.php`) supporting a 5-step wizard, natural language chat, Surprise Me, Smart Budget Combo Builder, and analytics logging (`ai_chat_logs`).
7. **Admin Management Portal:** Dashboard (`admin/index.php`), Categories (`admin/categories.php`), Dishes (`admin/dishes.php`), Beverages (`admin/beverages.php`), Orders (`admin/orders.php`), Reservations (`admin/reservations.php`), Tables (`admin/tables.php`), Reviews (`admin/reviews.php`), and AI Analytics (`admin/ai-analytics.php`).

---

## 3. Master Execution Plan

| Phase | Objective | Status | Primary Outputs |
|---|---|---|---|
| **Phase 0: Discovery** | Full static inspection of all project files, schema, AI engine, and security posture | **Completed** | Initial Project Analysis Report |
| **Phase 1: Agent System** | Define 8 specialized agent role blueprints and handoff rules in `docs/agents/` | **Completed (Docs)** | `docs/agents/*.md` (documentation blueprints; not active Antigravity workspace configs) |
| **Phase 2: Documentation** | Produce architecture, DB schema, API, design, state, and operations docs | **Completed** | `docs/architecture/*`, `docs/operations/*` |
| **Phase 3: Security Audit** | Document all 7 discovered vulnerabilities honestly as **OPEN / UNRESOLVED** | **Completed (Audit)** | `docs/security/SECURITY_AUDIT.md`, `THREAT_MODEL.md`, `SECURITY_CHECKLIST.md` |
| **Phase 4: Remediation & Testing** | Execute security fixes, runtime XAMPP/MySQL verification, and regression tests | **Pending User Approval** | Prompts ready in `docs/prompts/` |
| **Phase 5: Future Enhancements** | Implement CSRF, online payments, password reset, notifications, and optional LLM integration | **Planned** | `docs/operations/ROADMAP.md`, `FUTURE_SCALABILITY.md` |

---

## 4. Immediate Priorities Before Production
1. **Fix Critical Admin Auth Guard Bypass** (move auth check before `POST`/`GET` handlers in all `admin/*.php` files).
2. **Fix Unauthenticated Review Overwrite** in `submit-review.php` and **IDOR** on `order-success.php` / `reservation-success.php`.
3. **Validate Beverage/Custom Item Prices Server-Side** in `checkout.php`.
4. **Remove Hardcoded Admin Credentials** from HTML comments in `login.php` and externalize DB credentials from `config/db.php`.
5. **Add CSRF Tokens & Open-Redirect Validation** across all forms and redirects.
6. **Run Live Verification** on XAMPP Apache + MySQL (`restaurant_db`).
