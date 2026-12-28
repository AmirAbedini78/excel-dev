# Native ErpSmart modules for excel-dev capabilities

**Branch:** `feature/erpsmart-excel2-unify`  
**Status:** `ERPSMART_NATIVE_PARTIAL`. Root PHP domains remain the system of record.

## Ownership — do not sync these pairs

| excel-dev SoR | ErpSmart CRM | Rule |
|---|---|---|
| `acc_parties` / Resource `parties` | Contacts + Companies | جدا. همگام‌سازی دوطرفه نیست. |
| `acc_items` / Resource `items` | Billable `products` | جدا. کالای حسابداری محصول قابل‌صورتحساب CRM نیست. |
| `acc_warehouses` / Resource `acc-warehouses` | Warehouse `warehouses` | جدا. موجودی از `InventoryDomain` خوانده می‌شود. |

## Scaffold / custom fields / Builder — decision with file evidence

ErpSmart ستون سفارشی را این‌طور اضافه می‌کند:

1. Resource باید `Modules\Core\Contracts\Resources\AcceptsCustomFields` باشد و `$fieldsCustomizable = true`. فهرست تنظیمات در `erpsmart/modules/Core/app/Providers/CoreServiceProvider.php` فقط Resourceهای `$fieldsCustomizable` را نشان می‌دهد.
2. UI رسمی `/settings/fields/{resourceName}` است (`SettingsFields`). ماژول UI موازی ساخته نشد.
3. `CustomFieldService::createColumn()` ستون فیزیکی را روی جدول مدل Resource اضافه می‌کند. پیش از این همیشه `Schema::` اتصال پیش‌فرض Laravel CRM را عوض می‌کرد (`erpsmart/modules/Core/app/Fields/CustomFieldService.php`).
4. مدل‌های SoR روی اتصال `exceldev` هستند (`erpsmart/modules/AiBridge/app/Support/SorModel.php` و `erpsmart/config/database.php`).
5. تصمیم این برش: مسیر ErpSmart برای SoR درست است اگر ALTER اتصال مدل را دنبال کند. `CustomFieldSchemaTarget` اتصال را از مدل می‌خواند، جداول `acc_` / `erp_` / `ai_` را روی `exceldev` مجاز می‌کند، و ALTER جداول CRM (`contacts`, `products`, `warehouses`, …) را روی `exceldev` رد می‌کند. جداول SoR روی اتصال CRM هم رد می‌شوند.
6. اعتبارسنجی وجود ستون در `CustomFieldRequest` نیز همان اتصال مدل را می‌خواند.
7. فیلد کسب‌وکاری از قبل در Resource fields همان دامنه است. ستون سفارشی فقط ویژگی اضافه است، نه UI تنظیمات موازی.
8. Builder تعریف JSON نسخه‌دار است. CRUD عمومی Builder روی GL/موجودی/صندوق نوشته نمی‌شود. Policyهای SoR مقدار `create`/`update`/`delete` را false می‌گذارند و `SorModel` نوشتن Eloquent را 403 می‌کند. افزودن ستون سفارشی تغییر اسکیما است، نه ثبت سند.
9. تراز آزمایشی و وضعیت موجودی جدول فیزیکی جدا نیستند (`acc_accounts` / `acc_items`)؛ سفارشی‌سازی فیلد روی `chart-accounts` و `items` است تا ALTER تکراری رخ ندهد.

الگوی Warehouse برای فهرست: `module.json` + `ModuleServiceProvider::$resources` + Resource/Table/Policy/Menu + Vue `MainLayout` + `ResourceTable`.

صفحات فهرست SoR از `SorResourceIndex` (`MainLayout` + `ResourceTable`) استفاده می‌کنند. ایجاد/ویرایش اسکفولد خاموش است چون نوشتن دامنه فقط از پیشنهاد → تأیید → اجرا مجاز است.

## Native surfaces

| Module | Resource / page | Read path | Write path |
|---|---|---|---|
| MasterData | `/parties`, `/items`, `/item-groups`, `/acc-units`, `/cost-centers`, `/acc-projects` | Eloquent روی `exceldev`؛ طرف‌حساب/کالا با `MasterDataDomain` | فقط پیشنهاد → تأیید → اجرا |
| Assistant | `/assistant`, `/ai-proposals` | کاتالوگ و چت؛ جدول پیشنهاد | `ShellProposalWorkflow`؛ اجرا فقط اطلاعات پایه |
| Accounting | `/trial-balance-lines`, `/chart-accounts`, `/vouchers`, `/voucher-lines` | تراز دامنه؛ سرفصل/سند/سطر دفتر | بسته |
| Inventory | `/acc-warehouses`, `/inventory-positions`, `/inventory-docs`, `/stock-movements`, `/inventory-receipts`, `/inventory-reservations` | جداول انبار عملیاتی | بسته |
| Sales | `/sales-docs`, `/sales-deliveries`, `/ar-receipts` | اسناد فروش، حواله، دریافت مطالبات | بسته |
| Purchasing | `/purchase-docs`, `/purchase-lines`, `/vendor-bills`, `/ap-payments` | خرید، سطر، صورتحساب P2P، پرداخت بدهی | بسته |
| Treasury | `/cash-accounts`, `/acc-checks`, `/cash-transactions` | خزانه و گردش | بسته |

Company scope: `ShellActorMap` + `ShellCompanyBar`. بدون نگاشت، جدول خالی است. سطرهای بدون `company_id` از سند والد محدوده می‌گیرند (`ShellCompanyScope::constrainViaParent` و `SorReadResource::constrainSorQuery`). `SorResourceIndex` جدول را فقط پس از persist محدوده شرکت mount می‌کند تا درخواست بدون نگاشت لغو نشود.

## Verification this slice

- Docker mount: `C:/Projects/excel-dev` → `/opt/excel-dev`؛ nginx سند `erpsmart` روی `127.0.0.1:8088`.
- `tests/php_sor_custom_field_schema_test.php`: PASS. ستون `cf_sor_probe` روی `exceldev.acc_parties` اضافه و حذف شد؛ `contacts`/`warehouses` CRM دست نخورد.
- `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test`: `dir=rtl`؛ فهرست/جزئیات طرف‌حساب، کالا، واحد، سرفصل، تراز، انبار، موجودی، فروش، خزانه، چک؛ وضعیت خالی خرید/انبار/فروش/دفتر؛ `/ai-proposals/1` دکمه‌های تأیید/رد؛ `/settings/fields/parties`؛ `/excel/master` → `/parties`؛ `/operations/master` → `/parties`؛ `/operations/snapshot` شمارش ریشه را نشان داد.
- افزودن ستون SoR از مسیر ErpSmart SettingsFields کار می‌کند. نوشتن رکورد GL/موجودی/صندوق همچنان بسته است.

## Sidecar

منوی کناری به `/excel/*` اشاره نمی‌کند. `/excel/:section?` فقط سازگاری است و به مسیر بومی redirect می‌شود. `/operations/snapshot` و `/operations/capabilities` هنوز خلاصه ریشه را نشان می‌دهند. `/operations/master|trial|proposals` به صفحه بومی می‌روند. کار جدید صفحه `/excel` اضافه نمی‌کند. `/settings/ai` و کشوی چت MainLayout می‌مانند.
