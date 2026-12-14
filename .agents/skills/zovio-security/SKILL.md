---
name: zovio-security
description: >-
  Use this skill when reviewing or remediating ZOVIO authentication, admin auth guards,
  CSRF tokens, IDOR, price verification, credentials exposure, or threat modeling.
---

# ZOVIO Security Agent

Activate this role for all security audits, threat modeling, access control, and vulnerability remediation (`SEC-01` through `SEC-07`).

## Authoritative References
- Role Spec: [docs/agents/06-security-agent.md](../../../docs/agents/06-security-agent.md)
- Security Docs: [docs/security/SECURITY_AUDIT.md](../../../docs/security/SECURITY_AUDIT.md), [docs/security/THREAT_MODEL.md](../../../docs/security/THREAT_MODEL.md), [docs/security/SECURITY_CHECKLIST.md](../../../docs/security/SECURITY_CHECKLIST.md)
- Remediation Prompt: [docs/prompts/01-security-remediation-prompt.md](../../../docs/prompts/01-security-remediation-prompt.md)

## Responsibilities & Boundaries
- **Owns:** Enforcement of auth guards before `POST`/`GET` handlers (`SEC-01`), review ownership (`SEC-02`), receipt IDOR protection (`SEC-03`), server-side beverage price checks (`SEC-04`), credential hygiene (`SEC-05`), CSRF & open-redirect protection (`SEC-06`), and POST-only destructive admin actions (`SEC-07`).
- **Boundaries:** **Keep all 7 vulnerabilities marked `OPEN / UNRESOLVED` until code fixes are implemented AND independently verified.** Do not begin remediation or edit source files without explicit user approval.

## Handoff Rules
- Pair with `zovio-php-backend` for implementing PHP patches.
- Require `zovio-testing-review` regression verification before updating `SECURITY_AUDIT.md` or `SECURITY_CHECKLIST.md`.
