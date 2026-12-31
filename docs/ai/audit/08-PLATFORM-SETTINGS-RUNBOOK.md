# ۰۸ — Runbook تنظیمات پلتفرم: ریشه excel-dev در برابر پوسته ErpSmart

**برش:** P21  
**نیازمندی‌ها:** ED-PLT-004، ED-PLT-007  
**تصمیم اعمال‌شده:** پیش‌فرض **Q16** از `04-QUESTIONS.md` (مالک هنوز پاسخ نداده است)

- **ورود روزانه محصول یکپارچه** فقط از **احراز هویت ErpSmart (پوسته، `http://127.0.0.1:8088/login`)** است.
- **ورود/ثبت Google OAuth ریشه** و **تنظیمات SMTP / قاصدک / Google OAuth زیرساخت** تا درخواست صریح مالک برای انتقال، **فقط روی PHP ریشه** (`index.php`) قابل ویرایش‌اند — نه در تنظیمات پوسته.
- پورت **۸۰۸۸** document root لاراول **`erpsmart/public`** است؛ **`index.php` ریشه را سرو نمی‌کند**.

این سند راهنمای اپراتور و پشتیبانی است؛ نیاز به `git push` یا apply cPanel ندارد.

---

## ۱. دو سطح تنظیمات — خلاصه

| موضوع | ریشه excel-dev (`index.php`) | پوسته ErpSmart (`/settings` روی ۸۰۸۸) |
|--------|------------------------------|----------------------------------------|
| **ورود اپراتور محصول یکپارچه** | UI قدیمی؛ **مسیر روزانه محصول نیست** (پیش‌فرض Q1) | **`/login`** — ایمیل/رمز ErpSmart (ماژول Auth) |
| **ورود/ثبت با Google (excel-dev)** | `index.php?page=google_start` و callback ریشه | **پیاده‌سازی نشده و عمداً بازسازی نمی‌شود** در این برش |
| **Google OAuth / Client Secret زیرساخت** | `index.php?page=settings` (بخش Google OAuth) | **نیست** — فرم `/settings/integrations/google` **جای دیگری است** (بخش ۳) |
| **SMTP / پیامک قاصدک پلتفرم** | `index.php?page=settings` | **نیست** — MailClient حساب IMAP/SMTP جدا است (بخش ۴) |
| **TTL کش، API داخلی، مهاجرت، cron** | `index.php?page=settings` | ابزارهای سیستمی محدود پوسته (مثلاً `/settings/tools`) **جایگزین migrate_v2 ریشه نیستند** |
| **مجوز ویرایش** | `settings.manage` **و** `is_platform_admin` (مدیر کل پلتفرم workspace ریشه) | مدیر ErpSmart (`settings.manage` / super_admin Spatie) — **معادل مدیر کل پلتفرم ریشه نیست** |

**قانون Q16 (پیش‌فرض):** تا مالک انتقال به پوسته را نخواهد، **ریشه تنها سطح** برای ورود Google excel-dev و SMTP/Ghasedak/OAuth زیرساخت است. پوسته با اعلان در `/settings` به این runbook ارجاع می‌دهد و **ادعای ویرایش رازهای ریشه نمی‌کند**.

---

## ۲. ED-PLT-004 — هویت و ورود Google ریشه

### ۲.۱ ورود محصول یکپارچه (مسیر صحیح اپراتور)

1. مرورگر → **`http://127.0.0.1:8088/login`**
2. ایمیل و رمز کاربر **ErpSmart** (جدول `users` لاراول).
3. پس از ورود، برای داده دفتر (SoR) همچنان **نگاشت صریح** در `/settings/shell-mapping` لازم است — runbook **`07-IDENTITY-RUNBOOK.md`**.

**این برش OAuth Google را به `/login` پوسته اضافه نمی‌کند.** دلیل: دو جریان OAuth جدا (ریشه در مقابل CRM) و ریسک اختلاط secret/redirect.

### ۲.۲ ورود Google excel-dev (فقط ریشه)

