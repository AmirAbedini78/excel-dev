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
| `crm_party_contacts` / Resource `crm-party-contacts` | Contacts `contacts` | جدا. مخاطب طرف‌حساب excel-dev فقط از `CrmDomain` ساخته می‌شود. |
| `crm_activities` / Resource `crm-activities` | Activities `activities` | جدا. فعالیت طرف‌حساب excel-dev فقط از `CrmDomain` ساخته و تکمیل می‌شود. |
| `acc_company_profiles` / Resource `company-profiles` | Companies `companies` | جدا. پروفایل مالیاتی شرکت عملیاتی است؛ کلیدهای سامانه مؤدیان پنهان‌اند. |
| دفترچه تلفن، نوت و لایبرری ریشه | Contacts, Notes, Documents | جدا. ردیف‌های ریشه فقط خواندنی در `/legacy-notes`، `/legacy-phonebook` و `/legacy-library` دیده می‌شوند و به جداول ErpSmart کپی نمی‌شوند. |

## Scaffold / custom fields / Builder — decision with file evidence

ErpSmart ستون سفارشی را این‌طور اضافه می‌کند:

1. Resource باید `Modules\Core\Contracts\Resources\AcceptsCustomFields` باشد و `$fieldsCustomizable = true`. فهرست تنظیمات در `erpsmart/modules/Core/app/Providers/CoreServiceProvider.php` فقط Resourceهای `$fieldsCustomizable` را نشان می‌دهد.
2. UI رسمی `/settings/fields/{resourceName}` است (`SettingsFields`). ماژول UI موازی ساخته نشد.
3. `CustomFieldService::createColumn()` ستون فیزیکی را روی جدول مدل Resource اضافه می‌کند. پیش از این همیشه `Schema::` اتصال پیش‌فرض Laravel CRM را عوض می‌کرد (`erpsmart/modules/Core/app/Fields/CustomFieldService.php`).
4. مدل‌های SoR روی اتصال `exceldev` هستند (`erpsmart/modules/AiBridge/app/Support/SorModel.php` و `erpsmart/config/database.php`).
5. تصمیم این برش: مسیر ErpSmart برای SoR درست است اگر ALTER اتصال مدل را دنبال کند. `CustomFieldSchemaTarget` اتصال را از مدل می‌خواند، جداول `acc_` / `erp_` / `ai_` را روی `exceldev` مجاز می‌کند، و ALTER جداول CRM (`contacts`, `products`, `warehouses`, …) را روی `exceldev` رد می‌کند. جداول SoR روی اتصال CRM هم رد می‌شوند.
6. اعتبارسنجی وجود ستون در `CustomFieldRequest` نیز همان اتصال مدل را می‌خواند.
7. فیلد کسب‌وکاری از قبل در Resource fields همان دامنه است. ستون سفارشی فقط ویژگی اضافه است، نه UI تنظیمات موازی.
8. Builder تعریف JSON نسخه‌دار است. CRUD عمومی Builder روی GL/موجودی/صندوق نوشته نمی‌شود. `SorModel` نوشتن مستقیم Eloquent را 403 می‌کند و Policyهای SoR فقط مسیرهای دامنه مجاز را باز می‌کنند. افزودن ستون سفارشی تغییر اسکیما است، نه ثبت سند.
9. تراز آزمایشی و وضعیت موجودی جدول فیزیکی جدا نیستند (`acc_accounts` / `acc_items`)؛ سفارشی‌سازی فیلد روی `chart-accounts` و `items` است تا ALTER تکراری رخ ندهد.

الگوی Warehouse برای فهرست: `module.json` + `ModuleServiceProvider::$resources` + Resource/Table/Policy/Menu + Vue `MainLayout` + `ResourceTable`.

صفحات فهرست SoR از `SorResourceIndex` (`MainLayout` + `ResourceTable`) استفاده می‌کنند. فرم ایجاد/ویرایش با `SorFormSlideover` و فیلدهای ErpSmart باز می‌شود و ذخیره فقط از سرویس دامنه انجام می‌شود.

## Native surfaces

