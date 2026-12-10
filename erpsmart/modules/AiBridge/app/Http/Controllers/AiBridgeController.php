<?php

namespace Modules\AiBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Database\State\EnsureAiBridgeBuilderDefinitionIsPresent;
use Modules\AiBridge\Services\AiBridgeChatService;
use Modules\AiBridge\Services\CapabilityCatalog;
use Modules\AiBridge\Services\RootAppGateway;
use Modules\AiBridge\Services\SorBridgeClient;
use Throwable;

class AiBridgeController extends Controller
{
    public function status(CapabilityCatalog $catalog, SorBridgeClient $sor): JsonResponse
    {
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
        ]);
    }

    public function catalog(CapabilityCatalog $catalog): JsonResponse
    {
        return response()->json(['ok' => true] + $catalog->payload());
    }

    public function masterDataSearch(Request $request, SorBridgeClient $sor): JsonResponse
    {
        $validated = $request->validate([
            'entity' => 'required|string|in:customer,supplier,product',
            'query' => 'required|string|max:120',
            'limit' => 'nullable|integer|min:1|max:50',
            'company_id' => 'nullable|integer|min:1',
        ]);

        if (! $sor->configured()) {
            return response()->json([
                'ok' => false,
                'error' => 'sor_unconfigured',
                'hint' => 'Set EXCELDEV_SOR_BASE_URL to the excel-dev origin hosting aibridge_api.php',
                'mutation' => false,
            ], 503);
        }

        try {
            $payload = $sor->call('master_data_search', [
                'entity' => $validated['entity'],
                'query' => $validated['query'],
                'limit' => $validated['limit'] ?? 30,
                'company_id' => $validated['company_id'] ?? null,
            ], [], 'GET');

            return response()->json($payload);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
                'mutation' => false,
            ], 502);
        }
    }

    public function proposalsInbox(Request $request, SorBridgeClient $sor): JsonResponse
    {
        if (! $sor->configured()) {
            return response()->json([
                'ok' => false,
                'error' => 'sor_unconfigured',
                'execute' => false,
            ], 503);
        }

        try {
            $payload = $sor->call('proposals_inbox', [
                'limit' => (int) $request->integer('limit', 30),
            ]);
            $payload['execute'] = false;

            return response()->json($payload);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
                'execute' => false,
            ], 502);
        }
    }

    public function connection(AiBridgeChatService $chat): JsonResponse
    {
        return response()->json([
            'ok' => true,
            'connection' => $chat->connection(),
            'tools' => $chat->tools(),
            'greeting' => $chat->greeting($chat->connection(), $chat->tools()),
            'mutation' => false,
        ]);
    }

    public function updateConnection(Request $request, AiBridgeChatService $chat): JsonResponse
    {
        $validated = $request->validate([
            'engine_mode' => 'required|string|in:host_api,remote_worker,auto',
        ]);

        $chat->storeMode($validated['engine_mode']);

        return response()->json([
            'ok' => true,
            'connection' => $chat->connection(),
            'mutation' => false,
        ]);
    }

    public function chat(Request $request, AiBridgeChatService $chat): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:2000',
        ]);

        return response()->json($chat->reply($validated['message']));
    }

    public function operations(RootAppGateway $root, CapabilityCatalog $catalog): JsonResponse
    {
        if (! $root->available()) {
            return response()->json([
                'ok' => false,
                'error' => 'root_not_mounted',
                'mutation' => false,
            ], 503);
        }

        try {
            $snapshot = $root->read('company_snapshot', []);
            $capabilities = $root->read('copilot_capabilities', []);

            return response()->json([
                'ok' => true,
                'mutation' => false,
                'posting' => 'blocked',
                'context' => $root->context(),
                'snapshot' => $snapshot['result'] ?? $snapshot,
                'capabilities' => $capabilities['result'] ?? $capabilities,
                'catalog' => $catalog->tools(),
                'proposals' => $root->proposals(30),
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => 'root_read_failed',
                'message' => mb_substr($e->getMessage(), 0, 300),
                'mutation' => false,
            ], 500);
        }
    }

    public function operationsTrialBalance(RootAppGateway $root): JsonResponse
    {
        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $payload = $root->read('trial_balance', []);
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
            return response()->json([
                'ok' => false,
                'error' => 'root_read_failed',
                'message' => mb_substr($e->getMessage(), 0, 300),
                'mutation' => false,
                'posting' => 'blocked',
            ], 500);
        }
    }

    public function operationsSearch(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'kind' => 'required|string|in:parties,items,customer,supplier,product',
            'query' => 'required|string|max:120',
        ]);

        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'mutation' => false], 503);
        }

        try {
            $kind = $validated['kind'];
            if ($kind === 'parties') {
                $payload = $root->read('search_parties', ['query' => $validated['query']]);
            } elseif ($kind === 'items') {
                $payload = $root->read('search_items', ['query' => $validated['query']]);
            } else {
                $payload = $root->read('master_data_search', [
                    'entity' => $kind,
                    'query' => $validated['query'],
                    'limit' => 20,
                ]);
            }

            return response()->json($payload);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => 'root_read_failed',
                'message' => mb_substr($e->getMessage(), 0, 300),
                'mutation' => false,
            ], 500);
        }
    }

    public function operationsRead(Request $request, RootAppGateway $root): JsonResponse
    {
        $validated = $request->validate([
            'tool' => 'required|string|in:recent_sales,inventory_position,search_warehouses,search_cash_accounts,check_analytics,search_parties,search_items',
            'query' => 'nullable|string|max:120',
            'limit' => 'nullable|integer|min:1|max:100',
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
            $payload = $root->read($tool, $args);
            $payload['posting'] = 'blocked';

            return response()->json($payload);
        } catch (Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => 'root_read_failed',
                'message' => mb_substr($e->getMessage(), 0, 300),
                'mutation' => false,
                'posting' => 'blocked',
            ], 500);
        }
    }

    public function confirmProposal(int $id, Request $request, RootAppGateway $root): JsonResponse
    {
        $request->validate([
            'confirm' => 'required|accepted',
        ]);

        if (! $root->available()) {
            return response()->json(['ok' => false, 'error' => 'root_not_mounted', 'executed' => false], 503);
        }

        try {
            $userId = (int) ($request->user()?->id ?? 0);

            return response()->json($root->confirmProposal($id, $userId));
        } catch (Throwable $e) {
            $status = $e->getMessage() === 'proposal_not_found' ? 404 : 500;

            return response()->json([
                'ok' => false,
                'executed' => false,
                'posting' => 'blocked',
                'error' => $e->getMessage() === 'proposal_not_found' ? 'proposal_not_found' : 'confirm_failed',
            ], $status);
        }
    }

    public function ensureBuilderDefinition(EnsureAiBridgeBuilderDefinitionIsPresent $ensurer): JsonResponse
    {
        $result = $ensurer();

        return response()->json(['ok' => true] + $result);
    }
}