| مورد | مسیر / رفتار |
|------|----------------|
| شروع OAuth | **`index.php?page=google_start`** (روی hostی که document root **ریشه مخزن** است، نه ۸۰۸۸) |
| ذخیره Client ID / Secret / Redirect | **`index.php?page=settings`** → بخش «Google OAuth» |
| مجوز | کاربر ریشه با **`settings.manage`** و **`Tenant::isPlatformAdmin()`**؛ غیرمجاز → ۴۰۳ «تنظیمات زیرساخت فقط برای مدیر کل پلتفرم…» |
| خروج | جریان logout ریشه با CSRF (اصل excel-dev) |

**تفکیت با پوسته:** صفحه **`/settings/integrations/google`** مربوط به **یکپارچه‌سازی Google Workspace / Gmail CRM** ErpSmart است (`redirectUri` → `{appUrl}/google/callback` روی ۸۰۸۸). این **همان** Client ID/Secret ورود `google_start` ریشه **نیست** مگر عمداً در Google Console دو OAuth Client جدا بسازید.

### ۲.۳ حالت خالی و خطا (صداقت)

| وضعیت | ریشه | پوسته ۸۰۸۸ |
|--------|------|-------------|
| اعتبار نامعتبر ورود | همان صفحه ورود ریشه با خطای فارسی | `/login` با خطای Auth |
| مهمان به تنظیمات | — | `/settings` بدون نقش مدیر → **۴۰۳** |
| انتظار OAuth روی پوسته | — | **وجود ندارد** — اپراتور را به این runbook و ریشه ارجاع دهید |

---

## ۳. Google در پوسته — `/settings/integrations/google`

**هدف ErpSmart:** اتصال Gmail/تقویم (MailClient، همگام‌سازی CRM)، نه جایگزینی ورود excel-dev.

- **Redirect نمونه:** `http://127.0.0.1:8088/google/callback`
- **ذخیره:** تنظیمات اپلیکیشن ErpSmart (نه جدول `settings` ریشه با `setting_set` برای `google_client_secret` پلتفرم).
- **اپراتور نباید فرض کند** پر کردن این فرم، دکمه «ورود با گوگل» روی `index.php` login را فعال می‌کند.

اعلان فارسی در UI پوسته: متن «تنظیمات Google این صفحه برای یکپارچه‌سازی CRM/Gmail پوسته است، نه ورود Google ریشه excel-dev».

---

## ۴. ED-PLT-007 — SMTP، قاصدک و زیرساخت ریشه

### ۴.۱ فقط روی `index.php?page=settings`

موارد زیر در فرم **`render_settings()`** ریشه هستند:

- **Gmail SMTP:** host، port، encryption، username، password (password فقط اگر فیلد پر شود عوض می‌شود)
- **Ghasedak:** API key (محرمانه)، line number، شماره‌های اعلان SMS
- **Google OAuth** زیرساخت (بخش ۲)
- **cache_ttl_seconds**، **edge_service**، **api_enabled**
- **اجرای مایگریشن** و راهنمای **cron.php**

**مجوز ذخیره:** `handle_save_settings()` → `settings.manage` + **platform admin**.

**رازها در git نیستند:** `smtp_password`، `ghasedak_api_key`، `google_client_secret` فقط در DB/محیط زنده؛ این runbook مقدار نمونه ذخیره نمی‌کند.

### ۴.۲ پوسته — ایمیل CRM (جای دیگر)

| قابلیت | مسیر تقریبی | تفاوت با ریشه |
|--------|-------------|----------------|
| حساب ایمیل IMAP/SMTP کاربر/سیستم | MailClient → حساب‌های ایمیل / `/settings` مرتبط با Mail | برای **ارسال/دریافت CRM**؛ نه Ghasedak انبوه ریشه |
| قالب‌های mailable | `/settings/mailable-templates` | قالب‌های ErpSmart؛ نه `mail_from_name` ریشه |

**اپراتور:** مشکل «پیامک قاصدک اعلان excel-dev» → ریشه settings. مشکل «صندوق ورودی Deals» → MailClient پوسته.

---

## ۵. معماری URL — چرا ۸۰۸۸ کافی نیست

```
محیط توسعه یکپارچه (نمونه)
├── http://127.0.0.1:8088/          → erpsmart/public (Laravel) — محصول روزانه
└── index.php ریشه مخزن           → روی همان پورت سرو نمی‌شود مگر document root جدا تنظیم شود
```