| Module | Resource / page | Read path | Write path |
|---|---|---|---|
| MasterData | `/parties`, `/items`, `/item-groups`, `/acc-units`, `/cost-centers`, `/acc-projects` | Eloquent روی `exceldev`؛ طرف‌حساب/کالا با `MasterDataDomain` | `MasterDataDomain::saveForm/archiveForm`؛ پیشنهاد → تأیید → اجرا هم فعال است |
| Assistant | `/assistant`, `/ai-proposals` | کاتالوگ ابزار خواندنی، تاریخچه گفتگو، پیشرفت کار، پیشنهاد هوشمند، بازخورد، فراداده RAG؛ جدول پیشنهاد | ساخت پیشنهاد اطلاعات پایه و پیشنهاد ثبت عملیاتی؛ `ShellProposalWorkflow`؛ تأیید اجرا نیست. چت محلی بدون کلید ارائه‌دهنده دور مدل زبانی نیست |
| Accounting | `/trial-balance-lines`, `/chart-accounts`, `/vouchers`, `/voucher-lines` | تراز دامنه؛ سرفصل/سند/سطر دفتر | فرم سرفصل با `MasterDataDomain`؛ پیش‌نویس سند با `VoucherDomain::save`؛ ثبت قطعی پیش‌نویس فقط پس از تأیید و اجرای `shell_post_voucher` |
| Inventory | `/acc-warehouses`, `/inventory-positions`, `/inventory-docs`, `/stock-movements`, `/inventory-receipts`, `/inventory-reservations` | جداول انبار عملیاتی `acc_warehouses` و `InventoryDomain`؛ کاتالوگ CRM `warehouses` جدا است و همگام نمی‌شود | `acc-warehouses` از `MasterDataDomain`؛ رسید خرید فقط پس از تأیید و اجرای `shell_inventory_receipt`؛ سند انبار عمومی بسته است |
| Sales | `/sales-docs`, `/sales-deliveries`, `/ar-receipts` | اسناد فروش، حواله، دریافت مطالبات | پیش‌نویس فروش و دریافت؛ تأیید سفارش، رزرو، حواله و ثبت فاکتور فقط با پیشنهاد تأییدشده |
| Purchasing | `/purchase-docs`, `/purchase-lines`, `/vendor-bills`, `/ap-payments` | خرید، سطر، صورتحساب P2P، پرداخت بدهی | پیش‌نویس سفارش/فاکتور خرید و پرداخت؛ اعتبارسنجی، تأیید و ثبت فاکتور، رسید، تأیید سفارش P2P، ارسال، رد، اصلاح و تطبیق صورتحساب فقط با پیشنهاد تأییدشده |
| Treasury | `/cash-accounts`, `/acc-checks`, `/cash-transactions` | خزانه و گردش | چک باز فقط با پیشنهاد `shell_create_check`؛ گردش نقد بسته است |
| MasterData (افزوده) | `/fiscal-years`, `/company-profiles` | `acc_fiscal_years`، `acc_company_profiles` | فرم سال مالی با نگهبان هم‌پوشانی و سند؛ بستن سال مالی فقط پس از تأیید و اجرای `shell_close_fiscal_year`؛ پروفایل شرکت با `CompanyProfileDomain::save` بدون نمایش کلید خصوصی |
| Accounting (افزوده) | `/employees`, `/payroll-runs`, `/payroll-lines`, `/fixed-assets`, `/asset-events`, `/period-closes`, `/tax-submissions` | `AccountingExtendedSchema`؛ payload مالیاتی و شناسه/شبای کارمند پنهان | بسته |
| Accounting reports | `/costing-reports`, `/bi-reports` | `CostingAccountingDomain`، `BusinessIntelligenceDomain` | بسته |
| Production | `/manufacturing`, `/acc-boms`, `/acc-bom-lines`, `/acc-production-orders`, `/production-boms`, `/production-bom-lines`, `/production-plans`, `/mf-production-orders`, `/mf-order-bom-snapshots`, `/mf-material-issues`, `/mf-material-issue-lines`, `/mf-fg-receipts`, `/mf-qc-events`, `/mf-scrap-events`, `/mf-work-ops` | جداول `acc_*` صنعتی و `erp_production_*`/`erp_mf_*`؛ `ProductionDomain`، `ManufacturingExecutionDomain`، `IndustrialAccountingDomain` | ایجاد BOM، برنامه و دستور ساخت manufacturing؛ تأیید BOM، تأیید/آزادسازی/صدور مواد/کیفیت/ضایعات/عملیات کارگاهی/رسید محصول/بستن دستور فقط پس از پیشنهاد تأییدشده. ایجاد BOM صنعتی و دستور تولید صنعتی از `IndustrialAccountingDomain` است و روی جداول ساخت زنده نوشته نمی‌شود |
| Trade | `/trading`, `/trade-cases`, `/trade-shipments`, `/trade-costs`, `/trade-milestones` | `TradeDomain` و جداول `acc_trade_*` | ایجاد پرونده، محموله، هزینه و نقطه عطف؛ به‌روزرسانی ترخیص از جزئیات پرونده؛ هزینه نرخ تبدیل را از کاربر می‌گیرد و دفتر ارز/گمرک را ثبت نمی‌کند |
| Workflow | `/workflow-studio`, `/workflow-definitions`, `/workflow-steps`, `/workflow-cases`, `/workflow-events` | `WorkflowDomain` | تعریف، مرحله، فعال‌سازی، پرونده و تصمیم؛ چرخه جدا از پیشنهاد و انتشار Builder |
| PartyCrm | `/crm-opportunities`, `/crm-party-contacts`, `/crm-activities` | `crm_*` excel-dev؛ فیلد سفارشی خاموش | ایجاد و اقدام‌های `CrmDomain` |
| Purchasing (افزوده) | `/p2p-match`, `/vendor-bill-lines` | `PurchaseMatchingDomain::orders/preview/bills/readPolicy` | سیاست تطبیق از `setCompanyPolicy` ذخیره می‌شود و دفتر/موجودی/صندوق را جابه‌جا نمی‌کند؛ رد، اصلاح، تأیید سفارش، ارسال و تطبیق فقط پس از پیشنهاد تأییدشده اجرا می‌شود. ثبت مالی فاکتور تطبیق‌شده روی `/purchase-docs` با مسیر AP موجود است |
| Document lines | `/sales-lines`, `/sales-delivery-lines`, `/inventory-lines`, `/inventory-receipt-lines` | سطرها روی جزئیات سند والد با `?parent_id=` | بسته |
| Assistant (افزوده) | `/ai-conversations`, `/ai-jobs`, `/ai-rag-sources`, `/ai-conversations/:id`, `/ai-jobs/:id`, `/settings/ai` | فهرست فراداده `ai_*`؛ جزئیات گفتگو و پیشرفت کار برای کاربر نگاشت‌شده از `GET /api/aibridge/assistant/*`؛ حالت موتور و نام مدل بدون کلید | بسته؛ چت فقط از `/assistant` و قرارداد `host_api/remote_worker/auto`. دستور نوشتنی فقط `proposal_required` برمی‌گرداند |

### Domain report pages

`GET /api/aibridge/surfaces/{p2p|costing|bi|workflows|production|trade|procurement|operations}` از `DomainSurfaceReader` استفاده می‌کند. فقط ستون‌های مجاز برمی‌گردند و `DomainSurface.vue` آن‌ها را داخل `MainLayout` نشان می‌دهد. توابعی که هنگام خواندن می‌نویسند (`PurchaseMatchingDomain::companyPolicy`، `isGoodsMatchEnforced`، `CostingAccountingDomain::wipFgGlPolicy`) فراخوانی نمی‌شوند. سیاست تطبیق از `PurchaseMatchingDomain::readPolicy` خوانده می‌شود و ذخیره آن `POST /api/aibridge/p2p/policy` است.

مدل‌های جدید علاوه بر مجوز Spatie، مجوز نقش excel-dev کاربر نگاشت‌شده را هم لازم دارند (`SorModel::$rootPermission`). حقوق و کارکنان به `accounting.payroll.view` و دارایی ثابت به `accounting.assets.view` وابسته‌اند.

