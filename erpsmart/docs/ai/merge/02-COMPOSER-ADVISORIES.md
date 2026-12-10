# Composer advisories — local bring-up notes

**Date:** 2026-12-10  
**Scope:** `E:\Projects\ErpSmart` and mirrored `excel-dev/erpsmart`

## Actions taken

| Package | Advisory | Resolution |
|---------|----------|------------|
| `firebase/php-jwt` | `PKSA-y2cr-5h3j-g3ys` | Prefer upgrade to `^7.0` when resolver allows; also **scoped ignore** listed (google/apiclient may still pull 6.x) |
| `plank/laravel-mediable` | `PKSA-7xqc-8t8n-q551` | Stay on `^6.1` for Laravel 11 (6.5.0 requires illuminate ^12; 7.x needs PHP ≥8.3). **Scoped ignore** until L12/PHP8.3 upgrade |
| `jd-dotlogics/laravel-grapesjs` | n/a (lock gap) | Added to **root** `require` so `composer install` lock is complete with Saas merge-plugin |

## Install from the lockfile

```bash
composer install --no-interaction --prefer-dist
composer check-platform-reqs
```

Composer resolves updates against PHP 8.2.0 in `config.platform.php`, the minimum PHP version supported by the Docker image and application. Run the platform check against the actual PHP runtime before using the installation.
## Not forever-silent

- Do not set global `audit.block-insecure=false` without documenting.
- Remove `PKSA-7xqc-8t8n-q551` from `audit.ignore` once PHP 8.3 + mediable 7.x is adopted or a patched 6.x ships.
- Re-run `composer audit` before production promotion.
