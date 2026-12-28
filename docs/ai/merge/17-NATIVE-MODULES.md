# Native ErpSmart modules for excel-dev capabilities

**Branch:** `feature/erpsmart-excel2-unify`  
**Status:** `ERPSMART_NATIVE_PARTIAL`. Root PHP domains remain the system of record.

## Ownership — do not sync these pairs

| excel-dev SoR | ErpSmart CRM | Rule |
|---|---|---|
| `acc_parties` / Resource `parties` | Contacts + Companies | جدا. همگام‌سازی دوطرفه نیست. |
| `acc_items` / Resource `items` | Billable `products` | جدا. کالای حسابداری محصول قابل‌صورتحساب CRM نیست. |
| `acc_warehouses` / Resource `acc-warehouses` | Warehouse `warehouses` | جدا. موجودی از `InventoryDomain` خوانده می‌شود. |
| `crm_opportunities` / Resource `crm-opportunities` | Deals `deals` | جدا. فرصت excel-dev به `acc_parties` وصل است و در Deals کپی نمی‌شود. |
| `crm_party_contacts` / Resource `crm-party-contacts` | Contacts `contacts` | جدا. مخاطب طرف‌حساب excel-dev فقط خواندنی است. |
| `crm_activities` / Resource `crm-activities` | Activities `activities` | جدا. فعالیت طرف‌حساب excel-dev فقط خواندنی است. |
| `acc_company_profiles` / Resource `company-profiles` | Companies `companies` | جدا. پروفایل مالیاتی شرکت عملیاتی است؛ کلیدهای سامانه مؤدیان پنهان‌اند. |
| دفترچه تلفن، نوت و لایبرری ریشه | Contacts, Notes, Documents | مالک ErpSmart است و ماژول تکراری ساخته نشد. |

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
| MasterData (افزوده) | `/fiscal-years`, `/company-profiles` | `acc_fiscal_years`، `acc_company_profiles` | بسته |
| Accounting (افزوده) | `/employees`, `/payroll-runs`, `/payroll-lines`, `/fixed-assets`, `/asset-events`, `/period-closes`, `/tax-submissions` | `AccountingExtendedSchema`؛ payload مالیاتی و شناسه/شبای کارمند پنهان | بسته |
| Accounting reports | `/costing-reports`, `/bi-reports` | `CostingAccountingDomain`، `BusinessIntelligenceDomain` | بسته |
| Production | `/manufacturing`, `/acc-boms`, `/acc-bom-lines`, `/acc-production-orders`, `/production-boms`, `/production-bom-lines`, `/production-plans`, `/mf-production-orders`, `/mf-order-bom-snapshots`, `/mf-material-issues`, `/mf-material-issue-lines`, `/mf-fg-receipts`, `/mf-qc-events`, `/mf-scrap-events`, `/mf-work-ops` | جداول `acc_*` صنعتی و `erp_production_*`/`erp_mf_*`؛ `ProductionDomain`، `ManufacturingExecutionDomain` | بسته |
| Trade | `/trading`, `/trade-cases`, `/trade-shipments`, `/trade-costs`, `/trade-milestones` | `TradeDomain` و جداول `acc_trade_*` | بسته |
| Workflow | `/workflow-studio`, `/workflow-definitions`, `/workflow-steps`, `/workflow-cases`, `/workflow-events` | `WorkflowDomain` | بسته؛ چرخه جدا از پیشنهاد و انتشار Builder |
| PartyCrm | `/crm-opportunities`, `/crm-party-contacts`, `/crm-activities` | `crm_*` excel-dev؛ فیلد سفارشی خاموش | بسته |
| Purchasing (افزوده) | `/p2p-match`, `/vendor-bill-lines` | `PurchaseMatchingDomain::orders/preview/bills` | بسته |
| Document lines | `/sales-lines`, `/sales-delivery-lines`, `/inventory-lines`, `/inventory-receipt-lines` | سطرها روی جزئیات سند والد با `?parent_id=` | بسته |
| Assistant (افزوده) | `/ai-conversations`, `/ai-jobs`, `/ai-rag-sources` | فراداده `ai_*`؛ گفتگو و کار فقط برای کاربر نگاشت‌شده؛ متن prompt/نتیجه پنهان | بسته؛ چت فقط از `/assistant` و قرارداد `host_api/remote_worker/auto` |

### Domain report pages