Company scope: `ShellActorMap` + `ShellCompanyBar`. بدون نگاشت، جدول خالی است. سطرهای بدون `company_id` از سند والد محدوده می‌گیرند (`ShellCompanyScope::constrainViaParent` و `SorReadResource::constrainSorQuery`). `SorResourceIndex` جدول را فقط پس از persist محدوده شرکت mount می‌کند تا درخواست بدون نگاشت لغو نشود.

## Verification this slice

- Docker mount: `C:/Projects/excel-dev` → `/opt/excel-dev`؛ nginx سند `erpsmart` روی `127.0.0.1:8088`.
- `tests/php_sor_custom_field_schema_test.php`: PASS. ستون `cf_sor_probe` روی `exceldev.acc_parties` اضافه و حذف شد؛ `contacts`/`warehouses` CRM دست نخورد.
- `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test`: `dir=rtl`؛ فهرست/جزئیات طرف‌حساب، کالا، واحد، سرفصل، تراز، انبار، موجودی، فروش، خزانه، چک؛ وضعیت خالی خرید/انبار/فروش/دفتر؛ `/ai-proposals/1` دکمه‌های تأیید/رد؛ `/settings/fields/parties`؛ `/excel/master` → `/parties`؛ `/operations/master` → `/parties`؛ `/operations/snapshot` شمارش ریشه را نشان داد.
- افزودن ستون SoR از مسیر ErpSmart SettingsFields کار می‌کند. ثبت دفتر، موجودی و صندوق فقط پس از تأیید و اجرای پیشنهاد انجام می‌شود.

## Verification of the remaining-domain slice

- `tests/php_native_remaining_domains_test.php`: PASS. Every SoR resource has an exceldev table, is empty for an unmapped actor, keeps write policies closed, and has fa_IR labels. All six domain surfaces return read-only reports; an unmapped actor is refused.
- `tests/php_sor_custom_field_schema_test.php` and `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` in `erpsmart`: موفق.
- مرورگر: همه صفحات بررسی‌شده `dir=rtl` بودند. حالت خالی و پر برای گزارش‌های دامنه، فهرست‌ها و جزئیات همراه سطرهای فرزند دیده شد. `/excel/production` → `/manufacturing`، `/excel/p2p` → `/p2p-match`، `/excel/master` → `/parties`.
- داده نمونه فقط با فرمان صریح محلی `SHELL_LOCAL_FIXTURE=1 php tools/local_native_domain_fixture.php add|remove <erpsmart_user_id>` ساخته یا حذف می‌شود. این فرمان هنگام درخواست اجرا نمی‌شود و سند دفتر، حرکت موجودی یا گردش خزانه نمی‌نویسد.
- `BusinessIntelligenceDomain::shipmentCommitmentImpact` خطای SQL حالت `ONLY_FULL_GROUP_BY` را با `GROUP BY` رفع کرد.

## Native forms and actions

`SorReadResource::create/update/delete` به `SorWriter` و سپس `ShellFormDomain` می‌رسد. هر نوشتن این‌ها را لازم دارد: کاربر احرازشده، مجوز Spatie، مجوز نقش excel-dev کاربر نگاشت‌شده، شرکت فعال و فعال بودن ماژول در `ModuleRegistry`. ایجاد با `idempotency_key` در `shell_form_writes` یک‌بار انجام می‌شود. `SorModel` همچنان نوشتن Eloquent را رد می‌کند.

| Entity | Operations | Service |
|---|---|---|
| parties, items, item-groups, acc-units, cost-centers, acc-projects, acc-warehouses, chart-accounts, fiscal-years | create, edit; archive except accounts and fiscal years | `MasterDataDomain::saveForm/archiveForm` |
| sales-docs, purchase-docs | draft create | `AiToolRegistry::createShellDraft` |
| vouchers | draft create; post only via approved proposal | `VoucherDomain::save` / `postDraft` |
| company-profiles | create, edit | `CompanyProfileDomain::save` |
| ar-receipts, ap-payments | draft create | `ArSettlementDomain::createDraftReceipt`, `ApSettlementDomain::createDraftPayment` |
| production-boms | create; approve only via approved proposal | `ProductionDomain` |
| production-plans | create | `ProductionDomain` |
| mf-production-orders | create; approve, release, issue, QC, scrap, work-op, FG receipt and close only via approved proposal | `ManufacturingExecutionDomain` |
| acc-boms | create | `IndustrialAccountingDomain::saveBom` |
| acc-production-orders | create | `IndustrialAccountingDomain::saveProductionOrder` |
| trade-cases | create; clearance update on detail | `TradeDomain::createCase`, `TradeDomain::updateClearance` |
| trade-shipments | create | `TradeDomain::createShipment` |
| trade-costs | create | `TradeDomain::addCost` |
| trade-milestones | create | `TradeDomain::addMilestone` |
| workflow-definitions, workflow-cases | create, steps, activate, retire, open case, decide | `WorkflowDomain` |
| crm-opportunities, crm-activities, crm-party-contacts | create, move stage, complete | `CrmDomain` |
| ai-proposals | create master-data proposal | `AiToolRegistry::storeProposal` |
| work-companies | edit | `WorkbenchDomain` |
| daily-plans, monthly-plans | create, edit, delete | `WorkbenchDomain` |
| legacy-fields | create, edit, archive | `WorkbenchDomain` |
| suite-* | create, edit, archive, review, cart to sales draft | `ErpSuiteDomain` |
| ext-* | create, edit, archive, status transitions | `EnterpriseDomain` |

