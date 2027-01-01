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

## P03 — تخصیص دریافت و پرداخت — پذیرفته

- نیازمندی‌ها: ED-AR-003 (بسته)، ED-TRS-003 (تخصیص آمد؛ گام تأیید جدا هنوز P13؛ ردیف ناقص ماند)، ED-TRD-002 (برش PAID؛ شمارنده‌های TR-1 هنوز P14؛ ردیف ناقص ماند)
- نوبت اول لید رد شد چون `POST .../sor-shell-allocate-ar-receipt/run` به ۴۰۴ می‌خورد و مانده فهرست `0.00`/`—` بود. پس از اصلاح ثبت اقدام و آب‌رسانی جدول، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php_shell_allocate_action_resolve_test.php` → `SHELL ALLOCATE ACTION RESOLVE TEST: PASS`؛ `php_shell_allocate_proposal_test.php` → `SHELL ALLOCATE PROPOSAL TEST: PASS`؛ `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088` با شرکت موقت P03LEADC13905: پیشنهاد ۷۷۲ تأیید شد و مانده رسید ۲۵۰۰ ماند؛ پس از اجرا تخصیص ۸۰۰، مانده رسید `1700.00` و «ثبت‌شده — تخصیص جزئی»؛ فاکتور ۸۷ مانده باز `1200.00` و «تسویه جزئی». مبلغ ۱۳۰۰ با پیام «مبلغ تخصیص از مانده فاکتور بیشتر است.» رد شد و تخصیص اضافه نوشته نشد. پرداخت APP-B4E134 پیش از تخصیص مانده `2000.00` و «ثبت‌شده — تخصیص‌نیافته» بود نه PAID. پیشنهاد ۷۸۶ تأیید شد بدون تخصیص؛ پس از اجرا مانده `1600.00` و «ثبت‌شده — تخصیص جزئی»؛ فاکتور خرید ۲۱۱ مانده باز `1100.00`. مبلغ ۱۲۰۰ روی پرداخت با همان پیام مانده فاکتور رد شد. `/trading` و `/procurement` برچسب PAID نداشتند. بدون شرکت: «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.» عرض ۳۹۰ مانده ۱۷۰۰ و تاریخ ۱۴۰۵/۱۰/۰۹، `dir=rtl` و `lang=fa-IR`. فهرست‌ها مانده و وضعیت تسویه را نشان دادند.
- مجوز treasury و `scope_required` در آزمون تخصیص پوشش داده شد. fixture موقت P03 پس از راستی‌آزمایی پاک شد. INV-1، C-100/S-200، SKU-1، WH-1، BNK-1، CHK-100، 1101/4101 ماندند.

## P04 — ایجاد حساب صندوق و نگاشت پیش‌فرض — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌های پیشنهادی اعمال شد. P04 به پاسخ مالک وابسته نبود.
- نیازمندی‌ها: ED-TRS-001 (بسته)، ED-TRS-002 (بسته)
- آزمون لید: `php_cash_account_form_test.php` → `CASH ACCOUNT FORM TEST: PASS`؛ `php_sor_form_writes_test.php` → `SOR FORM WRITES TEST: PASS`؛ `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`؛ `php_shell_allocate_proposal_test.php` → `SHELL ALLOCATE PROPOSAL TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/cash-accounts` با `dir=rtl` و `lang=fa-IR` دکمه «ایجاد حساب خزانه»، ستون‌های کد و شبا، و BNK-1. ایجاد P04LEAD نوع صندوق، شبا `IR120170000000998877665501`، مانده ۲۵۰۰؛ جزئیات `/cash-accounts/63` همان فیلدها. نگاشت به حساب دفتر کل `1101 - صندوق` ذخیره شد. نگاشت پیش‌فرض شرکت بدون نگاشت AR پیام «ابتدا نگاشت AR (دریافتنی/درآمد) را تنظیم کنید.» داد و `erp_ar_company_maps` خالی ماند. بدون نام: ۴۲۲ «فیلد نام الزامی است.» بدون شرکت: «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.» عرض ۳۹۰ دکمه ایجاد و نام حساب‌ها داخل viewport، `scrollWidth=390`.
- بدون مجوز در PHP با Spatie ۴۰۳ و ریشه `permission_denied` پوشش داده شد. فهرست خالی زنده دیده نشد چون BNK-1 هست؛ متن خالی فارسی است.
- fixture موقت P04LEAD پس از راستی‌آزمایی پاک شد. BNK-1 و بقیه seed ماندند.

## P05 — انواع سند فروش و حذف پیش‌نویس — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌های پیشنهادی اعمال شد. P05 به پاسخ مالک وابسته نبود. حاشیه فروش طبق برنامه به P16 موکول شد.
- نیازمندی‌ها: ED-SAL-001 (بسته)، ED-PUR-001 (بسته)، ED-ACC-003 (حذف پیش‌نویس آمد؛ ویرایش پیش‌نویس هنوز بسته؛ ردیف ناقص ماند)، ED-O2C-001 (تأیید پیشنهاد جدا از اجرا آزموده شد؛ حاشیه هنوز P16؛ ردیف ناقص ماند)
- آزمون لید: `php_shell_sales_purchase_draft_test.php` → `SHELL SALES PURCHASE DRAFT TEST: PASS`؛ `php_sor_form_writes_test.php` → `SOR FORM WRITES TEST: PASS`؛ `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`؛ `php_shell_jalali_form_test.php` → `SHELL_JALALI_FORM=PASS; sales_default=2026-12-30; inv1_display=۱۴۰۵/۱۰/۰۷`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/sales-docs` با `dir=rtl` و `lang=fa-IR` انواع سه‌گانه، INV-1 با ۱۴۰۵/۱۰/۰۷. ایجاد پیش‌فاکتور P05LEAD-PRE با WH-1 و مودیان «در انتظار» جزئیات `/sales-docs/153`؛ فاکتور P05LEAD-INV `/sales-docs/154`؛ برگشت P05LEAD-RET `/sales-docs/155`. حذف برگشت پیش‌نویس انجام شد و INV-1 ماند. سند موقت ۱۵۳ پس از `approved` با پیام «فقط پیش‌نویس فروش قابل حذف/ابطال است.» رد شد و ردیف ماند. بدون مشتری: «فیلد مشتری الزامی است.» بدون شرکت: «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.» `/purchase-docs` فهرست خالی «هنوز رکوردی برای این شرکت ثبت نشده است.» و ده نوع در فرم. پیش‌فاکتور خرید کالا با WH-1 روی `/purchase-docs/322` ذخیره شد و حذف پیش‌نویس انجام شد. سفارش خرید خدمات روی `/purchase-docs/323` انبار `—` داشت. عرض ۳۹۰ دکمه «ایجاد پیش‌نویس»، INV-1 و انواع سند داخل viewport، `scrollWidth=390`.
- مجوز حذف بدون `accounting.sales.manage` در PHP با `permission_denied` پوشش داده شد. ثبت AR فاکتور صورتحساب O2C فقط پس از پیشنهاد ماند؛ INV-1 سند صورتحساب O2C نیست و اقدام ثبت AR ندارد که رفتار قبلی پوسته است.
- fixture موقت P05LEAD پس از راستی‌آزمایی پاک شد. INV-1، C-100/S-200، SKU-1، WH-1، BNK-1، CHK-100، 1101/4101 ماندند.

## P06 — مشتری ۳۶۰ و صف پیگیری — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌های پیشنهادی اعمال شد. P06 به پاسخ مالک وابسته نبود. پیش‌فرض Q2: Party/Contacts جدا ماندند و همگام خودکار شروع نشد.
- نیازمندی‌ها: ED-CRM-001 (بسته)
- آزمون لید: `php_crm_http_contract_test.php` → `CRM HTTP CONTRACT TEST: PASS`
- مرورگر لید روی `http://127.0.0.1:8088`: `/crm-customers` با `dir=rtl` و `lang=fa-IR` برچسب جدا از مخاطبین ErpSmart و ردیف C-100 مشتری سپهر. جستجوی `P06LEAD-NOHIT` پیام «برای این جستجو مشتری پیدا نشد.» داد و C-100 پنهان شد. `/crm-customers/1` مانده `۰ ریال • تسویه`، فروش ثبت‌شده `۰ ریال`، سند فروش ۱، آخرین فروش ۱۴۰۵/۱۰/۰۷، و پیام خالی مخاطب/فرصت/فعالیت. `/crm-pipeline` فرصت باز ۰ و «فرصت بازی در خط لوله این شرکت نیست.» `/crm-followups` «در صف پیگیری این شرکت موردی نیست.» مشتری ناموجود `/crm-customers/99999991` پیام «مشتری در شرکت فعال پیدا نشد.» داد و به `/404` نرفت. `/contacts` صفحه مخاطبان ErpSmart ماند و C-100 نداشت. بدون شرکت: «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.» عرض ۳۹۰ `scrollWidth=390`، RTL، fa-IR، تاریخ جلالی داخل viewport.
- مجوز `crm.view` در PHP با ۴۰۳ پوشش داده شد. خواندن ۳۶۰ شمار Contacts و Deals را عوض نکرد (`contacts=0`, `deals=0`).
- فرصت و فعالیت آزمون پس از PASS پاک شد. C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.

## راستی‌آزمایی مجدد لید روی P04–P06

- HEAD و origin هر دو `b4795d2` بودند؛ P04 `aa37eaa`، P05 `9de0d50`، P06 `b4795d2` از قبل push شده بودند.
- آزمون لید این نوبت: `php_cash_account_form_test.php` → `CASH ACCOUNT FORM TEST: PASS`؛ `php_shell_sales_purchase_draft_test.php` → `SHELL SALES PURCHASE DRAFT TEST: PASS`؛ `php_crm_http_contract_test.php` → `CRM HTTP CONTRACT TEST: PASS`؛ `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`؛ `php_sor_form_writes_test.php` → `SOR FORM WRITES TEST: PASS`.
- مرورگر لید: `/cash-accounts` دکمه «ایجاد حساب خزانه» و BNK-1؛ `/sales-docs` INV-1 با ۱۴۰۵/۱۰/۰۷ و «ایجاد پیش‌نویس»؛ `/crm-customers` ردیف C-100 مشتری سپهر و برچسب جدا از `/contacts`. `dir=rtl` و `lang=fa-IR`.
- پذیرش قبلی P04–P06 با این شواهد تأیید شد.

## P07 — نگاشت هویت و دروازه CI پوسته — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q8 اعمال شد. نگاشت صریح ماند. SSO و ادغام جداول کاربر شروع نشد. صفحه access اعضا/نقش ریشه پیاده نشد.
- نیازمندی‌ها: ED-TEN-001 (ناقص ماند؛ CI پوسته آمد، fallback ریشه `Tenant::boot` ماند)، ED-TEN-002 (بسته ماند؛ ایزولاسیون دو شرکت دوباره آزموده شد)، ED-TEN-003 (پیاده نشده ماند)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_mapping_admin_test.php` → `SHELL MAPPING ADMIN TEST: PASS`؛ `php_shell_scope_proposal_test.php` → `SHELL SCOPE PROPOSAL TEST: PASS`؛ هارنس محلی `tests/harness/shell_scope_ci_run.sh` → `SHELL SCOPE CI: PASS` پس از LF کردن اسکریپت. workflow `.github/workflows/shell-scope-gate.yml` مستقرکننده نیست.
- مرورگر لید روی `http://127.0.0.1:8088` به‌عنوان admin: `/settings/shell-mapping` عنوان «نگاشت هویت»، فرم چهار فیلد صریح، شرکت تا انتخاب فضای کاری غیرفعال و بدون پیش‌فرض. ثبت خالی پیام «کاربر ErpSmart، بازیگر ریشه، فضای کاری و شرکت را صریح انتخاب کنید. شرکت پیش‌فرض انتخاب نمی‌شود.» داد. ردیف زنده Admin به موسسه شهر کتاب مرکزی فعال ماند. نگاشت موقت همان admin به فروشگاه شهر کتاب مرکزی ثبت شد. `/parties` شرکت ۱ مقدار C-100/S-200 را نشان داد؛ تعویض به شرکت ۲ فهرست خالی «هنوز رکوردی برای این شرکت ثبت نشده است.» داد و C-100 نشت نکرد. نگاشت موقت لغو و ردیف آزمایشی پاک شد. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- کاربر بی‌نگاشت در آزمون PHP جدول خالی دید، C-100 ندید و نوشتن طرف‌حساب را ننوشت. غیرمدیر ۴۰۳ گرفت. نوشتن فقط `shell_actor_bindings` بود. fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `dcb8154`

## P08 — یک mode موتور و صداقت worker — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q12 اعمال شد. ذخیره پوسته همان کلید `ai_engine_mode` را می‌نویسد که موتور ریشه می‌خواند.
- نیازمندی‌ها: ED-AI-009 (از پیاده نشده به ناقص؛ heartbeat و صداقت URL آمد، توکن/lease ماند)، ED-AI-014 (ناقص ماند؛ دو کلید mode رفع شد، سیاست درگاه مدل اصل نیست)، ED-AI-021 (ناقص ماند؛ حالت مؤثر دیده می‌شود، دلیل انتخاب و worker زنده کامل نیست)
- نوبت اول لید رد شد چون `workerHeartbeatAt` بدون workspace مقدار `MAX(last_seen_at)` همه فضاها را می‌خواند. پس از fail-closed، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_engine_mode_test.php` → `WORKER URL EMPTY: not configured / not ready` و `SHELL ENGINE MODE TEST: PASS`؛ `php_shell_chat_contract_test.php` → `SHELL CHAT CONTRACT TEST: PASS` و `NO LIVE MODEL ROUND`؛ `php_host_api_engine_test.php` → `HOST API ENGINE TEST: PASS`. آزمون بدون workspace با ردیف موقت worker فضای ۱ مقدار heartbeat را null نگه داشت و ردیف موقت پاک شد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/ai` با `dir=rtl` و `lang=fa-IR` حالت ذخیره‌شده `auto` و مؤثر `remote_worker` چون کلید نیست؛ کارگر «تنظیم نشده؛ آماده نیست». ذخیره `host_api` حالت ذخیره‌شده و مؤثر را `host_api` کرد و ریشه همان مقدار را خواند. `/assistant` سربرگ «حالت: host_api» و «کارگر: تنظیم نشده؛ آماده نیست» را نشان داد. حالت به `auto` برگشت. عرض ۳۹۰ روی هر دو صفحه `scrollWidth=390`. غیرمدیر در PHP ۴۰۳ گرفت. MCP خاموش ماند. `llm_round` ادعا نشد.
- باقیمانده غیرمسدودکننده پذیرش P08: مدیریت توکن worker، lease، و سیاست درگاه مدل اصل. fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `4c2e1c0`

