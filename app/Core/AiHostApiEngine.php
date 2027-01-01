<?php
/**
 * Host-side API inference (Gemini / xAI Grok) for cPanel PHP — HTTPS curl only.
 * Secrets: GEMINI_API_KEY and XAI_API_KEY via environment only. Ollama is never used here.
 */
final class AiHostApiEngine
{
    public const CAPABILITY = 'llm.host_api';

    /** @var ?callable(string,string):string */
    private static $envGet = null;

    /** @var ?callable(array):array */
    private static $httpTransport = null;

    /** @var ?string */
    private static $strategyOverride = null;

    public const PROVIDER_STRATEGIES = ['local_only', 'local_first', 'cloud_first', 'cloud_only'];

    public const DEFAULT_PROVIDER_STRATEGY = 'local_first';

    public static function setTestHooks(?callable $envGet = null, ?callable $httpTransport = null): void
    {
        self::$envGet = $envGet;
        self::$httpTransport = $httpTransport;
    }

    public static function setStrategyTestHook(?string $strategy): void
    {
        self::$strategyOverride = $strategy;
    }

    public static function env(string $key, string $default = ''): string
    {
        if (self::$envGet !== null) {
            return (string)(self::$envGet)($key, $default);
        }
        $v = getenv($key);
        if ($v === false || $v === '') {
            return $default;
        }
        return (string)$v;
    }

    public static function configuredModeRaw(): string
    {
        // Documented priority: settings table, then app/config.php, then auto.
        // Workspace override is applied in resolveMode().
        if (function_exists('setting')) {
            $fromSetting = setting('ai_engine_mode', '');
            if (is_string($fromSetting) && trim($fromSetting) !== '') {
                return self::normalizeMode($fromSetting);
            }
        }
        $cfg = function_exists('app_config') ? (app_config()['ai_engine_mode'] ?? null) : null;
        if (is_string($cfg) && $cfg !== '') {
            return self::normalizeMode($cfg);
        }
        return 'auto';
    }

    public static function workspaceModeOverride(?int $workspaceId): ?string
    {
        if ($workspaceId === null || $workspaceId <= 0 || !function_exists('pdo')) {
            return null;
        }
        try {
            $st = pdo()->prepare('SELECT settings_json FROM workspaces WHERE id=? LIMIT 1');
            $st->execute([$workspaceId]);
            $data = json_decode((string)$st->fetchColumn(), true);
            if (!is_array($data)) {
                return null;
            }
            $raw = $data['ai_engine_mode'] ?? null;
            if (!is_string($raw) || trim($raw) === '') {
                return null;
            }
            return self::normalizeMode($raw);
        } catch (Throwable $e) {
            return null;
        }
    }

    public static function normalizeMode(string $mode): string
    {
        $mode = strtolower(trim($mode));
        return match ($mode) {
            'host_api', 'host-api', 'host' => 'host_api',
            'remote_worker', 'remote-worker', 'worker', 'remote' => 'remote_worker',
            default => 'auto',
        };
    }

    public static function normalizeProviderStrategy(string $strategy): string
    {
        $strategy = strtolower(trim($strategy));
        $strategy = str_replace('-', '_', $strategy);
        if (!in_array($strategy, self::PROVIDER_STRATEGIES, true)) {
            throw new InvalidArgumentException('ai_provider_strategy_invalid');
        }
        return $strategy;
    }

