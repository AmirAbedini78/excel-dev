<?php

namespace Modules\AiBridge\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HTTP client to excel-dev aibridge_api.php (read-only SoR).
 */
class SorBridgeClient
{
    public function configured(): bool
    {
        return trim((string) config('aibridge.sor_base_url', '')) !== '';
    }

    public function endpoint(): string
    {
        $base = rtrim((string) config('aibridge.sor_base_url', ''), '/');
        $path = (string) config('aibridge.sor_bridge_path', '/aibridge_api.php');
        if ($path === '' || $path[0] !== '/') {
            $path = '/'.$path;
        }

        return $base.$path;
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $json
     * @return array<string, mixed>
     */
    public function call(string $action, array $query = [], array $json = [], string $method = 'GET', int $timeout = 20): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('sor_unconfigured');
        }

        $query['action'] = $action;
        $request = Http::acceptJson()
            ->timeout(max(5, $timeout))
            ->withHeaders($this->headers());

        $url = $this->endpoint();

        $response = strtoupper($method) === 'POST'
            ? $request->asJson()->post($url.'?'.http_build_query($query), $json)
            : $request->get($url, $query);

        if (! $response->successful()) {
            throw new RuntimeException('sor_http_'.$response->status());
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new RuntimeException('sor_invalid_json');
        }

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function headers(): array
    {
        $headers = [
            'X-AiBridge-Client' => 'erpsmart-aibridge',
        ];
        $token = trim((string) config('aibridge.sor_bridge_token', ''));
        if ($token !== '') {
            $headers['X-AiBridge-Token'] = $token;
        }

        return $headers;
    }
}
