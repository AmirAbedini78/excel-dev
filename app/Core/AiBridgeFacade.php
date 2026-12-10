<?php
/**
 * Read-only bridge surface for ErpSmart AiBridge module.
 * Never approves/executes proposals. Never mutates GL / stock / cash.
 * Allowlisted tools only; financial SoR stays in excel-dev PHP.
 */
final class AiBridgeFacade
{
    public const CONTRACT_VERSION = 'aibridge-read-v1';

    /** Safe vertical-slice tools exposed to ErpSmart shell. */
    public const ALLOWED_READ_TOOLS = [
        'copilot_capabilities',
        'company_snapshot',
        'master_data_search',
        'erp_entity_catalog',
        'erp_entity_search',
        'erp_entity_read',
        'search_parties',
        'search_items',
    ];

    private static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        header('X-AiBridge-Contract: ' . self::CONTRACT_VERSION);
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
    }

    private static function companyId(int $wid): int
    {
        $cid = (int)($_REQUEST['company_id'] ?? 0);
        if ($cid <= 0 && class_exists('AccountingRepository')) {
            $cid = (int)AccountingRepository::companyId();
        }
        if ($cid <= 0) {
            throw new RuntimeException('company_required');
        }
        $st = pdo()->prepare('SELECT id FROM companies WHERE id=? AND workspace_id=? AND active=1 LIMIT 1');
        $st->execute([$cid, $wid]);
        if (!(int)$st->fetchColumn()) {
            throw new RuntimeException('company_forbidden');
        }
        return $cid;
    }

    public static function catalogPayload(): array
    {
        $tools = [];
        foreach (AiToolRegistry::descriptors() as $d) {
            $name = (string)($d['name'] ?? '');
            if ($name === '' || !in_array($name, self::ALLOWED_READ_TOOLS, true)) {
                continue;
            }
            if (($d['mode'] ?? '') !== 'read') {
                continue;
            }
            $tools[] = [
                'name' => $name,
                'mode' => 'read',
                'risk' => (string)($d['risk'] ?? 'low'),
                'description' => (string)($d['description'] ?? ''),
                'parameters' => $d['parameters'] ?? new stdClass(),
                'required_permissions' => $d['required_permissions'] ?? ['ai.use'],
                'builder_surface' => self::builderSurfaceFor($name),
            ];
        }
        return [
            'contract' => self::CONTRACT_VERSION,
            'mcp_default' => 'off',
            'mutations' => 'forbidden_on_bridge',
            'host_api_modes' => ['host_api', 'remote_worker', 'auto'],
            'engine_mode' => class_exists('AiEnginePreferences') ? AiEnginePreferences::engineMode() : 'unknown',
            'master_data_entities' => array_keys(MasterDataDomain::entities()),
            'tools' => $tools,
            'builder' => [
                'definition_slug' => 'ai-master-data-lookup',
                'module_alias' => 'aibridge',
                'publish' => 'draft_only_until_explicit_operator_publish',
            ],
        ];
    }

    private static function builderSurfaceFor(string $tool): string
    {
        return match ($tool) {
            'master_data_search', 'search_parties', 'search_items' => 'builder.master_data_lookup',
            'erp_entity_catalog', 'erp_entity_search', 'erp_entity_read' => 'builder.universal_ops_read',
            'copilot_capabilities', 'company_snapshot' => 'builder.aibridge_status',
            default => 'builder.aibridge_catalog',
        };
    }

    public static function proposalsInbox(int $wid, int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $st = pdo()->prepare(
            "SELECT id, job_id, company_id, tool_name, summary, status, risk_level, created_at
             FROM ai_action_proposals
             WHERE workspace_id=? AND status='proposed'
             ORDER BY id DESC LIMIT $limit"
        );
        $st->execute([$wid]);
        $rows = $st->fetchAll() ?: [];
        foreach ($rows as &$row) {
            // Strip executable argument payloads from bridge inbox.
            unset($row['arguments_json'], $row['result_json']);
            $row['bridge_note'] = 'approve/execute only via excel-dev AI UI — not AiBridge';
        }
        unset($row);
        return $rows;
    }

    public static function handle(): void
    {
        if (!Auth::check()) {
            self::json(['ok' => false, 'error' => 'auth_required'], 401);
        }
        try {
            Tenant::requirePermission('ai.use');
        } catch (Throwable $e) {
            self::json(['ok' => false, 'error' => 'forbidden'], 403);
        }

        $body = self::body();
        $action = trim((string)($_REQUEST['action'] ?? $body['action'] ?? ''));
        $wid = Tenant::id();

        try {
            if ($action === 'status') {
                self::json([
                    'ok' => true,
                    'module' => 'AiBridge',
                    'contract' => self::CONTRACT_VERSION,
                    'sor' => 'excel-dev',
                    'mcp_default' => 'off',
                    'engine_mode' => class_exists('AiEnginePreferences') ? AiEnginePreferences::engineMode() : 'unknown',
                    'allowed_read_tools' => self::ALLOWED_READ_TOOLS,
                    'mutations' => 'forbidden_on_bridge',
                ]);
            }

            if ($action === 'catalog') {
                self::json(['ok' => true] + self::catalogPayload());
            }

            if ($action === 'proposals_inbox') {
                Tenant::requirePermission('ai.actions.approve');
                $limit = (int)($_REQUEST['limit'] ?? $body['limit'] ?? 30);
                self::json([
                    'ok' => true,
                    'proposals' => self::proposalsInbox($wid, $limit),
                    'execute' => false,
                ]);
            }

            if ($action === 'master_data_search') {
                $cid = self::companyId($wid);
                $entity = trim((string)($_REQUEST['entity'] ?? $body['entity'] ?? ''));
                $query = trim((string)($_REQUEST['query'] ?? $body['query'] ?? ''));
                $limit = (int)($_REQUEST['limit'] ?? $body['limit'] ?? 30);
                if ($entity === '' || $query === '') {
                    self::json(['ok' => false, 'error' => 'entity_and_query_required'], 422);
                }
                $rows = MasterDataDomain::search($entity, $wid, $cid, $query, $limit);
                self::json([
                    'ok' => true,
                    'entity' => $entity,
                    'company_id' => $cid,
                    'count' => count($rows),
                    'rows' => $rows,
                    'mutation' => false,
                ]);
            }

            if ($action === 'read_tool') {
                $cid = self::companyId($wid);
                $tool = trim((string)($_REQUEST['tool'] ?? $body['tool'] ?? ''));
                $args = $body['args'] ?? [];
                if (!is_array($args)) {
                    $args = [];
                }
                if ($tool === '' || !in_array($tool, self::ALLOWED_READ_TOOLS, true)) {
                    self::json(['ok' => false, 'error' => 'tool_not_allowlisted'], 403);
                }
                $desc = null;
                foreach (AiToolRegistry::descriptors() as $d) {
                    if (($d['name'] ?? '') === $tool) {
                        $desc = $d;
                        break;
                    }
                }
                if (!$desc || ($desc['mode'] ?? '') !== 'read') {
                    self::json(['ok' => false, 'error' => 'tool_not_read'], 403);
                }
                $result = AiToolRegistry::executeForWorker(
                    ['workspace_id' => $wid, 'company_id' => $cid, 'id' => 0],
                    $tool,
                    $args,
                    'aibridge-read'
                );
                self::json([
                    'ok' => true,
                    'tool' => $tool,
                    'company_id' => $cid,
                    'result' => $result,
                    'mutation' => false,
                ]);
            }

            self::json(['ok' => false, 'error' => 'unknown_action'], 404);
        } catch (Throwable $e) {
            $msg = $e->getMessage();
            $status = 400;
            if (str_contains($msg, 'permission') || str_contains($msg, 'مجوز')) {
                $status = 403;
            }
            self::json(['ok' => false, 'error' => 'bridge_error', 'message' => $msg], $status);
        }
    }
}