## P09 — ماتریس مجوز دو لایه و حالت خالی — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. نگاشت صریح P07 ماند. fallback اولین شرکت برنگشت.
- نیازمندی‌ها: ED-TEN-002 (بسته ماند)، ES-USR-002 (ناقص ماند؛ own/all روی SoR نیست)، ai.use (خواندن دستیار بدون مجوز ۴۰۳)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_permission_matrix_test.php` → `SHELL PERMISSION MATRIX TEST: PASS`؛ `php_shell_scope_proposal_test.php` → `SHELL SCOPE PROPOSAL TEST: PASS`. چهار حالت پیام جدا: Spatie «مجوز ErpSmart برای مشاهده این بخش را ندارید.»؛ نقش ریشه «نقش کاربر نگاشت‌شده در هسته اجازه مشاهده این رکوردها را ندارد.»؛ بی‌نگاشت «نگاشت فعال کاربر به شرکت اکسل ثبت نشده است.»؛ عضویت لغوشده «عضویت کاربر نگاشت‌شده در فضای کاری لغو شده است.» هیچ‌کدام fixture را ندیدند و طرف‌حساب ننوشتند.
- مرورگر لید روی `http://127.0.0.1:8088`: admin نگاشت‌شده `/parties` مقدار C-100/S-200 و `/sales-docs` مقدار INV-1 با ۱۴۰۵/۱۰/۰۷ را دید. super-admin موقت بی‌نگاشت روی `/parties`، `/sales-docs` و `/items` پیام بی‌نگاشت داد، دکمه ایجاد نداشت و C-100/INV-1/SKU-1 ندید. POST طرف‌حساب ۴۰۳ شد و ردیف P09LEADWRITE نوشته نشد. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. کاربر موقت پس از راستی‌آزمایی پاک شد. نگاشت زنده admin ماند.
- باقیمانده غیرمسدودکننده: پیام ۴۰۳ نوشتن Innoclapps عمومی است؛ صفحه خالی پیام حالت را جدا نشان می‌دهد.
- commit: `a921629`

## P10 — تنظیمات حسابداری و گزارش خرید طرف — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. نرخ قانونی یا مالیاتی ساخته نشد.
- نیازمندی‌ها: ED-ACC-008 (بسته)، ED-ACC-005 (گزارش خرید طرف آمد؛ تراز بدون ستون تاریخ؛ ردیف ناقص ماند)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_accounting_settings_report_test.php` → `P10 accounting settings and purchase-by-party PASS` و `voucher_balance_control original=error restored` و `error rejects unbalanced save/post; none and warn allow as VoucherDomain does`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/accounting-settings` با `dir=rtl` و `lang=fa-IR` کنترل بالانس را از error به warn ذخیره کرد و مقدار DB شرکت ۱ `warn` شد. سپس به `error` برگشت. تاریخ آخرین ذخیره ۱۴۰۵/۱۰/۱۰. `/trial-balance-lines` ردیف‌های 1101 صندوق و 4101 فروش را نشان داد. `/purchase-by-party` پیام خالی «برای این شرکت سند خریدی ثبت نشده است.» داد. عرض ۳۹۰ هر سه صفحه `scrollWidth=390`.
- بدون شرکت ۴۲۲ فارسی؛ نشت شرکت دیگر، بی‌نگاشت و بدون مجوز Spatie در آزمون ۴۰۳/۴۲۲ ماند. `warn` پیام جدا نمی‌دهد چون VoucherDomain اصل فقط `error` را می‌بندد. ردیف Spatie `accounting.settings.manage` در `tbl_permissions` این محیط نیست؛ super-admin صفحه را دید و کاربر بدون مجوز ۴۰۳ گرفت.
- fixture موقت P10 پاک شد. voucher_balance_control شرکت ۱ روی `error` ماند. C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `9152117`

## P11 — پیش‌فرض فارسی commitشده — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q4/Q7 اعمال شد. زبان انگلیسی LTR ماند.
- نیازمندی‌ها: ED-IR-001 (بسته)، ED-IR-004 (بسته)، ES-PLT-007 (بسته؛ پیش‌فرض محصول fa_IR شد و سازوکار زبان کاربر ماند)
- نوبت اول لید رد شد چون نصب تازه مدیر را بدون locale می‌ساخت و پیش‌فرض ستون `tbl_users.locale` مقدار `en` بود؛ پس از ورود پوسته انگلیسی LTR می‌شد. پس از تنظیم locale مدیر از config و پیش‌فرض ستون `fa_IR` بدون بازنویسی کاربران موجود، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_locale_default_test.php` → `SHELL LOCALE DEFAULT TEST: PASS; locale_default=fa_IR; rtl=locale; timezone=Asia/Tehran; admin_locale=fa_IR`؛ رگرسیون `php_shell_jalali_form_test.php` → `SHELL_JALALI_FORM=PASS; sales_default=2026-12-31; inv1_display=۱۴۰۵/۱۰/۰۷`.
- مرورگر لید روی `http://127.0.0.1:8088` پس از خروج: `/login` عنوان «ورود»، `dir=rtl`، `lang=fa-IR`. عرض ۳۹۰ `scrollWidth=390` و فرم ورود داخل viewport. `.env` محلی از قبل `APP_LOCALE=fa_IR` داشت؛ پیش‌فرض commitشده دیگر به FORCE_RTL وابسته نیست.
- باقیمانده غیرمسدودکننده: کاربران موجود با `locale=en` انگلیسی می‌مانند. نمایش datetimeهای ذخیره‌شده با TZ قبلی UTC ممکن است ۳٫۵ ساعت جابه‌جا دیده شود؛ تاریخ `Y-m-d` جابه‌جا نشد.
- کاربر آزمایشی P11 پاک شد. admin محلی `fa_IR` ماند.
- commit: `ae7a6fa`

## P12 — اعتبار پرتال، یادداشت، دفترتلفن، کتابخانه — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. Contacts جدا ماند.
- نیازمندی‌ها: ED-WB-003 (بسته)، ED-WB-009 (بسته)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_workbench_secrets_test.php` → `SHELL_WORKBENCH_SECRETS=PASS; portal=7; note=10; phone=9; library=9`. JSON فهرست/جزئیات/جدول رمز یا `password_enc` نداشت. رمز خالی مقدار قبلی را نگه داشت. نمایش بی‌احراز رد شد. بدون مجوز و بی‌نگاشت ننوشتند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/portal-systems` ایجاد P12LEAD-USER با رمز که در فهرست دیده نشد؛ `/portal-systems/8` «نمایش رمز» مقدار را نشان داد. ویرایش نام کاربری با رمز خالی مقدار قبلی را نگه داشت. `/legacy-notes` یادداشت P12LEAD با سررسید ۱۴۰۵/۱۰/۱۰ ساخت و DB مقدار `2026-12-31` ذخیره کرد. `/legacy-phonebook` ردیف P12LEAD phone با شرکت ۱ ساخت. `/legacy-library` دکمه «بارگذاری فایل» داشت. عرض ۳۹۰ روی پرتال و یادداشت `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: فیلد رمز در فرم `type=text` است؛ دکمه حذف جزئیات برچسب «بایگانی» دارد.
- fixture موقت P12LEAD پس از راستی‌آزمایی پاک شد. C-100/S-200 ماندند.
- commit: `64f6d6a`

## P13 — ایجاد شرکت میزکار و گام تأیید خزانه — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q11 اعمال شد. تأیید پیشنهاد از اجرا جدا ماند. گام تأیید خزانه از ثبت دفتر جدا است.
- نیازمندی‌ها: ED-WB-002 (بسته)، ED-AR-002 (بسته)، ED-TRS-003 (بسته)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_company_treasury_confirm_test.php` → `SHELL_COMPANY_TREASURY_CONFIRM=PASS; company=114; receipt=57; payment=17; http_receipt=58`؛ رگرسیون `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`؛ `php_shell_allocate_proposal_test.php` → `SHELL ALLOCATE PROPOSAL TEST: PASS`؛ `php_shell_allocate_action_resolve_test.php` → `SHELL ALLOCATE ACTION RESOLVE TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/work-companies` دکمه «ایجاد اطلاعات شرکت»، نام خالی «فیلد نام شرکت الزامی است.»، ایجاد P13LEAD-CO با شناسه ملی `1010P13LEAD` روی `/work-companies/118`. شرکت تازه واحد حسابداری seed نکرد و نگاشت admin روی شرکت ۱ ماند. `/ar-receipts` حالت خالی فارسی. پیش‌نویس روی BNK-1 بدون نگاشت GL پیام «برای این حساب خزانه، نگاشت دفتر کل تنظیم نشده است.» داد و ردیف ننوشت. روی شرکت موقت P13LEAD-TRS پیش‌نویس ARR-4C87BA با تاریخ ۱۴۰۵/۱۰/۱۰ ذخیره میلادی `2026-12-31` ساخت. اقدام پیش‌نویس فقط «تأیید رسید دریافت» بود. تأیید سازنده پیام «ایجادکننده نمی‌تواند همان رسید را تأیید کند (Maker/Checker).» داد و وضعیت draft ماند. تأییدکننده وضعیت را approved کرد و صندوق/سند ننوشت. پیشنهاد ۱۳۸۵ تأیید شد و رسید approved ماند؛ اجرا وضعیت posted، سند ۳۱۹ و یک گردش صندوق نوشت. عرض ۳۹۰ روی رسید و فهرست شرکت `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: فیلد وضعیت خام هنوز `draft`/`approved`/`posted` نشان می‌دهد؛ «وضعیت تسویه» فارسی است. زمان پیشنهاد میلادی ماند.
- fixture موقت P13LEAD و کاربر تأییدکننده پاک شد. نگاشت admin به شرکت ۱ برگشت. C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `3247889`

## P14 — میز بازرگانی و تولید و حاشیه فروش — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. میزها فقط‌خواندنی ماندند. حاشیه بدون landed عدد جعلی نساخت.
- نیازمندی‌ها: ED-TRD-002 (بسته)، ED-MF-005 (بسته)، ED-O2C-001 (بسته)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_cockpit_surface_test.php` → `PASS p14_trading_cockpit_surface` و `PASS p14_manufacturing_gl_blocked` و `PASS p14_sales_margin_honest_label`. آزمون مجوز لید `P14_PERM_SCOPE=PASS`: بدون مجوز و بی‌نگاشت ۴۰۳؛ بدون شرکت ۴۲۲؛ POST میز ۴۰۰+. شرکت ۲ برای admin نگاشت‌نشده `scope_unmapped` داد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/trading` شمارنده‌های صفر و «برای این شرکت رکوردی در هسته نیست.» سپس با سفارش موقت P14LEAD-PO شمارنده سفارش ۱ و در انتظار رسید ۱، ردیف تأمین‌کننده آریا، تاریخ ۱۴۰۵/۱۰/۱۰ و گام purchase_order. برچسب PAID نبود. `/manufacturing` شمارنده صفر، `GL_BLOCKED`، «ردیفی وجود ندارد.» `/sales-docs/1` تاریخ ۱۴۰۵/۱۰/۰۷ و «تحویل ثبت نشده — حاشیه قابل محاسبه نیست.» عرض ۳۹۰ هر سه صفحه `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. جهش از میز بسته بود (`mutation: false`).
- باقیمانده غیرمسدودکننده: وضعیت PO هنوز `approved` انگلیسی است. یکی از یادداشت‌های تولید متن انگلیسی دامنه اصل را تکرار می‌کند.
- سفارش موقت P14LEAD-PO پاک شد. C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `8370d1c`

