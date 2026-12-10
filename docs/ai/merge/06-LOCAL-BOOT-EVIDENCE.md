# Local boot evidence — E:\Projects\ErpSmart (2026-12-10)

## Stack
- Images: `erpsmart-o2c-php:8.2`, `mysql:8.0`, `redis:7-alpine` (cached; no Hub FPM rebuild)
- Network: `erpsmart_e_net`
- Ports: app `8088`, mysql `3308`, redis `6381`

## Composer
- `composer update` completed 186/186; `vendor/autoload.php` present
- Lock includes `jd-dotlogics/laravel-grapesjs`; `firebase/php-jwt` v7.3.0
- Advisories: see `02-COMPOSER-ADVISORIES.md`

## Artisan / DB
- `php artisan key:generate` → OK (`APP_KEY` set)
- `php artisan migrate --force` → 129 migrations; `Nothing to migrate` on re-run
- nwidart fix: `FileRepository::createModule(Container, string, string): Module` + `scan(): array`

## HTTP smoke
| URL | Result |
|-----|--------|
| `http://127.0.0.1:8088/login` | **STATUS=200** TITLE=`Přihlásit se` (Auth login; locale default cs-CZ) |
| Earlier `/` | STATUS=200 installer / update finalize until `_version` aligned |

Local admin seed (not for production): `php scripts/seed_local_admin.php` → `admin@example.test` (LOCAL ONLY).

## Not claimed
- Full installer wizard UX polish
- Persian default locale
- Domain re-home / staging deploy