- مقدار فیلد سفارشی فقط روی فرم‌های اطلاعات پایه و فقط برای ستون‌های `cf_` ثبت‌شده از همان مسیر ذخیره می‌شود. فیلدهای چندگزینه‌ای روی فرم بسته می‌مانند.
- کلیدهای خارجی با `SorSelect` و `SorRelations` نام رکورد را نشان می‌دهند و گزینه‌ها به همان شرکت محدودند.
- خروجی گرفتن، فیلتر و کارت‌های داشبورد (`SorRecentCard`) از همان کوئری محدود به شرکت استفاده می‌کنند.
- `TenantScope` فقط برای `SorModel` روی اتصال `exceldev` کنار می‌رود، چون این جداول `tenant_id` ندارند و `shellCompany` آن‌ها را محدود می‌کند.
- فرم‌ها دفتر، موجودی یا صندوق را مستقیم جابه‌جا نمی‌کنند. ثبت عملیاتی فقط پیشنهاد می‌سازد. تأیید وضعیت پیشنهاد را عوض می‌کند و اجرا پس از تأیید، متد دامنه را صدا می‌زند.
- ابزارهای اجرایی این برش: `shell_confirm_sales_order` → `OrderToCashDomain::confirmOrder`؛ `shell_reserve_sales_stock` → `SalesDomain::reserveStock`؛ `shell_deliver_sales_stock` → `SalesDomain::deliverStock`؛ `shell_post_sales_invoice` → `AccountingPostingDomain::postCustomerInvoice`؛ `shell_validate_purchase_invoice` / `shell_approve_purchase_invoice` / `shell_post_purchase_invoice` → `ApPostingDomain`؛ `shell_post_ar_receipt` → `ArSettlementDomain::approveReceipt` سپس `postReceipt`؛ `shell_post_ap_payment` → `ApSettlementDomain::approvePayment` سپس `postPayment`؛ `shell_inventory_receipt` → `InventoryDomain::createReceipt`؛ `shell_create_check` → مجری موجود `create_check`؛ `shell_p2p_approve_order` → `PurchaseMatchingDomain::approveOrder`؛ `shell_p2p_submit_bill` → `PurchaseMatchingDomain::submit`؛ `shell_p2p_approve_bill` → `PurchaseMatchingDomain::approve`؛ `shell_p2p_reject_bill` → `PurchaseMatchingDomain::reject`؛ `shell_p2p_amend_bill` → `PurchaseMatchingDomain::amend`؛ `shell_mf_approve_order` → `ManufacturingExecutionDomain::approveOrder`؛ `shell_mf_release_order` → `releaseOrder`؛ `shell_mf_issue_materials` → `issueMaterials`؛ `shell_mf_record_qc` → `recordQc`؛ `shell_mf_record_scrap` → `recordScrap`؛ `shell_mf_receive_fg` → `receiveFinishedGoods`؛ `shell_mf_close_order` → `closeOrder`؛ `shell_mf_record_work_op` → `ManufacturingExecutionDomain::recordWorkOp`؛ `shell_approve_bom` → `ProductionDomain::approveBom`؛ `shell_reverse_ar_receipt` → `ArSettlementDomain::reverseReceipt`؛ `shell_reverse_ap_invoice` → `ApPostingDomain::reversePostedInvoice`؛ `shell_post_voucher` → `VoucherDomain::postDraft`؛ `shell_close_fiscal_year` → `FiscalYearDomain::close`.
- تأیید سفارش خرید فقط `workflow_status` را عوض می‌کند. ارسال صورتحساب ردیف `erp_p2p_vendor_bills` با وضعیت `pending` می‌سازد و دفتر یا صندوق را نمی‌نویسد. رد صورتحساب وضعیت را `rejected` می‌کند و ارسال‌کننده نمی‌تواند صورتحساب خودش را رد کند. اصلاح فقط صورتحساب ردشده را با افزایش `revision` دوباره `pending` می‌کند. تطبیق صورتحساب پیش‌نویس `purchase_invoice_goods` می‌سازد و وضعیت صورتحساب را `matched` می‌کند؛ ثبت GL و پرداخت جدا می‌ماند و از مسیر اعتبارسنجی/تأیید/ثبت فاکتور خرید انجام می‌شود. سازنده سفارش نمی‌تواند همان سفارش را تأیید کند و ارسال‌کننده صورتحساب نمی‌تواند آن را تطبیق دهد. سیاست تطبیق پیشنهاد ثبت نیست و فقط وقتی ماژول `p2p` فعال باشد ذخیره می‌شود.
- صدور حواله مستقل انبار به `InventoryDomain::issueMaterial` وصل نشد، چون آن متد خروج تولید است و نویسنده امن سند انبار عمومی نیست. گردش نقد مستقل هم نویسنده دامنه ندارد.
- `AccountingIndustrialModule::saveVoucher`، `deleteVoucher`، `saveProfile` و `closeFiscal` اکنون `VoucherDomain`، `CompanyProfileDomain` و `FiscalYearDomain` را صدا می‌زنند. ریشه همچنان بدون مهر سال مالی و بدون قفل دوره سند می‌سازد و می‌تواند وضعیت `draft|approved|final` را در یک گام بنویسد. پوسته فقط پیش‌نویس متوازن می‌سازد و ثبت قطعی را پس از پیشنهاد انجام می‌دهد. ریشه برگشت سند دستی ندارد.
- `FiscalYearDomain::close` سال باز را پس از نبود پیش‌نویس در بازه می‌بندد. ردیف `acc_period_closes` نویسنده ریشه ندارد و ساخته نشد. حقوق، استهلاک و ارسال مالیات استخراج نشد چون هندلر خوداتکا با نرخ مصوب در ریشه نیست.
- گردش نقد مستقل و تغییر وضعیت چک نویسنده دامنه ندارند. `saveCash` فقط حساب خزانه می‌سازد و `saveCheck` فقط چک را با وضعیت اولیه درج می‌کند. `acc_inventory_docs` هیچ نویسنده‌ای در `app` ندارد. SQL ماژول صنعتی ریشه کپی نشد.

### Read-only resources

