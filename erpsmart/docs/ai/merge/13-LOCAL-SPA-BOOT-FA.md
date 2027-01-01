# ErpSmart local SPA boot (محیط E / پورت 8088)

**تاریخ:** 2026-12-10  
**شاخه:** `feature/erpsmart-excel2-unify`  
**URL رسمی محلی:** `http://127.0.0.1:8088` (همین را در مرورگر و `APP_URL` نگه دارید)

## A) بنر «environment has been detected»

علت: `Modules\Core\Environment::hasChanged()` وقتی یکی از این‌ها عوض شود `true` می‌شود:

- `APP_URL` ≠ `settings('_app_url')`
- نسخه PHP ≠ `settings('_php_version')`
- hostname سرور ≠ `settings('_server_hostname')` (در Docker با recreate عوض می‌شود)

رفع محلی امن:

```bash
# در .env استک E
APP_URL=http://127.0.0.1:8088
APP_DEBUG=false
DEBUGBAR_ENABLED=false
DISABLE_ENVIRONMENT_CHANGED_MESSAGE=true   # فقط local
MODEL_CACHE_STORE=redis                    # جلوگیری از 500 داشبورد روی فایل‌کش مدل

docker exec erpsmart_e_php php artisan tinker --execute="\\Modules\\Core\\Environment::capture();"
```

یا بعد از لاگین ادمین: `POST /requirements` (دکمه Confirm).

کد: در `APP_ENV=local` اختلاف hostname و patch-level PHP نادیده گرفته می‌شود.  
**هیچ بای‌پس ناامنی برای production commit نشده.**

## B) نوار پایین / meta bar

با `DEBUGBAR_ENABLED=false` و `APP_DEBUG=false`، Debugbar نباید در پاسخ بیاید. اگر هنوز نوار دیدید، سخت‌رفرش و پاک کردن `bootstrap/cache/*.php` را چک کنید.

## C) CDN / VPN

فونت Open Sans و چند اسکریپت ContentBuilder/GrapesJS به `public/fonts` و `public/vendor/cdn` منتقل شدند. بعد از تغییر CSS:

```bash
npm run build
```

دارایی‌های خودمیزبان کلیدی:

- `public/fonts/open-sans/*`
- `public/vendor/zapier/zapier-logo.png`
- `public/vendor/cdn/{rangy,jquery,foundation,opus-recorder,grapesjs,ckeditor,toast}/*`
- `public/vendor/vue/*` (از قبل)

فونت‌های داینامیک سند: CSS اختیاری در `public/fonts/google/{slug}.css`.

## D) بعد از recreate کانتینر PHP

```bash
docker exec erpsmart_e_php php artisan tinker --execute="\\Modules\\Core\\Environment::capture();"
docker exec erpsmart_e_php php artisan config:clear
```

کندی باقی‌مانده از bind-mount ویندوز روی PHP/Vite طبیعی است؛ دیوار نصب‌کننده و درخواست CDN نباید برگردد.

## Retest

1. `GET http://127.0.0.1:8088/login` → عنوان «ورود»، بدون installer
2. ورود: `admin@example.test` / `AdminLocal!234`
3. `/dashboard` و `/deals` و contacts → UI واقعی، بدون بنر environment
4. Network: بدون `fonts.googleapis` / `cdn.jsdelivr` / `unpkg` روی مسیر اصلی SPA
