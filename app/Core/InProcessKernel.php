<?php
/**
 * In-process entry for the ErpSmart shell.
 * Loads this repository's PHP domain services. No HTTP sidecar.
 * Read tools and proposal inbox only. No GL, stock, or cash posting.
 */
final class InProcessKernel
{
    private static bool $booted = false;

    /** @var array{workspace_id:int,company_id:int} */
    private static array $context = ['workspace_id' => 0, 'company_id' => 0];

    public static function booted(): bool
    {
        return self::$booted;
    }

    public static function boot(string $root): void
    {
        if (self::$booted) {
            return;
        }
        $root = rtrim($root, '/\\');
        if (!is_file($root.'/app/config.php')) {
            throw new RuntimeException('root_config_missing');
        }
        if (!defined('APP_ROOT')) {
            define('APP_ROOT', $root);
        }
        global $CONFIG;
        $CONFIG = require APP_ROOT.'/app/config.php';
        date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Tehran');

        require_once APP_ROOT.'/app/Core/SymbolGuard.php';
        require_once APP_ROOT.'/app/Core/DB.php';
        require_once APP_ROOT.'/app/Core/Jalali.php';
        require_once APP_ROOT.'/app/Core/Helpers.php';
        require_once APP_ROOT.'/app/Core/RuntimeCache.php';
        require_once APP_ROOT.'/app/Core/Auth.php';
        require_once APP_ROOT.'/app/Core/Schema.php';
        require_once APP_ROOT.'/app/Core/Notify.php';
        require_once APP_ROOT.'/app/Core/Tenant.php';
        require_once APP_ROOT.'/app/Core/ModuleRegistry.php';
        require_once APP_ROOT.'/app/Core/ChoiceRegistry.php';
        require_once APP_ROOT.'/app/Core/Audit.php';
        require_once APP_ROOT.'/app/Core/FileLibrary.php';
        require_once APP_ROOT.'/app/Core/Sharing.php';
        require_once APP_ROOT.'/app/Core/V5Schema.php';
        require_once APP_ROOT.'/app/Core/AccountingSchema.php';
        require_once APP_ROOT.'/app/Core/AccountingExtendedSchema.php';
        require_once APP_ROOT.'/app/Core/AccountingRepository.php';
        require_once APP_ROOT.'/app/Core/WarehouseStockApi.php';
        require_once APP_ROOT.'/app/Core/InventoryDomain.php';
        require_once APP_ROOT.'/app/Core/ProductionDomain.php';
        require_once APP_ROOT.'/app/Core/ManufacturingInventoryAdapter.php';
        require_once APP_ROOT.'/app/Core/ManufacturingCostEvidence.php';
        require_once APP_ROOT.'/app/Core/ManufacturingExecutionDomain.php';
        require_once APP_ROOT.'/app/Core/CostingAccountingDomain.php';
        require_once APP_ROOT.'/app/Core/ErpSuiteDomain.php';
        require_once APP_ROOT.'/app/Core/WorkflowDomain.php';
        require_once APP_ROOT.'/app/Core/EnterpriseCatalog.php';
        require_once APP_ROOT.'/app/Core/EnterpriseDomain.php';
        require_once APP_ROOT.'/app/Core/PurchaseMatchingDomain.php';
        require_once APP_ROOT.'/app/Core/TradeDomain.php';
        require_once APP_ROOT.'/app/Core/TradingCockpitDomain.php';
        require_once APP_ROOT.'/app/Core/SalesDomain.php';
        require_once APP_ROOT.'/app/Core/OrderToCashDomain.php';
        require_once APP_ROOT.'/app/Core/AccountingPostingDomain.php';
        require_once APP_ROOT.'/app/Core/ArSettlementDomain.php';
        require_once APP_ROOT.'/app/Core/ApPostingDomain.php';
        require_once APP_ROOT.'/app/Core/ApSettlementDomain.php';
        require_once APP_ROOT.'/app/Core/BusinessProfileDomain.php';
        require_once APP_ROOT.'/app/Core/IranLocalizationDate.php';
        require_once APP_ROOT.'/app/Core/IranLocalizationMoney.php';
        require_once APP_ROOT.'/app/Core/IranLocalizationDocument.php';
        require_once APP_ROOT.'/app/Core/BusinessIntelligenceDomain.php';
        require_once APP_ROOT.'/app/Core/CrmDomain.php';
        require_once APP_ROOT.'/app/Core/AiSchema.php';
        require_once APP_ROOT.'/app/Core/AiToolRegistry.php';
        require_once APP_ROOT.'/app/Core/AiCapabilityRegistry.php';
        require_once APP_ROOT.'/app/Core/AiRagAcl.php';
        require_once APP_ROOT.'/app/Core/AiPageContext.php';
        require_once APP_ROOT.'/app/Core/AiEntityRegistry.php';
        require_once APP_ROOT.'/app/Core/AiUniversalOperations.php';
        require_once APP_ROOT.'/app/Core/MasterDataDomain.php';
        require_once APP_ROOT.'/app/Core/AiReportBuilder.php';
        require_once APP_ROOT.'/app/Core/AiContextResolver.php';
        require_once APP_ROOT.'/app/Core/AiContextEnvelope.php';
        require_once APP_ROOT.'/app/Core/AiHostApiEngine.php';
        require_once APP_ROOT.'/app/Core/AiEnginePreferences.php';
        require_once APP_ROOT.'/app/Core/AiAgentTaskState.php';
        require_once APP_ROOT.'/app/Core/AiRepository.php';
        require_once APP_ROOT.'/app/Core/BusinessCopilotApi.php';
        require_once APP_ROOT.'/app/Core/AiBridgeFacade.php';
        require_once APP_ROOT.'/app/Core/BusinessCopilot.php';

        \ExcelDev\DB::connect($CONFIG['db']);
        RuntimeCache::boot(APP_ROOT.'/storage/cache', $CONFIG['db'] ?? []);
        if (!RuntimeCache::schemaReady(RuntimeCache::SCHEMA_VERSION)) {
            \ExcelDev\Schema::migrate(pdo());
            Tenant::ensureSchema();
            ChoiceRegistry::ensureSchema();
            Audit::ensureSchema();
            FileLibrary::ensureSchema();
            V5Schema::migrate(pdo());
            AccountingSchema::migrate(pdo());
            AccountingExtendedSchema::migrate(pdo());
            SalesDomain::migrate(pdo());
            OrderToCashDomain::migrate(pdo());
            AccountingPostingDomain::migrate(pdo());
            ArSettlementDomain::migrate(pdo());
            ApPostingDomain::migrate(pdo());
            ApSettlementDomain::migrate(pdo());
            BusinessProfileDomain::migrate(pdo());
            CrmDomain::migrate(pdo());
            ProductionDomain::migrate(pdo());
            InventoryDomain::migrate(pdo());
            ManufacturingExecutionDomain::migrate(pdo());
            CostingAccountingDomain::migrate(pdo());
            ErpSuiteDomain::migrate(pdo());
            WorkflowDomain::migrate(pdo());
            EnterpriseDomain::migrate(pdo());
            PurchaseMatchingDomain::migrate(pdo());
            AiSchema::migrate(pdo());
            ModuleRegistry::ensureSchema();
            RuntimeCache::markSchema(RuntimeCache::SCHEMA_VERSION);
        }

        self::$booted = true;
        self::bindReadContext();
    }