- cash-accounts, cash-transactions: صندوق فرم ایجاد ندارد؛ گردش نقد فقط اثر تسویه دریافت/پرداخت است.
- inventory-docs, inventory-reservations, stock-movements, sales-deliveries, vendor-bills, mf-material-issues, mf-fg-receipts, mf-qc-events, mf-scrap-events, mf-work-ops: فهرست خواندنی‌اند. رسید، حواله فروش، صورتحساب P2P و رویدادهای ساخت نتیجه اجرای پیشنهادند، نه فرم مستقیم. تطبیق، رد و اصلاح صورتحساب از جزئیات همان صورتحساب پیشنهاد می‌شود. عملیات ساخت و ثبت عملیات کارگاهی از جزئیات دستور ساخت پیشنهاد می‌شود.
- پروفایل کسب‌وکار جداگانه از `/workbench/profile` با `BusinessProfileDomain::setCompanyProfile` ذخیره می‌شود. فرم پوسته کلید خصوصی و عمومی مؤدی را نمی‌فرستد و `keepMissing` مقدار قبلی را نگه می‌دارد.
- acc employees, payroll-runs, acc fixed-assets, period-closes, tax-submissions, cash status, check status: حقوق، استهلاک، ارسال مالیات، گردش نقد مستقل و تغییر وضعیت چک نویسنده دامنه در `app/Core` ندارند. `acc_period_closes` نویسنده ریشه ندارد. نرخ حقوق و مالیات ساخته نشد. کارکنان و دارایی مجموعه `suite-*` روی جداول `erp_employees` و `erp_fixed_assets` قابل نوشتن‌اند.
- به‌روزرسانی BOM صنعتی و دستور تولید صنعتی بسته است چون ریشه فقط نویسنده ایجاد دارد. این ردیف‌ها روی `erp_production_boms` و `erp_mf_production_orders` کپی نمی‌شوند.
- trial-balance-lines, inventory-positions: گزارش محاسبه‌شده‌اند.
- portal-systems: نگهداری رمز سامانه در این پوسته باز نشده است.
- جدول‌های سطر سند: روی جزئیات والد نمایش داده می‌شوند و فرم ایجاد ندارند.
- به‌روزرسانی محموله، هزینه و نقطه عطف بسته است چون `TradeDomain` نویسنده به‌روزرسانی ندارد. به‌روزرسانی ترخیص از اقدام جزئیات `sor-trade-clearance` به `TradeDomain::updateClearance` وصل است و دفتر FX/گمرک را ثبت نمی‌کند. ثبت دفتر FX/گمرک آینده است.
- legacy-notes, legacy-phonebook, legacy-library: خواندنی. نوشتن روی ریشه می‌ماند و ردیف‌ها به Notes، Contacts یا Documents منتقل نمی‌شوند.
- ai-conversations, ai-jobs, ai-rag-sources: فراداده دستیار.
- رویدادهای کسب‌وکار روی `erp_ext_business_events` هستند. `erp_ext_events` دفترچه تاریخچه می‌ماند.

## Root page mapping

| Root page | ErpSmart owner |
|---|---|
| dashboard / calendar | `/workbench/calendar` |
| companies | `/work-companies` (فقط شرکت فعال) |
| systems | `/portal-systems` (فقط خواندنی، بدون رمز) |
| monthly, daily | `/monthly-plans`, `/daily-plans` |
| custom_fields | `/legacy-fields`؛ ستون‌های `cf_` در `/settings/fields` |
| choices | `/workbench/choices` |
| kanban | `/workbench/kanban` |
| notes | `/legacy-notes` خواندنی؛ Notes ErpSmart روی رکوردها می‌ماند |
| industrial | Accounting و MasterData (`/employees`, `/payroll-runs`, `/fixed-assets`) |
| procurement, trading_cockpit | `/procurement` |
| inventory | گروه انبار |
| p2p | `/p2p-match` |
| production, manufacturing_cockpit | `/manufacturing` و گروه تولید |
| workflows | `/workflow-studio`, `/workflow-definitions`, `/workflow-cases` |
| trade | `/trading`, `/trade-cases` |
| crm | PartyCrm |
| ai | Assistant |
| modules | `/workbench/modules` |
| phonebook | `/legacy-phonebook` خواندنی؛ دفترچه ErpSmart روی Contacts می‌ماند |
| shares | `/workbench/shares` |
| performance | `/workbench/performance` |
| library | `/legacy-library` خواندنی؛ فایل‌های ErpSmart روی Documents می‌مانند |
| access | ErpSmart Users (`/settings/users`) |
| platform | ErpSmart Saas (`/settings/saas`) |
| settings | ErpSmart Core settings |
| ErpSuiteDomain | `suite-*` از `/workbench/enterprise`؛ خلاصه در `/operations-center` |
| EnterpriseDomain | `ext-*` از `/workbench/enterprise` |
| BusinessProfileDomain | `/workbench/profile` |
| V4Module | notes و library خواندنی؛ access و platform طبق ردیف‌های بالا |
| V5Module | notes و phonebook خواندنی؛ shares، performance و ردیف‌های شرکت/روزانه/ماهانه طبق ردیف‌های بالا |

داده‌های قدیمی notes، phonebook و library ریشه به ErpSmart منتقل نشده‌اند و فقط خوانده می‌شوند. مسیر فایل و هش لایبرری پنهان است. مدیریت اعضای نقش excel-dev و ساخت workspace ریشه همچنان روی ریشه است، چون نویسنده نقش و workspace پوسته همان قرارداد ریشه را ندارد. کاربران و مستأجر پوسته از `/settings/users` و `/settings/saas` اداره می‌شوند.

## Navigation

`SorNavigation` منو را در گروه‌های میزکار، اطلاعات پایه، حسابداری، انبار، فروش، خرید، خزانه، تولید، بازرگانی، گردش کار، ماژول‌های سازمانی، دستیار و مدیریت هسته می‌چیند. موقعیت این گروه‌ها از ۶۰ شروع می‌شود تا بعد از آیتم‌های بومی ErpSmart و پیش از Settings پشت‌سرهم بمانند. جدول‌های سطر در منو نیستند و از جزئیات والد باز می‌شوند.

## Verification of the form slice

