# Native ErpSmart modules for excel-dev capabilities

**Branch:** `feature/erpsmart-excel2-unify`  
**Status:** native Resource/Page slice. Root PHP domains remain the system of record.

## Ownership — do not sync these pairs

| excel-dev SoR | ErpSmart CRM | Rule |
|---|---|---|
| `acc_parties` / Resource `parties` | Contacts + Companies | جدا. همگام‌سازی دوطرفه نیست. |
| `acc_items` / Resource `items` | Billable `products` | جدا. کالای حسابداری محصول قابل‌صورتحساب CRM نیست. |
| `acc_warehouses` / Resource `acc-warehouses` | Warehouse `warehouses` | جدا. موجودی از `InventoryDomain` خوانده می‌شود. |

## Native surfaces

| Module | Resource / page | Read path | Write path |
|---|---|---|---|
| MasterData | `/parties`, `/items` | Eloquent روی اتصال `exceldev` + `MasterDataDomain::browse*` / `find*` | فقط پیشنهاد → تأیید → اجرا |
| Assistant | `/assistant`, `/ai-proposals` | کاتالوگ و چت درون‌فرایندی؛ جدول پیشنهاد | `ShellProposalWorkflow`؛ اجرا فقط اطلاعات پایه |
| Accounting | `/trial-balance-lines` | `trial_balance` | بسته |
| Inventory | `/acc-warehouses`, `/inventory-positions` | `inventory_position` برای مقدار | بسته |
| Sales | `/sales-docs` | `acc_sales_docs` با محدوده شرکت | بسته |
| Treasury | `/cash-accounts`, `/acc-checks` | جداول خزانه | بسته |

Company scope: `ShellActorMap` + انتخاب شرکت در `ShellCompanyBar`. بدون نگاشت، جدول خالی است.

## Scaffold / custom fields / Builder

ErpSmart ستون سفارشی را این‌طور اضافه می‌کند:

1. Resource باید `AcceptsCustomFields` باشد و `$fieldsCustomizable` روشن باشد.
2. UI رسمی `/settings/fields/{resourceName}` است (`SettingsFields.vue`). ماژول UI موازی نمی‌سازد.
3. مقدار بیشتر فیلدها ستون فیزیکی روی جدول همان Resource است؛ متادیتا در جداول Core می‌ماند.
4. Builder تعریف JSON نسخه‌دار است. انتشار، ماژول/Resource واقعی می‌سازد. GL/موجودی/صندوق با CRUD عمومی Builder نوشته نمی‌شوند.

الگوی Warehouse برای فهرست: `module.json` + `ModuleServiceProvider::$resources` + Resource/Table/Policy/Menu + Vue `MainLayout` + `ResourceTable`.

Resourceهای SoR روی اتصال `exceldev` هستند. Core custom fields اسکیما را روی اتصال پیش‌فرض Laravel عوض می‌کند. برای جلوگیری از ALTER جعلی روی جداول CRM، این Resourceها `AcceptsCustomFields` نیستند و `$fieldsCustomizable = false` است. ستون جدید SoR فقط از `AccountingSchema` / دامنه ریشه اضافه می‌شود.

صفحات فهرست از `MainLayout` + `ResourceTable` استفاده می‌کنند، مطابق `WarehousesIndex.vue`. ایجاد/ویرایش اسکفولد برای این برش خاموش است چون نوشتن فقط از پیشنهاد → تأیید → اجرا و سرویس دامنه مجاز است.

مقادیر تراز و موجودی ستون فیزیکی نیستند. جدول آن‌ها را با stub انتخاب می‌کند و accessor مدل مقدار دامنه را نشان می‌دهد.

## Sidecar

منوی کناری دیگر به `/excel/*` اشاره نمی‌کند. مسیر Vue `/excel/:section?` فقط عقب‌نشینی است. کار جدید صفحه `/excel` اضافه نمی‌کند.
