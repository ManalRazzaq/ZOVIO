# ZOVIO Deployment Documentation

## 1. Local XAMPP Setup (Observed Configuration)
- **Web Root:** `c:\xampp\htdocs\restaurant_system` (served at `http://localhost/restaurant_system/`).
- **Database Config (`config/db.php`):**
  - Host: `127.0.0.1`
  - Database: `restaurant_db`
  - Username: `root`
  - Password: configured in `config/db.php` (currently `'minal'`)
- **Auto-Setup:** Visiting `index.php` triggers `config/db.php` to create `restaurant_db`, all 11 tables, default admin (`admin@zovio.com` / `Admin@123`), 8 tables, and 21 beverage items.
- **Writable Directories:** Ensure Apache has write access to `uploads/categories/`, `uploads/dishes/`, and `uploads/beverages/`.

## 2. Production Hardening (Required Before Public Hosting)
1. **Resolve all 7 `OPEN / UNRESOLVED` items** in `docs/security/SECURITY_AUDIT.md`.
2. **Externalize Secrets:** Move DB credentials out of `config/db.php` into environment variables or a non-web-accessible config file.
3. **Rotate Default Admin Password:** Change `ZovioAdmin` password from `Admin@123`.
4. **Disable PHP Error Display:** Set `display_errors = Off` and `log_errors = On` in `php.ini`.
5. **Enable HTTPS & Secure Session Cookies:** Set `session.cookie_httponly = 1`, `session.cookie_secure = 1`, `session.cookie_samesite = Lax`.
6. **Protect `uploads/`:** Add `.htaccess` in `uploads/` to disable PHP execution.
7. **Remove Per-Request DDL:** Disable runtime `CREATE`/`ALTER`/seed queries in `config/db.php` once deployed.
