<?php
/**
 * Server-side accounting tools exposed to AI workers.
 * Rule: the model never receives database credentials and never runs arbitrary SQL.
 * Read tools execute immediately; mutating tools become proposals and are executed
 * only after a permitted human approves them in the web application.
 */
final class AiToolRegistry
{
    public const AI_ROUTE_CONTRACT_VERSION='erp-read-v86.1';
    public const AI_ROUTE_PLANNER_VERSION='adaptive-read-v1';

    public static function descriptors(): array
    {
        return [
            ['name'=>'company_snapshot','mode'=>'read','risk'=>'low','description'=>'خلاصه وضعیت شرکت شامل تعداد اسناد، فروش، خرید و مانده‌های کلیدی','parameters'=>['type'=>'object','properties'=>[]]],
            ['name'=>'financial_analysis_bundle','mode'=>'read','risk'=>'low','description'=>'بسته فشرده تحلیل مالی برای گزارش مدیریتی خواندنی','parameters'=>['type'=>'object','properties'=>[]]],
            ['name'=>'search_parties','mode'=>'read','risk'=>'low','description'=>'جستجوی مشتری یا تامین‌کننده بر اساس نام، کد، شناسه ملی یا موبایل','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']],'required'=>['query']]],
            ['name'=>'search_items','mode'=>'read','risk'=>'low','description'=>'جستجوی کالا یا خدمت بر اساس نام، کد یا بارکد','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']],'required'=>['query']]],
            ['name'=>'trial_balance','mode'=>'read','risk'=>'low','description'=>'تراز آزمایشی حساب‌ها برای شرکت فعال','parameters'=>['type'=>'object','properties'=>[]]],
            ['name'=>'party_ledger','mode'=>'read','risk'=>'low','description'=>'گردش و مانده یک طرف حساب بر اساس آرتیکل‌های حسابداری','parameters'=>['type'=>'object','properties'=>['party_id'=>['type'=>'integer']],'required'=>['party_id']]],
            ['name'=>'recent_sales','mode'=>'read','risk'=>'low','description'=>'آخرین صورتحساب‌های فروش','parameters'=>['type'=>'object','properties'=>['limit'=>['type'=>'integer']]]],
            ['name'=>'recent_purchases','mode'=>'read','risk'=>'low','description'=>'آخرین اسناد خرید','parameters'=>['type'=>'object','properties'=>['limit'=>['type'=>'integer']]]],
            ['name'=>'document_analytics','mode'=>'read','risk'=>'low','description'=>'گزارش پارامتریک امن فروش/خرید با بازه، دامنه معنایی وضعیت و فیلتر Entity','parameters'=>['type'=>'object','properties'=>[
                'kind'=>['type'=>'string','enum'=>['sales','purchases']],
                'period'=>['type'=>'string','enum'=>['all','current_jalali_month','previous_jalali_month','current_jalali_year','previous_jalali_year','rolling_jalali_months','custom','custom_jalali_month']],
                'months'=>['type'=>'integer'],
                'date_from'=>['type'=>'string'],'date_to'=>['type'=>'string'],
                'jalali_year'=>['type'=>'integer'],'jalali_month'=>['type'=>'integer'],
                'workflow_status'=>['type'=>'string','enum'=>['all','draft','approved','final']],
                'status_scope'=>['type'=>'string','enum'=>['all','confirmed','draft','approved','final']],
                'party_id'=>['type'=>'integer'],'item_id'=>['type'=>'integer'],
                'group_by'=>['type'=>'string','enum'=>['none','party','item','jalali_month','status']],
                'limit'=>['type'=>'integer']
            ],'required'=>['kind']]],
            ['name'=>'search_cash_accounts','mode'=>'read','risk'=>'low','description'=>'جستجوی حساب بانک/صندوق/کارتخوان شرکت فعال','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']],'required'=>['query']]],
            ['name'=>'check_analytics','mode'=>'read','risk'=>'low','description'=>'گزارش امن چک‌های دریافتنی/پرداختنی با وضعیت و دامنه سررسید','parameters'=>['type'=>'object','properties'=>[
                'direction'=>['type'=>'string','enum'=>['all','receivable','payable']],
                'status'=>['type'=>'string','enum'=>['all','open','received','paid','bounced','canceled']],
                'due_scope'=>['type'=>'string','enum'=>['all','overdue','upcoming_7']],
                'limit'=>['type'=>'integer']
            ]]],
            ['name'=>'search_warehouses','mode'=>'read','risk'=>'low','description'=>'جستجو یا فهرست انبارهای فعال شرکت','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']]]],
            ['name'=>'search_purchase_documents','mode'=>'read','risk'=>'low','description'=>'جستجوی سفارش/فاکتور خرید کالایی برای اتصال به دریافت','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']]]],
            ['name'=>'purchase_pipeline','mode'=>'read','risk'=>'low','description'=>'جریان خرید و مقدار ورودی مورد انتظار بر اساس خرید منهای دریافت پذیرفته‌شده','parameters'=>['type'=>'object','properties'=>['purchase_doc_id'=>['type'=>'integer'],'warehouse_id'=>['type'=>'integer'],'open_only'=>['type'=>'boolean'],'limit'=>['type'=>'integer']]]],
            ['name'=>'inventory_position','mode'=>'read','risk'=>'low','description'=>'موجودی Grounded: on-hand، reserved، available و expected inbound','parameters'=>['type'=>'object','properties'=>['item_id'=>['type'=>'integer'],'warehouse_id'=>['type'=>'integer'],'limit'=>['type'=>'integer']]]],
            ['name'=>'replenishment_risk','mode'=>'read','risk'=>'low','description'=>'کالاهای زیر حداقل موجودی و مقدار پیشنهادی تأمین','parameters'=>['type'=>'object','properties'=>['warehouse_id'=>['type'=>'integer'],'limit'=>['type'=>'integer']]]],
            ['name'=>'create_warehouse_receipt','mode'=>'proposal','risk'=>'high','description'=>'آماده‌سازی رسید انبار از سند خرید؛ فقط پس از تأیید انسانی Post و Stock Movement ایجاد می‌شود','parameters'=>['type'=>'object','properties'=>[
                'purchase_doc_id'=>['type'=>'integer'],'warehouse_id'=>['type'=>'integer'],'receipt_date'=>['type'=>'string'],'notes'=>['type'=>'string'],
                'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['purchase_line_id'=>['type'=>'integer'],'accepted_qty'=>['type'=>'number'],'rejected_qty'=>['type'=>'number'],'notes'=>['type'=>'string']],'required'=>['purchase_line_id','accepted_qty']]]
            ],'required'=>['purchase_doc_id','warehouse_id','lines']]],
            ['name'=>'search_trade_cases','mode'=>'read','risk'=>'low','description'=>'جستجوی پرونده بازرگانی بر اساس شماره پرونده، سند خرید، تامین‌کننده یا Proforma','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']]]],
            ['name'=>'trade_case_snapshot','mode'=>'read','risk'=>'low','description'=>'نمای کامل Grounded پرونده بازرگانی، حمل، هزینه، گمرک و Landed Cost','parameters'=>['type'=>'object','properties'=>['case_id'=>['type'=>'integer']],'required'=>['case_id']]],
            ['name'=>'landed_cost_summary','mode'=>'read','risk'=>'low','description'=>'محاسبه deterministic بهای تمام‌شده واردات و allocation به خطوط خرید/موجودی','parameters'=>['type'=>'object','properties'=>['case_id'=>['type'=>'integer']],'required'=>['case_id']]],
            ['name'=>'trade_risk_summary','mode'=>'read','risk'=>'low','description'=>'ریسک حمل، ETA، گمرک و انحراف هزینه پرونده‌های بازرگانی','parameters'=>['type'=>'object','properties'=>['limit'=>['type'=>'integer']]]],
            ['name'=>'create_trade_case','mode'=>'proposal','risk'=>'medium','description'=>'آماده‌سازی پرونده بازرگانی متصل به سند خرید؛ فقط پس از تایید انسانی','parameters'=>['type'=>'object','properties'=>['purchase_doc_id'=>['type'=>'integer'],'proforma_no'=>['type'=>'string'],'proforma_date'=>['type'=>'string'],'origin_country'=>['type'=>'string'],'destination_country'=>['type'=>'string'],'incoterm'=>['type'=>'string'],'currency_code'=>['type'=>'string'],'fx_rate_to_irr'=>['type'=>'number'],'notes'=>['type'=>'string']],'required'=>['purchase_doc_id','incoterm','currency_code','fx_rate_to_irr']]],
            ['name'=>'create_trade_shipment','mode'=>'proposal','risk'=>'medium','description'=>'آماده‌سازی Shipment برای پرونده بازرگانی؛ فقط پس از تایید انسانی','parameters'=>['type'=>'object','properties'=>['trade_case_id'=>['type'=>'integer'],'shipment_no'=>['type'=>'string'],'mode'=>['type'=>'string','enum'=>['sea','air','road','rail','courier']],'carrier'=>['type'=>'string'],'forwarder'=>['type'=>'string'],'tracking_no'=>['type'=>'string'],'origin_location'=>['type'=>'string'],'destination_location'=>['type'=>'string'],'etd'=>['type'=>'string'],'eta'=>['type'=>'string'],'ata'=>['type'=>'string'],'status'=>['type'=>'string'],'package_count'=>['type'=>'integer'],'gross_weight_kg'=>['type'=>'number'],'notes'=>['type'=>'string']],'required'=>['trade_case_id','mode']]],
            ['name'=>'add_trade_cost','mode'=>'proposal','risk'=>'high','description'=>'ثبت هزینه برآوردی/واقعی بازرگانی موثر بر Landed Cost؛ فقط پس از تایید انسانی','parameters'=>['type'=>'object','properties'=>['trade_case_id'=>['type'=>'integer'],'shipment_id'=>['type'=>'integer'],'cost_type'=>['type'=>'string'],'basis'=>['type'=>'string','enum'=>['estimated','actual']],'amount'=>['type'=>'number'],'currency_code'=>['type'=>'string'],'fx_rate_to_irr'=>['type'=>'number'],'reference_no'=>['type'=>'string'],'notes'=>['type'=>'string']],'required'=>['trade_case_id','cost_type','basis','amount','currency_code','fx_rate_to_irr']]],
            ['name'=>'search_sales_documents','mode'=>'read','risk'=>'low','description'=>'جستجوی سند فروش برای رزرو، تحویل و حاشیه سود','parameters'=>['type'=>'object','properties'=>['query'=>['type'=>'string']]]],
            ['name'=>'sales_fulfillment','mode'=>'read','risk'=>'low','description'=>'وضعیت Grounded سفارش، رزرو، تحویل و باقیمانده یک سند فروش','parameters'=>['type'=>'object','properties'=>['sales_doc_id'=>['type'=>'integer'],'warehouse_id'=>['type'=>'integer']],'required'=>['sales_doc_id']]],
            ['name'=>'sales_margin_summary','mode'=>'read','risk'=>'low','description'=>'حاشیه سود تحویل‌شده با COGS مبتنی بر Actual/Projected Landed Cost','parameters'=>['type'=>'object','properties'=>['sales_doc_id'=>['type'=>'integer']],'required'=>['sales_doc_id']]],
            ['name'=>'trade_manager_brief','mode'=>'read','risk'=>'low','description'=>'Manager Brief قطعی بین Trade، موجودی، فروش و Margin بدون ساخت عدد نقدینگی','parameters'=>['type'=>'object','properties'=>['limit'=>['type'=>'integer']]]],
            ['name'=>'supplier_performance_summary','mode'=>'read','risk'=>'low','description'=>'Evidence Pack قطعی عملکرد تأمین‌کننده از خرید تاییدشده، رسید انبار و Trade Risk','parameters'=>['type'=>'object','properties'=>['party_ids'=>['type'=>'array','items'=>['type'=>'integer']],'months'=>['type'=>'integer'],'limit'=>['type'=>'integer']]]],
            ['name'=>'shipment_commitment_impact','mode'=>'read','risk'=>'low','description'=>'اثر بالقوه تأخیر پرونده/محموله بر تعهدهای فروش با اتصال Purchase → Item → Inventory → Sales','parameters'=>['type'=>'object','properties'=>['trade_case_id'=>['type'=>'integer'],'shipment_id'=>['type'=>'integer'],'limit'=>['type'=>'integer']]]],
            ['name'=>'crm_customer_360','mode'=>'read','risk'=>'low','description'=>'نمای 360 مشتری از Party، فروش، تحویل، مانده و CRM','parameters'=>['type'=>'object','properties'=>['party_id'=>['type'=>'integer']],'required'=>['party_id']]],
            ['name'=>'crm_pipeline_summary','mode'=>'read','risk'=>'low','description'=>'خلاصه Pipeline فروش CRM','parameters'=>['type'=>'object','properties'=>[]]],
            ['name'=>'crm_followup_queue','mode'=>'read','risk'=>'low','description'=>'صف پیگیری CRM','parameters'=>['type'=>'object','properties'=>['days'=>['type'=>'integer']]]],
            ['name'=>'create_crm_activity','mode'=>'proposal','risk'=>'medium','description'=>'پیشنهاد پیگیری CRM با تایید انسانی','parameters'=>['type'=>'object','properties'=>['party_id'=>['type'=>'integer'],'activity_type'=>['type'=>'string'],'subject'=>['type'=>'string'],'activity_date'=>['type'=>'string'],'due_date'=>['type'=>'string'],'notes'=>['type'=>'string']],'required'=>['party_id','activity_type','subject']]],
            ['name'=>'create_crm_opportunity','mode'=>'proposal','risk'=>'medium','description'=>'پیشنهاد فرصت فروش CRM با تایید انسانی','parameters'=>['type'=>'object','properties'=>['party_id'=>['type'=>'integer'],'title'=>['type'=>'string'],'stage'=>['type'=>'string'],'amount_irr'=>['type'=>'number'],'probability'=>['type'=>'number'],'expected_close_date'=>['type'=>'string'],'notes'=>['type'=>'string']],'required'=>['party_id','title']]],
            ['name'=>'confirm_sales_order','mode'=>'proposal','risk'=>'medium','description'=>'تأیید Maker/Checker سفارش فروش پیش‌نویس؛ بدون تایید انسانی وضعیت تغییر نمی‌کند','parameters'=>['type'=>'object','properties'=>['sales_doc_id'=>['type'=>'integer']],'required'=>['sales_doc_id']]],
            ['name'=>'reserve_sales_stock','mode'=>'proposal','risk'=>'medium','description'=>'رزرو موجودی برای سند فروش تأییدشده؛ بدون تایید انسانی موجودی رزرو نمی‌شود','parameters'=>['type'=>'object','properties'=>['sales_doc_id'=>['type'=>'integer'],'warehouse_id'=>['type'=>'integer'],'notes'=>['type'=>'string'],'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['sales_line_id'=>['type'=>'integer'],'quantity'=>['type'=>'number']],'required'=>['sales_line_id','quantity']]]],'required'=>['sales_doc_id','warehouse_id','lines']]],
            ['name'=>'deliver_sales_stock','mode'=>'proposal','risk'=>'high','description'=>'تحویل موجودی رزروشده و ثبت خروج انبار؛ فقط پس از تایید انسانی','parameters'=>['type'=>'object','properties'=>['sales_doc_id'=>['type'=>'integer'],'warehouse_id'=>['type'=>'integer'],'delivery_date'=>['type'=>'string'],'idempotency_key'=>['type'=>'string'],'notes'=>['type'=>'string'],'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['sales_line_id'=>['type'=>'integer'],'quantity'=>['type'=>'number']],'required'=>['sales_line_id','quantity']]]],'required'=>['sales_doc_id','warehouse_id','lines']]],
            ['name'=>'create_o2c_invoice_from_delivery','mode'=>'proposal','risk'=>'medium','description'=>'صدور پیش‌نویس فاکتور مشتری از تحویل قطعی؛ AR/GL ثبت نمی‌شود','parameters'=>['type'=>'object','properties'=>[
                'sales_doc_id'=>['type'=>'integer'],'delivery_id'=>['type'=>'integer'],'idempotency_key'=>['type'=>'string'],
                'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['sales_line_id'=>['type'=>'integer'],'quantity'=>['type'=>'number']],'required'=>['sales_line_id','quantity']]]
            ],'required'=>['sales_doc_id','delivery_id','lines']]],
            ['name'=>'create_sales_invoice_draft','mode'=>'proposal','risk'=>'medium','description'=>'آماده‌سازی پیش‌نویس فاکتور فروش؛ بدون تایید انسانی ثبت نهایی نمی‌شود','parameters'=>['type'=>'object','properties'=>[
                'party_id'=>['type'=>'integer'],'document_date'=>['type'=>'string'],'due_date'=>['type'=>'string'],'notes'=>['type'=>'string'],
                'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['item_id'=>['type'=>'integer'],'quantity'=>['type'=>'number'],'unit_price'=>['type'=>'number'],'discount_amount'=>['type'=>'number'],'tax_percent'=>['type'=>'number'],'description'=>['type'=>'string']],'required'=>['item_id','quantity','unit_price']]]
            ],'required'=>['party_id','lines']]],
            ['name'=>'create_purchase_invoice_draft','mode'=>'proposal','risk'=>'medium','description'=>'آماده‌سازی پیش‌نویس فاکتور خرید؛ فقط پس از تایید انسانی اجرا می‌شود','parameters'=>['type'=>'object','properties'=>[
                'party_id'=>['type'=>'integer'],'doc_type'=>['type'=>'string','enum'=>['purchase_invoice_goods','purchase_invoice_service']],
                'document_date'=>['type'=>'string'],'notes'=>['type'=>'string'],
                'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['item_id'=>['type'=>'integer'],'quantity'=>['type'=>'number'],'unit_price'=>['type'=>'number'],'discount_amount'=>['type'=>'number'],'description'=>['type'=>'string']],'required'=>['item_id','quantity','unit_price']]]
            ],'required'=>['party_id','lines']]],
            ['name'=>'create_check','mode'=>'proposal','risk'=>'high','description'=>'آماده‌سازی ثبت چک دریافتنی/پرداختنی؛ فقط پس از تایید انسانی ایجاد می‌شود','parameters'=>['type'=>'object','properties'=>[
                'direction'=>['type'=>'string','enum'=>['receivable','payable']], 'check_no'=>['type'=>'string'], 'amount'=>['type'=>'number'], 'due_date'=>['type'=>'string'],
                'party_id'=>['type'=>'integer'],'cash_account_id'=>['type'=>'integer'],'notes'=>['type'=>'string']
            ],'required'=>['direction','check_no','amount','due_date']]],
            ['name'=>'create_voucher_draft','mode'=>'proposal','risk'=>'high','description'=>'آماده‌سازی سند حسابداری بالانس به صورت پیش‌نویس','parameters'=>['type'=>'object','properties'=>[
                'voucher_date'=>['type'=>'string'],'description'=>['type'=>'string'],
                'lines'=>['type'=>'array','items'=>['type'=>'object','properties'=>['account_id'=>['type'=>'integer'],'party_id'=>['type'=>'integer'],'description'=>['type'=>'string'],'debit'=>['type'=>'number'],'credit'=>['type'=>'number']],'required'=>['account_id']]]
            ],'required'=>['lines']]],
            ['name'=>'sales_document_detail','mode'=>'read','risk'=>'low','description'=>'جزئیات قطعی یک فاکتور/پیش‌فاکتور فروش با خطوط، وضعیت گردش‌کار و جمع‌ها (با sales_doc_id یا جستجوی شماره/مشتری)','parameters'=>['type'=>'object','properties'=>[
                'sales_doc_id'=>['type'=>'integer'],'query'=>['type'=>'string'],'include_fulfillment'=>['type'=>'boolean']
            ]]],
            ['name'=>'purchase_document_detail','mode'=>'read','risk'=>'low','description'=>'جزئیات قطعی سند خرید/فاکتور خرید با خطوط و وضعیت (با purchase_doc_id یا جستجو)','parameters'=>['type'=>'object','properties'=>[
                'purchase_doc_id'=>['type'=>'integer'],'query'=>['type'=>'string']
            ]]],
            ['name'=>'periodic_business_report','mode'=>'read','risk'=>'low','description'=>'گزارش مدیریتی یک‌جا: خلاصه شرکت، تراز آزمایشی، تحلیل فروش/خرید ماه جاری شمسی و چک‌های باز','parameters'=>['type'=>'object','properties'=>[
                'months'=>['type'=>'integer'],'include_checks'=>['type'=>'boolean']
            ]]],
            ['name'=>'copilot_capabilities','mode'=>'read','risk'=>'low','description'=>'فهرست مهارت‌ها و قابلیت‌های Business Copilot برای پاسخ محاوره‌ای «چه کارهایی می‌توانی انجام دهی؟»','parameters'=>['type'=>'object','properties'=>[]]],
            // Manufacturing MF-1 honest reads (ProductionDomain / ManufacturingExecutionDomain). No auto WIP/FG GL.
            ['name'=>'manufacturing_bom_read','mode'=>'read','risk'=>'low','required_permissions'=>['production.view'],'description'=>'خواندن BOM ساخت (لیست یا جزئیات) از ProductionDomain؛ ارزش‌گذاری WIP/FG را القا نمی‌کند','parameters'=>['type'=>'object','properties'=>[
                'bom_id'=>['type'=>'integer'],'query'=>['type'=>'string']
            ]]],
            ['name'=>'manufacturing_order_read','mode'=>'read','risk'=>'low','required_permissions'=>['production.view'],'description'=>'خواندن دستور تولید MF و شواهد هزینه؛ cost_class ممکن است UNVALUED باشد و gl_posting همیشه GL_BLOCKED','parameters'=>['type'=>'object','properties'=>[
                'production_order_id'=>['type'=>'integer'],'order_id'=>['type'=>'integer'],'limit'=>['type'=>'integer']
            ]]],
            ['name'=>'manufacturing_material_readiness','mode'=>'read','risk'=>'low','required_permissions'=>['production.view'],'description'=>'آمادگی مواد BOM در برابر موجودی (MRP-lite)؛ کمبود و UNVALUED را صریح برمی‌گرداند؛ PO خودکار نمی‌سازد','parameters'=>['type'=>'object','properties'=>[
                'bom_id'=>['type'=>'integer'],'planned_qty'=>['type'=>'number'],'warehouse_id'=>['type'=>'integer']
            ],'required'=>['bom_id','planned_qty','warehouse_id']]],
            // UNIVERSAL_ERP_AGENT_PATCH_V1
            ['name'=>'erp_entity_catalog','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'کاتالوگ موجودیت‌ها و فیلدهای مجاز ERP در دامنه‌های Core، Suite و Enterprise','parameters'=>['type'=>'object','properties'=>['domain'=>['type'=>'string','enum'=>['all','core','suite','enterprise']],'include_schema'=>['type'=>'boolean']]]],
            ['name'=>'erp_entity_search','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'جست‌وجوی امن رکوردهای تایپ‌شده ERP در محدوده شرکت فعال','parameters'=>['type'=>'object','properties'=>['domain'=>['type'=>'string','enum'=>['core','suite','enterprise']],'entity'=>['type'=>'string'],'query'=>['type'=>'string'],'status'=>['type'=>'string'],'limit'=>['type'=>'integer']],'required'=>['domain','entity']]],
            ['name'=>'erp_entity_read','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'خواندن یک رکورد یکتا با نام یا کد؛ بدون حدس شناسه','parameters'=>['type'=>'object','properties'=>['domain'=>['type'=>'string','enum'=>['core','suite','enterprise']],'entity'=>['type'=>'string'],'query'=>['type'=>'string']],'required'=>['domain','entity','query']]],
            ['name'=>'erp_entity_report','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'گزارش عملیاتی نمونه‌برداری‌شده با فیلتر تاریخ، گروه‌بندی و جمع فیلدهای عددی مجاز؛ نه گزارش قطعی دفترکل','parameters'=>['type'=>'object','properties'=>['domain'=>['type'=>'string','enum'=>['suite','enterprise']],'entity'=>['type'=>'string'],'query'=>['type'=>'string'],'status'=>['type'=>'string'],'date_field'=>['type'=>'string'],'date_from'=>['type'=>'string'],'date_to'=>['type'=>'string'],'group_by'=>['type'=>'string'],'sum_field'=>['type'=>'string'],'limit'=>['type'=>'integer']],'required'=>['domain','entity']]],
            ['name'=>'erp_navigation_resolve','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'تولید مسیر داخلی امن به صفحه یا رکورد یکتای ERP','parameters'=>['type'=>'object','properties'=>['domain'=>['type'=>'string','enum'=>['core','suite','enterprise']],'entity'=>['type'=>'string'],'query'=>['type'=>'string']],'required'=>['domain','entity']]],
            ['name'=>'erp_entity_history','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'تاریخچه رویدادهای کنترل‌شده رکورد Enterprise (ایجاد/ویرایش/گذار/بایگانی)؛ نه لاگ مالی دفترکل','parameters'=>['type'=>'object','properties'=>['entity'=>['type'=>'string'],'query'=>['type'=>'string']],'required'=>['entity','query']]],
            ['name'=>'propose_erp_operation','mode'=>'proposal','risk'=>'high','required_permissions'=>['ai.use'],'description'=>'پیشنهاد ایجاد، ویرایش، بایگانی یا تغییر وضعیت رکوردهای تایپ‌شده Suite/Enterprise؛ اجرا فقط با تأیید انسانی و اعتبارسنجی مجدد','parameters'=>['type'=>'object','properties'=>['domain'=>['type'=>'string','enum'=>['suite','enterprise']],'entity'=>['type'=>'string'],'operation'=>['type'=>'string','enum'=>['create','update','archive','transition','review']],'target_query'=>['type'=>'string'],'data'=>['type'=>'object'],'target_status'=>['type'=>'string'],'note'=>['type'=>'string']],'required'=>['domain','entity','operation']]],
            // Master data + allowlisted report export (typed Domain Services only; no LLM SQL).
            ['name'=>'master_data_search','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use','accounting.master.view'],'description'=>'جست‌وجوی مشتری، تأمین‌کننده یا کالا/خدمت از اطلاعات پایه تایپ‌شده','parameters'=>['type'=>'object','properties'=>['entity'=>['type'=>'string','enum'=>['customer','supplier','product']],'query'=>['type'=>'string'],'limit'=>['type'=>'integer']],'required'=>['entity','query']]],
            ['name'=>'propose_master_data_operation','mode'=>'proposal','risk'=>'high','required_permissions'=>['ai.use','accounting.master.manage'],'description'=>'پیشنهاد ایجاد/ویرایش/بایگانی‌نرم مشتری، تأمین‌کننده یا کالا؛ بدون حذف فیزیکی؛ اجرا فقط پس از تأیید انسانی','parameters'=>['type'=>'object','properties'=>['entity'=>['type'=>'string','enum'=>['customer','supplier','product']],'operation'=>['type'=>'string','enum'=>['create','update','archive']],'target_query'=>['type'=>'string'],'record_id'=>['type'=>'integer'],'data'=>['type'=>'object'],'note'=>['type'=>'string']],'required'=>['entity','operation']]],
            ['name'=>'erp_report_export','mode'=>'read','risk'=>'low','required_permissions'=>['ai.use'],'description'=>'خروجی Excel-compatible از DSL گزارش allowlist (بدون SQL آزاد/LLM)','parameters'=>['type'=>'object','properties'=>['kind'=>['type'=>'string','enum'=>['suite_entity','enterprise_entity','document_analytics','master_parties','master_products']],'format'=>['type'=>'string','enum'=>['csv','xlsx_csv']],'args'=>['type'=>'object']],'required'=>['kind']]],
        ];
    }

    /** Narrow read gateway for AiReportBuilder — allowlisted tool names only. */
    public static function executeReadForReportBuilder(int $wid, int $cid, string $tool, array $args): array
    {
        if ($tool !== 'document_analytics') {
            throw new RuntimeException('report_builder_tool_not_allowlisted');
        }
        return self::documentAnalytics($wid, $cid, $args);
    }

    /**
     * Wave1/2 adapter: map existing descriptors() onto agentic-next contract v0.1
     * (docs/ai/agentic-next/04-AGENT-RUNTIME-CONTRACT.md). Single registry — no fork.
     */
    public static function contractDescriptors(): array
    {
        $out=[];
        foreach(self::descriptors() as $d){
            $out[]=self::toContractDescriptor($d);
        }
        return $out;
    }

    public static function contractDescriptor(string $idOrName): ?array
    {
        foreach(self::contractDescriptors() as $d){
            if(($d['id']??'')===$idOrName||($d['name']??'')===$idOrName)return$d;
        }
        return null;
    }

    private static function toContractDescriptor(array $d): array
    {
        $name=(string)($d['name']??'');
        $mode=(string)($d['mode']??'read');
        $perms=$d['required_permissions']??self::inferRequiredPermissions($name,$mode);
        if(!is_array($perms))$perms=[];
        $perms=array_values(array_filter(array_map('strval',$perms),static fn($p)=>$p!==''));
        return [
            'id'=>(string)($d['id']??$name),
            'name'=>$name,
            'version'=>(string)($d['version']??'1.0'),
            'mode'=>$mode,
            'risk'=>(string)($d['risk']??'low'),
            'required_permissions'=>$perms,
            'company_scope'=>(string)($d['company_scope']??'required'),
            'input_schema'=>$d['parameters']??['type'=>'object','properties'=>(object)[]],
            'output_schema'=>$d['output_schema']??(object)[],
            'max_rows'=>(int)($d['max_rows']??100),
            'timeout_ms'=>(int)($d['timeout_ms']??15000),
            'idempotency'=>(string)($d['idempotency']??($mode==='proposal'?'required':'not_applicable')),
            'evidence_policy'=>(string)($d['evidence_policy']??'required'),
            'audit_policy'=>(string)($d['audit_policy']??'summary'),
            'description'=>(string)($d['description']??''),
        ];
    }

    /** Soft defaults for contract surface; enforcement only when descriptor sets required_permissions. */
    private static function inferRequiredPermissions(string $name,string $mode): array
    {
        if(str_starts_with($name,'manufacturing_'))return['production.view'];
        if(str_starts_with($name,'crm_')||str_starts_with($name,'create_crm_')){
            return $mode==='proposal'?['crm.manage']:['crm.view'];
        }
        if(str_starts_with($name,'trade_')||str_starts_with($name,'search_trade')||str_starts_with($name,'landed_')
            ||str_starts_with($name,'create_trade')||str_starts_with($name,'add_trade')||$name==='shipment_commitment_impact'){
            return $mode==='proposal'?['trade.manage']:['trade.view'];
        }
        if(in_array($name,['search_warehouses','search_purchase_documents','purchase_pipeline','inventory_position','replenishment_risk','create_warehouse_receipt'],true)
            ||str_starts_with($name,'purchase_')){
            return $mode==='proposal'?['inventory.manage']:['inventory.view'];
        }
        if(str_starts_with($name,'sales_')||str_starts_with($name,'search_sales')||str_starts_with($name,'confirm_sales')
            ||str_starts_with($name,'reserve_sales')||str_starts_with($name,'deliver_sales')||str_starts_with($name,'create_sales')
            ||str_starts_with($name,'create_o2c_')){
            return $mode==='proposal'?['sales.edit']:['sales.view'];
        }
        if(in_array($name,['trial_balance','party_ledger','financial_analysis_bundle','company_snapshot','document_analytics',
            'recent_sales','recent_purchases','check_analytics','search_cash_accounts','search_parties','search_items',
            'periodic_business_report','create_voucher_draft','create_check','create_purchase_invoice_draft'],true)){
            return $mode==='proposal'?['accounting.manage']:['accounting.view'];
        }
        if($name==='supplier_performance_summary')return['procurement.view'];
        if($name==='copilot_capabilities')return['ai.use'];
        return $mode==='proposal'?['ai.use']:['ai.use'];
    }

    private static function assertDescriptorPermissions(array $d): void
    {
        $perms=$d['required_permissions']??null;
        if(!is_array($perms)||$perms===[])return;
        if(!class_exists('Tenant',false)){
            throw new RuntimeException('permission_context_unavailable');
        }
        foreach($perms as $p){
            $p=(string)$p;
            if($p!==''&&!Tenant::can($p)){
                throw new RuntimeException('permission_denied:'.$p);
            }
        }
    }

    public static function bootstrapContext(int $wid,?int $cid): array
    {
        $ctx=['workspace_id'=>$wid,'company_id'=>$cid,'today'=>date('Y-m-d'),'jalali_today'=>class_exists('Jalali')?Jalali::today():null,
            'ai_route_contract_version'=>self::AI_ROUTE_CONTRACT_VERSION];
        if($cid)$ctx['company']=self::companySnapshot($wid,$cid);
        $ctx['safety']=[
            'mutations'=>'proposal_only',
            'human_approval_required'=>true,
            'financial_posting'=>'never_direct',
            'manufacturing_gl'=>'GL_BLOCKED',
            'instruction'=>'برای اطلاعات مالی عددی از ابزارهای خواندنی استفاده کن و برای تغییر داده فقط proposal بساز. هزینه ساخت ممکن است UNVALUED باشد؛ GL ساخت WIP/FG مسدود (GL_BLOCKED) است.'
        ];
        return $ctx;
    }

    /**
     * Read tools for in-process grounding (shell chat proposals). No proposal side effects.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>|list<array<string, mixed>>
     */
    public static function readScoped(int $wid,int $cid,string $tool,array $args): array
    {
        self::assertCompany($wid,$cid);
        return match($tool){
            'search_parties'=>self::searchParties($wid,$cid,(string)($args['query']??'')),
            'search_items'=>self::searchItems($wid,$cid,(string)($args['query']??'')),
            'trial_balance'=>self::trialBalance($wid,$cid),
            'party_ledger'=>self::partyLedger($wid,$cid,(int)($args['party_id']??0)),
            default=>throw new RuntimeException('read_not_allowed'),
        };
    }

    public static function executeForWorker(array $job,string $tool,array $args,string $idempotencyKey=''): array
    {
        $wid=(int)$job['workspace_id'];$cid=$job['company_id']?(int)$job['company_id']:null;
        $d=self::descriptor($tool);if(!$d)throw new RuntimeException('tool_not_allowed');
        self::assertDescriptorPermissions($d);
        if(($d['mode']??'')==='proposal'){
            $id=self::storeProposal($wid,$cid,(int)$job['id'],$tool,$args,self::proposalSummary($tool,$args),$idempotencyKey);
            return ['proposal_id'=>$id,'status'=>'awaiting_human_approval','tool'=>$tool];
        }
        if(($d['mode']??'')==='internal'){
            return match($tool){
                'semantic_route_lookup'=>self::semanticRouteLookup($wid,$args),
                'semantic_route_remember'=>self::semanticRouteRemember($wid,$args),
                'semantic_route_feedback'=>self::semanticRouteFeedback($wid,$args),
                default=>throw new RuntimeException('internal_tool_not_implemented')
            };
        }
        if(!$cid)throw new RuntimeException('company_context_required');
        return match($tool){
            'company_snapshot'=>self::companySnapshot($wid,$cid),
            'financial_analysis_bundle'=>self::financialAnalysisBundle($wid,$cid),
            'search_parties'=>self::searchParties($wid,$cid,(string)($args['query']??'')),
            'search_items'=>self::searchItems($wid,$cid,(string)($args['query']??'')),
            'trial_balance'=>self::trialBalance($wid,$cid),
            'party_ledger'=>self::partyLedger($wid,$cid,(int)($args['party_id']??0)),
            'search_cash_accounts'=>self::searchCashAccounts($wid,$cid,(string)($args['query']??'')),
            'check_analytics'=>self::checkAnalytics($wid,$cid,$args),
            'search_warehouses'=>InventoryDomain::searchWarehouses($wid,$cid,(string)($args['query']??'')),
            'search_purchase_documents'=>InventoryDomain::searchPurchaseDocuments($wid,$cid,(string)($args['query']??'')),
            'purchase_pipeline'=>InventoryDomain::purchasePipeline($wid,$cid,$args),
            'inventory_position'=>InventoryDomain::inventoryPosition($wid,$cid,$args),
            'replenishment_risk'=>InventoryDomain::replenishmentRisk($wid,$cid,$args),
            'search_trade_cases'=>TradeDomain::searchCases($wid,$cid,(string)($args['query']??'')),
            'trade_case_snapshot'=>TradeDomain::caseSnapshot($wid,$cid,(int)($args['case_id']??0)),
            'landed_cost_summary'=>TradeDomain::landedCostSummary($wid,$cid,(int)($args['case_id']??0)),
            'trade_risk_summary'=>TradeDomain::riskSummary($wid,$cid,(int)($args['limit']??50)),
            'search_sales_documents'=>SalesDomain::searchDocuments($wid,$cid,(string)($args['query']??'')),
            'sales_fulfillment'=>OrderToCashDomain::fulfillmentSnapshot($wid,$cid,(int)($args['sales_doc_id']??0)),
            'sales_margin_summary'=>SalesDomain::marginSummary($wid,$cid,(int)($args['sales_doc_id']??0)),
            'trade_manager_brief'=>SalesDomain::managerBrief($wid,$cid,(int)($args['limit']??10)),
            'supplier_performance_summary'=>BusinessIntelligenceDomain::supplierPerformanceSummary($wid,$cid,$args),
            'shipment_commitment_impact'=>BusinessIntelligenceDomain::shipmentCommitmentImpact($wid,$cid,$args),
            'crm_customer_360'=>CrmDomain::customer360($wid,$cid,(int)($args['party_id']??0)),
            'crm_pipeline_summary'=>CrmDomain::pipelineSummary($wid,$cid),
            'crm_followup_queue'=>CrmDomain::followupQueue($wid,$cid,(int)($args['days']??7)),
            'recent_sales'=>self::recentSales($wid,$cid,(int)($args['limit']??20)),
            'recent_purchases'=>self::recentPurchases($wid,$cid,(int)($args['limit']??20)),
            'document_analytics'=>self::documentAnalytics($wid,$cid,$args),
            'sales_document_detail'=>self::salesDocumentDetail($wid,$cid,$args),
            'purchase_document_detail'=>self::purchaseDocumentDetail($wid,$cid,$args),
            'periodic_business_report'=>self::periodicBusinessReport($wid,$cid,$args),
            'copilot_capabilities'=>['version'=>AiCapabilityRegistry::VERSION,'skills'=>AiCapabilityRegistry::catalog(),'tools_count'=>count(self::descriptors())],
            'manufacturing_bom_read'=>self::manufacturingBomRead($wid,$cid,$args),
            'manufacturing_order_read'=>self::manufacturingOrderRead($wid,$cid,$args),
            'manufacturing_material_readiness'=>self::manufacturingMaterialReadiness($wid,$cid,$args),
            'erp_entity_catalog'=>AiUniversalOperations::catalog($wid,(int)$cid,(string)($args['domain']??'all'),!empty($args['include_schema'])),
            'erp_entity_search'=>AiUniversalOperations::search($wid,(int)$cid,$args),
            'erp_entity_read'=>AiUniversalOperations::read($wid,(int)$cid,$args),
            'erp_entity_report'=>AiUniversalOperations::report($wid,(int)$cid,$args),
            'erp_navigation_resolve'=>AiUniversalOperations::navigation($wid,(int)$cid,$args),
            'erp_entity_history'=>AiUniversalOperations::history($wid,(int)$cid,$args),
            'master_data_search'=>MasterDataDomain::search((string)($args['entity']??''),$wid,(int)$cid,(string)($args['query']??''),(int)($args['limit']??30)),
            'erp_report_export'=>AiReportBuilder::run($wid,(int)$cid,['kind'=>(string)($args['kind']??''),'format'=>(string)($args['format']??'csv'),'args'=>is_array($args['args']??null)?$args['args']:[]]),
            default=>throw new RuntimeException('tool_not_implemented')
        };
    }

    private static function manufacturingBomRead(int $wid,int $cid,array $args): array
    {
        $bomId=(int)($args['bom_id']??0);
        if($bomId>0){
            $bom=ProductionDomain::getBom($wid,$cid,$bomId);
            if(!$bom)throw new RuntimeException('manufacturing_bom_not_found');
            return [
                'evidence_kind'=>'LIVE_ERP_FACT',
                'bom'=>$bom,
                'valuation_implied'=>false,
                'cost_class'=>null,
                'gl_posting'=>'GL_BLOCKED',
                'note'=>'BOM is structural master data; WIP/FG GL is not posted from this tool',
            ];
        }
        $query=trim((string)($args['query']??''));
        $rows=ProductionDomain::listBoms($wid,$cid);
        if($query!==''){
            $q=mb_strtolower($query);
            $rows=array_values(array_filter($rows,static function($r)use($q){
                $hay=mb_strtolower(trim(($r['code']??'').' '.($r['output_name']??'').' '.($r['output_code']??'')));
                return $q===''||str_contains($hay,$q);
            }));
        }
        $limit=100;
        return [
            'evidence_kind'=>'LIVE_ERP_FACT',
            'count'=>count($rows),
            'rows'=>array_slice($rows,0,$limit),
            'gl_posting'=>'GL_BLOCKED',
        ];
    }

    private static function manufacturingOrderRead(int $wid,int $cid,array $args): array
    {
        $orderId=(int)($args['production_order_id']??($args['order_id']??0));
        if($orderId>0){
            $order=ManufacturingExecutionDomain::getOrder($wid,$cid,$orderId);
            if(!$order)throw new RuntimeException('manufacturing_order_not_found');
            $cost=self::manufacturingCostSurface($wid,$cid,$orderId);
            return [
                'evidence_kind'=>'LIVE_ERP_FACT',
                'order'=>$order,
                'cost_evidence'=>$cost,
                'cost_class'=>$cost['cost_class'],
                'gl_posting'=>'GL_BLOCKED',
                'gl_posted'=>false,
                'never_auto_post_wip_fg_gl'=>true,
            ];
        }
        $limit=max(1,min(100,(int)($args['limit']??50)));
        $rows=ManufacturingExecutionDomain::listOrders($wid,$cid,$limit);
        return [
            'evidence_kind'=>'LIVE_ERP_FACT',
            'count'=>count($rows),
            'rows'=>$rows,
            'gl_posting'=>'GL_BLOCKED',
            'note'=>'Pass production_order_id for cost_class (often UNVALUED) and GL_BLOCKED detail',
        ];
    }

    private static function manufacturingCostSurface(int $wid,int $cid,int $orderId): array
    {
        $rollup=ManufacturingCostEvidence::rollup($wid,$cid,$orderId);
        $t5=null;
        if(class_exists('CostingAccountingDomain',false)&&method_exists('CostingAccountingDomain','rollupProductionMaterialCost')){
            try{$t5=CostingAccountingDomain::rollupProductionMaterialCost($wid,$cid,$orderId);}
            catch(Throwable $e){$t5=['error'=>$e->getMessage()];}
        }
        $costClass=(string)($t5['classification']??$rollup['resolver_class']??'UNVALUED');
        if($costClass===''||$costClass==='BLOCKED')$costClass='UNVALUED';
        return [
            'cost_class'=>$costClass,
            'gl_posting'=>'GL_BLOCKED',
            'gl_valuation'=>(string)($t5['gl_valuation']??$rollup['gl_posting']??'BLOCKED'),
            'gl_posted'=>false,
            'never_auto_post_wip_fg_gl'=>true,
            'rollup'=>$rollup,
            't5_material_rollup'=>is_array($t5)?$t5:null,
            'honest_residual'=>'WIP/FG valuation may be UNVALUED; GL remains GL_BLOCKED (RC1 T5 policy)',
        ];
    }

    private static function manufacturingMaterialReadiness(int $wid,int $cid,array $args): array
    {
        $bomId=(int)($args['bom_id']??0);
        $planned=(float)($args['planned_qty']??0);
        $wh=(int)($args['warehouse_id']??0);
        if($bomId<1||$planned<=0||$wh<1){
            throw new RuntimeException('manufacturing_readiness_args_required');
        }
        $preview=ProductionDomain::preview($wid,$cid,$bomId,$planned,$wh);
        $mrp=ManufacturingExecutionDomain::mrpRecommendations($wid,$cid,$bomId,$planned,$wh);
        $unpriced=(int)($preview['unpriced_lines']??0);
        $estimate=(float)($preview['estimated_material_cost']??0);
        $materialClass=($unpriced>0||$estimate<=0.0)?'UNVALUED':'PROVISIONAL_ESTIMATE';
        return [
            'evidence_kind'=>'LIVE_ERP_FACT',
            'readiness'=>$preview,
            'mrp_recommendations'=>$mrp,
            'shortage_lines'=>(int)($preview['shortage_lines']??0),
            'unpriced_lines'=>$unpriced,
            'material_cost_estimate_class'=>$materialClass,
            'gl_posting'=>'GL_BLOCKED',
            'auto_po'=>false,
            'posting'=>'never',
            'note'=>'Recommendations never auto-create POs or post WIP/FG GL',
        ];
    }

    private static function semanticRouteIdentity(array $args): array
    {
        $key=strtolower(trim((string)($args['route_key']??'')));
        $planner=trim((string)($args['planner_version']??''));
        $contract=trim((string)($args['contract_version']??''));
        if(!preg_match('/^[a-f0-9]{64}$/',$key))throw new RuntimeException('semantic_route_key_invalid');
        if(!preg_match('/^[A-Za-z0-9._-]{1,80}$/',$planner))throw new RuntimeException('semantic_route_planner_invalid');
        if(!preg_match('/^[A-Za-z0-9._-]{1,80}$/',$contract))throw new RuntimeException('semantic_route_contract_invalid');
        return [$key,$planner,$contract];
    }

    private static function validateSemanticPlan(array $plan): array
    {
        $allowedIntents=[
            'company_snapshot','sales_total','purchase_total','totals',
            'recent_sales','recent_purchases','recent_both','trial_balance',
            'party_search','party_ledger','item_search','document_analytics','compare_periods'
        ];
        $allowedKeys=[
            'intent','query','limit','kind','period','months','date_from','date_to',
            'jalali_year','jalali_month','status_scope','group_by',
            'party_query','item_query','left_period','right_period','needs_entity_parse'
        ];
        foreach(array_keys($plan) as $k){
            if(!in_array((string)$k,$allowedKeys,true))throw new RuntimeException('semantic_plan_key_not_allowed');
            if(str_ends_with((string)$k,'_id'))throw new RuntimeException('semantic_plan_id_forbidden');
        }
        $intent=trim((string)($plan['intent']??''));
        if(!in_array($intent,$allowedIntents,true))throw new RuntimeException('semantic_plan_intent_invalid');
        $out=['intent'=>$intent];

        if(in_array($intent,['party_search','party_ledger','item_search'],true)){
            $q=trim((string)($plan['query']??''));
            if($q===''||mb_strlen($q)>190)throw new RuntimeException('semantic_plan_query_invalid');
            $out['query']=$q;$out['limit']=max(1,min(20,(int)($plan['limit']??5)));
            return $out;
        }
        if(in_array($intent,['recent_sales','recent_purchases','recent_both'],true)){
            $out['query']='';$out['limit']=max(1,min(20,(int)($plan['limit']??5)));return$out;
        }
        if(in_array($intent,['company_snapshot','sales_total','purchase_total','totals','trial_balance'],true)){
            return $out+['query'=>'','limit'=>5];
        }

        $kind=trim((string)($plan['kind']??''));
        if(!in_array($kind,['sales','purchases'],true))throw new RuntimeException('semantic_plan_kind_invalid');
        $out['kind']=$kind;
        $scope=trim((string)($plan['status_scope']??'all'));
        if(!in_array($scope,['all','confirmed','draft','approved','final'],true))throw new RuntimeException('semantic_plan_scope_invalid');
        $out['status_scope']=$scope;
        $period=trim((string)($plan['period']??'all'));
        $periods=['all','current_jalali_month','previous_jalali_month','current_jalali_year','previous_jalali_year','rolling_jalali_months','custom','custom_jalali_month'];
        if(!in_array($period,$periods,true))throw new RuntimeException('semantic_plan_period_invalid');
        $out['period']=$period;

        foreach(['party_query','item_query'] as $k){
            $q=trim((string)($plan[$k]??''));
            if(mb_strlen($q)>190)throw new RuntimeException('semantic_plan_entity_too_long');
            $out[$k]=$q;
        }

        if($period==='rolling_jalali_months')$out['months']=max(1,min(24,(int)($plan['months']??3)));
        if($period==='custom'){
            $a=trim((string)($plan['date_from']??''));$b=trim((string)($plan['date_to']??''));
            if($a===''||$b===''||mb_strlen($a)>20||mb_strlen($b)>20)throw new RuntimeException('semantic_plan_custom_dates_invalid');
            $out['date_from']=$a;$out['date_to']=$b;
        }
        if($period==='custom_jalali_month'){
            $y=(int)($plan['jalali_year']??0);$m=(int)($plan['jalali_month']??0);
            if($y<1300||$y>1499||$m<1||$m>12)throw new RuntimeException('semantic_plan_jalali_month_invalid');
            $out['jalali_year']=$y;$out['jalali_month']=$m;
        }

        if($intent==='document_analytics'){
            $group=trim((string)($plan['group_by']??'none'));
            if(!in_array($group,['none','party','item','jalali_month','status'],true))throw new RuntimeException('semantic_plan_group_invalid');
            $out['group_by']=$group;$out['limit']=max(1,min(50,(int)($plan['limit']??10)));
            $out['needs_entity_parse']=false;
            return$out;
        }

        $left=trim((string)($plan['left_period']??''));$right=trim((string)($plan['right_period']??''));
        if(!in_array($left,$periods,true)||!in_array($right,$periods,true)||$left==='all'||$right==='all')throw new RuntimeException('semantic_plan_compare_period_invalid');
        $out['left_period']=$left;$out['right_period']=$right;
        return$out;
    }

    private static function semanticRouteLookup(int $wid,array $args): array
    {
        [$key,$planner,$contract]=self::semanticRouteIdentity($args);
        if($contract!==self::AI_ROUTE_CONTRACT_VERSION)return ['hit'=>false,'reason'=>'contract_mismatch'];
        $st=pdo()->prepare("SELECT id,plan_json,confidence,hit_count,success_count,failure_count
            FROM ai_semantic_routes
            WHERE workspace_id=? AND route_key=? AND planner_version=? AND contract_version=? AND status='active'
            LIMIT 1");
        $st->execute([$wid,$key,$planner,$contract]);$r=$st->fetch();
        if(!$r)return ['hit'=>false];
        $plan=json_decode((string)$r['plan_json'],true);
        if(!is_array($plan)){
            pdo()->prepare("UPDATE ai_semantic_routes SET status='disabled',updated_at=NOW() WHERE id=? AND workspace_id=?")->execute([(int)$r['id'],$wid]);
            return ['hit'=>false,'reason'=>'invalid_plan_json'];
        }
        try{$plan=self::validateSemanticPlan($plan);}
        catch(Throwable $e){
            pdo()->prepare("UPDATE ai_semantic_routes SET status='disabled',failure_count=failure_count+1,updated_at=NOW() WHERE id=? AND workspace_id=?")->execute([(int)$r['id'],$wid]);
            return ['hit'=>false,'reason'=>'invalid_plan'];
        }
        pdo()->prepare("UPDATE ai_semantic_routes SET hit_count=hit_count+1,last_used_at=NOW(),updated_at=NOW() WHERE id=? AND workspace_id=?")->execute([(int)$r['id'],$wid]);
        return ['hit'=>true,'route_id'=>(int)$r['id'],'plan'=>$plan,'confidence'=>(float)$r['confidence'],
            'hit_count'=>(int)$r['hit_count']+1,'success_count'=>(int)$r['success_count'],'failure_count'=>(int)$r['failure_count']];
    }

    private static function semanticRouteRemember(int $wid,array $args): array
    {
        [$key,$planner,$contract]=self::semanticRouteIdentity($args);
        if($contract!==self::AI_ROUTE_CONTRACT_VERSION)throw new RuntimeException('semantic_route_contract_mismatch');
        $plan=$args['plan']??null;if(!is_array($plan))throw new RuntimeException('semantic_route_plan_required');
        $plan=self::validateSemanticPlan($plan);
        $source=trim((string)($args['source']??'llm_validated'));
        if(!in_array($source,['llm_validated','admin'],true))throw new RuntimeException('semantic_route_source_invalid');
        $confidence=max(0.50,min(0.99,(float)($args['confidence']??0.90)));
        $json=json_encode($plan,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR);
        $st=pdo()->prepare("INSERT INTO ai_semantic_routes
            (workspace_id,route_key,planner_version,contract_version,plan_json,source,status,confidence,hit_count,success_count,failure_count,last_used_at,created_at,updated_at)
            VALUES (?,?,?,?,?,?,'active',?,0,1,0,NOW(),NOW(),NOW())
            ON DUPLICATE KEY UPDATE success_count=success_count+1,last_used_at=NOW(),updated_at=NOW()");
        $st->execute([$wid,$key,$planner,$contract,$json,$source,$confidence]);
        $q=pdo()->prepare("SELECT id,status,confidence,success_count,failure_count FROM ai_semantic_routes
            WHERE workspace_id=? AND route_key=? AND planner_version=? AND contract_version=? LIMIT 1");
        $q->execute([$wid,$key,$planner,$contract]);$r=$q->fetch()?:[];
        return ['stored'=>true,'route_id'=>(int)($r['id']??0),'status'=>(string)($r['status']??'active'),
            'confidence'=>(float)($r['confidence']??$confidence),'success_count'=>(int)($r['success_count']??1),'failure_count'=>(int)($r['failure_count']??0)];
    }

    private static function semanticRouteFeedback(int $wid,array $args): array
    {
        [$key,$planner,$contract]=self::semanticRouteIdentity($args);
        if($contract!==self::AI_ROUTE_CONTRACT_VERSION)return ['updated'=>false,'reason'=>'contract_mismatch'];
        $success=filter_var($args['success']??false,FILTER_VALIDATE_BOOLEAN);
        if($success){
            $st=pdo()->prepare("UPDATE ai_semantic_routes SET success_count=success_count+1,
                confidence=LEAST(0.99900,confidence+0.01000),last_used_at=NOW(),updated_at=NOW()
                WHERE workspace_id=? AND route_key=? AND planner_version=? AND contract_version=? AND status='active'");
        }else{
            $st=pdo()->prepare("UPDATE ai_semantic_routes SET failure_count=failure_count+1,
                confidence=GREATEST(0.00000,confidence-0.20000),
                status=IF(failure_count+1>=3 OR confidence-0.20000<0.50000,'disabled',status),
                last_used_at=NOW(),updated_at=NOW()
                WHERE workspace_id=? AND route_key=? AND planner_version=? AND contract_version=?");
        }
        $st->execute([$wid,$key,$planner,$contract]);
        return ['updated'=>$st->rowCount()>0,'success'=>$success];
    }

    public static function storeProposal(int $wid,?int $cid,int $jobId,string $tool,array $args,string $summary='',string $idempotencyKey=''): int
    {
        $d=self::descriptor($tool);if(!$d||($d['mode']??'')!=='proposal')throw new RuntimeException('proposal_tool_not_allowed');
        if($tool==='propose_erp_operation'){$args=AiUniversalOperations::prepareProposal($wid,$cid,$args);$summary=self::proposalSummary($tool,$args);}
        if($tool==='propose_master_data_operation'){$args=MasterDataDomain::prepareProposal($wid,(int)$cid,$args);$summary=self::proposalSummary($tool,$args);}
        self::validateProposalArgs($wid,$cid,$tool,$args);
        $summary=trim($summary)?:self::proposalSummary($tool,$args);$idempotencyKey=trim($idempotencyKey);
        $key=$idempotencyKey!==''?mb_substr($idempotencyKey,0,190):null;
        $values=[$wid,$cid,$jobId,$tool,$key,json_encode($args,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),mb_substr($summary,0,500),(string)$d['risk']];
        if($idempotencyKey!==''){
            // Atomic under concurrent worker/API retries. LAST_INSERT_ID(id) makes
            // PDO return the existing Proposal id on the duplicate-key branch.
            $st=pdo()->prepare("INSERT INTO ai_action_proposals (workspace_id,company_id,job_id,tool_name,idempotency_key,arguments_json,summary,risk_level,requires_approval,status,proposed_at) VALUES (?,?,?,?,?,?,?,?,1,'proposed',NOW()) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
            $st->execute($values);return(int)pdo()->lastInsertId();
        }
        $st=pdo()->prepare("INSERT INTO ai_action_proposals (workspace_id,company_id,job_id,tool_name,idempotency_key,arguments_json,summary,risk_level,requires_approval,status,proposed_at) VALUES (?,?,?,?,?,?,?,?,1,'proposed',NOW())");
        $st->execute($values);
        return (int)pdo()->lastInsertId();
    }

    public static function executeProposal(array $proposal,int $userId): array
    {
        $args=json_decode((string)$proposal['arguments_json'],true);if(!is_array($args))throw new RuntimeException('پارامترهای عملیات نامعتبر است.');
        $wid=(int)$proposal['workspace_id'];$cid=$proposal['company_id']?(int)$proposal['company_id']:null;if(!$cid)throw new RuntimeException('شرکت عملیات مشخص نیست.');
        self::validateProposalArgs($wid,$cid,(string)$proposal['tool_name'],$args);
        return match($proposal['tool_name']){
            'propose_erp_operation'=>AiUniversalOperations::executeProposal($wid,$cid,$userId,$args),
            'propose_master_data_operation'=>MasterDataDomain::executeProposal($wid,$cid,$userId,$args),
            'create_sales_invoice_draft'=>self::createSalesDraft($wid,$cid,$userId,$args),
            'create_purchase_invoice_draft'=>self::createPurchaseDraft($wid,$cid,$userId,$args),
            'confirm_sales_order'=>self::confirmSalesOrderProposal($wid,$cid,$userId,$args),
            'reserve_sales_stock'=>SalesDomain::reserveStock($wid,$cid,$userId,$args),
            'deliver_sales_stock'=>SalesDomain::deliverStock($wid,$cid,$userId,$args),
            'create_o2c_invoice_from_delivery'=>self::createO2cInvoiceProposal($wid,$cid,$userId,$args),
            'create_warehouse_receipt'=>InventoryDomain::createReceipt($wid,$cid,$userId,$args),
            'create_trade_case'=>TradeDomain::createCase($wid,$cid,$userId,$args),
            'create_trade_shipment'=>TradeDomain::createShipment($wid,$cid,$userId,$args),
            'add_trade_cost'=>TradeDomain::addCost($wid,$cid,$userId,$args),
            'create_crm_activity'=>CrmDomain::createActivity($wid,$cid,$userId,$args),
            'create_crm_opportunity'=>CrmDomain::createOpportunity($wid,$cid,$userId,$args),
            'create_check'=>self::createCheck($wid,$cid,$userId,$args),
            'create_voucher_draft'=>self::createVoucherDraft($wid,$cid,$userId,$args),
            default=>throw new RuntimeException('اجرای این Tool هنوز پیاده‌سازی نشده است.')
        };
    }

    /**
     * Draft-only entry for native shell forms. Reuses proposal validation and the draft creators.
     * Never confirms, posts, reserves or moves stock or cash.
     */
    public static function createShellDraft(string $tool,int $wid,int $cid,int $userId,array $args): array
    {
        $permission=match($tool){
            'create_sales_invoice_draft'=>'accounting.sales.manage',
            'create_purchase_invoice_draft'=>'accounting.purchase.manage',
            'create_voucher_draft'=>'accounting.vouchers.manage',
            default=>throw new RuntimeException('shell_draft_not_allowed'),
        };
        if(Tenant::id()!==$wid||Tenant::actorId()!==$userId||!Tenant::can($permission))throw new RuntimeException('permission_denied');
        unset($args['p2p_exception_reason']);
        if($tool==='create_sales_invoice_draft'||$tool==='create_purchase_invoice_draft'){
            self::validateShellDocumentDraft($wid,$cid,$tool,$args);
        }else{
            self::validateProposalArgs($wid,$cid,$tool,$args);
        }
        $pdo=pdo();$owns=!$pdo->inTransaction();if($owns)$pdo->beginTransaction();
        try{
            $out=match($tool){
                'create_sales_invoice_draft'=>self::createSalesDraft($wid,$cid,$userId,$args+['notes'=>'']),
                'create_purchase_invoice_draft'=>self::createPurchaseDraft($wid,$cid,$userId,$args+['notes'=>'']),
                'create_voucher_draft'=>self::createVoucherDraft($wid,$cid,$userId,$args+['description'=>'']),
            };
            if($tool==='create_voucher_draft'){
                $pdo->prepare("UPDATE acc_vouchers SET source_type='shell_form',auto_generated=0 WHERE id=? AND workspace_id=? AND company_id=? AND status='draft'")->execute([(int)$out['id'],$wid,$cid]);
            }
            Audit::log('shell.draft.create',(string)$out['entity'],(int)$out['id'],'ایجاد پیش‌نویس از فرم',null,$out,['company_id'=>$cid]);
            if($owns)$pdo->commit();
            return $out;
        }catch(Throwable $e){if($owns&&$pdo->inTransaction())$pdo->rollBack();throw $e;}
    }

    private static function descriptor(string $name): ?array
    {
        foreach(self::descriptors() as $d)if($d['name']===$name)return$d;
        foreach(self::internalDescriptors() as $d)if($d['name']===$name)return$d;
        return null;
    }

    private static function internalDescriptors(): array
    {
        return [
            ['name'=>'semantic_route_lookup','mode'=>'internal','risk'=>'low'],
            ['name'=>'semantic_route_remember','mode'=>'internal','risk'=>'low'],
            ['name'=>'semantic_route_feedback','mode'=>'internal','risk'=>'low'],
        ];
    }

    private static function companySnapshot(int $wid,int $cid): array
    {
        self::assertCompany($wid,$cid);
        $st=pdo()->prepare("SELECT id,name,company_type,legal_personality,national_id,economic_code FROM companies WHERE workspace_id=? AND id=? LIMIT 1");$st->execute([$wid,$cid]);$company=$st->fetch();
        $counts=[];foreach(['acc_parties'=>'parties','acc_items'=>'items','acc_vouchers'=>'vouchers','acc_purchase_docs'=>'purchases','acc_sales_docs'=>'sales','acc_checks'=>'checks'] as $t=>$k){$q=pdo()->prepare("SELECT COUNT(*) FROM `$t` WHERE workspace_id=? AND company_id=?");$q->execute([$wid,$cid]);$counts[$k]=(int)$q->fetchColumn();}
        $sales=self::sum($wid,$cid,'acc_sales_docs','net_total');$purchases=self::sum($wid,$cid,'acc_purchase_docs','net_total');
        $q=pdo()->prepare("SELECT COALESCE(SUM(total_debit),0),COALESCE(SUM(total_credit),0) FROM acc_vouchers WHERE workspace_id=? AND company_id=? AND status IN ('approved','final')");$q->execute([$wid,$cid]);[$debit,$credit]=$q->fetch(PDO::FETCH_NUM)?:[0,0];
        return ['company'=>$company,'counts'=>$counts,'totals'=>['sales'=>(float)$sales,'purchases'=>(float)$purchases,'voucher_debit'=>(float)$debit,'voucher_credit'=>(float)$credit]];
    }

    private static function financialAnalysisBundle(int $wid,int $cid): array
    {
        $snapshot=self::companySnapshot($wid,$cid);
        $sales=self::recentSales($wid,$cid,4);
        $purchases=self::recentPurchases($wid,$cid,4);
        $trial=self::trialBalance($wid,$cid);

        $nonzero=array_values(array_filter($trial,static fn($r)=>
            abs((float)($r['debit']??0))>0.01 ||
            abs((float)($r['credit']??0))>0.01 ||
            abs((float)($r['balance']??0))>0.01
        ));
        usort($nonzero,static fn($a,$b)=>abs((float)($b['balance']??0))<=>abs((float)($a['balance']??0)));
        $top=array_slice($nonzero,0,8);

        $totalDebit=0.0;$totalCredit=0.0;
        foreach($trial as $row){$totalDebit+=(float)($row['debit']??0);$totalCredit+=(float)($row['credit']??0);}

        $salesRows=array_map(static fn($r)=>[
            $r['document_date']??null,$r['document_no']??null,$r['party_name']??null,
            (float)($r['net_total']??0),$r['workflow_status']??null
        ],$sales);
        $purchaseRows=array_map(static fn($r)=>[
            $r['document_date']??null,$r['document_no']??null,$r['party_name']??null,
            (float)($r['net_total']??0),$r['workflow_status']??null
        ],$purchases);
        $accountRows=array_map(static fn($r)=>[
            $r['code']??null,$r['name']??null,$r['account_type']??null,
            (float)($r['debit']??0),(float)($r['credit']??0),(float)($r['balance']??0)
        ],$top);

        return [
            'company'=>[
                'name'=>$snapshot['company']['name']??null,
                'counts'=>$snapshot['counts']??[],
                'totals'=>$snapshot['totals']??[],
            ],
            'sales'=>['fields'=>['date','no','party','net','status'],'rows'=>$salesRows],
            'purchases'=>['fields'=>['date','no','party','net','status'],'rows'=>$purchaseRows],
            'trial_balance'=>[
                'account_count'=>count($trial),
                'nonzero_count'=>count($nonzero),
                'total_debit'=>$totalDebit,
                'total_credit'=>$totalCredit,
                'difference'=>$totalDebit-$totalCredit,
                'fields'=>['code','name','type','debit','credit','balance'],
                'top_accounts'=>$accountRows,
            ],
        ];
    }

    private static function searchParties(int $wid,int $cid,string $query): array
    {
        $query=trim($query);if($query==='')return[];$like='%'.$query.'%';$st=pdo()->prepare("SELECT id,code,name,party_type,national_id,economic_code,mobile,credit_limit FROM acc_parties WHERE workspace_id=? AND company_id=? AND active=1 AND (name LIKE ? OR code LIKE ? OR national_id LIKE ? OR mobile LIKE ?) ORDER BY name LIMIT 30");$st->execute([$wid,$cid,$like,$like,$like,$like]);return$st->fetchAll();
    }

    private static function searchItems(int $wid,int $cid,string $query): array
    {
        $query=trim($query);if($query==='')return[];$like='%'.$query.'%';$st=pdo()->prepare("SELECT id,code,name,item_type,barcode,taxpayer_goods_id,purchase_price_1,min_stock,max_stock FROM acc_items WHERE workspace_id=? AND company_id=? AND active=1 AND (name LIKE ? OR code LIKE ? OR barcode LIKE ?) ORDER BY name LIMIT 30");$st->execute([$wid,$cid,$like,$like,$like]);return$st->fetchAll();
    }

    private static function trialBalance(int $wid,int $cid): array
    {
        $st=pdo()->prepare("SELECT a.id,a.code,a.name,a.account_type,COALESCE(SUM(CASE WHEN v.status IN ('approved','final') THEN l.debit ELSE 0 END),0) debit,COALESCE(SUM(CASE WHEN v.status IN ('approved','final') THEN l.credit ELSE 0 END),0) credit,COALESCE(SUM(CASE WHEN v.status IN ('approved','final') THEN l.debit-l.credit ELSE 0 END),0) balance FROM acc_accounts a LEFT JOIN acc_voucher_lines l ON l.account_id=a.id AND l.workspace_id=a.workspace_id LEFT JOIN acc_vouchers v ON v.id=l.voucher_id AND v.company_id=a.company_id AND v.workspace_id=a.workspace_id WHERE a.workspace_id=? AND a.company_id=? AND a.active=1 GROUP BY a.id,a.code,a.name,a.account_type ORDER BY a.code LIMIT 1000");$st->execute([$wid,$cid]);
        $rows=$st->fetchAll();
        $asOf=class_exists('Jalali')?Jalali::todayGregorian():(new \DateTimeImmutable('now', new \DateTimeZone('Asia/Tehran')))->format('Y-m-d');
        foreach($rows as &$row){$row['as_of_date']=$asOf;}
        unset($row);
        return $rows;
    }

    private static function partyLedger(int $wid,int $cid,int $partyId): array
    {
        self::assertOwned($wid,$cid,'acc_parties',$partyId);$st=pdo()->prepare("SELECT v.id voucher_id,v.voucher_no,v.voucher_date,v.description voucher_description,l.description,l.debit,l.credit,(l.debit-l.credit) movement FROM acc_voucher_lines l JOIN acc_vouchers v ON v.id=l.voucher_id AND v.workspace_id=l.workspace_id WHERE l.workspace_id=? AND v.company_id=? AND v.status IN ('approved','final') AND l.party_id=? ORDER BY v.voucher_date,v.id,l.line_no LIMIT 1000");$st->execute([$wid,$cid,$partyId]);$rows=$st->fetchAll();$balance=0;foreach($rows as &$r){$balance+=(float)$r['movement'];$r['running_balance']=$balance;}unset($r);return['party_id'=>$partyId,'balance'=>$balance,'rows'=>$rows];
    }

    private static function searchCashAccounts(int $wid,int $cid,string $query): array
    {
        $query=trim($query);if($query==='')return[];$like='%'.$query.'%';
        $st=pdo()->prepare("SELECT id,code,name,bank_name,account_kind,account_no,iban,opening_balance FROM acc_cash_accounts WHERE workspace_id=? AND company_id=? AND active=1 AND (name LIKE ? OR code LIKE ? OR bank_name LIKE ? OR account_no LIKE ? OR iban LIKE ?) ORDER BY name LIMIT 30");
        $st->execute([$wid,$cid,$like,$like,$like,$like,$like]);return$st->fetchAll();
    }

    private static function checkAnalytics(int $wid,int $cid,array $args): array
    {
        $direction=trim((string)($args['direction']??'all'));if(!in_array($direction,['all','receivable','payable'],true))$direction='all';
        $status=trim((string)($args['status']??'all'));if(!in_array($status,['all','open','received','paid','bounced','canceled'],true))$status='all';
        $due=trim((string)($args['due_scope']??'all'));if(!in_array($due,['all','overdue','upcoming_7'],true))$due='all';
        $limit=max(1,min(100,(int)($args['limit']??30)));
        $where=['c.workspace_id=?','c.company_id=?'];$params=[$wid,$cid];
        if($direction!=='all'){$where[]='c.direction=?';$params[]=$direction;}
        if($status!=='all'){$where[]='c.status=?';$params[]=$status;}
        if($due==='overdue'){$where[]="c.status='open'";$where[]='c.due_date IS NOT NULL';$where[]='c.due_date<CURDATE()';}
        elseif($due==='upcoming_7'){$where[]="c.status='open'";$where[]='c.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 7 DAY)';}
        $sql="SELECT c.id,c.direction,c.check_no,c.amount,c.due_date,c.status,c.notes,p.name party_name,a.name cash_name,a.bank_name
              FROM acc_checks c
              LEFT JOIN acc_parties p ON p.id=c.party_id AND p.workspace_id=c.workspace_id AND p.company_id=c.company_id
              LEFT JOIN acc_cash_accounts a ON a.id=c.cash_account_id AND a.workspace_id=c.workspace_id AND a.company_id=c.company_id
              WHERE ".implode(' AND ',$where)." ORDER BY (c.due_date IS NULL),c.due_date,c.id DESC LIMIT ".$limit;
        $st=pdo()->prepare($sql);$st->execute($params);$rows=$st->fetchAll();$total=0;
        foreach($rows as &$r){$total+=(float)($r['amount']??0);$r['due_date_fa']=AccountingRepository::faDate($r['due_date']??null);}unset($r);
        return ['direction'=>$direction,'status'=>$status,'due_scope'=>$due,'total_count'=>count($rows),'total_amount'=>$total,'rows'=>$rows];
    }

    private static function resolveDocumentIdFromSearch(array $rows,string $label): array
    {
        if(!$rows)return['status'=>'not_found','message'=>"هیچ $label با این عبارت پیدا نشد."];
        $unique=[];
        foreach($rows as $r){$id=(int)($r['id']??$r['sales_doc_id']??$r['purchase_doc_id']??0);if($id>0)$unique[$id]=$r;}
        if(count($unique)===1)return['status'=>'ok','id'=>(int)array_key_first($unique),'row'=>reset($unique)];
        $choices=[];
        foreach(array_slice($unique,0,8) as $r){
            $choices[]=[
                'id'=>(int)($r['id']??$r['sales_doc_id']??$r['purchase_doc_id']??0),
                'document_no'=>(string)($r['document_no']??''),
                'party_name'=>(string)($r['party_name']??$r['supplier_name']??''),
                'document_date'=>(string)($r['document_date']??''),
                'net_total'=>(float)($r['net_total']??0),
            ];
        }
        return['status'=>'ambiguous','message'=>"چند $label پیدا شد؛ یکی را با شماره سند مشخص کنید.",'choices'=>$choices];
    }

    private static function salesDocumentDetail(int $wid,int $cid,array $args): array
    {
        self::assertCompany($wid,$cid);
        $docId=(int)($args['sales_doc_id']??0);
        $query=trim((string)($args['query']??''));
        if($docId<=0&&$query!==''){
            $resolved=self::resolveDocumentIdFromSearch(SalesDomain::searchDocuments($wid,$cid,$query),'سند فروش');
            if(($resolved['status']??'')!=='ok')return$resolved;
            $docId=(int)$resolved['id'];
        }
        if($docId<=0)throw new RuntimeException('sales_doc_id_or_query_required');
        $doc=SalesDomain::document($wid,$cid,$docId);
        if(!$doc)throw new RuntimeException('سند فروش پیدا نشد.');
        $lines=[];
        foreach((array)($doc['lines']??[]) as $line){
            $lines[]=[
                'line_no'=>(int)($line['line_no']??0),'item_id'=>(int)($line['item_id']??0),
                'item_code'=>(string)($line['item_code']??''),'item_name'=>(string)($line['item_name']??''),
                'quantity'=>(float)($line['quantity']??0),'unit_price'=>(float)($line['unit_price']??0),
                'discount_amount'=>(float)($line['discount_amount']??0),'tax_amount'=>(float)($line['tax_amount']??0),
                'line_total'=>(float)($line['line_total']??0),
            ];
        }
        $out=[
            'sales_doc_id'=>$docId,'document_no'=>(string)($doc['document_no']??''),'doc_type'=>(string)($doc['doc_type']??''),
            'document_date'=>(string)($doc['document_date']??''),'due_date'=>(string)($doc['due_date']??''),
            'workflow_status'=>(string)($doc['workflow_status']??''),'party_id'=>(int)($doc['party_id']??0),
            'party_code'=>(string)($doc['party_code']??''),'party_name'=>(string)($doc['party_name']??''),
            'net_total'=>(float)($doc['net_total']??0),'tax_total'=>(float)($doc['tax_total']??0),
            'line_count'=>count($lines),'lines'=>$lines,
        ];
        if(!empty($args['include_fulfillment'])){
            try{$out['fulfillment']=SalesDomain::fulfillment($wid,$cid,['sales_doc_id'=>$docId]);}catch(Throwable $e){$out['fulfillment_error']=$e->getMessage();}
        }
        return$out;
    }

    private static function purchaseDocumentDetail(int $wid,int $cid,array $args): array
    {
        self::assertCompany($wid,$cid);
        $docId=(int)($args['purchase_doc_id']??0);
        $query=trim((string)($args['query']??''));
        if($docId<=0&&$query!==''){
            $resolved=self::resolveDocumentIdFromSearch(InventoryDomain::searchPurchaseDocuments($wid,$cid,$query),'سند خرید');
            if(($resolved['status']??'')!=='ok')return$resolved;
            $docId=(int)$resolved['id'];
        }
        if($docId<=0)throw new RuntimeException('purchase_doc_id_or_query_required');
        $doc=InventoryDomain::purchaseDocument($wid,$cid,$docId);
        if(!$doc)throw new RuntimeException('سند خرید پیدا نشد.');
        $lines=[];
        foreach((array)($doc['lines']??[]) as $line){
            $lines[]=[
                'line_no'=>(int)($line['line_no']??0),'item_id'=>(int)($line['item_id']??0),
                'item_code'=>(string)($line['item_code']??''),'item_name'=>(string)($line['item_name']??''),
                'quantity'=>(float)($line['quantity']??0),'unit_price'=>(float)($line['unit_price']??0),
                'line_total'=>(float)($line['line_total']??0),
            ];
        }
        return[
            'purchase_doc_id'=>$docId,'document_no'=>(string)($doc['document_no']??''),'doc_type'=>(string)($doc['doc_type']??''),
            'document_date'=>(string)($doc['document_date']??''),'workflow_status'=>(string)($doc['workflow_status']??''),
            'party_id'=>(int)($doc['party_id']??0),'supplier_name'=>(string)($doc['supplier_name']??''),
            'net_total'=>(float)($doc['net_total']??0),'line_count'=>count($lines),'lines'=>$lines,
        ];
    }

    private static function periodicBusinessReport(int $wid,int $cid,array $args): array
    {
        self::assertCompany($wid,$cid);
        $months=max(1,min(24,(int)($args['months']??1)));
        $includeChecks=!array_key_exists('include_checks',$args)||filter_var($args['include_checks'],FILTER_VALIDATE_BOOLEAN);
        return[
            'company_snapshot'=>self::companySnapshot($wid,$cid),
            'trial_balance'=>self::trialBalance($wid,$cid),
            'financial_analysis_bundle'=>self::financialAnalysisBundle($wid,$cid),
            'sales_current_jalali_month'=>self::documentAnalytics($wid,$cid,['kind'=>'sales','period'=>'current_jalali_month','group_by'=>'none','limit'=>15]),
            'purchases_current_jalali_month'=>self::documentAnalytics($wid,$cid,['kind'=>'purchases','period'=>'current_jalali_month','group_by'=>'none','limit'=>15]),
            'sales_rolling_months'=>self::documentAnalytics($wid,$cid,['kind'=>'sales','period'=>'rolling_jalali_months','months'=>$months,'group_by'=>'jalali_month','limit'=>12]),
            'checks_open'=>$includeChecks?self::checkAnalytics($wid,$cid,['direction'=>'all','status'=>'open','due_scope'=>'all','limit'=>25]):null,
        ];
    }

    private static function recentSales(int $wid,int $cid,int $limit): array
    {
        $limit=max(1,min(100,$limit));$st=pdo()->prepare("SELECT d.id,d.doc_type,d.document_no,d.document_date,d.due_date,d.net_total,d.workflow_status,d.taxpayer_status,p.name party_name FROM acc_sales_docs d LEFT JOIN acc_parties p ON p.id=d.party_id WHERE d.workspace_id=? AND d.company_id=? ORDER BY d.document_date DESC,d.id DESC LIMIT $limit");$st->execute([$wid,$cid]);return$st->fetchAll();
    }

    private static function recentPurchases(int $wid,int $cid,int $limit): array
    {
        $limit=max(1,min(100,$limit));$st=pdo()->prepare("SELECT d.id,d.doc_type,d.document_no,d.document_date,d.net_total,d.workflow_status,d.taxpayer_status,p.name party_name FROM acc_purchase_docs d LEFT JOIN acc_parties p ON p.id=d.party_id WHERE d.workspace_id=? AND d.company_id=? ORDER BY d.document_date DESC,d.id DESC LIMIT $limit");$st->execute([$wid,$cid]);return$st->fetchAll();
    }

    private static function documentAnalytics(int $wid,int $cid,array $args): array
    {
        self::assertCompany($wid,$cid);
        $kind=(string)($args['kind']??'');
        if(!in_array($kind,['sales','purchases'],true))throw new RuntimeException('analytics_kind_invalid');
        self::rejectAnalyticsTimezoneDatetime($args);

        $period=self::resolveAnalyticsPeriod($args);
        $scope=self::analyticsStatusScope($args);
        $group=(string)($args['group_by']??'none');
        if(!in_array($group,['none','party','item','jalali_month','status'],true))throw new RuntimeException('analytics_group_invalid');
        $limit=max(1,min(50,(int)($args['limit']??10)));

        $partyId=(int)($args['party_id']??0);
        $itemId=(int)($args['item_id']??0);
        $partyName=null;$itemName=null;
        if($partyId>0){
            self::assertOwned($wid,$cid,'acc_parties',$partyId);
            $partyName=self::ownedEntityName($wid,$cid,'acc_parties',$partyId);
        }
        if($itemId>0){
            self::assertOwned($wid,$cid,'acc_items',$itemId);
            $itemName=self::ownedEntityName($wid,$cid,'acc_items',$itemId);
        }

        $isSales=$kind==='sales';
        $docTable=$isSales?'acc_sales_docs':'acc_purchase_docs';
        $lineTable=$isSales?'acc_sales_lines':'acc_purchase_lines';
        $lineFk=$isSales?'sales_doc_id':'purchase_doc_id';

        $where=['d.workspace_id=?','d.company_id=?'];$params=[$wid,$cid];
        if(!empty($period['start_date'])){$where[]='d.document_date>=?';$params[]=$period['start_date'];}
        if(!empty($period['end_date'])){$where[]='d.document_date<=?';$params[]=$period['end_date'];}
        if($scope==='confirmed'){
            $where[]="d.workflow_status IN ('approved','final')";
        }elseif($scope!=='all'){
            $where[]='d.workflow_status=?';$params[]=$scope;
        }
        if($partyId>0){$where[]='d.party_id=?';$params[]=$partyId;}

        $from="`$docTable` d";
        if($itemId>0){
            $from.=" JOIN `$lineTable` l ON l.`$lineFk`=d.id AND l.workspace_id=d.workspace_id";
            $where[]='l.item_id=?';$params[]=$itemId;
        }
        $whereSql=implode(' AND ',$where);

        if($itemId>0){
            $taxExpr=$isSales?'COALESCE(SUM(l.tax_amount),0)':'0';
            $st=pdo()->prepare("SELECT COUNT(DISTINCT d.id) document_count,
                COALESCE(SUM(l.quantity*l.unit_price),0) total_before_discount,
                COALESCE(SUM(l.discount_amount),0) discount_total,
                $taxExpr tax_total,
                COALESCE(SUM(l.line_total),0) net_total,
                COALESCE(SUM(l.quantity),0) quantity_total
                FROM $from WHERE $whereSql");
        }else{
            $st=pdo()->prepare("SELECT COUNT(*) document_count,
                COALESCE(SUM(d.total_before_discount),0) total_before_discount,
                COALESCE(SUM(d.discount_total),0) discount_total,
                COALESCE(SUM(d.tax_total),0) tax_total,
                COALESCE(SUM(d.net_total),0) net_total
                FROM $from WHERE $whereSql");
        }
        $st->execute($params);$summary=$st->fetch()?:[];
        $summary=[
            'document_count'=>(int)($summary['document_count']??0),
            'total_before_discount'=>(float)($summary['total_before_discount']??0),
            'discount_total'=>(float)($summary['discount_total']??0),
            'tax_total'=>(float)($summary['tax_total']??0),
            'net_total'=>(float)($summary['net_total']??0),
        ]+($itemId>0?['quantity_total'=>(float)($summary['quantity_total']??0)]:[]);

        $recentLimit=max(1,min(20,$limit));
        $distinct=$itemId>0?'DISTINCT ':'';
        $st=pdo()->prepare("SELECT {$distinct}d.id,d.document_no,d.document_date,d.net_total,d.workflow_status,p.name party_name
            FROM $from LEFT JOIN acc_parties p
              ON p.id=d.party_id AND p.workspace_id=d.workspace_id AND p.company_id=d.company_id
            WHERE $whereSql ORDER BY d.document_date DESC,d.id DESC LIMIT $recentLimit");
        $st->execute($params);$recent=$st->fetchAll();
        foreach($recent as &$r){
            $r['id']=(int)$r['id'];$r['net_total']=(float)$r['net_total'];
            $r['jalali_date']=Jalali::fromGregorian((string)$r['document_date']);
        }unset($r);

        $groups=[];
        if($group==='party'){
            $amountExpr=$itemId>0?'COALESCE(SUM(l.line_total),0)':'COALESCE(SUM(d.net_total),0)';
            $st=pdo()->prepare("SELECT d.party_id,p.name label,COUNT(DISTINCT d.id) document_count,$amountExpr net_total
                FROM $from LEFT JOIN acc_parties p
                  ON p.id=d.party_id AND p.workspace_id=d.workspace_id AND p.company_id=d.company_id
                WHERE $whereSql
                GROUP BY d.party_id,p.name
                ORDER BY net_total DESC,document_count DESC LIMIT $limit");
            $st->execute($params);$groups=$st->fetchAll();
            foreach($groups as &$r){$r['party_id']=(int)$r['party_id'];$r['document_count']=(int)$r['document_count'];$r['net_total']=(float)$r['net_total'];}unset($r);
        }elseif($group==='status'){
            $amountExpr=$itemId>0?'COALESCE(SUM(l.line_total),0)':'COALESCE(SUM(d.net_total),0)';
            $st=pdo()->prepare("SELECT d.workflow_status `key`,d.workflow_status label,COUNT(DISTINCT d.id) document_count,$amountExpr net_total
                FROM $from WHERE $whereSql
                GROUP BY d.workflow_status ORDER BY net_total DESC");
            $st->execute($params);$groups=$st->fetchAll();
            foreach($groups as &$r){$r['document_count']=(int)$r['document_count'];$r['net_total']=(float)$r['net_total'];}unset($r);
        }elseif($group==='item'){
            $groupFrom="`$docTable` d JOIN `$lineTable` l ON l.`$lineFk`=d.id AND l.workspace_id=d.workspace_id";
            $st=pdo()->prepare("SELECT l.item_id,i.name label,i.code,COUNT(DISTINCT d.id) document_count,
                    COALESCE(SUM(l.quantity),0) quantity,COALESCE(SUM(l.line_total),0) line_total
                FROM $groupFrom
                LEFT JOIN acc_items i ON i.id=l.item_id AND i.workspace_id=d.workspace_id AND i.company_id=d.company_id
                WHERE $whereSql
                GROUP BY l.item_id,i.name,i.code
                ORDER BY line_total DESC,quantity DESC LIMIT $limit");
            $st->execute($params);$groups=$st->fetchAll();
            foreach($groups as &$r){
                $r['item_id']=(int)$r['item_id'];$r['document_count']=(int)$r['document_count'];
                $r['quantity']=(float)$r['quantity'];$r['line_total']=(float)$r['line_total'];
            }unset($r);
        }elseif($group==='jalali_month'){
            $amountExpr=$itemId>0?'l.line_total':'d.net_total';
            $st=pdo()->prepare("SELECT d.id,d.document_date,$amountExpr metric_amount FROM $from
                WHERE $whereSql ORDER BY d.document_date,d.id");
            $st->execute($params);$bucket=[];
            foreach($st->fetchAll() as $r){
                $j=Jalali::fromGregorian((string)$r['document_date']);$key=substr($j,0,7);
                if(!isset($bucket[$key]))$bucket[$key]=['key'=>$key,'label'=>$key,'document_count'=>0,'net_total'=>0.0,'_docs'=>[]];
                $bucket[$key]['_docs'][(int)$r['id']]=1;
                $bucket[$key]['net_total']+=(float)$r['metric_amount'];
            }
            foreach($bucket as &$b){$b['document_count']=count($b['_docs']);unset($b['_docs']);}unset($b);
            ksort($bucket,SORT_STRING);$groups=array_values($bucket);
            if(count($groups)>$limit)$groups=array_slice($groups,-$limit);
        }

        return [
            'kind'=>$kind,
            'period'=>$period,
            'filters'=>[
                'status_scope'=>$scope,
                'status_label'=>self::analyticsScopeLabel($scope),
                'group_by'=>$group,
                'party_id'=>$partyId?:null,'party_name'=>$partyName,
                'item_id'=>$itemId?:null,'item_name'=>$itemName,
            ],
            'summary'=>$summary,
            'groups'=>$groups,
            'recent'=>$recent,
            'notes'=>[
                'amount_unit'=>'IRR',
                'scope_semantics'=>'all شامل draft/approved/final است؛ confirmed فقط approved+final است.',
                'item_scope'=>'در فیلتر کالا، summary از ردیف‌های همان کالا محاسبه می‌شود نه کل مبلغ فاکتور.',
                'safety'=>'Entityها با مالکیت workspace/company اعتبارسنجی می‌شوند و SQL identifiers از allowlist ثابت هستند.',
            ],
        ];
    }

    private static function analyticsStatusScope(array $args): string
    {
        $legacy=(string)($args['workflow_status']??'all');
        if(!in_array($legacy,['all','draft','approved','final'],true))throw new RuntimeException('analytics_status_invalid');
        $scope=trim((string)($args['status_scope']??''));
        if($scope==='')$scope=$legacy;
        if(!in_array($scope,['all','confirmed','draft','approved','final'],true))throw new RuntimeException('analytics_status_scope_invalid');
        if($legacy!=='all' && $scope!==$legacy)throw new RuntimeException('analytics_status_conflict');
        return $scope;
    }

    private static function analyticsScopeLabel(string $scope): string
    {
        return match($scope){
            'confirmed'=>'قطعی (approved + final)',
            'draft'=>'فقط draft',
            'approved'=>'فقط approved',
            'final'=>'فقط final',
            default=>'همه وضعیت‌ها (draft + approved + final)',
        };
    }

    private static function ownedEntityName(int $wid,int $cid,string $table,int $id): ?string
    {
        if(!in_array($table,['acc_parties','acc_items'],true))throw new RuntimeException('analytics_entity_table_invalid');
        $st=pdo()->prepare("SELECT name FROM `$table` WHERE workspace_id=? AND company_id=? AND id=? LIMIT 1");
        $st->execute([$wid,$cid,$id]);$name=$st->fetchColumn();
        return $name!==false?(string)$name:null;
    }

    private static function resolveAnalyticsPeriod(array $args): array
    {
        $period=(string)($args['period']??'all');
        $allowed=['all','current_jalali_month','previous_jalali_month','current_jalali_year','previous_jalali_year','rolling_jalali_months','custom','custom_jalali_month'];
        if(!in_array($period,$allowed,true))throw new RuntimeException('analytics_period_invalid');

        $today=Jalali::todayGregorian();
        [$gy,$gm,$gd]=array_map('intval',explode('-',$today));
        [$jy,$jm,$jd]=Jalali::toJalali($gy,$gm,$gd);
        $start=null;$end=null;$label='همه دوره‌ها';

        if($period==='current_jalali_month'){
            $start=self::jalaliDate($jy,$jm,1);$end=$today;
            $label=Jalali::monthName($jm).' '.$jy.' (تا '.Jalali::today().')';
        }elseif($period==='previous_jalali_month'){
            [$y,$m]=self::shiftJalaliMonth($jy,$jm,-1);
            $start=self::jalaliDate($y,$m,1);$end=self::jalaliDate($y,$m,Jalali::monthLength($y,$m));
            $label=Jalali::monthName($m).' '.$y;
        }elseif($period==='current_jalali_year'){
            $start=self::jalaliDate($jy,1,1);$end=$today;$label='سال '.$jy.' (تا '.Jalali::today().')';
        }elseif($period==='previous_jalali_year'){
            $y=$jy-1;$start=self::jalaliDate($y,1,1);$end=self::jalaliDate($y,12,Jalali::monthLength($y,12));$label='سال '.$y;
        }elseif($period==='rolling_jalali_months'){
            $months=max(1,min(24,(int)($args['months']??3)));[$y,$m]=self::shiftJalaliMonth($jy,$jm,-($months-1));
            $start=self::jalaliDate($y,$m,1);$end=$today;$label=$months.' ماه اخیر تا '.Jalali::today();
        }elseif($period==='custom_jalali_month'){
            $y=(int)($args['jalali_year']??0);$m=(int)($args['jalali_month']??0);
            if($y<1300||$y>1499||$m<1||$m>12)throw new RuntimeException('analytics_jalali_month_invalid');
            $start=self::jalaliDate($y,$m,1);$end=self::jalaliDate($y,$m,Jalali::monthLength($y,$m));$label=Jalali::monthName($m).' '.$y;
        }elseif($period==='custom'){
            $start=AccountingRepository::date((string)($args['date_from']??''));$end=AccountingRepository::date((string)($args['date_to']??''));
            if(!$start||!$end)throw new RuntimeException('analytics_custom_dates_required');
            if(!self::validIsoDate($start)||!self::validIsoDate($end))throw new RuntimeException('analytics_custom_date_invalid');
            if($start>$end)throw new RuntimeException('analytics_date_order_invalid');
            $days=(int)floor((strtotime($end.' 00:00:00')-strtotime($start.' 00:00:00'))/86400);
            if($days>3660)throw new RuntimeException('analytics_range_too_large');
            $label='از '.Jalali::fromGregorian($start).' تا '.Jalali::fromGregorian($end);
        }

        return [
            'key'=>$period,'start_date'=>$start,'end_date'=>$end,'label'=>$label,
            'jalali_start'=>$start?Jalali::fromGregorian($start):null,
            'jalali_end'=>$end?Jalali::fromGregorian($end):null,
        ];
    }

    private static function validIsoDate(string $date): bool
    {
        $dt=DateTime::createFromFormat('!Y-m-d',$date);
        return $dt instanceof DateTime && $dt->format('Y-m-d')===$date;
    }

    /** Reject datetime strings that include a timezone offset; calendar dates must not shift. */
    private static function rejectAnalyticsTimezoneDatetime(array $args): void
    {
        foreach(['date_from','date_to'] as $key){
            $raw=trim((string)($args[$key]??''));
            if($raw!=='' && self::isTimezoneDatetime($raw)){
                throw new RuntimeException('analytics_datetime_tz_rejected');
            }
        }
    }

    public static function isTimezoneDatetime(string $raw): bool
    {
        $raw=trim($raw);
        if($raw==='')return false;
        return (bool)preg_match('/^\d{4}-\d{2}-\d{2}[T ]\d{2}:\d{2}(?::\d{2})?(?:\.\d+)?(?:Z|[+-]\d{2}:?\d{2})$/i',$raw);
    }

    private static function shiftJalaliMonth(int $y,int $m,int $delta): array
    {
        $index=$y*12+($m-1)+$delta;
        $ny=intdiv($index,12);$nm=($index%12)+1;
        if($nm<=0){$nm+=12;$ny--;}
        return [$ny,$nm];
    }

    private static function jalaliDate(int $y,int $m,int $d): string
    {
        [$gy,$gm,$gd]=Jalali::toGregorian($y,$m,$d);
        return sprintf('%04d-%02d-%02d',$gy,$gm,$gd);
    }

    private static function validateProposalArgs(int $wid,?int $cid,string $tool,array $args): void
    {
        if(!$cid)throw new RuntimeException('company_context_required');self::assertCompany($wid,$cid);
        if($tool==='propose_erp_operation'){AiUniversalOperations::validateStoredProposal($wid,$cid,$args);return;}
        if($tool==='propose_master_data_operation'){MasterDataDomain::validateStoredProposal($wid,(int)$cid,$args);return;}
        if($tool==='create_sales_invoice_draft'){
            self::assertOwned($wid,$cid,'acc_parties',(int)($args['party_id']??0));
            $docType=trim((string)($args['doc_type']??'invoice'));
            if(!in_array($docType,['preinvoice','invoice','return'],true))throw new RuntimeException('نوع سند فروش نامعتبر است.');
            $lines=(array)($args['lines']??[]);if(!$lines)throw new RuntimeException('حداقل یک ردیف فاکتور لازم است.');
            foreach($lines as $l){self::assertOwned($wid,$cid,'acc_items',(int)($l['item_id']??0));if((float)($l['quantity']??0)<=0)throw new RuntimeException('مقدار فاکتور باید بیشتر از صفر باشد.');if((float)($l['unit_price']??0)<0)throw new RuntimeException('قیمت واحد نامعتبر است.');}
        }elseif($tool==='create_purchase_invoice_draft'){
            self::assertOwned($wid,$cid,'acc_parties',(int)($args['party_id']??0));
            $docType=trim((string)($args['doc_type']??'purchase_invoice_goods'));
            if(!in_array($docType,['purchase_invoice_goods','purchase_invoice_service'],true))throw new RuntimeException('نوع فاکتور خرید نامعتبر است.');
            $lines=(array)($args['lines']??[]);if(!$lines)throw new RuntimeException('حداقل یک ردیف فاکتور خرید لازم است.');
            foreach($lines as $l){
                self::assertOwned($wid,$cid,'acc_items',(int)($l['item_id']??0));
                if((float)($l['quantity']??0)<=0)throw new RuntimeException('مقدار خرید باید بیشتر از صفر باشد.');
                if((float)($l['unit_price']??0)<0)throw new RuntimeException('قیمت واحد خرید نامعتبر است.');
                if((float)($l['discount_amount']??0)<0)throw new RuntimeException('تخفیف خرید نامعتبر است.');
            }
        }elseif($tool==='confirm_sales_order'){
            $docId=(int)($args['sales_doc_id']??0);if($docId<1)throw new RuntimeException('شناسه سند فروش نامعتبر است.');
            $doc=SalesDomain::document($wid,$cid,$docId);if(!$doc)throw new RuntimeException('سند فروش پیدا نشد.');
            if((string)$doc['workflow_status']!=='draft')throw new RuntimeException('فقط پیش‌نویس قابل تأیید است.');
        }elseif($tool==='reserve_sales_stock'){
            SalesDomain::normalizeReservationArgs($wid,$cid,$args);
        }elseif($tool==='deliver_sales_stock'){
            SalesDomain::normalizeDeliveryArgs($wid,$cid,$args);
        }elseif($tool==='create_o2c_invoice_from_delivery'){
            $docId=(int)($args['sales_doc_id']??0);$delId=(int)($args['delivery_id']??0);
            if($docId<1||$delId<1)throw new RuntimeException('شناسه سند/تحویل نامعتبر است.');
            $doc=SalesDomain::document($wid,$cid,$docId);if(!$doc)throw new RuntimeException('سند فروش پیدا نشد.');
            OrderToCashDomain::requireFulfillableStatus($doc);
            $lines=(array)($args['lines']??[]);if(!$lines)throw new RuntimeException('حداقل یک ردیف فاکتور لازم است.');
        }elseif($tool==='create_warehouse_receipt'){
            InventoryDomain::validateReceiptArgs($wid,$cid,$args);
        }elseif($tool==='create_trade_case'){
            TradeDomain::normalizeCaseArgs($wid,$cid,$args,true);
        }elseif($tool==='create_trade_shipment'){
            TradeDomain::normalizeShipmentArgs($wid,$cid,$args);
        }elseif($tool==='add_trade_cost'){
            TradeDomain::normalizeCostArgs($wid,$cid,$args);
        }elseif($tool==='create_crm_activity'){
            CrmDomain::normalizeActivityArgs($wid,$cid,$args);
        }elseif($tool==='create_crm_opportunity'){
            CrmDomain::normalizeOpportunityArgs($wid,$cid,$args);
        }elseif($tool==='create_check'){
            $direction=trim((string)($args['direction']??''));if(!in_array($direction,['receivable','payable'],true))throw new RuntimeException('نوع چک نامعتبر است.');
            $checkNo=trim((string)($args['check_no']??''));if($checkNo===''||mb_strlen($checkNo)>100)throw new RuntimeException('شماره چک نامعتبر است.');
            if((float)($args['amount']??0)<=0)throw new RuntimeException('مبلغ چک باید بیشتر از صفر باشد.');
            $due=AccountingRepository::date((string)($args['due_date']??''));if(!$due)throw new RuntimeException('تاریخ سررسید چک نامعتبر است.');
            if(!empty($args['party_id']))self::assertOwned($wid,$cid,'acc_parties',(int)$args['party_id']);
            if(!empty($args['cash_account_id']))self::assertOwned($wid,$cid,'acc_cash_accounts',(int)$args['cash_account_id']);
        }elseif($tool==='create_voucher_draft'){
            $lines=(array)($args['lines']??[]);if(count($lines)<2)throw new RuntimeException('سند حداقل دو آرتیکل لازم دارد.');$d=0;$c=0;
            foreach($lines as $l){self::assertOwned($wid,$cid,'acc_accounts',(int)($l['account_id']??0));$x=max(0,(float)($l['debit']??0));$y=max(0,(float)($l['credit']??0));if(($x>0&&$y>0)||($x<=0&&$y<=0))throw new RuntimeException('هر آرتیکل باید فقط بدهکار یا بستانکار باشد.');$d+=$x;$c+=$y;if(!empty($l['party_id']))self::assertOwned($wid,$cid,'acc_parties',(int)$l['party_id']);}
            if(abs($d-$c)>0.01)throw new RuntimeException('سند پیشنهادی بالانس نیست.');
        }
    }

    private static function proposalSummary(string $tool,array $args): string
    {
        return match($tool){
            'create_sales_invoice_draft'=>'ایجاد پیش‌نویس فاکتور فروش با '.count((array)($args['lines']??[])).' ردیف',
            'create_purchase_invoice_draft'=>'ایجاد پیش‌نویس فاکتور خرید با '.count((array)($args['lines']??[])).' ردیف',
            'confirm_sales_order'=>'تأیید سفارش فروش #'.(int)($args['sales_doc_id']??0),
            'reserve_sales_stock'=>'رزرو موجودی سند فروش #'.(int)($args['sales_doc_id']??0).' از انبار #'.(int)($args['warehouse_id']??0),
            'deliver_sales_stock'=>'تحویل موجودی رزروشده سند فروش #'.(int)($args['sales_doc_id']??0).' از انبار #'.(int)($args['warehouse_id']??0),
            'create_o2c_invoice_from_delivery'=>'پیش‌نویس فاکتور O2C از تحویل #'.(int)($args['delivery_id']??0).' برای سند #'.(int)($args['sales_doc_id']??0),
            'create_warehouse_receipt'=>'ثبت رسید انبار از سند خرید #'.(int)($args['purchase_doc_id']??0).' با '.count((array)($args['lines']??[])).' ردیف',
            'create_trade_case'=>'ایجاد پرونده بازرگانی برای سند خرید #'.(int)($args['purchase_doc_id']??0),
            'create_trade_shipment'=>'ثبت Shipment برای پرونده #'.(int)($args['trade_case_id']??0),
            'add_trade_cost'=>'ثبت هزینه '.(string)($args['basis']??'').' '.(string)($args['cost_type']??'').' برای پرونده #'.(int)($args['trade_case_id']??0),
            'create_crm_activity'=>'ثبت پیگیری CRM برای طرف حساب #'.(int)($args['party_id']??0),
            'create_crm_opportunity'=>'ثبت فرصت CRM برای طرف حساب #'.(int)($args['party_id']??0),
            'create_check'=>'ثبت چک '.((string)($args['direction']??'')==='payable'?'پرداختنی':'دریافتنی').' شماره '.(string)($args['check_no']??''),
            'create_voucher_draft'=>'ایجاد پیش‌نویس سند حسابداری با '.count((array)($args['lines']??[])).' آرتیکل',
            'propose_erp_operation'=>(match((string)($args['operation']??'')){'create'=>'ایجاد','update'=>'ویرایش','archive'=>'بایگانی','transition'=>'تغییر وضعیت','review'=>'بررسی',default=>'عملیات'}).' '.(string)($args['entity_title']??$args['entity']??'رکورد').' — '.(string)($args['target_label']??'رکورد جدید'),
            'propose_master_data_operation'=>(match((string)($args['operation']??'')){'create'=>'ایجاد','update'=>'ویرایش','archive'=>'بایگانی',default=>'عملیات'}).' '.(string)($args['entity_title']??$args['entity']??'اطلاعات پایه').' — '.(string)($args['target_label']??'رکورد جدید'),
            default=>'عملیات پیشنهادی ایجنت'
        };
    }

    private static function confirmSalesOrderProposal(int $wid,int $cid,int $userId,array $args): array
    {
        $salesDocId=(int)($args['sales_doc_id']??0);
        OrderToCashDomain::confirmOrder($wid,$cid,$userId,$salesDocId);
        return ['entity'=>'acc_sales_docs','id'=>$salesDocId,'status'=>'approved'];
    }

    private static function createO2cInvoiceProposal(int $wid,int $cid,int $userId,array $args): array
    {
        $salesDocId=(int)($args['sales_doc_id']??0);$deliveryId=(int)($args['delivery_id']??0);
        $rawLines=[];
        foreach((array)($args['lines']??[]) as $l){
            if(!is_array($l))continue;
            $lineId=(int)($l['sales_line_id']??0);if($lineId<1)continue;
            $rawLines[$lineId]=['quantity'=>(string)($l['quantity']??'0')];
        }
        $idem=trim((string)($args['idempotency_key']??''));
        return OrderToCashDomain::createInvoiceFromDelivery($wid,$cid,$userId,$salesDocId,$deliveryId,$rawLines,$idem)+['entity'=>'acc_sales_docs'];
    }

    private static function validateShellDocumentDraft(int $wid,int $cid,string $tool,array $args): void
    {
        self::assertCompany($wid,$cid);
        self::assertOwned($wid,$cid,'acc_parties',(int)($args['party_id']??0));
        self::assertOptionalOwned($wid,$cid,'acc_warehouses',(int)($args['warehouse_id']??0));
        self::assertOptionalOwned($wid,$cid,'acc_cost_centers',(int)($args['cost_center_id']??0));
        self::assertOptionalOwned($wid,$cid,'acc_projects',(int)($args['project_id']??0));
        $lines=(array)($args['lines']??[]);
        if($tool==='create_sales_invoice_draft'){
            $docType=trim((string)($args['doc_type']??'invoice'));
            if(!in_array($docType,['preinvoice','invoice','return'],true))throw new RuntimeException('نوع سند فروش نامعتبر است.');
            if(!$lines)throw new RuntimeException('حداقل یک ردیف فاکتور لازم است.');
            foreach($lines as $l){
                self::assertOwned($wid,$cid,'acc_items',(int)($l['item_id']??0));
                if((float)($l['quantity']??0)<=0)throw new RuntimeException('مقدار فاکتور باید بیشتر از صفر باشد.');
                if((float)($l['unit_price']??0)<0)throw new RuntimeException('قیمت واحد نامعتبر است.');
            }
            return;
        }
        $docType=trim((string)($args['doc_type']??'purchase_invoice_goods'));
        if(!in_array($docType,PurchaseDocumentDomain::TYPES,true))throw new RuntimeException('نوع سند خرید نامعتبر است.');
        if(!$lines)throw new RuntimeException($docType==='purchase_order_goods'?'حداقل یک ردیف سفارش خرید لازم است.':'حداقل یک ردیف فاکتور خرید لازم است.');
        foreach($lines as $l){
            self::assertOwned($wid,$cid,'acc_items',(int)($l['item_id']??0));
            if((float)($l['quantity']??0)<=0)throw new RuntimeException('مقدار خرید باید بیشتر از صفر باشد.');
            if((float)($l['unit_price']??0)<0)throw new RuntimeException('قیمت واحد خرید نامعتبر است.');
            if((float)($l['discount_amount']??0)<0)throw new RuntimeException('تخفیف خرید نامعتبر است.');
            if($docType==='purchase_order_goods'&&(float)($l['discount_amount']??0)!=0.0)throw new RuntimeException('سفارش خرید برای تطبیق سه‌طرفه نباید تخفیف داشته باشد.');
        }
    }

    private static function taxpayerStatus($value): string
    {
        $status=trim((string)($value??'not_sent'));
        if($status==='')$status='not_sent';
        if(!in_array($status,['not_sent','waiting','approved','rejected','canceled'],true))throw new RuntimeException('وضعیت مودیان نامعتبر است.');
        return $status;
    }

    private static function createSalesDraft(int $wid,int $cid,int $userId,array $args): array
    {
        $date=AccountingRepository::date((string)($args['document_date']??''))?:date('Y-m-d');$due=AccountingRepository::date((string)($args['due_date']??''));$party=(int)$args['party_id'];$lines=(array)$args['lines'];
        $docType=trim((string)($args['doc_type']??'invoice'));
        if(!in_array($docType,['preinvoice','invoice','return'],true))throw new RuntimeException('نوع سند فروش نامعتبر است.');
        $taxpayer=self::taxpayerStatus($args['taxpayer_status']??'not_sent');
        $warehouse=self::optionalOwnedId($wid,$cid,'acc_warehouses',(int)($args['warehouse_id']??0));
        $costCenter=self::optionalOwnedId($wid,$cid,'acc_cost_centers',(int)($args['cost_center_id']??0));
        $project=self::optionalOwnedId($wid,$cid,'acc_projects',(int)($args['project_id']??0));
        $no='AI-SAL-'.date('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(2)));
        $gross=0;$discount=0;$tax=0;$valid=[];foreach($lines as $l){$qty=(float)$l['quantity'];$price=(float)$l['unit_price'];$base=$qty*$price;$disc=max(0,min($base,(float)($l['discount_amount']??0)));$taxPct=max(0,min(100,(float)($l['tax_percent']??0)));$taxAmt=max(0,($base-$disc)*$taxPct/100);$total=$base-$disc+$taxAmt;$gross+=$base;$discount+=$disc;$tax+=$taxAmt;$valid[]=[$l,$taxAmt,$total,$taxPct];}
        $net=$gross-$discount+$tax;$pdo=pdo();
        $pdo->prepare("INSERT INTO acc_sales_docs (workspace_id,company_id,doc_type,document_no,document_date,due_date,party_id,warehouse_id,cost_center_id,project_id,notes,workflow_status,taxpayer_status,total_before_discount,discount_total,tax_total,net_total,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,'draft',?,?,?,?,?,?,NOW(),NOW())")
            ->execute([$wid,$cid,$docType,$no,$date,$due,$party,$warehouse,$costCenter,$project,trim((string)($args['notes']??'')),$taxpayer,$gross,$discount,$tax,$net,$userId]);$id=(int)$pdo->lastInsertId();
        $ins=$pdo->prepare("INSERT INTO acc_sales_lines (workspace_id,sales_doc_id,line_no,item_id,warehouse_id,cost_center_id,project_id,description,quantity,unit_price,discount_amount,tax_percent,tax_amount,line_total,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,NOW())");$n=1;
        foreach($valid as [$l,$taxAmt,$total,$taxPct])$ins->execute([$wid,$id,$n++,(int)$l['item_id'],$warehouse,$costCenter,$project,trim((string)($l['description']??'')),(float)$l['quantity'],(float)$l['unit_price'],max(0,(float)($l['discount_amount']??0)),$taxPct,$taxAmt,$total]);
        return ['entity'=>'acc_sales_docs','id'=>$id,'document_no'=>$no,'doc_type'=>$docType,'net_total'=>$net,'status'=>'draft'];
    }

    private static function createPurchaseDraft(int $wid,int $cid,int $userId,array $args): array
    {
        $date=AccountingRepository::date((string)($args['document_date']??''))?:date('Y-m-d');$party=(int)$args['party_id'];$lines=(array)$args['lines'];
        $docType=trim((string)($args['doc_type']??'purchase_invoice_goods'));$no='AI-PUR-'.date('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(2)));
        if(!in_array($docType,PurchaseDocumentDomain::TYPES,true))throw new RuntimeException('نوع سند خرید نامعتبر است.');
        $exceptionReason=trim((string)($args['p2p_exception_reason']??''));
        PurchaseMatchingDomain::assertManualGoodsInvoiceAllowed($wid,$cid,$userId,$docType,'ai_tool',$exceptionReason);
        $isService=str_contains($docType,'service');
        $warehouse=$isService?null:self::optionalOwnedId($wid,$cid,'acc_warehouses',(int)($args['warehouse_id']??0));
        $costCenter=self::optionalOwnedId($wid,$cid,'acc_cost_centers',(int)($args['cost_center_id']??0));
        $project=self::optionalOwnedId($wid,$cid,'acc_projects',(int)($args['project_id']??0));
        $taxpayer=self::taxpayerStatus($args['taxpayer_status']??'not_sent');
        $gross=0;$discount=0;$net=0;$valid=[];
        foreach($lines as $l){
            $qty=(float)$l['quantity'];$price=max(0,(float)$l['unit_price']);$base=$qty*$price;
            $disc=max(0,min($base,(float)($l['discount_amount']??0)));$total=max(0,$base-$disc);
            $gross+=$base;$discount+=$disc;$net+=$total;$valid[]=[$l,$total];
        }
        $pdo=pdo();$ownsTransaction=!$pdo->inTransaction();if($ownsTransaction)$pdo->beginTransaction();
        try{
            $pdo->prepare("INSERT INTO acc_purchase_docs (workspace_id,company_id,doc_type,document_no,document_date,party_id,warehouse_id,cost_center_id,project_id,notes,workflow_status,taxpayer_status,total_before_discount,discount_total,net_total,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,'draft',?,?,?,?,?,NOW(),NOW())")
                ->execute([$wid,$cid,$docType,$no,$date,$party,$warehouse,$costCenter,$project,trim((string)($args['notes']??'ایجادشده توسط AI و تاییدشده توسط کاربر')),$taxpayer,$gross,$discount,$net,$userId]);
            $id=(int)$pdo->lastInsertId();
            if($docType==='purchase_invoice_goods'&&$exceptionReason!==''&&PurchaseMatchingDomain::isGoodsMatchEnforced($wid,$cid)){
                PurchaseMatchingDomain::recordException($wid,$cid,$userId,'ai_tool',$exceptionReason,$id);
            }
            $ins=$pdo->prepare("INSERT INTO acc_purchase_lines (workspace_id,purchase_doc_id,line_no,item_id,description,quantity,unit_price,discount_amount,warehouse_id,cost_center_id,project_id,line_total,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,NOW())");$n=1;
            foreach($valid as [$l,$total])$ins->execute([$wid,$id,$n++,(int)$l['item_id'],trim((string)($l['description']??'')),(float)$l['quantity'],(float)$l['unit_price'],max(0,(float)($l['discount_amount']??0)),$warehouse,$costCenter,$project,$total]);
            if($ownsTransaction)$pdo->commit();return ['entity'=>'acc_purchase_docs','id'=>$id,'document_no'=>$no,'doc_type'=>$docType,'net_total'=>$net,'status'=>'draft'];
        }catch(Throwable $e){if($ownsTransaction&&$pdo->inTransaction())$pdo->rollBack();throw$e;}
    }

    private static function createCheck(int $wid,int $cid,int $userId,array $args): array
    {
        $direction=trim((string)$args['direction']);$checkNo=trim((string)$args['check_no']);$amount=(float)$args['amount'];
        $due=AccountingRepository::date((string)$args['due_date']);$party=!empty($args['party_id'])?(int)$args['party_id']:null;$cash=!empty($args['cash_account_id'])?(int)$args['cash_account_id']:null;
        $dupe=pdo()->prepare("SELECT id FROM acc_checks WHERE workspace_id=? AND company_id=? AND direction=? AND check_no=? LIMIT 1");$dupe->execute([$wid,$cid,$direction,$checkNo]);
        if($dupe->fetchColumn())throw new RuntimeException('چکی با این شماره و نوع قبلاً ثبت شده است.');
        $notes=trim((string)($args['notes']??''));if($notes==='')$notes='ایجادشده توسط AI پس از تایید انسانی';
        pdo()->prepare("INSERT INTO acc_checks (workspace_id,company_id,direction,check_no,amount,due_date,party_id,cash_account_id,status,notes,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?, 'open',?,NOW(),NOW())")
            ->execute([$wid,$cid,$direction,$checkNo,$amount,$due,$party,$cash,$notes]);
        $id=(int)pdo()->lastInsertId();return ['entity'=>'acc_checks','id'=>$id,'check_no'=>$checkNo,'direction'=>$direction,'amount'=>$amount,'due_date'=>$due,'status'=>'open'];
    }

    private static function createVoucherDraft(int $wid,int $cid,int $userId,array $args): array
    {
        $date=AccountingRepository::date((string)($args['voucher_date']??''))?:date('Y-m-d');$no='AI-VCH-'.date('Ymd-His').'-'.strtoupper(bin2hex(random_bytes(2)));$d=0;$c=0;
        foreach((array)$args['lines'] as $l){$d+=max(0,(float)($l['debit']??0));$c+=max(0,(float)($l['credit']??0));}
        pdo()->prepare("INSERT INTO acc_vouchers (workspace_id,company_id,voucher_no,voucher_date,voucher_type,status,description,source_type,auto_generated,total_debit,total_credit,created_by,created_at,updated_at) VALUES (?,?,?,?, 'general','draft',?,'ai_agent',1,?,?,?,NOW(),NOW())")
            ->execute([$wid,$cid,$no,$date,trim((string)($args['description']??'پیش‌نویس پیشنهادی AI')),$d,$c,$userId]);$id=(int)pdo()->lastInsertId();$ins=pdo()->prepare("INSERT INTO acc_voucher_lines (workspace_id,voucher_id,line_no,account_id,party_id,description,debit,credit,created_at) VALUES (?,?,?,?,?,?,?,?,NOW())");$n=1;
        foreach((array)$args['lines'] as $l)$ins->execute([$wid,$id,$n++,(int)$l['account_id'],!empty($l['party_id'])?(int)$l['party_id']:null,trim((string)($l['description']??'')),max(0,(float)($l['debit']??0)),max(0,(float)($l['credit']??0))]);
        return ['entity'=>'acc_vouchers','id'=>$id,'voucher_no'=>$no,'total_debit'=>$d,'total_credit'=>$c,'status'=>'draft'];
    }

    private static function sum(int $wid,int $cid,string $table,string $column): float
    {
        $st=pdo()->prepare("SELECT COALESCE(SUM(`$column`),0) FROM `$table` WHERE workspace_id=? AND company_id=?");$st->execute([$wid,$cid]);return(float)$st->fetchColumn();
    }
    private static function assertCompany(int $wid,int $cid): void{$st=pdo()->prepare("SELECT 1 FROM companies WHERE workspace_id=? AND id=? AND active=1 LIMIT 1");$st->execute([$wid,$cid]);if(!$st->fetchColumn())throw new RuntimeException('company_not_found');}
    private static function assertOwned(int $wid,int $cid,string $table,int $id): void{if($id<=0||!in_array($table,['acc_parties','acc_items','acc_accounts','acc_cash_accounts','acc_warehouses','acc_cost_centers','acc_projects'],true))throw new RuntimeException('entity_invalid');$st=pdo()->prepare("SELECT 1 FROM `$table` WHERE workspace_id=? AND company_id=? AND id=? LIMIT 1");$st->execute([$wid,$cid,$id]);if(!$st->fetchColumn())throw new RuntimeException('entity_not_owned');}
    private static function assertOptionalOwned(int $wid,int $cid,string $table,int $id): void{if($id>0)self::assertOwned($wid,$cid,$table,$id);}
    private static function optionalOwnedId(int $wid,int $cid,string $table,int $id): ?int{if($id<1)return null;self::assertOwned($wid,$cid,$table,$id);return $id;}
}
