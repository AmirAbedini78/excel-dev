# ۰۶ — گزارش اجرای برنامه

فرض نوبت: مالک هنوز به پرسش‌های ۰۴ پاسخ نداده است. پیش‌فرض‌های پیشنهادی `04-QUESTIONS.md` اعمال شد (Q5 جلالی کل پوسته با ذخیره `Y-m-d`، Q7 امروز Asia/Tehran، Q10 وصل چت به صف/موتور ریشه، Q11 جدا ماندن تأیید از اجرا).

## P01 — جلالی روی پوسته — پذیرفته

- نیازمندی‌ها: ED-IR-002 (بسته)، ED-WB-004 (بسته)، ED-SAL-001 (بخش تاریخ؛ ردیف ناقص ماند)، ED-ACC-005 (تراز بدون ستون تاریخ؛ خرید طرف هنوز P10)
- آزمون لید: `php_iran_localization_rc1_test.php` → `IRAN_LOCALIZATION_PHP=PASS; checks~=69`؛ `php_shell_jalali_form_test.php` → `SHELL_JALALI_FORM=PASS; sales_default=2026-12-30; inv1_display=۱۴۰۵/۱۰/۰۷`
- مرورگر لید روی `http://127.0.0.1:8088`: `/sales-docs` برای INV-1 مقدار ۱۴۰۵/۱۰/۰۷؛ جزئیات `/sales-docs/1` همان تاریخ؛ API `/api/sales-docs/1` مقدار `document_date=2026-12-28`؛ فرم ایجاد فروش پیش‌فرض ۱۴۰۵/۱۰/۰۹ و تقویم دی ۱۴۰۵ با هفته از شنبه؛ ورود ۱۴۰۲/۱۲/۳۰ پیام «تاریخ معتبر نیست.»؛ بدون شرکت پیام «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.»؛ `/purchase-docs` فرم ایجاد تاریخ جلالی؛ `/daily-plans` و `/monthly-plans` تاریخ جلالی با ذخیره میلادی؛ `/workbench/calendar` عنوان دی ۱۴۰۵؛ عرض ۳۹۰ تقویم عرض ۲۸۸ داخل viewport و تاریخ nowrap.
- باقیمانده غیرمسدودکننده پذیرش P01: popover مربوط به DateRangePicker و فیلد datetime هنوز میلادی است.
- fixtureها پس از پاکسازی پیش‌نویس آزمایشی لید حفظ شد: INV-1، C-100/S-200، SKU-1، WH-1، BNK-1، CHK-100، 1101/4101.
- commit: `da59287`

## P02 — وصل دستیار به حلقه اصلی و رفع باگ ابزار — پذیرفته

- نیازمندی‌ها: ED-AI-001, ED-AI-004, ED-AI-008, ED-AI-010, ED-AI-015, ED-AI-016, ED-AI-022 — همه ناقص ماندند چون دور مدل زنده اجرا نشد و بخش‌هایی مثل تحلیل جلالی، ماندگاری sidecar و خانه هوشمند کامل نیست. ED-AI-016 از پیاده نشده به ناقص رفت.
- آزمون لید: `php_shell_chat_contract_test.php` → `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION: ابزار trial_balance -> trial_balance PASS` و `NO LIVE MODEL ROUND`؛ همچنین host API، facade و assistant plane PASS.
- مرورگر لید: `/assistant` ارسال «تراز» کار #9 تراز ۲ حساب؛ کلیک `trial_balance` کار #10 همان نتیجه نه کاتالوگ؛ «ثبت سند را اجرا کن» فقط پیشنهاد و `/ai-proposals`؛ «مانده مشتری C-100» search سپس دفتر طرف. sidecar از navbar روی `/sales-docs` «موجودی» کار #13 کالای نمونه. عرض ۳۹۰ برگه پایین، RTL، fa-IR. پیام بدون کلید صادق بود. `llm_round` اجرا نشد.
- بدون نگاشت در آزمون قرارداد `scope_required` است. در مرورگر، خالی کردن شرکت برای admin با یک نگاشت usable دوباره همان شرکت را resolve کرد.