- `tests/php_sor_form_writes_test.php`: PASS. ایجاد و ویرایش، تکرار idempotent، پیش‌نویس فروش بدون اثر دفتر و خزانه، رد بدون مجوز Spatie و ریشه، و رد دسترسی بین شرکت‌ها.
- `tests/php_shell_posting_proposal_test.php`: PASS. پیش‌نویس اثر ندارد، تأیید به‌تنهایی اثر ندارد، اجرا یک‌بار ثبت می‌کند، اجرای دوباره idempotent است، و نبود مجوز و شرکت دیگر رد می‌شود.
- `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر: رسید خرید از پیش‌نویس تا پیشنهاد، تأیید بدون حرکت موجودی، سپس اجرا؛ ایجاد سرفصل؛ ترتیب منو؛ `/ext-events` با ماژول رشد خاموش.

## Verification of the P2P slice

- `tests/php_shell_posting_proposal_test.php`: PASS. پیش‌نویس سفارش خرید، پیشنهاد تأیید سفارش، تأیید پیشنهاد بدون تغییر وضعیت، اجرا یک‌بار، ارسال صورتحساب پس از رسید، تطبیق بدون حرکت صندوق، و رد مجوز/شرکت دیگر.
- `tests/php_sor_form_writes_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`: PASS.
- مرورگر: سفارش خرید پیش‌نویس ساخته شد؛ پیشنهاد و تأیید `shell_p2p_approve_order` وضعیت سفارش را `draft` نگه داشت؛ اجرا وضعیت را `approved` کرد. دفتر، موجودی و صندوق در این مسیر جابه‌جا نشد.
- رد و اصلاح صورتحساب، سیاست تطبیق و ثبت مالی فاکتور تطبیق‌شده در برش بعدی وصل شد؛ جزئیات پایین است.

## Verification of the manufacturing slice

- `tests/php_shell_posting_proposal_test.php`: PASS. تأیید BOM با سازنده رد شد و تأییدکننده آن را با `ProductionDomain::approveBom` انجام داد. پیشنهاد تأیید دستور، تأیید پیشنهاد بدون تغییر وضعیت، اجرا یک‌بار، آزادسازی با رزرو، صدور مواد با دو حرکت خروج، کیفیت، ضایعات، رسید محصول و بستن دستور؛ رد مجوز و شرکت دیگر روی صدور مواد. تکرار کیفیت، ضایعات و رسید محصول با همان کلید پیشنهاد رویداد یا حرکت دوم نمی‌سازد. اگر اجرا پس از اثر دامنه قطع شود، ازسرگیری با اثر انگشت عوض‌شده فقط وقتی مجاز است که همان پیشنهاد قبلاً اثر را نوشته باشد.
- `tests/php_sor_form_writes_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر: با ماژول تولید موقتاً فعال، پیشنهاد `shell_mf_approve_order` و تأیید آن دستور را `draft` نگه داشت؛ اجرا وضعیت را `approved` کرد و پیوند نتیجه `/mf-production-orders/9` را باز کرد. فرم ایجاد دستور ساخت با برچسب فارسی و `dir=rtl` باز شد. ماژول تولید دوباره خاموش شد و ردیف‌های آزمایشی پاک شد.
- `ProductionDomain::approveBom` روی فرم فرمول ساخت همان اقدام فوری ماند و به پیشنهاد ثبت تبدیل نشد. `recordWorkOp` وصل نشد.

## Verification of the leftover manufacturing, accounting and treasury slice

- `tests/php_shell_posting_proposal_test.php`: PASS. اقدام فوری `bom.approve` دیگر وضعیت را عوض نمی‌کند. پیشنهاد `shell_approve_bom` و تأیید آن BOM را `draft` نگه داشت؛ اجرای سازنده با نقض maker/checker رد شد؛ اجرا یک‌بار تأیید کرد و تکرار idempotent بود. `shell_mf_record_work_op` قبل از تأیید اثری نداشت، یک ردیف نوشت و replay ردیف دوم نساخت. رد مجوز و شرکت دیگر روی تأیید BOM و عملیات کارگاهی.
- `tests/php_sor_form_writes_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق. فهرست اجرای پیشنهاد `shell_approve_bom` و `shell_mf_record_work_op` را هم نشان می‌دهد.
- مرورگر با `admin@example.test` و `dir=rtl`: فرمول `BOM-BRW` ساخته‌شده توسط کاربر دیگر پیشنهاد شد؛ تأیید پیشنهاد وضعیت را `draft` نگه داشت؛ اجرا وضعیت را `approved` کرد و `/production-boms/13` را باز کرد. ماژول تولید دوباره خاموش شد و ردیف‌های آزمایشی پاک شد.
- گروه‌های حسابداری و خزانه/اسناد انبار عملیات اجرایی تازه‌ای نگرفتند، چون متد دامنه اعتبارسنجی‌شده برای ثبت سند دستی، برگشت سند عمومی، بستن دوره، حقوق، استهلاک، مالیات، گردش نقد مستقل، وضعیت چک و ثبت سند انبار وجود ندارد.

## Verification of voucher, profile, fiscal close and specialized reverse

- `tests/php_shell_posting_proposal_test.php`: PASS. `shell_reverse_ar_receipt` و `shell_reverse_ap_invoice` قبل از تأیید اثر ندارند، یک‌بار اعمال می‌شوند و replay idempotent است. پیش‌نویس نامتوازن رد شد. `shell_post_voucher` پس از تأیید وضعیت را `draft` نگه داشت و اجرا سند را `final` کرد. ثبت سند نامتوازن رد شد. `shell_close_fiscal_year` با پیش‌نویس باز رد شد، پس از حذف پیش‌نویس سال را بست و تکرار idempotent بود. ذخیره پروفایل شرکت idempotent بود و نبود مجوز و شرکت دیگر رد شد.
- `tests/php_voucher_domain_extract_test.php`: PASS. ذخیره، ثبت پیش‌نویس، حفظ کلید خصوصی قبلی و بستن سال مالی همان قواعد ریشه را اجرا کرد.
- `tests/php_sor_form_writes_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر ErpSmart با `admin@example.test` و `dir=rtl`: پیش‌نویس `JV-000001` ساخته شد؛ پیشنهاد `shell_post_voucher` و تأیید آن وضعیت را `draft` نگه داشت؛ اجرا وضعیت را `final` کرد. ریشه روی `http://[::1]:8766` سند `JV-000002` را با وضعیت `draft` ذخیره کرد. ردیف‌های آزمایشی پاک شد. `127.0.0.1:8765` برنامه دیگری است.
- `acc-boms` و `acc-production-orders` از `IndustrialAccountingDomain` ایجاد می‌شوند و از جداول ساخت `erp_*` جدا می‌مانند. گردش نقد مستقل، وضعیت چک، سند انبار، بستن دوره ماهانه، حقوق، استهلاک و مالیات بسته ماند.