    public static function isValidProviderStrategy(string $strategy): bool
    {
        try {
            self::normalizeProviderStrategy($strategy);
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    public static function configuredProviderStrategy(): string
    {
        if (self::$strategyOverride !== null) {
            $override = trim((string)self::$strategyOverride);
            if ($override !== '' && self::isValidProviderStrategy($override)) {
                return self::normalizeProviderStrategy($override);
            }
            return self::DEFAULT_PROVIDER_STRATEGY;
        }
        if (function_exists('setting')) {
            $fromSetting = setting('ai_provider_strategy', '');
            if (is_string($fromSetting) && trim($fromSetting) !== '' && self::isValidProviderStrategy($fromSetting)) {
                return self::normalizeProviderStrategy($fromSetting);
            }
        }
        $cfg = function_exists('app_config') ? (app_config()['ai_provider_strategy'] ?? null) : null;
        if (is_string($cfg) && trim($cfg) !== '' && self::isValidProviderStrategy($cfg)) {
            return self::normalizeProviderStrategy($cfg);
        }
        return self::DEFAULT_PROVIDER_STRATEGY;
    }

    public static function storeProviderStrategy(string $strategy): string
    {
        $normalized = self::normalizeProviderStrategy($strategy);
        if (!function_exists('setting_set')) {
            throw new RuntimeException('root_setting_unavailable');
        }
        setting_set('ai_provider_strategy', $normalized, 0);
        return $normalized;
    }

    public static function cloudClosedByPolicy(): bool
    {
        return self::configuredProviderStrategy() === 'local_only';
    }

    /** Ollama/local inference is never available inside the cPanel PHP host (ED-AI-008). */
    public static function hostLocalInferenceAvailable(): bool
    {
        return false;
    }

    public static function localStatusMessage(): string
    {
        return 'مدل محلی (Ollama) روی میزبان PHP اجرا نمی‌شود.';
    }

    public static function runtimeCloudKeyPresent(): bool
    {
        return trim(self::apiKeyForProvider('gemini')) !== '' || trim(self::apiKeyForProvider('grok')) !== '';
    }

    public static function cloudPathReady(): bool
    {
        if (self::cloudClosedByPolicy()) {
            return false;
        }
        return self::runtimeCloudKeyPresent();
    }

    public static function cloudStatusMessage(): string
    {
        $strategy = self::configuredProviderStrategy();
        $local = self::localStatusMessage();
        if ($strategy === 'local_only') {
            return 'سیاست فقط‌محلی مسیر ابر را بسته است. '.$local.' دور مدل زنده اجرا نمی‌شود.';
        }
        if (in_array($strategy, ['cloud_first', 'cloud_only'], true) && !self::runtimeCloudKeyPresent()) {
            return 'سیاست ابری است اما کلید ابر در runtime تنظیم نشده؛ آماده نیست. '.$local;
        }
        if (!self::runtimeCloudKeyPresent()) {
            return 'کلید ابر در runtime تنظیم نشده است؛ مسیر ابر آماده نیست. '.$local;
        }
        return 'کلید ابر در runtime دیده شد؛ آمادگی مدل فقط پس از دور واقعی اعلام می‌شود. '.$local;
    }

    public static function hasHostApiCredentials(): bool
    {
        if (self::cloudClosedByPolicy()) {
            return false;
        }
        return self::providerReady('gemini') || self::providerReady('grok');
    }

    public static function providerReady(string $provider): bool
    {
        $provider = $provider === 'xai' ? 'grok' : $provider;
        if (self::cloudClosedByPolicy() && in_array($provider, ['gemini', 'grok', 'cursor', 'cloud'], true)) {
            return false;
        }
        $key = self::apiKeyForProvider($provider);
        return $key !== '';
    }

    public static function apiKeyForProvider(string $provider): string
    {
        return match ($provider) {
            'gemini' => trim(self::env('GEMINI_API_KEY', '')),
            'grok', 'xai' => trim(self::env('XAI_API_KEY', '')),
            default => '',
        };
    }

    public static function workerHealthy(?int $workspaceId): bool
    {
        if (!class_exists('AiRepository')) {
            return false;
        }
        foreach (['llm', 'llm.gemini', 'llm.grok', 'llm.cursor'] as $cap) {
            if (AiRepository::workspaceHasOnlineCapabilityFor($workspaceId, $cap)) {
                return true;
            }
        }
        return false;
    }

    public static function resolveMode(?int $workspaceId = null): string
    {
        $override = self::workspaceModeOverride($workspaceId);
        $raw = $override ?? self::configuredModeRaw();
        // local_only closes cloud Host API even when engine mode is host_api.
        if (self::cloudClosedByPolicy()) {
            return 'remote_worker';
        }
        if ($raw !== 'auto') {
            return $raw;
        }
        if (self::hasHostApiCredentials() && !self::workerHealthy($workspaceId)) {
            return 'host_api';
        }
        return 'remote_worker';
    }

    public static function isHostApiActive(?int $workspaceId = null): bool
    {
        if (self::cloudClosedByPolicy()) {
            return false;
        }
        return self::resolveMode($workspaceId) === 'host_api';
    }

    /** @return list<string> */
    public static function hostAllowedProviders(): array
    {
        return ['gemini', 'grok', 'cursor'];
    }

    public static function assertProviderAllowed(string $provider): void
    {
        $provider = $provider === 'xai' ? 'grok' : $provider;
        if (self::cloudClosedByPolicy()) {
            if (in_array($provider, ['gemini', 'grok', 'cursor', 'cloud'], true)) {
                throw new RuntimeException('provider_blocked_by_local_only_policy');
            }
            if ($provider === 'ollama') {
                return;
            }
        }
        if ($provider === 'ollama') {
            throw new RuntimeException('ai_engine_host_api_blocks_ollama');
        }
        if (!in_array($provider, self::hostAllowedProviders(), true)) {
            throw new RuntimeException('ai_engine_selection_invalid');
        }
    }

    /** @return array{provider:string,model:string} */
    public static function fallbackWhenOllamaBlocked(): array
    {
        $models = class_exists('AiEnginePreferences') ? AiEnginePreferences::allModelsCatalog() : [
            'gemini' => ['gemini-3.5-flash-lite'],
            'grok' => ['grok-4.7'],
            'cursor' => ['composer-2.5'],
        ];
        if (self::providerReady('gemini')) {
            return ['provider' => 'gemini', 'model' => (string)($models['gemini'][0] ?? 'gemini-3.5-flash-lite')];
        }
        if (self::providerReady('grok')) {
            return ['provider' => 'grok', 'model' => (string)($models['grok'][0] ?? 'grok-4.7')];
        }
        foreach (['gemini', 'grok', 'cursor'] as $prov) {
            if (!empty($models[$prov][0])) {
                return ['provider' => $prov, 'model' => (string)$models[$prov][0]];
            }
        }
        return ['provider' => 'gemini', 'model' => 'gemini-3.5-flash-lite'];
    }

    public static function requiredCapabilityForSelection(array $selection, ?int $workspaceId = null): string
    {
        $provider = (string)($selection['provider'] ?? '');
        if (self::resolveMode($workspaceId) === 'host_api' && in_array($provider, ['gemini', 'grok'], true)) {
            return self::CAPABILITY;
        }
        return match ($provider) {
            'gemini' => 'llm.gemini',
            'cursor' => 'llm.cursor',
            'grok' => 'llm.grok',
            default => 'llm',
        };
    }

    /**
     * @param list<array{role:string,content:string}> $history
     * @return array{status:string,answer?:string,http_code?:int,models?:list<string>,transport_error?:string}
     */
    public static function chat(string $provider, string $model, string $systemPrompt, string $userPrompt, array $history = []): array
    {
        if (!function_exists('curl_init') && self::$httpTransport === null) {
            return ['status' => 'unavailable', 'transport_error' => 'curl_missing'];
        }
        $provider = $provider === 'xai' ? 'grok' : $provider;
        if (self::cloudClosedByPolicy() && in_array($provider, ['gemini', 'grok', 'cursor', 'cloud'], true)) {
            return ['status' => 'blocked', 'transport_error' => 'provider_blocked_by_local_only_policy'];
        }
        if ($provider === 'ollama') {
            return ['status' => 'rejected', 'transport_error' => 'local_llm_forbidden_on_host'];
        }
        if (!in_array($provider, ['gemini', 'grok'], true)) {
            return ['status' => 'rejected', 'transport_error' => 'provider_not_host_api'];
        }
        $key = self::apiKeyForProvider($provider);
        if ($key === '') {
            return ['status' => 'unconfigured'];
        }
        if ($model === '' || !preg_match('~^[A-Za-z0-9][A-Za-z0-9._/-]{0,127}$~D', $model)) {
            return ['status' => 'rejected', 'transport_error' => 'invalid_model'];
        }

        $maxOut = 1400;
        if ($provider === 'grok') {
            $url = 'https://api.x.ai/v1/chat/completions';
            $headers = ['Authorization: Bearer ' . $key, 'Content-Type: application/json'];
            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            foreach ($history as $turn) {
                if (!is_array($turn)) {
                    continue;
                }
                $role = (string)($turn['role'] ?? '');
                $content = (string)($turn['content'] ?? '');
                if ($content === '' || !in_array($role, ['user', 'assistant', 'system'], true)) {
                    continue;
                }
                $messages[] = ['role' => $role, 'content' => $content];
            }
            $messages[] = ['role' => 'user', 'content' => $userPrompt];
            $payload = [
                'model' => $model,
                'temperature' => 0.2,
                'max_completion_tokens' => min(4096, $maxOut),
                'messages' => $messages,
            ];
            $chatApi = true;
        } else {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($model) . ':generateContent';
            $headers = ['x-goog-api-key: ' . $key, 'Content-Type: application/json'];
            $turns = [];
            foreach ($history as $turn) {
                if (!is_array($turn)) {
                    continue;
                }
                $role = (string)($turn['role'] ?? '');
                $content = (string)($turn['content'] ?? '');
                if ($content === '') {
                    continue;
                }
                $turns[] = [
                    'role' => $role === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => $content]],
                ];
            }
            $payload = [
                'systemInstruction' => ['parts' => [['text' => $systemPrompt]]],
                'contents' => [...$turns, ['role' => 'user', 'parts' => [['text' => $userPrompt]]]],
                'generationConfig' => ['temperature' => 0.2, 'maxOutputTokens' => min(4096, $maxOut)],
            ];
            $chatApi = false;
        }

        $response = self::httpPostJson($url, $headers, $payload);
        if (isset($response['error'])) {
            return ['status' => 'unavailable', 'transport_error' => (string)$response['error']];
        }
        return self::parseChatResponse($provider, (int)($response['http_code'] ?? 0), (string)($response['body'] ?? ''), $chatApi);
    }

