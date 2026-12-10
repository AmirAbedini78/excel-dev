# گزارش اجرایی ادغام ErpSmart ↔ excel2

**تاریخ:** 2026-12-10  
**شاخه تحویل:** `feature/erpsmart-excel2-unify` در `AmirAbedini78/excel-dev`  
**دامنه هدف:** `excel2.bcsrp.ir` (staging موجود؛ cron PHP حفظ شود)

## تصمیم معماری (یخ‌زده)

- **پوسته محصول / Builder / ماژول‌ها / دسترسی‌ها:** ErpSmart (Laravel 11 + Vue 3 + nWidart) در `erpsmart/`  
- **حقیقت مالی و AI authority:** درخت PHP فعلی excel-dev (بدون اختراع رفتار دفترکل)  
- **موتور API روی هاست:** الگوی moghayerat → `AiHostApiEngine` با `host_api|remote_worker|auto`؛ Ollama روی cPanel ممنوع  
- **MCP:** پیش‌فرض خاموش  

جزئیات: `docs/ai/merge/00-ARCHITECTURE-DECISION.md`

## وضعیت فازها

| فاز | وضعیت | شواهد |
|-----|--------|--------|
| A معماری/نقشه | انجام‌شده | docs/ai/merge/00 |
| B نصب محلی E: | جزئی | MySQL/Redis ایزوله بالا؛ rebuild FPM هاب شکست؛ مسیر `php:8.2-cli` |
| C بیلد Vue | در جریان | `npm ci` روی E:؛ اسکریپت/داک cPanel |
| D Host API | انجام‌شده (تست سبز) | `HOST API ENGINE TEST: PASS` |
| E ادغام در excel-dev | جزئی | subtree `erpsmart/` + RTL foundation همگام |
| F PR/پوش | در صف | پس از تثبیت بیلد/اسموک |
| G RTL | foundation | `RTL-STATUS.md`؛ داشبورد+جدول پایه؛ gaps باقی |

## SHAها

- excel-dev base (قبل از commit ادغام): `f78bae5` (main tip هنگام شروع)  
- ErpSmart source sync: `67500e507c63eee2afe30fdb3cc6f50c4bfe52ae`  
- هویت subtree: `erpsmart/ERPSMART_PLATFORM_IDENTITY.json`

## نحوه اجرا محلی E:

```powershell
cd E:\Projects\ErpSmart
powershell -ExecutionPolicy Bypass -File .\scripts\bringup-resilient.ps1
# اپ روی پورت آزاد (مثلاً 8088 اگر 8080 اشغال است)
```

شواهد شکست Hub و مسیر جایگزین: `docs/ai/merge/01-LOCAL-E-BRINGUP.md`

## Host API روی excel2

```text
ai_engine_mode=auto|host_api|remote_worker   # در config / settings
GEMINI_API_KEY=...                           # فقط env هاست
XAI_API_KEY=...
```

جزئیات: `docs/ai/merge/04-HOST-API-ENGINE.md`  
تست: `php tests/php_host_api_engine_test.php` → PASS

## Vue برای cPanel

```powershell
cd E:\Projects\ErpSmart   # یا erpsmart در repo
npm ci && npm run build
# انتقال public/build به هاست؛ storage و config.php را نابود نکنید
```

## RTL

- `dir=rtl` برای `fa_IR` / `FORCE_RTL`  
- `resources/css/rtl.css` + اصلاحات جدول/کارت  
- باقی‌مانده: آیکون صفحه‌بندی، sticky پیچیده، ترجمه کامل ماژول‌ها — `docs/ai/merge/RTL-STATUS.md`

## شکاف‌ها (صریح)

ماتریس: `docs/ai/merge/99-GAP-MATRIX.md`  
بازخانه کامل مالی به ماژول‌های Laravel در این پاس ادعا نمی‌شود؛ SoR PHP حفظ شده است.

## توکن وضعیت

در انتهای این پیام والد قرار می‌گیرد پس از جمع‌بندی شواهد زنده.
