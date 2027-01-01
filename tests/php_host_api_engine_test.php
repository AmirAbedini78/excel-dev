<?php
/**
 * Host API engine self-test — no DB, no real HTTP.
 */
require __DIR__ . '/../app/Core/AiHostApiEngine.php';

function host_assert(bool $cond, string $msg): void
{
    if (!$cond) {
        fwrite(STDERR, "FAIL: $msg\n");
        exit(1);
    }
}

$configMode = 'auto';
AiHostApiEngine::setTestHooks(
    static function (string $key, string $default = '') use (&$configMode): string {
        if ($key === 'GEMINI_API_KEY') {
            return 'test-gemini-key';
        }
        if ($key === 'XAI_API_KEY') {
            return '';
        }
        return $default;
    },
    static function (array $req): array {
        return [
            'http_code' => 200,
            'body' => json_encode([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'hello from mock gemini']]]],
                ],
            ]),
        ];
    }
);

host_assert(AiHostApiEngine::normalizeMode('host-api') === 'host_api', 'normalize host-api');
host_assert(AiHostApiEngine::normalizeMode('worker') === 'remote_worker', 'normalize worker');
host_assert(AiHostApiEngine::hasHostApiCredentials(), 'gemini key counts as configured');
host_assert(AiHostApiEngine::resolveMode(null) === 'host_api', 'auto prefers host_api when keys present and worker check skipped');

AiHostApiEngine::setTestHooks(
    static fn(string $key, string $default = '') => '',
    null
);
host_assert(!AiHostApiEngine::hasHostApiCredentials(), 'no keys => not configured');
$chat = AiHostApiEngine::chat('gemini', 'gemini-3.5-flash-lite', 'sys', 'user');
host_assert(($chat['status'] ?? '') === 'unconfigured', 'missing key => unconfigured');

AiHostApiEngine::setTestHooks(
    static fn(string $key, string $default = '') => $key === 'GEMINI_API_KEY' ? 'k' : '',
    static fn(array $req): array => ['http_code' => 403, 'body' => '{}']
);
host_assert((AiHostApiEngine::chat('gemini', 'gemini-3.5-flash-lite', 's', 'u')['status'] ?? '') === 'forbidden', '403 => forbidden');

AiHostApiEngine::setTestHooks(
    static fn(string $key, string $default = '') => $key === 'XAI_API_KEY' ? 'k' : '',
    static fn(array $req): array => [
        'http_code' => 200,
        'body' => json_encode(['choices' => [['message' => ['content' => 'grok ok']]]]),
    ]
);
$grok = AiHostApiEngine::chat('grok', 'grok-4.7', 's', 'u');
host_assert(($grok['status'] ?? '') === 'ok' && ($grok['answer'] ?? '') === 'grok ok', 'grok mock chat');

host_assert((AiHostApiEngine::chat('ollama', 'qwen', 's', 'u')['status'] ?? '') === 'rejected', 'ollama blocked on host');

try {
    AiHostApiEngine::assertProviderAllowed('ollama');
    host_assert(false, 'ollama should throw');
} catch (RuntimeException $e) {
    host_assert($e->getMessage() === 'ai_engine_host_api_blocks_ollama', 'ollama assert message');
}

host_assert(in_array('gemini', AiHostApiEngine::hostAllowedProviders(), true), 'gemini allowed');
host_assert(!in_array('ollama', AiHostApiEngine::hostAllowedProviders(), true), 'ollama not in host list');

$cap = AiHostApiEngine::requiredCapabilityForSelection(['provider' => 'gemini', 'model' => 'gemini-3.5-flash-lite'], null);
AiHostApiEngine::setTestHooks(static fn(string $key, string $default = '') => $key === 'GEMINI_API_KEY' ? 'k' : '', null);
host_assert($cap === AiHostApiEngine::CAPABILITY || AiHostApiEngine::resolveMode(null) !== 'host_api', 'capability host when host_api');

host_assert(AiHostApiEngine::configuredProviderStrategy() === 'local_first', 'default provider strategy is local_first');
AiHostApiEngine::setStrategyTestHook('local_only');
AiHostApiEngine::setTestHooks(
    static fn(string $key, string $default = '') => $key === 'GEMINI_API_KEY' ? 'k' : '',
    static fn(array $req): array => ['http_code' => 200, 'body' => '{"candidates":[{"content":{"parts":[{"text":"blocked"}]}}]}']
);
host_assert(AiHostApiEngine::cloudClosedByPolicy(), 'local_only closes cloud');
host_assert(!AiHostApiEngine::providerReady('gemini'), 'local_only gemini not ready');
$blocked = AiHostApiEngine::chat('gemini', 'gemini-3.5-flash-lite', 's', 'u');
host_assert(($blocked['status'] ?? '') === 'blocked', 'local_only chat blocked');
host_assert(($blocked['transport_error'] ?? '') === 'provider_blocked_by_local_only_policy', 'local_only chat reason');
try {
    AiHostApiEngine::assertProviderAllowed('gemini');
    host_assert(false, 'local_only should block gemini');
} catch (RuntimeException $e) {
    host_assert($e->getMessage() === 'provider_blocked_by_local_only_policy', 'local_only assert');
}
AiHostApiEngine::assertProviderAllowed('ollama');
AiHostApiEngine::setStrategyTestHook(null);
AiHostApiEngine::setTestHooks(null, null);
host_assert(AiHostApiEngine::configuredProviderStrategy() === 'local_first', 'strategy hook reset to default');

echo "HOST API ENGINE TEST: PASS\n";