- APIهای قدیمی (`api.php`، `accounting_api.php`، `mcp_api.php`) و UI ریشه با **document root ریشه** یا استقرار P19 روی میزبان (منتظر Q14) دسترسی دارند — نه با فرض «همه چیز زیر ۸۰۸۸».
- **MCP:** پیش‌فرض خاموش (`mcp_api.php` → `enabled:false`).
- **`.cpanel.yml`:** عمداً non-deploying.

---

## ۶. گام‌های اپراتور

### ۶.۱ تنظیم SMTP یا قاصدک اعلان‌های excel-dev

1. دسترسی به **UI ریشه** با کاربر **platform admin** workspace ریشه.
2. باز کردن **`index.php?page=settings`**.
3. ذخیره؛ رمزها خالی = بدون تغییر.
4. در پوسته **انتظار فیلد موازی نداشته باشید.**

### ۶.۲ فعال‌سازی ورود Google excel-dev

1. همان صفحه settings ریشه → Google OAuth.
2. Redirect URI هم‌خوان با **`base_url('index.php?page=google_callback')`**.
3. آزمون از **`index.php?page=google_start`** — نه از `/login` پوسته.

### ۶.۳ یکپارچه‌سازی Gmail CRM

1. ورود ادمین به **`http://127.0.0.1:8088`**.
2. **`/settings/integrations/google`** — Client جدا در Google Console در صورت نیاز.
3. runbook **`07-IDENTITY-RUNBOOK.md`** را برای دسترسی SoR جدا بخوانید.

### ۶.۴ کاربر تنظیمات پوسته را باز کرده و SMTP ریشه می‌خواهد

- اعلان زرد در **`/settings`** و **`/settings/general`** و **`/settings/integrations/google`** را بخوانید.
- این runbook: **`docs/ai/audit/08-PLATFORM-SETTINGS-RUNBOOK.md`** (مخزن؛ از ۸۰۸۸ به‌صورت خودکار سرو نمی‌شود).

---

## ۷. آنچه عمداً انجام ندهید

- کپی `smtp_password` / `ghasedak_api_key` / `google_client_secret` ریشه به `.env` پوسته یا docs.
- بازسازی `google_start` داخل Laravel Auth بدون تصمیم مالک.
- ادعای اینکه `/settings/integrations/google` همان OAuth ورود excel-dev است.
- قرار دادن secret در git یا در UI پوسته با ادعای «تنظیمات پلتفرم کامل».
- seed-on-boot یا تغییر fixture مرجع (**C-100/S-200**، **SKU-1**، **WH-1**، **INV-1**، **BNK-1**، **CHK-100**، **1101/4101**) برای «آسان کردن» تنظیمات.

---

## ۸. شواهد و آزمون

| آزمون | اثبات |
|--------|--------|
| `tests/php_platform_settings_runbook_test.php` | وجود این runbook؛ بیان root-only؛ ارجاع UI پوسته به `08-PLATFORM-SETTINGS-RUNBOOK.md` |
| `tests/php_shell_identity_saas_test.php` | ورود/هویت محصول از پوسته (مکمل) |

مرورگر (ادمین ErpSmart): `/settings` یا `/settings/general` → اعلان فارسی مرز ریشه/پوسته؛ `/settings/integrations/google` → توضیح CRM Google در برابر OAuth ریشه؛ `/login` بدون دکمه Google ریشه.

---

## ۹. مرجع تصمیم

- **Q16 (پیش‌فرض اعمال‌شده):** Auth پوسته مسیر ورود؛ OAuth/SMTP/Ghasedak ریشه تا درخواست انتقال فقط روی `index.php`؛ runbook اجباری.
- **Q1:** UI روزانه پوسته؛ ریشه سازگاری و API.
- **Q8 / P22:** نگاشت هویت — `07-IDENTITY-RUNBOOK.md`.
- برای «انتقال کامل تنظیمات پلتفرم به `/settings`» → پاسخ صریح مالک به Q16 لازم است.

---

*آخرین به‌روزرسانی: P21 — branch `feature/erpsmart-excel2-unify`.*