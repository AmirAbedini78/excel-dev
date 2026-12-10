# Local ErpSmart bring-up on E: (resilient)

**Path:** `E:\Projects\ErpSmart`  
**Pinned source SHA (git):** `67500e507c63eee2afe30fdb3cc6f50c4bfe52ae`  
**Synced into:** `C:\Projects\excel-dev\erpsmart` via `scripts/sync_erpsmart_platform.ps1`

## Failure evidence (Docker Hub)

Original `docker compose build app` (php:8.2-fpm-bookworm custom Dockerfile) **FAILED**:

- Shell task exited `4294967295` (~killed) after ~194s
- Layer `sha256:34ba9e8c...` stalled ~14.68MB / 27.64MB
- Cause: slow/unreliable Docker Hub pull — **not** an application compile error

WSL Docker integration unavailable (`docker` not found in Ubuntu-Hermes).

## Resilient path (NO Hub fpm rebuild)

Use **cached** images only:

| Role | Image | Host port |
|------|-------|-----------|
| App | `php:8.2-cli` (cached) | `8080` |
| MySQL | `mysql:8.0` (cached) | `3308` |
| Redis | `redis:7-alpine` (cached) | `6381` |
| Vue build | host Node 24 / `node:20-alpine` | n/a |

Script: `E:\Projects\ErpSmart\scripts\bringup-resilient.ps1`  
Compose fallback: `docker-compose.bootstrap.yml` (also cached-only; Redis mapped to 6380 when used).

```powershell
cd E:\Projects\ErpSmart
powershell -ExecutionPolicy Bypass -File .\scripts\bringup-resilient.ps1
docker logs -f erpsmart_e_app   # wait for composer + php -S
# smoke: curl http://localhost:8080
```

## Vue → cPanel

```powershell
cd E:\Projects\ErpSmart
npm ci
npm run build
# artifacts: public/build/**
```

See `docs/ai/merge/03-VUE-CPANEL-BUILD.md` in excel-dev.

## Honest status

If Hub remains blocked for custom FPM image: **local stack still viable** via `php:8.2-cli` built-in server. Production cPanel continues to use host PHP (not this FPM image).
