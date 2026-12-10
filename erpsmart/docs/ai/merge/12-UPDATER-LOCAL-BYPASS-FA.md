# عبور محلی از گیت Updater (بدون finalize آویزان)

**تاریخ:** 2026-12-10  
**شاخه:** `feature/erpsmart-excel2-unify`

## مشکل

روی استک محلی `E:\Projects\ErpSmart` دستور `php artisan updater:finalize` (و مسیر وب مرتبط) باعث فشار حافظه / خروج کانتینر با **exit 137** می‌شود. نباید دوباره اجرا شود تا مسیر غیرآویزان آماده شود.

## عبور امن محلی (فقط DB/runtime)

وقتی `Application::VERSION` برابر `1.7.0` است:

```sql
UPDATE tbl_settings SET `value` = '1.7.0' WHERE `key` = '_version';
-- اگر ردیف نبود:
INSERT INTO tbl_settings (`key`, `value`) VALUES ('_version', '1.7.0');
```

این کار `UpdateFinalizer::needed()` را false می‌کند و middleware `PreventRequestsWhenUpdateNotFinished` دیگر به `/update/finalize` هدایت نمی‌کند.

## آنچه commit نمی‌شود

- هیچ پیش‌فرض production برای skip کردن finalize در کد
- هیچ `FORCE_RTL=true` یا `_version` جعلی در `.env.example` به‌عنوان مقدار فعال
- فقط مستندسازی این bypass برای محیط local/dev

## باقی‌مانده

یافتن علت OOM در `UpdateFinalizer::run()` / patcherها و ساخت مسیر finalize با timeout یا اجرای تکه‌تکه — خارج از محدودهٔ اسموک RTL فعلی.
