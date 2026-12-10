# Vue build pipeline — ErpSmart → cPanel static

## Local (E:\Projects\ErpSmart or excel-dev/erpsmart)

```bash
# Node 20 (see .nvmrc)
npm ci
npm run build
# alias: npm run prod
```

Artifacts land in `public/build` (Vite manifest + hashed assets). Transfer **only** built assets + PHP app; never commit `.env` or `vendor` secrets.

## Docker path

```bash
cd E:\Projects\ErpSmart
docker compose run --rm --no-deps node sh -c "npm ci && npm run build"
```

## cPanel (excel2)

1. Prefer existing staging PHP cron / controlled sync for PHP tree.  
2. After Vue build, publish `public/build/**` into staging document root `public/build` (or ErpSmart public when shell is live).  
3. Preserve `storage/` and host `config` / `.env` — never overwrite with repo copies.  
4. Smoke: login page loads, Vite assets 200, RTL `dir=rtl` when fa locale.

## Verification

- `public/build/manifest.json` exists  
- No absolute `localhost:5173` references in production HTML  
- `npm run lint` optional; do not block deploy on lint alone for first vertical
