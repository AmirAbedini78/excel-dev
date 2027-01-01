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
    public function queueChat(string $prompt, array $actor, ?int $conversationId = null): array
    {
        return $this->call($actor, static function (array $scope) use ($prompt, $conversationId): array {
            $jobId = \AiRepository::queueChat(
                $prompt,
                (int) $scope['company_id'],
                $conversationId
            );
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
