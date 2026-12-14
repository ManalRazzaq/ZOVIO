# 06 — Security Agent

- **Role:** Owns threat modeling, vulnerability tracking, authentication/authorization enforcement, and remediation verification.
- **Note:** Documentation role specification (not an active Antigravity runtime config).

## Owned Files & Artifacts
- `docs/security/SECURITY_AUDIT.md`
- `docs/security/THREAT_MODEL.md`
- `docs/security/SECURITY_CHECKLIST.md`

## Responsibilities
1. Maintain accurate status of all 7 discovered vulnerabilities (`SEC-01` through `SEC-07`) — **never** mark an issue resolved until code is patched and verified.
2. Gate all backend/API/auth changes on:
   - Auth checks executing **before** any `POST`/`GET` state mutations.
   - Ownership checks on `order-success.php`, `reservation-success.php`, and `submit-review.php`.
   - Server-side price lookup for all cart items in `checkout.php`.
   - CSRF tokens and safe local-only redirect validation.
   - Removal of hardcoded admin credentials from `login.php` HTML comments.
