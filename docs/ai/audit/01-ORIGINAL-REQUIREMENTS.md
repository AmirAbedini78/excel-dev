# ۰۱ — الزامات اصلی دو محصول

این فهرست از منابع **اصلی** استخراج شده است، نه از اسناد ادغام.

- **excel-dev:** `origin/main` در `f78bae5`؛ اسناد `README_FA.md`، `docs/ai/00`–`58`، RC1، کد `index.php` و دامنه‌ها، تاریخچه Git.
- **ErpSmart:** checkout مرجع `E:\Projects\ErpSmart` در HEAD `67500e5`. درخت کاری کثیف شاخه RTL الزام اصلی نیست. CHANGELOG محصول Concord 1.7.0 است.
- **محصول یکپارچه بررسی‌شده:** شاخه `feature/erpsmart-excel2-unify` در `2741f51`. UI مورد نظر پوسته ErpSmart روی `http://127.0.0.1:8088` است. `index.php` ریشه هنوز در مخزن هست.

اولویت از اسناد و تاریخچه استنتاج شده: `must` / `should` / `could`.

تعداد ردیف: **139** — excel-dev: **96** — ErpSmart: **43**.

**وضعیت اجرا:** این فهرست الزام اصلی است و ستون وضعیت ندارد. وضعیت پیاده‌سازی در ۰۲ و شکاف در ۰۳ است. پس از پذیرش P01، ED-IR-002 و ED-WB-004 در ۰۲ پیاده‌شده و آزموده شدند. ED-SAL-001 و ED-ACC-005 ناقص ماندند چون P01 فقط بخش تاریخ را پوشش می‌دهد. پس از پذیرش P02، ردیف‌های دستیار همچنان ناقص‌اند چون دور مدل زنده اجرا نشد؛ ED-AI-016 از پیاده نشده به ناقص رفت. پس از پذیرش P03، ED-AR-003 پیاده‌شده و آزموده شد. ED-TRS-003 ناقص ماند چون گام تأیید جدا هنوز P13 است. ED-TRD-002 ناقص ماند چون شمارنده‌های TR-1 هنوز P14 است؛ برچسب PAID روی پرداخت/رسید تخصیص‌نیافته در پوسته دیده نشد. پس از پذیرش P04، ED-TRS-001 و ED-TRS-002 پیاده‌شده و آزموده شدند. پس از پذیرش P05، ED-SAL-001 و ED-PUR-001 پیاده‌شده و آزموده شدند. ED-ACC-003 ناقص ماند چون ویرایش پیش‌نویس سند هنوز بسته است. ED-O2C-001 ناقص ماند چون حاشیه فروش هنوز P16 است. پس از پذیرش P06، ED-CRM-001 پیاده‌شده و آزموده شد. پس از پذیرش P07، ED-TEN-002 پیاده‌شده و آزموده ماند. ED-TEN-001 ناقص ماند چون fallback ریشه Tenant::boot ماند؛ CI نگاشت و scope پوسته اضافه شد. ED-TEN-003 پیاده نشده ماند چون صفحه access اعضا و نقش ریشه در پوسته نیست. پس از پذیرش P08، ED-AI-009 از پیاده نشده به ناقص رفت چون صداقت URL و heartbeat آمد ولی توکن/lease ریشه در پوسته نیست. ED-AI-014 ناقص ماند چون سیاست درگاه مدل اصل منتقل نشد. ED-AI-021 ناقص ماند چون دلیل انتخاب و worker زنده کامل نیست. پس از پذیرش P09، ED-TEN-002 پیاده‌شده و آزموده ماند. ES-USR-002 ناقص ماند چون own/all روی SoR نیست. پس از پذیرش P10، ED-ACC-008 پیاده‌شده و آزموده شد. ED-ACC-005 ناقص ماند چون تراز ستون تاریخ ندارد؛ گزارش خرید طرف در پوسته آمد. پس از پذیرش P11، ED-IR-001 و ED-IR-004 پیاده‌شده و آزموده شدند. ES-PLT-007 پیاده‌شده و آزموده شد. پیش‌فرض Q4/Q7 اعمال شد. پس از پذیرش P12، ED-WB-003 و ED-WB-009 پیاده‌شده و آزموده شدند. پس از پذیرش P13، ED-WB-002، ED-AR-002 و ED-TRS-003 پیاده‌شده و آزموده شدند. پس از پذیرش P14، ED-TRD-002، ED-MF-005 و ED-O2C-001 پیاده‌شده و آزموده شدند. پس از پذیرش P15، ED-INV-003 و ED-TRS-004 پیاده‌شده و آزموده شدند. پس از پذیرش P16، ED-AI-011 پیاده‌شده و آزموده شد. ED-AI-003 پیاده‌شده و آزموده ماند. پس از پذیرش P18، ES-PLT-005 و ES-PLT-006 پیاده‌شده و آزموده شدند. پس از پذیرش dry-run P19، ED-PLT-001، ED-PLT-005 و ED-REL-001 ناقص ماندند چون میزبان اعمال نشد. پس از پذیرش P17، ED-AI-017 و ED-AI-018 پیاده‌شده و آزموده شدند. ED-AI-013 ناقص ماند چون ردپای دور مدل زنده مشاهده نشد. ED-AI-012 و ED-AI-020 ناقص ماندند. پس از پذیرش P22، ES-SAAS-001 ناقص ماند و ED-TEN-004 پیاده نشده ماند. پس از پذیرش P20 با پیش‌فرض Q6، ED-IR-003 پیاده‌شده و آزموده شد. ES-BIL-001 پیاده‌شده بدون آزمون ماند. پس از پذیرش P21 با پیش‌فرض Q16، ED-PLT-007 از پیاده نشده به ناقص رفت. ED-PLT-004 ناقص ماند. پس از پذیرش P23، ED-RC1-001 ناقص ماند چون TR-1/TR-2 مسیر پوسته آمد و MF-1/SYS-1/OPS-1 ادعا نشد.

## شمارش بر اساس حوزه

| محصول | حوزه | تعداد |
|---|---|---:|
| ErpSmart | actions | 1 |
| ErpSmart | auth | 1 |
| ErpSmart | automation | 1 |
| ErpSmart | billable | 1 |
| ErpSmart | builder | 7 |
| ErpSmart | crm | 8 |
| ErpSmart | dashboards | 1 |
| ErpSmart | documents | 1 |
| ErpSmart | filters | 1 |
| ErpSmart | i18n | 2 |
| ErpSmart | import | 1 |
| ErpSmart | installer | 1 |
| ErpSmart | integrations | 1 |
| ErpSmart | mail | 1 |
| ErpSmart | notifications | 1 |
| ErpSmart | platform | 6 |
| ErpSmart | saas | 1 |
| ErpSmart | updater | 1 |
| ErpSmart | users | 3 |
| ErpSmart | views | 1 |
| ErpSmart | warehouse | 2 |
| excel-dev | access | 1 |
| excel-dev | accounting | 11 |
| excel-dev | ai | 22 |
| excel-dev | api | 1 |
| excel-dev | bi | 1 |
| excel-dev | blocked | 1 |
| excel-dev | costing | 1 |
| excel-dev | crm | 1 |
| excel-dev | deploy | 1 |
| excel-dev | enterprise | 1 |
| excel-dev | historical | 1 |
| excel-dev | i18n | 3 |
| excel-dev | identity | 1 |
| excel-dev | inventory | 3 |
| excel-dev | manufacturing | 4 |
| excel-dev | modules | 1 |
| excel-dev | money | 1 |
| excel-dev | platform | 1 |
| excel-dev | practice | 11 |
| excel-dev | purchasing | 4 |
| excel-dev | regulatory | 1 |
| excel-dev | release | 2 |
| excel-dev | sales | 3 |
| excel-dev | schema | 1 |
| excel-dev | security | 3 |
| excel-dev | settings | 1 |
| excel-dev | suite | 1 |
| excel-dev | tenancy | 2 |
| excel-dev | trade | 2 |
| excel-dev | treasury | 8 |
| excel-dev | workflow | 1 |

## جدول الزامات