## Verification of the industrial BOM and production-order slice

- `tests/php_industrial_accounting_extract_test.php`: PASS. هندلر ریشه `saveBom` و `saveProductionOrder` متد دامنه را صدا می‌زند و INSERT درون‌خطی ندارد. سطر خالی BOM رد می‌شود. جمع بهای دستور ۲۰ است. موجودی جابه‌جا نمی‌شود. نبود مجوز رد می‌شود.
- `tests/php_sor_form_writes_test.php`: PASS. ایجاد BOM صنعتی و دستور صنعتی؛ به‌روزرسانی BOM ۴۰۳؛ جمع بها ۱۵؛ نوشتن روی `erp_production_boms` انجام نشد؛ دفتر و صندوق بدون تغییر.
- `tests/php_shell_posting_proposal_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_shell_scope_proposal_test.php`: PASS. `php -l` روی فایل‌های تغییریافته بدون خطا بود. استخراج دامنه ریشه رفتار قبلی `saveBom` / `saveProductionOrder` را نگه داشت و bootstrap فقط `IndustrialAccountingDomain` را بار می‌کند.
- `npm run build` در `erpsmart`: موفق؛ دارایی‌های قبلی همین برش برچسب صنعتی را دارند.
- مرورگر با `admin@example.test` و `dir=rtl`: از `/acc-boms` فرمول `BRWIBOM` ساخته شد و جزئیات `/acc-boms/8` عنوان «فرمول صنعتی» را نشان داد. `/production-boms` با عنوان «فرمول‌های ساخت» ماند و `BRWIBOM` آنجا نبود. ردیف آزمایشی پاک شد.
- انبار عملیاتی `acc_warehouses` و `InventoryDomain` است. کاتالوگ CRM `warehouses` همگام نمی‌شود.

## Verification of the P2P reject, amend and policy slice

- `tests/php_shell_posting_proposal_test.php`: PASS. پیشنهاد رد و تأیید آن صورتحساب را `pending` نگه داشت؛ اجرای سازنده با نقض maker/checker رد شد؛ اجرا وضعیت را `rejected` کرد و تکرار idempotent بود. پیشنهاد اصلاح پیش از اجرا وضعیت را عوض نکرد؛ اجرا تاریخ را تغییر داد، `revision` را ۲ کرد و صورتحساب را دوباره `pending` کرد. ذخیره سیاست با ماژول `p2p` موقت `enforce_goods_match` را نوشت و نبود مجوز رد شد. تطبیق همچنان فقط پیش‌نویس فاکتور ساخت و ثبت مالی همان فاکتور از `shell_validate/approve/post_purchase_invoice` انجام شد. ماژول `p2p` دوباره خاموش شد.
- `tests/php_sor_form_writes_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`, `tests/php_voucher_domain_extract_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test` و `dir=rtl`: `/p2p-match` سیاست شرکت ۱ را خواند؛ با ماژول تطبیق موقتاً فعال، برداشتن «اجازه فاکتور خدمات دستی» و ذخیره، `allow_service_manual=0` را نوشت. ردیف سیاست آزمایشی پاک شد و ماژول دوباره خاموش شد.

## Verification of the trade shipment, cost and milestone slice

- `tests/php_sor_form_writes_test.php`: PASS. ایجاد محموله، هزینه و نقطه عطف از `/trade-shipments`، `/trade-costs` و `/trade-milestones`؛ به‌روزرسانی محموله ۴۰۳؛ دفتر و صندوق بدون تغییر.
- `tests/php_shell_posting_proposal_test.php`, `tests/php_native_remaining_domains_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`, `tests/php_voucher_domain_extract_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test` و `dir=rtl`: فرم ایجاد محموله با برچسب فارسی باز شد؛ محموله `BRWTR-SHP` روی پرونده `TRD-20261229-132533-0D93` ساخته شد و جزئیات `/trade-shipments/3` وضعیت برنامه‌ریزی را نشان داد. ریشه از قبل `TradeModule` را به همان متدهای `TradeDomain` وصل کرده است. ردیف‌های آزمایشی پاک شد.
- نرخ ارز ساخته نشد. هزینه فقط ردیف عملیاتی است و `FOREIGN_TRADE_GL` همچنان `DRAFT_READ_ONLY_FUTURE` می‌ماند.

## Verification of suite read views, login locale and P2P invoice link

