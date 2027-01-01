<?php
/**
 * In-process entry for the ErpSmart shell.
 * Loads this repository's PHP domain services. No HTTP sidecar.
 * Read tools, proposal inbox, and the dedicated semantic-route cache path.
 * Semantic lookup/remember is not on the chat read allowlist.
 * No GL, stock, or cash posting.
 */
final class InProcessKernel
{
    private static bool $booted = false;

    /** @var array<string, mixed>|null */
    private static ?array $scope = null;

    private static bool $fixtureSeedAllowed = false;

    public static function booted(): bool
    {
        return self::$booted;
    }

    public static function boot(string $root): void
    {
        if (self::$booted) {
            if (class_exists('Tenant')) {
                Tenant::enableShellFailClosed();
            }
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
        // A BOM in the local config file would otherwise be sent before the shell's HTTP headers.
        $configFile = getenv('EXCELDEV_CONFIG_PATH') ?: APP_ROOT.'/app/config.php';
        if (! is_file($configFile)) {
            throw new RuntimeException('root_config_missing');
        }
        ob_start();
        try {
            $CONFIG = require $configFile;
        } finally {
            ob_end_clean();
        }
        $dbOverride = getenv('EXCELDEV_DB_DATABASE');
        if (is_string($dbOverride) && $dbOverride !== '') {
            $CONFIG['db']['database'] = $dbOverride;
        }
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
        Tenant::enableShellFailClosed();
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
        require_once APP_ROOT.'/app/Core/PurchaseDocumentDomain.php';
        require_once APP_ROOT.'/app/Core/TradeDomain.php';
        require_once APP_ROOT.'/app/Core/TradingCockpitDomain.php';
        require_once APP_ROOT.'/app/Core/DashboardTradingCockpit.php';
        require_once APP_ROOT.'/app/Core/DashboardManufacturingCockpit.php';
        require_once APP_ROOT.'/app/Core/SalesDomain.php';
        require_once APP_ROOT.'/app/Core/OrderToCashDomain.php';
        require_once APP_ROOT.'/app/Core/AccountingPostingDomain.php';
        require_once APP_ROOT.'/app/Core/ArSettlementDomain.php';
        require_once APP_ROOT.'/app/Core/TreasuryCashDomain.php';
        require_once APP_ROOT.'/app/Core/TreasuryDomain.php';
        require_once APP_ROOT.'/app/Core/ApPostingDomain.php';
        require_once APP_ROOT.'/app/Core/ApSettlementDomain.php';
        require_once APP_ROOT.'/app/Core/VoucherDomain.php';
        require_once APP_ROOT.'/app/Core/AccountingSettingsDomain.php';
        require_once APP_ROOT.'/app/Core/AccountingReportsDomain.php';
        require_once APP_ROOT.'/app/Core/CompanyProfileDomain.php';
        require_once APP_ROOT.'/app/Core/FiscalYearDomain.php';
        require_once APP_ROOT.'/app/Core/IndustrialAccountingDomain.php';
        require_once APP_ROOT.'/app/Core/BusinessProfileDomain.php';
        require_once APP_ROOT.'/app/Core/IranLocalizationDate.php';
        require_once APP_ROOT.'/app/Core/IranLocalizationMoney.php';
        require_once APP_ROOT.'/app/Core/IranLocalizationDocument.php';
        require_once APP_ROOT.'/app/Core/BusinessIntelligenceDomain.php';
        require_once APP_ROOT.'/app/Core/CrmDomain.php';
        require_once APP_ROOT.'/app/Core/AiSchema.php';
        require_once APP_ROOT.'/app/Core/AiToolRegistry.php';
        require_once APP_ROOT.'/app/Core/AiForecastRiskEngine.php';
        require_once APP_ROOT.'/app/Core/AiCapabilityRegistry.php';
        require_once APP_ROOT.'/app/Core/AiRagAcl.php';
        require_once APP_ROOT.'/app/Core/AiRagRetriever.php';
        require_once APP_ROOT.'/app/Core/McpFacade.php';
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
        require_once APP_ROOT.'/app/Core/SchemaGate.php';
        // Request boot never migrates. Operator CLI owns the full schema gate.
        SchemaGate::assertReadyForBoot('kernel');

        require_once APP_ROOT.'/app/Core/ShellActorMap.php';
        require_once APP_ROOT.'/app/Core/ShellPostingDomain.php';
        require_once APP_ROOT.'/app/Core/ShellProposalWorkflow.php';
        require_once APP_ROOT.'/app/Core/ShellChatDraftProposal.php';
        require_once APP_ROOT.'/app/Core/ShellFormSupport.php';
        require_once APP_ROOT.'/app/Core/ShellDraftDomain.php';
        require_once APP_ROOT.'/app/Core/WorkbenchDomain.php';
        require_once APP_ROOT.'/app/Core/WorkbenchSuiteDomain.php';
        require_once APP_ROOT.'/app/Core/ShellFormDomain.php';
        require_once APP_ROOT.'/app/Core/ShellWorkspaceAccess.php';
        SchemaGate::assertShellReadyForKernel(pdo());

        Tenant::enableShellFailClosed();
        self::$booted = true;
    }

    /**
     * Explicit fixture command only. Request boot must not call this.
     */
    public static function allowFixtureSeed(): void
    {
        self::$fixtureSeedAllowed = true;
    }

    /**
     * @return array{workspace_id:int,company_id:int,seeded:bool}
     */
    public static function ensureOperationalRows(): array
    {
        if (!self::$fixtureSeedAllowed) {
            throw new RuntimeException('fixture_seed_forbidden');
        }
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

        self::$scope = [
            'workspace_id' => $wid,
            'company_id' => $cid,
            'excel_user_id' => 0,
            'erpsmart_user_id' => 0,
            'permissions' => [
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
            ],
            'fixture' => true,
        ];
        self::bindFromScope();

        return [
            'workspace_id' => $wid,
            'company_id' => $cid,
            'seeded' => $seeded,
        ];
    }

    /**
     * @return array{workspace_id:int,company_id:int}
     */
    /**
     * @param  array<string, mixed>  $scope
     */
    public static function useScope(array $scope): void
    {
        self::assertBooted();
        foreach (['workspace_id', 'company_id', 'excel_user_id', 'erpsmart_user_id'] as $key) {
            if ((int) ($scope[$key] ?? 0) < 1) {
                throw new RuntimeException('scope_required');
            }
        }
        $permissions = [];
        foreach ((array) ($scope['permissions'] ?? []) as $permission) {
            $permission = trim((string) $permission);
            if ($permission !== '') {
                $permissions[] = $permission;
            }
        }
        $scope['permissions'] = array_values(array_unique($permissions));
        $scope['fixture'] = false;
        self::$scope = $scope;
        self::bindFromScope();
    }

    public static function clearScope(): void
    {
        self::$scope = null;
        if (class_exists('Tenant')) {
            Tenant::clearServiceContext();
        }
    }

    public static function context(): array
    {
        self::assertBooted();
        if (self::$scope === null || !empty(self::$scope['fixture'])) {
            throw new RuntimeException('scope_required');
        }

        return [
            'workspace_id' => (int) self::$scope['workspace_id'],
            'company_id' => (int) self::$scope['company_id'],
            'excel_user_id' => (int) self::$scope['excel_user_id'],
            'erpsmart_user_id' => (int) self::$scope['erpsmart_user_id'],
        ];
    }

    /**
     * Full bound shell scope, including role_key and permissions. Fail-closed without company.
     *
     * @return array<string, mixed>
     */
    public static function boundScope(): array
    {
        self::context();

        return self::$scope ?? [];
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
        self::requireScopePermission('ai.use');
        self::requireScopePermission(self::readPermission($tool, $args));
        self::bindFromScope();
        $result = AiToolRegistry::executeForWorker(
            [
                'workspace_id' => (int) self::$scope['workspace_id'],
                'company_id' => (int) self::$scope['company_id'],
                'id' => 0,
            ],
            $tool,
            $args,
            'shell-read'
        );

        return [
            'ok' => true,
            'tool' => $tool,
            'workspace_id' => (int) self::$scope['workspace_id'],
            'company_id' => (int) self::$scope['company_id'],
            'result' => $result,
            'mutation' => false,
        ];
    }

    /**
     * Permission-filtered AiCapabilityRegistry skills. Listing a skill never grants extra permission
     * and never executes a proposal or write tool.
     *
     * @return array<string, mixed>
     */
    public static function skillCatalog(): array
    {
        self::assertBooted();
        self::requireScopePermission('ai.use');
        self::bindFromScope();
        $skills = [];
        foreach (AiCapabilityRegistry::catalog() as $skill) {
            if (! is_array($skill)) {
                continue;
            }
            $risk = (string) ($skill['risk'] ?? 'read');
            $skill['grants_permission'] = false;
            $skill['executable'] = false;
            $skill['catalog_only'] = true;
            $skill['risk_label'] = $risk === 'proposal' ? 'پیشنهاد؛ اجرا نمی‌شود' : 'خواندنی';
            $skills[] = $skill;
        }

        return [
            'ok' => true,
            'mutation' => false,
            'source' => 'AiCapabilityRegistry',
            'version' => AiCapabilityRegistry::VERSION,
            'skills' => $skills,
            'skill_count' => count($skills),
            'empty_message' => $skills === [] ? 'مهارتی با مجوز فعلی شما در کاتالوگ نیست.' : '',
            'note' => 'فهرست مهارت‌های AiCapabilityRegistry با مجوز کاربر نگاشت‌شده فیلتر می‌شود. دیدن مهارت مجوز اضافه نمی‌دهد. مهارت‌های پیشنهاد فقط در کاتالوگ‌اند و اجرا نمی‌شوند.',
            'read_cut' => AiBridgeFacade::readCutPayload(),
        ];
    }

    /**
     * Dedicated fail-closed path for root semantic_route_remember.
     * Cache write only. Not on ALLOWED_READ_TOOLS. Does not create proposals or execute tools.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public static function semanticRouteRemember(array $args): array
    {
        return self::runSemanticRoute('semantic_route_remember', $args, true);
    }

    /**
     * Dedicated fail-closed path for root semantic_route_lookup.
     * Not on ALLOWED_READ_TOOLS. Does not require a live model round.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public static function semanticRouteLookup(array $args): array
    {
        return self::runSemanticRoute('semantic_route_lookup', $args, false);
    }

    /**
     * Workspace-scoped remembered routes for the mapped actor. Read-only listing.
     *
     * @return array<string, mixed>
     */
    public static function semanticRouteList(): array
    {
        self::assertBooted();
        self::requireScopePermission('ai.use');
        self::context();
        self::bindFromScope();
        $wid = (int) self::$scope['workspace_id'];
        $st = pdo()->prepare(
            "SELECT id, route_key, planner_version, contract_version, plan_json, source, status,
                    confidence, hit_count, success_count, failure_count, last_used_at, created_at, updated_at
             FROM ai_semantic_routes
             WHERE workspace_id=?
             ORDER BY COALESCE(last_used_at, updated_at, created_at) DESC, id DESC
             LIMIT 20"
        );
        $st->execute([$wid]);
        $routes = [];
        foreach ($st->fetchAll() ?: [] as $row) {
            $plan = json_decode((string) ($row['plan_json'] ?? ''), true);
            $intent = is_array($plan) ? (string) ($plan['intent'] ?? '') : '';
            $routes[] = [
                'id' => (int) ($row['id'] ?? 0),
                'route_key' => (string) ($row['route_key'] ?? ''),
                'planner_version' => (string) ($row['planner_version'] ?? ''),
                'contract_version' => (string) ($row['contract_version'] ?? ''),
                'intent' => $intent,
                'source' => (string) ($row['source'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'confidence' => (float) ($row['confidence'] ?? 0),
                'hit_count' => (int) ($row['hit_count'] ?? 0),
                'success_count' => (int) ($row['success_count'] ?? 0),
                'failure_count' => (int) ($row['failure_count'] ?? 0),
                'last_used_at' => (string) ($row['last_used_at'] ?? ''),
                'created_at' => (string) ($row['created_at'] ?? ''),
                'updated_at' => (string) ($row['updated_at'] ?? ''),
            ];
        }

        return [
            'ok' => true,
            'mutation' => false,
            'cache_write' => false,
            'proposal_created' => false,
            'execute' => false,
            'llm_round' => false,
            'workspace_id' => $wid,
            'company_id' => (int) self::$scope['company_id'],
            'planner_version' => AiToolRegistry::AI_ROUTE_PLANNER_VERSION,
            'contract_version' => AiToolRegistry::AI_ROUTE_CONTRACT_VERSION,
            'routes' => $routes,
            'empty_message' => $routes === [] ? 'مسیر معنایی ثبت‌شده‌ای برای این فضای کاری نیست.' : '',
        ];
    }

    /**
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private static function runSemanticRoute(string $tool, array $args, bool $cacheWrite): array
    {
        self::assertBooted();
        if (in_array($tool, AiBridgeFacade::ALLOWED_READ_TOOLS, true)) {
            throw new RuntimeException('semantic_route_allowlist_forbidden');
        }
        if (! in_array($tool, ['semantic_route_lookup', 'semantic_route_remember'], true)) {
            throw new RuntimeException('semantic_route_tool_forbidden');
        }
        self::requireScopePermission('ai.use');
        self::context();
        self::bindFromScope();

        $plan = $args['plan'] ?? null;
        if (is_array($plan)) {
            foreach (array_keys($plan) as $key) {
                if (str_ends_with((string) $key, '_id')) {
                    throw new RuntimeException('semantic_plan_id_forbidden');
                }
            }
        }

        if ($cacheWrite) {
            $requestedSource = trim((string) ($args['source'] ?? 'admin'));
            if ($requestedSource !== '' && $requestedSource !== 'admin') {
                throw new RuntimeException('semantic_route_source_invalid');
            }
            $args['source'] = 'admin';
        }

        if (trim((string) ($args['planner_version'] ?? '')) === '') {
            $args['planner_version'] = AiToolRegistry::AI_ROUTE_PLANNER_VERSION;
        }
        if (trim((string) ($args['contract_version'] ?? '')) === '') {
            $args['contract_version'] = AiToolRegistry::AI_ROUTE_CONTRACT_VERSION;
        }

        $routeKey = strtolower(trim((string) ($args['route_key'] ?? '')));
        $prompt = trim((string) ($args['prompt'] ?? ''));
        if ($routeKey === '' && $prompt !== '') {
            $routeKey = hash('sha256', $prompt);
        }
        $args['route_key'] = $routeKey;
        unset($args['prompt'], $args['workspace_id'], $args['company_id']);

        $result = AiToolRegistry::executeForWorker(
            [
                'workspace_id' => (int) self::$scope['workspace_id'],
                'company_id' => (int) self::$scope['company_id'],
                'id' => 0,
            ],
            $tool,
            $args,
            $cacheWrite ? 'shell-semantic-remember' : 'shell-semantic-lookup'
        );

        return [
            'ok' => true,
            'mutation' => false,
            'cache_write' => $cacheWrite,
            'proposal_created' => false,
            'execute' => false,
            'llm_round' => false,
            'live_model' => false,
            'tool' => $tool,
            'source' => $cacheWrite ? 'admin' : (string) ($result['source'] ?? ''),
            'workspace_id' => (int) self::$scope['workspace_id'],
            'company_id' => (int) self::$scope['company_id'],
            'route_key' => $routeKey,
            'planner_version' => (string) $args['planner_version'],
            'contract_version' => (string) $args['contract_version'],
            'result' => $result,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function proposals(int $limit = 30): array
    {
        self::assertBooted();
        $limit = max(1, min(100, $limit));
        self::requireScopePermission('ai.use');
        self::bindFromScope();
        $wid = (int) self::$scope['workspace_id'];
        $cid = (int) self::$scope['company_id'];
        $st = pdo()->prepare(
            "SELECT id, company_id, tool_name, summary, status, risk_level, proposed_at, row_version
             FROM ai_action_proposals
             WHERE workspace_id=? AND company_id=? AND status IN ('proposed','approved')
             ORDER BY id DESC
             LIMIT {$limit}"
        );
        $st->execute([$wid, $cid]);
        $rows = $st->fetchAll() ?: [];
        foreach ($rows as &$row) {
            $tool = (string) ($row['tool_name'] ?? '');
            $shellExecutable = in_array($tool, ShellProposalWorkflow::SHELL_EXECUTE_TOOLS, true);
            $row['execute'] = false;
            $row['shell_execute'] = $shellExecutable ? 'after_approve' : 'blocked_until_domain_slice';
            $row['posting'] = $shellExecutable ? 'on_execute_only' : 'shell_execute_blocked';
        }
        unset($row);

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $args
     */
    private static function readPermission(string $tool, array $args = []): string
    {
        if ($tool === 'document_analytics') {
            $kind = trim((string) ($args['kind'] ?? ''));
            if ($kind === 'purchases') {
                return 'accounting.purchase.view';
            }
            if ($kind === 'sales') {
                return 'sales.view';
            }

            throw new RuntimeException('analytics_kind_invalid');
        }

        return match ($tool) {
            'master_data_search', 'search_parties', 'search_items' => 'accounting.master.view',
            'trial_balance', 'party_ledger' => 'accounting.reports.view',
            'recent_sales' => 'sales.view',
            'inventory_position', 'search_warehouses' => 'inventory.view',
            'search_cash_accounts', 'check_analytics' => 'accounting.view',
            default => 'ai.use',
        };
    }

    private static function requireScopePermission(string $permission): void
    {
        $permissions = (array) (self::$scope['permissions'] ?? []);
        if (!in_array($permission, $permissions, true)) {
            throw new RuntimeException('permission_denied');
        }
    }

    private static function bindFromScope(): void
    {
        if (self::$scope === null) {
            throw new RuntimeException('scope_required');
        }
        Tenant::bindServiceContext((int) self::$scope['workspace_id'], (array) self::$scope['permissions'], (int) (self::$scope['excel_user_id'] ?? 0));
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
