# Vue build pipeline — ErpSmart → cPanel static

## Local (E:\Projects\ErpSmart or excel-dev/erpsmart)

```bash
# Node 20 (see .nvmrc)
npm ci
npm run build
# alias: npm run prod
```

The build writes the Vite manifest and hashed assets to `public/build`. It also syncs the local Vue runtime from the locked dependencies into `public/vendor/vue`.

## Docker path

```bash
cd E:\Projects\ErpSmart
docker compose run --rm --no-deps node sh -c "npm ci && npm run build"
```

## cPanel (excel2)

1. Prefer existing staging PHP cron / controlled sync for PHP tree.  
2. Publish `public/build/**`, `public/vendor/vue/vue.global.prod.js`, and its `LICENSE` under the matching paths in the ErpSmart public root.
3. Preserve `storage/` and host `config` / `.env` — never overwrite with repo copies.  
4. Smoke: login page loads, Vite assets 200, RTL `dir=rtl` when fa locale.

## Verification

- `public/build/manifest.json` and all referenced assets exist. The login page can load `public/vendor/vue/vue.global.prod.js`.
- No absolute `localhost:5173` references in production HTML  
- `npm run lint` optional; do not block deploy on lint alone for first vertical
