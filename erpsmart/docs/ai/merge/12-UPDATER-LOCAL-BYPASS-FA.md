# Updater: بای‌پس امن محلی (نه پیش‌فرض پروداکشن)

**تاریخ:** 2026-12-10  
**شاخه:** `feature/erpsmart-excel2-unify`

## مشکل

روی استک محلی E (`erpsmart_e_app_fast`) فرمان `php artisan updater:finalize` آویزان ماند. میدلور `PreventRequestsWhenUpdateNotFinished` تا وقتی `settings('_version') < Application::VERSION` باشد درخواست‌ها را به `/update/finalize` می‌فرستد.

## بای‌پس محلی امن

فقط در DB محلی (نه در `.env.example` و نه در کد پیش‌فرض):

```sql
UPDATE tbl_settings SET `value` = '1.7.0' WHERE `key` = '_version';
-- یا INSERT اگر ردیف وجود ندارد
```

معادل PHP (پس از بوت artisan):

```php
settings(['_version' => \Modules\Core\Application::VERSION]);
```

این کار فقط گیت «finalize لازم است» را برای نسخهٔ فعلی می‌بندد. **هیچ هک پروداکشنی در ریپو commit نشود.**

## مسیر درست پروداکشن

1. نصب/آپدیت از Installer یا UI `/update/finalize`
2. یا `php artisan updater:finalize` روی محیطی که صف/کش/آپتیمایز هنگ نمی‌کند
3. تأیید `settings('_version') === Application::VERSION`

## وضعیت فعلی محلی

- `_version=1.7.0` در `tbl_settings` ست شده
- `/login` دیگر به finalize ریدایرکت نمی‌شود
- علت هنگ finalize روی این استک هنوز ریشه‌یابی نشده (مظنون: `clearCache` / patchers / `optimize` / صف)
