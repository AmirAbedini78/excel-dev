<?php
/**
 * Shell/control-plane RAG retrieve.
 *
 * ACL: workspace → company → document → role via AiRagAcl.
 * Hits are DOCUMENT_EVIDENCE only. Live balances and ERP facts never come from RAG.
 */
final class AiRagRetriever
{
    public const EMPTY_NO_PERMISSION = 'مجوز بازیابی اسناد دانش برای این کاربر نیست.';
    public const EMPTY_NO_COMPANY = 'برای بازیابی اسناد، شرکت نگاشت‌شده لازم است.';
    public const EMPTY_NO_SOURCES = 'منبع بازیابی برای این شرکت ثبت نشده است.';
    public const EMPTY_NO_HITS = 'سندی با ACL این شرکت برای این پرسش پیدا نشد.';
    public const LIVE_FACT_REFUSAL = 'این پرسش درباره واقعیت زنده ERP است. RAG فقط شواهد سند (مالیات، قرارداد، راهنما) را برمی‌گرداند و مانده، فروش، فاکتور، تراز یا وضعیت سند را از سند دانش پاسخ نمی‌دهد.';

    public static function isLiveFactQuestion(string $query): bool
    {
        return (bool) preg_match(
            '/مانده|تراز|موجودی|فروش|فاکتور|صورتحساب|مبلغ فاکتور|trial.?balance|party_ledger|invoice amount|document status|وضعیت سند|وضعیت فاکتور/u',
            $query
        );
    }

