<?php
/**
 * Deploy-safe MCP entry when the HTTP document root is Laravel public.
 *
 * Includes the original root mcp_api.php. Does not enable MCP.
 * mcp_enabled must be exactly "1" or the original facade returns HTTP 503.
 */
declare(strict_types=1);

$candidates = [
    dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'mcp_api.php',
    '/opt/excel-dev/mcp_api.php',
];
foreach ($candidates as $path) {
    if (is_file($path)) {
        ob_start();
        require $path;
        exit;
    }
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
http_response_code(503);
echo json_encode([
    'ok' => false,
    'enabled' => false,
    'enabled_by_default' => false,
    'error' => 'mcp_disabled',
    'message' => 'MCP is disabled by default.',
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