## P15 — چرخه چک و برگشت موجودی — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. برگشت فقط برای حرکت WMS اصل دامنه است. تأیید پیشنهاد اجرا نیست.
- نیازمندی‌ها: ED-TRS-004 (بسته)، ED-INV-003 (بسته)
- نوبت اول لید رد شد چون POST اقدام گذار چک و برگشت موجودی به `/404` می‌خورد. نوبت دوم رد شد چون `AiProposalView.vue` ابزارهای تازه را در فهرست اجرا نداشت. نوبت سوم رد شد چون لینک نتیجه برگشت به شناسه رویداد WMS می‌رفت و `/404` می‌داد. پس از سه اصلاح، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_check_cycle_inventory_reverse_test.php` → `PASS: php_shell_check_cycle_inventory_reverse_test.php`؛ `php_shell_check_action_resolve_test.php` → `SHELL CHECK ACTION RESOLVE TEST: PASS`؛ `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`. آزمون دامنه بدون مجوز اجرا `permission_denied` داد و شرکت نامرتبط `proposal_not_scoped` داد. CHK-100 باز و سررسید `2026-12-28` ماند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/acc-checks` برای CHK-100 سررسید ۱۴۰۵/۱۰/۰۷ و وضعیت باز. پیشنهاد ۱۴۵۲ ثبت چک P15LEAD-CHK پس از تأیید ردیف نساخت؛ اجرا چک ۵۹ را با سررسید ذخیره‌شده `2026-12-31` و نمایش ۱۴۰۵/۱۰/۱۰ ساخت. پیشنهاد ۱۴۸۸ تأیید شد و وضعیت باز ماند؛ اجرا وضعیت را وصول کرد. حرکت آزمایشی ۳۹۱ موجودی SKU-P15LEAD را ۳ کرد. پیشنهاد ۱۴۹۹ تأیید شد و موجودی ۳ ماند؛ اجرا موجودی را ۰ کرد، سند دفتر نساخت، و لینک نتیجه `/stock-movements/392` ردیف برگشت `production_fg_reversal` را باز کرد. عرض ۳۹۰ روی فهرست چک `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: جهت چک هنوز `receivable` انگلیسی است. زمان پیشنهاد میلادی ماند. رسید خرید انبار غیر WMS از این ابزار برگشت نمی‌خورد، مطابق `InventoryDomain::reverseMovement` اصل.
- fixture موقت P15LEAD پاک شد. CHK-100، C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، 1101/4101 ماندند.
- commit: `4a79aca`

## P16 — پیشنهاد پیش‌نویس از دستیار پس از grounding — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. تأیید پیشنهاد اجرا نیست. دور مدل زنده ادعا نشد.
- نیازمندی‌ها: ED-AI-011 (بسته)، ED-AI-003 (بسته ماند؛ کلید retry پایدار و متن دستیار با `/ai-proposals` یکی شد)
- نوبت اول لید رد شد چون پرامپت یک‌خطی `/assistant` پیشنهاد نساخت. نوبت دوم رد شد چون `php_shell_posting_proposal_test.php` ابزار پیش‌نویس را ابزار ثبت دامنه می‌پنداشت و روی شکست fixture `SPTEST` را پاک نمی‌کرد. پس از اصلاح آزمون، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_shell_chat_draft_proposal_test.php` → `SHELL CHAT DRAFT PROPOSAL TEST: PASS`؛ `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`؛ `php_shell_scope_proposal_test.php` → `SHELL SCOPE PROPOSAL TEST: PASS`. عبارت مبهم، پرامپت ناقص سند، مانده غیربدهکار، بی‌مجوز و شرکت نامرتبط پیشنهادی نساختند یا انتقال را رد کردند. retry اجرا همان کلید را replay کرد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/assistant` پرامپت «پیش‌نویس فاکتور فروش بساز» گفت پیشنهادی ساخته نشد. پرامپت یک‌خطی C-100 / SKU-1 پیشنهاد ۱۵۴۸ را ساخت. `/ai-proposals/1548` پس از تأیید وضعیت approved ماند و فروش ننوشت؛ اجرا پیش‌نویس ۱۹۷ با تاریخ ذخیره‌شده `2026-12-31` و نمایش ۱۴۰۵/۱۰/۱۰ ساخت و دفتر/انبار/صندوق ننوشت. پرامپت ناقص سند و مانده غیربدهکار پیشنهادی نساختند. پس از سند موقت بدهکار، پرامپت grounded پیشنهاد ۱۵۴۹ ساخت. تأیید سند ننوشت؛ اجرا پیش‌نویس ۳۵۴ متوازن ۱۱۰۱/۴۱۰۱ با تاریخ `2027-01-01` و نمایش ۱۴۰۵/۱۰/۱۱ ساخت. کلید UI `shell-{action}-{id}-{version}` است. عرض ۳۹۰ روی دستیار، صندوق و سند `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: وضعیت سند هنوز `draft` انگلیسی است. زمان پیشنهاد میلادی ماند. لینک نتیجه اجرا در جزئیات پیشنهاد دیده نشد. پاسخ fallback است و `llm_round` ادعا نشد.
- fixture موقت P16 و سند بدهکار پاک شد. INV-1، C-100/S-200، SKU-1، WH-1، BNK-1، CHK-100، 1101/4101 و پیشنهاد نمونه ۱ ماندند.
- commit: `ca73e0e`

## P18 — قرارداد Resource برای SoR و فیلد سفارشی — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. Contacts و انبار CRM جدا ماندند. چندگزینه‌ای SoR صریحاً بسته شد.
- نیازمندی‌ها: ES-PLT-005 (بسته)، ES-PLT-006 (بسته)
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا؛ `php_sor_resource_contract_test.php` → `PASS sor resource contract`؛ `php_sor_custom_field_schema_test.php` → `PASS sor custom field schema`؛ `php_native_remaining_domains_test.php` → `NATIVE REMAINING DOMAINS TEST: PASS`؛ `php_shell_scope_proposal_test.php` → `SHELL SCOPE PROPOSAL TEST: PASS`. بی‌نگاشت `authorizedToCreate` و `create` هر دو false بودند. ستون `cf_sor_probe` روی `exceldev.acc_parties` اضافه و حذف شد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/parties` دکمه «ایجاد طرف‌حساب»، C-100/S-200، ایجاد P18LEAD با شناسه ۳۵۲. منوی فهرست «شخصی‌سازی فیلدها» را نشان داد. `/settings/fields/parties` باز شد و MultiSelect پیام «فیلد سفارشی چندگزینه‌ای برای موجودیت‌های سیستم حسابداری هنوز پشتیبانی نمی‌شود.» داد و ردیف نساخت. `/sales-docs` دکمه ایجاد پیش‌نویس داشت و شخصی‌سازی فیلد در منو نبود؛ POST `/api/custom-fields` برای sales-docs مقدار ۴۲۲ داد. عرض ۳۹۰ روی طرف‌حساب و تنظیمات فیلد `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: نشانی مستقیم `/settings/fields/sales-docs` هنوز صفحه را نشان می‌دهد، ولی ذخیره رد می‌شود. پرچم `$fieldsCustomizable` روی بعضی Resourceهای غیرپایه هنوز true است و دروازه مرکزی آن را می‌بندد.
- طرف موقت P18LEAD پاک شد. C-100/S-200، SKU-1، INV-1 ماندند. مخاطب CRM برای P18LEAD ساخته نشد.
- commit: `660b078`

## P19 — بسته استقرار یکپارچه dry-run — پذیرفته (فقط dry-run)

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q14 اعمال شد. هیچ ادعای `STAGING_DEPLOY_VERIFIED` نشد. apply روی excel2 انجام نشد.
- نیازمندی‌ها: ED-PLT-001 (ناقص ماند؛ dry-run آمد، میزبان خوانده نشد)، ED-PLT-005 (ناقص ماند؛ API ریشه در بسته dry-run هست، سازگاری URL روی ۸۰۸۸ تأیید نشد)، ED-REL-001 (ناقص ماند؛ تولید NOT_DEPLOYED)
- نوبت اول لید رد شد چون dry-run پایتون `erpsmart/modules/Saas/vendor/`، فایل‌های `.log` و `erpsmart/scripts/_*` را کپی می‌کرد. نوبت دوم رد شد چون `ErpsmartControlledSync::buildPlan` همان نشت را داشت و `staging_cron_deploy.php` از همان مسیر اعمال می‌کند. پس از هم‌ترازی Python و PHP، لید دوباره آزمود و فقط dry-run را پذیرفت.
- آزمون لید: `php -l` روی `scripts/lib/erpsmart_controlled_sync.php` و `tests/php_unified_deploy_package_hygiene_test.php` بدون خطا؛ `python scripts/agentic_controlled_cpanel_sync.py --selftest` → `selftest_ok: true`؛ `python -m unittest tests.test_unified_deploy_dry_run tests.test_staging_package_guards -v` → ۱۱ آزمون OK؛ `php tests/php_unified_deploy_package_hygiene_test.php` → ۱۵ PASS، `copy_count=6000`، `nested_vendor_count=0`. طرح پایتون و PHP هر دو ۶۰۰۰ کپی داشتند. نشت Saas vendor، nested vendor، لاگ و اسکریپت `_` صفر بود. `index.php`، `api.php`، `accounting_api.php`، `mcp_api.php`، `erpsmart/public/build/manifest.json` و `erpsmart/bootstrap/app.php` در طرح بودند. ۲۰ فایل `erpsmart/public/vendor/` عمداً ماند. `app/config.php` و `erpsmart/.env` کپی نشدند. dest آزمایشی mutate نشد. مسیر تولید رد شد. manifest مقدار `mode=dry_run`، `package_scope=unified_excel_dev_v1`، `canonical_dest_hint=/home3/zzflgmfd/excel2.bcsrp/` و `staging_deploy_verified=false` داشت. `.cpanel.yml` همچنان `/bin/false` است.
- مرورگر: برای dry-run لازم نبود.
- باقیمانده: apply روی میزبان منتظر Q14 و دسترسی است. Composer روی میزبان باید vendor ریشه و ماژول را نصب کند.
- commit: `b07102d`
- راستی‌آزمایی دوباره لید جاری روی HEAD پس از P17/P22: `python scripts/agentic_controlled_cpanel_sync.py --selftest` → `selftest_ok: true`؛ ۱۱ آزمون unittest OK؛ `php_unified_deploy_package_hygiene_test.php` → ۱۵ PASS، `copy_count=6005`، `nested_vendor_count=0`. dry-run CLI به مقصد موقت mutate نکرد. نشت Saas vendor، nested vendor، فایل `.log` و اسکریپت `_` صفر بود. `index.php`، `api.php`، `accounting_api.php`، `mcp_api.php`، `erpsmart/public/build/manifest.json` و `erpsmart/bootstrap/app.php` در طرح بودند. `app/config.php` و `erpsmart/.env` با skip_preserve ماندند. manifest مقدار `mode=dry_run`، `package_scope=unified_excel_dev_v1`، `canonical_dest_hint=/home3/zzflgmfd/excel2.bcsrp/` و `staging_deploy_verified=false` داشت. `.cpanel.yml` همچنان `/bin/false` است. apply تولید رد شد. `tests/_p19lead_*` در درخت نبود. apply میزبان همچنان منتظر Q14 است.

