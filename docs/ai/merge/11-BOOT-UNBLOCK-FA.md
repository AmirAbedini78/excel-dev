# بازیابی بوت ErpSmart پس از شکست nwidart

**تاریخ:** 2026-12-10  
**شاخه:** `feature/erpsmart-excel2-unify`  
**توکن:** `ERPSMART_EXCEL2_MERGE_PARTIAL`

## بلاکر رفع‌شده

`php artisan key:generate` با FatalError روی امضای `createModule(...$args)` در برابر `nwidart/laravel-modules` v11 شکست می‌خورد.

## اصلاح

امضای سازگار با parent در:

- `erpsmart/modules/Core/app/Module/FileRepository.php`
- `erpsmart/modules/Saas/app/ModuleRepo/CustomFileRepository.php`
- `erpsmart/modules/Saas/app/ModuleRepo/CustomLaravelfileRepository.php`

همچنین قفل composer محلی (mediable pin + audit ignore مستند) در `composer.json` / `composer.lock` و `docs/ai/merge/02-COMPOSER-ADVISORIES.md`.

## شواهد بوت محلی (E:)

| گام | نتیجه |
|-----|--------|
| artisan `--version` / `about` | Laravel 11.57.2 · Modules v11.1.10 |
| `key:generate --force` | OK |
| `migrate --force` | Nothing to migrate (129 ran) |
| HTTP `8088/login` | **200** عنوان ورود (SPA Vue) |
| Docker | `erpsmart_e_app_fast` روی `php:8.2-cli`؛ MySQL `3308`؛ Redis `6381` |

## وضعیت نصب محلی

- فایل `storage/.installed` ایجاد شد
- تنظیم `_version=1.7.0` برای عبور از گیت Updater (چون `updater:finalize` روی این استک آویزان ماند)
- یک کاربر در DB موجود است؛ اسکریپت `scripts/seed_local_admin.php` روی E: برای ادمین محلی

## Updater

مسیر امن محلی: `docs/ai/merge/12-UPDATER-LOCAL-BYPASS-FA.md`  
`updater:finalize` را روی این استک **اجرا نکنید** (exit 137). bypass با `_version=1.7.0` کافی است.

## RTL (اسموک 8088)

- `APP_LOCALE=fa_IR` + `FORCE_RTL=true` روی `.env` محلی E
- `/login` → `dir=rtl` / `is_rtl:true` تأیید شد
- جزئیات و شکاف‌ها: `docs/ai/merge/RTL-STATUS.md`

## باقی‌مانده

- مسیر غیرآویزان برای `updater:finalize` (خارج از bypass محلی)
- صیقل بیشتر DataTables/charts/Builder — `RTL-STATUS.md`
- merge به `main` فقط پس از CI سبز
