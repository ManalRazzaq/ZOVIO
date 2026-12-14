# ZOVIO Release Checklist

- [ ] **Security Gate:** All 7 findings in `docs/security/SECURITY_AUDIT.md` verified as resolved and `docs/security/SECURITY_CHECKLIST.md` 100% checked.
- [ ] **Runtime Verification:** All E2E flows in `docs/operations/TESTING_STRATEGY.md` executed and passed on target PHP/MySQL environment.
- [ ] **Database Backup:** Full `mysqldump` backup of `restaurant_db` created before deployment.
- [ ] **Credentials & Config:** Default `ZovioAdmin` password rotated; `config/db.php` credentials externalized; `display_errors = Off`.
- [ ] **Assets & Uploads:** `uploads/categories/`, `uploads/dishes/`, `uploads/beverages/` verified readable/writable and protected against PHP execution.
- [ ] **Rollback Plan:** Previous codebase archive and `restaurant_db` dump ready for immediate restore if needed.
