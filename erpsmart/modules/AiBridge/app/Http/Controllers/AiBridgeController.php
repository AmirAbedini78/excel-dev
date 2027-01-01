<?php

namespace Modules\AiBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Database\State\EnsureAiBridgeBuilderDefinitionIsPresent;
use Modules\AiBridge\Support\AssistantPlaneReader;
use Modules\AiBridge\Support\CopilotRolePlane;
use Modules\AiBridge\Support\SemanticRoutePlane;
use Modules\AiBridge\Services\AiBridgeChatService;
use Modules\AiBridge\Services\CapabilityCatalog;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\AiBridge\Services\SorBridgeClient;
use RuntimeException;
use Throwable;

class AiBridgeController extends Controller
{
    public function status(Request $request, CapabilityCatalog $catalog, SorBridgeClient $sor): JsonResponse
    {
        try {
            $this->assertErpSmartPermission($request, 'ai.use');
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }

        return response()->json([
            'ok' => true,
            'module' => 'AiBridge',
            'status' => 'active',
            'contract' => CapabilityCatalog::CONTRACT_VERSION,
            'sor' => 'excel-dev root PHP control plane',
            'sor_configured' => $sor->configured(),
            'host_api_doc' => 'docs/ai/merge/04-HOST-API-ENGINE.md',
            'domain_mapping_doc' => 'docs/ai/merge/13-DOMAIN-MAPPING.md',
            'mcp_default' => config('aibridge.mcp_default', 'off'),
            'mutations' => 'forbidden_on_bridge',
            'allowed_read_tools' => config('aibridge.allowed_read_tools', []),
            'builder_definition_slug' => config('aibridge.builder_definition_slug'),
            'tool_count' => count($catalog->tools()),
            'read_cut' => $catalog->readCut(),
        ]);
    }

    public function catalog(Request $request, CapabilityCatalog $catalog, RootAppGateway $root): JsonResponse
    {
        try {
            $this->assertErpSmartPermission($request, 'ai.use');
            $payload = ['ok' => true] + $catalog->payload();
            $payload['skills'] = [];
            $payload['skill_count'] = 0;
            $payload['skills_empty_message'] = 'برای دیدن مهارت‌ها یک شرکت نگاشت‌شده انتخاب کنید.';
            $payload['skills_note'] = 'فهرست مهارت‌های AiCapabilityRegistry با مجوز کاربر نگاشت‌شده فیلتر می‌شود. دیدن مهارت مجوز اضافه نمی‌دهد.';
            $payload['mutation'] = false;

            if ($root->available()) {
                $actor = null;
                if ($request->filled('workspace_id') && $request->filled('company_id')) {
                    $actor = $this->actor($request, 'ai.use');
                } else {
                    $actor = \Modules\AiBridge\Support\ShellCompanyScope::actor();
                }
                if ($actor !== null) {
                    $skills = $root->skillCatalog($actor);
                    $payload['skills'] = $skills['skills'] ?? [];
                    $payload['skill_count'] = (int) ($skills['skill_count'] ?? count($payload['skills']));
                    $payload['skills_empty_message'] = (string) ($skills['empty_message'] ?? '');
                    $payload['skills_note'] = (string) ($skills['note'] ?? $payload['skills_note']);
                    $payload['read_cut'] = $skills['read_cut'] ?? $payload['read_cut'];
                }
            }

            return response()->json($payload);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function assistantPlane(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->assistantRead($request, $root, static fn (): array => AssistantPlaneReader::overview());
    }

    public function assistantFindingsGenerate(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->assistantRead($request, $root, static fn (): array => AssistantPlaneReader::generateFindings());
    }

    public function assistantConversation(Request $request, RootAppGateway $root, int $id): JsonResponse
    {
        return $this->assistantRead($request, $root, static fn (): array => AssistantPlaneReader::conversation($id));
    }

    public function assistantJob(Request $request, RootAppGateway $root, int $id): JsonResponse
    {
        return $this->assistantRead($request, $root, static fn (): array => AssistantPlaneReader::job($id));
    }

    public function assistantRagRetrieve(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'query' => 'required|string|max:500',
            'workspace_id' => 'nullable|integer|min:1',
            'company_id' => 'nullable|integer|min:1',
        ]);
        $query = (string) $validated['query'];

        return $this->assistantRead($request, $root, static fn (): array => AssistantPlaneReader::ragRetrieve($query));
    }