## P17 — RAG، MCP ریشه، مشاهده‌پذیری — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. MCP پیش‌فرض خاموش ماند. دور مدل زنده ادعا نشد.
- نیازمندی‌ها: ED-AI-017 (بسته)، ED-AI-018 (بسته)، ED-AI-013 (ناقص ماند؛ مشاهده‌پذیری fallback آمد، ردپای دور مدل زنده نه)، ED-AI-012 (ناقص ماند)، ED-AI-020 (ناقص ماند)
- نوبت اول لید رد شد چون `php_shell_rag_acl_test.php` برای جستجوی نامرتبط استناد خالی نمی‌داد. توکن `rag` داخل برچسب fixture `P17RAG` تطبیق زیررشته‌ای می‌خورد. پس از تطبیق واژه کامل، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی `AiRagRetriever.php` بدون خطا؛ `php_shell_rag_acl_test.php` → `SHELL RAG ACL TEST: PASS` و `SHELL RAG FIXTURE CLEANUP: PASS`؛ `php_mcp_deploy_path_test.php` → `MCP DEPLOY PATH TEST: PASS` با GET 503 و POST 503؛ `php_mcp_security_test.php` → `MCP_SECURITY_PASS`؛ `php_shell_observability_test.php` → `SHELL OBSERVABILITY TEST: PASS` و `NO LIVE MODEL ROUND`؛ `php_enterprise_rag_acl_test.php` → OK. شرکت دیگر، سند بدون ACL نقش، بی‌مجوز و بدون شرکت نشت نکردند. پرسش مانده RAG را رد کرد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/ai-rag-sources` پیام «منبع بازیابی برای این شرکت ثبت نشده است.» داد. `/assistant` بازیابی «راهنمای مالیات ارزش افزوده» همان پیام خالی را نشان داد. ارسال همان پرسش استناد `DOCUMENT_EVIDENCE` جدا از واقعیت زنده داد و `llm_round: خیر`. «مانده مشتری C-100» دفتر طرف‌حساب و برچسب `LIVE_ERP_FACT` داد و ابزار `party_ledger` را نشان داد. `/mcp_api.php` JSON با `enabled:false` و HTTP 503. عرض ۳۹۰ روی دستیار و منابع بازیابی `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: کارها به‌خاطر worker تنظیم‌نشده در صف `queued` ماندند. تأخیر پاسخ دفتر گاهی `—` بود. یافته/پیش‌بینی جلالی و مسیر معنایی lookup/remember پیاده نشد.
- fixture موقت P17RAG پاک شد. C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `06cc6b6`. HEAD و origin پس از push هر دو `06cc6b6` بودند.
- راستی‌آزمایی دوباره لید پس از `06cc6b6`: درخت commitشده `mcp_api.php` هنوز بدون بافر BOM بود و حالت خالی `/ai-rag-sources` دکمه ایجاد نشان می‌داد در حالی که capabilities.create برابر false بود. پس از بافر خروجی در `mcp_api.php` و بستن دکمه/دیالوگ ایجاد وقتی create نیست، لید دوباره آزمود. GET و POST روی `http://127.0.0.1:8088/mcp_api.php` هر دو HTTP 503 و بدون Warning بودند. `php_shell_rag_acl_test.php`، `php_shell_observability_test.php`، `php_mcp_deploy_path_test.php`، `php_mcp_security_test.php` و `php_enterprise_rag_acl_test.php` PASS شدند. `/ai-rag-sources` پیام خالی فارسی را بدون دکمه ایجاد نشان داد. `/parties` همچنان «ایجاد طرف‌حساب» و C-100/S-200 را داشت. عرض ۳۹۰ روی منابع بازیابی `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. fixtureهای P17RAG صفر ماندند.
- commit پیگیری P17: `58814ad`. HEAD و origin پس از آن هر دو `58814ad` بودند.

## P22 — SaaS و runbook هویت — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q9 اعمال شد. وصل خودکار مستأجر به workspace ممنوع ماند. SaaS فعال نشد. شرکت پیش‌فرض انتخاب نشد.
- نیازمندی‌ها: ES-SAAS-001 (ناقص ماند؛ ماتریس هویت آمد، فعال‌سازی و ثبت مستأجر اصل ناتمام ماند)، ED-TEN-004 (پیاده نشده ماند؛ runbook ایجاد و ورود workspace را فقط سطح ریشه اعلام کرد)
- نوبت اول لید رد شد چون runbook می‌گفت مستأجر می‌تواند در CRM کار کند، در حالی که `/saas/tenants` به ۴۰۳ می‌رفت. پس از ثبت درگاه `saas_module_active` لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی `tests/php_shell_identity_saas_test.php` بدون خطا؛ `php_shell_mapping_admin_test.php` → `SHELL MAPPING ADMIN TEST: PASS`؛ `php_shell_scope_proposal_test.php` → `SHELL SCOPE PROPOSAL TEST: PASS`؛ `php_shell_identity_saas_test.php` → `SHELL IDENTITY SAAS TEST: PASS`. کاربر موقت آزمون پاک شد. نگاشت زنده admin روی شرکت ۱ ماند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/shell-mapping` چهار فیلد صریح و بدون شرکت پیش‌فرض؛ ردیف Admin به موسسه شهر کتاب مرکزی فعال. `/parties` مقدار C-100 و S-200. `/contacts` خالی و بدون C-100. `/settings/Saas` فرم کد فعال‌سازی را نشان داد و فعال نشد. `/saas/tenants` به `/403` با پیام `Module is inactive. Please activate it via settings/saas.` رفت. عرض ۳۹۰ روی نگاشت، طرف‌حساب، مخاطب، تنظیمات SaaS و ۴۰۳ مقدار `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده: فعال‌سازی SaaS و کنسول platform پوسته انجام نشد. فایل‌های ارز P20 در درخت کاری شروع شده بود و چون P20 منتظر Q6 است commit نشد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `e80e416`. HEAD و origin پس از push هر دو `e80e416` بودند.

## P20 — ارز CRM و نمایش تومان — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q6 اعمال شد. دفتر IRR ماند. تومان فقط نمایش و ورود طبق پروفایل شرکت است. تبدیل خاموش در `ShellFormDomain` نیست.
- نیازمندی‌ها: ED-IR-003 (بسته)، ES-BIL-001 (پیاده‌شده بدون آزمون ماند؛ پیش‌فرض ارز معامله IRR شد)
- نوبت‌های قبلی لید به‌خاطر USD زنده، مبلغ بدون برچسب، تبدیل دوگانه سقف اعتبار، و فهرست TOMAN که هنوز ریال نشان می‌داد رد شد. پس از تبدیل یک‌باره در persist و خواندن `moneyDisplay` از `useShellScope` در NumericField، لید دوباره آزمود و پذیرفت.
- آزمون لید: `php -l` روی `SorIranMoney.php`، `SorReadResource.php` و `php_p20_money_test.php` بدون خطا؛ `php_p20_money_test.php` → `OK: P20 money — live IRR, single toman write, HTTP verified, ledger IRR`؛ `php_iran_localization_rc1_test.php` → `IRAN_LOCALIZATION_PHP=PASS`. HTTP جدا: فی ۱۰۰۰ و سقف اعتبار ۱۰۰۰ زیر TOMAN هر دو ۱۰۰۰۰.۰۰ ریال ذخیره شدند و برچسب `۱۰۰۰.۰۰ تومان` دادند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/deals` خالی فارسی؛ `/deals/create` مبلغ IRR؛ معامله موقت P20LEAD-DEAL با مبلغ `1000.000` ساخته و حذف دائمی شد. با پروفایل IRR، `/sales-docs` مقدار INV-1 را `۰.00 ریال` و تاریخ `۱۴۰۵/۱۰/۰۷` نشان داد. با پروفایل TOMAN، فهرست فروش `۰.00 تومان`، طرف‌حساب C-100/S-200 `۰.00 تومان`، جزئیات INV-1 `۰.۰۰ تومان`، فرم پیش‌نویس فی/تخفیف با پسوند تومان، و فرم طرف‌حساب سقف اعتبار با پسوند تومان بود. ایجاد پیش‌نویس با فی ۱۰۰۰ تومان، ذخیره `10000.00` ریال و نمایش `۱۰۰۰.۰۰ تومان` داد و پیش‌نویس پاک شد. فرم خالی طرف‌حساب دکمه ایجاد را غیرفعال کرد. عرض ۳۹۰ روی فروش، طرف‌حساب و ایجاد معامله `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. پروفایل شرکت ۱ بعداً به IRR برگشت و INV-1 دوباره ریال نشان داد.
- باقیمانده غیرمسدودکننده: تاریخ ایجاد معامله در صفحه CRM هنوز میلادی است. ES-BIL-001 آزمون کاتالوگ Billable جدا ندارد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. سطرهای یتیم فروش پاک شد.
- commit: `ce0cc69`. HEAD و origin پس از push هر دو `ce0cc69` بودند.

## P21 — تنظیمات پلتفرم ریشه و OAuth — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q16 اعمال شد. ورود Google ریشه و SMTP/قاصدک به پوسته منتقل نشد. راز در git یا UI گذاشته نشد.
- نیازمندی‌ها: ED-PLT-004 (ناقص ماند؛ runbook آمد، OAuth ریشه روی پوسته نیست)، ED-PLT-007 (از پیاده نشده به ناقص رفت؛ اعلام سطح ریشه آمد، فرم ریشه منتقل نشد)
- آزمون لید: `php -l` روی `tests/php_platform_settings_runbook_test.php` بدون خطا؛ `php_platform_settings_runbook_test.php` → `PLATFORM SETTINGS RUNBOOK TEST: PASS`. `index.php` هنوز `google_start` و دروازه platform admin تنظیمات را دارد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/general` اعلان «ریشه تنها سطح ورود Google excel-dev و SMTP/قاصدک تا درخواست مالک» و مسیر `docs/ai/audit/08-PLATFORM-SETTINGS-RUNBOOK.md` را نشان داد. `/settings/integrations/google` اعلان جدا گفت این فرم یکپارچه‌سازی CRM/Gmail است نه ورود ریشه؛ فیلد رمز کلاینت خالی بود. `/login` دکمه Google ریشه نداشت. `GET /index.php?page=settings` روی ۸۰۸۸ به `/index.php/login` لاراول رفت. عرض ۳۹۰ روی تنظیمات عمومی و Google مقدار `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. ارز عمومی IRR ماند.
- باقیمانده: انتقال تنظیمات ریشه به پوسته فقط با درخواست مالک. runbook از ۸۰۸۸ به‌صورت فایل سرو نمی‌شود و UI مسیر مخزن را نشان می‌دهد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 دست نخورده ماندند.
- commit: `f0cbccb`. HEAD و origin پس از push هر دو `f0cbccb` بودند.

## راستی‌آزمایی مجدد لید روی P20–P21

- HEAD و origin هر دو `f0cbccb` بودند. P20 `ce0cc69` و P21 `f0cbccb` از قبل push شده بودند. این لید پذیرش را بدون آزمون دوباره قبول نکرد.
- آزمون لید این نوبت: `php -l` روی `php_p20_money_test.php` و `php_platform_settings_runbook_test.php` بدون خطا؛ `php_p20_money_test.php` → `OK: P20 money — live IRR, single toman write, HTTP verified, ledger IRR`؛ `php_iran_localization_rc1_test.php` → `IRAN_LOCALIZATION_PHP=PASS`؛ `php_platform_settings_runbook_test.php` → `PLATFORM SETTINGS RUNBOOK TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/deals/create` مبلغ `IRR` و بدون USD؛ فرم پیش‌نویس فروش با پروفایل IRR پسوند `ریال` و تاریخ `۱۴۰۵/۱۰/۱۱`؛ INV-1 تاریخ `۱۴۰۵/۱۰/۰۷` و مبلغ `۰.00 ریال`. با پروفایل موقت TOMAN فهرست `۰.00 تومان` و فی/تخفیف `تومان` شد. پروفایل شرکت ۱ بعداً به IRR برگشت و INV-1 دوباره ریال نشان داد. `/settings/general` ارز IRR و اعلان ریشه تنها سطح؛ `/settings/integrations/google` اعلان یکپارچه‌سازی CRM و رمز کلاینت خالی. `/login` بدون `google_start`، `dir=rtl`، `lang=fa`. `GET /index.php?page=settings` به `/index.php/login` رفت. عرض ۳۹۰ روی فروش، ایجاد معامله، تنظیمات عمومی و Google `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- پذیرش قبلی P20 و P21 با این شواهد تأیید شد. P23 هنوز پذیرفته نشده است.

## راستی‌آزمایی مجدد لید روی P22

- HEAD و origin هر دو `901750e` بودند. پیاده‌سازی P22 از قبل در `e80e416` commit شده بود. این لید پذیرش را بدون آزمون دوباره قبول نکرد. پیش‌فرض Q9 ماند. وصل خودکار مستأجر به workspace انجام نشد. SaaS فعال نشد. شرکت پیش‌فرض انتخاب نشد.
- نیازمندی‌ها: ES-SAAS-001 (ناقص ماند؛ ماتریس هویت آمد، فعال‌سازی و ثبت مستأجر اصل ناتمام ماند)، ED-TEN-004 (پیاده نشده ماند؛ runbook ایجاد و ورود workspace را فقط سطح ریشه اعلام کرد). شمارش ۰۲ عوض نشد: پیاده‌شده و آزموده ۴۲، پیاده‌شده بدون آزمون ۵۵، ناقص ۳۶، پیاده نشده ۲، عمداً خارج از دامنه ۴. تعداد شکاف ۳۸ ماند.
- آزمون لید: `php -l` روی `tests/php_shell_identity_saas_test.php` بدون خطا؛ `php_shell_identity_saas_test.php` → `SHELL IDENTITY SAAS TEST: PASS`؛ `php_shell_mapping_admin_test.php` → `SHELL MAPPING ADMIN TEST: PASS`؛ `php_shell_scope_proposal_test.php` با `SHELL_FIXTURE_HOST=exceldev_spec_fixture` و `SHELL_FIXTURE_PORT=3306` → `SHELL SCOPE PROPOSAL TEST: PASS`؛ `php_shell_permission_matrix_test.php` → `SHELL PERMISSION MATRIX TEST: PASS`. کاربران موقت آزمون پاک شدند. نگاشت زنده admin روی شرکت ۱ ماند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/shell-mapping` چهار فیلد صریح داشت. شرکت تا انتخاب فضای کاری غیرفعال بود. پس از انتخاب workspace مقدار شرکت «انتخاب شرکت» ماند. ثبت ناقص پیام «کاربر ErpSmart، بازیگر ریشه، فضای کاری و شرکت را صریح انتخاب کنید. شرکت پیش‌فرض انتخاب نمی‌شود.» داد. ردیف Admin به موسسه شهر کتاب مرکزی فعال ماند. `/parties` مقدار C-100 و S-200 نشان داد. `/contacts` پیام «هنوز مخاطبی ایجاد نکرده‌اید.» داد و C-100 نداشت. `/settings/Saas` فرم کد فعال‌سازی را نشان داد و فعال نشد. `/saas/tenants` به `/403` با پیام `Module is inactive. Please activate it via settings/saas.` رفت. عرض ۳۹۰ روی نگاشت، طرف‌حساب، مخاطب، تنظیمات SaaS و ۴۰۳ مقدار `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده: فعال‌سازی SaaS و کنسول platform پوسته انجام نشد. `GET /api/tenants` در این محیط ۲۰۰ با فهرست خالی داد؛ درگاه UI مستأجر همچنان ۴۰۳ است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. P23 هنوز پذیرفته نشده است.
- commit پیگیری P22: `7767108`.

## P23 — RC1 روی مسیر پوسته — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. P23 به پاسخ مالک وابسته نبود. MF-1 و SYS-1 و OPS-1 و استقرار تولید ادعا نشد.
- نیازمندی‌ها: ED-RC1-001 (ناقص ماند؛ TR-1/TR-2 مسیر پوسته آمد)
- نوبت اول لید به‌خاطر PASS روی `exceldev_sor`، شکست prepare با `accounting.settings.manage`، و نبود فیلد مقدار جزئی در فرم پوسته رد شد. پس از prepare با نشست maker روی `exceldev_p23_rc1` و فیلدهای `accepted_qty` / `bill_line_quantity` دوباره آزموده شد.
- آزمون لید: `php -l` روی PHPهای تغییریافته بدون خطا. کلون یک‌بارمصرف `tables=187` سپس prepare → `database=exceldev_p23_rc1`. `php_shell_rc1_tr_path_test.php` → `PASS: TR-1 shell path outstanding_after_ap=6000.00 outstanding_final=0.00 stock_movements=1 receipt_gl_vouchers=0`؛ `PASS: TR-2 shell path invoice_net=1000.00 outstanding_final=0.00`؛ `PASS: approval_without_execute proven on TR-1 GR`؛ `PASS: php_shell_rc1_tr_path_test.php database=exceldev_p23_rc1`. آزمون `exceldev_sor` را رد می‌کند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/purchase-docs` خالی فارسی. سفارش موقت P23LEAD-PO با S-200، WH-1، SKU-1 مقدار ۱۰ و فی ۱۰۰۰ ذخیره `۱۰۰۰۰.۰۰ ریال` و تاریخ `۱۴۰۵/۱۰/۱۱` داد. فرم رسید فیلدهای مقدار پذیرفته/رد و JSON داشت. پیشنهاد مقدار ۶ پس از تأیید وضعیت `approved` ماند و رسید/حرکت صفر ماند. اجرا رسید `RCV-…` با پذیرفته `6.0000` و تاریخ `۱۴۰۵/۱۰/۱۱` ساخت. پس از رسید، فرم صورتحساب فیلد «مقدار صورتحساب این ردیف» را نشان داد. فهرست‌های صورتحساب، رسید، پرداخت، حواله و دریافت خالی فارسی بودند. `/sales-docs` مقدار INV-1 را با `۱۴۰۵/۱۰/۰۷` نشان داد. `/ai-proposals` متن «تأیید اجرا نیست» داشت. عرض ۳۹۰ روی این صفحه‌ها `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. زمان پیشنهاد هنوز میلادی است.
- fixture موقت P23LEAD پس از راستی‌آزمایی پاک شد. شرکت ۱ دوباره صفر سند خرید، صفر رسید و صفر حرکت داشت. C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 و نگاشت admin شرکت ۱ ماندند. پروفایل نمایش IRR ماند.
- رگرسیون ثبت: `php_shell_posting_proposal_test.php` یک‌بار با `FAIL` سیاست Fail-Closed فاکتور کالایی شکست. علت کد P23 نبود؛ ماژول `p2p` زنده `enabled=1` مانده بود در حالی که پیش‌فرض `ModuleRegistry` برای `p2p` برابر `false` است. پس از بازگرداندن `enabled=0`، همان آزمون → `SHELL POSTING PROPOSAL TEST: PASS`. شرکت ۱ صفر سند خرید، صفر رسید و صفر حرکت ماند.
- باقیمانده: MF-1، SYS-1، OPS-1، استقرار تولید.
- commit: `135eb9b`. HEAD و origin پس از push هر دو `135eb9b` بودند.
- commit پیگیری P23: `5fd6d08`.

## راستی‌آزمایی مجدد لید روی P17–P23

