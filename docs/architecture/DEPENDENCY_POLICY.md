# ZOVIO Dependency Policy

## 1. Server-Side Dependencies
- **PHP:** Standard PHP runtime (XAMPP) with built-in extensions:
  - `pdo_mysql` (database access)
  - `fileinfo` (`finfo_open` MIME validation in `admin/categories.php`, `admin/dishes.php`, `admin/beverages.php`)
  - `mbstring` (`mb_substr` in `api/zovio-ai.php`)
  - `iconv` (`createSlug()` in `admin/categories.php`)
  - `json` (`json_encode` / `json_decode`)
  - `session`
- **Composer / Packagist:** Not used (`composer.json` does not exist).

## 2. Client-Side Dependencies (CDN)
- **Bootstrap:** `5.3.3` via `cdn.jsdelivr.net`
- **Bootstrap Icons:** `1.11.3` via `cdn.jsdelivr.net`
- **Google Fonts:** `Outfit`, `Plus Jakarta Sans`, `Inter`, `Bebas Neue`, `Bricolage Grotesque` via `fonts.googleapis.com`
- **External Media:** Unsplash URLs (`images.unsplash.com`) in `beverage_studio_items` and fallback images.
- **npm / Build Tools:** Not used (`package.json` does not exist).

## 3. Policy Rules
1. Do not introduce Composer, npm, or external API SDKs without updating this policy and `DEPLOYMENT.md`.
2. Pin CDN versions explicitly and avoid mixing multiple Bootstrap major versions.
3. Never add unverified third-party scripts to checkout or admin pages.
