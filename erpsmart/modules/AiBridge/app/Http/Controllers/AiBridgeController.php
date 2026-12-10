<?php

namespace Modules\AiBridge\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\AiBridge\Database\State\EnsureAiBridgeBuilderDefinitionIsPresent;
use Modules\AiBridge\Services\AiBridgeChatService;
use Modules\AiBridge\Services\CapabilityCatalog;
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

    public function ensureBuilderDefinition(EnsureAiBridgeBuilderDefinitionIsPresent $ensurer): JsonResponse
    {
        $result = $ensurer();

        return response()->json(['ok' => true] + $result);
    }
}
