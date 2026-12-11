<?php
/**
 * Manual CLI diagnostic for the repository-root kernel.
 * The ErpSmart shell calls InProcessKernel inside Laravel; this script is not that path.
 * stdin: {"action":"read"|"proposals"|"context","erpsmart_user_id","workspace_id","company_id", ...}
 * Does not seed operational rows.
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root.'/app/Core/InProcessKernel.php';

$raw = stream_get_contents(STDIN);
$req = json_decode(is_string($raw) ? $raw : '', true);
if (! is_array($req)) {
    fwrite(STDERR, "invalid_request\n");
    exit(1);
}

try {
    InProcessKernel::boot($root);
    $scope = ShellActorMap::resolve(
        pdo(),
        (int) ($req['erpsmart_user_id'] ?? 0),
        (int) ($req['workspace_id'] ?? 0),
        (int) ($req['company_id'] ?? 0)
    );
    InProcessKernel::useScope($scope);
    $action = (string) ($req['action'] ?? '');
    $result = match ($action) {
        'read' => InProcessKernel::readTool(
            (string) ($req['tool'] ?? ''),
            is_array($req['args'] ?? null) ? $req['args'] : []
        ),
        'proposals' => [
            'ok' => true,
            'proposals' => InProcessKernel::proposals((int) ($req['limit'] ?? 30)),
            'mutation' => false,
        ],
        'context' => ['ok' => true, 'mutation' => false] + InProcessKernel::context(),
        default => throw new RuntimeException('unknown_action'),
    };
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    echo json_encode([
        'ok' => false,
        'error' => 'root_read_failed',
        'message' => mb_substr($e->getMessage(), 0, 300),
        'mutation' => false,
    ], JSON_UNESCAPED_UNICODE);
    exit(1);
} finally {
    if (class_exists('InProcessKernel')) {
        InProcessKernel::clearScope();
    }
}
