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
نگاشت دامنه: `docs/ai/merge/13-DOMAIN-MAPPING.md`

## وضعیت فازها

| فاز | وضعیت | شواهد |
|-----|--------|--------|
| A معماری/نقشه | انجام‌شده | docs/ai/merge/00 + 13 |
| B نصب محلی E: | انجام‌شده* | MySQL/Redis/app:8088؛ login 200 |
| C بیلد Vue | انجام‌شده | `npm ci` + build؛ rtl در manifest |
| D Host API | انجام‌شده | `HOST API ENGINE TEST: PASS` + doc 14 |
| E ادغام در excel-dev | جزئی→عمیق‌تر | subtree + AiBridge read-only slice + Builder draft |
| F PR/پوش | باز | PR #64؛ merge به main فقط با معیار فاز |
| G RTL | foundation+polish منبع | RTL-STATUS.md؛ QA بصری rebuild باز |
| H Domain slice | انجام‌شده (shallow→vertical read) | aibridge_api + module + mapping |

## توکن وضعیت

`ERPSMART_EXCEL2_MERGE_PARTIAL`

بلاکرهای READY: مهاجرت دامنه مالی به ماژول‌های Builder، QA بصری RTL پس از rebuild، شواهد host برای staging deploy، CI سبز قبل از merge.