    public function assistantSemanticRoutes(Request $request, RootAppGateway $root): JsonResponse
    {
        $request->validate([
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        return $this->assistantRead($request, $root, static fn (): array => SemanticRoutePlane::list());
    }

    public function assistantSemanticRemember(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'route_key' => 'nullable|string|max:64',
            'prompt' => 'nullable|string|max:2000',
            'planner_version' => 'nullable|string|max:80',
            'contract_version' => 'nullable|string|max:80',
            'plan' => 'required|array',
            'source' => 'nullable|string|max:40',
            'confidence' => 'nullable|numeric|min:0|max:1',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        return $this->assistantRead($request, $root, static fn (): array => SemanticRoutePlane::remember($validated));
    }

    public function assistantSemanticLookup(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'route_key' => 'nullable|string|max:64',
            'prompt' => 'nullable|string|max:2000',
            'planner_version' => 'nullable|string|max:80',
            'contract_version' => 'nullable|string|max:80',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        return $this->assistantRead($request, $root, static fn (): array => SemanticRoutePlane::lookup($validated));
    }

    public function assistantCopilotRoles(Request $request, RootAppGateway $root): JsonResponse
    {
        $request->validate([
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        return $this->assistantRead($request, $root, static fn (): array => CopilotRolePlane::overview());
    }

    public function assistantCopilotRoleSelect(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'role' => 'required|string|max:40',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);
        $role = (string) $validated['role'];

        return $this->assistantRead($request, $root, static fn (): array => CopilotRolePlane::select($role));
    }

    /**
     * @param  callable(): array<string, mixed>  $reader
     */
    private function assistantRead(Request $request, RootAppGateway $root, callable $reader): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $this->assertErpSmartPermission($request, 'ai.use');
            if ($request->filled('workspace_id') && $request->filled('company_id')) {
                $actor = $this->actor($request, 'ai.use');
            } else {
                $actor = \Modules\AiBridge\Support\ShellCompanyScope::actor();
                if ($actor === null) {
                    $actor = $this->actor($request, 'ai.use');
                }
            }

            return response()->json($root->scoped($actor, static fn (): array => $reader()));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function masterDataSearch(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'entity' => 'required|string|in:customer,supplier,product',
            'query' => 'required|string|max:120',
            'limit' => 'nullable|integer|min:1|max:50',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $actor = $this->actor($request, 'ai.use', 'accounting.master.view');

            return response()->json($root->read('master_data_search', [
                'entity' => $validated['entity'],
                'query' => $validated['query'],
                'limit' => $validated['limit'] ?? 30,
            ], $actor));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function scope(Request $request, RootAppGateway $root): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'bindings' => []], 503);
        }
        try {
            $userId = (int) ($request->user()?->id ?? 0);

            $current = \Modules\AiBridge\Support\ShellCompanyScope::current();
            $money = null;
            if (! empty($current['workspace_id']) && ! empty($current['company_id']) && class_exists('IranLocalizationMoney')) {
                $money = \IranLocalizationMoney::companyDisplayContext(
                    (int) $current['workspace_id'],
                    (int) $current['company_id']
                );
            }

            return response()->json([
                'ok' => true,
                'bindings' => $root->bindings($userId),
                'workspace_id' => $current['workspace_id'] ?? null,
                'company_id' => $current['company_id'] ?? null,
                'money' => $money,
                'mutation' => false,
            ]);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function selectScope(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted'], 503);
        }
        try {
            $actor = $this->actor($request);
            $root->context($actor);
            \Modules\AiBridge\Support\ShellCompanyScope::remember(
                (int) $validated['workspace_id'],
                (int) $validated['company_id']
            );

            $money = null;
            if (class_exists('IranLocalizationMoney')) {
                $money = \IranLocalizationMoney::companyDisplayContext(
                    (int) $validated['workspace_id'],
                    (int) $validated['company_id']
                );
            }

            return response()->json([
                'ok' => true,
                'workspace_id' => (int) $validated['workspace_id'],
                'company_id' => (int) $validated['company_id'],
                'money' => $money,
                'mutation' => false,
            ]);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function proposalsInbox(Request $request, RootAppGateway $root): JsonResponse
    {
        if (! $root->available()) {
            return response()->json([
                'ok' => false,
                'error' => 'root_not_mounted',
                'execute' => false,
            ], 503);
        }

        try {
            $actor = $this->actor($request, 'ai.use');

            return response()->json([
                'ok' => true,
                'proposals' => $root->proposals((int) $request->integer('limit', 30), $actor),
                'execute' => false,
                'mutation' => false,
            ]);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function connection(Request $request, AiBridgeChatService $chat, CapabilityCatalog $catalog): JsonResponse
    {
        try {
            $this->assertErpSmartPermission($request, 'ai.use');
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }

        return response()->json([
            'ok' => true,
            'connection' => $chat->connection(),
            'tools' => $chat->tools(),
            'greeting' => $chat->greeting($chat->connection(), $chat->tools()),
            'read_cut' => $catalog->readCut(),
            'mutation' => false,
        ]);
    }

    public function updateConnection(Request $request, AiBridgeChatService $chat): JsonResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);

        $validated = $request->validate([
            'engine_mode' => 'nullable|string|in:host_api,remote_worker,auto',
            'provider_strategy' => 'nullable|string|in:local_only,local_first,cloud_first,cloud_only',
        ]);
        $mode = trim((string) ($validated['engine_mode'] ?? ''));
        $strategy = trim((string) ($validated['provider_strategy'] ?? ''));
        if ($mode === '' && $strategy === '') {
            return response()->json([
                'ok' => false,
                'error' => 'engine_mode_or_provider_strategy_required',
                'mutation' => false,
            ], 422);
        }

        try {
            if ($mode !== '') {
                $chat->storeMode($mode);
            }
            if ($strategy !== '') {
                $chat->storeProviderStrategy($strategy);
            }
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }

        return response()->json([
            'ok' => true,
            'connection' => $chat->connection(),
            'mutation' => false,
        ]);
    }

    public function workers(Request $request, RootAppGateway $root): JsonResponse
    {
        return $this->workerAdmin($request, $root, static fn (array $actor): array => $root->workerAdminIndex($actor));
    }

    public function createWorkerToken(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'label' => 'nullable|string|max:160',
            'worker_type' => 'nullable|string|in:ollama,gemini,grok,cursor,gemini_cursor,gemini_grok,cloud_all',
            'workspace_id' => 'nullable|integer|min:1',
            'company_id' => 'nullable|integer|min:1',
        ]);

        return $this->workerAdmin($request, $root, static function (array $actor) use ($root, $validated): array {
            return $root->createWorkerToken(
                $actor,
                (string) ($validated['label'] ?? 'Local AI Worker'),
                (string) ($validated['worker_type'] ?? 'ollama')
            );
        }, true);
    }

    public function revokeWorkerToken(Request $request, RootAppGateway $root, int $id): JsonResponse
    {
        return $this->workerAdmin($request, $root, static fn (array $actor): array => $root->revokeWorkerToken($actor, $id));
    }

    /**
     * Mapped workspace only. Token/lease admin never falls back to the first workspace.
     *
     * @param  callable(array{erpsmart_user_id:int,workspace_id:int,company_id:int}): array<string, mixed>  $action
     */
    private function workerAdmin(Request $request, RootAppGateway $root, callable $action, bool $noStore = false): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $this->assertErpSmartPermission($request, 'ai.use');
            $payload = $action($this->workerActor($request));
            unset($payload['transport']);
            $this->assertWorkerPayloadSafe($payload, $noStore);
            $response = response()->json($payload);
            if ($noStore) {
                $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate');
            }

            return $response;
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    /**
     * @return array{erpsmart_user_id:int,workspace_id:int,company_id:int}
     */
    private function workerActor(Request $request): array
    {
        $user = $request->user();
        if ($user === null) {
            throw new RuntimeException('scope_unmapped');
        }

        $workspaceId = (int) $request->input('workspace_id', 0);
        $companyId = (int) $request->input('company_id', 0);
        if ($workspaceId < 1 || $companyId < 1) {
            $current = \Modules\AiBridge\Support\ShellCompanyScope::actor();
            if (is_array($current) && (int) ($current['erpsmart_user_id'] ?? 0) === (int) $user->id) {
                return $current;
            }
            throw new RuntimeException('scope_unmapped');
        }

        return [
            'erpsmart_user_id' => (int) $user->id,
            'workspace_id' => $workspaceId,
            'company_id' => $companyId,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function assertWorkerPayloadSafe(array $payload, bool $allowOnceToken): void
    {
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE) ?: '';
        if (str_contains($encoded, 'token_hash') || str_contains($encoded, 'lease_hash') || str_contains($encoded, 'lease_token')) {
            throw new RuntimeException('worker_payload_unsafe');
        }
        if (! $allowOnceToken && preg_match('/\baiw_[0-9a-f]{48}\b/', $encoded) === 1) {
            throw new RuntimeException('worker_payload_unsafe');
        }
        if ($allowOnceToken) {
            $raw = (string) ($payload['token'] ?? '');
            if ($raw === '' || preg_match('/^aiw_[0-9a-f]{48}$/', $raw) !== 1) {
                throw new RuntimeException('worker_token_missing');
            }
            $without = $payload;
            unset($without['token']);
            $rest = json_encode($without, JSON_UNESCAPED_UNICODE) ?: '';
            if (str_contains($rest, $raw)) {
                throw new RuntimeException('worker_payload_unsafe');
            }
        }
    }

    public function chat(Request $request, AiBridgeChatService $chat, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
            'workspace_id' => 'nullable|integer|min:1',
            'company_id' => 'nullable|integer|min:1',
            'conversation_id' => 'nullable|integer|min:1',
            'page_path' => 'nullable|string|max:180',
            'page_context' => 'nullable|array',
            'page_context.path' => 'nullable|string|max:180',
            'page_context.entities' => 'nullable|array|max:8',
            'page_context.entities.*.type' => 'nullable|string|max:40',
            'page_context.entities.*.id' => 'nullable|integer|min:1',
        ]);

        try {
            $this->assertErpSmartPermission($request, 'ai.use');
            $actor = null;
            if (! empty($validated['workspace_id']) && ! empty($validated['company_id'])) {
                $actor = $this->actor($request, 'ai.use');
                $chat->useActor($actor);
            } else {
                $actor = \Modules\AiBridge\Support\ShellCompanyScope::actor();
                if ($actor !== null) {
                    $chat->useActor($actor);
                }
            }
            if ($actor !== null && $root->available()) {
                try {
                    $role = (string) ($root->scoped($actor, static fn (): array => [
                        'role' => CopilotRolePlane::current(),
                    ])['role'] ?? CopilotRolePlane::DEFAULT);
                    $chat->useCopilotRole($role);
                } catch (Throwable) {
                    $chat->useCopilotRole(CopilotRolePlane::DEFAULT);
                }
            }

            $conversationId = isset($validated['conversation_id']) ? (int) $validated['conversation_id'] : null;
            $pageContext = $this->incomingPageContext($validated);
            $payload = $chat->reply($validated['message'], $conversationId ?: null, $pageContext);
            $payload['llm_round'] = (bool) ($payload['llm_round'] ?? false);
            $payload['proposal_created'] = (bool) ($payload['proposal_created'] ?? false);
            $payload = $chat->sanitizeBrowserPayload($payload);

            return response()->json($payload);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function sidecarSearch(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'nullable|string|max:80',
            'workspace_id' => 'nullable|integer|min:1',
            'company_id' => 'nullable|integer|min:1',
        ]);

        return $this->sidecarRead($request, $root, static function () use ($validated): array {
            return \Modules\AiBridge\Support\SidecarPlane::search((string) ($validated['q'] ?? ''));
        });
    }

