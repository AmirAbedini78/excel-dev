<?php

namespace Modules\AiBridge\Services;

use RuntimeException;

/**
 * Loads the repository-root PHP kernel inside this Laravel process.
 * Request boot does not seed companies, parties, items, or proposals.
 * Reads and proposal transitions use an explicit actor binding.
 */
class RootAppGateway
{
    public function available(): bool
    {
        return $this->rootPath() !== '';
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function bindings(int $erpsmartUserId): array
    {
        $this->bootKernel();
        try {
            return \ShellActorMap::listFor(pdo(), $erpsmartUserId);
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function context(array $actor): array
    {
        return $this->call($actor, static function (array $scope): array {
            return ['ok' => true, 'mutation' => false] + \InProcessKernel::context();
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function read(string $tool, array $args, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($tool, $args): array {
            return \InProcessKernel::readTool($tool, $args);
        });
    }

    /**
     * Permission-filtered skill catalog. Listing skills never grants extra permission.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function skillCatalog(array $actor): array
    {
        return $this->call($actor, static function (array $scope): array {
            return \InProcessKernel::skillCatalog();
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return list<array<string, mixed>>
     */
    public function proposals(int $limit, array $actor): array
    {
        $payload = $this->call($actor, static function (array $scope) use ($limit): array {
            return [
                'ok' => true,
                'proposals' => \InProcessKernel::proposals($limit),
                'mutation' => false,
            ];
        });
        $rows = $payload['proposals'] ?? [];

        return is_array($rows) ? $rows : [];
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function proposalDetail(int $id, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($id): array {
            return \ShellProposalWorkflow::detail(pdo(), $scope, $id);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    /** Spatie permissions the caller must hold, read from the scoped proposal. */
    public function proposalExecutePermissions(int $id, array $actor): array
    {
        $out = $this->call($actor, static function (array $scope) use ($id): array {
            $detail = \ShellProposalWorkflow::detail(pdo(), $scope, $id);

            return ['permissions' => (array) ($detail['effect']['execute_permissions'] ?? [])];
        });

        return (array) ($out['permissions'] ?? []);
    }

    public function transitionProposal(string $action, int $id, array $actor, int $expectedVersion, string $idempotencyKey): array
    {
        return $this->call($actor, static function (array $scope) use ($action, $id, $expectedVersion, $idempotencyKey): array {
            return \ShellProposalWorkflow::transition(pdo(), $scope, $action, $id, $expectedVersion, $idempotencyKey);
        });
    }

    /**
     * Read-only domain surfaces. Never posts GL, stock, or cash.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function domainSurface(string $kind, array $actor): array
    {
        $rootPermission = [
            'p2p' => 'accounting.purchase.view',
            'costing' => 'accounting.reports.view',
            'bi' => 'accounting.reports.view',
            'workflows' => 'workflow.view',
            'production' => 'production.view',
            'trade' => 'trade.view',
            'procurement' => 'procurement.view',
            'trading_cockpit' => 'procurement.view',
            'manufacturing_cockpit' => 'production.view',
            'operations' => 'operations.view',
        ][$kind] ?? throw new RuntimeException('unknown_surface');

        return $this->call($actor, static function (array $scope) use ($kind, $rootPermission): array {
            $permissions = (array) ($scope['permissions'] ?? []);
            if (! in_array($rootPermission, $permissions, true)) {
                throw new RuntimeException('permission_denied');
            }

            $wid = (int) $scope['workspace_id'];
            $cid = (int) $scope['company_id'];
            $uid = (int) ($scope['excel_user_id'] ?? 0);
            try {
                $result = \Modules\AiBridge\Support\DomainSurfaceReader::read($kind, $wid, $cid, $uid);
            } catch (\Throwable $e) {
                report($e);
                $result = [
                    'sections' => [],
                    'unavailable' => true,
                    'reason' => 'جدول یا دامنه این سطح در هسته در دسترس نیست.',
                ];
            }

            return [
                'ok' => true,
                'mutation' => false,
                'posting' => 'blocked',
                'kind' => $kind,
                'result' => $result,
            ];
        });
    }

    /**
     * Read-only party CRM from CrmDomain. Never writes Contacts or Deals.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    public function crmRead(string $kind, array $args, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($kind, $args): array {
            $permissions = (array) ($scope['permissions'] ?? []);
            if (! in_array('crm.view', $permissions, true)) {
                throw new RuntimeException('permission_denied');
            }

            $result = \Modules\AiBridge\Support\CrmDomainReader::read(
                $kind,
                (int) $scope['workspace_id'],
                (int) $scope['company_id'],
                $args
            );

            return [
                'ok' => true,
                'mutation' => false,
                'kind' => $kind,
                'result' => $result,
            ];
        });
    }

    /**
     * Read-only O2C fulfillment and margin for a sales document.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function salesO2cRead(int $salesDocId, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($salesDocId): array {
            $permissions = (array) ($scope['permissions'] ?? []);
            if (! in_array('sales.view', $permissions, true)) {
                throw new RuntimeException('permission_denied');
            }

            $result = \Modules\AiBridge\Support\SalesO2cDomainReader::salesDocPanel(
                (int) $scope['workspace_id'],
                (int) $scope['company_id'],
                $salesDocId
            );

            return [
                'ok' => true,
                'mutation' => false,
                'posting' => 'blocked',
                'result' => $result,
            ];
        });
    }

    /**
     * Read acc_module_settings for the mapped company. Does not seed missing rows.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function accountingSettings(array $actor): array
    {
        return $this->call($actor, static function (array $scope): array {
            $permissions = (array) ($scope['permissions'] ?? []);
            if (! in_array('accounting.settings.manage', $permissions, true)) {
                throw new RuntimeException('permission_denied');
            }
            $wid = (int) $scope['workspace_id'];
            $cid = (int) $scope['company_id'];
            $rows = \AccountingSettingsDomain::list($wid, $cid);
            $sections = [];
            foreach (\AccountingSettingsDomain::SECTIONS as $key => $label) {
                $sections[] = ['key' => $key, 'label' => $label];
            }

            return [
                'ok' => true,
                'mutation' => false,
                'company_id' => $cid,
                'workspace_id' => $wid,
                'sections' => $sections,
                'settings' => $rows,
                'empty' => $rows === [],
                'empty_message' => 'برای این شرکت تنظیمات ماژول حسابداری ثبت نشده است.',
                'can_save' => true,
                'voucher_balance_control' => \AccountingSettingsDomain::value($wid, $cid, 'voucher_balance_control', 'error'),
            ];
        });
    }

    /**
     * Write acc_module_settings through AccountingSettingsDomain. Not Builder CRUD.
     *
     * @param  array<string, mixed>  $values
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function saveAccountingSettings(array $values, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($values): array {
            $permissions = (array) ($scope['permissions'] ?? []);
            if (! in_array('accounting.settings.manage', $permissions, true)) {
                throw new RuntimeException('permission_denied');
            }
            $saved = \AccountingSettingsDomain::save(
                (int) $scope['workspace_id'],
                (int) $scope['company_id'],
                (int) ($scope['excel_user_id'] ?? 0),
                $values
            );

            return [
                'ok' => true,
                'mutation' => true,
                'wrote_tables' => ['acc_module_settings'],
                'updated' => (int) ($saved['updated'] ?? 0),
                'settings' => $saved['settings'] ?? [],
                'voucher_balance_control' => \AccountingSettingsDomain::value(
                    (int) $scope['workspace_id'],
                    (int) $scope['company_id'],
                    'voucher_balance_control',
                    'error'
                ),
            ];
        });
    }

    /**
     * Purchase-by-party report for the mapped company only.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function purchaseByParty(array $actor): array
    {
        return $this->call($actor, static function (array $scope): array {
            $permissions = (array) ($scope['permissions'] ?? []);
            if (! in_array('accounting.reports.view', $permissions, true)) {
                throw new RuntimeException('permission_denied');
            }
            $rows = \AccountingReportsDomain::purchaseByParty(
                (int) $scope['workspace_id'],
                (int) $scope['company_id']
            );

            return [
                'ok' => true,
                'mutation' => false,
                'company_id' => (int) $scope['company_id'],
                'workspace_id' => (int) $scope['workspace_id'],
                'rows' => $rows,
                'empty' => $rows === [],
                'empty_message' => 'برای این شرکت سند خریدی ثبت نشده است.',
            ];
        });
    }

    /**
     * The old confirm label persisted nothing. It is not approve and not execute.
     *
     * @return array<string, mixed>
     */
    public function confirmProposal(int $id, int $userId): array
    {
        throw new RuntimeException('confirm_is_not_a_transition');
    }

    /**
     * Run a domain-service callback inside the freshly resolved actor scope.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  callable(array<string, mixed>): array<string, mixed>  $fn
     * @return array<string, mixed>
     */
    public function scoped(array $actor, callable $fn): array
    {
        return $this->call($actor, $fn);
    }

    /**
     * Queue a shell chat on the root ai_jobs table. Company is the mapped actor company.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function queueChat(string $prompt, array $actor, ?int $conversationId = null, array $pageContext = []): array
    {
        return $this->call($actor, static function (array $scope) use ($prompt, $conversationId, $pageContext): array {
            $jobId = \AiRepository::queueChat(
                $prompt,
                (int) $scope['company_id'],
                $conversationId
            );
            \Modules\AiBridge\Support\SidecarPlane::attachToJob($jobId, $pageContext);
            $st = pdo()->prepare('SELECT conversation_id, status, error_text, result_text, result_json, required_capability FROM ai_jobs WHERE id=? LIMIT 1');
            $st->execute([$jobId]);
            $row = $st->fetch() ?: [];
            $job = \Modules\AiBridge\Support\AssistantPlaneReader::job($jobId);

            return [
                'ok' => true,
                'mutation' => false,
                'job_id' => $jobId,
                'conversation_id' => (int) ($row['conversation_id'] ?? 0),
                'status' => (string) ($row['status'] ?? ''),
                'error_text' => (string) ($row['error_text'] ?? ''),
                'result_text' => (string) ($row['result_text'] ?? ''),
                'result_json' => (string) ($row['result_json'] ?? ''),
                'required_capability' => (string) ($row['required_capability'] ?? ''),
                'job' => $job['job'] ?? $job,
            ];
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function jobSnapshot(int $jobId, array $actor): array
    {
        return $this->call($actor, static function (array $scope) use ($jobId): array {
            return \Modules\AiBridge\Support\AssistantPlaneReader::job($jobId);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function engineReadiness(?int $workspaceId = null): array
    {
        $this->bootKernel();
        $hasKey = class_exists('AiHostApiEngine') && \AiHostApiEngine::runtimeCloudKeyPresent();
        $cloudReady = class_exists('AiHostApiEngine') && \AiHostApiEngine::cloudPathReady();
        $mode = class_exists('AiHostApiEngine') ? \AiHostApiEngine::configuredModeRaw() : 'auto';
        $resolved = class_exists('AiHostApiEngine') ? \AiHostApiEngine::resolveMode($workspaceId) : 'remote_worker';
        $strategy = class_exists('AiHostApiEngine') ? \AiHostApiEngine::configuredProviderStrategy() : 'local_first';
        $cloudClosed = class_exists('AiHostApiEngine') && \AiHostApiEngine::cloudClosedByPolicy();
        $cloudStatus = class_exists('AiHostApiEngine') ? \AiHostApiEngine::cloudStatusMessage() : 'کلید ابر در runtime تنظیم نشده است؛ مسیر ابر آماده نیست.';
        $localAvailable = class_exists('AiHostApiEngine') && \AiHostApiEngine::hostLocalInferenceAvailable();
        $localStatus = class_exists('AiHostApiEngine') ? \AiHostApiEngine::localStatusMessage() : 'مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود.';
        $worker = class_exists('AiHostApiEngine') && \AiHostApiEngine::workerHealthy($workspaceId);
        $workerUrl = trim((string) config('aibridge.worker_url', env('EXCELDEV_AI_WORKER_URL', '')));
        $urlConfigured = $workerUrl !== '';
        $heartbeatAt = $this->workerHeartbeatAt($workspaceId);

        return [
            'configured_mode' => $mode,
            'resolved_mode' => $resolved,
            'provider_strategy' => $strategy,
            'cloud_closed' => $cloudClosed,
            'cloud_ready' => $cloudReady,
            'cloud_status' => $cloudStatus,
            'local_available' => $localAvailable,
            'local_status' => $localStatus,
            'host_api_credentials' => $hasKey,
            'worker_url_configured' => $urlConfigured,
            'worker_healthy' => $worker,
            'worker_ready' => $urlConfigured && $worker,
            'worker_heartbeat_at' => $heartbeatAt,
            'llm_round' => false,
        ];
    }

    public function storeEngineMode(string $mode): void
    {
        $this->bootKernel();
        try {
            if (! function_exists('setting_set')) {
                throw new RuntimeException('root_setting_unavailable');
            }
            setting_set('ai_engine_mode', $mode, 0);
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    public function storeProviderStrategy(string $strategy): void
    {
        $this->bootKernel();
        try {
            if (! class_exists('AiHostApiEngine')) {
                throw new RuntimeException('root_setting_unavailable');
            }
            \AiHostApiEngine::storeProviderStrategy($strategy);
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * Worker token / node / lease catalog for the mapped workspace only.
     * Raw tokens are never listed. Unmapped scope fails closed.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function workerAdminIndex(array $actor): array
    {
        return $this->workerAdminCall($actor, static function (): array {
            return ['ok' => true, 'mutation' => false];
        });
    }

    /**
     * Create an aiw_ token. The raw value is returned only in this write result.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function createWorkerToken(array $actor, string $label, string $workerType): array
    {
        return $this->workerAdminCall($actor, static function () use ($label, $workerType): array {
            $raw = \AiRepository::createWorkerToken($label, self::workerCapabilities($workerType));

            return [
                'ok' => true,
                'mutation' => true,
                'wrote_tables' => ['ai_worker_tokens'],
                'token' => $raw,
                'token_shown_once' => true,
            ];
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function revokeWorkerToken(array $actor, int $tokenId): array
    {
        return $this->workerAdminCall($actor, static function () use ($tokenId): array {
            if ($tokenId < 1) {
                throw new RuntimeException('worker_token_required');
            }
            \AiRepository::revokeWorkerToken($tokenId);

            return [
                'ok' => true,
                'mutation' => true,
                'wrote_tables' => ['ai_worker_tokens', 'ai_worker_nodes'],
            ];
        });
    }

    /**
     * @return list<string>
     */
    public static function workerCapabilities(string $workerType): array
    {
        return match ($workerType) {
            'gemini' => ['llm.gemini'],
            'grok' => ['llm.grok'],
            'cursor' => ['llm.cursor'],
            'gemini_cursor' => ['llm.gemini', 'llm.cursor'],
            'gemini_grok' => ['llm.gemini', 'llm.grok'],
            'cloud_all' => ['llm.gemini', 'llm.cursor', 'llm.grok'],
            default => ['llm', 'rag', 'forecast'],
        };
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  callable(): array<string, mixed>  $fn
     * @return array<string, mixed>
     */
    private function workerAdminCall(array $actor, callable $fn): array
    {
        $this->bootKernel();
        try {
            $scope = \ShellActorMap::resolve(
                pdo(),
                (int) ($actor['erpsmart_user_id'] ?? 0),
                (int) ($actor['workspace_id'] ?? 0),
                (int) ($actor['company_id'] ?? 0)
            );
            \InProcessKernel::useScope($scope);
            try {
                \Tenant::requirePermission('ai.workers.manage');
            } catch (\Throwable) {
                throw new RuntimeException('permission_denied');
            }
            $payload = $fn();
            $workspaceId = (int) ($scope['workspace_id'] ?? 0);
            if ($workspaceId < 1) {
                throw new RuntimeException('workspace_required');
            }

            return $payload + $this->workerAdminSnapshot($workspaceId, $scope);
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>
     */
    private function workerAdminSnapshot(int $workspaceId, array $scope): array
    {
        $url = trim((string) config('aibridge.worker_url', env('EXCELDEV_AI_WORKER_URL', '')));
        $urlConfigured = $url !== '';
        $ready = $this->engineReadiness($workspaceId);
        // Listing must use the mapped actor even if readiness or a nested kernel call dropped scope.
        \InProcessKernel::useScope($scope);
        if ((int) \Tenant::id() !== $workspaceId) {
            throw new RuntimeException('workspace_required');
        }
        $healthy = $urlConfigured && ! empty($ready['worker_healthy']);
        $tokens = [];
        foreach (\AiRepository::workerTokens() as $row) {
            $caps = json_decode((string) ($row['capabilities_json'] ?? '[]'), true);
            $tokens[] = [
                'id' => (int) ($row['id'] ?? 0),
                'label' => (string) ($row['label'] ?? ''),
                'token_prefix' => (string) ($row['token_prefix'] ?? ''),
                'capabilities' => is_array($caps) ? array_values(array_map('strval', $caps)) : [],
                'active' => (int) ($row['active'] ?? 0) === 1,
                'created_at' => (string) ($row['created_at'] ?? ''),
                'created_at_jalali' => $this->jalaliStamp((string) ($row['created_at'] ?? '')),
                'last_used_at' => (string) ($row['last_used_at'] ?? ''),
                'last_used_at_jalali' => $this->jalaliStamp((string) ($row['last_used_at'] ?? '')),
            ];
        }
        $workers = [];
        $heartbeatEvidence = false;
        foreach (\AiRepository::workers() as $row) {
            $caps = json_decode((string) ($row['capabilities_json'] ?? '[]'), true);
            $models = json_decode((string) ($row['models_json'] ?? '[]'), true);
            $lastSeen = trim((string) ($row['last_seen_at'] ?? ''));
            $fresh = $lastSeen !== '' && strtotime($lastSeen) !== false && strtotime($lastSeen) >= time() - 180;
            if ($lastSeen !== '') {
                $heartbeatEvidence = true;
            }
            $workers[] = [
                'id' => (int) ($row['id'] ?? 0),
                'node_name' => (string) ($row['node_name'] ?? ''),
                'os_name' => (string) ($row['os_name'] ?? ''),
                'cpu_cores' => (int) ($row['cpu_cores'] ?? 0),
                'cpu_model' => (string) ($row['cpu_model'] ?? ''),
                'ram_mb' => (int) ($row['ram_mb'] ?? 0),
                'capabilities' => is_array($caps) ? array_values(array_map('strval', $caps)) : [],
                'models' => is_array($models) ? array_values(array_map('strval', $models)) : [],
                'current_jobs' => (int) ($row['current_jobs'] ?? 0),
                'status' => (string) ($row['status'] ?? ''),
                'last_seen_at' => $lastSeen,
                'last_seen_at_jalali' => $this->jalaliStamp($lastSeen),
                'heartbeat_fresh' => $fresh,
                'heartbeat_label' => $lastSeen === ''
                    ? 'heartbeat ثبت نشده'
                    : ($fresh ? 'heartbeat تازه' : 'heartbeat کهنه'),
                'live' => false,
            ];
        }
        $leases = [];
        foreach (\AiRepository::workerLeases() as $row) {
            $leases[] = [
                'id' => (int) ($row['id'] ?? 0),
                'status' => (string) ($row['status'] ?? ''),
                'worker_node_id' => (int) ($row['worker_node_id'] ?? 0),
                'leased_at' => (string) ($row['leased_at'] ?? ''),
                'leased_at_jalali' => $this->jalaliStamp((string) ($row['leased_at'] ?? '')),
                'lease_expires_at' => (string) ($row['lease_expires_at'] ?? ''),
                'lease_expires_at_jalali' => $this->jalaliStamp((string) ($row['lease_expires_at'] ?? '')),
            ];
        }

        $statusText = 'تنظیم نشده؛ آماده نیست';
        if ($urlConfigured) {
            $heartbeatAt = is_string($ready['worker_heartbeat_at'] ?? null) ? trim((string) $ready['worker_heartbeat_at']) : '';
            $statusText = $healthy
                ? ($heartbeatAt !== '' ? 'سالم؛ آخرین heartbeat '.$this->jalaliStamp($heartbeatAt) : 'سالم')
                : ($heartbeatAt !== '' ? 'آماده نیست؛ آخرین heartbeat '.$this->jalaliStamp($heartbeatAt) : 'آماده نیست؛ heartbeat ثبت نشده');
        }

        return [
            'workspace_id' => $workspaceId,
            'worker_url_configured' => $urlConfigured,
            'worker_healthy' => $healthy,
            'worker_ready' => $urlConfigured && $healthy,
            'worker_heartbeat_at' => $ready['worker_heartbeat_at'] ?? null,
            'worker_heartbeat_at_jalali' => is_string($ready['worker_heartbeat_at'] ?? null)
                ? $this->jalaliStamp((string) $ready['worker_heartbeat_at'])
                : '',
            'heartbeat_evidence' => $heartbeatEvidence,
            'worker_status' => $statusText,
            'llm_round' => false,
            'tokens' => $tokens,
            'workers' => $workers,
            'leases' => $leases,
        ];
    }

    private function jalaliStamp(string $canonical): string
    {
        $canonical = trim($canonical);
        if ($canonical === '' || ! class_exists('Jalali')) {
            return '';
        }
        $date = (string) \Jalali::fromGregorian($canonical);
        if ($date === '') {
            return '';
        }
        $shown = (string) \Jalali::faDigits($date);
        if (preg_match('/\b(\d{2}:\d{2}(?::\d{2})?)\b/', $canonical, $match) === 1) {
            $shown .= ' '.\Jalali::faDigits($match[1]);
        }

        return $shown;
    }

    private function workerHeartbeatAt(?int $workspaceId): ?string
    {
        if ($workspaceId === null || $workspaceId <= 0) {
            return null;
        }
        try {
            $st = pdo()->prepare('SELECT last_seen_at FROM ai_worker_nodes WHERE workspace_id=? ORDER BY last_seen_at DESC LIMIT 1');
            $st->execute([$workspaceId]);
            $value = $st->fetchColumn();
        } catch (\Throwable) {
            return null;
        }

        $heartbeat = is_string($value) ? trim($value) : '';

        return $heartbeat !== '' ? $heartbeat : null;
    }

    /**
     * Admin mapping catalog. Boots the kernel without resolving a company actor.
     *
     * @return array<string, mixed>
     */
    public function mappingAdmin(): array
    {
        $this->bootKernel();
        try {
            return [
                'ok' => true,
                'bindings' => \ShellActorMap::listAll(pdo()),
                'catalog' => \ShellActorMap::catalog(pdo()),
                'mutation' => false,
            ];
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function mappingCreate(int $erpsmartUserId, int $excelUserId, int $workspaceId, int $companyId): array
    {
        $this->bootKernel();
        try {
            $binding = \ShellActorMap::create(pdo(), $erpsmartUserId, $excelUserId, $workspaceId, $companyId);

            return [
                'ok' => true,
                'binding' => $binding,
                'mutation' => true,
                'wrote_tables' => ['shell_actor_bindings'],
            ];
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function mappingRevoke(int $id): array
    {
        $this->bootKernel();
        try {
            $binding = \ShellActorMap::revoke(pdo(), $id);

            return [
                'ok' => true,
                'binding' => $binding,
                'mutation' => true,
                'wrote_tables' => ['shell_actor_bindings'],
            ];
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    /**
     * Root workspace access catalog for the mapped actor. Fail-closed without mapping.
     *
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function workspaceAccessIndex(array $actor): array
    {
        return $this->workspaceAccessCall($actor, static function (array $scope): array {
            return \ShellWorkspaceAccess::catalog(pdo(), $scope);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function workspaceAccessAddMember(array $actor, array $input): array
    {
        return $this->workspaceAccessCall($actor, static function (array $scope) use ($input): array {
            return \ShellWorkspaceAccess::addMember(pdo(), $scope, $input);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function workspaceAccessUpdateMember(array $actor, int $memberId, int $roleId): array
    {
        return $this->workspaceAccessCall($actor, static function (array $scope) use ($memberId, $roleId): array {
            return \ShellWorkspaceAccess::updateMember(pdo(), $scope, $memberId, $roleId);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @return array<string, mixed>
     */
    public function workspaceAccessRemoveMember(array $actor, int $memberId): array
    {
        return $this->workspaceAccessCall($actor, static function (array $scope) use ($memberId): array {
            return \ShellWorkspaceAccess::removeMember(pdo(), $scope, $memberId);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function workspaceAccessSaveRole(array $actor, array $input): array
    {
        return $this->workspaceAccessCall($actor, static function (array $scope) use ($input): array {
            return \ShellWorkspaceAccess::saveRole(pdo(), $scope, $input);
        });
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  callable(array<string, mixed>): array<string, mixed>  $fn
     * @return array<string, mixed>
     */
    private function workspaceAccessCall(array $actor, callable $fn): array
    {
        $this->bootKernel();
        $root = $this->rootPath();
        if ($root !== '') {
            require_once $root.'/app/Core/ShellWorkspaceAccess.php';
        }
        try {
            $scope = \ShellActorMap::resolve(
                pdo(),
                (int) ($actor['erpsmart_user_id'] ?? 0),
                (int) ($actor['workspace_id'] ?? 0),
                (int) ($actor['company_id'] ?? 0)
            );
            \InProcessKernel::useScope($scope);

            return $fn($scope);
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    public function kernel(): void
    {
        $this->bootKernel();
    }

    private static ?string $resolvedRoot = null;

    public function rootPath(): string
    {
        if (self::$resolvedRoot !== null) {
            return self::$resolvedRoot;
        }
        $candidates = [
            (string) config('aibridge.root_path', ''),
            (string) env('EXCELDEV_ROOT', ''),
            '/opt/excel-dev',
            dirname(base_path()),
        ];
        foreach ($candidates as $path) {
            $path = rtrim($path, '/\\');
            if ($path !== '' && is_file($path.'/app/Core/InProcessKernel.php')) {
                return self::$resolvedRoot = $path;
            }
        }

        return self::$resolvedRoot = '';
    }

    /**
     * @param  array{erpsmart_user_id:int,workspace_id:int,company_id:int}  $actor
     * @param  callable(array<string, mixed>): array<string, mixed>  $fn
     * @return array<string, mixed>
     */
    private function call(array $actor, callable $fn): array
    {
        $this->bootKernel();
        try {
            $scope = \ShellActorMap::resolve(
                pdo(),
                (int) ($actor['erpsmart_user_id'] ?? 0),
                (int) ($actor['workspace_id'] ?? 0),
                (int) ($actor['company_id'] ?? 0)
            );
            \InProcessKernel::useScope($scope);
            $data = $fn($scope);
            $data['transport'] = 'in-process';

            return $data;
        } finally {
            \InProcessKernel::clearScope();
        }
    }

    private function bootKernel(): void
    {
        if (class_exists('InProcessKernel', false) && \InProcessKernel::booted()) {
            return;
        }
        $root = $this->rootPath();
        if ($root === '') {
            throw new RuntimeException('root_not_mounted');
        }
        require_once $root.'/app/Core/InProcessKernel.php';
        $timezone = date_default_timezone_get();
        try {
            \InProcessKernel::boot($root);
        } finally {
            date_default_timezone_set($timezone);
        }
    }
}
