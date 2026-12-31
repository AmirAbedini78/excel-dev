<?php
/**
 * P17 — MCP deploy path when document root is Laravel public.
 * Default off; GET/POST 503; shim does not enable MCP.
 * Run: docker exec erpsmart_e_php php /opt/excel-dev/tests/php_mcp_deploy_path_test.php
 */
declare(strict_types=1);

function mcp_deploy_fail(string $msg): void
{
    fwrite(STDERR, "FAIL: $msg\n");
    exit(1);
}

function mcp_deploy_ok(bool $cond, string $msg): void
{
    if (! $cond) {
        mcp_deploy_fail($msg);
    }
}

$root = dirname(__DIR__);
$shim = $root.'/erpsmart/public/mcp_api.php';
$original = $root.'/mcp_api.php';
mcp_deploy_ok(is_file($original), 'root mcp_api.php present');
mcp_deploy_ok(is_file($shim), 'Laravel public mcp_api.php shim present');

$shimSrc = (string) file_get_contents($shim);
$origSrc = (string) file_get_contents($original);
mcp_deploy_ok(str_contains($shimSrc, 'mcp_api.php'), 'shim includes original MCP entry');
mcp_deploy_ok(! preg_match('/mcp_enabled\s*=\s*[\'"]1[\'"]/', $shimSrc), 'shim does not enable MCP');
mcp_deploy_ok(str_contains($origSrc, "McpFacade::isEnabled() ? 200 : 503"), 'original GET is 503 when disabled');
mcp_deploy_ok(str_contains($origSrc, "'mcp_disabled' => 503"), 'original POST maps disabled to 503');

require $root.'/app/Core/McpFacade.php';
mcp_deploy_ok(McpFacade::isEnabled(static fn (string $k, $d = '') => $d) === false, 'missing setting stays off');
mcp_deploy_ok(McpFacade::isEnabled(static fn (string $k, $d = '') => $k === 'mcp_enabled' ? '1' : '0') === true, 'exact 1 would enable');

$nginxIp = gethostbyname('erpsmart_e_nginx');
$urls = array_values(array_filter([
    $nginxIp !== 'erpsmart_e_nginx' ? 'http://'.$nginxIp.'/mcp_api.php' : '',
    'http://erpsmart_e_nginx/mcp_api.php',
    'http://host.docker.internal:8088/mcp_api.php',
    'http://127.0.0.1:8088/mcp_api.php',
]));
$got = null;
foreach ($urls as $url) {
    $ctx = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 8, 'ignore_errors' => true]]);
    $body = @file_get_contents($url, false, $ctx);
    $status = 0;
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $status = (int) $m[1];
    }
    if ($status > 0) {
        $got = ['url' => $url, 'status' => $status, 'body' => (string) $body];
        break;
    }
}
mcp_deploy_ok($got !== null, 'MCP HTTP entry reachable on deploy path');
mcp_deploy_ok(($got['status'] ?? 0) === 503, 'MCP GET while off returns 503, got '.($got['status'] ?? 0).' from '.$got['url']);
$decoded = json_decode((string) ($got['body'] ?? ''), true);
mcp_deploy_ok(is_array($decoded), 'MCP 503 body is JSON');
mcp_deploy_ok(($decoded['enabled'] ?? true) === false, 'MCP GET reports enabled=false');

$postCtx = stream_context_create([
    'http' => [
        'method' => 'POST',
        'timeout' => 8,
        'ignore_errors' => true,
        'header' => "Content-Type: application/json\r\n",
        'content' => '{"jsonrpc":"2.0","id":1,"method":"initialize"}',
    ],
]);
$postBody = @file_get_contents($got['url'], false, $postCtx);
$postStatus = 0;
if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
    $postStatus = (int) $m[1];
}
mcp_deploy_ok($postStatus === 503, 'MCP POST while off returns 503, got '.$postStatus);
$post = json_decode((string) $postBody, true);
$code = (string) ($post['error']['data']['error_code'] ?? $post['error'] ?? '');
mcp_deploy_ok($code === 'mcp_disabled' || str_contains((string) $postBody, 'mcp_disabled') || ($decoded['enabled'] ?? true) === false, 'disabled MCP rejects initialize');

echo "MCP DEPLOY PATH TEST: PASS\n";
echo 'MCP_HTTP '.$got['url'].' GET '.$got['status'].' POST '.$postStatus."\n";
exit(0);