    public static function isDocumentQuestion(string $query): bool
    {
        if (self::isLiveFactQuestion($query)) {
            return false;
        }

        return (bool) preg_match(
            '/مالیات|ارزش افزوده|قرارداد|راهنما|آیین.?نامه|دستورالعمل|سند دانش|منبع بازیابی|\brag\b|manual|policy|tax|contract/iu',
            $query
        );
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return array<string, mixed>
     */
    public static function retrieve(PDO $pdo, string $query, array $scope): array
    {
        $started = microtime(true);
        $workspaceId = (int) ($scope['workspace_id'] ?? 0);
        $companyId = (int) ($scope['company_id'] ?? 0);
        $permissions = array_map('strval', (array) ($scope['permissions'] ?? []));
        $canRetrieve = in_array('ai.rag.retrieve', $permissions, true) && in_array('ai.use', $permissions, true);
        $roleKeys = self::roleKeys($pdo, $scope);

        $base = [
            'ok' => true,
            'mutation' => false,
            'llm_round' => false,
            'rag_used_for_live_fact' => false,
            'evidence_kind' => AiRagAcl::EVIDENCE_KIND,
            'live_fact_kind' => AiRagAcl::LIVE_FACT_KIND,
            'workspace_id' => $workspaceId,
            'company_id' => $companyId,
            'citations' => [],
            'hits' => [],
            'empty' => true,
            'empty_message' => self::EMPTY_NO_HITS,
            'latency_ms' => 0,
        ];

        if ($companyId <= 0 || $workspaceId <= 0) {
            $base['ok'] = false;
            $base['error'] = 'company_required';
            $base['empty_message'] = self::EMPTY_NO_COMPANY;
            $base['latency_ms'] = self::latencyMs($started);

            return $base;
        }
        if (! $canRetrieve) {
            $base['ok'] = false;
            $base['error'] = 'missing_permission_ai.rag.retrieve';
            $base['empty_message'] = self::EMPTY_NO_PERMISSION;
            $base['latency_ms'] = self::latencyMs($started);

            return $base;
        }
        if (self::isLiveFactQuestion($query)) {
            $base['ok'] = false;
            $base['error'] = 'rag_refuses_live_erp_fact';
            $base['empty_message'] = self::LIVE_FACT_REFUSAL;
            $base['latency_ms'] = self::latencyMs($started);

            return $base;
        }

        $allowed = AiRagAcl::allowedDocumentKeys($pdo, $workspaceId, $companyId, $roleKeys, true);
        if ($allowed === []) {
            $base['empty_message'] = self::sourcesForCompany($pdo, $workspaceId, $companyId) === []
                ? self::EMPTY_NO_SOURCES
                : self::EMPTY_NO_HITS;
            $base['latency_ms'] = self::latencyMs($started);

            return $base;
        }

        $hits = self::searchAllowed($pdo, $workspaceId, $companyId, $allowed, $query);
        $citations = AiRagAcl::sanitizeCitations($hits, $workspaceId, $companyId);
        foreach ($citations as $citation) {
            AiRagAcl::assertNotLiveErpFact($citation);
        }

        $base['citations'] = $citations;
        $base['hits'] = $citations;
        $base['empty'] = $citations === [];
        $base['empty_message'] = $citations === [] ? self::EMPTY_NO_HITS : '';
        $base['allowed_document_count'] = count($allowed);
        $base['latency_ms'] = self::latencyMs($started);

        return $base;
    }

    /**
     * Company-scoped source metadata. Unmapped/missing company returns empty.
     *
     * @param  array<string, mixed>  $scope
     * @return list<array<string, mixed>>
     */
    public static function sourcesForScope(PDO $pdo, array $scope): array
    {
        $workspaceId = (int) ($scope['workspace_id'] ?? 0);
        $companyId = (int) ($scope['company_id'] ?? 0);
        $permissions = array_map('strval', (array) ($scope['permissions'] ?? []));
        if ($workspaceId <= 0 || $companyId <= 0) {
            return [];
        }
        if (! in_array('ai.rag.retrieve', $permissions, true)) {
            return [];
        }

        return self::sourcesForCompany($pdo, $workspaceId, $companyId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function sourcesForCompany(PDO $pdo, int $workspaceId, int $companyId): array
    {
        if ($workspaceId <= 0 || $companyId <= 0) {
            return [];
        }
        $st = $pdo->prepare(
            'SELECT id, title, source_type, source_key, status, company_id
             FROM ai_rag_sources
             WHERE workspace_id=?
               AND (company_id=? OR company_id IS NULL)
             ORDER BY id DESC
             LIMIT 30'
        );
        $st->execute([$workspaceId, $companyId]);
        $rows = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            $rows[] = [
                'id' => (int) ($row['id'] ?? 0),
                'title' => (string) ($row['title'] ?? ''),
                'source_type' => (string) ($row['source_type'] ?? ''),
                'source_key' => (string) ($row['source_key'] ?? ''),
                'status' => (string) ($row['status'] ?? ''),
                'company_id' => $row['company_id'] !== null ? (int) $row['company_id'] : null,
            ];
        }

        return $rows;
    }

    /**
     * @param  array<string, mixed>  $scope
     * @return list<string>
     */
    public static function roleKeys(PDO $pdo, array $scope): array
    {
        $keys = [];
        $role = trim((string) ($scope['role_key'] ?? ''));
        if ($role !== '' && $role !== 'shell_read') {
            $keys[] = $role;
        }
        $workspaceId = (int) ($scope['workspace_id'] ?? 0);
        $userId = (int) ($scope['excel_user_id'] ?? 0);
        if ($workspaceId > 0 && $userId > 0) {
            try {
                $st = $pdo->prepare(
                    'SELECT r.role_key
                     FROM workspace_members wm
                     JOIN workspace_roles r ON r.id=wm.role_id
                     WHERE wm.workspace_id=? AND wm.user_id=? AND wm.status=\'active\'
                     LIMIT 1'
                );
                $st->execute([$workspaceId, $userId]);
                $found = trim((string) $st->fetchColumn());
                if ($found !== '') {
                    $keys[] = $found;
                }
            } catch (Throwable) {
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * @param  list<string>  $allowed
     * @return list<array<string, mixed>>
     */
    private static function searchAllowed(PDO $pdo, int $workspaceId, int $companyId, array $allowed, string $query): array
    {
        $placeholders = implode(',', array_fill(0, count($allowed), '?'));
        $st = $pdo->prepare(
            "SELECT document_key, title, checksum, metadata_json, storage_uri, company_id
             FROM ai_rag_documents
             WHERE workspace_id=?
               AND company_id=?
               AND lifecycle_state='AVAILABLE'
               AND deleted_at IS NULL
               AND document_key IN ($placeholders)
             ORDER BY id ASC"
        );
        $st->execute(array_merge([$workspaceId, $companyId], $allowed));
        $tokens = self::tokens($query);
        $scored = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) ?: [] as $row) {
            if ((int) ($row['company_id'] ?? 0) !== $companyId) {
                continue;
            }
            $text = self::documentText($row);
            $score = self::score($text, $tokens, $query);
            if ($score <= 0) {
                continue;
            }
            $excerpt = self::excerpt($text, $query);
            $scored[] = [
                'score' => $score,
                'document_id' => (string) ($row['document_key'] ?? ''),
                'title' => (string) ($row['title'] ?? ''),
                'chunk_no' => 0,
                'checksum' => (string) ($row['checksum'] ?? ''),
                'excerpt' => $excerpt,
                'text' => $excerpt,
                'evidence_kind' => AiRagAcl::EVIDENCE_KIND,
            ];
        }
        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, 8);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private static function documentText(array $row): string
    {
        $parts = [trim((string) ($row['title'] ?? ''))];
        $meta = json_decode((string) ($row['metadata_json'] ?? ''), true);
        if (is_array($meta)) {
            foreach (['excerpt', 'text', 'content', 'body'] as $key) {
                if (! empty($meta[$key]) && is_string($meta[$key])) {
                    $parts[] = $meta[$key];
                }
            }
            if (! empty($meta['chunks']) && is_array($meta['chunks'])) {
                foreach ($meta['chunks'] as $chunk) {
                    if (is_string($chunk)) {
                        $parts[] = $chunk;
                    } elseif (is_array($chunk)) {
                        $parts[] = (string) ($chunk['text'] ?? $chunk['excerpt'] ?? '');
                    }
                }
            }
        }
        $fileText = self::safeReadStorage((string) ($row['storage_uri'] ?? ''));
        if ($fileText !== '') {
            $parts[] = $fileText;
        }

        return trim(implode("\n", array_filter($parts, static fn (string $p): bool => $p !== '')));
    }

    private static function safeReadStorage(string $uri): string
    {
        $uri = trim($uri);
        if ($uri === '' || ! defined('APP_ROOT')) {
            return '';
        }
        if (AiRagAcl::isForbiddenIndexPath($uri)) {
            return '';
        }
        $path = $uri;
        if (! preg_match('#^(?:[a-zA-Z]:[\\\\/]|/|\\\\\\\\)#', $path)) {
            $path = rtrim(APP_ROOT, '/\\').'/'.ltrim(str_replace('\\', '/', $uri), '/');
        }
        $real = realpath($path);
        $root = realpath(APP_ROOT.'/storage');
        if ($real === false || $root === false || ! str_starts_with($real, $root) || ! is_file($real) || ! is_readable($real)) {
            return '';
        }
        if (AiRagAcl::isForbiddenIndexPath($real) || filesize($real) > 200000) {
            return '';
        }
        $text = file_get_contents($real);

        return is_string($text) ? $text : '';
    }

    /**
     * @return list<string>
     */
    private static function tokens(string $query): array
    {
        $query = mb_strtolower(trim($query));
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $query) ?: [];
        $out = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if (self::isSignificantToken($part)) {
                $out[] = $part;
            }
        }

        return array_values(array_unique($out));
    }

    private static function isSignificantToken(string $token): bool
    {
        $len = mb_strlen($token);
        if ($len < 2) {
            return false;
        }
        // Drop very short Latin noise tokens (no, zz, …) that collide inside unrelated words/tags.
        if ($len < 3 && preg_match('/^\p{Latin}+$/u', $token)) {
            return false;
        }

        return true;
    }

    /**
     * Whole-token / word-boundary match — avoids "rag" matching inside "P17RAG" or "قرارداد".
     */
    private static function textContainsToken(string $hayLower, string $tokenLower): bool
    {
        if ($tokenLower === '' || $hayLower === '') {
            return false;
        }
        $quoted = preg_quote($tokenLower, '/');

        return (bool) preg_match('/(?<![\p{L}\p{N}])'.$quoted.'(?![\p{L}\p{N}])/u', $hayLower);
    }

    /**
     * @param  list<string>  $tokens
     */
    private static function score(string $text, array $tokens, string $query): int
    {
        $hay = mb_strtolower($text);
        if ($hay === '') {
            return 0;
        }
        if ($tokens === []) {
            return 0;
        }
        $score = 0;
        $needle = mb_strtolower(trim($query));
        if ($needle !== '' && mb_strlen($needle) >= 4) {
            if (preg_match('/\s/u', $needle) && str_contains($hay, $needle)) {
                $score += 8;
            } elseif (! preg_match('/\s/u', $needle) && self::textContainsToken($hay, $needle)) {
                $score += 8;
            }
        }
        foreach ($tokens as $token) {
            if (self::textContainsToken($hay, $token)) {
                $score += 2;
            }
        }

        return $score;
    }

    private static function excerpt(string $text, string $query): string
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
        if ($text === '') {
            return '';
        }
        $needle = trim($query);
        $pos = $needle !== '' ? mb_stripos($text, $needle) : false;
        if ($pos === false) {
            return mb_substr($text, 0, 400);
        }
        $start = max(0, (int) $pos - 80);

        return mb_substr($text, $start, 400);
    }

    private static function latencyMs(float $started): int
    {
        return (int) max(0, round((microtime(true) - $started) * 1000));
    }
}