    /**
     * @return array{workspace_id:int,company_id:int,seeded:bool}
     */
    public static function ensureOperationalRows(): array
    {
        self::assertBooted();
        $wid = self::workspaceId();
        $seeded = false;
        $cid = (int) pdo()->query(
            'SELECT id FROM companies WHERE workspace_id='.(int) $wid.' AND active=1 ORDER BY id LIMIT 1'
        )->fetchColumn();
        if ($cid <= 0) {
            pdo()->prepare(
                'INSERT INTO companies (name, workspace_id, active, company_type, created_at, updated_at) VALUES (?,?,1,?,NOW(),NOW())'
            )->execute(['شرکت عملیاتی محلی', $wid, 'بازرگانی']);
            $cid = (int) pdo()->lastInsertId();
            $seeded = true;
        }

        AccountingSchema::seedCompany($wid, $cid);

        $parties = (int) pdo()->query(
            'SELECT COUNT(*) FROM acc_parties WHERE workspace_id='.(int) $wid.' AND company_id='.(int) $cid
        )->fetchColumn();
        if ($parties === 0) {
            $ins = pdo()->prepare(
                'INSERT INTO acc_parties (workspace_id,company_id,code,name,party_type,mobile,active,credit_limit,created_at,updated_at) VALUES (?,?,?,?,?,?,1,0,NOW(),NOW())'
            );
            $ins->execute([$wid, $cid, 'C-100', 'مشتری سپهر', 'customer', '09120001100']);
            $ins->execute([$wid, $cid, 'S-200', 'تأمین‌کننده آریا', 'supplier', '02188001100']);
            $seeded = true;
        }

        $items = (int) pdo()->query(
            'SELECT COUNT(*) FROM acc_items WHERE workspace_id='.(int) $wid.' AND company_id='.(int) $cid
        )->fetchColumn();
        if ($items === 0) {
            pdo()->prepare(
                'INSERT INTO acc_items (workspace_id,company_id,code,name,item_type,barcode,purchase_price_1,active,created_at,updated_at) VALUES (?,?,?,?,?,?,0,1,NOW(),NOW())'
            )->execute([$wid, $cid, 'SKU-1', 'کالای نمونه', 'goods', '6260000000011']);
            $seeded = true;
        }

        $proposals = (int) pdo()->query(
            'SELECT COUNT(*) FROM ai_action_proposals WHERE workspace_id='.(int) $wid
        )->fetchColumn();
        if ($proposals === 0) {
            pdo()->prepare(
                "INSERT INTO ai_action_proposals
                (workspace_id,company_id,job_id,tool_name,idempotency_key,arguments_json,summary,risk_level,requires_approval,status,proposed_at)
                VALUES (?,?,0,'create_voucher_draft','shell-sample-blocked','{}',?,'high',1,'proposed',NOW())"
            )->execute([
                $wid,
                $cid,
                'پیش‌نویس محلی صندوق پیشنهاد. تأیید در پوسته اجرا یا ثبت سند نمی‌کند.',
            ]);
            $seeded = true;
        }

        self::$context = ['workspace_id' => $wid, 'company_id' => $cid];
        self::bindReadContext();

        return self::$context + ['seeded' => $seeded];
    }

