# Composer advisories — local bring-up notes

**Date:** 2026-12-10  
**Scope:** `E:\Projects\ErpSmart` and mirrored `excel-dev/erpsmart`

## Actions taken

| Package | Advisory | Resolution |
|---------|----------|------------|
| `firebase/php-jwt` | `PKSA-y2cr-5h3j-g3ys` | Prefer upgrade to `^7.0` when resolver allows; also **scoped ignore** listed (google/apiclient may still pull 6.x) |
| `plank/laravel-mediable` | `PKSA-7xqc-8t8n-q551` | Stay on `^6.1` for Laravel 11 (6.5.0 requires illuminate ^12; 7.x needs PHP ≥8.3). **Scoped ignore** until L12/PHP8.3 upgrade |
| `jd-dotlogics/laravel-grapesjs` | n/a (lock gap) | Added to **root** `require` so `composer install` lock is complete with Saas merge-plugin |

## Install command (cached images)

```bash
COMPOSER_PROCESS_TIMEOUT=0 composer update --no-interaction --prefer-dist --ignore-platform-reqs --no-scripts -W
# after lock healed:
COMPOSER_PROCESS_TIMEOUT=0 composer install --no-interaction --prefer-dist --ignore-platform-reqs --no-scripts
```

## Not forever-silent

- Do not set global `audit.block-insecure=false` without documenting.
- Remove `PKSA-7xqc-8t8n-q551` from `audit.ignore` once PHP 8.3 + mediable 7.x is adopted or a patched 6.x ships.
- Re-run `composer audit` before production promotion.
