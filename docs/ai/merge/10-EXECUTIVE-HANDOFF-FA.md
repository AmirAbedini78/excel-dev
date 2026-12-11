# گزارش اجرایی ادغام ErpSmart ↔ excel2

**تاریخ:** 2026-12-10  
**شاخه:** `feature/erpsmart-excel2-unify`  
**وضعیت:** `ERPSMART_EXCEL2_MERGE_PARTIAL` — اسلایس دامنه فقط‌خواندنی فرود آمده؛ مهاجرت کامل مالی هنوز انجام نشده.

## تصمیم معماری (یخ‌زده)

- **پوسته محصول / Builder / ماژول‌ها / دسترسی‌ها:** ErpSmart (Laravel + Vue) در مسیر `erpsmart/`  
- **حقیقت مالی و AI کنترل‌پلن:** همان excel-dev ریشه (PHP) تا انتقال دامنه به ماژول‌ها بدون اختراع رفتار دفترکل  
- **موتور API روی هاست:** الگوی moghayerat → `AiHostApiEngine` با حالت‌های `host_api` | `remote_worker` | `auto`  
- **LLM محلی (Ollama):** فقط روی ماشین Worker جدا؛ روی cPanel ممنوع  
- **MCP:** پیش‌فرض خاموش  

جزئیات: `docs/ai/merge/00-ARCHITECTURE-DECISION.md` · نگاشت: `docs/ai/merge/13-DOMAIN-MAPPING.md`

## آنچه تحویل شده

| مورد | وضعیت |
|------|--------|
| زیرشاخه `erpsmart/` همگام با ErpSmart | انجام شد |
| RTL پایه + polish منبع برای جدول عریض/کارت insight | PARTIAL — `RTL-STATUS.md` |
| Host API Engine + تست PASS | انجام شد |
| ماژول `AiBridge` (کاتالوگ/وضعیت/پروکسی master-data فقط‌خواندنی + seed پیش‌نویس Builder) | انجام شد (execute/approve ندارد) |
| `aibridge_api.php` + `AiBridgeFacade` allowlist | انجام شد |
| اسکریپت همگام‌سازی و بیلد Vue | `scripts/sync_erpsmart_platform.ps1`, `scripts/erpsmart_vue_build.ps1` |
| چک‌لیست staging | `15-STAGING-READINESS.md` — بدون ادعای STAGING_DEPLOY_VERIFIED |

## پیکربندی موتور API روی هاست excel2

1. در محیط هاست (نه git): `GEMINI_API_KEY` و در صورت نیاز `XAI_API_KEY`  
2. `ai_engine_mode` = `auto` (پیش‌فرض) یا `host_api` یا `remote_worker`  
3. مستند: `docs/ai/merge/04-HOST-API-ENGINE.md` و `14-HOST-API-EXCEL2-WIRING.md`  
4. برای پروکسی زنده AiBridge از پوسته: `EXCELDEV_SOR_BASE_URL`  

## شکاف‌های باقی‌مانده

جدول کامل: `docs/ai/merge/99-GAP-MATRIX.md`

مهم‌ترین‌ها: انتقال دامنه‌های مالی به ماژول‌های Builder، تکمیل ترجمه fa_IR، QA بصری RTL پس از `npm run build`، deploy استیجینگ پس از CI سبز + اقدام cron میزبان.

## استقرار excel2

- همان مسیر cron PHP / controlled sync؛ backup اول؛ هرگز `app/config.php` و `storage` را نابود نکنید.  
- PR را به main فقط وقتی merge کنید که CI سبز باشد و اسلایس دامنه+شواهد RTL توجیه کنند؛ در غیر این صورت PR باز بماند.