- `tests/php_native_remaining_domains_test.php`: PASS. نوت، دفترچه تلفن و لایبرری ریشه روی `exceldev` هستند، برای بازیگر بدون نگاشت خالی می‌مانند و نوشتن‌شان بسته است. locale خالی کاربر از `config('app.locale')` می‌آید و locale صریح `en` عوض نمی‌شود. فرم دعوت locale صفحه را می‌گیرد.
- `tests/php_sor_form_writes_test.php`, `tests/php_shell_posting_proposal_test.php`, `tests/php_sor_custom_field_schema_test.php`, `tests/php_shell_scope_proposal_test.php`, `tests/php_voucher_domain_extract_test.php`, `tests/php_industrial_accounting_extract_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- ورود مهمان `/login`: HTTP 200، `lang=fa-IR`، `dir=rtl`، عنوان «ورود». این مقدار از `APP_LOCALE=fa_IR` محلی می‌آید. اگر locale کاربر خالی باشد، `preferredLocale` همان `config('app.locale')` را برمی‌گرداند. کاربر تازه بدون locale همان مقدار پیکربندی را می‌گیرد. ستون `tbl_users.locale` پیش‌فرض `en` دارد؛ رفع آن در کد ساخت کاربر است، نه تغییر `.env` محلی.
- مرورگر با `admin@example.test` و `dir=rtl`: `/legacy-notes` نوت `BRWSUITE-NOTE` را نشان داد؛ `/legacy-phonebook` ردیف `BRWSUITE-PHONE`؛ `/legacy-library` فایل `BRWSUITE-LIB.txt` بدون مسیر ذخیره و هش. `/excel/notes` به `/legacy-notes` رفت. صورتحساب تطبیق‌شده `BRWP2P-INV` پیوند `/purchase-docs/160` داشت و همان سند اقدام «پیشنهاد اعتبارسنجی فاکتور خرید» را نشان داد. ردیف‌های آزمایشی پاک شد.
- همین شاخه دوباره در مرورگر بررسی شد: صورتحساب تطبیق‌شده `BRWP2P-INV` روی `/vendor-bills/29` پیوند `P2P-29` به `/purchase-docs/167` داشت. همان سند پیش‌نویس اقدام «پیشنهاد اعتبارسنجی فاکتور خرید» و «پیشنهاد رسید انبار خرید» را در منوی اقدام‌ها نشان داد. ردیف‌های آزمایشی این بازبینی پاک شد.
- داده notes/phonebook/library منتقل نشد. نقش اعضا و ساخت workspace ریشه روی ریشه ماند.

## Verification of RTL visual QA and Assistant read surfaces

- `tests/php_native_remaining_domains_test.php`: PASS.
- `tests/php_assistant_plane_test.php`: PASS. صفحه دستیار کاتالوگ، تاریخچه، پیشرفت، پیشنهاد، بازخورد و RAG را دارد؛ ورودی `dir=auto` است؛ خواننده صفحه کلید یا SQL نوشتنی ندارد؛ چت دستور ثبت را با `proposal_required` رد می‌کند و `llm_round` را false می‌گذارد؛ MCP خاموش است.
- `tests/php_aibridge_facade_test.php`: PASS.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test`: جزئیات RTL در `RTL-STATUS.md` است. `/assistant` کاتالوگ ابزار خواندنی را نشان داد؛ گفتگو، کار، پیشنهاد، بازخورد و RAG برای این کاربر خالی بود. «تراز آزمایشی» دو حساب را خواند و سندی ثبت نکرد. «ثبت سند» پاسخ داد که دستیار فقط پیشنهاد می‌سازد و ثبت از این صفحه انجام نمی‌شود. Gemini و xAI تنظیم‌نشده بودند؛ مسیر چت با مدل واقعی اجرا نشد.
- `/settings/ai`: `host_api` / `remote_worker` / `auto`، ارائه‌دهنده فعلی `gemini` / `gemini-3.5-flash-lite`، بدون نمایش کلید. MCP: `off`.
- ردیف‌های آزمایشی P2P پاک شد. بذر `C-100`/`S-200`، `SKU-1`، `WH-1`، `INV-1`، `BNK-1`، `CHK-100`، `1101`/`4101` ماند. ماژول `production` دوباره خاموش شد.

## Verification of trade clearance, workflow HTTP writes, PartyCrm HTTP writes and remaining RTL items

- `tests/php_sor_form_writes_test.php`: PASS. اقدام `sor-trade-clearance` وضعیت را `docs_pending` و پرونده را `customs` کرد؛ PUT عمومی پرونده ۴۰۳ ماند؛ نبود مجوز و شرکت دیگر ترخیص را ننوشت؛ دفتر و صندوق بدون تغییر.
- `tests/php_workflow_contract_test.php`: `WORKFLOW_BEHAVIOR=PASS`.
- `tests/php_workflow_http_contract_test.php`: PASS. ایجاد تعریف، ذخیره مرحله، فعال‌سازی و گشودن پرونده از HTTP پوسته؛ تأیید ثبت‌کننده پرونده را نبست؛ بازیگر دوم از `ShellFormDomain` تأیید کرد؛ نبود مجوز و شرکت دیگر نوشته نشد. ماژول `workflows` دوباره خاموش شد.
- `tests/php_crm_http_contract_test.php`: PASS. ایجاد فرصت روی `C-100`، جابه‌جایی مرحله، تکمیل فعالیت؛ `tbl_deals` و `tbl_contacts` بدون تغییر؛ نبود مجوز و شرکت دیگر نوشته نشد.
- `tests/php_native_remaining_domains_test.php`: PASS.
- `tools/compare_fa_ir_lang.php`: missing=0 identical=0 allowed_identical=412.
- `npm run build` در `erpsmart`: موفق.
- مرورگر با `admin@example.test` و `dir=rtl`: `/trade-cases/22` اقدام به‌روزرسانی ترخیص را با `UIQA-TR2-DEC` و بندرعباس ذخیره کرد و وضعیت را `customs` / `docs_pending` نشان داد. `/crm-opportunities/7` مرحله را به پیشنهاد برد و `/crm-activities/4` تکمیل شد. با ماژول گردش‌کار موقت، `UIQA-WF` ساخته و فعال شد و تأیید ثبت‌کننده پرونده `UIQA-WFC` را باز گذاشت. `/d/not-a-real-document-uuid/pdf` عنوان صفحه پیدا نشد را نشان داد. استودیو سازنده برچسب‌های ایجاد پیش‌نویس / ذخیره / فیلدها را فارسی نشان داد. جابه‌جایی صفحه‌کلید و کشیدن اشاره‌گر کارت داشبورد پس از بارگذاری دوباره ماند و ترتیب اصلی برگردانده شد. ردیف‌های آزمایشی پاک شد. انتشار Builder اجرا نشد.

## Sidecar

`ExcelDesk`, `OperationsDesk` و `ShellProposalInbox` حذف شدند. `/excel/:section?` و `/operations/:section?` فقط redirect هستند. `/operations/snapshot` به `/assistant/snapshot` و `/operations/capabilities` به `/assistant/capabilities` می‌رود. `/settings/ai` اکنون متعلق به ماژول Assistant است. کشوی چت MainLayout می‌ماند.