- HEAD و origin هر دو `5fd6d08` بودند. این لید پذیرش قبلی را بدون آزمون دوباره قبول نکرد. P24 خارج از دامنه ماند چون منتظر Q15 است.
- P17: `php_shell_rag_acl_test.php` → `SHELL RAG ACL TEST: PASS` و `SHELL RAG FIXTURE CLEANUP: PASS`؛ `php_mcp_deploy_path_test.php` → `MCP DEPLOY PATH TEST: PASS` با GET 503 و POST 503؛ `php_mcp_security_test.php` → `MCP_SECURITY_PASS`؛ `php_shell_observability_test.php` → `SHELL OBSERVABILITY TEST: PASS` و `NO LIVE MODEL ROUND`؛ `php_enterprise_rag_acl_test.php` → OK. GET و POST روی `http://127.0.0.1:8088/mcp_api.php` هر دو HTTP 503 و `mcp_disabled` بودند. `/ai-rag-sources` پیام «منبع بازیابی برای این شرکت ثبت نشده است.» را بدون دکمه ایجاد نشان داد. عرض ۳۹۰ روی منابع بازیابی `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. دور مدل زنده ادعا نشد.
- P19: `python scripts/agentic_controlled_cpanel_sync.py --selftest` → `selftest_ok: true`؛ ۱۱ آزمون unittest OK؛ `php_unified_deploy_package_hygiene_test.php` → ۱۵ PASS، `copy_count=6008`، `nested_vendor_count=0`. dry-run CLI به مقصد موقت mutate نکرد (`DEST` صفر فایل). طرح `planned_count=6016` بود. نشت Saas vendor، nested vendor، فایل `.log` و اسکریپت `_` صفر بود. `index.php`، `api.php`، `accounting_api.php`، `mcp_api.php`، `erpsmart/public/build/manifest.json` و `erpsmart/bootstrap/app.php` در طرح بودند. ۲۰ فایل `erpsmart/public/vendor/` عمداً ماند. `app/config.php` و `erpsmart/.env` با skip_preserve ماندند. manifest مقدار `mode=dry_run`، `package_scope=unified_excel_dev_v1`، `canonical_dest_hint=/home3/zzflgmfd/excel2.bcsrp/` و `staging_deploy_verified=false` داشت. `.cpanel.yml` همچنان `/bin/false` است. `tests/_p19lead_*` در درخت نبود. apply میزبان همچنان منتظر Q14 است.
- P20: `php_p20_money_test.php` → `OK: P20 money — live IRR, single toman write, HTTP verified, ledger IRR`؛ `php_iran_localization_rc1_test.php` → `IRAN_LOCALIZATION_PHP=PASS`. `/settings/general` ارز IRR نشان داد. `/sales-docs` مقدار INV-1 را `۰.00 ریال` و تاریخ `۱۴۰۵/۱۰/۰۷` نشان داد. پروفایل شرکت ۱ IRR ماند.
- P21: `php_platform_settings_runbook_test.php` → `PLATFORM SETTINGS RUNBOOK TEST: PASS`. `/settings/general` اعلان «ریشه تنها سطح ورود Google excel-dev و SMTP/قاصدک تا درخواست مالک» و مسیر `docs/ai/audit/08-PLATFORM-SETTINGS-RUNBOOK.md` را نشان داد.
- P22: `php_shell_identity_saas_test.php` → `SHELL IDENTITY SAAS TEST: PASS`. وصل خودکار انجام نشد. SaaS فعال نشد.
- P23: این لید پذیرش `135eb9b` را فقط با آزمون دروازه و UI جزئی live قبول نکرد. مدیر داخلی TR-1/TR-2 را از UI پوسته روی MySQL یک‌بارمصرف `exceldev_p23_rc1` و نمونه دوم `http://127.0.0.1:8089` اجرا کرد. live `8088` روی `exceldev_sor` ماند. prepare برای مشاهده خرید `accounting.purchase.view` گرفت. لید سپس UI و SQL یک‌بارمصرف را مستقل خواند و بعد آزمون دروازه را دوباره اجرا کرد.
- آزمون لید P23: `php -l` روی `php_shell_rc1_tr_path_test.php`، `p23_rc1_disposable_prepare.php` و `ShellPostingDomain.php` بدون خطا. پس از مشاهده UI، `php_shell_rc1_tr_path_test.php` → `PASS: TR-1 shell path outstanding_after_ap=6000.00 outstanding_final=0.00 stock_movements=1 receipt_gl_vouchers=0`؛ `PASS: TR-2 shell path invoice_net=1000.00 outstanding_final=0.00`؛ `PASS: approval_without_execute proven on TR-1 GR`؛ `PASS: php_shell_rc1_tr_path_test.php database=exceldev_p23_rc1`. `P23_DB_NAME=exceldev_sor` → `FAIL: P23 shell RC1 test refuses exceldev_sor`.
- مرورگر لید روی `http://127.0.0.1:8089` با کاربر `p23-checker@example.test` و شرکت «فضای P23 RC1 / شرکت عملیاتی محلی»: `/purchase-docs/1` سفارش `AI-PUR-20270101-044056-AA78` با S-200، WH-1، SKU-1 مقدار ۱۰ و `۱۰۰۰۰.۰۰ ریال`؛ `/inventory-receipts` دو رسید `RCV-20270101-045211-9B92` و `RCV-20270101-071319-0280` با تاریخ `۱۴۰۵/۱۰/۱۱`؛ `/vendor-bills` مقدار `RC1-TR1-INV-4` برابر `۴٬۰۰۰.00 ریال` منطبق با P2P-1 و `RC1-TR1-INV-2` برابر `۲٬۰۰۰.00 ریال` منطبق با P2P-2؛ `/ap-payments` پرداخت‌های ثبت‌شده تخصیص‌شده؛ `/sales-docs/2` فاکتور `O2C-INV-1-ECFD` خالص `۱۰۰۰.۰۰ ریال`، مانده باز `۰.۰۰ ریال`، تسویه‌شده، C-100، WH-1، سطر SKU-1 مقدار `10.0000`؛ `/sales-deliveries` حواله `DLV-20270101-075150-ADAC` posted؛ `/ar-receipts` مقدار `ARR-5F9DFD` برابر `۴۰۰.00 ریال` و `ARR-C75523` برابر `۶۰۰.00 ریال` هر دو ثبت‌شده — تخصیص‌شده؛ `/ai-proposals/2` وضعیت executed و متن «تأیید اجرا نیست». عرض ۳۹۰ روی دریافت مطالبات و حواله فروش `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. SQL یک‌بارمصرف: رسید پذیرفته ۶ سپس ۴؛ حرکت inventory_receipt جمع ۱۰ و sales_delivery جمع ۱۰؛ سند دفتر رسید صفر؛ GL پرداختنی طرف S-200 و دریافتنی طرف C-100 هر دو `0.00`؛ تخصیص دریافت ۴۰۰+۶۰۰ فعال. پرداخت و دریافت را سازنده ۱ ساخت و checker ۲ تأیید/ثبت کرد. اجرای تأیید سفارش خرید با checker ۲ بود تا قاعده «سازنده سفارش نمی‌تواند آن را تأیید کند» حفظ شود.
- live `exceldev_sor` پس از مشاهده UI و پس از آزمون دروازه: شرکت‌ها ۱–۵؛ نگاشت admin `88` فعال روی شرکت ۱؛ C-100/S-200، SKU-1، WH-1، INV-1 با `net_total` `0.00`، BNK-1، CHK-100، 1101/4101؛ صفر سند خرید، صفر پرداخت، صفر دریافت؛ فقط `admin@example.test`. `/sales-docs` روی `http://127.0.0.1:8088` مقدار INV-1 را `۰.00 ریال` نشان داد.
- باقیمانده: MF-1، SYS-1، OPS-1، استقرار تولید. زمان پیشنهاد هنوز میلادی است. پنل O2C روی فاکتور فروش تحویل سفارش را صفر نشان داد چون فاکتور جدا از پیش‌فاکتور است؛ فهرست حواله همان تحویل را نشان داد.
- شمارش ۰۲ عوض نشد: پیاده‌شده و آزموده ۴۲، پیاده‌شده بدون آزمون ۵۵، ناقص ۳۶، پیاده نشده ۲، عمداً خارج از دامنه ۴. تعداد شکاف ۳۸ ماند. ED-RC1-001 ناقص ماند.
- commit راستی‌آزمایی جاری P23: `ba2de43`.

## R01 — fail-closed شدن Tenant::boot روی مسیر پوسته — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض‌ها اعمال شد. برنامه دوم در `09-PLAN-2.md` ثبت شد. fallback اصل ریشه برای `index.php` حفظ شد.
- نیازمندی‌ها: ED-TEN-001 (بسته)
- آزمون لید: `php -l` روی `Tenant.php`، `InProcessKernel.php` و آزمون تازه بدون خطا. روی میزبان ویندوز با fixture `127.0.0.1:3319`: `php_shell_tenant_fail_closed_test.php` → `SHELL TENANT FAIL CLOSED STANDALONE: PASS` و `FIXTURE: PASS` و `KERNEL: PASS` و `UNMAPPED: PASS` و `SHELL TENANT FAIL CLOSED TEST: PASS`. `php_shell_scope_proposal_test.php` داخل `erpsmart_e_php` با `SHELL_FIXTURE_HOST=exceldev_spec_fixture` → `SHELL SCOPE PROPOSAL TEST: PASS`. `php_shell_mapping_admin_test.php` داخل همان ظرف → `SHELL MAPPING ADMIN TEST: PASS`. `php_shell_permission_matrix_test.php` روی میزبان با config محلی → `SHELL PERMISSION MATRIX TEST: PASS`. اجرای ماتریس داخل ظرف به‌خاطر خواب دیسک bind-mount گیر کرد و پس از پاکسازی کاربران موقت روی میزبان دوباره گذشت.
- مرورگر لید روی `http://127.0.0.1:8088`: `/parties` پس از بارگذاری C-100 و S-200 و شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی». `/api/parties/table` و `/api/aibridge/scope` وضعیت ۲۰۰. `/settings/shell-mapping` چهار فیلد صریح، شرکت تا انتخاب فضای کاری روی «انتخاب شرکت»، ردیف Admin فعال. `/sales-docs` مقدار INV-1 با ۱۴۰۵/۱۰/۰۷. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- کاربر بی‌نگاشت در آزمون C-100 ندید و چت fail-closed ماند. fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 و نگاشت admin `88` ماندند. کاربران موقت P09 پس از گیر آزمون پاک شدند.
- باقیمانده غیرمسدودکننده: آزمون fail-closed داخل ظرف باید `SHELL_FIXTURE_HOST=exceldev_spec_fixture` بگیرد؛ پیش‌فرض میزبان `3319` است.
- commit: `75eb547`. HEAD و origin پس از push هر دو `75eb547` بودند.

## R02 — مسیر اپراتور مهاجرت schema — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. مهاجرت روی boot درخواست ممنوع ماند. UI تنظیمات ریشه به پوسته منتقل نشد.
- نیازمندی‌ها: ED-PLT-003 (بسته)
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_schema_operator_migrate_test.php` → `SCHEMA OPERATOR KERNEL UNREADY: PASS`؛ bootstrap روی پایگاه خالی `schema_not_ready` و پیام فارسی داد؛ `SCHEMA OPERATOR KERNEL READY: PASS`؛ `SCHEMA OPERATOR MIGRATE TEST: PASS`؛ پایگاه یک‌بارمصرف `exceldev_r02_schema_bb9334` حذف شد. `php_shell_scope_proposal_test.php` → `SHELL SCOPE PROPOSAL TEST: PASS`. `php_shell_tenant_fail_closed_test.php` روی میزبان → `SHELL TENANT FAIL CLOSED TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/parties` مقدار C-100 و S-200؛ `/sales-docs` مقدار INV-1 با ۱۴۰۵/۱۰/۰۷. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. `/login` وضعیت ۲۰۰.
- فرمان اپراتور: `php scripts/schema_operator_migrate.php`. `api.php` دیگر `Schema::migrate` خاموش روی درخواست ندارد. fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 و نگاشت admin `88` ماندند.
- باقیمانده غیرمسدودکننده: مهاجرت کامل روی دیسک fixture این محیط حدود ۱۵–۳۰ دقیقه طول کشید.
- commit: `ec8502c`. HEAD و origin پس از push هر دو `ec8502c` بودند.

## R03 — ویرایش پیش‌نویس سند — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. تأیید پیشنهاد اجرا نیست. ویرایش دفتر را ثبت نمی‌کند.
- نیازمندی‌ها: ED-ACC-003 (بسته)، ED-ACC-010 (ناقص ماند؛ تاریخ تراز هنوز R04)
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_shell_voucher_draft_edit_test.php` → `SHELL VOUCHER DRAFT EDIT TEST: PASS`؛ `php_shell_sales_purchase_draft_test.php` → `SHELL SALES PURCHASE DRAFT TEST: PASS`؛ `php_voucher_domain_extract_test.php` → `VOUCHER DOMAIN EXTRACT TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/vouchers` حالت خالی «هنوز رکوردی برای این شرکت ثبت نشده است.» ایجاد پیش‌نویس R03LEAD با تاریخ ۱۴۰۵/۱۰/۱۱، 1101 بدهکار ۱۰۰۰ و 4101 بستانکار ۱۰۰۰ روی `/vouchers/431` وضعیت draft. ویرایش شرح به «R03LEAD edited» و مبلغ ۱۵۰۰ ذخیره شد؛ DB مقدار `2027-01-01` و `1500.00` ماند. تاریخ ۱۴۰۲/۱۲/۳۰ پیام «تاریخ معتبر نیست.» داد و ردیف عوض نشد. نامتراز ۱۵۰۰/۴۰ پیام «سند حسابداری بالانس نیست.» داد و مانده ۱۵۰۰ ماند. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. پیش‌نویس R03LEAD پس از راستی‌آزمایی حذف شد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 و نگاشت admin `88` ماندند. شرکت موقت آزمون R03V نماند.
- commit: `5eb9868`. HEAD و origin پس از push هر دو `5eb9868` بودند.

