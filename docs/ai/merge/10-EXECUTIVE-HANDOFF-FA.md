# گزارش اجرایی ادغام ErpSmart ↔ excel2

**تاریخ:** 2026-12-10  
**شاخه:** `feature/erpsmart-excel2-unify`  
**وضعیت:** ادغام عمودی کار می‌کند؛ مهاجرت کامل دامنه‌های مالی به Laravel هنوز کامل نیست.

## تصمیم معماری (یخ‌زده)

- **پوسته محصول / Builder / ماژول‌ها / دسترسی‌ها:** ErpSmart (Laravel + Vue) در مسیر `erpsmart/`  
- **حقیقت مالی و AI کنترل‌پلن:** همان excel-dev ریشه (PHP) تا انتقال دامنه به ماژول‌ها بدون اختراع رفتار دفترکل  
- **موتور API روی هاست:** الگوی moghayerat → `AiHostApiEngine` با حالت‌های `host_api` | `remote_worker` | `auto`  
- **LLM محلی (Ollama):** فقط روی ماشین Worker جدا؛ روی cPanel ممنوع  
- **MCP:** پیش‌فرض خاموش  

جزئیات: `docs/ai/merge/00-ARCHITECTURE-DECISION.md`

## آنچه تحویل شده

| مورد | وضعیت |
|------|--------|
| زیرشاخه `erpsmart/` همگام با ErpSmart `67500e5` | انجام شد |
| RTL پایه فارسی (dir + rtl.css + fa_IR) | انجام شد در پوسته؛ جزئیات در `erpsmart/docs/ai/merge/RTL-STATUS.md` |
| Host API Engine + تست `HOST API ENGINE TEST: PASS` | انجام شد |
| ماژول اسکفلد `AiBridge` | انجام شد (وضعیت scaffold) |
| اسکریپت همگام‌سازی و بیلد Vue | `scripts/sync_erpsmart_platform.ps1`, `scripts/erpsmart_vue_build.ps1` |
| Docker محلی E: | MySQL/Redis بالا؛ بیلد image سفارشی به خاطر کندی Hub نیمه‌کاره — از bootstrap compose استفاده شود |

## چگونه روی E: اجرا کنید

```text
مسیر: E:\Projects\ErpSmart
docker compose -f docker-compose.bootstrap.yml up -d mysql redis
# سپس composer/migrate داخل کانتینر PHP؛ nginx کامل در docker-compose.yml اصلی پس از build موفق image
```

RTL محلی: `APP_LOCALE=fa_IR` یا زبان کاربر فارسی → `<html dir="rtl">`

## بیلد Vue برای cPanel

```powershell
powershell -File scripts/erpsmart_vue_build.ps1
# خروجی: erpsmart/public/build (+ manifest.json)
```

فقط دارایی‌های بیلد + کد PHP را منتقل کنید؛ `.env` و `vendor` و secrets را commit/overwrite نکنید.

## پیکربندی موتور API روی هاست excel2

1. در محیط هاست (نه git): `GEMINI_API_KEY` و در صورت نیاز `XAI_API_KEY`  
2. `ai_engine_mode` = `auto` (پیش‌فرض) یا `host_api` یا `remote_worker`  
3. مستند: `docs/ai/merge/04-HOST-API-ENGINE.md`  
4. Worker ریموت: مثل قبل `engine/worker.py` با `cloud_only` / Gemini config  

## SHAها

| منبع | SHA / شاخه |
|------|------------|
| excel-dev base | `f78bae5` (main قبل از unify) |
| ErpSmart sync | `67500e507c63eee2afe30fdb3cc6f50c4bfe52ae` |
| RTL worktree | `E:\Projects\ErpSmart` شاخه `fix/rtl-persian-foundation` (staged؛ commit محلی تا تنظیم git identity) |

## شکاف‌های باقی‌مانده

جدول کامل: `docs/ai/merge/99-GAP-MATRIX.md`

مهم‌ترین‌ها: انتقال دامنه‌های مالی/بازرگانی/تولید به ماژول‌های Builder، تکمیل ترجمه fa_IR، صیقل RTL برای pagination/charts/Builder drag، بوت کامل Docker app image، فعال‌سازی deploy استیجینگ پس از سبز شدن CI.

## استقرار excel2

- همان مسیر cron PHP / controlled sync؛ backup اول؛ هرگز `app/config.php` و `storage` را نابود نکنید.  
- این PR ابتدا به `main`؛ اعمال واقعی فقط پس از CI سبز و هویت `.erpsmart_deploy_identity`.