| id | محصول | حوزه | الزام | حالت‌های تفصیلی | شواهد | اولویت |
|---|---|---|---|---|---|---|
| ED-PLT-001 | excel-dev | deploy | اجرا روی PHP و MySQL میزبانی اشتراکی cPanel/Git؛ worker/engine جدا و روی cPanel مستقر نمی‌شود. | مسیر شاد: Git pull و استقرار کنترل‌شده. لبه: تغییر Document Root نیاز به اصلاح مسیر دارد. مجوز: app/config.php هرگز commit نشود. خالی/خطا: مستند نیست. RTL/موبایل: برای این ردیف مشخص نشده. | README_FA.md; INSTALL_CPanel_FA.md; DEPLOY_GIT_CPanel_FA.md; engine/README_FA.md; commit ce0496c | must |
| ED-PLT-002 | excel-dev | security | پیکربندی پایگاه در app/config.php هنگام نصب ساخته می‌شود؛ .htaccess دسترسی مستقیم را می‌بندد؛ رمز پرتال در Git ذخیره نمی‌شود. | شاد: نصب config را می‌سازد. لبه: فایل حساس نباید از وب خوانده شود. مجوز: فقط نصب‌کننده. خطا: دسترسی مستقیم رد شود. | ce0496c:README_FA.md; README_FA.md; scripts/release_gate.py secret scan | must |
| ED-PLT-003 | excel-dev | schema | پس از استقرار، پایگاه با migrate_v2.php / دروازه schema مهاجرت شود و در phpMyAdmin دستی ویرایش نشود. | شاد: مهاجرت idempotent. لبه: ستون‌های INFORMATION_SCHEMA. خطا: مهاجرت ناقص نباید UI را خراب کند. | README_FA.md; docs/AI_PHASE1_DEPLOY_FA.md; RC1 OPS-1 | must |
| ED-PLT-004 | excel-dev | identity | ورود ایمیل/رمز؛ ثبت/ورود Google OAuth؛ خروج ممیزی‌شده؛ خطای فارسی روی صفحه ورود. | شاد: ورود موفق. لبه: اعتبار نامعتبر همان صفحه با خطای فارسی. مجوز: مهمان. CSRF روی خروج. RTL: lang=fa dir=rtl. | README اولیه; index.php login/logout; tests/staging_uat/specs/auth.spec.ts | must |
| ED-PLT-005 | excel-dev | api | API V1 با توکن Bearer acct_live_ و API V2 محدود به workspace با توکن یک‌بارمصرف. | شاد: scope خواندن/نوشتن. لبه: نرخ پیش‌فرض ۱۲۰. مجوز: توکن از اختیار کاربر بیشتر نیست. | API_GUIDE_FA.md; API_V2_SAAS_FA.md; commits 2fb8745, 999c3ac; openapi.json; openapi-v2.json | should |
| ED-PLT-006 | excel-dev | modules | ماژول غیرفعال نباید منو، مسیر، ابزار AI یا job پس‌زمینه نشان دهد. مرکز ماژول هسته را قفل می‌کند. | شاد: toggle پلتفرم‌ادمین. لبه: ماژول planned قابل toggle نیست. مجوز: platform admin. | docs/ai/10-MODULAR-PILOT-PLATFORM.md; ModuleCenterModule; ModuleRegistry::pageEnabled | must |
| ED-PLT-007 | excel-dev | settings | تنظیمات پلتفرم فقط برای ادمین: SMTP، Ghasedak، Google OAuth، TTL کش، API داخلی، مهاجرت، cron. | شاد: ذخیره تنظیمات. مجوز: platform admin. خطا: دسترسی غیرمجاز رد. | index.php render_settings; README V1/V3 | should |
| ED-PLT-008 | excel-dev | security | جهش‌های احرازشده CSRF می‌خواهند؛ نشست پس از ورود regenerate می‌شود؛ نصب‌کننده ریشه CSRF ندارد. | شاد: POST با توکن. لبه: بدون توکن ۴۱۹. ضعف شناخته‌شده نصب‌کننده حفظ شده. | index.php verify_csrf; tests/staging_uat/specs/csrf-guard.spec.ts | must |
| ED-PLT-009 | excel-dev | security | جهش‌های SoR در `audit_logs` با workspace، actor، action، موجودیت، before/after اختیاری، IP و UA ثبت شوند. شکست درج ممیزی در اصل بی‌صدا بلعیده می‌شد. صفحه ممیزی واحد الزام اصل نبود. | شاد: ثبت جهش دامنه. لبه: بدون workspace_id درج نمی‌شود. ضعف: catch خالی. | app/Core/Audit.php; docs/ai/51-IRAN-FIRST-ARCHITECTURE-1021.md Full auditability; docs/ai/00-GOVERNANCE.md Approval/Audit | must |
| ED-IR-001 | excel-dev | i18n | پوسته فارسی RTL با html lang=fa dir=rtl. | شاد: ورود و پوسته RTL. موبایل: README V3 ادعا کرده. لبه: توکن LTR برای کد. | index.php ~631; docs/ai/51-IRAN-FIRST-ARCHITECTURE-1021.md; tests/staging_uat/specs/localization.spec.ts | must |
| ED-IR-002 | excel-dev | i18n | نمایش و ورود تاریخ جلالی؛ ذخیره canonical میلادی Y-m-d. اسفند کبیسه، ارقام فارسی، رد datetime با TZ. | شاد: رفت‌وبرگشت جلالی. لبه: ۳۰ اسفند غیرکبیسه رد. خالی: تاریخ امروز جلالی. | docs/ai/51-IRAN-FIRST; T4-HANDOFF; tests/php_iran_localization_rc1_test.php; Jalali.php; AccountingRepository::faDate | must |
| ED-IR-003 | excel-dev | money | ارز دفتر IRR؛ تومان فقط نمایش/ورود با ضریب ۱۰؛ تبدیل خاموش در ثبت ممنوع؛ مقیاس مقدار ۴ و پول ۲. | شاد: مبالغ دفتر ریال. لبه: پروفایل نمایش TOMAN. ممنوع: ضرب/تقسیم خاموش در posting. | docs/ai/RC1-SHARED-CONTRACTS.md §§5–6; php_iran_localization_rc1_test.php; AccountingPostingDomain::CURRENCY='IRR' | must |
| ED-IR-004 | excel-dev | i18n | زمان مدنی excel-dev منطقه Asia/Tehran است و «امروز» جلالی به آن وابسته است. | شاد: install و config.sample تهران. لبه: تاریخ تقویمی نباید با TZ جابه‌جا شود. | config.sample.php; install.php timezone Asia/Tehran | must |
| ED-IR-005 | excel-dev | regulatory | نرخ VAT، سامانه مؤدیان، صیاد، قانون حقوق و مغایرت بانکی جعل نشود. پروفایل کسب‌وکار فقط پیش‌فرض را هدایت کند. | شاد: برچسب صادقانه. ممنوع: ادعای قانونی بدون منبع. | docs/ai/51-IRAN-FIRST; docs/ai/53-REGULATORY-GAP-MATRIX-1021.md; docs/ai/agentic-next/21-DOMAIN-GAPS-BLOCKED.md | must |
| ED-TEN-001 | excel-dev | tenancy | جداسازی چند workspace؛ هر جهش workspace_id و actor می‌خواهد؛ دید UI مجوز نیست. | شاد: خواندن/نوشتن scoped. لبه: شناسه workspace دیگر رد. مجوز: RBAC مستأجر. | commit 999c3ac; f4cd3c1 isolation fix; API_V2_SAAS_FA.md; RC1 contracts §1 | must |
| ED-TEN-002 | excel-dev | tenancy | ردیف‌های حسابداری workspace_id+company_id هستند و شرکت دیگر نباید نشت کند. | شاد: شرکت فعال لازم است. خالی: کارت «شرکتی تعریف نشده». لبه: شناسه شرکت دیگر رد. | AccountingRepository; index.php company picker; RC1 contracts | must |
| ED-TEN-003 | excel-dev | access | صفحه access اعضا، نقش‌ها و مجوزهای workspace را مدیریت می‌کند. مالک قابل حذف خود نیست. | شاد: دعوت/نقش. لبه: عضویت workspace اصلی قفل. مجوز: members.manage. | V4Module::renderAccess; commit 999c3ac | must |
| ED-TEN-004 | excel-dev | platform | صفحه platform فقط برای ادمین پلتفرم workspace می‌سازد و وارد می‌شود. | شاد: ایجاد workspace. مجوز: platform admin. | V4Module::renderPlatform | could |
| ED-WB-001 | excel-dev | practice | خانه حسابدار تقویم ماهانه جلالی کار است، نه داشبورد KPI. کار روزانه و مهلت ماهانه روی روز دیده می‌شود. | شاد: کلیک روز مودال. خالی: روز بدون کار. RTL ضمنی. موبایل ادعا شده. | README_FA.md; commits 4297d51, 2bab287, 13480ea; index.php dashboard calendar | should |
| ED-WB-002 | excel-dev | practice | مستر شرکت با فیلدهای هویتی؛ ویرایش ردیف تا دکمه ویرایش قفل است؛ ایجاد شرکت با companies.create. | شاد: ایجاد و ویرایش. لبه: قفل ویرایش. مجوز: companies.create/update. | README_FA.md; index.php handle_save_company | should |
| ED-WB-003 | excel-dev | practice | سامانه‌ها ماتریس شرکت×پرتال با نام کاربری و رمز رمزنگاری‌شده؛ مشاهده پس از احراز. | شاد: ذخیره رمز. لبه: رمز خالی مقدار قبلی را نگه دارد. مجوز: systems.view/update. | README_FA.md; index.php save_system_credentials | should |
| ED-WB-004 | excel-dev | practice | برنامه روزانه و ماهانه CRUD کامل با تاریخ جلالی. | شاد: ایجاد/ویرایش/حذف. لبه: V3.2 فیلد مکان روزانه را از UI برداشت. | README_FA.md; accounting_v3_2_patch/README.md | should |
| ED-WB-005 | excel-dev | practice | کانبان برنامه ماهانه با کشیدن کارت بین ستون وضعیت و شمارش ستون. | شاد: drag و persist. خالی: ستون خالی. | UPGRADE_V3_1_FA.md; commit 2bab287 | should |
| ED-WB-006 | excel-dev | practice | فیلدهای سفارشی کاربر و مجموعه‌های choice. | شاد: تعریف فیلد. مجوز: custom_fields.manage. | README_FA.md; ChoiceModule; index.php custom_fields | should |
| ED-WB-007 | excel-dev | practice | طراحی کم‌اسکرول، واکنش‌گرا، ذخیره پیش‌نویس LocalStorage، فیلتر فهرست، ترجیح ستون کاربر. | شاد: ذخیره ترتیب ستون. موبایل ادعا شده. | README_FA.md; assets/app.js; UPGRADE_V3_1_FA.md user_table_preferences | should |
| ED-WB-008 | excel-dev | practice | حذف گروهی، ورود/خروج CSV/XLSX، قالب، پیوند تقویم به ردیف، ایجاد سریع از تقویم. | شاد: export انتخاب‌شده. لبه: قالب خالی. | accounting_v3_2_patch/README.md; commit 13480ea | should |
| ED-WB-009 | excel-dev | practice | یادداشت، دفترتلفن و کتابخانه با CRUD و پیوست. | شاد: ایجاد یادداشت. مجوز: notes.* / phonebook.view. | V4Module; V5Module; index.php notes/phonebook/library | could |
| ED-WB-010 | excel-dev | practice | اشتراک workspace با کد؛ اشتراک برنامه و دفترتلفن؛ ابطال. | شاد: ایجاد و revoke. مجوز: shares.view. | V5Module::renderSharing | could |
| ED-WB-011 | excel-dev | practice | صفحه performance برای مدیریت کش فایل. | شاد: پاک/گرم کردن کش. مجوز: پلتفرم. | V5Module::renderPerformance; RuntimeCache | could |
| ED-WB-012 | excel-dev | accounting | پروفایل کسب‌وکار trading/manufacturing/retail/service/hybrid با ارز دفتر IRR و نمایش تومان. | شاد: ذخیره پروفایل. پیش‌فرض hybrid/IRR. | BusinessProfileDomain; industrial settings | must |
| ED-ACC-001 | excel-dev | accounting | داده‌های پایه: طرف‌حساب، کالا، گروه، واحد، مرکز هزینه، پروژه، انبار حسابداری، سرفصل، سال مالی با قوانین دفتر. | شاد: ایجاد/ویرایش/بایگانی نرم. لبه: حساب استفاده‌شده فقط نام؛ سال بسته غیرقابل ویرایش؛ همپوشانی سال و دور والد رد. خالی: بدون شرکت عملیات بسته. مجوز: accounting.master.manage. | MasterDataDomain::saveForm/archiveForm/ledgerRules; AccountingIndustrialModule master | must |
| ED-ACC-002 | excel-dev | accounting | پروفایل مالیاتی/هویتی شرکت؛ کلید خصوصی خالی مقدار قبلی رمز را نگه می‌دارد. | شاد: ذخیره. مجوز: master.manage؛ کلید مالیات در UI اصلی taxkeys.manage. راز پنهان. | CompanyProfileDomain::save; AccountingIndustrialModule profile | must |
| ED-ACC-003 | excel-dev | accounting | اسناد دستی: پیش‌نویس، تراز، حذف فقط پیش‌نویس، ثبت نهایی. تاریخ جلالی. خطوط نامعتبر رد. | شاد: پیش‌نویس متوازن. لبه: نامتراز وقتی کنترل error است رد. حذف فقط draft. ثبت ایدمپوتنت. | VoucherDomain; acc_save_voucher/acc_delete_voucher; php_voucher_domain_extract_test.php | must |
| ED-ACC-004 | excel-dev | accounting | بستن سال مالی باز؛ رد اگر پیش‌نویس در بازه باشد؛ ثبت نیازمند دوره باز. | شاد: بستن. لبه: پیش‌نویس باز مانع. مجوز: accounting.settings.manage. | FiscalYearDomain::close; AccountingPostingDomain::assertFiscalOpen | must |
| ED-ACC-005 | excel-dev | accounting | گزارش تراز آزمایشی و خرید به تفکیک طرف‌حساب. | شاد: تراز بدهکار/بستانکار. خالی: شرکت فعال لازم. مجوز: accounting.reports.view. | AccountingIndustrialModule::reports | must |
| ED-ACC-006 | excel-dev | accounting | پیش‌نویس فروش تأییدشده نیست. پاسخ باید محدوده سند را بگوید. تراز بودن برابر سلامت کامل نیست. سود و جریان نقد نباید حدس زده شود. | شاد: برچسب محدوده. ممنوع: حدس سود/ورشکستگی. | docs/ai/02-domains/accounting-financial.md; docs/ai/02-CURRENT-STATE.md | must |
| ED-ACC-007 | excel-dev | accounting | منبع حقیقت دفتر acc_vouchers و خطوط است. بدهکار=بستانکار. برگشت سند معکوس صریح است نه حذف خاموش. | شاد: ثبت متوازن. لبه: دوره بسته رد. یک رویداد یک هویت ثبت. | RC1 shared contracts §3; AR/AP kernels | must |
| ED-ACC-008 | excel-dev | accounting | تنظیمات ماژول حسابداری در acc_module_settings شامل voucher_balance_control. | شاد: ذخیره value_text. مجوز: accounting.settings.manage. | AccountingIndustrialModule::settings/saveSettings | should |
| ED-ACC-009 | excel-dev | accounting | فهرست اجرای حقوق، خطوط حقوق، ارسال مالیات و بستن دوره به‌عنوان schema موجود. | خواندن فهرست. ثبت قانونی حقوق BLOCKED است. | AccountingExtendedSchema; industrial settings titles | could |
| ED-INV-001 | excel-dev | inventory | موجودی: on_hand از حرکت ثبت‌شده، reserved از رزرو فعال، available=on_hand−reserved. رزرو کالا را جابه‌جا نمی‌کند. | شاد: موقعیت موجودی. خالی: پیام pipeline خالی. مجوز: inventory.view. | docs/ai/14-INVENTORY-PROCUREMENT-MVP.md; InventoryDomain::inventoryPosition | must |
| ED-INV-002 | excel-dev | inventory | رسید خرید انبار فقط مقدار پذیرفته را موجودی می‌کند و سند دفتر نمی‌زند. | شاد: رسید. لبه: بیش از باقیمانده رد. مجوز: inventory.manage. | InventoryDomain::createReceipt; inv_post_receipt; RC1 TR-1 receipt_gl_vouchers==0 | must |
| ED-INV-003 | excel-dev | inventory | برگشت حرکت موجودی از InventoryDomain::reverseMovement. | شاد: برگشت کنترل‌شده. ممنوع: ثبت خاموش. | InventoryDomain::reverseMovement; WarehouseStockApi; test_wms_stock_php_e2e_rc1.py | should |
| ED-P2P-001 | excel-dev | purchasing | تطبیق سه‌طرفه سفارش+رسید پذیرفته+صورتحساب تأمین‌کننده فقط پیش‌نویس فاکتور کالا می‌سازد. سازنده≠تأییدکننده. | شاد: match. لبه: مقدار از min سفارش/پذیرفته بیشتر نشود؛ شماره فاکتور تأمین یکتا؛ همان payload ایدمپوتنت. ماژول p2p پیش‌فرض خاموش. | docs/ai/36-P2P-THREE-WAY-MATCHING-1016.md; php_p2p_contract_test.php | must |
| ED-AP-001 | excel-dev | purchasing | بدهی مبتنی بر فاکتور است نه GRNI. رسید کالا فقط موجودی است. چرخه validate→approve→post→reverse. | شاد: ثبت بدهی. لبه: ایجادکننده نمی‌تواند validate کند. مالیات فقط اگر حساب VAT نگاشت شده. | docs/ai/55-AP-POSTING-ARCHITECTURE-1022.md; ApPostingDomain | must |
| ED-AP-002 | excel-dev | purchasing | نگاشت حساب‌های پرداختنی/خرید/تسویه/VAT ورودی/PPV شرکت. | شاد: ذخیره نگاشت. مجوز تنظیمات. | ApPostingDomain::setCompanyMap; acc_ap_set_map | must |
| ED-PUR-001 | excel-dev | purchasing | پیش‌نویس سند خرید با ده نوع کالا/خدمت: پیش‌فاکتور، قرارداد، سفارش، فاکتور، برگشت. انبار برای کالا، مرکز هزینه، پروژه. حذف فقط پیش‌نویس. سیاست P2P فاکتور کالای دستی را می‌بندد. | شاد: پیش‌نویس. لبه: وقتی P2P اجباری است فاکتور کالای دستی رد مگر استثنا. اصل وضعیت گردش و مودیان را روی ایجاد می‌گذاشت. | AccountingIndustrialModule::purchaseForm/savePurchase/deletePurchase | must |
| ED-SAL-001 | excel-dev | sales | سند فروش جدید همیشه پیش‌نویس است. انواع پیش‌فاکتور/فاکتور/برگشت. انبار، مرکز هزینه، پروژه. وضعیت مودیان. حذف/ابطال پیش‌نویس با نگهبان O2C. | شاد: ایجاد پیش‌نویس. لبه: حذف سند پیوندخورده رد. مجوز: accounting.sales.manage. | AccountingIndustrialModule::salesForm/saveSale/deleteSale; OrderToCashDomain::deleteOrCancelSalesDraft | must |
| ED-O2C-001 | excel-dev | sales | تأیید سفارش سازنده≠تأییدکننده، رزرو بدون حرکت موجودی، تحویل خروج موجودی، پیش‌نویس فاکتور از تحویل. تحویل فاکتور را نهایی یا دفتر را ثبت نمی‌کند. | شاد: چرخه O2C. لبه: رزرو جزئی. حاشیه با بهای landed. | docs/ai/40-O2C-ARCHITECTURE-1018.md; docs/ai/16-SALES-FULFILLMENT-MARGIN.md; SalesDomain | must |
| ED-AR-001 | excel-dev | sales | ثبت فاکتور مشتری در دفتر از AccountingPostingDomain::postCustomerInvoice با نگاشت AR و دوره باز. | شاد: سند نهایی. لبه: فقط doc_type=invoice. ایدمپوتنت. | AccountingPostingDomain; test_ar_php_e2e_1019.py | must |
| ED-AR-002 | excel-dev | treasury | رسید مشتری: پیش‌نویس→تأیید سازنده≠تأییدکننده→ثبت→برگشت. روش نقد/حواله/POS. تاریخ جلالی. | شاد: چرخه. لبه: بدون نگاشت GL صندوق رد. خالی: پیام migrate. | ArSettlementDomain; treasury UI; test_ar_settlement_contracts_1020.py | must |
| ED-AR-003 | excel-dev | treasury | تخصیص رسید ثبت‌شده به فاکتور ثبت‌شده با سقف مانده تخصیص‌نیافته. | شاد: allocate. لبه: مبلغ بیش از باز رد. مجوز: accounting.treasury.manage. | ArSettlementDomain::allocate; industrial acc_ar_allocate | must |
| ED-AR-004 | excel-dev | treasury | نگاشت حساب‌های دریافتنی/درآمد/مالیات/صندوق شرکت. | شاد: ذخیره نگاشت. | AccountingPostingDomain::setCompanyMap | must |
| ED-TRS-001 | excel-dev | treasury | ایجاد حساب صندوق/بانک/POS با نوع، کد، نام، بانک، شماره، شبا، مانده افتتاحیه. | شاد: ایجاد. مجوز: accounting.treasury.manage ایجاد؛ view مشاهده. | AccountingIndustrialModule::treasury; acc_save_cash | must |
| ED-TRS-002 | excel-dev | treasury | نگاشت GL هر حساب صندوق و نگاشت پیش‌فرض صندوق شرکت. | شاد: نگاشت. لبه: رسید بدون نگاشت رد می‌شود. | acc_ar_set_cash_account_gl; acc_ar_set_cash_gl; ArSettlementDomain::resolveCashGl | must |
| ED-TRS-003 | excel-dev | treasury | پرداخت تأمین‌کننده: پیش‌نویس، تأیید، ثبت، تخصیص به فاکتور خرید. | شاد: چرخه پرداخت و allocate. | ApSettlementDomain; acc_ap_payment_*; acc_ap_allocate | must |
| ED-TRS-004 | excel-dev | treasury | ثبت چک دریافتی/پرداختی با جهت، شماره، مبلغ، سررسید، طرف، حساب، وضعیت چرخه. | شاد: ایجاد چک. لبه: وضعیت bounced/canceled. | acc_save_check; AccountingIndustrialModule treasury | must |
| ED-TRS-005 | excel-dev | treasury | گردش صندوق/بانک به‌عنوان اثر تسویه؛ داشبورد جریان نقد و هشدار سررسید در نقشه راه. مغایرت بانکی BLOCKED. | شاد: مشاهده گردش. ممنوع: ادعای BANK_RECONCILED. | ACCOUNTING_PRODUCT_ROADMAP_FA treasury; 21-DOMAIN-GAPS-BLOCKED bank recon | should |
| ED-TRD-001 | excel-dev | trade | پرونده تجارت خارجی: پرونده از سند خرید، حمل با ETA≥ETD، هزینه با FX به IRR، ترخیص، نقطه عطف. ثبت دفتر ارز/گمرک در این نسخه نیست. | شاد: ایجاد پرونده. لبه: شماره حمل یکتا. مجوز: trade.view/manage. تاریخ جلالی parse. | TradeDomain; TradeModule; test_trade_logistics.py | must |
| ED-TRD-002 | excel-dev | trade | میز بازرگانی فقط‌خواندنی TR-1: شمارش سفارش، در انتظار رسید/تطبیق/بدهی/پرداخت/تخصیص. جهش ممنوع. برچسب PAID از پرداخت تخصیص‌نیافته ممنوع. | شاد: شمارنده‌ها. خالی: بدون شرکت. مجوز: procurement.view. | UiCockpitModule; TradingCockpitDomain; test_trading_cockpit_php_e2e_rc1.py; T6 matrix | must |
| ED-BI-001 | excel-dev | bi | هوش تجاری: عملکرد تأمین‌کننده و اثر تعهد حمل بدون ادعای تأخیر علّی. | خالی: no_confirmed_purchase_history. | BusinessIntelligenceDomain | should |
| ED-MF-001 | excel-dev | manufacturing | BOM، تأیید سازنده≠تأییدکننده، تغییرناپذیری پس از تأیید، برنامه و پیش‌نمایش نیاز. | شاد: ایجاد BOM. مجوز: production.manage. بدون GL WIP. | ProductionDomain; ProductionModule; test_manufacturing_mf1_php_e2e.py | must |
| ED-MF-002 | excel-dev | manufacturing | چرخه سفارش تولید تا بسته شدن: صدور مواد، QC، ضایعات، رسید محصول، عملیات کار. همزمانی صدور fail-closed. | شاد: چرخه. لبه: صدور همزمان رد. cockpit حق ثبت موجودی ندارد. | ManufacturingExecutionDomain; RC1 MF-1 | must |
| ED-MF-003 | excel-dev | manufacturing | BOM و سفارش تولید صنعتی جدا از SoR تولید. | شاد: ذخیره. مجوز: accounting.production.manage. | IndustrialAccountingDomain; php_industrial_accounting_extract_test.php | should |
| ED-MF-004 | excel-dev | costing | بهای تمام‌شده: سیاست WIP/FG GL برابر BLOCKED. کلاس ارزش UNVALUED مجاز. UI نباید ارزش‌گذاری کامل ادعا کند. | شاد: گزارش مسدود صادقانه. ممنوع: سند خودکار WIP. | CostingAccountingDomain; T5-VALUATION-DECISION; 21-DOMAIN-GAPS-BLOCKED | must |
| ED-MF-005 | excel-dev | manufacturing | میز تولید فقط‌خواندنی؛ ارزش‌گذاری BLOCKED نشان داده شود. | شاد: خواندن. ممنوع: ثبت از cockpit. | ProductionModule cockpit; T6 | should |
| ED-BLK-001 | excel-dev | blocked | مغایرت بانکی، حقوق قانونی، و ثبت WIP/FG نباید جعل شود. | صادقانه BLOCKED بماند تا تصمیم مالک. | docs/ai/agentic-next/21-DOMAIN-GAPS-BLOCKED.md | must |
| ED-OPS-001 | excel-dev | suite | مجموعه عملیات اختیاری HR/پروژه/POS/خدمت/دارایی/هزینه. پیش‌فرض خاموش. POS فقط پیش‌فاکتور پیش‌نویس. تأیید مرخصی حقوق یا دفتر نمی‌سازد. | شاد: CRUD. مجوز: view/manage/approve هر ماژول. | docs/ai/33-ERP-OPERATIONS-SUITE-MVP.md; php_erp_suite_contract_test.php | should |
| ED-OPS-002 | excel-dev | workflow | استودیو گردش‌کار پیش‌فرض خاموش. تعریف draft→active→retired، حداکثر ۱۲ مرحله. سازنده پرونده خودش را حتی به‌عنوان ادمین تأیید نمی‌کند. رد نیاز به دلیل دارد. گردش‌کار سند دامنه را عوض نمی‌کند. | شاد: تعریف و تصمیم. مجوز: workflow.manage در برابر approve. | docs/ai/34-ERP-COMPLETE-CAPABILITY-AND-BPM.md; php_workflow_contract_test.php | must |
| ED-OPS-003 | excel-dev | enterprise | هشت گروه و ۳۹ نوع رکورد سازمانی با قفل نسخه، ماشین حالت، بایگانی. گذار موجودی/دفتر/حقوق نمی‌سازد. | شاد: ایجاد و گذار. لبه: رکورد ریسک از پیش‌نویس مستقیم فعال نشود. | docs/ai/35-ENTERPRISE-CAPABILITY-MATRIX-1015.md; php_enterprise_suite_contract_test.php | could |
| ED-CRM-001 | excel-dev | crm | CRM طرف‌حساب روی acc_parties: مشتری ۳۶۰ با مانده/فروش/مخاطب/فرصت/فعالیت، خط لوله، صف پیگیری. CRM جداگانه هویت موازی نسازد. | شاد: ۳۶۰. خالی: پیام جستجوی مشتری خالی. مجوز: crm.view/manage. | CrmDomain::customer360/pipelineSummary/followupQueue; CrmModule; docs/ai/17-CRM-LITE | must |
| ED-AI-001 | excel-dev | ai | هویت محصول: سیستم عامل کسب‌وکار AI-بومی. ERP منبع حقیقت است. ممنوع: چت تزئینی و عامل خودمختار آزاد. | شاد: دستیار محافظت‌شده. ممنوع: دکمه Ask-AI تزئینی در هر صفحه به‌عنوان جایگزین. | docs/ai/01-NORTH-STAR.md; ADR-026 | must |
| ED-AI-002 | excel-dev | ai | مدل SQL آزاد، اعتبار پایگاه، شناسه جعلی، مبلغ حدسی و ثبت مستقیم ندارد. واقعیت جاری از ابزار قطعی است. | ممنوع: SQL مدل. | ADR-003/004/009/012; governance | must |
| ED-AI-003 | excel-dev | ai | جهش پرریسک: پیشنهاد → تأیید انسان → اجرای قطعی → ممیزی. تأیید خودکار نیست. ثبت/حذف/برگشت به‌عنوان ابزار LLM ممنوع. | شاد: پیشنهاد. مجوز: ai.actions.approve برای پیش‌نویس فروش/سند. | docs/ai/09-COMMERCIAL-MVP-RELEASE.md; RC1 contracts §7 | must |
| ED-AI-004 | excel-dev | ai | گفتگو در ai_jobs صف می‌شود و worker یا host_api آن را تمام می‌کند؛ پیشرفت زنده SSE/poll. | شاد: صف و پاسخ. لبه: شکست job. خالی: بدون کلید پیام صادق. | AiModule ai_queue_chat; engine/worker.py; docs/AI_ACCOUNTING_ARCHITECTURE_FA.md | must |
| ED-AI-005 | excel-dev | ai | رجیستری ابزار تایپ‌شده با ده‌ها توصیف‌گر خواندن و پیشنهاد. worker خواندن را اجرا می‌کند؛ جهش پیشنهاد می‌شود. | شاد: کاتالوگ. ممنوع: ابزار نوشتنی بدون پیشنهاد. | AiToolRegistry; docs/AI_ACCOUNTING_ARCHITECTURE_FA.md §4 | must |
| ED-AI-006 | excel-dev | ai | کاتالوگ مهارت AiCapabilityRegistry فیلترشده با مجوز. | شاد: فهرست مهارت. مجوز: ai.use. | AiCapabilityRegistry.php | should |
| ED-AI-007 | excel-dev | ai | تأیید انسانی روی صفحه AI اصلی «تأیید و اجرا» را با هم انجام می‌داد. | شاد: یک کلیک تأیید و اجرا پس از انسان. | AiModule; AiRepository::approveProposal | must |
| ED-AI-008 | excel-dev | ai | موتور Host API از PHP روی HTTPS به ارائه‌دهنده ابری؛ کلید فقط env؛ کار host_api بدون Python تخلیه می‌شود. | شاد: پاسخ مدل. لبه: کلید غایب پیام صادق. Ollama روی هاست ممنوع. | AiHostApiEngine; php_host_api_engine_test.php | must |
| ED-AI-009 | excel-dev | ai | worker پایتون با توکن aiw_، lease خروجی، ابزار و نتیجه. cPanel کنترل‌پلین است. | شاد: worker آنلاین. لبه: worker قطع. توکن یک‌بار نمایش. | engine/worker.py; engine/README_FA.md; ai_api.php | must |
| ED-AI-010 | excel-dev | ai | خواندن مالی grounded: عکس فوری، فروش/خرید، تراز، دفتر طرف، تحلیل جلالی. سؤال مانده فارسی باید search_parties سپس party_ledger برود. | شاد: پاسخ با محدوده سند. لبه: موفقیت job بدون درستی کسب‌وکار پذیرش نیست. | ADR-021; docs/ai/12-FINANCE-CAPABILITY-MATRIX.md; tests/test_party_balance_routing.py | must |
| ED-AI-011 | excel-dev | ai | نوشتن اثبات‌شده AI: پیش‌نویس فاکتور فروش؛ رسید grounded به پیش‌نویس سند متوازن. حساب مبهم fail-closed. تأیید فقط پیش‌نویس می‌سازد. | شاد: پیشنهاد. لبه: retry همزمان همان شناسه پیشنهاد. | v8.3/v8.9/v9.3 live jobs; ADR-016 | must |
| ED-AI-012 | excel-dev | ai | معیار و یافته قطعی، پیش‌بینی فقط ماه جلالی کامل، توصیه پیش‌دستانه با proposal_created=false. | شاد: یافته با شدت. ممنوع: مدل یافته جدید اختراع کند. | docs/ai/04-ROADMAP.md; Jobs #45–#48 | should |
| ED-AI-013 | excel-dev | ai | هر نتیجه mode، model، ابزار، trace پالوده، ریسک، وضعیت پیشنهاد و تأخیر را نشان دهد. مرورگر نباید آرگومان ابزار بگیرد. | شاد: مشاهده‌پذیری. ممنوع: نشت آرگومان. | ADR-017/018; php_live_observability_test.php | must |
| ED-AI-014 | excel-dev | ai | درگاه ارائه‌دهنده local_only\|local_first\|cloud_first\|cloud_only. پیش‌فرض local-first. کلید ابر فقط runtime. | شاد: انتخاب سیاست. لبه: قطع PC با worker cloud_only دوم. | docs/ai/11-MODEL-PROVIDER-GATEWAY.md; ADR-020 | should |
| ED-AI-015 | excel-dev | ai | نوار کناری سراسری روی صفحات احرازشده؛ گفتگو بین ناوبری بماند؛ @ جستجوی قطعی؛ صفحه جاری زمینه است. | شاد: sidecar. موبایل: برگه پایین. RTL: لبه مناسب بدون پوشاندن جدول. | ADR-027/028; docs/ai/20; BusinessCopilot.php; assets/business-copilot.js | must |
| ED-AI-016 | excel-dev | ai | حلقه عامل محدود: مدل فقط action_id مات انتخاب کند؛ سرور ابزار و آرگومان را بسازد. حداکثر ۴ ابزار خواندن. | شاد: انتخاب شناسه. DEGRADED موفقیت مدل نیست. | docs/ai/26-AGENT-INTELLIGENCE-KERNEL.md; ADR-031/032 | must |
| ED-AI-017 | excel-dev | ai | RAG برای اسناد مالیات/قرارداد/راهنما؛ هرگز برای مانده جاری. ACL فضای کار→شرکت→سند→نقش. | شاد: استناد DOCUMENT_EVIDENCE جدا از LIVE_ERP_FACT. | docs/ai/02-domains/rag-knowledge.md; php_enterprise_rag_acl_test.php | should |
| ED-AI-018 | excel-dev | ai | نمای MCP پیش‌فرض خاموش؛ فقط mcp_enabled=1 روشن کند؛ تأیید/اجرا از MCP ممنوع؛ وقتی خاموش HTTP 503. | شاد: خاموش پیش‌فرض. ممنوع: SQL/فایل. | docs/ai/agentic-next/07-MCP-SECURITY-AND-CONTRACT.md; php_mcp_security_test.php | must |
| ED-AI-019 | excel-dev | ai | عامل جهانی فارسی فقط از AiToolRegistry؛ نوشتن فقط propose_erp_operation پس از تأیید. | شاد: خواندن کاتالوگ. ممنوع: CRUD عمومی دفتر. | ADR-033; php_universal_ai_agent_contract_test.php; master status UNIVERSAL_ERP_AGENT_BLOCKED | should |
| ED-AI-020 | excel-dev | ai | مسیرهای معنایی lookup/remember، بازخورد، صف کار، ممیزی صف و توکن worker. | شاد: تاریخچه کار. بازخورد نوشتن در کد اصلی PHP یافت نشد. | AiSchema ai_semantic_routes/ai_feedback/ai_jobs; Audit.php | should |
| ED-AI-021 | excel-dev | ai | حالت‌های host_api / remote_worker / auto با دلیل انتخاب. URL worker به‌تنهایی آمادگی نیست. | شاد: حالت مؤثر نمایش داده شود. auto وقتی کلید هست و worker ناسالم host را ترجیح دهد. | AiHostApiEngine::resolveMode; engine README | must |
| ED-AI-022 | excel-dev | ai | چهار نقش Business Copilot: Assistant، Analyst، Operator محافظت‌شده، و Supervisor خودمختار بعدی. نقش تجربه مجوز نمی‌دهد. MVP C خانه هوشمند / Role Brief پس از پذیرش معنایی MVP-B آمده بود و در اسناد اصلی هنوز NEXT مانده است. | شاد: P0 برابر Assistant+Analyst+Operator محافظت‌شده. لبه: خودمختاری بعداً. ممنوع: نقش UI اختیار اضافه کند. خانه هوشمند تا پذیرش معنایی بسته نشود. | docs/ai/01-NORTH-STAR.md; docs/ai/04-ROADMAP.md; docs/ai/00-START-HERE.md | should |
| ED-RC1-001 | excel-dev | release | پذیرش RC1: TR-1 خرید داخلی تا تسویه صفر، TR-2 فروش، MF-1 تولید با GL_BLOCKED، SYS-1 بومی‌سازی، OPS-1 مهاجرت. | شاد: دروازه MySQL. تولید هنوز NOT_DEPLOYED. CI تجاری به‌تنهایی کافی نیست. | tests/rc1/*; rc1_acceptance_gate.py; .github/workflows/rc1-mysql-php-gate.yml | must |
| ED-REL-001 | excel-dev | release | صداقت انتشار: Done بدون سطح اعتبارسنجی ممنوع. تولید/cPanel بدون GO مالک مجاز نیست. | واژگان IMPLEMENTED تا NOT_DEPLOYED. | docs/ai/00-GOVERNANCE.md; 00-START-HERE.md | must |
| ED-V1-001 | excel-dev | historical | اقلام README اول: داشبورد KPI، پیامک قاصدک، مغایرت بانکی به‌عنوان قابلیت V1. | V3 داشبورد را با تقویم عوض کرد. مغایرت بعداً BLOCKED شد. | git show ce0496c:README_FA.md vs README_FA.md V3 vs 53/21 | could |
| ED-ACC-010 | excel-dev | accounting | هسته حسابداری موجود بستر MVP بود: شرکت، سرفصل، طرف، کالا، فروش، خرید، اسناد، تراز، دفتر طرف. تکمیل کامل حقوق/دارایی/مالیات بعداً deferred یا جزئی شد. | شاد: عملیات روزمره دفتر. لبه: موارد deferred نباید جعل شوند. | docs/ai/02-domains/accounting-financial.md; ADR-015 | must |
| ES-PLT-001 | ErpSmart | platform | CRM ماژولار خودمیزبان Laravel 11 + Vue 3 با ماژول‌های nWidart. SPA از app.js ماژول‌ها بوت شود. | شاد: بوت SPA. لبه: import غایب → ۴۰۴. مجوز: Sanctum. خطا: Vite/hot. موبایل: CHANGELOG کاملاً واکنش‌گرا. | E:\Projects\ErpSmart composer.json package.json; 43caaed resources/js/app.js; HEAD imports through Builder | must |
| ES-PLT-002 | ErpSmart | platform | Vue سراسری از public/vendor/vue سرو شود نه unpkg. | شاد: بوت آفلاین. خطا: Vue is not defined. | Application::vueSrc(); docs/ai/03-adr/offline-frontend-assets.md | must |
| ES-PLT-003 | ErpSmart | platform | صفحات احرازشده در MainLayout پیچیده شوند. | شاد: داشبورد/تنظیمات. لبه: noPadding برای ۴۰۳. موبایل: ردیف اقدام. | modules/Core/resources/js/components/MainLayout.vue | must |
| ES-PLT-004 | ErpSmart | platform | فهرست ResourceTable: نمای ذخیره‌شده، جستجو، فیلتر، سفارشی ستون، اقدام گروهی، صفحه‌بندی. | خالی: No data available. جستجوی بی‌نتیجه. بارگذاری. مجوز: اقدامات از authorization. | ResourceTable.vue HEAD; Core lang table.php; CHANGELOG 1.7.0 | must |
| ES-PLT-005 | ErpSmart | platform | CRUD منبع از /api/{resource} وقتی WithResourceRoutes؛ جدول، ورود/خروج، رسانه، زباله، کلون، خط زمان. | شاد: الگوی Deal/Contact. مجوز: policy. خطا: ۴۰۳. | modules/Core/routes/api.php; entity-lifecycle.md | must |
| ES-PLT-006 | ErpSmart | platform | فیلد سفارشی، نما، داشبورد، جستجوی سراسری، برچسب، برگشت ورود، انتخاب حذف نرم. | شاد: تنظیمات فیلد برای Contact/Company/Deal/Product. | CHANGELOG 1.0.0–1.7.0; Core API | must |
| ES-PLT-007 | ErpSmart | i18n | زبان پیش‌فرض en؛ زبان‌ها از lang/ و ماژول. کاربر زبان ترجیحی دارد. | اصل HEAD نام locale فارسی را در فهرست داشت؛ بسته ترجمه fa_IR در git HEAD نبود. | E: HEAD config/app.php locale=en; HEAD modules/Core/config/locales.php fa_IR; git ls-tree HEAD lang بدون fa_IR | must |
| ES-PLT-008 | ErpSmart | i18n | استراتژی سازنده اصل: RTL سراسری اجباری نشود؛ کار آینده ممیزی‌شده. | HEAD بدون dir و بدون fa_IR در git. | docs/ai/03-architecture/builder-studio-rtl-strategy.md; HEAD app.blade.php | could |
| ES-AUTH-001 | ErpSmart | auth | ورود و بازنشانی رمز؛ ثبت‌نام/تأیید غیرفعال. | شاد: ورود. خطا: اعتبار نامعتبر. | modules/Auth/routes/web.php | must |
| ES-USR-001 | ErpSmart | users | دعوت نماینده، تیم، مدیر تیم، منطقه زمانی، پروفایل، اعلان، توکن API اگر access-api. | مجوز: دعوت/تیم برای admin. پیش‌فرض API کاربر جدید خاموش. | CHANGELOG 1.0.0; modules/Users/routes | must |
| ES-USR-002 | ErpSmart | users | نقش Spatie؛ مجوز own/all/team؛ میانبر super-admin. | شاد: نقش زیرمجموعه. خطا: ۴۰۳. لبه: Warehouse نباید own/team ثبت کند. | config/permission.php; PermissionsProvider; Gate::before | must |
| ES-USR-003 | ErpSmart | users | تنظیمات فقط ادمین: فیلد سفارشی، بارگذاری ماژول، گردش‌کار، قالب نامه، نقش، لاگ. | مجوز: middleware admin. | Core/routes/api.php middleware admin | must |
| ES-CRM-001 | ErpSmart | crm | مخاطب و شرکت CRM: CRUD، انجمن، آخرین تماس، برچسب، ورود، پیوند دامنه ایمیل. | شاد: /contacts /companies. خالی/خطا: قرارداد جدول. | CHANGELOG; Contacts routes.js | must |
| ES-CRM-002 | ErpSmart | crm | معاملات: خط لوله/مرحله، کانبان، برد/باخت، دلیل باخت، محصول billable، مبلغ منفی. | شاد: /deals و /deals/board. | CHANGELOG 1.0.0; Deals routes | must |
| ES-CRM-003 | ErpSmart | crm | فعالیت: وظیفه/تماس/جلسه، یادآور، تقویم، همگام Google/Outlook. | شاد: /activities و تقویم. لبه: فیلتر تقویم view_id را جدول اجباری می‌کند. | CHANGELOG; Activities routes | must |
| ES-CRM-004 | ErpSmart | crm | یادداشت روی منابع هسته و نظر روی خط زمان. | شاد: افزودن یادداشت/نظر. | CHANGELOG 1.0.0; Notes/Comments modules | must |
| ES-CRM-005 | ErpSmart | crm | گزارش تماس و VoIP داخل برنامه با Twilio. | مجوز: use voip. | Calls routes; CHANGELOG | should |
| ES-CRM-006 | ErpSmart | crm | فرم وب عمومی /forms/f/{uuid} برای جذب معامله/سرنخ؛ کلون فرم. | شاد: ارسال عمومی. حالت تاریک روی فرم خاموش. | WebForms routes; CHANGELOG 1.5.0 | should |
| ES-CRM-007 | ErpSmart | crm | چندبرند برای اسناد و تنظیمات. | شاد: برند برای ارسال سند لازم است. | Brands module; CHANGELOG 1.1.7–1.5.0 | should |
| ES-CRM-008 | ErpSmart | crm | ThemeStyle و Translator داخل برنامه. | ماژول‌ها در HEAD روشن. | modules_statuses.json; CHANGELOG 1.1.8 | could |
| ES-MAIL-001 | ErpSmart | mail | صندوق IMAP/Gmail/Outlook؛ شخصی در برابر مشترک؛ همگام، پاسخ، برچسب، ارسال زمان‌بندی، قالب. | مجوز: access shared inbox. | MailClient routes; CHANGELOG 1.0.0 | must |
| ES-DOC-001 | ErpSmart | documents | اسناد پیشنهاد/قرارداد: قالب، PDF، پیوند عمومی /d/{uuid}، امضا/پذیرش، ارسال زمان‌بندی. | شاد: ایجاد/ارسال/امضا. لبه: ارسال بدون برند/حساب نامه. مجوز: UUID عمومی در برابر احراز. | Documents routes; documents lang | must |
| ES-BIL-001 | ErpSmart | billable | کاتالوگ محصول، اقلام خط، مالیات، تخفیف؛ مصرف در معامله و سند. | شاد: محصول و خط. لبه: تخفیف ۱۰۰٪. | Billable routes; CHANGELOG | must |
| ES-AUT-001 | ErpSmart | automation | گردش‌کار Concord در تنظیمات: محرک/اقدام، وب‌هوک، مرحله معامله، ایجاد/تکمیل فعالیت. | شاد: تعریف گردش. لبه: activity_types خالی UI را می‌شکند. | CHANGELOG; Core workflows API | must |
| ES-INT-001 | ErpSmart | integrations | Zapier، OAuth گوگل/مایکروسافت، Pusher. | شاد: اتصال. خطا: بدون اعتبار. | CHANGELOG; Core settings | should |
| ES-WH-001 | ErpSmart | warehouse | انبار به‌عنوان منبع CRM: نام، کد، شرح، فعال. CRUD، جدول، مجوز، فیلد سفارشی، ورود/خروج، کلون، یادداشت، رسانه. | شاد: /warehouses. خالی: Create your first warehouse. مجوز: master_data_global؛ بدون view صفر ردیف. | Warehouse resource/policy/lang; HEAD 01-PROJECT-MAP | should |
| ES-WH-002 | ErpSmart | warehouse | انبار CRM موجودی نیست. مکان و حرکت کالا در نقشه اصل کار آینده بود. | نباید انبار CRM با دفتر موجودی یکی گرفته شود. | git show 43caaed:docs/ai/01-PROJECT-MAP.md; warehouse empty_state | should |
| ES-BLD-001 | ErpSmart | builder | بارگذاری/فعال ماژول از تنظیمات؛ CLI erpsmart:make-module فقط dry-run/preview؛ --write رد شود. | شاد: dry-run. ممنوع: نوشتن واقعی CLI. | ErpsmartMakeModuleCommand.php; Core modules API | should |
| ES-BLD-002 | ErpSmart | builder | استودیو سازنده فقط ادمین: پیش‌نویس JSON، فراداده فیلد/چیدمان، اعتبارسنجی، پیش‌نمایش بدون نوشتن ماژول runtime. | شاد: /builder/definitions. مجوز: admin + superAdmin. خالی: صفر تعریف. | routes/api.php; Builder routes.js; builder-studio-ui-shell.md | should |
| ES-BLD-003 | ErpSmart | builder | چرخه تعریف: بایگانی/بازگردانی/حذف فقط پیش‌نویس منتشرنشده. | ممنوع: حذف runtime. | builder-definition-lifecycle-mvp.md | should |
| ES-BLD-004 | ErpSmart | builder | زنجیره ایمنی انتشار: آمادگی، dry-run، تصویر نامزد، تأیید انسان، preflight، سابقه اجرا. تأیید ≠ انتشار. | شاد: dry-run فایل. ممنوع: انتشار بدون زنجیره. | builder-publish-execution-architecture.md; 2026-07-02 commits | should |
| ES-BLD-005 | ErpSmart | builder | نوشتن runtime محافظت‌شده؛ پیش‌فرض خاموش؛ kill-switch، پشتیبان، تأیید اپراتور. | پیش‌فرض BUILDER_RUNTIME_WRITE_ENABLED false. | config/builder.php; HEAD commit 67500e5 | could |
| ES-BLD-006 | ErpSmart | builder | اتوماسیون سازنده فقط فراداده است و گردش/ایمیل/وظیفه اجرا نمی‌کند. | شاد: ویرایش فراداده. | builder-studio-automation-metadata-editor.md | could |
| ES-BLD-007 | ErpSmart | builder | سازنده AI در اصل فقط معماری بود؛ AI می‌تواند پیش‌نویس بسازد و نباید منتشرشده ادعا کند. | MCP آینده. | ai-builder-contract.md | could |
| ES-SAAS-001 | ErpSmart | saas | ماژول SaaS: ثبت مستأجر، فرود، بسته، صفحه، کد فعال‌سازی. اسناد داخلی فعال‌سازی را ناتمام دانسته‌اند. | حاضر اما حل‌نشده. | modules/Saas; entity-lifecycle pitfalls; backlog | could |
| ES-INS-001 | ErpSmart | installer | نصب‌کننده: نیازمندی، مجوز، پایگاه، کاربر اول، پایان. نصب دوباره وقتی نصب شده مسدود. | شاد: نصب تازه. لبه: نصب‌شده به برنامه برگردد. | Installer routes; InstallController | must |
| ES-UPD-001 | ErpSmart | updater | به‌روزرسانی یک‌کلیکی، وصله، مهاجرت، کلید خرید. میان‌افزار تا پایان به‌روزرسانی برنامه را می‌بندد. | شاد: migrate. لبه: نسخه. | Updater routes; CHANGELOG 1.0.0 | must |
| ES-IMP-001 | ErpSmart | import | ورود منبع Importable با مراحل بارگذاری، نگاشت، اجرا، برگشت. خروج Exportable. | شاد: ورود مخاطب/معامله/انبار/محصول/فعالیت. | ImportController; ContactsIndex import menu | must |
| ES-NOT-001 | ErpSmart | notifications | اعلان نامه/پایگاه/پخش؛ تنظیمات اعلان کاربر؛ /notifications. | شاد: فهرست اعلان. | NotificationController; Core routes | should |
| ES-DSH-001 | ErpSmart | dashboards | داشبورد و کارت‌های بینش Core. | شاد: /dashboard. ویرایش کارت. | DashboardController; dashboards routes | must |
| ES-ACT-001 | ErpSmart | actions | اجرای اقدام منبع از POST /{resource}/actions/{action}/run شامل حذف/کلون گروهی. | شاد: اقدام ردیف. | modules/Core/routes/api.php | must |
| ES-FLT-001 | ErpSmart | filters | قواعد فیلتر منبع و فیلترهای غنی Contact. | شاد: فیلتر فهرست. | Resource filters(); Contact filters | must |
| ES-VEW-001 | ErpSmart | views | نمای ذخیره‌شده DataView و /api/views. | شاد: ذخیره نما و ماندن آخرین فیلتر. | DataView model; CHANGELOG keep last saved filter | must |

## قیود یکپارچه‌سازی (الزام اصلی هیچ‌کدام از دو محصول نیستند)

این موارد از دستور اجرایی ادغام آمده‌اند و در ۰۴/۰۵ استفاده می‌شوند:

- UNIFY-001: پوسته/احراز/نقش/منو/Builder مال ErpSmart؛ دامنه و SoR مال excel-dev؛ بدون dual-write و بدون CRUD سازنده برای دفتر و موجودی.
- UNIFY-002: تأیید پیشنهاد و اجرا دو انتقال جدا.
- UNIFY-003: نگاشت صریح کاربر؛ بدون fallback اولین شرکت؛ boot درخواست seed نکند.
- UNIFY-004: فارسی RTL روی دامنه excel2؛ استقرار cPanel تا دسترسی fail-closed.

## یافته‌های فرآیندی excel-dev که الزام محصول نیستند

- `docs/ai/00-START-HERE.md`، `02-CURRENT-STATE.md` و `04-ROADMAP.md` هنوز با v10.10.x / سپتامبر ۲۰۲۶ شروع می‌شوند، در حالی که `main` در `f78bae5` RC1 و agentic-next را دارد.
- `07-DECISION-LOG.md` از ADR-021 به ADR-023 می‌پرد؛ ADR-022 در لاگ نیست.
- ریشه `README.md` و `CHANGELOG.md` ندارد. فقط `README_FA.md` هست و نوار V3 را نشان می‌دهد در حالی که `index.php` منوی بزرگ‌تری دارد.
- `tests/staging_uat/playwright.config.ts` نیست؛ فقط `playwright.config.example.ts`.
- `company-isolation.spec.ts` فقط وضعیت کمتر از ۵۰۰ را روی cockpit ریشه چک می‌کند و شاهد ایزولاسیون شرکت نیست.
- الزامات UX نسخه V3 (تقویم، شرکت، پرتال، برنامه) آزمون اختصاصی ندارند.

## یافته‌های فرآیندی ErpSmart که الزام محصول نیستند

- هویت commitشده هنوز Concord CRM است: `composer.json` نام `concordcrm/app`، پیش‌فرض `APP_NAME` برابر `Concord CRM`. این هویت محصول جداگانه نیست.
- `CHANGELOG.md` تاریخچه محصول Concord 1.7.0 است، نه ۵۰ commit مخزن ErpSmart.
- اسناد دامنه Contacts/Deals/Mail و مشابه غالباً نقشه فایل‌اند، نه معیار پذیرش. رفتار از CHANGELOG و مسیرها استخراج شد.
- `01-PROJECT-MAP.md` و `warehouse.md` در HEAD به یادداشت کوتاه ویرایش درون‌خطی تقلیل یافته‌اند. فهرست قابلیت انبار از commit ریشه `43caaed` بازیابی شد.
- `INDEX.yml` انبار را با aliasهای `inventory`/`stock` برچسب زده؛ این شاهد دفتر موجودی نیست.
- Builder در HEAD فایل `module.json` ندارد و در `modules_statuses.json` نیست؛ از Vite بار می‌شود.
- درخت کاری E: روی `fix/rtl-persian-foundation` کثیف است (`fa_IR`، RTL، AiBridge). آن کار الزام اصل HEAD نیست.
- ماژول‌های بومی Accounting/Inventory/Sales و بقیه فقط در درخت یکپارچه `erpsmart/` هستند و الزام اصل ErpSmart نیستند.
- `HEAD` `locales.php` نام `fa_IR` را دارد، ولی بسته ترجمه `lang/fa_IR` در git HEAD نیست. `FORCE_RTL` و `rtl.css` مال درخت کثیف E: است، نه HEAD.
- ماتریس merge `G-FA-LANG DONE` فقط کامل بودن ترجمه محلی را ادعا می‌کند و پیش‌فرض محصول فارسی نیست. `G-RTL` خودش PARTIAL است.
- مقایسه هش با درخت کاری کثیف E: اصل نیست. `ResourceTable.vue` و `AsyncTable.vue` یکپارچه با درخت کاری E: یکی‌اند و با HEAD `67500e5` فرق دارند. PHP ماژول‌های CRM نسبت به HEAD غالباً یکی است؛ استثنا: سه فایل locale در Users و `DealPresentationCard.php` که pipeline را nullable کرده است.
- HEAD بیست ماژول nWidart در `modules_statuses.json` دارد. درخت یکپارچه ۳۳ ماژول روشن دارد. عدد ۲۲ یا ۳۴ برای وضعیت ماژول‌ها شاهد نیست.

## یافته‌های فرآیندی میان‌برشی که الزام تازه نیستند

- `.cpanel.yml` همچنان fail-closed و غیرمستقرکننده است. پنج workflow اصل excel-dev حفظ شده؛ پس از P07 دروازه غیرمستقرکننده `shell-scope-gate.yml` برای نگاشت، scope، ثبت و فرم اضافه شد.
- `tests/test_iran_localization_rc1.py` اگر تصویر Docker `erpsmart-o2c-php:8.2` نباشد `SkipTest` می‌دهد. دروازه تجاری روی skip شکست نمی‌خورد.
- ریشه `Tenant::boot` هنوز در صورت نبود workspace نشست، اولین workspace فعال را برمی‌دارد. این fallback خود اصل excel-dev است و نباید با انتخاب اولین شرکت روی مسیر پوسته یکی گرفته شود.
- پروفایل کسب‌وکار پنج کد دارد: trading، manufacturing، retail، service، hybrid. برچسب service «خدماتی / پیمانکاری» است. کد جداگانه contracting در `BusinessProfileDomain::PROFILES` نیست.

## پیشنهادهایی که هیچ‌کدام از دو محصول نداشتند

- SSO یکپارچه دو صفحه هویت
- نمای ممیزی واحد
- همگام‌سازی دوطرفه مخاطب CRM با طرف‌حساب، یا محصول Billable با کالای انبار
- ماتریس RTL روی Firefox
- ورود CSV برای منابع SoR

نسخه ماشینی: `01-ORIGINAL-REQUIREMENTS.json`.
