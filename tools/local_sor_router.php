<?php
/**
 * Local-only php -S router for ErpSmart → excel-dev AiBridge.
 * Not the production front controller. Token required. No file serving. No mutations.
 *
 * php -S 0.0.0.0:8765 tools/local_sor_router.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);

$loadEnv = static function (string $path): void {
    if (!is_file($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES);
    if ($lines === false) {
        return;
    }
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $eq = strpos($line, '=');
        if ($eq === false) {
            continue;
        }
        $key = trim(substr($line, 0, $eq));
        $value = trim(substr($line, $eq + 1));
        if ($value !== '' && ($value[0] === '"' || $value[0] === "'")) {
            $value = trim($value, "\"'");
        }
        if ($key === '' || !preg_match('/^[A-Z0-9_]+$/', $key)) {
            continue;
        }
        if (getenv($key) === false || getenv($key) === '') {
            putenv($key.'='.$value);
            $_ENV[$key] = $value;
        }
    }
};

$loadEnv($root.'/engine/.env.gemini');
$loadEnv($root.'/engine/.env.xai');
$loadEnv($root.'/engine/.env.aibridge.local');

$fail = static function (int $status, string $error): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['ok' => false, 'error' => $error, 'mutation' => false], JSON_UNESCAPED_UNICODE);
};

$path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
if ($path !== '/aibridge_api.php') {
    $fail(404, 'not_found');
    return true;
}

$expected = trim((string)getenv('EXCELDEV_AIBRIDGE_TOKEN'));
$given = trim((string)($_SERVER['HTTP_X_AIBRIDGE_TOKEN'] ?? ''));
if ($expected === '' || $given === '' || !hash_equals($expected, $given)) {
    $fail(401, 'auth_required');
    return true;
}

require_once $root.'/app/Core/AiHostApiEngine.php';
require_once $root.'/app/Core/AiEnginePreferences.php';
require_once $root.'/app/Core/AiToolRegistry.php';
require_once $root.'/app/Core/MasterDataDomain.php';
require_once $root.'/app/Core/AiBridgeFacade.php';

$raw = file_get_contents('php://input');
$body = is_string($raw) && trim($raw) !== '' ? json_decode($raw, true) : [];
if (!is_array($body)) {
    $body = [];
}
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? $body['action'] ?? ''));

try {
    if ($action === 'status') {
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => true,
            'module' => 'AiBridge',
            'contract' => AiBridgeFacade::CONTRACT_VERSION,
            'sor' => 'excel-dev-local',
            'host_api_configured' => AiHostApiEngine::hasHostApiCredentials(),
            'mutations' => 'forbidden_on_bridge',
        ], JSON_UNESCAPED_UNICODE);
        return true;
    }

    if ($action === 'host_chat') {
        $message = trim((string)($body['message'] ?? $_POST['message'] ?? ''));
        $payload = AiBridgeFacade::hostChatReply($message);
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return true;
    }

    if ($action === 'read_tool') {
        $tool = trim((string)($body['tool'] ?? $_GET['tool'] ?? $_POST['tool'] ?? ''));
        if ($tool === 'copilot_capabilities') {
            $payload = AiBridgeFacade::bridgeCapabilitySnapshot();
        } else {
            $payload = [
                'ok' => false,
                'error' => 'sor_database_unavailable',
                'tool' => $tool,
                'mutation' => false,
            ];
        }
        http_response_code(200);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return true;
    }

    $fail(404, 'unknown_action');
} catch (Throwable $e) {
    $fail(500, 'bridge_error');
}

return true;