    public function sidecarConversation(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'conversation_id' => 'required|integer|min:1',
            'workspace_id' => 'nullable|integer|min:1',
            'company_id' => 'nullable|integer|min:1',
        ]);

        return $this->sidecarRead($request, $root, static function () use ($validated): array {
            return \Modules\AiBridge\Support\SidecarPlane::conversation((int) $validated['conversation_id']);
        });
    }

    /**
     * @param  callable(): array<string, mixed>  $reader
     */
    private function sidecarRead(Request $request, RootAppGateway $root, callable $reader): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $this->assertErpSmartPermission($request, 'ai.use');
            $actor = $this->sidecarActor($request);
            $payload = $root->scoped($actor, static fn (): array => $reader());
            unset($payload['transport']);

            return response()->json($payload);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    /**
     * @return array{erpsmart_user_id:int,workspace_id:int,company_id:int}
     */
    private function sidecarActor(Request $request): array
    {
        if ($request->filled('workspace_id') && $request->filled('company_id')) {
            return $this->actor($request, 'ai.use');
        }
        $actor = \Modules\AiBridge\Support\ShellCompanyScope::actor();
        if ($actor === null) {
            throw new RuntimeException('scope_unmapped');
        }

        return $actor;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>|null
     */
    private function incomingPageContext(array $validated): ?array
    {
        $page = is_array($validated['page_context'] ?? null) ? $validated['page_context'] : [];
        if (! empty($validated['page_path']) && empty($page['path'])) {
            $page['path'] = (string) $validated['page_path'];
        }
        if ($page === [] || trim((string) ($page['path'] ?? '')) === '') {
            return null;
        }

        return $page;
    }

    public function operations(Request $request, RootAppGateway $root, CapabilityCatalog $catalog): JsonResponse
    {
        if (! $root->available()) {
            return response()->json([
                'ok' => false,
                'error' => 'root_not_mounted',
                'mutation' => false,
            ], 503);
        }

        try {
            $actor = $this->actor($request, 'ai.use');
            $snapshot = $root->read('company_snapshot', [], $actor);
            $capabilities = $root->read('copilot_capabilities', [], $actor);
            $skills = $root->skillCatalog($actor);

            return response()->json([
                'ok' => true,
                'mutation' => false,
                'posting' => 'blocked',
                'context' => $root->context($actor),
                'snapshot' => $snapshot['result'] ?? $snapshot,
                'capabilities' => $capabilities['result'] ?? $capabilities,
                'skills' => $skills['skills'] ?? [],
                'skill_count' => (int) ($skills['skill_count'] ?? 0),
                'skills_empty_message' => (string) ($skills['empty_message'] ?? ''),
                'skills_note' => (string) ($skills['note'] ?? ''),
                'catalog' => $catalog->tools(),
                'read_cut' => $skills['read_cut'] ?? $catalog->readCut(),
                'proposals' => $root->proposals(30, $actor),
            ]);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function operationsTrialBalance(Request $request, RootAppGateway $root): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $actor = $this->actor($request, 'ai.use', 'accounting.reports.view');
            $payload = $root->read('trial_balance', [], $actor);
            $rows = $payload['result'] ?? [];
            if (! is_array($rows)) {
                $rows = [];
            }
            $debit = 0.0;
            $credit = 0.0;
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $debit += (float) ($row['debit'] ?? 0);
                $credit += (float) ($row['credit'] ?? 0);
            }

            return response()->json([
                'ok' => true,
                'mutation' => false,
                'posting' => 'blocked',
                'transport' => (string) ($payload['transport'] ?? 'in-process'),
                'row_count' => count($rows),
                'total_debit' => $debit,
                'total_credit' => $credit,
                'rows' => $rows,
            ]);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function operationsSearch(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'kind' => 'required|string|in:parties,items,customer,supplier,product',
            'query' => 'required|string|max:120',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $actor = $this->actor($request, 'ai.use', 'accounting.master.view');
            $kind = $validated['kind'];
            if ($kind === 'parties') {
                $payload = $root->read('search_parties', ['query' => $validated['query']], $actor);
            } elseif ($kind === 'items') {
                $payload = $root->read('search_items', ['query' => $validated['query']], $actor);
            } else {
                $payload = $root->read('master_data_search', [
                    'entity' => $kind,
                    'query' => $validated['query'],
                    'limit' => 20,
                ], $actor);
            }

            return response()->json($payload);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function salesO2cPanel(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $actor = $this->actor($request, 'sales.view');

            return response()->json($root->salesO2cRead($id, $actor));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function domainSurface(string $kind, Request $request, RootAppGateway $root): JsonResponse
    {
        $allowed = [
            'p2p' => 'purchasing.view',
            'costing' => 'accounting.reports.view',
            'bi' => 'accounting.reports.view',
            'workflows' => 'workflow.view',
            'production' => 'production.view',
            'trade' => 'trade.view',
            'procurement' => 'purchasing.view',
            'trading_cockpit' => 'purchasing.view',
            'manufacturing_cockpit' => 'production.view',
            'operations' => 'operations.view',
        ];
        if (! isset($allowed[$kind])) {
            return response()->json(['ok' => false, 'error' => 'unknown_surface', 'mutation' => false], 404);
        }
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }
        try {
            $actor = $this->actor($request, $allowed[$kind]);

            return response()->json($root->domainSurface($kind, $actor));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function operationsRead(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'tool' => 'required|string|in:recent_sales,inventory_position,search_warehouses,search_cash_accounts,check_analytics,search_parties,search_items',
            'query' => 'nullable|string|max:120',
            'limit' => 'nullable|integer|min:1|max:100',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);

        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        $tool = $validated['tool'];
        $args = [];
        if (in_array($tool, ['search_parties', 'search_items', 'search_cash_accounts', 'search_warehouses'], true)) {
            $query = trim((string) ($validated['query'] ?? ''));
            $args['query'] = $query === '' ? '%' : $query;
        }
        if (in_array($tool, ['recent_sales', 'inventory_position', 'check_analytics'], true)) {
            $args['limit'] = (int) ($validated['limit'] ?? 40);
        }
        if ($tool === 'check_analytics') {
            $args['direction'] = 'all';
            $args['status'] = 'all';
            $args['due_scope'] = 'all';
        }

        try {
            $permissions = ['ai.use', $this->readPermission($tool)];
            $actor = $this->actor($request, ...$permissions);
            $payload = $root->read($tool, $args, $actor);
            $payload['posting'] = 'blocked';

            return response()->json($payload);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function proposalDetail(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }
        try {
            return response()->json($root->proposalDetail($id, $this->actor($request, 'ai.use')));
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function transitionProposal(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        $action = (string) $request->route('action');
        $validated = $request->validate([
            'expected_version' => 'required|integer|min:1',
            'idempotency_key' => 'required|string|min:8|max:190',
            'workspace_id' => 'required|integer|min:1',
            'company_id' => 'required|integer|min:1',
        ]);
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'executed' => false, 'mutation' => false], 503);
        }
        try {
            $permissions = ['ai.use', 'ai.actions.approve'];
            if ($action === 'execute') {
                // Master-data proposals keep the previous check even when the id is outside the scope.
                $needed = ['accounting.master.manage'];
                try {
                    $needed = $root->proposalExecutePermissions($id, $this->actor($request, 'ai.use', 'ai.actions.approve')) ?: $needed;
                } catch (Throwable) {
                }
                array_push($permissions, ...$needed);
            }
            $result = $root->transitionProposal(
                $action,
                $id,
                $this->actor($request, ...$permissions),
                (int) $validated['expected_version'],
                (string) $validated['idempotency_key']
            );

            return response()->json(['ok' => true] + $result);
        } catch (Throwable $e) {
            return $this->kernelError($e);
        }
    }

    public function confirmProposal(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        return response()->json([
            'ok' => false,
            'id' => $id,
            'confirmed' => false,
            'executed' => false,
            'posting' => 'none',
            'mutation' => false,
            'error' => 'confirm_is_not_a_transition',
            'message' => 'تأیید و اجرا دو انتقال جدا هستند. این مسیر دیگر وضعیت را عوض نمی‌کند.',
        ], 409);
    }

    public function ensureBuilderDefinition(EnsureAiBridgeBuilderDefinitionIsPresent $ensurer): JsonResponse
    {
        $result = $ensurer();

        return response()->json(['ok' => true] + $result);
    }

    /**
     * @return array{erpsmart_user_id:int,workspace_id:int,company_id:int}
     */
    private function actor(Request $request, string ...$permissions): array
    {
        foreach ($permissions as $permission) {
            $this->assertErpSmartPermission($request, $permission);
        }
        $workspaceId = (int) $request->input('workspace_id', 0);
        $companyId = (int) $request->input('company_id', 0);
        if ($workspaceId < 1 || $companyId < 1) {
            throw new RuntimeException('scope_required');
        }

        return [
            'erpsmart_user_id' => (int) $request->user()->id,
            'workspace_id' => $workspaceId,
            'company_id' => $companyId,
        ];
    }

    private function assertErpSmartPermission(Request $request, string $permission): void
    {
        $user = $request->user();
        if ($user === null) {
            throw new RuntimeException('erpsmart_permission_denied');
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return;
        }
        if (! method_exists($user, 'hasPermissionTo')) {
            throw new RuntimeException('erpsmart_permission_denied');
        }
        try {
            $allowed = (bool) $user->hasPermissionTo($permission);
        } catch (Throwable) {
            $allowed = false;
        }
        if (! $allowed) {
            throw new RuntimeException('erpsmart_permission_denied');
        }
    }

    private function readPermission(string $tool): string
    {
        return match ($tool) {
            'search_parties', 'search_items' => 'accounting.master.view',
            'recent_sales' => 'sales.view',
            'inventory_position', 'search_warehouses' => 'inventory.view',
            'search_cash_accounts', 'check_analytics' => 'accounting.view',
            default => 'ai.use',
        };
    }

    private function kernelError(Throwable $e): JsonResponse
    {
        $code = $e->getMessage();
        $status = match ($code) {
            'proposal_not_scoped', 'proposal_not_found', 'conversation_not_found', 'job_not_found', 'crm_party_not_found', 'company_not_found' => 404,
            'scope_unmapped', 'membership_revoked', 'company_forbidden', 'actor_inactive', 'workspace_inactive', 'permission_denied', 'erpsmart_permission_denied', 'workspace_required', 'دسترسی لازم برای این عملیات را ندارید.' => 403,
            'scope_required', 'idempotency_required', 'version_required', 'worker_token_required', 'worker_token_missing', 'worker_payload_unsafe', 'page_context_invalid',
            'semantic_route_key_invalid', 'semantic_route_planner_invalid', 'semantic_route_contract_invalid', 'semantic_route_contract_mismatch',
            'semantic_route_plan_required', 'semantic_route_source_invalid', 'semantic_plan_key_not_allowed', 'semantic_plan_id_forbidden',
            'semantic_plan_intent_invalid', 'semantic_plan_query_invalid', 'semantic_plan_kind_invalid', 'semantic_plan_scope_invalid',
            'semantic_plan_period_invalid', 'semantic_plan_entity_too_long', 'semantic_plan_custom_dates_invalid',
            'semantic_plan_jalali_month_invalid', 'semantic_plan_group_invalid', 'semantic_plan_compare_period_invalid',
            'semantic_route_allowlist_forbidden', 'semantic_route_tool_forbidden',
            'copilot_role_unknown', 'copilot_role_supervisor_blocked', 'copilot_role_permission_mutated' => 422,
            'version_conflict', 'invalid_transition', 'shell_domain_not_in_slice', 'confirm_is_not_a_transition', 'idempotency_actor_conflict', 'record_changed', 'write_in_progress' => 409,
            'root_not_mounted' => 503,
            default => 422,
        };

        return response()->json([
            'ok' => false,
            'error' => $code,
            'executed' => false,
            'mutation' => false,
        ], $status);
    }
}