## R04 — ستون تاریخ تراز آزمایشی — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. تاریخ نمایش جلالی است و مقدار canonical `Y-m-d` ماند.
- نیازمندی‌ها: ED-ACC-005 (بسته)
- آزمون لید: `php -l` روی منبع تراز بدون خطا. داخل `erpsmart_e_php`: `php_shell_accounting_settings_report_test.php` → `P10 accounting settings and purchase-by-party PASS` و `R04 trial-balance as-of 2027-01-01 Jalali ۱۴۰۵/۱۰/۱۱ PASS`. `voucher_balance_control` شرکت ۱ روی `error` ماند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/trial-balance-lines` ستون «تا تاریخ» و ردیف‌های 1101 صندوق و 4101 فروش با ۱۴۰۵/۱۰/۱۱. `/purchase-by-party` پیام «برای این شرکت سند خریدی ثبت نشده است.» عرض ۳۹۰ روی تراز `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: تاریخ تراز مهر as-of امروز تهران است و فیلتر دوره نیست. نوع حساب هنوز `asset`/`income` انگلیسی است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند.
- commit: `61f5a14`. HEAD و origin پس از push هر دو `61f5a14` بودند.

## R05 — صفحه access اعضای workspace ریشه — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q8 اعمال شد. نگاشت صریح ماند. SSO و ادغام جداول کاربر شروع نشد. ساخت workspace از پوسته انجام نشد.
- نیازمندی‌ها: ED-TEN-003 (بسته)، ED-TEN-004 (پیاده نشده ماند)
- کار ناتمام قبلی متعلق به R05 بود و دور ریخته نشد. نوبت اول لید به‌خاطر نمایش تاریخ عضویت با رقم لاتین `1405/10/07` رد شد. پس از `faDigits` روی همان مقدار جلالی دوباره آزموده شد. ذخیره `joined_at` میلادی ماند.
- آزمون لید: `php -l` روی `ShellWorkspaceAccess.php`، کنترلر، دروازه و آزمون بدون خطا. داخل `erpsmart_e_php`: `php_shell_workspace_access_test.php` → `SHELL WORKSPACE ACCESS TEST: PASS`. غیرمدیر ۴۰۳؛ تغییر نقش فقط `workspace_members`؛ حذف خود `access_self_remove_forbidden`؛ دعوت workspace اصلی `access_main_invite_locked`؛ بی‌نگاشت `scope_unmapped` و بدون C-100؛ `shell_actor_bindings` و کاربران ErpSmart پس از نوشتن عوض نشدند. فضای کاری یک‌بارمصرف پاک شد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/workspace-access` عنوان «دسترسی اعضای محیط کاری»، عضو Admin مالک محیط، وضعیت فعال، عضویت ۱۴۰۵/۱۰/۰۷، پیام قفل محیط کاری اصلی، فرم دعوت پنهان، دکمه «حذف عضویت» غیرفعال. POST حذف عضو ۱ مقدار ۴۲۲ و `access_main_remove_locked` داد و عضویت فعال ماند. POST دعوت روی workspace اصلی ۴۲۲ و `access_main_invite_locked` داد و `r05lead@example.test` ساخته نشد. `/settings/shell-mapping` ردیف Admin به موسسه شهر کتاب مرکزی فعال ماند. `/parties` مقدار C-100 و S-200 را نشان داد. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: روی workspace اصلی زنده فقط یک عضو هست؛ حذف خود در آزمون روی فضای کاری یک‌بارمصرف ثابت شد. ساخت workspace همچنان ED-TEN-004 است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 و نگاشت admin `88` ماندند.
- commit: `4603c52`. HEAD و origin پس از push هر دو `4603c52` بودند.

## R06 — جدا ماندن تأیید از اجرا — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده؛ پیش‌فرض Q11 اعمال شد. جداسازی پوسته ماند. رفتار ترکیبی ریشه اگر `index.php` باز شود حفظ شد.
- نیازمندی‌ها: ED-AI-007 (بسته)
- آزمون لید: داخل `erpsmart_e_php`: `php_shell_posting_proposal_test.php` → `SHELL POSTING PROPOSAL TEST: PASS`. شرکت موقت SPTEST پاک شد. `p2p` روی پیش‌فرض خاموش ماند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/ai-proposals` متن «تأیید اجرا نیست» و ردیف `create_voucher_draft` با وضعیت `proposed`. `/ai-proposals/1` دکمه‌های «تأیید» و «رد» داشت و دکمه اجرا پیش از تأیید نبود؛ متن «تأیید اجرا نیست» دیده شد. پیشنهاد زنده ۱ تأیید نشد تا وضعیت proposed بماند. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. `AiRepository::approveProposal` ترکیبی ماند.
- باقیمانده غیرمسدودکننده: زمان پیشنهاد هنوز میلادی `2026-12-28 13:09:24` است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. شرکت ۱ صفر سند خرید و صفر سند حسابداری ماند.
- commit: `200c95a`. HEAD و origin پس از push هر دو `200c95a` بودند.

## R07 — محدوده سند در پاسخ grounded — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. پاسخ grounded قطعی ماند.
- نیازمندی‌ها: ED-ACC-006 (بسته)
- آزمون لید: `php -l` روی `AiBridgeChatService.php` و آزمون چت بدون خطا. داخل `erpsmart_e_php`: `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION: ابزار trial_balance -> trial_balance PASS`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/assistant` شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی». پرسش «تراز» پاسخ «محدوده سند: تراز آزمایشی (اسناد ثبت‌شده؛ پیش‌نویس و سند ثبت‌نشده در این محدوده نیست) شرکت «موسسه شهر کتاب مرکزی».» داد و نوشت تراز بودن سلامت مالی کامل نیست و سود حدس زده نمی‌شود. `llm_round: خیر`. پرسش «سود شرکت چقدر است؟» گفت دستیار سود و جریان نقد را حدس نمی‌زند و عدد جعلی نساخت. پرسش «فروش» محدوده صورتحساب را گفت و نوشت پیش‌نویس تأییدشده نیست؛ INV-1 خوانده شد و فاکتوری صادر نشد. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: تاریخچه گفتگوهای آزمون قبلی روی صفحه ماند. زمان پیشنهاد صندوق هنوز موضوع R06 است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. پیشنهاد ۱ همچنان `proposed` / `create_voucher_draft` ماند. شرکت ۱ صفر سند حسابداری ماند.
- commit: `8290461`. HEAD پس از commit قابلیت `8290461` است.

## R08 — تحلیل جلالی دستیار — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. مانده همچنان search_parties سپس party_ledger ماند.
- نیازمندی‌ها: ED-AI-010 (بسته)
- نوبت اول لید به‌خاطر دانه مجوز رد شد: بازیگر فقط با `sales.view` تحلیل خرید را می‌خواند. پس از اصلاح، فروش `sales.view` و خرید `accounting.purchase.view` خواست و kind خالی/نامعتبر `analytics_kind_invalid` شد.
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_shell_chat_jalali_analysis_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT JALALI ANALYSIS TEST: PASS` و `JALALI MONTH GROUNDED` و `TZ DATETIME REJECTED` و `UNMAPPED SCOPE` و `SALES-ONLY PURCHASE DENIED` و `PURCHASE-ONLY SALES DENIED` و `ADMIN MAPPED SALES ANALYSIS` و `MISSING KIND FAIL CLOSED`. `php_shell_chat_contract_test.php` → `SHELL CHAT CONTRACT TEST: PASS`. `php_aibridge_facade_test.php` → `AIBRIDGE FACADE TEST: PASS`. پروب مستقل هسته: sales-only فروش `ALLOWED count=1` و خرید `permission_denied`؛ purchase-only خرید `ALLOWED` و فروش `permission_denied`.
- مرورگر لید روی `http://127.0.0.1:8088`: `/assistant` شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی». «تحلیل جلالی» دوره «دی ۱۴۰۵ (تا ۱۴۰۵/۱۰/۱۱)» با INV-1 تاریخ ۱۴۰۵/۱۰/۰۷ و وضعیت draft. «خرید ماه جاری» محدوده خرید و ماه خالی صادق. datetime با `+03:30` رد شد. «تحلیل جلالی اسفند ۱۳۹۹» ماه خالی صادق. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. `llm_round: خیر`.
- باقیمانده غیرمسدودکننده: تاریخچه گفتگوهای آزمون قبلی روی صفحه ماند. مسیر report-builder ریشه دانه kind پوسته را اعمال نمی‌کند.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. کاربران موقت R08PERM پاک شدند. پیشنهاد ۱ همچنان `proposed` ماند.
- commit: `03f9e82`. HEAD پس از commit قابلیت `03f9e82` است.

## راستی‌آزمایی مجدد لید روی R08

- HEAD و origin هر دو `1adcf23` بودند. پیاده‌سازی R08 در `03f9e82` و ثبت ممیزی در `1adcf23` از قبل push شده بود. این لید پذیرش را بدون آزمون دوباره قبول نکرد. دور مدل زنده ادعا نشد.
- نیازمندی‌ها: ED-AI-010 (بسته ماند). شمارش ۰۲: پیاده‌شده و آزموده ۵۰، پیاده‌شده بدون آزمون ۵۵، ناقص ۲۹، پیاده نشده ۱، عمداً خارج از دامنه ۴. تعداد شکاف ۳۰ ماند.
- آزمون لید: `php -l` روی فایل‌های R08 بدون خطا. داخل `erpsmart_e_php`: `php_shell_chat_jalali_analysis_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT JALALI ANALYSIS TEST: PASS` و `JALALI MONTH GROUNDED` و `TZ DATETIME REJECTED` و `UNMAPPED SCOPE` و `SALES-ONLY PURCHASE DENIED` و `PURCHASE-ONLY SALES DENIED` و `ADMIN MAPPED SALES ANALYSIS` و `MISSING KIND FAIL CLOSED`. `php_aibridge_facade_test.php` → `AIBRIDGE FACADE TEST: PASS`. `php_shell_chat_contract_test.php` → `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION: ابزار trial_balance -> trial_balance PASS`. `php_assistant_plane_test.php` → `ASSISTANT PLANE TEST: PASS`. `php_host_api_engine_test.php` → `HOST API ENGINE TEST: PASS`. آزمون نگاشت `فروش ۱۴۰۵/۱۰/۰۷` را به دوره custom با `start_date=2026-12-28` بست و پاسخ را جلالی نگه داشت.
- مرورگر لید روی `http://127.0.0.1:8088`: `/assistant` شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی». «فروش ۱۴۰۵/۱۰/۰۷» ابزار `document_analytics`، بازه «از ۱۴۰۵/۱۰/۰۷ تا ۱۴۰۵/۱۰/۰۷»، INV-1 تاریخ ۱۴۰۵/۱۰/۰۷ و وضعیت draft داد و `2026-12-28` را به‌عنوان تاریخ اپراتور نشان نداد. `GET /api/sales-docs/1` مقدار `document_date=2026-12-28` ماند. datetime با `+03:30` رد شد و INV-1 نشت نکرد. «فروش ۱۴۰۵/۱۳/۴۰» تاریخ نامعتبر را بدون تبدیل به ماه جاری رد کرد. «خرید ماه جاری» محدوده خرید و ماه خالی صادق داد. عرض ۳۹۰ `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`. `llm_round: خیر`.
- باقیمانده غیرمسدودکننده: خالی کردن انتخاب شرکت برای admin با یک نگاشت usable دوباره همان شرکت را resolve کرد؛ آزمون بی‌نگاشت `scope_required` ماند. کارها به‌خاطر worker تنظیم‌نشده در صف `queued` ماندند. تاریخچه گفتگوهای آزمون قبلی روی صفحه ماند.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1 با `document_date=2026-12-28`، BNK-1، CHK-100، 1101/4101 ماندند. نگاشت admin `88` فعال روی شرکت ۱ ماند. پیشنهاد ۱ همچنان `proposed` / `create_voucher_draft` ماند. کاربران R08PERM صفر ماندند. شرکت ۱ صفر سند حسابداری ماند.
- پذیرش R08 با این شواهد تأیید شد.

## R09 — کاتالوگ ابزار و مهارت — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. برابری کامل رجیستری ریشه ادعا نشد. برش خواندنی اعلام شد. دور مدل زنده ادعا نشد.
- نیازمندی‌ها: ED-AI-005 (بسته)، ED-AI-006 (بسته)
- نوبت اول لید به‌خاطر خالی کردن شرکت روی `/assistant` رد شد: مهارت‌های شرکت قبلی روی صفحه ماندند. پس از پاک کردن فهرست مهارت وقتی شرکت انتخاب نشده، دوباره آزموده شد.
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_shell_aibridge_catalog_test.php` → `NO LIVE MODEL ROUND` و `DECLARED READ CUT` و `WRITE TOOLS OFF READ ALLOWLIST` و `CATALOG 403 WITHOUT AI.USE` و `SKILLS FILTERED BY PERMISSION` و `SHELL AIBRIDGE CATALOG TEST: PASS`. `php_aibridge_facade_test.php` → `AIBRIDGE FACADE TEST: PASS`. `php_shell_chat_contract_test.php` → `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION`. `php_shell_chat_jalali_analysis_test.php` → `SHELL CHAT JALALI ANALYSIS TEST: PASS`. `php_assistant_plane_test.php` → `ASSISTANT PLANE TEST: PASS`. پروب مستقل: allowlist ۱۶، excluded ۲۸، write ۱۶؛ HTTP catalog مهارت ۱۹ و `create-sales-invoice` غایب؛ شرکت غلط ۴۰۳ `scope_unmapped`؛ بدون `ai.use` روی catalog/operations/connection/status مقدار ۴۰۳.
- مرورگر لید روی `http://127.0.0.1:8088`: `/assistant` شانزده ابزار allowlist، مهارت‌های دستیار شامل «راهنمای دستیار»، «عملیات عمومی ERP» با برچسب «پیشنهاد؛ اجرا نمی‌شود»، و برش اعلام‌شده شامل `recent_purchases`. `create_voucher_draft` در کاتالوگ نبود. `/assistant/capabilities` مقدار «مهارت‌های دستیار (۱۹)» و همان برش را نشان داد. خالی کردن شرکت روی `/assistant` پیام «برای دیدن مهارت‌ها یک شرکت نگاشت‌شده انتخاب کنید.» داد و مهارت‌ها را برداشت. روی `/assistant/capabilities` مهارت‌ها پنهان شد. عرض ۳۹۰ روی هر دو صفحه `scrollWidth=390`، `dir=rtl`، `lang=fa-IR`.
- باقیمانده غیرمسدودکننده: `GET /api/aibridge/catalog` بدون پارامتر برای admin با یک نگاشت usable هنوز مهارت همان نشست را برمی‌گرداند. عنوان چند ابزار UniversalOps انگلیسی ماند. تاریخچه گفتگوهای آزمون قبلی روی صفحه ماند.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1 با `document_date=2026-12-28`، BNK-1، CHK-100، 1101/4101 ماندند. کاربران R09CAT و R09LEAD صفر ماندند. پیشنهاد ۱ همچنان `proposed` / `create_voucher_draft` ماند. شرکت ۱ صفر سند حسابداری ماند.
- commit: `bd55d6a`. HEAD پس از commit قابلیت `bd55d6a` است.

