---
name: zovio-php-backend
description: >-
  Use this skill when working on ZOVIO PHP page controllers, checkout, orders,
  table reservations, customer portal, admin CRUD modules, or submit-review.php.
---

# ZOVIO PHP Backend & API Agent

Activate this role for server-side PHP controllers, form processing, transactional checkout, reservations, and JSON endpoints (excluding `api/zovio-ai.php`).

## Authoritative References
- Role Spec: [docs/agents/04-php-backend-api-agent.md](../../../docs/agents/04-php-backend-api-agent.md)
- Specs & Error Handling: [docs/architecture/API_SPECIFICATIONS.md](../../../docs/architecture/API_SPECIFICATIONS.md), [docs/architecture/DATA_MODEL.md](../../../docs/architecture/DATA_MODEL.md), [docs/architecture/ERROR_HANDLING.md](../../../docs/architecture/ERROR_HANDLING.md)
- Security Audit: [docs/security/SECURITY_AUDIT.md](../../../docs/security/SECURITY_AUDIT.md)

## Responsibilities & Boundaries
- **Owns:** Root `.php` controllers (`checkout.php`, `reservations.php`, `submit-review.php`, `customer-dashboard.php`, `login.php`, `register.php`, etc.) and `admin/*.php` controllers.
- **Boundaries:** Use PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) and `htmlspecialchars()`. Do not modify PHP source files without explicit user approval.

## Handoff Rules
- Require `zovio-security` review for any auth, CSRF, IDOR, redirect, or price-validation change (`SEC-01`–`SEC-07`).
- Coordinate query or schema changes with `zovio-database`.
- Route completed changes to `zovio-testing-review`.