    /** @return array{status:string,answer?:string,http_code?:int} */
    public static function parseChatResponse(string $provider, int $code, string $body, bool $chatApi): array
    {
        if ($code === 401 || $code === 403) {
            return ['status' => 'forbidden', 'http_code' => $code];
        }
        if ($code === 429) {
            return ['status' => 'rate', 'http_code' => $code];
        }
        if ($code < 200 || $code >= 300) {
            return ['status' => $code >= 500 ? 'unavailable' : 'rejected', 'http_code' => $code];
        }
        $data = json_decode($body, true);
        if (!is_array($data)) {
            return ['status' => 'unavailable'];
        }
        if ($chatApi) {
            $answer = $data['choices'][0]['message']['content'] ?? '';
        } else {
            $answer = '';
            foreach (($data['candidates'][0]['content']['parts'] ?? []) as $part) {
                if (!($part['thought'] ?? false) && is_string($part['text'] ?? null)) {
                    $answer .= $part['text'];
                }
            }
        }
        return is_string($answer) && trim($answer) !== ''
            ? ['status' => 'ok', 'answer' => $answer]
            : ['status' => 'incomplete'];
    }

    /** @param array<string,mixed> $payload */
    private static function httpPostJson(string $url, array $headers, array $payload): array
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        if (self::$httpTransport !== null) {
            return (self::$httpTransport)([
                'url' => $url,
                'method' => 'POST',
                'headers' => $headers,
                'body' => $body,
            ]);
        }
        $curl = curl_init($url);
        $response = '';
        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT => 18,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_NOPROXY => '*',
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$response): int {
                if (strlen($response) + strlen($chunk) > 524288) {
                    return 0;
                }
                $response .= $chunk;
                return strlen($chunk);
            },
        ]);
        $ok = curl_exec($curl);
        $code = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        if (!$ok) {
            return ['error' => 'curl_failed', 'http_code' => $code, 'body' => $response];
        }
        return ['http_code' => $code, 'body' => $response];
    }

    /**
     * Best-effort drain for queued host-api jobs (simple chat completion, no tools).
     * Safe to call from CLI/cron; no-op when not in host_api mode.
     */
    public static function drainQueuedJobs(int $limit = 2, ?int $workspaceId = null): int
    {
        if (!class_exists('AiRepository') || self::cloudClosedByPolicy() || self::resolveMode($workspaceId) !== 'host_api') {
            return 0;
        }
        $limit = max(1, min(10, $limit));
        return AiRepository::processHostApiQueuedJobs($limit, $workspaceId);
    }

    public static function systemPromptForJob(): string
    {
        return 'You are ERPSMART accounting assistant. Be concise, factual, and never invent ledger entries. '
            . 'Mutating actions require human approval in the product; suggest next steps only.';
    }
}