## R10 — سیاست درگاه مدل — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. کلید ابر فقط runtime ماند. MCP خاموش ماند.
- نیازمندی‌ها: ED-AI-014 (بسته)
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_shell_provider_strategy_test.php` → `MISSING KEY/WORKER: honest message, llm_round false` و `SHELL PROVIDER STRATEGY TEST: PASS`. `php_shell_engine_mode_test.php` → `SHELL ENGINE MODE TEST: PASS`. `php_host_api_engine_test.php` → `HOST API ENGINE TEST: PASS`. `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION`. `python tests/test_provider_gateway.py` → ۸ آزمون OK. آزمون ذخیره چهار سیاست، پیش‌فرض `local_first`، رد مقدار نامعتبر، ۴۰۳ غیرمدیر، بستن ابر با `local_only`، و نبود کلید در JSON را پوشش داد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/ai` با `dir=rtl` و `lang=fa-IR` چهار سیاست و پیش‌فرض `local_first` را نشان داد. ذخیره `local_only` مقدار «سیاست ذخیره‌شده: local_only» و «سیاست فقط‌محلی مسیر ابر را بسته است» داد. DB و `AiHostApiEngine::configuredProviderStrategy()` همان `local_only` را خواندند و `chat(gemini)` با `provider_blocked_by_local_only_policy` بسته شد. ذخیره `cloud_only` پیام «سیاست ابری است اما کلید ابر در runtime تنظیم نشده؛ آماده نیست.» داد. Gemini و xAI فقط «تنظیم‌نشده» بودند و کلید در صفحه نبود. سیاست به `local_first` برگشت. عرض ۳۹۰ روی `/settings/ai` مقدار `scrollWidth=390` بود. `/assistant` پس از نگاشت شرکت «موسسه شهر کتاب مرکزی» مهارت و ابزار را نشان داد و `llm_round` را فقط پس از دور واقعی صادق دانست.
- باقیمانده غیرمسدودکننده: تصویر کارگر زنده `erpsmart-gemini-worker-worker-1` بازسازی نشد؛ overlay کارگر با منبع و آزمون پایتون ثابت شد. ارائه‌دهنده نمایشی صفحه وقتی کلید نیست هنوز از ترجیح workspace می‌آید. ذخیره گاهی چند ثانیه طول کشید.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. پیشنهاد ۱ همچنان `proposed` ماند. `ai_engine_mode` روی `auto` ماند. سیاست زنده پس از راستی‌آزمایی `local_first` شد.
- commit: `80bbb29`. HEAD پس از commit قابلیت `80bbb29` است.

## R11 — توکن و lease کارگر — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. کارگر زنده ادعا نشد. توکن در git نرفت. MCP خاموش ماند.
- نیازمندی‌ها: ED-AI-009 (بسته)
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_shell_worker_token_test.php` → `WORKER URL EMPTY: not configured / not ready` و `SHELL WORKER TOKEN TEST: PASS`. آزمون ساخت توکن یک‌بار، hash، پیشوند، ۴۰۳ غیرمدیر، نشت نکردن heartbeat فضای دیگر، فهرست lease بدون `lease_hash`، و لغو را پوشش داد. پروب مستقل شرکت غلط ۴۰۳ `scope_unmapped` داد. readiness بدون workspace `worker_heartbeat_at=null` ماند.
- مرورگر لید روی `http://127.0.0.1:8088`: `/settings/ai` بخش «کارگرها» با `dir=rtl`، `lang=fa-IR` و عرض ۳۹۰ `scrollWidth=390`. وضعیت «تنظیم نشده؛ آماده نیست». نود و lease و توکن خالی صادق. ساخت توکن `R11LEAD once` متن کامل `aiw_` را یک‌بار نشان داد. reload فقط پیشوند `aiw_44b5afa4…` و تاریخ جلالی `۱۴۰۵/۱۰/۱۱ ۱۴:۳۸:۰۹` را نشان داد و متن کامل برنگشت. لغو وضعیت را «غیرفعال» کرد. توکن موقت پس از راستی‌آزمایی از DB پاک شد.
- باقیمانده غیرمسدودکننده: کارگر زنده ادعا نشد چون URL خالی است. فهرست مدل صفحه تنظیمات هنوز کاتالوگ نمایشی است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. پیشنهاد ۱ همچنان `proposed` / `create_voucher_draft` ماند. شمار توکن و نود زنده صفر شد.
- commit: `1bd1e9f`. HEAD پس از commit قابلیت `1bd1e9f` است.

## R12 — sidecar ماندگار، @، زمینه صفحه — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. MCP خاموش ماند.
- نیازمندی‌ها: ED-AI-015 (بسته)
- آزمون لید: `php -l` روی فایل‌های تغییریافته بدون خطا. داخل `erpsmart_e_php`: `php_shell_sidecar_contract_test.php` → `SHELL SIDECAR CONTRACT TEST: PASS` و `CONVERSATION HISTORY: conversation_id=352 PASS` و `MENTION SEARCH: @C-100 PASS` و `PAGE CONTEXT: /sales-docs then /parties PASS`. `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION`. `php_aibridge_facade_test.php` → `AIBRIDGE FACADE TEST: PASS`. پروب مستقل HTTP: جستجوی `C-100` وضعیت ۲۰۰ و کد `C-100`؛ `@` خالی و عبارت ناموجود خالی صادق بدون جعل؛ شرکت غلط ۴۰۳ `scope_unmapped`؛ بدون `ai.use` روی search/chat مقدار ۴۰۳؛ تاریخچه دو پیام ماند؛ `llm_round=false`؛ `proposal_created=false`؛ آرگومان ابزار در JSON نبود.
- مرورگر لید روی `http://127.0.0.1:8088` با باندل `app-CDfvs-3L.js`: `/sales-docs` شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی»، INV-1 تاریخ ۱۴۰۵/۱۰/۰۷، sidecar باز با «زمینه صفحه: /sales-docs». ارسال «وضعیت R12LEAD» کار `#385` ساخت و `conversation_id=357` ذخیره شد. رفتن SPA به `/parties` مقدار C-100/S-200 را نشان داد، تاریخچه «وضعیت R12LEAD» و کار `#385` ماند، و زمینه «/parties» شد. `@C-100` پیشنهاد «طرف‌حساب C-100 · مشتری سپهر» داد و ارسال همان پیام «جستجوی قطعی @ برای «C-100»: 1 ردیف» با کار `#386` ساخت. `@` خالی پیام «عبارت @ خالی است. موجودیتی حدس زده نشد.» داد. `@NO-SUCH-R12LEAD` خالی صادق ماند و C-100 جعل نشد. reload `/parties` تاریخچه و `conversation_id=357` را نگه داشت. عرض ۳۹۰ `scrollWidth=390`، برگه پایین `bottom:0` و `width:390.4px`، `dir=rtl`، `lang=fa-IR`. jobهای ۳۸۵ و ۳۸۶ به‌ترتیب `page_path=/sales-docs` و `/parties` با `accepted=true` بودند.
- باقیمانده غیرمسدودکننده: دور مدل زنده اجرا نشد. پاسخ fallback هنوز وضعیت queued کار را صادق می‌گوید. تغییر ناتمام آزمون توکن کارگر جدا از این پذیرش ماند و commit نشد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. پیشنهاد ۱ همچنان `proposed` / `create_voucher_draft` ماند. گفتگوها و کارهای R12LEAD پس از راستی‌آزمایی پاک شدند.
- commit: `20569f6`. HEAD پس از commit قابلیت `20569f6` است.

## R11/R12 — راستی‌آزمایی مستقل لید پس از HEAD همزمان

- فرض نوبت: پذیرش همزمان R11/R12 روی origin بدون راستی‌آزمایی همین لید کافی نبود. HEAD `d57a708` با origin یکی بود. تغییر ناتمام آزمون توکن کارگر در درخت کاری ماند.
- آزمون لید داخل `erpsmart_e_php` با درخت کاری شامل اصلاح آزمون: `php_shell_worker_token_test.php` دو بار پشت‌سرهم → `WORKER URL EMPTY: not configured / not ready` و `SHELL WORKER TOKEN TEST: PASS`. `php_shell_engine_mode_test.php` → `SHELL ENGINE MODE TEST: PASS`. `php_shell_sidecar_contract_test.php` → `SHELL SIDECAR CONTRACT TEST: PASS` و `CONVERSATION HISTORY: conversation_id=359 PASS` و `MENTION SEARCH: @C-100 PASS` و `PAGE CONTEXT: /sales-docs then /parties PASS`. `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS`. `php_aibridge_facade_test.php` → `AIBRIDGE FACADE TEST: PASS`. `php -l` روی آزمون‌ها و کنترلر/دروازه/SidecarPlane بدون خطا.
- مرورگر لید R11 روی `http://127.0.0.1:8088/settings/ai`: `dir=rtl`، `lang=fa-IR`. وضعیت «تنظیم نشده؛ آماده نیست». نود و lease و توکن خالی صادق. ساخت `R11LEAD2 once` متن کامل `aiw_` را یک‌بار نشان داد. reload فقط پیشوند `aiw_2aca5680…` و تاریخ جلالی `۱۴۰۵/۱۰/۱۱ ۱۵:۳۷:۲۶` را نشان داد. لغو وضعیت را «غیرفعال» کرد. عرض ۳۹۰ `scrollWidth=390`.
- مرورگر لید R12: `/sales-docs` شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی»، INV-1 تاریخ ۱۴۰۵/۱۰/۰۷، sidecar با «زمینه صفحه: /sales-docs». ارسال «وضعیت R12LEAD2» کار `#402` و `conversation_id=364` ساخت. رفتن SPA به `/parties` مقدار C-100/S-200 را نشان داد، تاریخچه ماند، زمینه `/parties` شد. `@C-100` پیشنهاد «طرف‌حساب C-100 · مشتری سپهر» و پاسخ «جستجوی قطعی @ برای «C-100»: 1 ردیف» با کار `#403`. `@` خالی و `@NO-SUCH-R12LEAD2` خالی صادق ماندند. reload تاریخچه را نگه داشت. عرض ۳۹۰ `scrollWidth=390`، برگه پایین `bottom:0` و `width:390.4px`. jobهای ۴۰۲ و ۴۰۳ به‌ترتیب `page=/sales-docs` و `/parties` با `accepted=true` بودند و آرگومان ابزار نداشتند.
- وضعیت: R11 و R12 پس از شاهد مستقل همین لید پذیرفته ماندند. اصلاح پاکسازی آزمون توکن جدا commit می‌شود چون شکست آزمون قبلی ردیف موقت را روی پایگاه زنده می‌گذاشت و فهرست پس از ۴۰۳ به کاربر درخواست وابسته بود.
- fixtureها ماندند. پیشنهاد ۱ `proposed` ماند. توکن و نود زنده پس از پاکسازی صفر شد. گفتگو ۳۶۴ و کارهای ۴۰۲/۴۰۳ پاک شدند.

## R13 — یافته و پیش‌بینی قطعی جلالی — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. MCP خاموش ماند.
- نیازمندی‌ها: ED-AI-012 (بسته)
- آزمون لید: `php -l` روی `AiForecastRiskEngine.php`، `AssistantPlaneReader.php`، کنترلر و آزمون بدون خطا. داخل `erpsmart_e_php`: `php_shell_jalali_findings_test.php` → `SHELL JALALI FINDINGS TEST: PASS` و `FINDINGS SEVERITY` و `INCOMPLETE JALALI MONTH NOT TRAINING` و `PROPOSAL_CREATED FALSE` و `LLM_ROUND FALSE` و `PERMISSIONS FAIL CLOSED` و `SEEDS INTACT` و `CLEANUP`. پس از اصلاح خالی‌کردن شرکت همان آزمون دوباره PASS شد. رگرسیون `php_shell_chat_jalali_analysis_test.php` → `SHELL CHAT JALALI ANALYSIS TEST: PASS`. `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088/assistant` با باندل `app-CULuMQ2r.js`: `dir=rtl`، `lang=fa-IR`. شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی». امروز جلالی ۱۴۰۵/۱۰/۱۱ و ماه ۱۴۰۵/۱۰ ناقص. یافته‌ها با «شدت: اطلاعات» آمدند و داده ناکافی پیش‌بینی صادق ماند. دکمه «تولید یافته‌های قطعی» یافته را تازه کرد. شمار پیشنهاد ۱ ماند و پیشنهاد ۱ `proposed` ماند. خالی کردن شرکت یافته و پیش‌بینی قبلی را پاک کرد و پیام «برای دیدن یافته‌ها یک شرکت نگاشت‌شده انتخاب کنید.» آمد؛ دکمه تولید غیرفعال شد. انتخاب دوباره شرکت یافته را برگرداند. عرض ۳۹۰ `scrollWidth=390`.
- رد اول لید: پس از خالی کردن شرکت، یافته شرکت قبلی روی صفحه می‌ماند. مدیر یافته/پیش‌بینی را هنگام نبود شرکت پاک کرد و لید دوباره آزمود.
- باقیمانده غیرمسدودکننده: داده زنده ماه کامل تأییدشده ندارد؛ پیش‌بینی با «ماه‌های کامل: ۰» صادق ماند. دور مدل زنده اجرا نشد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. اسناد موقت R13 پاک شدند.
- commit: `9c713c0`. HEAD پس از commit قابلیت `9c713c0` است.