`GET /api/aibridge/surfaces/{p2p|costing|bi|workflows|production|trade}` از `DomainSurfaceReader` استفاده می‌کند. فقط ستون‌های مجاز برمی‌گردند و `DomainSurface.vue` آن‌ها را داخل `MainLayout` نشان می‌دهد. توابعی که هنگام خواندن می‌نویسند (`PurchaseMatchingDomain::companyPolicy`، `isGoodsMatchEnforced`، `CostingAccountingDomain::wipFgGlPolicy`) فراخوانی نمی‌شوند.

مدل‌های جدید علاوه بر مجوز Spatie، مجوز نقش excel-dev کاربر نگاشت‌شده را هم لازم دارند (`SorModel::$rootPermission`). حقوق و کارکنان به `accounting.payroll.view` و دارایی ثابت به `accounting.assets.view` وابسته‌اند.

Company scope: `ShellActorMap` + `ShellCompanyBar`. بدون نگاشت، جدول خالی است. سطرهای بدون `company_id` از سند والد محدوده می‌گیرند (`ShellCompanyScope::constrainViaParent` و `SorReadResource::constrainSorQuery`). `SorResourceIndex` جدول را فقط پس از persist محدوده شرکت mount می‌کند تا درخواست بدون نگاشت لغو نشود.

## Verification this slice

- Docker mount: `C:/Projects/excel-dev` → `/opt/excel-dev`؛ nginx سند `erpsmart` روی `127.0.0.1:8088`.
- `tests/php_sor_custom_field_schema_test.php`: PASS. ستون `cf_sor_probe` روی `exceldev.acc_parties` اضافه و حذف شد؛ `contacts`/`warehouses` CRM دست نخورد.
- `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test`: `dir=rtl`؛ فهرست/جزئیات طرف‌حساب، کالا، واحد، سرفصل، تراز، انبار، موجودی، فروش، خزانه، چک؛ وضعیت خالی خرید/انبار/فروش/دفتر؛ `/ai-proposals/1` دکمه‌های تأیید/رد؛ `/settings/fields/parties`؛ `/excel/master` → `/parties`؛ `/operations/master` → `/parties`؛ `/operations/snapshot` شمارش ریشه را نشان داد.
- افزودن ستون SoR از مسیر ErpSmart SettingsFields کار می‌کند. نوشتن رکورد GL/موجودی/صندوق همچنان بسته است.

## Verification of the remaining-domain slice

- `tests/php_native_remaining_domains_test.php`: PASS. Every SoR resource has an exceldev table, is empty for an unmapped actor, keeps write policies closed, and has fa_IR labels. All six domain surfaces return read-only reports; an unmapped actor is refused.
- `tests/php_sor_custom_field_schema_test.php` and `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` in `erpsmart`: موفق.
- مرورگر: همه صفحات بررسی‌شده `dir=rtl` بودند. حالت خالی و پر برای گزارش‌های دامنه، فهرست‌ها و جزئیات همراه سطرهای فرزند دیده شد. `/excel/production` → `/manufacturing`، `/excel/p2p` → `/p2p-match`، `/excel/master` → `/parties`.
- داده نمونه فقط با فرمان صریح محلی `SHELL_LOCAL_FIXTURE=1 php tools/local_native_domain_fixture.php add|remove <erpsmart_user_id>` ساخته یا حذف می‌شود. این فرمان هنگام درخواست اجرا نمی‌شود و سند دفتر، حرکت موجودی یا گردش خزانه نمی‌نویسد.
- `BusinessIntelligenceDomain::shipmentCommitmentImpact` خطای SQL حالت `ONLY_FULL_GROUP_BY` را با `GROUP BY` رفع کرد.

## Sidecar

منوی کناری به `/excel/*` اشاره نمی‌کند. `/excel/:section?` فقط سازگاری است و به مسیر بومی redirect می‌شود. `/operations/snapshot` و `/operations/capabilities` هنوز خلاصه ریشه را نشان می‌دهند. `/operations/master|trial|proposals` به صفحه بومی می‌روند. بخش‌های `/excel/production|manufacturing|trade|trading|workflows|p2p|industrial|crm|costing|bi|ai` نیز به صفحه بومی redirect می‌شوند. کار جدید صفحه `/excel` اضافه نمی‌کند. `/settings/ai` و کشوی چت MainLayout می‌مانند.
