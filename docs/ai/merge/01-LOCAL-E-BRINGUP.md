# Local ErpSmart bring-up on E: (resilient)

**Path:** `E:\Projects\ErpSmart`  
**Synced into:** `C:\Projects\excel-dev\erpsmart` via `scripts/sync_erpsmart_platform.ps1`

## Stack (current)

| Role | Image / container | Host port |
|------|-------------------|-----------|
| nginx | `safadarou-nginx:latest` (fallback `nginx:1.27-alpine`) → `erpsmart_e_nginx` | **8088→80** |
| php-fpm | `erpsmart-app:latest` → `erpsmart_e_php` | internal `:9000` |
| MySQL | `mysql:8.0` → `erpsmart_e_mysql` | `3308` |
| Redis | `redis:7-alpine` → `erpsmart_e_redis` | `6381` |
| Vue build | host Node / `npm run build` | n/a |

Network: `erpsmart_e_net` · Volume: `erpsmart_e_mysql_data`  
Nginx conf: `docker/nginx/local-e.conf` (`fastcgi_pass erpsmart_e_php:9000`)

`php -S` is **retired** for this local path. Official `docker-compose.yml` still describes a full Hub-based FPM build; Hub stalls are why the resilient script uses **cached** images only.

## Bring-up

```powershell
cd E:\Projects\ErpSmart
powershell -ExecutionPolicy Bypass -File .\scripts\bringup-resilient.ps1
# smoke
Invoke-WebRequest http://127.0.0.1:8088/login -UseBasicParsing | Select StatusCode
```

Script also runs `php artisan translator:json` so `storage/i18n-locales.js` exists (gitignored). Without it, Vue shows raw keys like `auth::auth.login`.

## fa_IR / RTL

- `.env`: `APP_LOCALE=fa_IR`, `FORCE_RTL=true`, `APP_DEBUG=false`, Redis via `predis` for cache/session
- Module lang: `modules/Auth/lang/fa_IR`, `modules/Deals/lang/fa_IR`, plus Core stubs
- After lang edits: `docker exec erpsmart_e_php php artisan translator:json`

## Perf notes (honest)

On Windows Docker bind-mount, Laravel boot still costs multi-second TTFB even with nginx+php-fpm. Expect warm `/login` roughly **~4–6s** on this machine; cold first hit can be higher. Production cPanel uses host PHP (not this FPM image).

## Vue → cPanel

```powershell
cd E:\Projects\ErpSmart
npm ci
npm run build
# artifacts: public/build/**
```

See `docs/ai/merge/03-VUE-CPANEL-BUILD.md`.