## R14 — مسیر معنایی و تاریخچه صف — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. MCP خاموش ماند. نوشتن بازخورد چون اصل UI نداشت فقط‌خواندنی ماند. توکن worker در R11 بسته شده بود.
- نیازمندی‌ها: ED-AI-020 (بسته)
- آزمون لید: `php -l` روی `InProcessKernel.php`، `SemanticRoutePlane.php`، `AssistantPlaneReader.php`، کنترلر و آزمون بدون خطا. داخل `erpsmart_e_php`: `php_shell_semantic_route_test.php` → `SHELL SEMANTIC ROUTE TEST: PASS` و `SEMANTIC ROUTE REMEMBER THEN LOOKUP: PASS` و `FORGED IDENTIFIERS REJECTED: PASS` و `JOB HISTORY VISIBLE: PASS` و `QUEUE AUDIT WRITTEN: PASS` و `FEEDBACK READ-ONLY: PASS` و `SEMANTIC TOOLS OFF CHAT ALLOWLIST: PASS` و `LLM_ROUND FALSE: PASS` و `PERMISSIONS FAIL CLOSED: PASS` و `SEEDS INTACT: PASS` و `CLEANUP: PASS`. رگرسیون `php_shell_aibridge_catalog_test.php` → `SHELL AIBRIDGE CATALOG TEST: PASS`. `php_aibridge_facade_test.php` → `AIBRIDGE FACADE TEST: PASS`. `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS`. `php_assistant_plane_test.php` → `ASSISTANT PLANE TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088/assistant` با باندل `app-Y-bl3BnJ.js`: `dir=rtl`، `lang=fa-IR`. شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی». پیشرفت کارها کار `#103` با ۱۴۰۵/۱۰/۱۰ را نشان داد. remember متن `R14LEAD trial_balance` مسیر `0487820ca558b6105772217be0eea787a1fdc591ca6685f035a72a5e32058b95` را با منبع admin و تاریخ ۱۴۰۵/۱۰/۱۱ ۱۷:۰۰:۴۰ ثبت کرد. lookup همان کلید و intent `trial_balance` را برگرداند. کلید جعلی `forged-not-hex` مقدار ۴۲۲ داد و پیام «جستجوی مسیر معنایی ناموفق بود.» آمد. خالی کردن شرکت تاریخچه، مسیر و ممیزی صف را پاک کرد و پیام «برای دیدن تاریخچه کار و مسیر معنایی یک شرکت نگاشت‌شده انتخاب کنید.» آمد. `/ai-jobs/103` وضعیت queued، زمان ۱۴۰۵/۱۰/۱۰ ۲۱:۴۵:۴۵ و ممیزی `ai.job.queued` را نشان داد. `/ai-jobs/999999991` به `/404` رفت و API مقدار `job_not_found` داد. عرض ۳۹۰ `scrollWidth=390`. بازخورد فقط‌خواندنی ماند.
- باقیمانده غیرمسدودکننده: remember پوسته متن trimشده را hash می‌کند نه نرمال‌سازی worker. remember تکراری plan اول را عوض نمی‌کند. پیام خطای کلید جعلی عمومی است. وضعیت کار هنوز `queued` انگلیسی است. دور مدل زنده اجرا نشد. کارگر «تنظیم نشده؛ آماده نیست».
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1، BNK-1، CHK-100، 1101/4101 ماندند. مسیر موقت R14LEAD پاک شد. پیشنهاد ۱ همچنان `proposed` / `create_voucher_draft` ماند. نگاشت admin `88` فعال ماند.
- commit: `47691ed`. HEAD پس از commit قابلیت `47691ed` است.

## R15 — نقش‌های copilot بدون خانه هوشمند — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. دور مدل زنده ادعا نشد. MCP خاموش ماند. خانه هوشمند ساخته نشد. خودمختاری Supervisor فعال نشد. پذیرش معنایی MVP-B بسته اعلام نشد.
- نیازمندی‌ها: ED-AI-022 (بسته)
- آزمون لید: `php -l` روی `CopilotRolePlane.php`، `AiBridgeChatService.php`، کنترلر و آزمون بدون خطا. داخل `erpsmart_e_php`: `php_shell_copilot_role_test.php` → `SHELL COPILOT ROLE TEST: PASS` و `ROLES LISTED DEFAULT ASSISTANT: PASS` و `ROLE DOES NOT GRANT PERMISSION: PASS` و `SUPERVISOR ACTIVATION REJECTED: PASS` و `OPERATOR STILL PROPOSAL-REQUIRED: PASS` و `INTELLIGENT HOME NOT INTRODUCED: PASS` و `LLM_ROUND FALSE: PASS` و `PERMISSIONS FAIL CLOSED: PASS` و `SEEDS INTACT: PASS` و `CLEANUP: PASS`. رگرسیون `php_shell_chat_contract_test.php` → `NO LIVE MODEL ROUND` و `SHELL CHAT CONTRACT TEST: PASS` و `KEYWORD REGRESSION`. `php_shell_chat_draft_proposal_test.php` → `SHELL CHAT DRAFT PROPOSAL TEST: PASS`. `php_shell_aibridge_catalog_test.php` → `SHELL AIBRIDGE CATALOG TEST: PASS`.
- مرورگر لید روی `http://127.0.0.1:8088/assistant` با باندل `app-Bvg6h_2o.js`: `dir=rtl`، `lang=fa-IR`. قبل از انتخاب شرکت پیام «برای انتخاب نقش copilot یک شرکت نگاشت‌شده انتخاب کنید.» آمد. پس از شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی» نقش‌های دستیار، تحلیل‌گر، اپراتور محافظت‌شده و «ناظر خودمختار — NEXT» دیده شد؛ ناظر غیرفعال بود. پیش‌فرض «نقش فعلی: دستیار». انتخاب تحلیل‌گر ماند. ارسال «یافته‌های ریسک R15LEAD» یافته قطعی و ماه هدف ۱۴۰۵/۱۰ را با `llm_round: خیر` نشان داد و عدد تازه نساخت. انتخاب اپراتور ماند. «ثبت سند را اجرا کن R15LEAD» وضعیت `proposal_required` داد و گفت نقش اپراتور مجوز اجرا نمی‌دهد. پیش‌نویس فروش C-100/SKU-1 پیشنهاد `#1894` با وضعیت `proposed` ساخت؛ INV-1 ماند و سند فروش جدید ثبت نشد. `POST` نقش supervisor مقدار ۴۲۲ `copilot_role_supervisor_blocked` داد. نقش نامعتبر ۴۲۲. شرکت غلط ۴۰۳ بدون نشت C-100. بدون شرکت ۴۲۲. خالی کردن شرکت نقش‌ها را برداشت. انتخاب دوباره شرکت نقش اپراتور ذخیره‌شده را برگرداند. عرض ۳۹۰ `scrollWidth=390`. `/dashboard` خانه ماند.
- باقیمانده غیرمسدودکننده: دور مدل زنده اجرا نشد. کارگر «تنظیم نشده؛ آماده نیست». پذیرش معنایی MVP-B باز ماند. دکمه ناظر در UI غیرفعال است و رد ۴۲۲ از API دیده شد.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1 با `document_date=2026-12-28`، BNK-1، CHK-100، 1101/4101 ماندند. پیشنهاد موقت `#1894` و گفتگو/کار R15LEAD پاک شدند. پیشنهاد ۱ همچنان `proposed` ماند. نگاشت admin `88` فعال ماند. نقش زنده به پیش‌فرض دستیار برگشت.
- commit: `e73e5cf`. HEAD پس از commit قابلیت `e73e5cf` است.

## R16 — شاهد تقویم جلالی خانه کار — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. پیش‌فرض Q3 خانه را داشبورد نگه داشت. خانه به تقویم برنگشت.
- نیازمندی‌ها: ED-WB-001 (بسته)
- آزمون لید: `php -l` روی `php_shell_workbench_calendar_test.php` بدون خطا. داخل `erpsmart_e_php`: `SHELL WORKBENCH CALENDAR TEST: PASS` و `JALALI MONTH TITLE: PASS` و `EMPTY DAY: PASS` و `EVENT ON DAY: PASS` و `CANONICAL Y-m-d STORAGE: PASS` و `CLICK THROUGH ROW: PASS` و `PERMISSIONS FAIL CLOSED: PASS` و `COMPANY WORKSPACE SCOPE: PASS` و `FORGED IDENTIFIERS REJECTED: PASS` و `DASHBOARD REMAINS HOME: PASS` و `SEEDS INTACT: PASS` و `CLEANUP: PASS`. آزمون روز خالی ۱۴۰۵/۱۰/۰۱، کار موقت روی روز، مهلت ماهانه، نشت نکردن شرکت/workspace دیگر، ۴۰۱ ناشناس، ۴۰۳ بدون مجوز و بی‌نگاشت، و ذخیره `plan_date=2026-12-28` را پوشش داد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/` و `/dashboard` عنوان «تحلیل‌ها» ماند و تقویم خانه نشد. `/workbench/calendar` با `dir=rtl` و `lang=fa-IR` عنوان «دی ۱۴۰۵» نشان داد. روز ۷ کار «کنترل کارهای سررسید، بانک، صندوق و اسناد باز» به `/daily-plans/1` رفت و تاریخ ۱۴۰۵/۱۰/۰۷ نشان داد؛ `2026-12-28` روی صفحه نبود. مهلت «اجاره و حق امتیاز» به `/monthly-plans/79` رفت و مهلت قانونی ۱۴۰۵/۱۰/۱۰ بود. روزهای ۱ تا ۵ فقط شماره جلالی داشتند. API ماه ۱۰/۱۴۰۵ مقدار title `دی 1405` و ۲۴ روز خالی داد؛ روز ۷ `date=2026-12-28` ماند. `company_id=3` برنامه روزانه ۱ را نگه داشت و برنامه ۲ را نیاورد. `/daily-plans/2` و `/api/daily-plans/2` و `/999999` مقدار ۴۰۴ دادند و ردیف شرکت دیگر نشت نکرد. خالی کردن شرکت تقویم را برداشت و پیام «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.» آمد. عرض ۳۹۰ روی تقویم و داشبورد `scrollWidth=390`.
- باقیمانده غیرمسدودکننده: سلول روز خودش کلیک‌پذیر نیست؛ ردیف از پیوند رویداد باز می‌شود. برچسب روز هفته در عرض ۳۹۰ فشرده است ولی سرریز افقی نیست. سال روی جزئیات ماهانه گاهی `1405` لاتین است؛ عنوان تقویم و تاریخ ردیف جلالی‌اند.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1 با `document_date=2026-12-28`، BNK-1، CHK-100، 1101/4101 ماندند. برنامه روزانه ۱ و ۲ و مهلت ۷۹ با ذخیره میلادی ماندند. برنامه‌های موقت R16CAL صفر ماندند. پیشنهاد ۱ همچنان `proposed` ماند. نگاشت admin `88` فعال ماند.
- commit: `9af997b`. HEAD پس از commit قابلیت `9af997b` است.

## R17 — نمای ذخیره‌شده به‌جای ترجیح ستون V3 — پذیرفته

- فرض نوبت: مالک به ۰۴ پاسخ نداده. پیش‌فرض Q1 پوسته را UI روزانه دانست. LocalStorage و ترجیح ستون V3 ریشه قرارداد روزانه نشدند. dual-write مخاطب/طرف‌حساب انجام نشد.
- نیازمندی‌ها: ED-WB-007 (بسته)
- آزمون لید: `php -l` روی `php_shell_saved_views_test.php` بدون خطا. داخل `erpsmart_e_php`: `SHELL SAVED VIEWS TEST: PASS` و `UNAUTHENTICATED 401: PASS` و `PARTIES VIEW CREATE AND RELOAD: PASS` و `CONTACTS VIEW CREATE AND RELOAD: PASS` و `LIST FILTER SEARCH: PASS` و `EMPTY SEARCH: PASS` و `PRIVATE VIEW SCOPE: PASS` و `COMPANY SCOPE NO LEAK: PASS` و `SEEDS INTACT: PASS` و `CLEANUP: PASS`. آزمون identifierهای `parties` و `contacts`، ذخیره ترتیب/پنهان ستون، فیلتر نام، جستجوی `q`، ۴۰۱ ناشناس، نمای خصوصی کاربر دیگر، بی‌نگاشت و شرکت ۳ بدون نشت C-100 را پوشش داد.
- مرورگر لید روی `http://127.0.0.1:8088`: `/parties` با `dir=rtl` و `lang=fa-IR` شرکت «محیط کاری اصلی / موسسه شهر کتاب مرکزی»، C-100/S-200، نمای `R17LEAD-PARTIES` (`view_id=399`) و ستون موبایل پنهان. پس از reload نما در فهرست ماند؛ انتخاب دوباره همان ستون پنهان را نشان داد. جستجوی `ZZZ-NO-MATCH-R17LEAD` پیام «نتیجه‌ای مطابق معیار جستجوی شما یافت نشد» داد و C-100 پنهان شد. خالی کردن شرکت پیام «برای دیدن رکوردها یک شرکت نگاشت‌شده انتخاب کنید.» داد. عرض ۳۹۰ `scrollWidth=390` و نما در انتخابگر موبایل دیده شد. `/contacts` خالی «هنوز مخاطبی ایجاد نکرده‌اید.» بود و C-100 نداشت. مخاطب موقت R17LEAD CRM ساخته شد، نمای `R17LEAD-CONTACTS` (`view_id=400`) پس از reload ماند، عرض ۳۹۰ `scrollWidth=390`. `/companies` هم خالی صادق بود.
- باقیمانده غیرمسدودکننده: reload معمولاً نمای پیش‌فرض سیستم را باز می‌کند و نمای ذخیره‌شده با انتخاب دوباره اعمال می‌شود. فهرست خالی CRM نوار نما را تا وجود ردیف پنهان می‌کند. کارت مخاطبان روز را میلادی انگلیسی نشان می‌دهد. در عرض ۳۹۰ ساخت نما در نوار دسکتاپ است و انتخاب نما از فهرست موبایل ممکن است.
- fixtureهای C-100/S-200، SKU-1، WH-1، INV-1 با `document_date=2026-12-28`، BNK-1، CHK-100، 1101/4101 ماندند. نماها و مخاطب موقت R17LEAD پاک شدند. مخاطب CRM صفر ماند. پیشنهاد ۱ همچنان `proposed` ماند. نگاشت admin `88` فعال ماند.
- commit: `e453739`. HEAD پس از commit قابلیت `e453739` است.