    /**
     * @return array{workspace_id:int,company_id:int}
     */
    public static function context(): array
    {
        self::assertBooted();

        return self::$context;
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public static function readTool(string $tool, array $args): array
    {
        self::assertBooted();
        if (!in_array($tool, AiBridgeFacade::ALLOWED_READ_TOOLS, true)) {
            throw new RuntimeException('tool_not_allowlisted');
        }
        self::bindReadContext();
        $result = AiToolRegistry::executeForWorker(
            [
                'workspace_id' => self::$context['workspace_id'],
                'company_id' => self::$context['company_id'],
                'id' => 0,
            ],
            $tool,
            $args,
            'shell-read'
        );

        return [
            'ok' => true,
            'tool' => $tool,
            'workspace_id' => self::$context['workspace_id'],
            'company_id' => self::$context['company_id'],
            'result' => $result,
            'mutation' => false,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function proposals(int $limit = 30): array
    {
        self::assertBooted();
        $limit = max(1, min(100, $limit));
        $wid = self::$context['workspace_id'];
        $st = pdo()->prepare(
            "SELECT id, company_id, tool_name, summary, status, risk_level, proposed_at
             FROM ai_action_proposals
             WHERE workspace_id=? AND status='proposed'
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $st->execute([$wid]);
        $rows = $st->fetchAll() ?: [];
        foreach ($rows as &$row) {
            $row['execute'] = false;
            $row['posting'] = 'blocked';
        }
        unset($row);

        return $rows;
    }

    private static function bindReadContext(): void
    {
        $wid = self::workspaceId();
        $cid = (int) pdo()->query(
            'SELECT id FROM companies WHERE workspace_id='.(int) $wid.' AND active=1 ORDER BY id LIMIT 1'
        )->fetchColumn();
        self::$context = ['workspace_id' => $wid, 'company_id' => $cid];
        Tenant::bindServiceContext($wid, [
            'ai.use',
            'accounting.view',
            'accounting.master.view',
            'accounting.reports.view',
            'inventory.view',
            'trade.view',
            'sales.view',
            'crm.view',
            'production.view',
            'procurement.view',
        ]);
    }

    private static function workspaceId(): int
    {
        $wid = (int) pdo()->query("SELECT id FROM workspaces WHERE status='active' ORDER BY id LIMIT 1")->fetchColumn();
        if ($wid <= 0) {
            throw new RuntimeException('workspace_missing');
        }

        return $wid;
    }

    private static function assertBooted(): void
    {
        if (!self::$booted) {
            throw new RuntimeException('kernel_not_booted');
        }
    }
}
